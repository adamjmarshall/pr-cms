<?php

namespace AdamMarshall\FilamentCms\Tests;

use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Http\Middleware\HandleRedirects;
use AdamMarshall\FilamentCms\Models\Page;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Support\Facades\Route;

/**
 * A website that has turned on menus, site details, notices and redirects. Its pages are at
 * /{slug}, or /{parent}/{slug} for those beneath another.
 */
class SettingsTestCase extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('app.url', 'https://www.example.com');
        $app['config']->set('testing.plugin', fn (FilamentCmsPlugin $plugin) => $plugin
            ->menus(
                ['header' => 'Header', 'footer' => 'Footer'],
                routes: ['calendar' => 'Running dates', 'gone' => 'Removed route', 'event' => 'Needs a parameter'],
            )
            ->siteDetails()
            ->notices()
            ->redirects()
            ->pageUrlsUsing(fn (Page $page) => url(($page->parent ? $page->parent->slug.'/' : '').$page->slug)));

        $app->make(Kernel::class)->pushMiddleware(HandleRedirects::class);
    }

    protected function setUp(): void
    {
        parent::setUp();

        Route::get('calendar', fn () => 'Calendar')->name('calendar');
        Route::get('events/{event}', fn () => 'Event')->name('event');
        Route::get('secret', fn () => 'Secret')->name('secret');
        Route::get('{path}', fn (string $path) => Page::query()->published()
            ->where('slug', basename($path))->firstOrFail()->title)->where('path', '(?!admin).+');
        Route::getRoutes()->refreshNameLookups();
    }
}
