<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Pages\Schemas;

use AdamMarshall\FilamentCms\Filament\Forms\ContentBuilder;
use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('parent_id')
                    ->relationship('parent', 'title')
                    ->label('Parent page')
                    ->searchable()
                    ->preload(),
                TextInput::make('title')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug($state ?? ''))),
                TextInput::make('slug')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->notIn(config('filament-cms.reserved_slugs'))
                    ->maxLength(255),
                self::contentBuilder(),
                FileUpload::make('image')
                    ->image()
                    ->disk(config('filament-cms.disk'))
                    ->visibility('public')
                    ->directory('pages'),
                TextInput::make('meta_description')
                    ->maxLength(255),
                Toggle::make('show_in_menu')
                    ->default(true)
                    ->hidden(fn (): bool => FilamentCmsPlugin::get()->hidesShowInMenu()),
                TextInput::make('sort_order')
                    ->required()
                    ->numeric()
                    ->default(0),
                DateTimePicker::make('published_at')
                    ->helperText('Leave empty to keep as a draft.'),
            ]);
    }

    /**
     * The block editor. News posts use it too, so blocks can't assume they're on a page.
     */
    public static function contentBuilder(): ContentBuilder
    {
        return ContentBuilder::make('content')
            ->label('Page content');
    }
}
