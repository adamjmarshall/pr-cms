<?php

namespace AdamMarshall\FilamentCms\Policies;

use AdamMarshall\FilamentCms\Models\Document;
use Illuminate\Foundation\Auth\User;

class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(config('filament-cms.permissions.documents'));
    }

    public function view(User $user, Document $document): bool
    {
        return $user->can(config('filament-cms.permissions.documents'));
    }

    public function create(User $user): bool
    {
        return $user->can(config('filament-cms.permissions.documents'));
    }

    public function update(User $user, Document $document): bool
    {
        return $user->can(config('filament-cms.permissions.documents'));
    }

    public function delete(User $user, Document $document): bool
    {
        return $user->can(config('filament-cms.permissions.documents'));
    }

    public function restore(User $user, Document $document): bool
    {
        return $user->can(config('filament-cms.permissions.documents'));
    }

    public function forceDelete(User $user, Document $document): bool
    {
        return false;
    }
}
