<?php

// Controller regression with an in-memory session and a query stub: no database is opened.
require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Modules\Users\Controllers\AuthController;
use App\Modules\Users\Models\User;
use Illuminate\Database\Connection;
use Illuminate\Database\ConnectionResolver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\TransientToken;

function channelCheck(bool $ok, string $message): void {
    if (!$ok) throw new RuntimeException($message);
    echo 'PASS: '.$message.PHP_EOL;
}

$connection = new class(null) extends Connection {
    public int $attendanceReads = 0;
    public function select($query, $bindings = [], $useReadPdo = true) {
        if (!str_contains($query, 'attendances')) throw new RuntimeException('Unexpected query in logout test');
        $this->attendanceReads++;
        return []; // No open attendance fixture; never executes SQL or connects a PDO.
    }
};
$resolver = new ConnectionResolver(['fixture' => $connection]);
$resolver->setDefaultConnection('fixture');
$originalResolver = Model::getConnectionResolver();
Model::setConnectionResolver($resolver);
try {
    foreach (['native-token', 'browser-api', 'browser-web'] as $channel) {
        $user = new User;
        $user->setRawAttributes(['id' => 7, 'name' => 'Channel fixture']);
        $token = $channel === 'native-token'
            ? new class extends PersonalAccessToken {
                public bool $revoked = false;
                public function delete() { $this->revoked = true; return true; }
            }
            : new TransientToken;
        $user->withAccessToken($token);
        $guard = new class($user) {
            public int $logouts = 0;
            public function __construct(private User $actor) {}
            public function user() { return $this->actor; }
            public function logout() { $this->logouts++; }
        };
        Auth::swap(new class($guard) {
            public function __construct(private object $web) {}
            public function guard($name) { return $this->web; }
        });
        $request = Request::create($channel === 'browser-web' ? '/admin/logout' : '/api/auth/logout', 'POST', [], [], [], $channel === 'browser-web' ? [] : ['HTTP_ACCEPT' => 'application/json']);
        $request->setUserResolver(fn () => $user);
        $session = new Store('logout-fixture', new ArraySessionHandler(120));
        $session->start();
        $session->put('fixture_marker', 'browser-session');
        $oldSessionId = $session->getId();
        $request->setLaravelSession($session);
        $response = (new AuthController)->logout($request);
        if ($channel === 'native-token') {
            channelCheck($token->revoked && $guard->logouts === 0, 'native logout revokes its token without logging out web');
            channelCheck($session->get('fixture_marker') === 'browser-session' && $session->getId() === $oldSessionId, 'native logout preserves the independent browser session');
        } else {
            channelCheck($guard->logouts === 1 && !$session->has('fixture_marker') && $session->getId() !== $oldSessionId, $channel.' invalidates the web session without deleting a transient token');
        }
        channelCheck($response->getStatusCode() === ($channel === 'browser-web' ? 302 : 200), $channel.' returns the appropriate redirect or JSON response');
    }
    channelCheck($connection->attendanceReads === 3, 'existing attendance checkout lookup retained for each channel; no real database queried');
} finally {
    Model::setConnectionResolver($originalResolver);
}
