<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\Pages;

use AdamMarshall\FilamentCms\Filament\Actions\PreviewAction;
use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\NewsPostResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditNewsPost extends EditRecord
{
    protected static string $resource = NewsPostResource::class;

    protected function getHeaderActions(): array
    {
        return [
            PreviewAction::make(),
            DeleteAction::make(),
        ];
    }
}
