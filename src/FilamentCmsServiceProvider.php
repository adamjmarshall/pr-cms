<?php

namespace AdamMarshall\FilamentCms;

use AdamMarshall\FilamentCms\Models\Document;
use AdamMarshall\FilamentCms\Models\Image;
use AdamMarshall\FilamentCms\Models\Link;
use AdamMarshall\FilamentCms\Models\NewsPost;
use AdamMarshall\FilamentCms\Models\Page;
use AdamMarshall\FilamentCms\Policies\DocumentPolicy;
use AdamMarshall\FilamentCms\Policies\ImagePolicy;
use AdamMarshall\FilamentCms\Policies\LinkPolicy;
use AdamMarshall\FilamentCms\Policies\NewsPostPolicy;
use AdamMarshall\FilamentCms\Policies\PagePolicy;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class FilamentCmsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/filament-cms.php', 'filament-cms');
    }

    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'filament-cms');
        Blade::componentNamespace('AdamMarshall\\FilamentCms\\View\\Components', 'filament-cms');

        Gate::policy(Page::class, PagePolicy::class);
        Gate::policy(NewsPost::class, NewsPostPolicy::class);
        Gate::policy(Document::class, DocumentPolicy::class);
        Gate::policy(Link::class, LinkPolicy::class);
        Gate::policy(Image::class, ImagePolicy::class);

        $this->publishes([
            __DIR__.'/../config/filament-cms.php' => config_path('filament-cms.php'),
        ], 'filament-cms-config');

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/filament-cms'),
        ], 'filament-cms-views');
    }
}
