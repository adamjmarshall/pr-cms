<?php

use AdamMarshall\FilamentCms\Tests\FormsTestCase;
use AdamMarshall\FilamentCms\Tests\SectionsTestCase;
use AdamMarshall\FilamentCms\Tests\TestCase;
use AdamMarshall\FilamentCms\Tests\User;
use Illuminate\Support\Facades\Gate;

uses(TestCase::class)->in('Feature');
uses(FormsTestCase::class)->in('Forms');
uses(SectionsTestCase::class)->in('Sections');

/**
 * Signs in a user holding only the given permissions.
 */
function signInWith(string ...$permissions): void
{
    foreach ($permissions as $permission) {
        Gate::define($permission, fn (User $user) => true);
    }

    test()->actingAs(User::create(['name' => 'Editor', 'email' => 'editor@example.com', 'password' => 'secret']));
}
