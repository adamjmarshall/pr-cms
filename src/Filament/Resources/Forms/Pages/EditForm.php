<?php

namespace AdamMarshall\FilamentCms\Filament\Resources\Forms\Pages;

use AdamMarshall\FilamentCms\Filament\Resources\Forms\FormResource;
use AdamMarshall\FilamentCms\Models\Form;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditForm extends EditRecord
{
    protected static string $resource = FormResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                // Checked here as well as in the policy, which super admins often bypass.
                ->hidden(fn (Form $record): bool => $record->enquiries()->exists()),
        ];
    }
}
