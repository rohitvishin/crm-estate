<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WalkIn;
use App\Support\SingleOrganization;

class WalkInPolicy
{
    public function __construct(private readonly SingleOrganization $organization) {}

    public function viewAny(User $user): bool
    {
        return $this->isActive($user) && $user->hasPermission('walk-ins.view');
    }

    public function view(User $user, WalkIn $walkIn): bool
    {
        return $this->isActive($user) && $this->belongsToOrganization($walkIn) && $user->hasPermission('walk-ins.view');
    }

    public function create(User $user): bool
    {
        return $this->isActive($user)
            && $user->hasPermission('walk-ins.view')
            && $user->hasPermission('walk-ins.create');
    }

    public function update(User $user, WalkIn $walkIn): bool
    {
        return $this->isActive($user) && $this->belongsToOrganization($walkIn)
            && $user->hasPermission('walk-ins.view') && $user->hasPermission('walk-ins.edit');
    }

    public function delete(User $user, WalkIn $walkIn): bool
    {
        return $this->isActive($user) && $this->belongsToOrganization($walkIn)
            && $user->hasPermission('walk-ins.view') && $user->hasPermission('walk-ins.delete');
    }

    public function convert(User $user, WalkIn $walkIn): bool
    {
        return $this->isActive($user) && $this->belongsToOrganization($walkIn)
            && $user->hasPermission('walk-ins.view') && $user->hasPermission('walk-ins.convert');
    }

    public function overrideDuplicates(User $user): bool
    {
        return $this->isActive($user)
            && $user->hasPermission('walk-ins.view')
            && $user->hasPermission('walk-ins.duplicates.override');
    }

    private function isActive(User $user): bool
    {
        return $user->status === 'active';
    }

    private function belongsToOrganization(WalkIn $walkIn): bool
    {
        return (int) $walkIn->organization_id === $this->organization->id();
    }
}
