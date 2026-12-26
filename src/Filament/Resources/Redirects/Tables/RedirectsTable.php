<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Redirects\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RedirectsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('from')
                    ->label('Old address')
                    ->limit(60)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('to')
                    ->label('New address')
                    ->limit(60)
                    ->searchable(),
                TextColumn::make('permanent')
                    ->label('Type')
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Permanent' : 'Temporary'),
            ])
            ->defaultSort('from')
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
