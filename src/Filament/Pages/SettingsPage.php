<?php

namespace AdamMarshall\FilamentCms\Filament\Pages;

use AdamMarshall\FilamentCms\Policies\SettingsPolicy;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use UnitEnum;

/**
 * A screen with a single form for something there's only one of.
 *
 * @property-read Schema $form
 */
abstract class SettingsPage extends Page
{
    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    /**
     * @return array<string, mixed>
     */
    abstract protected function load(): array;

    /**
     * @param  array<string, mixed>  $data
     */
    abstract protected function store(array $data): void;

    abstract public function form(Schema $schema): Schema;

    public static function canAccess(): bool
    {
        return Filament::auth()->user()?->can(SettingsPolicy::permission()) ?? false;
    }

    public function mount(): void
    {
        $this->form->fill($this->load());
    }

    public function defaultForm(Schema $schema): Schema
    {
        return $schema->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')
                            ->label('Save changes')
                            ->submit('save')
                            ->keyBindings(['mod+s']),
                    ])->key('form-actions'),
                ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->store($this->form->getState());

        Notification::make()->success()->title('Saved')->send();
    }
}
