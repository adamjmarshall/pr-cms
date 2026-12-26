<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Notices\Schemas;

use AdamMarshall\FilamentCms\Models\Notice;
use AdamMarshall\FilamentCms\Support\Address;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class NoticeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('message')
                    ->helperText('Shown in the bar across the top of the website. If notices overlap, the one that started most recently is shown.')
                    ->required()
                    ->maxLength(255)
                    ->columnSpanFull(),
                TextInput::make('link_label')
                    ->label('Link text')
                    ->placeholder('See times and fares')
                    ->requiredWith('link_url')
                    ->maxLength(255),
                TextInput::make('link_url')
                    ->label('Link address')
                    ->placeholder('https:// or /')
                    ->requiredWith('link_label')
                    ->rule(Address::linkRule())
                    ->maxLength(2048),
                DateTimePicker::make('starts_at')
                    ->label('Show from')
                    ->timezone(Notice::TIMEZONE)
                    ->seconds(false)
                    ->required(),
                DateTimePicker::make('ends_at')
                    ->label('Show until')
                    ->timezone(Notice::TIMEZONE)
                    ->seconds(false)
                    ->after('starts_at')
                    ->required(),
            ]);
    }
}
