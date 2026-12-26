<?php

use AdamMarshall\FilamentCms\Filament\Pages\ManageMenus;
use AdamMarshall\FilamentCms\Filament\Pages\ManageSiteDetails;
use AdamMarshall\FilamentCms\Filament\Resources\Notices\NoticeResource;
use AdamMarshall\FilamentCms\Filament\Resources\Redirects\RedirectResource;
use AdamMarshall\FilamentCms\Http\Middleware\HandleRedirects;
use AdamMarshall\FilamentCms\Models\Page;
use AdamMarshall\FilamentCms\Models\Redirect;
use Filament\Facades\Filament;
use Illuminate\Contracts\Http\Kernel;

test('websites that have not turned settings on gain nothing', function () {
    $panel = Filament::getPanel('admin');

    expect($panel->getResources())->not->toContain(NoticeResource::class)->not->toContain(RedirectResource::class)
        ->and($panel->getPages())->not->toContain(ManageMenus::class)->not->toContain(ManageSiteDetails::class)
        ->and(app(Kernel::class)->hasMiddleware(HandleRedirects::class))->toBeFalse();
});

test('changing a slug adds no redirect, and redirects are not followed', function () {
    Page::factory()->create(['slug' => 'old'])->update(['slug' => 'new']);
    expect(Redirect::count())->toBe(0);

    app(Kernel::class)->pushMiddleware(HandleRedirects::class);
    Redirect::factory()->create(['from' => '/a', 'to' => '/b']);
    $this->get('/a')->assertNotFound();
});
