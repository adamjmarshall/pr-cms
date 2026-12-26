<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Notices\Tables;

use AdamMarshall\FilamentCms\Models\Notice;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class NoticesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('message')
                    ->limit(60)
                    ->searchable(),
                TextColumn::make('status')
                    ->state(fn (Notice $record): string => $record->status())
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Showing' => 'success',
                        'Scheduled' => 'info',
                        default => 'gray',
                    }),
                TextColumn::make('starts_at')
                    ->label('Show from')
                    ->dateTime('j M Y, H:i', Notice::TIMEZONE)
                    ->sortable(),
                TextColumn::make('ends_at')
                    ->label('Show until')
                    ->dateTime('j M Y, H:i', Notice::TIMEZONE)
                    ->sortable(),
            ])
            ->defaultSort('starts_at', 'desc')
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
