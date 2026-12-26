<?php

namespace AdamMarshall\FilamentCms\Policies;

use AdamMarshall\FilamentCms\Models\Image;
use Illuminate\Foundation\Auth\User;

/**
 * The library has no permission of its own: it's for anyone who can edit pages or news.
 */
class ImagePolicy
{
    public function viewAny(User $user): bool
    {
        return $this->canEditContent($user);
    }

    public function view(User $user, Image $image): bool
    {
        return $this->canEditContent($user);
    }

    public function create(User $user): bool
    {
        return $this->canEditContent($user);
    }

    public function update(User $user, Image $image): bool
    {
        return $this->canEditContent($user);
    }

    public function delete(User $user, Image $image): bool
    {
        return $this->canEditContent($user);
    }

    protected function canEditContent(User $user): bool
    {
        return $user->can(config('filament-cms.permissions.pages'))
            || $user->can(config('filament-cms.permissions.news'));
    }
}
