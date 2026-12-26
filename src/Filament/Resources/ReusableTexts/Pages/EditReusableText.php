<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\ReusableTexts\Pages;

use AdamMarshall\FilamentCms\Filament\Actions\DeleteReusableTextAction;
use AdamMarshall\FilamentCms\Filament\Resources\ReusableTexts\ReusableTextResource;
use Filament\Resources\Pages\EditRecord;

class EditReusableText extends EditRecord
{
    protected static string $resource = ReusableTextResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteReusableTextAction::make(),
        ];
    }
}
