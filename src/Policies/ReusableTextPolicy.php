<?php

namespace AdamMarshall\FilamentCms\Policies;

use AdamMarshall\FilamentCms\Models\ReusableText;
use Illuminate\Foundation\Auth\User;

/**
 * Shares the pages permission. Editors without it can still use the text in what they edit,
 * such as a news post, but can't change it.
 */
class ReusableTextPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(config('filament-cms.permissions.pages'));
    }

    public function view(User $user, ReusableText $text): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function update(User $user, ReusableText $text): bool
    {
        return $this->viewAny($user);
    }

    public function delete(User $user, ReusableText $text): bool
    {
        return $this->viewAny($user);
    }
}
