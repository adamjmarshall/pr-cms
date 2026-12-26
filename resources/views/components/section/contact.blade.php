{{-- The inside of a contact box, which can also sit beside questions. --}}
@props(['data'])
<x-filament-cms::section :background="$data['background'] ?? 'accent'" :anchor="$data['anchor'] ?? null" :padded="false" class="cms-contact-box rounded">
    <div class="space-y-3 p-6">
        <h2 class="font-heading text-2xl leading-tight font-bold text-[color:var(--cms-heading)]">{{ $data['heading'] }}</h2>
        @if (filled($data['text'] ?? null))
            <p class="whitespace-pre-line">{{ $data['text'] }}</p>
        @endif
        @if (filled($data['phone'] ?? null))
            <p><a href="tel:{{ preg_replace('/[^\d+]/', '', $data['phone']) }}" class="text-2xl font-bold text-[color:var(--cms-heading)] hover:underline">{{ $data['phone'] }}</a></p>
        @endif
        @if (filled($data['email'] ?? null))
            <p><a href="mailto:{{ $data['email'] }}" class="font-semibold break-words underline underline-offset-4 hover:no-underline">{{ $data['email'] }}</a></p>
        @endif
        <x-filament-cms::section.links :links="$data['links'] ?? []" class="pt-1" />
    </div>
</x-filament-cms::section>
