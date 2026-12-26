<?php

namespace AdamMarshall\FilamentCms\Filament\Actions;

use AdamMarshall\FilamentCms\Content\ReusableTextUsages;
use AdamMarshall\FilamentCms\Models\ReusableText;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Illuminate\Contracts\View\View;

/**
 * Deletes reusable text, or shows where it's used if that's stopping it from being deleted.
 */
class DeleteReusableTextAction
{
    public static function make(): DeleteAction
    {
        $isUsed = fn (ReusableText $record): bool => ReusableTextUsages::for($record)->isNotEmpty();

        return DeleteAction::make()
            ->modalHeading(fn (ReusableText $record): string => $isUsed($record) ? 'This text is in use' : 'Delete reusable text')
            ->modalDescription(fn (ReusableText $record): string => $isUsed($record)
                ? 'Remove it from these places first, then you can delete it.'
                : 'Are you sure? This can\'t be undone.')
            ->modalContent(fn (ReusableText $record): ?View => $isUsed($record)
                ? view('filament-cms::images.usages', ['usages' => ReusableTextUsages::for($record)])
                : null)
            ->modalSubmitAction(fn (Action $action, ReusableText $record): Action|false => $isUsed($record) ? false : $action)
            ->failureNotificationTitle('This text is in use, so it can\'t be deleted');
    }
}
