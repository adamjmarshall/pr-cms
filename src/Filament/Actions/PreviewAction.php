<?php

namespace AdamMarshall\FilamentCms\Filament\Actions;

use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Previews;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

/**
 * Shows the form as it stands, saved or not, on the website's own template in a new tab.
 */
class PreviewAction
{
    public static function make(): Action
    {
        return Action::make('preview')
            ->icon(Heroicon::OutlinedEye)
            ->color('gray')
            ->visible(fn (CreateRecord|EditRecord $livewire): bool => FilamentCmsPlugin::get()->canPreview($livewire->getModel()))
            ->action(function (CreateRecord|EditRecord $livewire): string {
                $form = $livewire->form;

                // Not getState(), which also saves relationships and deletes attachments that
                // have been removed from the text but are still in the published version.
                $form->validate();
                $form->callBeforeStateDehydrated(); // Stores new uploads, so the preview can link to them.

                return Filament::getCurrentPanel()->route('filament-cms.preview', [
                    'token' => Previews::store($livewire->getModel(), $livewire->getRecord(), $form->getStateSnapshot()),
                ]);
            })
            // Browsers block tabs that aren't opened straight from a click, so open a blank one
            // before asking the server for the preview. It closes again if the form isn't valid.
            ->alpineClickHandler(<<<'JS'
                const tab = window.open('', '_blank')

                $wire.mountAction('preview').then(
                    (url) => url ? tab?.location.replace(url) : tab?.close(),
                    () => tab?.close(),
                )
                JS);
    }
}
