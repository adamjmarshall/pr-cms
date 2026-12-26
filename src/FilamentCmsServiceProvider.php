<?php

namespace AdamMarshall\FilamentCms;

use AdamMarshall\FilamentCms\Models\Document;
use AdamMarshall\FilamentCms\Models\Enquiry;
use AdamMarshall\FilamentCms\Models\Form;
use AdamMarshall\FilamentCms\Models\Image;
use AdamMarshall\FilamentCms\Models\Link;
use AdamMarshall\FilamentCms\Models\NewsCategory;
use AdamMarshall\FilamentCms\Models\NewsPost;
use AdamMarshall\FilamentCms\Models\Notice;
use AdamMarshall\FilamentCms\Models\Page;
use AdamMarshall\FilamentCms\Models\Redirect;
use AdamMarshall\FilamentCms\Models\ReusableText;
use AdamMarshall\FilamentCms\Policies\DocumentPolicy;
use AdamMarshall\FilamentCms\Policies\EnquiryPolicy;
use AdamMarshall\FilamentCms\Policies\FormPolicy;
use AdamMarshall\FilamentCms\Policies\ImagePolicy;
use AdamMarshall\FilamentCms\Policies\LinkPolicy;
use AdamMarshall\FilamentCms\Policies\NewsCategoryPolicy;
use AdamMarshall\FilamentCms\Policies\NewsPostPolicy;
use AdamMarshall\FilamentCms\Policies\PagePolicy;
use AdamMarshall\FilamentCms\Policies\ReusableTextPolicy;
use AdamMarshall\FilamentCms\Policies\SettingsPolicy;
use AdamMarshall\FilamentCms\Support\PageMoves;
use Illuminate\Console\Scheduling\Schedule;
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
        Gate::policy(NewsCategory::class, NewsCategoryPolicy::class);
        Gate::policy(Document::class, DocumentPolicy::class);
        Gate::policy(Link::class, LinkPolicy::class);
        Gate::policy(Image::class, ImagePolicy::class);
        Gate::policy(Form::class, FormPolicy::class);
        Gate::policy(Enquiry::class, EnquiryPolicy::class);
        Gate::policy(ReusableText::class, ReusableTextPolicy::class);
        Gate::policy(Notice::class, SettingsPolicy::class);
        Gate::policy(Redirect::class, SettingsPolicy::class);

        Page::observe(PageMoves::class);

        $this->app->booted(fn () => $this->bootForms());

        $this->publishes([
            __DIR__.'/../config/filament-cms.php' => config_path('filament-cms.php'),
        ], 'filament-cms-config');

        $this->publishes([
            __DIR__.'/../resources/views' => resource_path('views/vendor/filament-cms'),
        ], 'filament-cms-views');
    }

    /**
     * Sites that haven't turned forms on get no route or scheduled task.
     */
    protected function bootForms(): void
    {
        if (FilamentCmsPlugin::formsPanel() === null) {
            return;
        }

        $this->loadRoutesFrom(__DIR__.'/../routes/forms.php');

        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('model:prune', ['--model' => [Enquiry::class]])->daily();
        });
    }
}
