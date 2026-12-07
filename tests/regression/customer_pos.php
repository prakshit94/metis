<?php

require __DIR__.'/bootstrap.php';

use App\Modules\Customers\Controllers\CustomerController;
use App\Modules\Orders\Controllers\OrderController;
use App\Modules\Users\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

Artisan::call('migrate', ['--force' => true]);
$user = User::forceCreate(['name' => 'Demo sales agent', 'email' => 'pos@example.invalid', 'password' => bcrypt('Test-only-password')]);
$user->assignRole(Role::findOrCreate('Super Admin', 'web'));
auth()->setUser($user);
$customerId = DB::table('parties')->insertGetId(['type' => 'customer', 'firstname' => 'Sample', 'lastname' => 'Customer', 'phone' => '9999999999', 'wallet_balance' => 250, 'created_by' => $user->id, 'created_at' => now()]);
$otherId = DB::table('parties')->insertGetId(['type' => 'customer', 'firstname' => 'Other customer']);
DB::table('warehouses')->insert(['name' => 'Central warehouse', 'status' => 'active', 'is_default' => true]);
DB::table('warehouses')->insert(['name' => 'Inactive warehouse', 'status' => 'inactive']);
foreach (['Plant nutrition', 'Crop protection', 'Seeds', 'Equipment'] as $index => $name) {
    DB::table('categories')->insert(['name' => $name, 'slug' => 'pos-category-'.$index]);
}

function posRequest(string $uri, string $accept = 'text/html'): Request
{
    $request = Request::create($uri, 'GET', [], [], [], ['HTTP_ACCEPT' => $accept]);
    $request->setUserResolver(fn () => auth()->user());
    $request->setLaravelSession(app('session')->driver());
    app()->instance('request', $request);
    return $request;
}
posRequest('/admin/orders/create?customer_id='.$customerId);
$original = app(OrderController::class)->create();
$request = posRequest('/admin/customers/'.$customerId);
$pos = app(CustomerController::class)->show($request, $customerId);
check($pos->name() === 'orders.create' && ($pos->getData()['customerPos'] ?? false), 'customer POS reuses the existing order workspace with presentation flag');
check(!isset($original->getData()['customerPos']), 'original order page has no POS presentation flag');
foreach (['warehouses', 'activeOffers', 'activeCoupons', 'categories', 'initialCustomer', 'initialOrder', 'initialCoupon', 'rescheduleReasons', 'cancelReasons', 'hideSidebar', 'lockSearch'] as $key) {
    $before = $original->getData()[$key]; $after = $pos->getData()[$key];
    if ($before instanceof Illuminate\Contracts\Support\Arrayable) $before = $before->toArray();
    if ($after instanceof Illuminate\Contracts\Support\Arrayable) $after = $after->toArray();
    check($before === $after, 'POS preserves original '.$key.' data');
}
$compiled = sys_get_temp_dir().'/metis-pos-views-'.bin2hex(random_bytes(4));
mkdir($compiled, 0700, true);
config(['view.compiled' => $compiled]);
(new ReflectionProperty(app('blade.compiler'), 'cachePath'))->setValue(app('blade.compiler'), $compiled);
register_shutdown_function(fn () => Illuminate\Support\Facades\File::deleteDirectory($compiled));
$html = $pos->render();
$originalHtml = $original->render();
if ($preview = getenv('METIS_ORDER_PREVIEW')) {
    file_put_contents($preview, preg_replace('~https?://(?:localhost|127\.0\.0\.1)(?::\d+)?/~', '/', $originalHtml));
}
check(str_contains($html, 'pos-command-bar') && !str_contains($originalHtml, 'pos-command-bar'), 'POS toolbar and styles apply only to customer page');
foreach (['orderDetailModal', 'orderReviewModal', 'actionBlockedModal', 'promotionsModal', 'fetchServerQuote', 'saveOrderData', 'open-call-tagging-modal', 'open-add-customer-modal', 'open-complaint-modal'] as $feature) {
    check(str_contains($html, $feature), 'POS retains '.$feature);
}
$factory = fn ($output) => explode('</script>', substr($output, strpos($output, 'function createOrderApp(')), 2)[0];
check($factory($html) === $factory($originalHtml), 'POS and original page render identical order methods and calculations');
if ($preview = getenv('METIS_WORKSPACE_PREVIEW')) {
    file_put_contents($preview, preg_replace('~https?://(?:localhost|127\.0\.0\.1)(?::\d+)?/~', '/', $html));
}
$request = posRequest('/admin/customers/'.$customerId.'?customer_id='.$otherId.'&order_id=999999');
$view = app(CustomerController::class)->show($request, $customerId);
check($view->getData()['initialCustomer']->id === $customerId && $view->getData()['initialOrder'] === null, 'query cannot switch route customer or enable order editing');
$request = posRequest('/admin/customers/'.$customerId, 'application/json');
check(app(CustomerController::class)->show($request, $customerId)->getData(true)['data']['id'] === $customerId, 'JSON customer refresh remains unchanged');
$request = posRequest('/api/customers/'.$customerId);
check(app(CustomerController::class)->show($request, $customerId)->name() === 'customers.show', 'API response without JSON header retains its original behavior');
$user->removeRole('Super Admin');
foreach (['customer-view', 'orders.create'] as $permission) Permission::findOrCreate($permission, 'web');
$user->givePermissionTo('customer-view');
$request = posRequest('/admin/customers/'.$customerId);
check(app(CustomerController::class)->show($request, $customerId)->name() === 'customers.show', 'read-only customer viewers retain their original profile UI');
$user->givePermissionTo('orders.create');
try {
    $request = posRequest('/admin/customers/'.$otherId);
    app(CustomerController::class)->show($request, $otherId);
    throw new RuntimeException('Ownership guard bypassed');
} catch (Illuminate\Database\Eloquent\ModelNotFoundException $error) {
    check(true, 'ownership visibility remains enforced before POS loading');
}
posRequest('/admin/orders/create?order_id=999999');
try {
    app(OrderController::class)->create();
    throw new RuntimeException('Edit guard bypassed');
} catch (Symfony\Component\HttpKernel\Exception\HttpException $error) {
    check($error->getStatusCode() === 403, 'order edit permission remains enforced');
}
