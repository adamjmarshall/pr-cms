<?php

namespace AdamMarshall\FilamentCms\Policies;

use AdamMarshall\FilamentCms\Models\Page;
use Illuminate\Foundation\Auth\User;

class PagePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(config('filament-cms.permissions.pages'));
    }

    public function view(User $user, Page $page): bool
    {
        return $user->can(config('filament-cms.permissions.pages'));
    }

    public function create(User $user): bool
    {
        return $user->can(config('filament-cms.permissions.pages'));
    }

    public function update(User $user, Page $page): bool
    {
        return $user->can(config('filament-cms.permissions.pages'));
    }

    public function delete(User $user, Page $page): bool
    {
        return $user->can(config('filament-cms.permissions.pages'));
    }

    public function restore(User $user, Page $page): bool
    {
        return $user->can(config('filament-cms.permissions.pages'));
    }

    public function forceDelete(User $user, Page $page): bool
    {
        return false;
    }
}
