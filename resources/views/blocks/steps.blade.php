@php($photo = \AdamMarshall\FilamentCms\Images\SelectedImage::from($data['image'] ?? null))
@php($heading = filled($data['heading'] ?? null) ? 'h3' : 'h2')
<x-filament-cms::section :background="$data['background'] ?? 'white'" :anchor="$data['anchor'] ?? null" class="cms-steps">
    <div @class(['grid gap-8 @3xl:items-center @3xl:gap-14', '@3xl:grid-cols-[2fr_3fr]' => $photo])>
        <x-filament-cms::image :image="$photo" figure sizes="(min-width: 48rem) 40vw, 100vw" class="h-auto w-full rounded" />
        <div @class(['max-w-3xl' => ! $photo])>
            @if (filled($data['heading'] ?? null))
                <x-filament-cms::section.heading>{{ $data['heading'] }}</x-filament-cms::section.heading>
            @endif
            @if (filled($data['intro'] ?? null))
                <p class="mt-2 text-lg whitespace-pre-line">{{ $data['intro'] }}</p>
            @endif
            <ol role="list" class="mt-3">
                @foreach ($data['items'] as $step)
                    <li class="flex gap-5 border-b border-[var(--cms-line)] py-4">
                        <span class="w-8 shrink-0 text-4xl leading-none font-bold text-[color:var(--cms-heading)]">{{ $loop->iteration }}</span>
                        <div class="min-w-0">
                            <{{ $heading }} class="text-lg leading-snug font-bold">{{ $step['heading'] }}</{{ $heading }}>
                            @if (filled($step['text'] ?? null))
                                <p>{{ $step['text'] }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
            <x-filament-cms::section.links :links="$data['links'] ?? []" style="links" class="mt-5" />
        </div>
    </div>
</x-filament-cms::section>
