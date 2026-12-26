<?php

namespace AdamMarshall\FilamentCms\Policies;

use AdamMarshall\FilamentCms\Models\Notice;
use AdamMarshall\FilamentCms\Models\Redirect;
use Illuminate\Foundation\Auth\User;

/**
 * One permission covers menus, site details, notices and redirects.
 */
class SettingsPolicy
{
    /**
     * Has a fallback for websites whose published config is from before settings were added.
     */
    public static function permission(): string
    {
        return config('filament-cms.permissions.settings') ?? 'Manage Website Settings';
    }

    public function viewAny(User $user): bool
    {
        return $user->can(static::permission());
    }

    public function view(User $user, Notice|Redirect $record): bool
    {
        return $user->can(static::permission());
    }

    public function create(User $user): bool
    {
        return $user->can(static::permission());
    }

    public function update(User $user, Notice|Redirect $record): bool
    {
        return $user->can(static::permission());
    }

    public function delete(User $user, Notice|Redirect $record): bool
    {
        return $user->can(static::permission());
    }

    public function restore(User $user, Notice|Redirect $record): bool
    {
        return $user->can(static::permission());
    }

    public function forceDelete(User $user, Notice|Redirect $record): bool
    {
        return false;
    }
}
