<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\ReusableTexts\Tables;

use AdamMarshall\FilamentCms\Filament\Actions\DeleteReusableTextAction;
use AdamMarshall\FilamentCms\Filament\Resources\ReusableTexts\Pages\ListReusableTexts;
use AdamMarshall\FilamentCms\Models\ReusableText;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ReusableTextsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')
                    ->searchable(['title', 'note', 'body'])
                    ->sortable()
                    ->wrap(),
                TextColumn::make('note')
                    ->label('Note for editors')
                    ->wrap(),
                TextColumn::make('uses')
                    ->label('Used in')
                    ->state(fn (ReusableText $record, ListReusableTexts $livewire): string => match ($count = $livewire->usageCount($record)) {
                        0 => 'Not used',
                        1 => '1 place',
                        default => "{$count} places",
                    }),
                TextColumn::make('updated_at')
                    ->label('Last changed')
                    ->date()
                    ->sortable(),
            ])
            ->defaultSort('title')
            ->recordActions([
                EditAction::make(),
                DeleteReusableTextAction::make(),
            ]);
    }
}
