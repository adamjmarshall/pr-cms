<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Images\Pages;

use AdamMarshall\FilamentCms\Filament\Actions\DeleteImageAction;
use AdamMarshall\FilamentCms\Filament\Resources\Images\ImageResource;
use Filament\Resources\Pages\EditRecord;

class EditImage extends EditRecord
{
    protected static string $resource = ImageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteImageAction::make(),
        ];
    }
}
