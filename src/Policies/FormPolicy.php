<?php

namespace AdamMarshall\FilamentCms\Policies;

use AdamMarshall\FilamentCms\Models\Form;
use Illuminate\Foundation\Auth\User;

/**
 * Shares the enquiries permission, because whoever edits a form decides who is emailed
 * people's personal details.
 */
class FormPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can(EnquiryPolicy::permission());
    }

    public function view(User $user, Form $form): bool
    {
        return $user->can(EnquiryPolicy::permission());
    }

    public function create(User $user): bool
    {
        return $user->can(EnquiryPolicy::permission());
    }

    public function update(User $user, Form $form): bool
    {
        return $user->can(EnquiryPolicy::permission());
    }

    /**
     * Enquiries belong to their form, so it has to stay until they've gone.
     */
    public function delete(User $user, Form $form): bool
    {
        return $user->can(EnquiryPolicy::permission()) && $form->enquiries()->doesntExist();
    }

    public function restore(User $user, Form $form): bool
    {
        return $user->can(EnquiryPolicy::permission());
    }

    public function forceDelete(User $user, Form $form): bool
    {
        return false;
    }
}
