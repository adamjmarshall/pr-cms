<?php

use AdamMarshall\FilamentCms\Tests\FormsTestCase;
use AdamMarshall\FilamentCms\Tests\NewsTestCase;
use AdamMarshall\FilamentCms\Tests\SectionsTestCase;
use AdamMarshall\FilamentCms\Tests\SettingsTestCase;
use AdamMarshall\FilamentCms\Tests\TestCase;
use AdamMarshall\FilamentCms\Tests\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Features\SupportTesting\Testable;

uses(TestCase::class)->in('Feature');
uses(FormsTestCase::class)->in('Forms');
uses(SectionsTestCase::class)->in('Sections');
uses(SettingsTestCase::class)->in('Settings');
uses(NewsTestCase::class)->in('News');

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

/**
 * Opens the preview and returns the address the new tab goes to.
 */
function previewUrl(Testable $form): string
{
    $form->mountAction('preview')->assertHasNoErrors()->assertActionNotMounted('preview');

    $url = $form->effects['returns'][0];
    expect($url)->toStartWith(url('admin/previews').'/');

    return $url;
}
