<?php

namespace App\Modules\Trips\Models;

use App\Modules\Users\Models\User;
use Illuminate\Database\Eloquent\Model;

class TripReview extends Model
{
    protected $table = 'employee_trip_reviews';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
