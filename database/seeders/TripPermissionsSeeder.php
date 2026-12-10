<?php

namespace Database\Seeders;

use App\Modules\Users\Models\Permission;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class TripPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['trips-use', 'trips-view-team', 'trips-approve', 'trips-manage-settings', 'trips-permanent-delete', 'trips-manage-maps'] as $name) {
            if (! Permission::withTrashed()->where('name', $name)->where('guard_name', 'web')->exists()) {
                Permission::findOrCreate($name, 'web');
            }
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
