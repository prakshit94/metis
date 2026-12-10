<?php

namespace App\Modules\Trips\Models;

use Illuminate\Database\Eloquent\Model;

class TripVisit extends Model
{
    protected $table = 'employee_trip_visits';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['visited_at' => 'datetime'];
    }
}
