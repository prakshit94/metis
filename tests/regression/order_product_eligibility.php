<?php

require __DIR__.'/bootstrap.php';

use App\Modules\Catalog\Controllers\ProductController;
use App\Modules\Users\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

Artisan::call('migrate', ['--force' => true]);
DB::beginTransaction();
try {
setPermissionsTeamId(null);
$user = User::forceCreate(['name' => 'Eligibility audit', 'email' => 'eligibility@example.invalid', 'password' => bcrypt('test')]);
$user->assignRole(Role::findOrCreate('Super Admin', 'web'));
auth()->setUser($user);
$wh = DB::table('warehouses')->insertGetId(['name' => 'Eligibility warehouse', 'state' => 'Gujarat', 'status' => 'active', 'is_active' => true]);
$other = DB::table('warehouses')->insertGetId(['name' => 'Other warehouse', 'state' => 'Gujarat', 'status' => 'active', 'is_active' => true]);
function eligibilityProduct(string $name, bool $sku = true): int {
    return DB::table('products')->insertGetId(['name' => $name, 'slug' => 'elig-'.bin2hex(random_bytes(6)), 'sku' => 'ELIG-'.bin2hex(random_bytes(4)), 'selling_price' => 100, 'status' => 'active', 'is_active' => true, 'is_sku_enabled' => $sku, 'min_stock_level' => 3, 'allow_overselling' => false, 'overselling_qty' => 0, 'created_at' => now(), 'updated_at' => now()]);
}
function eligibilityStock(int $product, int $warehouse, ?bool $sku, float $quantity = 10, ?bool $oversell = null, ?int $limit = null): void {
    DB::table('stocks')->insert(['product_id' => $product, 'warehouse_id' => $warehouse, 'quantity' => $quantity, 'reserved_qty' => 0, 'is_sku_enabled' => $sku, 'allow_overselling' => $oversell, 'overselling_qty' => $limit]);
}
$enabled = eligibilityProduct('Enabled'); eligibilityStock($enabled, $wh, true);
$inherited = eligibilityProduct('Inherited'); eligibilityStock($inherited, $wh, null);
$disabled = eligibilityProduct('Warehouse disabled'); eligibilityStock($disabled, $wh, false); eligibilityStock($disabled, $other, true);
$global = eligibilityProduct('Globally disabled', false); eligibilityStock($global, $wh, true);
$controller = new ProductController();
$search = function (array $query) use ($controller) {
    $request = requestFor($query, 'GET');
    app()->instance('request', $request);
    return $controller->searchApi($request)->getData(true);
};
$base = ['warehouse_id' => $wh, 'stock' => 'available', 'exclude_future_orders' => 1];
$first = $search([...$base, 'perPage' => 1]);
check($first['total'] === 2 && $first['last_page'] === 2, 'pagination counts only enabled or inherited warehouse SKUs');
$ids = [];
for ($page = 1; $page <= $first['last_page']; $page++) {
    $result = $search([...$base, 'perPage' => 1, 'page' => $page]);
    foreach ($result['data'] as $product) $ids[] = $product['id'];
}
sort($ids); $expected = [$enabled, $inherited]; sort($expected);
check($ids === $expected, 'all stock pages exclude product and warehouse SKU disables');
$lookup = $search(['warehouse_id' => $wh, 'ids' => "$disabled,$global", 'perPage' => 100]);
check(count($lookup['data']) === 0, 'ID refresh cannot retain disabled cart products');
$lookup = $search(['warehouse_id' => $other, 'ids' => (string) $disabled, 'stock' => 'available']);
check(count($lookup['data']) === 1 && $lookup['data'][0]['id'] === $disabled, 'a warehouse disable does not hide an enabled SKU in another warehouse');
$zero = eligibilityProduct('Out of stock'); eligibilityStock($zero, $wh, true, 0);
$out = $search(['warehouse_id' => $wh, 'stock' => 'out-of-stock']);
check(in_array($zero, array_column($out['data'], 'id'), true), 'enabled zero-stock products remain accessible through Out of stock');
$oversell = eligibilityProduct('Overselling'); eligibilityStock($oversell, $wh, true, 0, true, 4);
$allowed = $search(['warehouse_id' => $wh, 'ids' => (string) $oversell, 'stock' => 'available']);
check(count($allowed['data']) === 1 && (float) $allowed['data'][0]['available_stock'] === 4.0, 'configured warehouse overselling capacity is preserved');
$otherAgain = $search(['warehouse_id' => $other, 'ids' => (string) $global]);
check(count($otherAgain['data']) === 0, 'global SKU disable stays excluded across warehouse selections');
$overridden = eligibilityProduct('Override stops overselling');
DB::table('products')->where('id', $overridden)->update(['allow_overselling' => true, 'overselling_qty' => 10]);
eligibilityStock($overridden, $wh, true, 0, false, null);
$overrideOut = $search(['warehouse_id' => $wh, 'ids' => (string) $overridden, 'stock' => 'out-of-stock']);
check(count($overrideOut['data']) === 1, 'warehouse overselling false overrides product true for Out of stock');
$zeroLimit = eligibilityProduct('Zero allowance'); eligibilityStock($zeroLimit, $wh, true, 0, true, 0);
$zeroAvailable = $search(['warehouse_id' => $wh, 'ids' => (string) $zeroLimit, 'stock' => 'available']);
check(count($zeroAvailable['data']) === 0 && $zeroAvailable['total'] === 0, 'exhausted zero allowance is excluded before Available pagination');
$debt = eligibilityProduct('Exhausted allowance'); eligibilityStock($debt, $wh, true, -5, true, 3);
$exhausted = $search(['warehouse_id' => $wh, 'ids' => (string) $debt, 'stock' => 'available']);
check(count($exhausted['data']) === 0, 'negative stock consumes the overselling allowance instead of inventing capacity');
$low = eligibilityProduct('Low stock'); eligibilityStock($low, $wh, true, 2);
$lowResult = $search(['warehouse_id' => $wh, 'ids' => (string) $low, 'stock' => 'low-stock']);
check(count($lowResult['data']) === 1, 'low-stock threshold behavior remains unchanged');
echo "Order product eligibility checks completed.\n";

} finally {
    DB::rollBack();
}
