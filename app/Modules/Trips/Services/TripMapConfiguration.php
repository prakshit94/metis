<?php

namespace App\Modules\Trips\Services;

use App\Modules\Trips\Models\TripMapSetting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Schema;

class TripMapConfiguration
{
    private function resolved(): array
    {
        $ready = Schema::hasTable('employee_trip_map_settings');
        $row = $ready ? TripMapSetting::find(1) : null;
        $source = (! $row || $row->use_env_key) ? 'environment' : 'saved';
        $error = false;
        try {
            $key = $source === 'environment' ? (string) config('trips.google_maps_key', '') : (string) ($row->api_key ?? '');
        } catch (DecryptException) {
            $key = '';
            $error = true;
        }

        return ['ready' => $ready, 'row' => $row, 'api_key' => $key, 'source' => $source, 'key_error' => $error, 'enabled' => $row?->enabled ?? true, 'map_id' => $row?->map_id ?: (config('trips.google_map_id') ?: 'DEMO_MAP_ID')];
    }

    public function browserConfig(): array
    {
        $c = $this->resolved();

        return ['enabled' => $c['enabled'], 'api_key' => $c['enabled'] ? $c['api_key'] : '', 'map_id' => $c['map_id']];
    }

    public function status(): array
    {
        $c = $this->resolved();

        return ['storage_ready' => $c['ready'], 'enabled' => $c['enabled'], 'has_key' => $c['api_key'] !== '', 'masked_key' => $c['api_key'] !== '' ? '••••••••'.substr($c['api_key'], -4) : null,
            'key_source' => $c['source'], 'key_error' => $c['key_error'], 'map_id' => $c['map_id'], 'version' => $c['row']?->version ?? 0, 'updated_at' => $c['row']?->updated_at?->toIso8601String()];
    }
}
