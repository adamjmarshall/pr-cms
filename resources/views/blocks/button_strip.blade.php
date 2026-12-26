<x-filament-cms::section :background="$data['background'] ?? 'accent'" :anchor="$data['anchor'] ?? null" class="cms-button-strip">
    <div class="flex flex-col gap-5 @3xl:flex-row @3xl:items-center @3xl:justify-between @3xl:gap-12">
        <div class="max-w-2xl">
            <x-filament-cms::section.heading>{{ $data['heading'] }}</x-filament-cms::section.heading>
            @if (filled($data['text'] ?? null))
                <p class="mt-2 text-lg whitespace-pre-line">{{ $data['text'] }}</p>
            @endif
        </div>
        <x-filament-cms::section.links :links="$data['links'] ?? []" class="shrink-0" />
    </div>
</x-filament-cms::section>
