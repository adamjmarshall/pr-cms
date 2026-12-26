<?php

namespace AdamMarshall\FilamentCms\View\Components;

use AdamMarshall\FilamentCms\Images\SelectedImage;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Shows a library image. Nothing is shown if there isn't one.
 */
class Image extends Component
{
    public ?SelectedImage $selected;

    /**
     * @param  mixed  $image  What the image picker saved, an image's ID or the image itself.
     * @param  string  $sizes  How wide the image is on screen, as for the HTML `sizes` attribute.
     * @param  ?string  $alt  Replaces the alt text the editor chose.
     * @param  bool  $figure  Whether to show the caption and credit too.
     */
    public function __construct(
        mixed $image = null,
        public string $sizes = '100vw',
        public ?string $alt = null,
        public bool $figure = false,
        public ?string $figureClass = null,
    ) {
        $this->selected = SelectedImage::from($image);
    }

    public function shouldRender(): bool
    {
        return $this->selected !== null;
    }

    public function render(): View
    {
        return view('filament-cms::image');
    }
}
