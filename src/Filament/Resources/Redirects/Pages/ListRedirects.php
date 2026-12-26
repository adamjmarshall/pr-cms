<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Redirects\Pages;

use AdamMarshall\FilamentCms\Filament\Resources\Redirects\RedirectResource;
use AdamMarshall\FilamentCms\Support\RedirectImport;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Str;

class ListRedirects extends ListRecords
{
    protected static string $resource = RedirectResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('import')
                ->label('Import a list')
                ->color('gray')
                ->visible(fn (): bool => RedirectResource::canCreate())
                ->modalDescription('One redirect per line: the old address, the new address and, if it\'s temporary, the word "temporary". Old addresses that already have a redirect are updated.')
                ->modalSubmitActionLabel('Import')
                ->schema([
                    FileUpload::make('file')
                        ->label('CSV file')
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'])
                        ->maxSize(2048)
                        ->storeFiles(false)
                        ->requiredWithout('list'),
                    Textarea::make('list')
                        ->label('Or paste from a spreadsheet')
                        ->placeholder('/old-page, /new-page')
                        ->rows(8)
                        ->requiredWithout('file'),
                ])
                ->action(fn (array $data) => $this->import(implode("\n", array_filter([
                    ($data['file'] ?? null)?->get(),
                    $data['list'] ?? null,
                ])))),
            CreateAction::make(),
        ];
    }

    protected function import(string $list): void
    {
        $import = RedirectImport::run($list);

        $lines = collect($import->skipped)
            ->map(fn (string $problem, int $line): string => e("Line {$line}: {$problem}"));

        $body = collect(["{$import->created} added, {$import->updated} updated."])
            ->when($lines->isNotEmpty(), fn ($body) => $body
                ->push($lines->count().' '.Str::plural('line', $lines->count()).' skipped:')
                ->concat($lines->take(20))
                ->when($lines->count() > 20, fn ($body) => $body->push('…and '.($lines->count() - 20).' more.')))
            ->implode('<br>');

        Notification::make()
            ->title('Import finished')
            ->body($body)
            ->status($lines->isEmpty() ? 'success' : 'warning')
            ->persistent()
            ->send();
    }
}
