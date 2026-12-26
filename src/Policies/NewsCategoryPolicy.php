<?php

namespace AdamMarshall\FilamentCms\Policies;

use AdamMarshall\FilamentCms\Models\NewsCategory;
use Illuminate\Foundation\Auth\User;

/**
 * Categories have no permission of their own: they're for anyone who can manage news.
 */
class NewsCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(config('filament-cms.permissions.news'));
    }

    public function view(User $user, NewsCategory $category): bool
    {
        return $user->can(config('filament-cms.permissions.news'));
    }

    public function create(User $user): bool
    {
        return $user->can(config('filament-cms.permissions.news'));
    }

    public function update(User $user, NewsCategory $category): bool
    {
        return $user->can(config('filament-cms.permissions.news'));
    }

    public function delete(User $user, NewsCategory $category): bool
    {
        return $user->can(config('filament-cms.permissions.news'));
    }

    public function reorder(User $user): bool
    {
        return $user->can(config('filament-cms.permissions.news'));
    }
}
