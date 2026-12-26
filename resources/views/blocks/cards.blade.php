@php
    $layout = $data['layout'] ?? 'photo';
    $isBox = in_array($layout, ['beside', 'box'], true);
    $count = count($data['items']);
    $columns = match (true) {
        $count === 1 => '@3xl:max-w-2xl',
        $count === 2, $layout === 'beside' => '@2xl:grid-cols-2',
        $count % 3 === 0 => '@2xl:grid-cols-3',
        default => '@lg:grid-cols-2 @5xl:grid-cols-4',
    };
    // Keeps the headings in order when the block has none of its own.
    $heading = filled($data['heading'] ?? null) ? 'h3' : 'h2';
@endphp
<x-filament-cms::section :background="$data['background'] ?? 'white'" :heading="$data['heading'] ?? null" :intro="$data['intro'] ?? null" :anchor="$data['anchor'] ?? null" class="cms-cards">
    <ul role="list" class="grid gap-6 {{ $columns }}">
        @foreach ($data['items'] as $card)
            @php($photo = $layout === 'line' ? null : \AdamMarshall\FilamentCms\Images\SelectedImage::from($card['image'] ?? null))
            <li @class([
                'min-w-0',
                'overflow-hidden rounded bg-white text-stone-900 [--cms-heading:var(--color-brand-700)] [--cms-line:rgb(0_0_0/0.15)] [--cms-button:var(--color-brand-700)] [--cms-button-hover:var(--color-brand-800)] [--cms-button-text:#fff]' => $isBox,
                'ring-1 ring-black/10' => $isBox && ($data['background'] ?? 'white') === 'white',
                'grid min-h-44 grid-cols-[2fr_3fr]' => $layout === 'beside' && $photo,
                'border-t-2 border-[var(--cms-heading)] pt-3' => $layout === 'line',
            ])>
                @if ($photo)
                    <x-filament-cms::image :image="$photo" sizes="(min-width: 48rem) 33vw, 100vw" @class([
                        'w-full object-cover',
                        'aspect-[16/10]' => $layout !== 'beside',
                        'h-0 min-h-full' => $layout === 'beside', // As tall as the words, whatever its shape.
                        'rounded' => $layout === 'photo',
                    ]) />
                @endif
                <div @class(['space-y-2', 'p-5' => $isBox, 'pt-3' => $layout === 'photo' && $photo])>
                    <div class="flex flex-wrap items-baseline justify-between gap-x-4">
                        <{{ $heading }} class="text-xl leading-snug font-bold text-[color:var(--cms-heading)]">{{ $card['heading'] }}</{{ $heading }}>
                        @if (filled($card['price'] ?? null))
                            <p class="text-2xl font-bold text-[color:var(--cms-heading)]">{{ $card['price'] }}</p>
                        @endif
                    </div>
                    @if (filled($card['text'] ?? null))
                        <p class="whitespace-pre-line">{{ $card['text'] }}</p>
                    @endif
                    @if (filled($card['highlight'] ?? null))
                        <p class="font-semibold">{{ $card['highlight'] }}</p>
                    @endif
                    <x-filament-cms::section.facts :facts="$card['facts'] ?? []" />
                    <x-filament-cms::section.links :links="$card['links'] ?? []" :style="$data['link_style'] ?? 'links'" class="pt-1" />
                    @if ($photo?->credit())
                        <p class="text-sm">{{ $photo->credit() }}</p>
                    @endif
                </div>
            </li>
        @endforeach
    </ul>
    @if (filled($data['note'] ?? null))
        <p class="mt-5 text-sm">{{ $data['note'] }}</p>
    @endif
</x-filament-cms::section>
