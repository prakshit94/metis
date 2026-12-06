<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Support\Facades\Storage;

final class UserPhotoUrl
{
    /** Old uploads may contain an absolute URL from a previous deployment. */
    public static function resolve(?string $photo): ?string
    {
        if (!$photo) return null;
        $path = parse_url($photo, PHP_URL_PATH);
        if (!is_string($path)) return null;
        $path = '/'.ltrim($path, '/');
        if (!str_starts_with($path, '/storage/users/photos/')
            || config('filesystems.disks.public.driver') !== 'local') return $photo;

        $name = substr($path, strlen('/storage/users/photos/'));
        $decoded = rawurldecode($name);
        if ($decoded === '' || preg_match('~[/\\\\\x00]~', $decoded)
            || in_array($decoded, ['.', '..'], true)) return null;
        // Missing uploads use the caller's placeholder without contacting the old host.
        return Storage::disk('public')->exists('users/photos/'.$decoded)
            ? '/storage/users/photos/'.$name : null;
    }
}
