<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Forms\Tables;

use AdamMarshall\FilamentCms\Models\Form;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class FormsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('not_emailed')
                    ->label('Not emailed to anyone')
                    ->state(fn (Form $record): array => collect($record->types)
                        ->filter(fn (array $type): bool => blank($type['email'] ?? null))
                        ->pluck('label')
                        ->all())
                    ->badge()
                    ->color('warning'),
                TextColumn::make('enquiries_count')
                    ->label('Enquiries')
                    ->counts('enquiries'),
            ])
            ->defaultSort('name')
            ->recordActions([
                EditAction::make(),
            ]);
    }
}
