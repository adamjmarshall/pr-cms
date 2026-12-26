<?php

namespace AdamMarshall\FilamentCms;

use AdamMarshall\FilamentCms\Filament\Resources\Documents\DocumentResource;
use AdamMarshall\FilamentCms\Filament\Resources\Links\LinkResource;
use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\NewsPostResource;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\PageResource;
use AdamMarshall\FilamentCms\Http\Controllers\CopyController;
use AdamMarshall\FilamentCms\Http\Controllers\PreviewController;
use AdamMarshall\FilamentCms\Models\NewsPost;
use AdamMarshall\FilamentCms\Models\Page;
use Closure;
use Filament\Contracts\Plugin;
use Filament\Forms\Components\Builder\Block;
use Filament\Panel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

/**
 * Settings live in config/filament-cms.php rather than on the plugin, because the
 * public website needs them too and panels aren't booted on its requests. Previews and
 * extra page blocks are the exceptions, as they are only ever used inside the panel.
 */
class FilamentCmsPlugin implements Plugin
{
    /** @var array<class-string<Model>, ?Closure> */
    protected array $previewUsing = [];

    protected ?Closure $pageBlocksUsing = null;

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
        $this->previewUsing[Page::class] = $callback;

        return $this;
    }

    /**
     * Turns on the preview button for news posts, in the same way as for pages.
     *
     * @param  Closure(NewsPost): mixed  $callback
     */
    public function previewNewsPostsUsing(?Closure $callback): static
    {
        $this->previewUsing[NewsPost::class] = $callback;

        return $this;
    }

    /**
     * Adds the website's own blocks to the page editor, after the built-in ones. Each is
     * rendered by the view `filament-cms::blocks.{name}`, which the website provides.
     *
     * @param  Closure(): array<Block>  $callback
     */
    public function pageBlocks(?Closure $callback): static
    {
        $this->pageBlocksUsing = $callback;

        return $this;
    }

    /**
     * @return array<Block>
     */
    public function getPageBlocks(): array
    {
        return $this->pageBlocksUsing ? ($this->pageBlocksUsing)() : [];
    }

    /**
     * @param  class-string<Model>  $model
     */
    public function canPreview(string $model): bool
    {
        return isset($this->previewUsing[$model]);
    }

    public function renderPreview(Model $record): mixed
    {
        return ($this->previewUsing[$record::class])($record);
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
            Route::get('previews/{token}', PreviewController::class)
                ->name('filament-cms.preview');

            Route::post('pages/{page}/copy', [CopyController::class, 'page'])
                ->name('filament-cms.copy.page');
            Route::post('news-posts/{post}/copy', [CopyController::class, 'newsPost'])
                ->name('filament-cms.copy.news-post');
        });
    }

    public function boot(Panel $panel): void {}
}
