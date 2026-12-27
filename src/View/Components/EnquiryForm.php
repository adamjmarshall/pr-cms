<?php

namespace AdamMarshall\FilamentCms\View\Components;

use AdamMarshall\FilamentCms\FilamentCmsPlugin;
use AdamMarshall\FilamentCms\Models\Form;
use Illuminate\Contracts\View\View;
use Illuminate\Support\ViewErrorBag;
use Illuminate\View\Component;

/**
 * An enquiry form for visitors to fill in. Which questions show follows the chosen type with
 * CSS alone, so it works without JavaScript. The server ignores the ones that don't apply.
 */
class EnquiryForm extends Component
{
    /** A field people can't see, so only spam bots fill it in. */
    public const HONEYPOT = 'cms_leave_empty';

    /** The session key holding the id of the form that was just sent. */
    public const SENT = 'filament-cms.enquiry-sent';

    public ?Form $form;

    /**
     * @param  string  $typesAs  How the enquiry types are shown: "radios", or "list" for a drop-down list.
     */
    public function __construct(Form|int|string|null $form = null, public string $typesAs = 'radios')
    {
        $this->form = $form instanceof Form ? $form : ($form ? Form::query()->find($form) : null);
    }

    public static function anchor(Form $form): string
    {
        return "enquiry-form-{$form->id}";
    }

    public function shouldRender(): bool
    {
        return $this->form !== null && FilamentCmsPlugin::formsPanel() !== null;
    }

    public function render(): View
    {
        $id = static::anchor($this->form);
        $errors = $this->errors($id);
        $failed = $errors !== [];

        // What was typed is only this form's if this is the form that failed.
        $typed = fn (string $field): ?string => $failed && is_string(old($field)) ? old($field) : null;
        $type = $this->form->findType($typed('type')) ?? $this->form->findType(request()->query('enquiry')) ?? $this->form->types[0];

        $fields = collect($this->form->questions)->map(fn (array $question, int $index): array => [
            ...$question,
            'id' => "{$id}-question-{$index}",
            'field' => "answers[{$question['key']}]",
            'value' => $typed("answers.{$question['key']}"),
            'error' => $errors["answers.{$question['key']}"] ?? null,
            'required' => Form::isRequired($question),
            'types' => Form::typesAsked($question),
        ])->all();

        $typeIds = collect($this->form->types)->mapWithKeys(fn (array $type, int $index): array => [$type['key'] => "{$id}-type-{$index}"]);

        return view('filament-cms::enquiry-form', [
            'id' => $id,
            'sent' => session(self::SENT) === $this->form->id,
            'selected' => $type['key'],
            'typeIds' => $typeIds,
            'typeListId' => "{$id}-type",
            'fields' => $fields,
            'honeypot' => self::HONEYPOT,
            'styles' => count($this->form->types) > 1 ? $this->styles($id, $fields, $typeIds->all()) : '',
            // In the order of the form, each with the field to go to.
            'problems' => collect([['id' => $this->typesAs === 'list' ? "{$id}-type" : $typeIds->first(), 'error' => $errors['type'] ?? null], ...$fields])
                ->filter(fn (array $field): bool => $field['error'] !== null)
                ->map(fn (array $field): array => ['id' => $field['id'], 'message' => $field['error']])
                ->when(isset($errors['form']), fn ($problems) => $problems->push(['id' => null, 'message' => $errors['form']]))
                ->values(),
            // The saved form would be sent for real, so editors can't send it from a preview.
            'previewing' => request()->routeIs('*.filament-cms.preview'),
        ]);
    }

    /**
     * @return array<string, string> The first error for each field.
     */
    protected function errors(string $bag): array
    {
        $errors = session('errors');

        return $errors instanceof ViewErrorBag
            ? array_map(fn (array $messages): string => $messages[0], $errors->getBag($bag)->toArray())
            : [];
    }

    /**
     * Hides each question unless one of its types is chosen. Browsers too old for `:has()`
     * skip these rules and show every question.
     *
     * @param  array<int, array<string, mixed>>  $fields
     * @param  array<string, string>  $typeIds
     */
    protected function styles(string $id, array $fields, array $typeIds): string
    {
        return collect($fields)
            ->filter(fn (array $field): bool => $field['types'] !== [])
            ->map(function (array $field) use ($id, $typeIds): string {
                $chosen = collect($field['types'])
                    ->filter(fn (string $key): bool => isset($typeIds[$key]))
                    ->map(fn (string $key): string => "#{$typeIds[$key]}:checked")
                    ->implode(', ');

                return $chosen === ''
                    ? "#{$field['id']}-field { display: none }"
                    : "#{$id}:not(:has({$chosen})) #{$field['id']}-field { display: none }";
            })
            ->implode("\n");
    }
}
