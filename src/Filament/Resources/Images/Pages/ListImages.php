<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Images\Pages;

use AdamMarshall\FilamentCms\Filament\Resources\Images\ImageResource;
use AdamMarshall\FilamentCms\Images\ImageUsages;
use AdamMarshall\FilamentCms\Models\Image;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListImages extends ListRecords
{
    protected static string $resource = ImageResource::class;

    /** @var array<int, int>|null */
    protected ?array $usageCounts = null;

    /**
     * Counted once for the whole table, as it means looking through all the website's content.
     */
    public function usageCount(Image $image): int
    {
        $this->usageCounts ??= ImageUsages::counts();

        return $this->usageCounts[$image->getKey()] ?? 0;
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
