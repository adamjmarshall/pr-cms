<?php

namespace AdamMarshall\FilamentCms\Models;

use AdamMarshall\FilamentCms\Database\Factories\FormFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Enquiry types are `[key, label, email]`. Questions are `[key, kind, label, help, required,
 * options, types]`, where `types` holds the keys of the enquiry types that are asked it, and
 * is empty if they all are. Keys never change, so either can be relabelled safely.
 */
class Form extends Model
{
    /** @use HasFactory<FormFactory> */
    use HasFactory;

    public const KINDS = [
        'name' => 'Sender’s name',
        'email' => 'Sender’s email',
        'tel' => 'Phone number',
        'organisation' => 'Group or organisation',
        'text' => 'Short text',
        'textarea' => 'Long text',
        'number' => 'Whole number',
        'date' => 'Date',
        'select' => 'List of choices',
        'checkbox' => 'Tick box',
    ];

    /** Always asked and required, because staff need them to reply. */
    public const SENDER_KINDS = ['name', 'email'];

    protected $table = 'cms_forms';

    protected $fillable = [
        'name',
        'types_label',
        'types',
        'questions',
        'note',
        'button_label',
        'confirmation',
        'keep_months',
    ];

    protected $attributes = [
        'types_label' => 'What is your enquiry about?',
        'button_label' => 'Send enquiry',
        'confirmation' => 'Thank you. We’ve received your enquiry and will get back to you.',
        'keep_months' => 12,
    ];

    protected function casts(): array
    {
        return [
            'types' => 'array',
            'questions' => 'array',
            'keep_months' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $form): void {
            $form->types = static::withKeys($form->types);
            $form->questions = static::withKeys($form->questions);

            foreach (static::SENDER_KINDS as $kind) {
                if (collect($form->questions)->where('kind', $kind)->count() !== 1) {
                    throw new InvalidArgumentException("A form needs exactly one question of the kind [{$kind}].");
                }
            }

            if ($form->types === []) {
                throw new InvalidArgumentException('A form needs at least one enquiry type.');
            }
        });
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected static function withKeys(?array $items): array
    {
        return array_map(
            fn (array $item): array => [...$item, 'key' => $item['key'] ?? Str::lower((string) Str::ulid())],
            array_values($items ?? []),
        );
    }

    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class);
    }

    /**
     * Finds an enquiry type by its key, or by its label as it would appear in a link
     * ("school-visit").
     *
     * @return array{key: string, label: string, email?: ?string}|null
     */
    public function findType(mixed $type): ?array
    {
        return is_string($type) ? collect($this->types)->first(
            fn (array $candidate): bool => $candidate['key'] === $type || Str::slug($candidate['label']) === $type,
        ) : null;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function questionsFor(string $typeKey): array
    {
        return collect($this->questions)
            ->filter(fn (array $question): bool => static::typesAsked($question) === []
                || in_array($typeKey, static::typesAsked($question), true))
            ->values()
            ->all();
    }

    /**
     * @return array<int, string> Keys of the enquiry types that are asked the question, or empty for all.
     */
    public static function typesAsked(array $question): array
    {
        return in_array($question['kind'], static::SENDER_KINDS, true) ? [] : array_values($question['types'] ?? []);
    }

    public static function isRequired(array $question): bool
    {
        return in_array($question['kind'], static::SENDER_KINDS, true) || ($question['required'] ?? false);
    }

    protected static function newFactory(): FormFactory
    {
        return FormFactory::new();
    }
}
