<?php

namespace AdamMarshall\FilamentCms\View\Components;

use AdamMarshall\FilamentCms\News\Film as NewsFilm;
use Illuminate\Contracts\View\View;
use Illuminate\View\Component;

/**
 * Plays a YouTube or Vimeo film on the page, or links to any other. Nothing is shown if there
 * isn't one.
 */
class Film extends Component
{
    public ?NewsFilm $film;

    /**
     * @param  ?string  $title  What the film shows, for people using a screen reader.
     */
    public function __construct(
        ?string $url = null,
        public ?string $title = null,
    ) {
        $this->film = NewsFilm::from($url);
    }

    public function shouldRender(): bool
    {
        return $this->film !== null;
    }

    public function render(): View
    {
        return view('filament-cms::film');
    }
}
