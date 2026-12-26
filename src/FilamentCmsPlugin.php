<?php

namespace AdamMarshall\FilamentCms;

use AdamMarshall\FilamentCms\Concerns\HasRichNews;
use AdamMarshall\FilamentCms\Concerns\HasWebsiteSettings;
use AdamMarshall\FilamentCms\Filament\Resources\Documents\DocumentResource;
use AdamMarshall\FilamentCms\Filament\Resources\Enquiries\EnquiryResource;
use AdamMarshall\FilamentCms\Filament\Resources\Forms\FormResource;
use AdamMarshall\FilamentCms\Filament\Resources\Forms\Schemas\EnquiryFormBlock;
use AdamMarshall\FilamentCms\Filament\Resources\Images\ImageResource;
use AdamMarshall\FilamentCms\Filament\Resources\Links\LinkResource;
use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\NewsPostResource;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\PageResource;
use AdamMarshall\FilamentCms\Http\Controllers\CopyController;
use AdamMarshall\FilamentCms\Http\Controllers\PreviewController;
use AdamMarshall\FilamentCms\Models\NewsPost;
use AdamMarshall\FilamentCms\Models\Page;
use Closure;
use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Forms\Components\Builder\Block;
use Filament\Panel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

/**
 * Settings live in config/filament-cms.php rather than on the plugin, because the
 * public website needs them too and panels aren't booted on its requests. Previews and
 * extra page blocks are the exceptions, as they are only ever used inside the panel. So are
 * features websites turn on, which the website reads from the plugin with `find()`.
 */
class FilamentCmsPlugin implements Plugin
{
    use HasRichNews;
    use HasWebsiteSettings;

    /** @var array<class-string<Model>, ?Closure> */
    protected array $previewUsing = [];

    protected ?Closure $pageBlocksUsing = null;

    protected bool $hasImageLibrary = false;

    /** @var array<class-string<Model>> */
    protected array $imageLibraryModels = [];

    protected bool $hasForms = false;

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
     * Adds the website's own blocks to the page editor, after the built-in ones. Rich
     * news posts have them too. Each is rendered by the view `filament-cms::blocks.{name}`,
     * which the website provides.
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
        return [
            ...($this->hasForms ? [EnquiryFormBlock::make()] : []),
            ...($this->pageBlocksUsing ? ($this->pageBlocksUsing)() : []),
        ];
    }

    /**
     * Turns on enquiry forms: the screens for managing them, the page block, the route they
     * are sent to and the daily clear-out of old enquiries.
     */
    public function forms(bool $condition = true): static
    {
        $this->hasForms = $condition;

        return $this;
    }

    public function hasForms(): bool
    {
        return $this->hasForms;
    }

    /**
     * The panel where enquiries are managed, or null if no panel has forms turned on. Works
     * on the public website too, where no panel is current.
     */
    public static function formsPanel(): ?Panel
    {
        $id = app(static::class)->getId();

        return collect(Filament::getPanels())
            ->first(fn (Panel $panel): bool => $panel->hasPlugin($id) && $panel->getPlugin($id)->hasForms());
    }

    /**
     * Turns on the shared image library. Images in use can't be deleted, so list any of the
     * website's own models that have an image picker. Pages and news posts are included already.
     *
     * @param  array<class-string<Model>>  $usedIn
     */
    public function imageLibrary(bool $condition = true, array $usedIn = []): static
    {
        $this->hasImageLibrary = $condition;
        $this->imageLibraryModels = $usedIn;

        return $this;
    }

    public function hasImageLibrary(): bool
    {
        return $this->hasImageLibrary;
    }

    /**
     * @return array<class-string<Model>>
     */
    public function getImageLibraryModels(): array
    {
        return $this->imageLibraryModels;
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
            ...($this->hasForms ? [EnquiryResource::class, FormResource::class] : []),
        ]);

        $this->registerWebsiteSettings($panel);
        $this->registerRichNews($panel);

        if ($this->hasImageLibrary) {
            $panel->resources([ImageResource::class]);
        }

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
