<?php

namespace AdamMarshall\FilamentCms;

use AdamMarshall\FilamentCms\Concerns\HasRichNews;
use AdamMarshall\FilamentCms\Concerns\HasWebsiteSettings;
use AdamMarshall\FilamentCms\Filament\Blocks\ReusableTextBlock;
use AdamMarshall\FilamentCms\Filament\Blocks\SectionBlocks;
use AdamMarshall\FilamentCms\Filament\Resources\Documents\DocumentResource;
use AdamMarshall\FilamentCms\Filament\Resources\Enquiries\EnquiryResource;
use AdamMarshall\FilamentCms\Filament\Resources\Forms\FormResource;
use AdamMarshall\FilamentCms\Filament\Resources\Forms\Schemas\EnquiryFormBlock;
use AdamMarshall\FilamentCms\Filament\Resources\Images\ImageResource;
use AdamMarshall\FilamentCms\Filament\Resources\Links\LinkResource;
use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\NewsPostResource;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\PageResource;
use AdamMarshall\FilamentCms\Filament\Resources\ReusableTexts\ReusableTextResource;
use AdamMarshall\FilamentCms\Http\Controllers\CopyController;
use AdamMarshall\FilamentCms\Http\Controllers\PreviewController;
use AdamMarshall\FilamentCms\Models\NewsPost;
use AdamMarshall\FilamentCms\Models\Page;
use Closure;
use Filament\Contracts\Plugin;
use Filament\Facades\Filament;
use Filament\Forms\Components\Builder\Block;
use Filament\Panel;
use Filament\Resources\Resource as FilamentResource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use LogicException;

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

    /** @var array<class-string<Model>, class-string<FilamentResource>> */
    protected array $adminBarResources = [];

    protected bool $hidesShowInMenu = false;

    protected bool $hasImageLibrary = false;

    /** @var array<class-string<Model>> */
    protected array $imageLibraryModels = [];

    protected bool $hasForms = false;

    protected bool $hasSectionBlocks = false;

    /** @var array<string, string> */
    protected array $sectionBackgrounds = [];

    protected bool $hasReusableText = false;

    /** @var array<class-string<Model>> */
    protected array $reusableTextModels = [];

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
     * Lets one of the website's own models be previewed, in the same way as for pages. Add
     * `PreviewAction::make()` to its create and edit screens. Opening a preview needs the
     * `viewAny` ability for the model, so it must have a policy.
     *
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $model
     * @param  ?Closure(TModel): mixed  $callback
     */
    public function previewUsing(string $model, ?Closure $callback): static
    {
        $this->previewUsing[$model] = $callback;

        return $this;
    }

    /**
     * Adds an edit button to the admin bar for the website's own models. Their names come from
     * the resource, and whether it's shown from the model's policy.
     *
     * @param  array<class-string<Model>, class-string<FilamentResource>>  $resources
     */
    public function adminBar(array $resources): static
    {
        $this->adminBarResources = $resources;

        return $this;
    }

    /**
     * @return array<class-string<Model>, class-string<FilamentResource>>
     */
    public function getAdminBarResources(): array
    {
        return $this->adminBarResources;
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
            ...($this->hasSectionBlocks ? SectionBlocks::make() : []),
            ...($this->hasReusableText ? [ReusableTextBlock::make()] : []),
            ...($this->hasForms ? [EnquiryFormBlock::make()] : []),
            ...($this->pageBlocksUsing ? ($this->pageBlocksUsing)() : []),
        ];
    }

    /**
     * Takes "Show in menu" off the page form and list, for websites that don't build a menu from
     * the page tree. Pages keep the value they have, and new ones get the default.
     */
    public function hideShowInMenu(bool $condition = true): static
    {
        $this->hidesShowInMenu = $condition;

        return $this;
    }

    public function hidesShowInMenu(): bool
    {
        return $this->hidesShowInMenu;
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
     * Turns on the blocks for building designed pages, such as a hero, cards and questions. Their
     * photos come from the image library, so that has to be on too.
     *
     * @param  array<string, string>  $backgrounds  Names for the background colours, by their key in
     *                                              SectionBlocks::BACKGROUNDS. Any left out aren't offered.
     */
    public function sectionBlocks(bool $condition = true, array $backgrounds = SectionBlocks::BACKGROUNDS): static
    {
        $this->hasSectionBlocks = $condition;
        $this->sectionBackgrounds = array_intersect_key($backgrounds, SectionBlocks::BACKGROUNDS);

        return $this;
    }

    public function hasSectionBlocks(): bool
    {
        return $this->hasSectionBlocks;
    }

    /**
     * @return array<string, string>
     */
    public function getSectionBackgrounds(): array
    {
        return $this->sectionBackgrounds ?: SectionBlocks::BACKGROUNDS;
    }

    /**
     * Turns on reusable text, which is written once and shown in many places. Text in use can't be
     * deleted, so list any of the website's own models whose content can include it. Pages and news
     * posts are included already.
     *
     * @param  array<class-string<Model>>  $usedIn
     */
    public function reusableText(bool $condition = true, array $usedIn = []): static
    {
        $this->hasReusableText = $condition;
        $this->reusableTextModels = $usedIn;

        return $this;
    }

    public function hasReusableText(): bool
    {
        return $this->hasReusableText;
    }

    /**
     * @return array<class-string<Model>>
     */
    public function getReusableTextModels(): array
    {
        return $this->reusableTextModels;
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
        if ($this->hasSectionBlocks && ! $this->hasImageLibrary) {
            throw new LogicException('Turn on the image library with [FilamentCmsPlugin::make()->imageLibrary()] to use the section blocks.');
        }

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

        if ($this->hasReusableText) {
            $panel->resources([ReusableTextResource::class]);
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
