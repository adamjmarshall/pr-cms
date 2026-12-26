<?php

namespace AdamMarshall\FilamentCms\Filament\Forms;

use AdamMarshall\FilamentCms\Content\ReusableTextUsages;
use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Models\ReusableText;
use Filament\Forms\Components\Select;
use LogicException;

/**
 * Chooses a piece of reusable text. It keeps its default name, because that's what is looked
 * for to find where each text is used.
 */
class ReusableTextSelect extends Select
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->label('Reusable text');
        $this->searchable();
        $this->options(function (self $component): array {
            $component->ensureUsesAreFound();

            return ReusableText::query()
                ->orderBy('title')
                ->get(['id', 'title', 'note'])
                ->mapWithKeys(fn (ReusableText $text): array => [$text->getKey() => $text->label()])
                ->all();
        });
        $this->dehydrateStateUsing(fn (mixed $state): ?int => filled($state) ? (int) $state : null);
    }

    public static function getDefaultName(): ?string
    {
        return ReusableTextUsages::KEY;
    }

    /**
     * Otherwise the CMS would let editors delete text this form is using.
     */
    protected function ensureUsesAreFound(): void
    {
        if (! FilamentCmsPlugin::get()->hasReusableText()) {
            throw new LogicException('Turn on reusable text with [FilamentCmsPlugin::make()->reusableText()] to use a ReusableTextSelect.');
        }

        if ($this->getName() !== ReusableTextUsages::KEY) {
            throw new LogicException('A ReusableTextSelect must be named ['.ReusableTextUsages::KEY.'], so the text it uses can\'t be deleted.');
        }

        $model = $this->getModel();

        if ($model !== null && ! ReusableTextUsages::searches($model)) {
            throw new LogicException("Add [{$model}] to [FilamentCmsPlugin::make()->reusableText(usedIn: [...])], so text it uses can't be deleted.");
        }
    }
}
