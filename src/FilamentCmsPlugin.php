<?php

namespace AdamMarshall\FilamentCms;

use AdamMarshall\FilamentCms\Filament\Resources\Documents\DocumentResource;
use AdamMarshall\FilamentCms\Filament\Resources\Links\LinkResource;
use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\NewsPostResource;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\PageResource;
use AdamMarshall\FilamentCms\Http\Controllers\PreviewPageController;
use AdamMarshall\FilamentCms\Models\Page;
use Closure;
use Filament\Contracts\Plugin;
use Filament\Panel;
use Illuminate\Support\Facades\Route;

/**
 * Settings live in config/filament-cms.php rather than on the plugin, because the
 * public website needs them too and panels aren't booted on its requests. Previews are
 * the exception, as they only ever run inside the panel.
 */
class FilamentCmsPlugin implements Plugin
{
    protected ?Closure $previewPagesUsing = null;

    public static function make(): static
    {
        return app(static::class);
    }

    public static function get(): static
    {
        /** @var static */
        return filament(app(static::class)->getId());
    }

    /**
     * Turns on the preview button for pages. The callback is given the page with any unsaved
     * changes applied, and returns the website's view (or any other response) for it.
     *
     * @param  Closure(Page): mixed  $callback
     */
    public function previewPagesUsing(?Closure $callback): static
    {
        $this->previewPagesUsing = $callback;

        return $this;
    }

    public function canPreviewPages(): bool
    {
        return $this->previewPagesUsing !== null;
    }

    public function renderPagePreview(Page $page): mixed
    {
        return ($this->previewPagesUsing)($page);
    }

    public function getId(): string
    {
        return 'filament-cms';
    }

    public function register(Panel $panel): void
    {
        $panel->resources([
            PageResource::class,
            NewsPostResource::class,
            DocumentResource::class,
            LinkResource::class,
        ]);

        $panel->authenticatedRoutes(function (): void {
            Route::get('page-previews/{token}', PreviewPageController::class)
                ->name('filament-cms.pages.preview');
        });
    }

    public function boot(Panel $panel): void {}
}
