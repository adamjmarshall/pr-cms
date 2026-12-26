<?php

namespace AdamMarshall\FilamentCms\Policies;

use AdamMarshall\FilamentCms\Models\Link;
use Illuminate\Foundation\Auth\User;

class LinkPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(config('filament-cms.permissions.links'));
    }

    public function view(User $user, Link $link): bool
    {
        return $user->can(config('filament-cms.permissions.links'));
    }

    public function create(User $user): bool
    {
        return $user->can(config('filament-cms.permissions.links'));
    }

    public function update(User $user, Link $link): bool
    {
        return $user->can(config('filament-cms.permissions.links'));
    }

    public function delete(User $user, Link $link): bool
    {
        return $user->can(config('filament-cms.permissions.links'));
    }

    public function restore(User $user, Link $link): bool
    {
        return $user->can(config('filament-cms.permissions.links'));
    }

    public function forceDelete(User $user, Link $link): bool
    {
        return false;
    }
}
