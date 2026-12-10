<?php

namespace App\Modules\Trips\Services;

use App\Modules\Customers\Models\Party;
use App\Modules\Users\Models\User;

class TripCustomers
{
    public function allowed(User $user): bool
    {
        return $user->can('customer-view') || $user->can('orders.create') || $user->can('view_all_customer');
    }

    public function query(User $user)
    {
        abort_unless($this->allowed($user), 403, 'Customer access permission is required to select customers.');
        $global = $user->hasRole(['Super Admin', 'Admin']) || $user->can('view-all-data') || $user->can('view_all_customer');
        $state = $user->lob_state_name;

        return Party::query()->where('type', 'customer')->where('is_active', true)
            ->when(! $global, fn ($q) => $q->where('created_by', $user->id))
            ->when($state, fn ($q) => $q->whereHas('addresses', fn ($a) => $a->where('is_default', true)->where('state', $state)));
    }
}
