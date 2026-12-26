<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Documents\Schemas;

use AdamMarshall\FilamentCms\Models\Document;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class DocumentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('title')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (Set $set, ?string $state, string $operation): void {
                        if ($operation === 'create') {
                            $set('slug', Document::uniqueSlug($state));
                        }
                    }),
                TextInput::make('category')
                    ->datalist(fn (): array => Document::query()->whereNotNull('category')->distinct()->pluck('category')->all())
                    ->maxLength(255),
                TextInput::make('slug')
                    ->label('Link')
                    ->prefix(fn (): ?string => self::linkPrefix())
                    ->helperText('This can\'t be changed later, so leave out anything that will date, such as a year or version.')
                    ->required()
                    ->regex('/^[a-z0-9]+(-[a-z0-9]+)*$/')
                    ->validationMessages(['regex' => 'Use only lowercase letters, numbers and single hyphens.'])
                    ->unique()
                    ->maxLength(255)
                    ->visibleOn('create')
                    ->columnSpanFull(),
                TextInput::make('link')
                    ->formatStateUsing(fn (?Document $record): ?string => $record?->url())
                    ->helperText('Always opens the latest file, so it\'s safe to share.')
                    ->readOnly()
                    ->copyable()
                    ->dehydrated(false)
                    ->visible(fn (?Document $record): bool => $record?->url() !== null)
                    ->columnSpanFull(),
                FileUpload::make('file')
                    ->disk(config('filament-cms.disk'))
                    ->visibility('public')
                    ->directory('documents')
                    ->acceptedFileTypes(['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'])
                    ->downloadable()
                    ->helperText(fn (string $operation): ?string => $operation === 'edit' ? 'To publish a newer version, remove this file and upload the new one. The link stays the same.' : null)
                    ->required()
                    ->columnSpanFull(),
            ]);
    }

    private static function linkPrefix(): ?string
    {
        $url = (new Document(['slug' => 'slug']))->url();

        return $url ? Str::beforeLast($url, 'slug') : null;
    }
}
