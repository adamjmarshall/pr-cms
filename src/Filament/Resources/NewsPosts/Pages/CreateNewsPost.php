<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\Pages;

use AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\NewsPostResource;
use Filament\Resources\Pages\CreateRecord;

class CreateNewsPost extends CreateRecord
{
    protected static string $resource = NewsPostResource::class;
}
