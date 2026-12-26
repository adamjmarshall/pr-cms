@php($text = \AdamMarshall\FilamentCms\Models\ReusableText::query()->find($data['reusable_text'] ?? null))
@if ($text)
    <x-filament-cms::section :background="$data['background'] ?? 'white'" :heading="($data['show_title'] ?? true) ? $text->title : null" :anchor="$data['anchor'] ?? null" class="cms-reusable-text">
        <x-filament-cms::section.text :html="$text->body" />
    </x-filament-cms::section>
@endif
