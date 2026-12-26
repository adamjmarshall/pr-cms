<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Pages\Pages;

use AdamMarshall\FilamentCms\Filament\Resources\Pages\Actions\PreviewPageAction;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\PageResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePage extends CreateRecord
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            PreviewPageAction::make(),
        ];
    }
}
