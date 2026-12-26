<?php

namespace AdamMarshall\FilamentCms\Support;

use Illuminate\Support\Collection;

/**
 * An item in a menu, ready for a template.
 */
readonly class MenuItem
{
    /**
     * @param  ?string  $url  Null for headings, which aren't links.
     * @param  Collection<int, MenuItem>  $children
     */
    public function __construct(
        public string $label,
        public ?string $url,
        public Collection $children,
    ) {}
}
