<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Pages\Actions;

use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\PagePreviews;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Resources\Pages\CreateRecord;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Enums\Width;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;

/**
 * Shows the form as it stands, saved or not, on the website's own page template.
 */
class PreviewPageAction
{
    public static function make(): Action
    {
        return Action::make('preview')
            ->icon(Heroicon::OutlinedEye)
            ->color('gray')
            ->visible(fn (): bool => FilamentCmsPlugin::get()->canPreviewPages())
            ->mountUsing(function (CreateRecord|EditRecord $livewire): void {
                $form = $livewire->form;

                // Not getState(), which also saves relationships and deletes attachments that
                // have been removed from the text but are still on the published page.
                $form->validate();
                $form->callBeforeStateDehydrated(); // Stores new uploads, so the preview can link to them.

                $livewire->mergeMountedActionArguments([
                    'token' => PagePreviews::store($livewire->getRecord(), $form->getStateSnapshot()),
                ]);
            })
            ->modalHeading('Preview')
            ->modalDescription('Includes changes you haven\'t saved yet. Visitors can\'t see this.')
            ->modalWidth(Width::Screen)
            ->modalContent(fn (array $arguments): View => view('filament-cms::filament.page-preview', [
                'url' => Filament::getCurrentPanel()->route('filament-cms.pages.preview', ['token' => $arguments['token']]),
            ]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Close');
    }
}
