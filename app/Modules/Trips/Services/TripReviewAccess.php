<?php

namespace App\Modules\Trips\Services;

use App\Modules\Trips\Models\Trip;
use App\Modules\Users\Models\User;

class TripReviewAccess
{
    public function allowed(User $reviewer, Trip $trip): bool
    {
        if ((int) $trip->user_id === (int) $reviewer->id) {
            return $reviewer->hasRole('Super Admin');
        }

        return $reviewer->can('trips-approve') || User::whereKey($trip->user_id)
            ->where('manager_id', $reviewer->id)->exists();
    }
}
