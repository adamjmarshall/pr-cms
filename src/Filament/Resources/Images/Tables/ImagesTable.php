<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Images\Tables;

use AdamMarshall\FilamentCms\Filament\Actions\DeleteImageAction;
use AdamMarshall\FilamentCms\Filament\Resources\Images\Pages\ListImages;
use AdamMarshall\FilamentCms\Models\Image;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ImagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                self::thumbnail()
                    ->label('Image')
                    ->imageHeight(64),
                self::title()
                    ->sortable(),
                TextColumn::make('category')
                    ->badge()
                    ->sortable(),
                TextColumn::make('uses')
                    ->label('Used in')
                    ->state(fn (Image $record, ListImages $livewire): string => match ($count = $livewire->usageCount($record)) {
                        0 => 'Not used',
                        1 => '1 place',
                        default => "{$count} places",
                    }),
                TextColumn::make('created_at')
                    ->label('Uploaded')
                    ->date()
                    ->sortable(),
            ])
            ->filters([self::categoryFilter()])
            ->defaultSort('id', 'desc')
            ->recordActions([
                EditAction::make(),
                DeleteImageAction::make(),
            ]);
    }

    public static function thumbnail(): ImageColumn
    {
        return ImageColumn::make('thumbnail')
            ->state(fn (Image $record): string => $record->path(400))
            ->disk(config('filament-cms.disk'))
            ->visibility('public')
            ->checkFileExistence(false);
    }

    public static function title(): TextColumn
    {
        return TextColumn::make('title')
            ->searchable(['title', 'alt', 'caption', 'credit']);
    }

    public static function categoryFilter(): SelectFilter
    {
        return SelectFilter::make('category')
            ->options(fn (): array => Image::query()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category', 'category')->all());
    }
}
