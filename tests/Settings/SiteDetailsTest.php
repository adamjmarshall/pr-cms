<?php

use AdamMarshall\FilamentCms\Filament\Pages\ManageSiteDetails;
use AdamMarshall\FilamentCms\Models\SiteDetails;
use Livewire\Livewire;

test('details are empty until they are filled in', function () {
    $details = SiteDetails::current();

    expect($details->phone)->toBeNull()
        ->and($details->phoneUrl())->toBeNull()
        ->and($details->social_links)->toBe([])
        ->and(SiteDetails::count())->toBe(0);
});

test('editors change the details in one place', function () {
    signInWith('Manage Website Settings');

    foreach (['01629 735318', '01629 000000'] as $phone) {
        Livewire::test(ManageSiteDetails::class)
            ->fillForm([
                'phone' => $phone,
                'email' => 'hello@example.com',
                'address' => "The Station\nDarley Dale",
                'social_links' => [['name' => 'Facebook', 'url' => 'https://www.facebook.com/example']],
            ])
            ->call('save')
            ->assertHasNoFormErrors();
    }

    $details = SiteDetails::sole();
    expect($details->phone)->toBe('01629 000000')
        ->and($details->social_links)->toBe([['name' => 'Facebook', 'url' => 'https://www.facebook.com/example']]);

    Livewire::test(ManageSiteDetails::class)->assertSchemaStateSet(['email' => 'hello@example.com']);
});

test('phone numbers become links', function (string $phone, string $url) {
    expect((new SiteDetails(['phone' => $phone]))->phoneUrl())->toBe($url);
})->with([
    ['01629 735318', 'tel:01629735318'],
    ['+44 (0)1629 735318', 'tel:+441629735318'],
    ['(01629) 735318', 'tel:01629735318'],
]);

test('site details need the settings permission', function () {
    signInWith('Manage Website Pages');
    Livewire::test(ManageSiteDetails::class)->assertForbidden();
});
