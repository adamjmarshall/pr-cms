<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Pages\Pages;

use AdamMarshall\FilamentCms\Filament\Actions\PreviewAction;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\PageResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePage extends CreateRecord
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            PreviewAction::make(),
        ];
    }
}
