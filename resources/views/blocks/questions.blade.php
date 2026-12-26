@php
    $contact ??= null;
    $shared = \AdamMarshall\FilamentCms\Models\ReusableText::query()->findMany(array_filter(array_column($data['items'], 'reusable_text')))->keyBy('id');
    $questions = collect($data['items'])
        ->map(fn (array $item): ?array => filled($item['reusable_text'] ?? null)
            ? (($text = $shared->get($item['reusable_text'])) ? ['question' => $text->title, 'answer' => $text->body] : null)
            : $item)
        ->filter();
@endphp
<x-filament-cms::section :background="$data['background'] ?? 'white'" :anchor="$data['anchor'] ?? null" class="cms-questions">
    <div @class(['grid gap-10 @4xl:grid-cols-[2fr_1fr] @4xl:gap-16' => $contact])>
        <div class="max-w-3xl">
            @if (filled($data['heading'] ?? null))
                <x-filament-cms::section.heading>{{ $data['heading'] }}</x-filament-cms::section.heading>
            @endif
            @if (filled($data['intro'] ?? null))
                <p class="mt-2 text-lg whitespace-pre-line">{{ $data['intro'] }}</p>
            @endif
            <div class="mt-4 border-t-2 border-[var(--cms-heading)]">
                @foreach ($questions as $question)
                    <details class="border-b border-[var(--cms-line)]" @if ($loop->first) open @endif>
                        <summary class="cursor-pointer py-3.5 text-lg font-bold text-[color:var(--cms-heading)] hover:underline">{{ $question['question'] ?? '' }}</summary>
                        <x-filament-cms::section.text :html="$question['answer'] ?? null" class="pb-5" />
                    </details>
                @endforeach
            </div>
            <x-filament-cms::section.links :links="$data['links'] ?? []" style="links" class="mt-5" />
        </div>
        @if ($contact)
            <div>
                <x-filament-cms::section.contact :data="$contact" />
            </div>
        @endif
    </div>
</x-filament-cms::section>
