<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Pages\Pages;

use AdamMarshall\FilamentCms\Filament\Resources\Pages\Actions\PreviewPageAction;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\PageResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            PreviewPageAction::make(),
            DeleteAction::make(),
        ];
    }
}
