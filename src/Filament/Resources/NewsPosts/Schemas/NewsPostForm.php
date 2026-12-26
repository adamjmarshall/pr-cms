<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\Schemas;

use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class NewsPostForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Set $set, ?string $state) => $set('slug', Str::slug($state ?? ''))),
                TextInput::make('slug')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->maxLength(255),
                Textarea::make('excerpt')
                    ->rows(3)
                    ->columnSpanFull(),
                RichEditor::make('body')
                    ->fileAttachmentsDisk(config('filament-cms.disk'))
                    ->fileAttachmentsDirectory('news/attachments')
                    ->fileAttachmentsVisibility('public')
                    ->columnSpanFull(),
                FileUpload::make('image')
                    ->image()
                    ->disk(config('filament-cms.disk'))
                    ->visibility('public')
                    ->directory('news'),
                DateTimePicker::make('published_at')
                    ->default(now())
                    ->helperText('Leave empty to keep as a draft. A future date schedules the post.'),
            ]);
    }
}
