<?php
require __DIR__.'/bootstrap.php';

use App\Modules\Users\Controllers\AuthController;
use App\Modules\Users\Models\User;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

Artisan::call('migrate', ['--force' => true]);
config(['session.driver' => 'database']);
$id = DB::table('users')->insertGetId(['name' => 'Channel test', 'email' => 'channels@example.invalid', 'password' => bcrypt('Example123!'), 'is_active' => 1]);
$otherId = DB::table('users')->insertGetId(['name' => 'Other', 'email' => 'other-channels@example.invalid', 'password' => bcrypt('Example123!'), 'is_active' => 1]);
$user = User::findOrFail($id);
$controller = app(AuthController::class);
$web = new ReflectionMethod($controller, 'issueWebSession');
$mobile = new ReflectionMethod($controller, 'issueMobileToken');
function browserRow(string $id, int $userId): void {
    DB::table('sessions')->insert(['id' => $id, 'user_id' => $userId, 'payload' => '', 'last_activity' => time()]);
}
function browserRequest(): Request {
    $request = Request::create('/login', 'POST');
    $session = new Store('channel-test', new ArraySessionHandler(120));
    $session->start();
    $request->setLaravelSession($session);
    app()->instance('session.store', $session);
    auth()->forgetGuards();
    return $request;
}
$oldToken = $user->createToken('old mobile')->plainTextToken;
$otherToken = User::findOrFail($otherId)->createToken('other mobile')->plainTextToken;
browserRow('old-browser', $id);
browserRow('other-browser', $otherId);
$rememberBefore = $user->getRememberToken();
$request = Request::create('/api/auth/login', 'POST', [], [], [], ['HTTP_X_APP_SOURCE' => 'mobile']);
$response = $mobile->invoke($controller, $request, $user);
$newToken = $response->getData(true)['token'];
check(Laravel\Sanctum\PersonalAccessToken::findToken($oldToken) === null, 'new mobile login revokes previous mobile token');
check(Laravel\Sanctum\PersonalAccessToken::findToken($newToken) !== null, 'new mobile token remains valid');
check(DB::table('sessions')->where('id', 'old-browser')->exists(), 'mobile login preserves browser session');
check($user->fresh()->getRememberToken() === $rememberBefore, 'mobile login preserves remember-me token');
$web->invoke($controller, browserRequest(), $user);
check(!DB::table('sessions')->where('id', 'old-browser')->exists(), 'new web login removes previous browser session');
check(Laravel\Sanctum\PersonalAccessToken::findToken($newToken) !== null, 'web login preserves mobile token');
$remember = $user->fresh()->getRememberToken();
browserRow('second-browser', $id);
$web->invoke($controller, browserRequest(), $user);
check(!DB::table('sessions')->where('id', 'second-browser')->exists(), 'subsequent web login replaces previous web session');
check($user->fresh()->getRememberToken() !== $remember, 'web replacement invalidates old remember cookies');
check(DB::table('sessions')->where('id', 'other-browser')->exists(), 'other account browser remains valid');
check(Laravel\Sanctum\PersonalAccessToken::findToken($otherToken) !== null, 'other account mobile remains valid');

// Native navigation must reflect effective gates, including computed direct-report access.
$identityRequest = Request::create('/api/auth/me');
$identityRequest->setUserResolver(fn () => $user);
$identity = $controller->me($identityRequest)->getData(true);
check(isset($identity['capabilities']) && is_bool($identity['capabilities']['analytics-view']), 'identity exposes boolean workspace capabilities');
User::whereKey($otherId)->update(['manager_id' => $id]);
$identity = $controller->me($identityRequest)->getData(true);
check($identity['capabilities']['trips-review-direct-reports'] === true, 'identity includes computed direct-report trip access');
check($identity['permissions'] === [], 'capability serialization does not create permission grants');
