<?php

namespace App\Modules\Trips\Models;

use Illuminate\Database\Eloquent\Model;

class TripLog extends Model
{
    protected $table = 'employee_trip_logs';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['recorded_at' => 'datetime', 'received_at' => 'datetime', 'latitude' => 'float', 'longitude' => 'float', 'accuracy_m' => 'float', 'metadata' => 'array', 'is_charging' => 'boolean', 'is_online' => 'boolean', 'gps_enabled' => 'boolean', 'is_mock_location' => 'boolean'];
    }
}
