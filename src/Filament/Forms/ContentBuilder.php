<?php

namespace AdamMarshall\FilamentCms\Filament\Forms;

use AdamMarshall\FilamentCms\Filament\Blocks\BasicBlocks;
use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;

/**
 * The block editor, with every block the website has turned on. Use it in any form whose
 * content is shown with `<x-filament-cms::blocks>`.
 */
class ContentBuilder extends Builder
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->exceptBlocks([]);
        $this->collapsible();
        $this->blockNumbers(false);
        $this->columnSpanFull();

        if (FilamentCmsPlugin::get()->hasSectionBlocks()) {
            $this->blockPickerColumns(2);
            $this->blockPickerWidth('2xl');
        }
    }

    /**
     * Leaves out blocks that don't suit this form, by name. Any already saved in the content are
     * removed when it's next saved.
     *
     * @param  array<string>  $names
     */
    public function exceptBlocks(array $names): static
    {
        return $this->blocks(array_values(array_filter(
            [...BasicBlocks::make(), ...FilamentCmsPlugin::get()->getPageBlocks()],
            fn (Block $block): bool => ! in_array($block->getName(), $names, true),
        )));
    }
}
