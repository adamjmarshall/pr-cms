<?php

use AdamMarshall\FilamentCms\Filament\Resources\Notices\Pages\CreateNotice;
use AdamMarshall\FilamentCms\Filament\Resources\Notices\Pages\EditNotice;
use AdamMarshall\FilamentCms\Filament\Resources\Notices\Pages\ListNotices;
use AdamMarshall\FilamentCms\Models\Notice;
use Livewire\Livewire;

test('a notice only shows between its dates', function () {
    Notice::factory()->create(['starts_at' => '2027-01-01 09:00', 'ends_at' => '2027-01-01 17:00']);

    $this->travelTo('2027-01-01 08:59:59');
    expect(Notice::current())->toBeNull();
    $this->travelTo('2027-01-01 09:00:00');
    expect(Notice::current())->not->toBeNull();
    $this->travelTo('2027-01-01 17:00:00');
    expect(Notice::current())->toBeNull();
});

test('the notice that started most recently wins', function () {
    Notice::factory()->create(['message' => 'New', 'starts_at' => now()->subHour()]);
    Notice::factory()->create(['message' => 'Old', 'starts_at' => now()->subWeek()]);

    expect(Notice::current()->message)->toBe('New');
});

test('dates are entered in UK time', function () {
    signInWith('Manage Website Settings');

    Livewire::test(CreateNotice::class)
        ->fillForm([
            'message' => 'Summer gala',
            'link_label' => 'Times',
            'link_url' => '/gala',
            'starts_at' => '2027-07-01 09:00',
            'ends_at' => '2027-12-01 09:00',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $notice = Notice::sole();
    expect($notice->starts_at->toDateTimeString())->toBe('2027-07-01 08:00:00') // British Summer Time.
        ->and($notice->ends_at->toDateTimeString())->toBe('2027-12-01 09:00:00');

    Livewire::test(EditNotice::class, ['record' => $notice->id])->call('save')->assertHasNoFormErrors();
    expect($notice->refresh()->starts_at->toDateTimeString())->toBe('2027-07-01 08:00:00');
    Livewire::test(ListNotices::class)->assertSee('1 Jul 2027, 09:00');
});

test('a notice must end after it starts, and a link needs text and a safe address', function () {
    signInWith('Manage Website Settings');

    Livewire::test(CreateNotice::class)
        ->fillForm([
            'message' => 'Closed',
            'link_url' => 'javascript:alert(1)',
            'starts_at' => '2027-07-02 09:00',
            'ends_at' => '2027-07-01 09:00',
        ])
        ->call('create')
        ->assertHasFormErrors(['ends_at', 'link_label', 'link_url']);
});

test('notices need the settings permission', function () {
    signInWith('Manage Website Pages');
    Livewire::test(ListNotices::class)->assertForbidden();
});
