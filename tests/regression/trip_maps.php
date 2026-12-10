<?php

require __DIR__.'/bootstrap.php';
use App\Modules\Trips\Controllers\TripController;
use App\Modules\Trips\Controllers\TripMapSettingsController;
use App\Modules\Trips\Models\TripMapSetting;
use App\Modules\Trips\Services\TripMapConfiguration;
use App\Modules\Users\Models\User;
use Database\Seeders\TripPermissionsSeeder;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\HttpKernel\Exception\HttpException;

Artisan::call('migrate', ['--force' => true]);
Artisan::call('db:seed', ['--class' => TripPermissionsSeeder::class, '--force' => true]);
$envKey = 'AIza'.str_repeat('A', 35);
$savedKey = 'AIza'.str_repeat('B', 35);
config(['trips.google_maps_key' => $envKey, 'trips.google_map_id' => 'ENV_MAP_ID']);
$service = app(TripMapConfiguration::class);
$c = app(TripMapSettingsController::class);
$viewer = User::forceCreate(['name' => 'Map trip user', 'email' => 'map-viewer@example.invalid', 'password' => bcrypt('test')]);
$viewer->givePermissionTo('trips-use');
$admin = User::forceCreate(['name' => 'Map settings admin', 'email' => 'map-admin@example.invalid', 'password' => bcrypt('test')]);
$admin->givePermissionTo(['trips-use', 'trips-manage-maps']);
auth()->setUser($viewer);
function mapsDenied(Closure $fn, string $label): void
{
    try {
        $fn();
    } catch (HttpException $e) {
        check($e->getStatusCode() === 403, $label);

        return;
    }throw new RuntimeException('FAIL: '.$label);
}
mapsDenied(fn () => $c->show(requestFor([], 'GET'), $service), 'ordinary trip user cannot read settings status');
mapsDenied(fn () => $c->workspace(requestFor([], 'GET'), $service), 'settings page is permission protected');
mapsDenied(fn () => $c->preview(requestFor([], 'GET'), $service), 'map preview is permission protected');
mapsDenied(fn () => $c->update(requestFor([]), $service), 'ordinary trip user cannot replace map credentials');
check($service->browserConfig()['api_key'] === $envKey && $service->status()['key_source'] === 'environment', 'existing environment key remains the default');
$workspace = app(TripController::class)->workspace(requestFor([], 'GET'));
check($workspace->getOriginalContent()->getData()['tripMaps']['api_key'] === $envKey, 'Trips workspace receives resolved map configuration');
check(str_contains($workspace->headers->get('Cache-Control'), 'no-store'), 'Trips configuration response is not cached');
auth()->setUser($admin);
$bad = $c->update(requestFor(['version' => 0, 'enabled' => true, 'key_action' => 'replace', 'browser_key' => 'short', 'map_id' => 'MAP_1']), $service);
check($bad->getStatusCode() === 422 && TripMapSetting::count() === 0, 'invalid key is rejected without persisting settings');
$version = 0;
$save = function (array $values) use ($c, $service, &$version) {
    $r = $c->update(requestFor($values + ['version' => $version, 'enabled' => true, 'key_action' => 'keep', 'map_id' => 'MAP_1']), $service);
    if ($r->getStatusCode() === 200) {
        $version = $r->getData()->data->version;
    }

    return $r;
};
$response = $save(['key_action' => 'replace', 'browser_key' => $savedKey]);
check($response->getStatusCode() === 200, 'authorized admin can save a new browser key');
$raw = DB::table('employee_trip_map_settings')->value('api_key');
check($raw !== $savedKey && Crypt::decryptString($raw) === $savedKey, 'custom key is encrypted at rest');
check(! array_key_exists('api_key', TripMapSetting::find(1)->toArray()), 'model serialization hides decrypted credentials');
check(! str_contains($response->getContent(), $savedKey) && $response->getData()->data->masked_key === '••••••••BBBB', 'save response exposes only a masked key');
check($service->browserConfig()['api_key'] === $savedKey, 'trip maps use saved key immediately on the next page load');
$save(['enabled' => false]);
check($service->browserConfig()['api_key'] === '' && ! $service->browserConfig()['enabled'], 'disabling maps withholds browser key from trip display');
check(DB::table('employee_trip_map_settings')->value('api_key') === $raw, 'disabling display retains encrypted saved credentials');
$conflict = $c->update(requestFor(['version' => 1, 'enabled' => true, 'key_action' => 'clear', 'map_id' => null]), $service);
check($conflict->getStatusCode() === 409 && TripMapSetting::find(1)->version === $version, 'stale admin update cannot overwrite current settings');
$save(['key_action' => 'clear']);
check(! $service->status()['has_key'] && $service->browserConfig()['api_key'] === '', 'clear does not silently fall back to environment key');
$save(['key_action' => 'environment', 'map_id' => null]);
check($service->browserConfig()['api_key'] === $envKey && $service->browserConfig()['map_id'] === 'ENV_MAP_ID', 'environment reset restores existing key and map ID defaults');
check(DB::table('employee_trip_map_settings')->value('api_key') === null, 'environment reset removes custom credential');
$save(['key_action' => 'replace', 'browser_key' => $savedKey]);
DB::table('employee_trip_map_settings')->where('id', 1)->update(['api_key' => 'unreadable-encrypted-value']);
check($service->status()['key_error'] && $service->browserConfig()['api_key'] === '', 'unreadable encryption fails closed without crashing trip maps');
$save(['key_action' => 'replace', 'browser_key' => $savedKey]);
check(! $service->status()['key_error'], 'admin can replace an unreadable key');
DB::table('employee_trip_map_settings')->where('id', 1)->update(['api_key' => 'unreadable-encrypted-value']);
$save(['key_action' => 'environment']);
check($service->browserConfig()['api_key'] === $envKey, 'admin can reset an unreadable key to environment default');
$save(['key_action' => 'replace', 'browser_key' => $savedKey]);
$status = $c->show(requestFor([], 'GET'), $service);
check(! str_contains($status->getContent(), $savedKey) && str_contains($status->headers->get('Cache-Control'), 'no-store'), 'settings GET is masked and not cached');
$preview = $c->preview(requestFor([], 'GET'), $service);
check($preview->getOriginalContent()->getData()['maps']['api_key'] === $savedKey, 'authorized saved-map preview receives browser configuration');
check($preview->headers->get('Referrer-Policy') === 'strict-origin-when-cross-origin', 'preview preserves website referrer compatibility');
$badMap = $save(['map_id' => 'https://invalid.example/map']);
check($badMap->getStatusCode() === 422, 'invalid map ID is rejected');
$configBefore = config('trips.google_maps_key');
check($configBefore === $envKey, 'database edits never rewrite environment defaults');
// Authenticated API route must resolve before numeric trip binding.
auth()->forgetGuards();
$token = $admin->createToken('map-settings-test')->plainTextToken;
$kernel = app(Kernel::class);
$r = Request::create('/api/trips/maps-settings', 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer '.$token]);
$res = $kernel->handle($r);
check($res->getStatusCode() === 200 && ! str_contains($res->getContent(), $savedKey), 'Sanctum settings endpoint is routed correctly and masked');
$kernel->terminate($r, $res);
if ($previewPath = getenv('METIS_MAP_SETTINGS_PREVIEW')) {
    auth()->guard('web')->setUser($admin);
    $request = requestFor([], 'GET');
    $request->setLaravelSession(app('session')->driver());
    app()->instance('request', $request);
    $compiled = sys_get_temp_dir().'/trip-maps-compiled-'.bin2hex(random_bytes(3));
    mkdir($compiled, 0700, true);
    (new ReflectionProperty(app('blade.compiler'), 'cachePath'))->setValue(app('blade.compiler'), $compiled);
    register_shutdown_function(fn () => File::deleteDirectory($compiled));
    $html = $c->workspace($request, $service)->getContent();
    check(! str_contains($html, $savedKey), 'settings HTML never preloads full saved key');
    file_put_contents($previewPath, $html);
    file_put_contents($previewPath.'.state.json', json_encode($service->status()));
    check(true, 'map settings page renders with existing application layout');
}
$migration = require dirname(__DIR__, 2).'/database/migrations/trips/2026_12_07_000004_create_trip_map_settings.php';
$migration->down();
check($service->browserConfig()['api_key'] === $envKey, 'missing settings table gracefully uses environment defaults');
$migration->up();

// Mobile map uses the same scoped read access and existing configured browser key.
auth()->setUser($viewer);
$trip = App\Modules\Trips\Models\Trip::forceCreate([
    'user_id' => $viewer->id, 'active_user_id' => $viewer->id,
    'client_id' => (string) Illuminate\Support\Str::uuid(),
    'started_at' => now()->subMinute(), 'status' => 'active', 'approval_status' => 'draft',
]);
$trip->logs()->create(['client_id' => (string) Illuminate\Support\Str::uuid(), 'recorded_at' => now()->subSeconds(30), 'received_at' => now(), 'event' => 'location', 'latitude' => 19.1, 'longitude' => 72.9, 'accuracy_m' => 5]);
$map = app(TripController::class)->mobileMap(requestFor([], 'GET'), $trip, app(App\Modules\Trips\Services\TripDistance::class), $service);
check(str_contains($map->getContent(), 'maps.googleapis.com/maps/api/js'), 'mobile map renders Google Maps with configured backend key');
check(str_contains($map->headers->get('Cache-Control'), 'no-store'), 'mobile map route evidence is not cached');
check(count($map->getOriginalContent()->getData()['summary']['segments']) === 1, 'mobile map uses backend verified route segments');
$outsider = User::forceCreate(['name' => 'Map outsider', 'email' => 'mobile-map-outsider@example.invalid', 'password' => bcrypt('test')]);
$outsider->givePermissionTo('trips-use');
auth()->setUser($outsider);
try {
    app(TripController::class)->mobileMap(requestFor([], 'GET'), $trip, app(App\Modules\Trips\Services\TripDistance::class), $service);
    throw new RuntimeException('Unrelated user accessed private trip map');
} catch (HttpException $error) {
    check($error->getStatusCode() === 404, 'mobile map rejects trips outside the authorized team scope');
}
