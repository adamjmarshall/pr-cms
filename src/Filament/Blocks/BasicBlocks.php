<?php

namespace AdamMarshall\FilamentCms\Filament\Blocks;

use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * The blocks every website has.
 */
class BasicBlocks
{
    /**
     * @return array<Block>
     */
    public static function make(): array
    {
        return [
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
                // The gallery block takes its place, using the library. This one stays, but isn't
                // offered, so that any already in the content can still be edited.
                ->maxItems(FilamentCmsPlugin::get()->hasSectionBlocks() ? 0 : null)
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
        ];
    }
}
