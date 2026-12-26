<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Pages\Pages;

use AdamMarshall\FilamentCms\Filament\Actions\PreviewAction;
use AdamMarshall\FilamentCms\Filament\Resources\Pages\PageResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    protected static string $resource = PageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            PreviewAction::make(),
            DeleteAction::make(),
        ];
    }
}
