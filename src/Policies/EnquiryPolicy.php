<?php

namespace AdamMarshall\FilamentCms\Policies;

use AdamMarshall\FilamentCms\Models\Enquiry;
use Illuminate\Foundation\Auth\User;

class EnquiryPolicy
{
    /**
     * Has a fallback for websites whose published config is from before forms were added.
     */
    public static function permission(): string
    {
        return config('filament-cms.permissions.enquiries') ?? 'Manage Website Enquiries';
    }

    public function viewAny(User $user): bool
    {
        return $user->can(static::permission());
    }

    public function view(User $user, Enquiry $enquiry): bool
    {
        return $user->can(static::permission());
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Enquiry $enquiry): bool
    {
        return false;
    }

    public function delete(User $user, Enquiry $enquiry): bool
    {
        return $user->can(static::permission());
    }

    public function restore(User $user, Enquiry $enquiry): bool
    {
        return false;
    }

    public function forceDelete(User $user, Enquiry $enquiry): bool
    {
        return false;
    }
}
