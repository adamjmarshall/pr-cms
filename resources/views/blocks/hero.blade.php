@php
    $layout = $data['layout'] ?? 'beside';
    $photo = \AdamMarshall\FilamentCms\Images\SelectedImage::from($data['image'] ?? null);
    $isBeside = $photo && $layout === 'beside';
    $isBehind = $photo && $layout === 'behind';
@endphp
<x-filament-cms::section :background="$data['background'] ?? 'brand'" :padded="false" class="cms-hero">
    <div @class(['bg-inherit', '@4xl:grid @4xl:min-h-[32rem] @4xl:grid-cols-[43fr_57fr]' => $isBeside])>
        @if ($photo && ! $isBeside)
            <x-filament-cms::image :image="$photo" sizes="100vw" loading="eager" fetchpriority="high" class="aspect-[4/3] w-full object-cover @3xl:aspect-[21/9]" />
        @endif
        <div @class([
            'bg-inherit px-5 py-10',
            'flex flex-col justify-center @4xl:px-12' => $isBeside,
            'mx-auto max-w-[77.5rem]' => ! $isBeside,
            '@4xl:grid @4xl:grid-cols-2 @4xl:items-end @4xl:gap-12' => $photo && $layout === 'above',
        ])>
            <div @class(['relative @4xl:-mt-52 @4xl:ml-auto @4xl:max-w-xl @4xl:p-10' => $isBehind, 'bg-inherit' => $isBehind])>
                <h1 class="font-heading text-4xl leading-none font-bold text-balance text-[color:var(--cms-heading)] @xl:text-5xl @5xl:text-6xl">{{ $data['heading'] }}</h1>
                @if (filled($data['subheading'] ?? null))
                    <p class="mt-3 text-2xl leading-snug font-semibold">{{ $data['subheading'] }}</p>
                @endif
                @if (! ($photo && $layout === 'above'))
                    @include('filament-cms::blocks.hero.words')
                @endif
            </div>
            @if ($photo && $layout === 'above')
                <div>@include('filament-cms::blocks.hero.words')</div>
            @endif
        </div>
        @if ($isBeside)
            <x-filament-cms::image :image="$photo" sizes="(min-width: 56rem) 57vw, 100vw" loading="eager" fetchpriority="high" class="aspect-[4/3] h-full w-full object-cover @4xl:aspect-auto" />
        @endif
    </div>
</x-filament-cms::section>
