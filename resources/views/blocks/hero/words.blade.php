@if (filled($data['text'] ?? null))
    <p class="mt-4 max-w-xl text-lg whitespace-pre-line">{{ $data['text'] }}</p>
@endif
<x-filament-cms::section.links :links="$data['links'] ?? []" class="mt-6" />
