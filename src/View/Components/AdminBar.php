<?php

namespace AdamMarshall\FilamentCms\View\Components;

use AdamMarshall\FilamentCms\Filament\Resources\Documents\DocumentResource;
use AdamMarshall\FilamentCms\Filament\Resources\Links\LinkResource;
use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\NewsPostResource;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\PageResource;
use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Models\Document;
use AdamMarshall\FilamentCms\Models\Link;
use AdamMarshall\FilamentCms\Models\NewsPost;
use AdamMarshall\FilamentCms\Models\Page;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\Resources\Resource as FilamentResource;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\Component;

/**
 * A bar across the top of the website for editors who are signed in to the CMS.
 */
class AdminBar extends Component
{
    protected const RESOURCES = [
        Page::class => PageResource::class,
        NewsPost::class => NewsPostResource::class,
        Document::class => DocumentResource::class,
        Link::class => LinkResource::class,
    ];

    /**
     * @param  Model|class-string<Model>|null  $editing  The page, post or other content on screen, or the model a list is showing.
     */
    public function __construct(
        public Model|string|null $editing = null,
    ) {}

    public function shouldRender(): bool
    {
        // The buttons would act on the saved content rather than the preview.
        if (request()->routeIs('*.filament-cms.preview')) {
            return false;
        }

        $user = $this->user();

        // Panels shared with the rest of an app may let everyone in, so being able to open it isn't enough.
        return $user !== null
            && collect(array_keys($this->resources()))->contains(fn (string $model): bool => $this->can('viewAny', $model))
            && (! $user instanceof FilamentUser || $user->canAccessPanel($this->panel()));
    }

    public function dashboardUrl(): string
    {
        $panel = $this->panel();
        $dashboard = collect($panel->getPages())->first(fn (string $page): bool => is_a($page, Dashboard::class, true));

        // Preferred because the panel's own URL ignores its domain, which may not be the website's.
        return $dashboard ? $dashboard::getUrl(panel: $panel->getId()) : $panel->getUrl();
    }

    /**
     * @return array{label: string, url: string}|null
     */
    public function editLink(): ?array
    {
        if ($this->editing === null) {
            return null;
        }

        $panel = $this->panel()->getId();

        if (is_string($this->editing)) {
            return $this->can('viewAny', $this->editing) ? [
                'label' => 'Edit '.match ($this->editing) {
                    Page::class => 'pages',
                    NewsPost::class => 'news',
                    Document::class => 'documents',
                    Link::class => 'links',
                    default => $this->resources()[$this->editing]::getPluralModelLabel(),
                },
                'url' => $this->resources()[$this->editing]::getUrl(panel: $panel),
            ] : null;
        }

        return $this->can('update', $this->editing) ? [
            'label' => 'Edit '.$this->noun(),
            'url' => $this->resources()[$this->editing::class]::getUrl('edit', ['record' => $this->editing], panel: $panel),
        ] : null;
    }

    /**
     * @return array{label: string, url: string}|null
     */
    public function copyAction(): ?array
    {
        $route = match (true) {
            $this->editing instanceof Page => 'filament-cms.copy.page',
            $this->editing instanceof NewsPost => 'filament-cms.copy.news-post',
            default => null,
        };

        return $route && $this->can('create', $this->editing::class) ? [
            'label' => 'Copy '.$this->noun(),
            'url' => $this->panel()->route($route, [$this->editing]),
        ] : null;
    }

    public function logoutUrl(): string
    {
        return $this->panel()->getLogoutUrl();
    }

    public function render(): View
    {
        return view('filament-cms::admin-bar');
    }

    protected function noun(): string
    {
        return match ($this->editing::class) {
            Page::class => 'page',
            NewsPost::class => 'post',
            Document::class => 'document',
            Link::class => 'link',
            default => $this->resources()[$this->editing::class]::getModelLabel(),
        };
    }

    /**
     * The package's own, and any the website has added.
     *
     * @return array<class-string<Model>, class-string<FilamentResource>>
     */
    protected function resources(): array
    {
        $plugin = $this->panel()?->getPlugin(FilamentCmsPlugin::make()->getId());

        return [...self::RESOURCES, ...($plugin?->getAdminBarResources() ?? [])];
    }

    protected function can(string $ability, Model|string $model): bool
    {
        return Gate::forUser($this->user())->allows($ability, $model);
    }

    protected function user(): ?Authenticatable
    {
        return $this->panel()?->auth()->user();
    }

    /**
     * The website isn't served by a panel, so there's no current one to ask.
     */
    protected function panel(): ?Panel
    {
        return collect(Filament::getPanels())
            ->first(fn (Panel $panel): bool => $panel->hasPlugin(FilamentCmsPlugin::make()->getId()));
    }
}
