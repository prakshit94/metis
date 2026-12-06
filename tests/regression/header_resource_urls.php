<?php

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

function resourceCheck(bool $ok, string $message): void {
    if (!$ok) throw new RuntimeException($message);
    echo 'PASS: '.$message.PHP_EOL;
}

$root = sys_get_temp_dir().'/metis-photo-'.bin2hex(random_bytes(5));
mkdir($root.'/users/photos', 0700, true);
file_put_contents($root.'/users/photos/existing.jpg', 'fixture');
config(['filesystems.disks.public.driver' => 'local', 'filesystems.disks.public.root' => $root]);
Illuminate\Support\Facades\Storage::forgetDisk('public');
try {
    resourceCheck(App\Services\UserPhotoUrl::resolve('http://old.example/storage/users/photos/existing.jpg') === '/storage/users/photos/existing.jpg', 'existing upload uses current origin');
    resourceCheck(App\Services\UserPhotoUrl::resolve('http://old.example/storage/users/photos/missing.jpg') === null, 'missing upload uses placeholder without a remote request');
    resourceCheck(App\Services\UserPhotoUrl::resolve('/storage/users/photos/%2e%2e%2fsecret') === null, 'encoded traversal is rejected');
    resourceCheck(App\Services\UserPhotoUrl::resolve('/storage/users/photos/%2e%2e') === null, 'encoded parent directory is rejected');
    resourceCheck(App\Services\UserPhotoUrl::resolve('https://cdn.example/avatar.jpg') === 'https://cdn.example/avatar.jpg', 'unrelated external avatars remain unchanged');
    config(['filesystems.disks.public.driver' => 's3']);
    resourceCheck(App\Services\UserPhotoUrl::resolve('https://cdn.example/storage/users/photos/photo.jpg') === 'https://cdn.example/storage/users/photos/photo.jpg', 'remote storage URLs remain unchanged');
} finally {
    unlink($root.'/users/photos/existing.jpg');
    rmdir($root.'/users/photos'); rmdir($root.'/users'); rmdir($root);
}

$manifest = json_decode(file_get_contents(public_path('manifest.json')), true, flags: JSON_THROW_ON_ERROR);
foreach ($manifest['icons'] as $icon) {
    resourceCheck($icon['type'] === 'image/svg+xml' && str_ends_with($icon['src'], '.svg') && str_contains(file_get_contents(public_path(ltrim($icon['src'], '/'))), '<svg'), 'manifest icon has a matching URL and image format');
}
