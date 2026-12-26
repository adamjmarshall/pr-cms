<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Pages\Schemas;

use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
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
                Builder::make('content')
                    ->label('Page content')
                    ->blocks([
                        Block::make('heading')
                            ->icon(Heroicon::OutlinedHashtag)
                            ->schema([
                                TextInput::make('text')
                                    ->required()
                                    ->maxLength(255),
                                Select::make('level')
                                    ->options(['h2' => 'Heading', 'h3' => 'Subheading'])
                                    ->default('h2')
                                    ->required(),
                            ])
                            ->columns(2),
                        Block::make('rich_text')
                            ->label('Text')
                            ->icon(Heroicon::OutlinedBars3BottomLeft)
                            ->schema([
                                RichEditor::make('body')
                                    ->required()
                                    ->fileAttachmentsDisk(config('filament-cms.disk'))
                                    ->fileAttachmentsDirectory('pages/attachments')
                                    ->fileAttachmentsVisibility('public'),
                            ]),
                        Block::make('image')
                            ->icon(Heroicon::OutlinedPhoto)
                            ->schema([
                                FileUpload::make('image')
                                    ->image()
                                    ->required()
                                    ->disk(config('filament-cms.disk'))
                                    ->visibility('public')
                                    ->directory('pages'),
                                TextInput::make('alt')
                                    ->label('Alt text')
                                    ->maxLength(255),
                                TextInput::make('caption')
                                    ->maxLength(255),
                            ]),
                        Block::make('button')
                            ->icon(Heroicon::OutlinedCursorArrowRays)
                            ->schema([
                                TextInput::make('label')
                                    ->required()
                                    ->maxLength(100),
                                TextInput::make('url')
                                    ->url()
                                    ->required(),
                            ])
                            ->columns(2),
                        ...FilamentCmsPlugin::get()->getPageBlocks(),
                    ])
                    ->collapsible()
                    ->blockNumbers(false)
                    ->columnSpanFull(),
                FileUpload::make('image')
                    ->image()
                    ->disk(config('filament-cms.disk'))
                    ->visibility('public')
                    ->directory('pages'),
                TextInput::make('meta_description')
                    ->maxLength(255),
                Toggle::make('show_in_menu')
                    ->default(true),
                TextInput::make('sort_order')
                    ->required()
                    ->numeric()
                    ->default(0),
                DateTimePicker::make('published_at')
                    ->helperText('Leave empty to keep as a draft.'),
            ]);
    }
}
