<?php

require __DIR__.'/bootstrap.php';
use App\Modules\Trips\Controllers\TripOptionController;
use App\Modules\Trips\Models\Trip;
use App\Modules\Trips\Models\TripOption;
use App\Modules\Users\Models\User;
use Database\Seeders\TripPermissionsSeeder;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

Artisan::call('migrate', ['--force' => true]);
Artisan::call('db:seed', ['--class' => TripPermissionsSeeder::class, '--force' => true]);
$user = User::forceCreate(['name' => 'Catalog directory manager', 'email' => 'trip-directory@example.invalid', 'password' => bcrypt('test')]);
$user->givePermissionTo('trips-manage-settings');
auth()->setUser($user);
$c = app(TripOptionController::class);
function directoryDenied(Closure $fn, string $label): void
{
    try {
        $fn();
    } catch (HttpException $e) {
        check($e->getStatusCode() === 403, $label);

        return;
    }throw new RuntimeException('FAIL: '.$label);
}
$one = TripOption::create(['kind' => 'purpose', 'name' => 'Directory purpose one']);
$two = TripOption::create(['kind' => 'purpose', 'name' => 'Directory purpose two']);
$vehicle = TripOption::create(['kind' => 'vehicle', 'name' => 'Directory vehicle']);
$r = $c->bulk(requestFor(['kind' => 'purpose', 'action' => 'deactivate', 'ids' => [$one->id, $two->id]]));
check($r['affected'] === 2 && ! $one->fresh()->is_active && ! $two->fresh()->is_active, 'bulk deactivate updates selected catalog entries');
$c->bulk(requestFor(['kind' => 'purpose', 'action' => 'activate', 'ids' => [$one->id, $two->id]]));
check($one->fresh()->is_active && $two->fresh()->is_active, 'bulk activate works');
invalid(fn () => $c->bulk(requestFor(['kind' => 'purpose', 'action' => 'delete', 'ids' => [$one->id, $vehicle->id]])), 'bulk rejects IDs from another catalog');
check(! $one->fresh()->trashed(), 'cross-catalog batch leaves valid rows unchanged');
invalid(fn () => $c->bulk(requestFor(['kind' => 'purpose', 'action' => 'delete', 'ids' => [$one->id, 99999999]])), 'bulk rejects unknown IDs atomically');
$c->bulk(requestFor(['kind' => 'purpose', 'action' => 'delete', 'ids' => [$one->id]]));
check(TripOption::onlyTrashed()->whereKey($one->id)->exists(), 'bulk delete is recoverable');
invalid(fn () => $c->bulk(requestFor(['kind' => 'purpose', 'action' => 'deactivate', 'ids' => [$one->id, $two->id]])), 'mixed live/deleted mutation is rejected');
check($two->fresh()->is_active, 'invalid mixed batch rolls back without partial changes');
$c->bulk(requestFor(['kind' => 'purpose', 'action' => 'restore', 'ids' => [$one->id]]));
check(TripOption::find($one->id) !== null, 'bulk restore works');
invalid(fn () => $c->bulk(requestFor(['kind' => 'purpose', 'action' => 'restore', 'ids' => [$one->id]])), 'cannot restore live entries');
$c->bulk(requestFor(['kind' => 'purpose', 'action' => 'delete', 'ids' => [$one->id, $two->id]]));
directoryDenied(fn () => $c->bulk(requestFor(['kind' => 'purpose', 'action' => 'force-delete', 'ids' => [$one->id]])), 'permanent deletion requires its separate permission');
$user->givePermissionTo('trips-permanent-delete');
$user->unsetRelation('permissions');
$trip = Trip::create(['user_id' => $user->id, 'client_id' => (string) Str::uuid(), 'status' => 'completed', 'started_at' => now()->subHour(), 'purpose_id' => $one->id, 'purpose' => $one->name]);
invalid(fn () => $c->bulk(requestFor(['kind' => 'purpose', 'action' => 'force-delete', 'ids' => [$two->id, $one->id]])), 'permanent deletion protects referenced trip catalog entries');
check(TripOption::withTrashed()->whereKey($two->id)->exists(), 'protected permanent-delete batch remains atomic');
$c->bulk(requestFor(['kind' => 'purpose', 'action' => 'force-delete', 'ids' => [$two->id]]));
check(! TripOption::withTrashed()->whereKey($two->id)->exists(), 'authorized permanent deletion removes unreferenced archived entry');
check($trip->fresh()->purpose_id === $one->id, 'existing trip reference is preserved');
$rows = [['name' => 'CSV purpose A', 'description' => 'Comma, quoted description', 'sort_order' => 5, 'is_active' => true], ['name' => 'CSV purpose B', 'description' => null, 'sort_order' => 6, 'is_active' => false]];
$response = $c->import(requestFor(['kind' => 'purpose', 'rows' => $rows]));
check($response->getData()->created === 2, 'validated catalog import creates all rows');
check(TripOption::where('name', 'CSV purpose B')->first()->is_active === false, 'import retains inactive status');
invalid(fn () => $c->import(requestFor(['kind' => 'purpose', 'rows' => [['name' => 'CSV rollback new', 'sort_order' => 0, 'is_active' => true], $rows[0]]])), 'import rejects an existing name');
check(! TripOption::where('name', 'CSV rollback new')->exists(), 'failed import rolls back preceding inserts');
invalid(fn () => $c->import(requestFor(['kind' => 'purpose', 'rows' => [$rows[0], array_replace($rows[0], ['name' => 'csv PURPOSE a'])]])), 'CSV import rejects case-insensitive duplicates');
invalid(fn () => $c->import(requestFor(['kind' => 'purpose', 'rows' => [array_replace($rows[0], ['kind' => 'vehicle'])]])), 'CSV rows reject unvalidated fields');
$outsider = User::forceCreate(['name' => 'Directory unauthorized', 'email' => 'trip-directory-outsider@example.invalid', 'password' => bcrypt('test')]);
auth()->setUser($outsider);
directoryDenied(fn () => $c->bulk(requestFor(['kind' => 'vehicle', 'action' => 'delete', 'ids' => [$vehicle->id]])), 'unauthorized user cannot bulk change catalogs');
directoryDenied(fn () => $c->import(requestFor(['kind' => 'vehicle', 'rows' => $rows])), 'unauthorized user cannot import catalogs');
auth()->setUser($user);
$user->givePermissionTo('trips-use');
$user->unsetRelation('permissions');
auth()->forgetGuards();
$token = $user->createToken('directory-test')->plainTextToken;
$kernel = app(Kernel::class);
$r = Request::create('/api/trips/options/bulk', 'POST', [], [], [], ['HTTP_ACCEPT' => 'application/json', 'CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer '.$token], json_encode(['kind' => 'vehicle', 'action' => 'deactivate', 'ids' => [$vehicle->id]]));
$response = $kernel->handle($r);
check($response->getStatusCode() === 200, 'Sanctum bulk route resolves before option ID binding');
$kernel->terminate($r, $response);
if ($preview = getenv('METIS_TRIP_DIRECTORY_PREVIEW')) {
    auth()->guard('web')->setUser($user);
    $request = requestFor([], 'GET');
    $request->setLaravelSession(app('session')->driver());
    app()->instance('request', $request);
    $compiled = sys_get_temp_dir().'/trip-directory-compiled-'.bin2hex(random_bytes(3));
    mkdir($compiled, 0700, true);
    (new ReflectionProperty(app('blade.compiler'), 'cachePath'))->setValue(app('blade.compiler'), $compiled);
    register_shutdown_function(fn () => File::deleteDirectory($compiled));
    file_put_contents($preview,view('trips.settings')->render());
    check(true,'catalog directory renders with original application layout');
}
