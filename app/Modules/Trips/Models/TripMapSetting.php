<?php

namespace App\Modules\Trips\Models;

use Illuminate\Database\Eloquent\Model;

class TripMapSetting extends Model
{
    protected $table = 'employee_trip_map_settings';

    public $incrementing = false;

    protected $fillable = ['enabled', 'use_env_key', 'api_key', 'map_id', 'version', 'updated_by'];

    protected $hidden = ['api_key'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'use_env_key' => 'boolean', 'api_key' => 'encrypted', 'version' => 'integer'];
    }
}
