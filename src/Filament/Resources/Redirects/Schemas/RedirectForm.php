<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Redirects\Schemas;

use AdamMarshall\FilamentCms\Models\Redirect;
use AdamMarshall\FilamentCms\Support\Address;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class RedirectForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('from')
                    ->label('Old address')
                    ->placeholder('/old-page')
                    ->helperText('Only used while there\'s no page at this address.')
                    ->required()
                    ->rule(fn (Get $get, ?Redirect $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($get, $record): void {
                        $existing = Redirect::findFor($value);

                        if ($existing && ! $existing->is($record)) {
                            $fail('This address already has a redirect.');
                        } elseif ($problem = Redirect::problem($value, $get('to') ?: '/', Redirect::savedLookup($record))) {
                            // Anything wrong with the new address alone is shown beside it.
                            if (blank($get('to')) || Address::isPage($get('to'))) {
                                $fail($problem);
                            }
                        }
                    }),
                TextInput::make('to')
                    ->label('New address')
                    ->placeholder('/new-page or https://')
                    ->required()
                    ->maxLength(2048)
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (! Address::isPage($value)) {
                            $fail('Enter a full address starting with https://, or one on this website starting with /.');
                        }
                    }),
                Select::make('permanent')
                    ->label('Type')
                    ->boolean('Permanent', 'Temporary')
                    ->default(true)
                    ->helperText('Search engines replace the old address with the new one if it\'s permanent.')
                    ->selectablePlaceholder(false)
                    ->required(),
            ]);
    }
}
