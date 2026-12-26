<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\NewsPosts\Tables;

use AdamMarshall\FilamentCms\Filament\Actions\LeadStoryAction;
use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Models\NewsPost;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class NewsPostsTable
{
    public static function configure(Table $table): Table
    {
        $isRich = FilamentCmsPlugin::get()->hasRichNews();

        return $table
            ->description(fn (): ?string => $isRich ? self::leadStory() : null)
            ->columns([
                TextColumn::make('title')
                    ->searchable(),
                ...($isRich ? [
                    TextColumn::make('category.name'),
                    TextColumn::make('lead')
                        ->label('Lead story')
                        ->state(fn (NewsPost $record): ?string => match (true) {
                            ! $record->isChosenAsLead() => null,
                            $record->isPublished() => 'Leading',
                            default => 'Once published',
                        })
                        ->badge()
                        ->color(fn (string $state): string => $state === 'Leading' ? 'success' : 'info'),
                ] : []),
                TextColumn::make('published_at')
                    ->dateTime($isRich ? 'j M Y, H:i' : null)
                    ->placeholder('Draft')
                    ->sortable(),
            ])
            ->filters([
                ...($isRich ? [
                    SelectFilter::make('category')
                        ->relationship('category', 'name', fn (Builder $query) => $query->ordered())
                        ->preload(),
                ] : []),
            ])
            ->defaultSort('published_at', 'desc')
            ->recordActions([
                ...($isRich ? LeadStoryAction::both() : []),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    private static function leadStory(): ?string
    {
        $lead = NewsPost::leadStory();

        return match (true) {
            $lead === null => null,
            $lead->isChosenAsLead() => "“{$lead->title}” leads the news page.",
            default => "“{$lead->title}” leads the news page because it's the newest. You can choose a different story below.",
        };
    }
}
