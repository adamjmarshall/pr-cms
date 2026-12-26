<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Enquiries\Schemas;

use AdamMarshall\FilamentCms\Models\Enquiry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class EnquiryInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        TextEntry::make('type'),
                        TextEntry::make('form.name')
                            ->label('Form'),
                        TextEntry::make('created_at')
                            ->label('Received')
                            ->dateTime(),
                        TextEntry::make('emailed_to')
                            ->placeholder('Not emailed'),
                    ]),
                Section::make('Answers')
                    ->schema(fn (Enquiry $record): array => [
                        TextEntry::make('name'),
                        TextEntry::make('email')
                            ->url(fn (string $state): string => 'mailto:'.rawurlencode($state)),
                        ...collect($record->answers)->map(
                            fn (array $answer, int $index): TextEntry => TextEntry::make("answer_{$index}")
                                ->label($answer['label'])
                                ->state($answer['value'])
                                ->placeholder('Not answered')
                                ->formatStateUsing(fn (string $state): HtmlString => new HtmlString(nl2br(e($state)))),
                        )->all(),
                    ]),
            ]);
    }
}
