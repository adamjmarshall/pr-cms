<?php

namespace AdamMarshall\FilamentCms\Filament\Forms;

use Closure;
use Filament\Forms\Components\Field;

/**
 * Sets the part of an image to keep in view when it's cropped, as percentages from its top left.
 */
class FocalPointPicker extends Field
{
    protected string $view = 'filament-cms::forms.focal-point-picker';

    protected string|Closure|null $imageUrl = null;

    protected function setUp(): void
    {
        parent::setUp();

        $this->default(['x' => 50, 'y' => 50]);
        $this->afterStateHydrated(function (self $component, mixed $state): void {
            if (! isset($state['x'], $state['y'])) {
                $component->state(['x' => 50, 'y' => 50]);
            }
        });
        $this->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
            foreach (['x', 'y'] as $axis) {
                if (! is_array($value) || ! is_numeric($value[$axis] ?? null) || $value[$axis] < 0 || $value[$axis] > 100) {
                    $fail('Choose a point on the image.');

                    return;
                }
            }
        });
        $this->dehydrateStateUsing(fn (mixed $state): array => [
            'x' => (int) round((float) ($state['x'] ?? 50)),
            'y' => (int) round((float) ($state['y'] ?? 50)),
        ]);
    }

    public function imageUrl(string|Closure|null $url): static
    {
        $this->imageUrl = $url;

        return $this;
    }

    public function getImageUrl(): ?string
    {
        return $this->evaluate($this->imageUrl);
    }
}
