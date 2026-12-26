<?php

namespace AdamMarshall\FilamentCms\Policies;

use AdamMarshall\FilamentCms\Models\NewsPost;
use Illuminate\Foundation\Auth\User;

class NewsPostPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(config('filament-cms.permissions.news'));
    }

    public function view(User $user, NewsPost $newsPost): bool
    {
        return $user->can(config('filament-cms.permissions.news'));
    }

    public function create(User $user): bool
    {
        return $user->can(config('filament-cms.permissions.news'));
    }

    public function update(User $user, NewsPost $newsPost): bool
    {
        return $user->can(config('filament-cms.permissions.news'));
    }

    public function delete(User $user, NewsPost $newsPost): bool
    {
        return $user->can(config('filament-cms.permissions.news'));
    }

    public function restore(User $user, NewsPost $newsPost): bool
    {
        return $user->can(config('filament-cms.permissions.news'));
    }

    public function forceDelete(User $user, NewsPost $newsPost): bool
    {
        return false;
    }
}
