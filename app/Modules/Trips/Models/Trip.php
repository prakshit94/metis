<?php

namespace App\Modules\Trips\Models;

use App\Modules\Users\Models\User;
use Illuminate\Database\Eloquent\Model;

class Trip extends Model
{
    protected $table = 'employee_trips';

    protected $guarded = ['id'];

    protected $hidden = ['active_user_id'];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'ended_at' => 'datetime', 'start_odometer_km' => 'decimal:2', 'end_odometer_km' => 'decimal:2', 'submitted_at' => 'datetime', 'reviewed_at' => 'datetime'];
    }

    public function employee()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function logs()
    {
        return $this->hasMany(TripLog::class);
    }

    public function photos()
    {
        return $this->hasMany(TripPhoto::class);
    }

    public function visits()
    {
        return $this->hasMany(TripVisit::class);
    }

    public function reviews()
    {
        return $this->hasMany(TripReview::class);
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
