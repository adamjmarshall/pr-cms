<?php

namespace AdamMarshall\FilamentCms\Filament\Blocks;

use AdamMarshall\FilamentCms\Filament\Forms\ReusableTextSelect;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Toggle;
use Filament\Support\Icons\Heroicon;

class ReusableTextBlock
{
    public static function make(): Block
    {
        return Block::make('reusable_text')
            ->label('Reusable text')
            ->icon(Heroicon::OutlinedDocumentDuplicate)
            ->schema([
                ReusableTextSelect::make()
                    ->required(),
                Toggle::make('show_title')
                    ->label('Show its title as a heading')
                    ->inline(false)
                    ->default(true),
                BlockFields::settings(),
            ])
            ->columns(2);
    }
}
