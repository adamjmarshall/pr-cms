<?php

namespace AdamMarshall\FilamentCms\Filament\Actions;

use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Models\NewsPost;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

/**
 * Chooses a post to lead the news page, or goes back to leading with the newest.
 */
class LeadStoryAction
{
    /**
     * @return array<Action>
     */
    public static function both(): array
    {
        return [static::choose(), static::stop()];
    }

    public static function choose(): Action
    {
        return Action::make('chooseAsLead')
            ->label('Make lead story')
            ->icon(Heroicon::OutlinedStar)
            ->color('gray')
            ->authorize('update')
            ->visible(fn (NewsPost $record): bool => FilamentCmsPlugin::get()->hasRichNews() && ! $record->isChosenAsLead())
            ->requiresConfirmation()
            ->modalHeading('Make this the lead story?')
            ->modalDescription(fn (NewsPost $record): string => $record->isPublished()
                ? 'It will lead the news page until another story is chosen.'
                : 'It will lead the news page once it\'s published. Until then, the current lead story stays.')
            ->modalSubmitActionLabel('Make lead story')
            ->action(fn (NewsPost $record) => $record->chooseAsLead())
            ->successNotificationTitle('Lead story chosen')
            ->after(fn (Action $action) => $action->success());
    }

    public static function stop(): Action
    {
        return Action::make('stopLeading')
            ->label('Stop leading')
            ->icon(Heroicon::Star)
            ->color('gray')
            ->authorize('update')
            ->visible(fn (NewsPost $record): bool => FilamentCmsPlugin::get()->hasRichNews() && $record->isChosenAsLead())
            ->requiresConfirmation()
            ->modalHeading('Stop leading with this story?')
            ->modalDescription(fn (NewsPost $record): string => $record->isPublished()
                ? 'The news page will go back to leading with the newest post.'
                : 'It won\'t become the lead story when it\'s published.')
            ->modalSubmitActionLabel('Stop leading')
            ->action(fn (NewsPost $record) => $record->stopLeading())
            ->successNotificationTitle('No longer the lead story')
            ->after(fn (Action $action) => $action->success());
    }
}
