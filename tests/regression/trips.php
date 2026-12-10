<?php

require __DIR__.'/bootstrap.php';
use App\Modules\Trips\Controllers\TripController;
use App\Modules\Trips\Models\Trip;
use App\Modules\Trips\Models\TripPhoto;
use App\Modules\Trips\Services\TripDistance;
use App\Modules\Users\Models\Role;
use App\Modules\Users\Models\Team;
use App\Modules\Users\Models\User;
use Database\Seeders\TripPermissionsSeeder;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;

Artisan::call('migrate', ['--force' => true]);
Artisan::call('db:seed', ['--class' => TripPermissionsSeeder::class, '--force' => true]);
$a = User::forceCreate(['name' => 'Trip employee', 'email' => 'trip-a@example.invalid', 'password' => bcrypt('test')]);
$b = User::forceCreate(['name' => 'Other employee', 'email' => 'trip-b@example.invalid', 'password' => bcrypt('test')]);
$a->givePermissionTo('trips-use');
$b->givePermissionTo('trips-use');
auth()->setUser($a);
$c = app(TripController::class);
$start = now()->subHour()->startOfSecond();
function denied(Closure $fn, string $label): void
{
    try {
        $fn();
    } catch (HttpException $e) {
        check(in_array($e->getStatusCode(), [403, 404]), $label);

        return;
    }throw new RuntimeException('Not denied: '.$label);
}
$client = (string) Str::uuid();
$payload = ['client_id' => $client, 'started_at' => $start->copy()->utc()->toIso8601String(), 'start_odometer_km' => 100, 'purpose' => 'Test route'];
$t = $c->store(requestFor($payload))->getData()->data;
$trip = Trip::findOrFail($t->id);
check($trip->user_id === $a->id && $trip->status === 'active', 'start creates only the authenticated employee trip');
check($c->store(requestFor($payload))->getData()->data->id === $trip->id, 'start retries are idempotent');
invalid(fn () => $c->store(requestFor(array_replace($payload, ['client_id' => (string) Str::uuid()]))), 'only one active trip per employee');
$log = fn ($minute, $lat, $lon, $extra = []) => array_replace(['client_id' => (string) Str::uuid(), 'recorded_at' => $start->copy()->addMinutes($minute)->utc()->toIso8601String(), 'event' => 'location', 'latitude' => $lat, 'longitude' => $lon, 'accuracy_m' => 10, 'battery_percent' => 80, 'is_online' => false], $extra);
$logs = [$log(0, 0, 0), $log(1, 0, 0.001), $log(2, 0, 0.002)];
$result = $c->logs(requestFor(['logs' => array_reverse($logs)]), $trip);
check($result['accepted'] === 3, 'offline out-of-order batch accepted');
check($c->logs(requestFor(['logs' => $logs]), $trip)['duplicates'] === 3, 'duplicate log retries are immutable and do not inflate distance');
$s = $c->show(requestFor([], 'GET'), $trip, app(TripDistance::class))['summary'];
check(abs($s['gps_distance_km'] - 0.222) < 0.002, 'GPS distance follows timestamp order and supports zero coordinates');
check($s['last_log']->is_online === false && $s['last_log']->battery_percent === 80, 'device telemetry retained');
invalid(fn () => $c->logs(requestFor(['logs' => [$log(3, 100, 0)]]), $trip), 'reject invalid coordinates');
invalid(fn () => $c->logs(requestFor(['logs' => [$log(3, 0, 0, ['trip_id' => 999])]]), $trip), 'reject unknown mass-assignment keys');
invalid(fn () => $c->logs(requestFor(['logs' => [$log(-1, 0, 0)]]), $trip), 'reject pre-trip logs');
invalid(fn () => $c->logs(requestFor(['logs' => [$log(3, 0, null)]]), $trip), 'reject missing coordinate pair');
$before = $trip->logs()->count();
invalid(fn () => $c->logs(requestFor(['logs' => [$log(3, 0, .003), $log(-1, 0, 0)]]), $trip), 'invalid batches roll back atomically');
check($trip->logs()->count() === $before, 'no partial log batch persists');
$bad = $log(3, 0, 1, ['accuracy_m' => 1000]);
$mock = $log(4, 0, 2, ['is_mock_location' => true]);
$jump = $log(6, 30, 30);
$gap = $log(30, 30, .1);
$c->logs(requestFor(['logs' => [$bad, $mock, $log(5, 0, .003), $jump, $gap]]), $trip);
$s = $c->show(requestFor([], 'GET'), $trip, app(TripDistance::class))['summary'];
check($s['excluded_logs'] === 2 && $s['route_gaps'] === 2, 'poor accuracy, mock locations, impossible jumps and gaps split route');
auth()->setUser($b);
denied(fn () => $c->show(requestFor([], 'GET'), $trip, app(TripDistance::class)), 'other employees cannot read trips');
denied(fn () => $c->logs(requestFor(['logs' => $logs]), $trip), 'other employees cannot upload logs');
check($c->index(requestFor([], 'GET'))->total() === 0, 'employee index hides other trips');
$b->givePermissionTo('trips-view-team');
$b->unsetRelation('permissions');
check($c->index(requestFor([], 'GET'))->total() === 1, 'authorized global trip reviewer can see trips');
denied(fn () => $c->end(requestFor(['ended_at' => now()->toIso8601String()]), $trip), 'reviewers cannot close someone else’s trip');
auth()->setUser($a);
invalid(fn () => $c->end(requestFor(['ended_at' => $start->copy()->addMinute()->toIso8601String()]), $trip), 'end time cannot precede existing logs');
invalid(fn () => $c->end(requestFor(['ended_at' => now()->toIso8601String(), 'end_odometer_km' => 99]), $trip), 'odometer cannot go backwards');
$end = now()->startOfSecond()->toIso8601String();
$finish = ['ended_at' => $end, 'end_odometer_km' => 125];
$c->end(requestFor($finish), $trip);
$c->end(requestFor($finish), $trip);
check($trip->fresh()->status === 'completed' && $trip->fresh()->active_user_id === null, 'end is idempotent and releases active-trip slot');
invalid(fn () => $c->end(requestFor(array_replace($finish, ['end_odometer_km' => 126])), $trip), 'end retry cannot overwrite completed trip');
check($c->logs(requestFor(['logs' => [$log(10, 30, 30)]]), $trip)['accepted'] === 1, 'delayed offline logs within completed trip accepted');
invalid(fn () => $c->logs(requestFor(['logs' => [array_replace($log(10, 0, 0), ['recorded_at' => now()->addHour()->toIso8601String()])]]), $trip), 'reject future telemetry');
$trip->refresh();
$s = $c->show(requestFor([], 'GET'), $trip, app(TripDistance::class))['summary'];
check($s['odometer_distance_km'] === 25.0, 'odometer remains separate from GPS distance');
$tmp = sys_get_temp_dir().'/trip-test-'.bin2hex(random_bytes(4));
mkdir($tmp);
config(['filesystems.disks.local.root' => $tmp]);
Storage::forgetDisk('local');
register_shutdown_function(fn () => File::deleteDirectory($tmp));
$file = $tmp.'/image.png';
file_put_contents($file, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jGZkAAAAASUVORK5CYII='));
$r = requestFor(['kind' => 'end', 'odometer_km' => 125]);
$r->files->set('photo', new UploadedFile($file, 'odometer.png', 'image/png', null, true));
$p = $c->photo($r, $trip)->getData()->data;
$photo = TripPhoto::findOrFail($p->id);
check(! isset($p->path) && Storage::disk('local')->exists($photo->path), 'photos stored privately with no storage path exposure');
check($c->download(requestFor([], 'GET'), $trip, $photo)->getStatusCode() === 200, 'owner can retrieve trip photo');
auth()->setUser($b);
$b->revokePermissionTo('trips-view-team');
$b->unsetRelation('permissions');
denied(fn () => $c->download(requestFor([], 'GET'), $trip, $photo), 'photo retrieval enforces trip visibility');
check(DB::table('employee_trips')->count() === 1, 'tests touch only isolated trip data');

// Team-scoped reviewer permissions cannot cross existing LOB boundaries.
$team = Team::create(['name' => 'Trip test scope', 'code' => 'TRIP', 'state_name' => 'Gujarat']);
setPermissionsTeamId($team->id);
$role = Role::create(['name' => 'Trip scope reviewer', 'guard_name' => 'web', 'team_id' => $team->id]);
$role->givePermissionTo(['trips-use', 'trips-view-team']);
$reviewer = User::forceCreate(['name' => 'Scoped reviewer', 'email' => 'trip-scope@example.invalid', 'password' => bcrypt('test')]);
$reviewer->assignRole($role);
auth()->setUser($reviewer);
check($c->index(requestFor([], 'GET'))->total() === 0, 'team reviewer cannot see outside LOB');
denied(fn () => $c->show(requestFor([], 'GET'), $trip, app(TripDistance::class)), 'trip detail blocks cross-LOB reviewer');
$a->assignRole($role);
check($c->index(requestFor([], 'GET'))->total() === 1, 'team reviewer sees employee assigned to same LOB');
setPermissionsTeamId(null);
$a = User::findOrFail($a->id);

// Exercise the registered mobile route through authentication, middleware and binding.
auth()->forgetGuards();
$token = $a->createToken('trip-regression')->plainTextToken;
$kernel = app(Kernel::class);
$r = Request::create('/api/trips/'.$trip->id, 'GET', [], [], [], ['HTTP_ACCEPT' => 'application/json', 'HTTP_AUTHORIZATION' => 'Bearer '.$token]);
$response = $kernel->handle($r);
check($response->getStatusCode() === 200, 'Sanctum mobile endpoint resolves trip binding and permission middleware');
$kernel->terminate($r, $response);

if ($preview = getenv('METIS_TRIP_PREVIEW')) {
    auth()->guard('web')->setUser($a);
    $request = requestFor([], 'GET');
    $request->setLaravelSession(app('session')->driver());
    app()->instance('request', $request);
    $compiled = sys_get_temp_dir().'/trip-compiled-'.bin2hex(random_bytes(4));
    mkdir($compiled, 0700, true);
    (new ReflectionProperty(app('blade.compiler'), 'cachePath'))->setValue(app('blade.compiler'), $compiled);
    register_shutdown_function(fn () => File::deleteDirectory($compiled));
    file_put_contents($preview,view('trips.index')->render());
    check(true,'trip workspace renders with existing application layout');
}
