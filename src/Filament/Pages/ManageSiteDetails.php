<?php

namespace AdamMarshall\FilamentCms\Filament\Pages;

use AdamMarshall\FilamentCms\Models\SiteDetails;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

class ManageSiteDetails extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Site details';

    protected static ?string $slug = 'site-details';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('phone')
                    ->maxLength(255),
                TextInput::make('email')
                    ->email()
                    ->maxLength(255),
                Textarea::make('address')
                    ->rows(4)
                    ->maxLength(1000)
                    ->columnSpanFull(),
                Repeater::make('social_links')
                    ->schema([
                        TextInput::make('name')
                            ->placeholder('Facebook')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('url')
                            ->label('Address')
                            ->url()
                            ->placeholder('https://')
                            ->required()
                            ->maxLength(2048),
                    ])
                    ->columns(2)
                    ->defaultItems(0)
                    ->addActionLabel('Add a link')
                    ->columnSpanFull(),
            ])
            ->columns(2);
    }

    protected function load(): array
    {
        return SiteDetails::current()->attributesToArray();
    }

    protected function store(array $data): void
    {
        SiteDetails::current()->fill($data)->save();
    }
}
