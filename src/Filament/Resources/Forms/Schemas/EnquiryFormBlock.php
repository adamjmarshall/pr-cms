<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Forms\Schemas;

use AdamMarshall\FilamentCms\Models\Form;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;

class EnquiryFormBlock
{
    public static function make(): Block
    {
        return Block::make('enquiry_form')
            ->label('Enquiry form')
            ->icon(Heroicon::OutlinedClipboardDocumentList)
            ->schema([
                Select::make('form')
                    ->options(fn (): array => Form::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->required(),
            ]);
    }
}
