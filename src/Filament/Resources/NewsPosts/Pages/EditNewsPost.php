<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\Pages;

use AdamMarshall\FilamentCms\Filament\Actions\LeadStoryAction;
use AdamMarshall\FilamentCms\Filament\Actions\PreviewAction;
use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\NewsPostResource;
use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditNewsPost extends EditRecord
{
    protected static string $resource = NewsPostResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        if (FilamentCmsPlugin::get()->hasRichNews()) {
            $data['content'] = $this->getRecord()->editableBlocks();
        }

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [
            PreviewAction::make(),
            ...LeadStoryAction::both(),
            DeleteAction::make(),
        ];
    }
}
