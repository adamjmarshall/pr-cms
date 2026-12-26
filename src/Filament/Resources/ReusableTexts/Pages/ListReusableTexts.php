<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\ReusableTexts\Pages;

use AdamMarshall\FilamentCms\Content\ReusableTextUsages;
use AdamMarshall\FilamentCms\Filament\Resources\ReusableTexts\ReusableTextResource;
use AdamMarshall\FilamentCms\Models\ReusableText;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListReusableTexts extends ListRecords
{
    protected static string $resource = ReusableTextResource::class;

    /** @var array<int, int>|null */
    protected ?array $usageCounts = null;

    /**
     * Counted once for the whole table, as it means looking through all the website's content.
     */
    public function usageCount(ReusableText $text): int
    {
        $this->usageCounts ??= ReusableTextUsages::counts();

        return $this->usageCounts[$text->getKey()] ?? 0;
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
