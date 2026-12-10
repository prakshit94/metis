<?php

namespace App\Modules\Trips\Models;

use Illuminate\Database\Eloquent\Model;

class TripPhoto extends Model
{
    protected $table = 'employee_trip_photos';

    protected $guarded = ['id'];

    protected $hidden = ['path'];

    protected function casts(): array
    {
        return ['captured_at' => 'datetime', 'odometer_km' => 'decimal:2'];
    }
}
