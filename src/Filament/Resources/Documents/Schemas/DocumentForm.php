<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Documents\Schemas;

use AdamMarshall\FilamentCms\Models\Document;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class DocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required()
                    ->maxLength(255),
                TextInput::make('category')
                    ->datalist(fn (): array => Document::query()->whereNotNull('category')->distinct()->pluck('category')->all())
                    ->maxLength(255),
                FileUpload::make('file')
                    ->disk(config('filament-cms.disk'))
                    ->visibility('public')
                    ->directory('documents')
                    ->acceptedFileTypes(['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])
                    ->downloadable()
                    ->required()
                    ->columnSpanFull(),
            ]);
    }
}
