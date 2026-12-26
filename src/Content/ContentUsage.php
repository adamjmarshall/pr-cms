<?php

namespace AdamMarshall\FilamentCms\Content;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Somewhere a library image or reusable text is used, such as a page.
 */
class ContentUsage
{
    public function __construct(
        public readonly Model $record,
    ) {}

    public function type(): string
    {
        $resource = Filament::getModelResource($this->record);

        return Str::ucfirst($resource ? $resource::getModelLabel() : Str::lower(Str::headline(class_basename($this->record))));
    }

    public function title(): string
    {
        foreach (['title', 'name'] as $attribute) {
            if (filled($title = $this->record->getAttributes()[$attribute] ?? null)) {
                return $title;
            }
        }

        return '#'.$this->record->getKey();
    }

    /**
     * Where to edit it, or null if the editor can't or it has no edit screen.
     */
    public function url(): ?string
    {
        $resource = Filament::getModelResource($this->record);

        return $resource && $resource::hasPage('edit') && Gate::allows('update', $this->record)
            ? $resource::getUrl('edit', ['record' => $this->record])
            : null;
    }
}
