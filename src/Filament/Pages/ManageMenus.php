<?php

namespace AdamMarshall\FilamentCms\Filament\Pages;

use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Models\Menu;
use AdamMarshall\FilamentCms\Models\Page;
use AdamMarshall\FilamentCms\Support\Address;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

class ManageMenus extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3;

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Menus';

    protected static ?string $slug = 'menus';

    /** @var array<int, string>|null */
    protected ?array $pageOptions = null;

    public function form(Schema $schema): Schema
    {
        return $schema->components(
            collect(FilamentCmsPlugin::get()->getMenuLocations())
                ->map(fn (string $name, string $location): Section => Section::make($name)
                    ->collapsible()
                    ->schema([
                        $this->items($location)
                            ->schema([
                                ...$this->itemFields(['heading' => 'Nothing (a heading for the items beneath)']),
                                $this->items('children')
                                    ->label('Items beneath')
                                    ->schema($this->itemFields())
                                    ->addActionLabel('Add an item beneath')
                                    ->columnSpanFull(),
                            ]),
                    ]))
                ->values()
                ->all(),
        );
    }

    protected function items(string $name): Repeater
    {
        return Repeater::make($name)
            ->hiddenLabel($name !== 'children')
            ->itemLabel(fn (array $state): ?string => ($state['label'] ?? null)
                ?: ($this->pageOptions()[$state['page_id'] ?? null] ?? null))
            ->addActionLabel('Add an item')
            ->defaultItems(0)
            ->collapsed($name !== 'children') // Otherwise new items beneath another start closed.
            ->collapsible()
            ->columns(2);
    }

    /**
     * @param  array<string, string>  $extraTypes
     * @return array<Component>
     */
    protected function itemFields(array $extraTypes = []): array
    {
        $plugin = FilamentCmsPlugin::get();

        $types = [
            ...($plugin->hasPageUrls() ? ['page' => 'A page'] : []),
            ...($plugin->getMenuRoutes() ? ['route' => 'Another part of the website'] : []),
            'url' => 'Any address',
            ...$extraTypes,
        ];

        $isType = fn (string $type) => fn (Get $get): bool => $get('type') === $type;

        return [
            TextInput::make('label')
                ->required(fn (Get $get): bool => $get('type') !== 'page')
                ->helperText(fn (Get $get): ?string => $get('type') === 'page' ? 'Leave empty to use the page\'s title.' : null)
                ->live(onBlur: true)
                ->maxLength(255),
            Select::make('type')
                ->label('Links to')
                ->options($types)
                ->default(array_key_first($types))
                ->selectablePlaceholder(false)
                ->required()
                ->live(),
            Select::make('page_id')
                ->label('Page')
                ->options(fn (): array => $this->pageOptions())
                ->helperText('Left out of the menu, with anything beneath it, while the page is unpublished.')
                ->searchable()
                ->required()
                ->live()
                ->visible($isType('page')),
            Select::make('route')
                ->label('Part of the website')
                ->options($plugin->getMenuRoutes())
                ->required()
                ->visible($isType('route')),
            TextInput::make('url')
                ->label('Address')
                ->placeholder('https:// or /')
                ->required()
                ->maxLength(2048)
                ->rule(Address::linkRule())
                ->visible($isType('url')),
        ];
    }

    /**
     * @return array<int, string>
     */
    protected function pageOptions(): array
    {
        return $this->pageOptions ??= Page::query()
            ->orderBy('title')
            ->get(['id', 'title', 'published_at'])
            ->mapWithKeys(fn (Page $page): array => [
                $page->id => $page->title.($page->published_at?->isPast() ? '' : ' (not published)'),
            ])
            ->all();
    }

    protected function load(): array
    {
        $saved = Menu::query()->pluck('items', 'location');

        return collect(FilamentCmsPlugin::get()->getMenuLocations())
            ->map(fn (string $name, string $location): array => $saved[$location] ?? [])
            ->all();
    }

    protected function store(array $data): void
    {
        DB::transaction(function () use ($data): void {
            foreach (array_keys(FilamentCmsPlugin::get()->getMenuLocations()) as $location) {
                Menu::query()->updateOrCreate(['location' => $location], ['items' => $data[$location] ?? []]);
            }
        });
    }
}
