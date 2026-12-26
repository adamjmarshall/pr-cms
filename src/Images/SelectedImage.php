<?php

namespace AdamMarshall\FilamentCms\Images;

use AdamMarshall\FilamentCms\Models\Image;

/**
 * A library image as chosen in one place, with any alt text and caption written for that place.
 */
class SelectedImage
{
    public function __construct(
        public readonly Image $image,
        protected ?string $altOverride = null,
        protected ?string $captionOverride = null,
    ) {}

    /**
     * Accepts what the image picker saves, an image's ID or the image itself. Null if there
     * isn't one.
     */
    public static function from(mixed $value): ?self
    {
        if ($value instanceof self) {
            return $value;
        }

        if ($value instanceof Image) {
            return new self($value);
        }

        $id = is_array($value) ? ($value[ImageUsages::KEY] ?? null) : $value;
        $image = is_numeric($id) ? Image::query()->find((int) $id) : null;

        return $image ? new self(
            $image,
            is_array($value) ? ($value['alt'] ?? null) : null,
            is_array($value) ? ($value['caption'] ?? null) : null,
        ) : null;
    }

    /**
     * Empty if the image is decorative, which tells screen readers to skip it.
     */
    public function alt(): string
    {
        if (filled($this->altOverride)) {
            return $this->altOverride;
        }

        return $this->image->decorative ? '' : ($this->image->alt ?? '');
    }

    public function caption(): ?string
    {
        return filled($this->captionOverride) ? $this->captionOverride : ($this->image->caption ?: null);
    }

    public function credit(): ?string
    {
        return $this->image->credit ?: null;
    }
}
