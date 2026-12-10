<?php

namespace App\Modules\Trips\Controllers;

use App\Modules\Core\Controllers\Controller;
use App\Modules\Trips\Models\TripMapSetting;
use App\Modules\Trips\Services\TripMapConfiguration;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;

class TripMapSettingsController extends Controller
{
    private function manage(Request $r): void
    {
        abort_unless($r->user()->can('trips-manage-maps'), 403);
    }

    public function workspace(Request $r, TripMapConfiguration $config)
    {
        $this->manage($r);

        return response()->view('trips.maps-settings', ['maps' => $config->status()])->header('Cache-Control', 'private, no-store');
    }

    public function show(Request $r, TripMapConfiguration $config)
    {
        $this->manage($r);

        return response()->json(['data' => $config->status()])->header('Cache-Control', 'private, no-store');
    }

    public function preview(Request $r, TripMapConfiguration $config)
    {
        $this->manage($r);

        return response()->view('trips.maps-preview', ['maps' => $config->browserConfig()])->header('Cache-Control', 'private, no-store')->header('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function update(Request $r, TripMapConfiguration $config)
    {
        $this->manage($r);
        // Return JSON directly so invalid credentials are never flashed into a session.
        $validator = Validator::make($r->all(), ['version' => 'required|integer|min:0', 'enabled' => 'required|boolean', 'key_action' => 'required|in:keep,replace,environment,clear',
            'browser_key' => ['required_if:key_action,replace', 'nullable', 'string', 'min:20', 'max:200', 'regex:/\A[A-Za-z0-9_-]+\z/'],
            'map_id' => ['nullable', 'string', 'max:128', 'regex:/\A[A-Za-z0-9_-]+\z/']]);
        if ($validator->fails()) {
            return response()->json(['message' => 'Check the settings fields.', 'errors' => $validator->errors()], 422)->header('Cache-Control', 'private, no-store');
        }
        if (! Schema::hasTable('employee_trip_map_settings')) {
            return response()->json(['message' => 'Trip map settings storage is not ready. Run the Trips migrations.'], 503);
        }
        $v = $validator->validated();
        $result = DB::transaction(function () use ($v, $r) {
            DB::table('employee_trip_map_settings')->insertOrIgnore(['id' => 1, 'enabled' => true, 'use_env_key' => true, 'version' => 0, 'created_at' => now(), 'updated_at' => now()]);
            $row = TripMapSetting::whereKey(1)->lockForUpdate()->firstOrFail();
            if ($row->version !== (int) $v['version']) {
                return false;
            }
            if ($v['key_action'] !== 'keep') {
                // Clear the old ciphertext under the same lock before replacing it.
                // This also permits recovery after an application-key rotation.
                DB::table('employee_trip_map_settings')->where('id', 1)->update(['api_key' => null]);
                $row->refresh();
            }
            $row->enabled = $v['enabled'];
            $row->map_id = $v['map_id'] ?? null;
            if ($v['key_action'] === 'replace') {
                $row->use_env_key = false;
                $row->api_key = $v['browser_key'];
            } elseif ($v['key_action'] === 'environment') {
                $row->use_env_key = true;
                $row->api_key = null;
            } elseif ($v['key_action'] === 'clear') {
                $row->use_env_key = false;
                $row->api_key = null;
            }
            $row->version++;
            $row->updated_by = $r->user()->id;
            $row->save();

            return true;
        });
        if (! $result) {
            return response()->json(['message' => 'Settings changed in another session. Reload this page before saving.'], 409)->header('Cache-Control', 'private, no-store');
        }

        return response()->json(['message' => 'Google Maps settings saved. Reopen the Trips page to use the updated configuration.', 'data' => $config->status()])->header('Cache-Control', 'private, no-store');
    }
}
