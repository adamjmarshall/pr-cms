<?php

namespace AdamMarshall\FilamentCms\Filament\Actions;

use AdamMarshall\FilamentCms\Images\ImageUsages;
use AdamMarshall\FilamentCms\Models\Image;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Illuminate\Contracts\View\View;

/**
 * Deletes a library image, or shows where it's used if that's stopping it from being deleted.
 */
class DeleteImageAction
{
    public static function make(): DeleteAction
    {
        $isUsed = fn (Image $record): bool => ImageUsages::for($record)->isNotEmpty();

        return DeleteAction::make()
            ->modalHeading(fn (Image $record): string => $isUsed($record) ? 'This image is in use' : 'Delete image')
            ->modalDescription(fn (Image $record): string => $isUsed($record)
                ? 'Remove it from these places first, then you can delete it.'
                : 'Are you sure? This can\'t be undone.')
            ->modalContent(fn (Image $record): ?View => $isUsed($record)
                ? view('filament-cms::images.usages', ['usages' => ImageUsages::for($record)])
                : null)
            ->modalSubmitAction(fn (Action $action, Image $record): Action|false => $isUsed($record) ? false : $action)
            ->failureNotificationTitle('This image is in use, so it can\'t be deleted');
    }
}
