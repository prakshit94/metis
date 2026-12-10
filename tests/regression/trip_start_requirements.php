<?php
// Validation-only checks: no database records are created or modified.
require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$method = new ReflectionMethod(App\Modules\Trips\Controllers\TripController::class, 'validateStart');
$controller = app(App\Modules\Trips\Controllers\TripController::class);
$path = tempnam(sys_get_temp_dir(), 'trip-start-');
file_put_contents($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
$photo = new Illuminate\Http\UploadedFile($path, 'odometer.png', 'image/png', null, true);
$base = ['client_id' => (string) Illuminate\Support\Str::uuid(), 'started_at' => now()->subMinute()->toIso8601String()];
function validateStartPayload(array $data, array $files = []): array
{
    global $method, $controller;
    $request = Illuminate\Http\Request::create('/api/trips', 'POST', $data, [], $files);
    return $method->invoke($controller, $request);
}
function rejectsStart(array $data, array $files, string $field): void
{
    try {validateStartPayload($data, $files);} catch (Illuminate\Validation\ValidationException $error) {
        if (!isset($error->errors()[$field])) throw new RuntimeException('Wrong validation field: '.$field);
        echo 'PASS: rejects '.$field."\n";
        return;
    }
    throw new RuntimeException('Expected rejection: '.$field);
}
try {
    rejectsStart($base, ['photo' => $photo], 'start_odometer_km');
    rejectsStart($base + ['start_odometer_km' => 10], [], 'photo');
    rejectsStart($base + ['start_odometer_km' => -1], ['photo' => $photo], 'start_odometer_km');
    rejectsStart($base + ['start_odometer_km' => '10.123'], ['photo' => $photo], 'start_odometer_km');
    $validated = validateStartPayload($base + ['start_odometer_km' => '0'], ['photo' => $photo]);
    if ($validated['start_odometer_km'] !== '0' || !isset($validated['photo'])) throw new RuntimeException('Valid start rejected');
    echo "PASS: zero reading and valid odometer photo accepted\n";
} finally {unlink($path);}
