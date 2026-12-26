<?php

namespace AdamMarshall\FilamentCms\Filament\Forms;

use AdamMarshall\FilamentCms\Filament\Resources\Images\Schemas\ImageForm;
use AdamMarshall\FilamentCms\Filament\Resources\Images\Tables\ImagePickerTable;
use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Images\ImageUsages;
use AdamMarshall\FilamentCms\Images\SelectedImage;
use AdamMarshall\FilamentCms\Models\Image;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\TableSelect;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Gate;
use LogicException;

/**
 * Chooses an image from the shared library, or uploads a new one to it. The value is an array:
 * `library_image` (the image's ID), and `alt` and `caption` if they're different in this place.
 */
class ImagePicker extends Field
{
    protected string $view = 'filament-cms::forms.image-picker';

    protected function setUp(): void
    {
        parent::setUp();

        $this->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
            if (filled($value) && SelectedImage::from($value) === null) {
                $fail('This image is no longer in the library. Choose another.');
            }
        });

        $this->dehydrateStateUsing(fn (mixed $state): ?array => blank($state[ImageUsages::KEY] ?? null) ? null : [
            ImageUsages::KEY => (int) $state[ImageUsages::KEY],
            'alt' => ($state['alt'] ?? null) ?: null,
            'caption' => ($state['caption'] ?? null) ?: null,
        ]);

        $this->registerActions([
            fn (self $component): Action => $component->getChooseAction(),
            fn (self $component): Action => $component->getUploadAction(),
            fn (self $component): Action => $component->getTextAction(),
            fn (self $component): Action => $component->getRemoveAction(),
        ]);
    }

    public function getSelectedImage(): ?SelectedImage
    {
        $this->ensureUsesAreFound();

        return SelectedImage::from($this->getState());
    }

    protected function getChooseAction(): Action
    {
        return Action::make('chooseImage')
            ->label(fn (self $component): string => blank($component->getState()) ? 'Choose from library' : 'Choose another')
            ->icon(Heroicon::OutlinedPhoto)
            ->color('gray')
            ->visible(fn (self $component): bool => ! $component->isDisabled() && Gate::allows('viewAny', Image::class))
            ->slideOver()
            ->modalHeading('Choose an image')
            ->modalSubmitActionLabel('Use this image')
            ->fillForm(fn (self $component): array => [
                'image' => filled($id = $component->getState()[ImageUsages::KEY] ?? null) ? (string) $id : null,
            ])
            ->schema([
                TableSelect::make('image')
                    ->hiddenLabel()
                    ->required()
                    ->tableConfiguration(ImagePickerTable::class),
            ])
            ->action(fn (self $component, array $data) => $component->select($data['image']));
    }

    protected function getUploadAction(): Action
    {
        return Action::make('uploadImage')
            ->label('Upload new')
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('gray')
            ->visible(fn (self $component): bool => ! $component->isDisabled() && Gate::allows('create', Image::class))
            ->slideOver()
            ->modalHeading('Upload an image to the library')
            ->modalSubmitActionLabel('Upload')
            ->model(Image::class)
            ->schema(ImageForm::components())
            ->action(fn (self $component, array $data) => $component->select(Image::query()->create($data)->getKey()));
    }

    protected function getTextAction(): Action
    {
        return Action::make('changeImageText')
            ->label('Change text here')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->color('gray')
            ->visible(fn (self $component): bool => ! $component->isDisabled() && filled($component->getState()))
            ->modalHeading('Alt text and caption')
            ->modalDescription('Changes made here only apply in this place. Leave a box empty to use the library\'s text.')
            ->modalSubmitActionLabel('Done')
            ->fillForm(fn (self $component): array => [
                'alt' => $component->getState()['alt'] ?? null,
                'caption' => $component->getState()['caption'] ?? null,
            ])
            ->schema(function (self $component): array {
                $image = $component->getSelectedImage()?->image;

                return [
                    TextInput::make('alt')
                        ->label('Alt text')
                        ->placeholder($image?->decorative ? 'Decorative, so skipped by screen readers' : $image?->alt)
                        ->maxLength(255),
                    TextInput::make('caption')
                        ->placeholder($image?->caption)
                        ->maxLength(255),
                ];
            })
            ->action(fn (self $component, array $data) => $component
                ->state([...$component->getState(), 'alt' => $data['alt'], 'caption' => $data['caption']])
                ->callAfterStateUpdated());
    }

    protected function getRemoveAction(): Action
    {
        return Action::make('removeImage')
            ->label('Remove')
            ->icon(Heroicon::OutlinedXMark)
            ->color('gray')
            ->visible(fn (self $component): bool => ! $component->isDisabled() && filled($component->getState()))
            ->action(fn (self $component) => $component->state(null)->callAfterStateUpdated());
    }

    /**
     * Any alt text or caption written for the previous image is dropped, as it won't suit this one.
     */
    protected function select(int|string $id): void
    {
        $current = $this->getState()[ImageUsages::KEY] ?? null;

        if ((int) $current === (int) $id) {
            return;
        }

        $this->state([ImageUsages::KEY => (int) $id, 'alt' => null, 'caption' => null])->callAfterStateUpdated();
    }

    /**
     * Otherwise the library would let editors delete images this form is using.
     */
    protected function ensureUsesAreFound(): void
    {
        if (! FilamentCmsPlugin::get()->hasImageLibrary()) {
            throw new LogicException('Turn on the image library with [FilamentCmsPlugin::make()->imageLibrary()] to use an ImagePicker.');
        }

        $model = $this->getModel();

        if ($model !== null && ! collect(ImageUsages::models())->contains(fn (string $searched): bool => is_a($model, $searched, true))) {
            throw new LogicException("Add [{$model}] to [FilamentCmsPlugin::make()->imageLibrary(usedIn: [...])], so images it uses can't be deleted.");
        }
    }
}
