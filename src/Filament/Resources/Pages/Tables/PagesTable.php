<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Pages\Tables;

use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable(),
                TextColumn::make('parent.title'),
                TextColumn::make('slug')
                    ->searchable(),
                IconColumn::make('show_in_menu')
                    ->boolean()
                    ->hidden(fn (): bool => FilamentCmsPlugin::get()->hidesShowInMenu()),
                TextColumn::make('published_at')
                    ->dateTime()
                    ->placeholder('Draft')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
