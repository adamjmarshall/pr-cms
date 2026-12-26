<?php

use AdamMarshall\FilamentCms\Filament\Resources\Enquiries\EnquiryResource;
use AdamMarshall\FilamentCms\Filament\Resources\Forms\FormResource;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\Pages\CreatePage;
use AdamMarshall\FilamentCms\Models\Form;
use Filament\Facades\Filament;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;

test('websites that have not turned forms on gain nothing', function () {
    signInWith('Manage Website Pages', 'Manage Website Enquiries');

    expect(Filament::getPanel('admin')->getResources())
        ->not->toContain(FormResource::class)
        ->not->toContain(EnquiryResource::class)
        ->and(Route::has('filament-cms.forms.submit'))->toBeFalse()
        ->and(app(Schedule::class)->events())->toBe([]);

    Livewire::test(CreatePage::class)->assertDontSee('Enquiry form');
    $this->post('cms-forms/'.Form::factory()->create()->id)->assertNotFound();
});

test('a form block left on a page shows nothing', function () {
    $this->blade('<x-filament-cms::blocks :blocks="$blocks" />', [
        'blocks' => [['type' => 'enquiry_form', 'data' => ['form' => Form::factory()->create()->id]]],
    ])->assertDontSee('<form', false);
});
