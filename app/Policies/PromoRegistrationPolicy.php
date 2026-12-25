<?php

namespace App\Policies;

use App\Models\PromoRegistration;
use App\Models\Staff;
use App\Policies\Concerns\DeniesDemoMutations;

class PromoRegistrationPolicy
{
    use DeniesDemoMutations;

    public function viewAny(Staff $staff): bool
    {
        return $staff->can('view_any_promo::registration');
    }

    public function update(Staff $staff, PromoRegistration $registration): bool
    {
        return $this->viewAny($staff) && $staff->can('update_promo::registration');
    }

    public function delete(Staff $staff, PromoRegistration $registration): bool
    {
        return $staff->hasRole('super_admin');
    }
}
