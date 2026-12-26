@php
    $photo = \AdamMarshall\FilamentCms\Images\SelectedImage::from($data['image'] ?? null);
    $isBoxes = ($data['layout'] ?? 'list') === 'boxes';
@endphp
<x-filament-cms::section :background="$data['background'] ?? 'white'" :anchor="$data['anchor'] ?? null" class="cms-price-list">
    <div @class(['grid gap-8 @3xl:items-center @3xl:gap-14', '@3xl:grid-cols-2' => $photo])>
        <x-filament-cms::image :image="$photo" figure sizes="(min-width: 48rem) 50vw, 100vw" class="h-auto w-full rounded" />
        <div @class(['space-y-5', 'max-w-3xl' => ! $photo])>
            @if (filled($data['heading'] ?? null) || filled($data['intro'] ?? null))
                <div>
                    @if (filled($data['heading'] ?? null))
                        <x-filament-cms::section.heading>{{ $data['heading'] }}</x-filament-cms::section.heading>
                    @endif
                    @if (filled($data['intro'] ?? null))
                        <p class="mt-2 text-lg whitespace-pre-line">{{ $data['intro'] }}</p>
                    @endif
                </div>
            @endif
            @if ($isBoxes)
                <ul role="list" class="grid grid-cols-[repeat(auto-fit,minmax(min(12rem,100%),1fr))] gap-4">
                    @foreach ($data['items'] as $item)
                        <li class="flex flex-col rounded bg-[var(--cms-box)] p-5 text-[color:var(--cms-box-text)]">
                            <span class="text-lg font-semibold">{{ $item['name'] }}</span>
                            @if (filled($item['price'] ?? null))
                                <span class="order-first text-4xl leading-tight font-bold">{{ $item['price'] }}</span>
                            @endif
                            @if (filled($item['description'] ?? null))
                                <span>{{ $item['description'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @else
                <ul role="list" class="border-t-2 border-[var(--cms-heading)]">
                    @foreach ($data['items'] as $item)
                        <li class="flex items-baseline justify-between gap-6 border-b border-[var(--cms-line)] py-3">
                            <span class="min-w-0">
                                <span class="block text-lg font-bold text-[color:var(--cms-heading)]">{{ $item['name'] }}</span>
                                @if (filled($item['description'] ?? null))
                                    <span class="block">{{ $item['description'] }}</span>
                                @endif
                            </span>
                            @if (filled($item['price'] ?? null))
                                <span class="shrink-0 text-xl font-bold text-[color:var(--cms-heading)]">{{ $item['price'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
            <x-filament-cms::section.text :html="$data['text'] ?? null" />
            <x-filament-cms::section.links :links="$data['links'] ?? []" />
        </div>
    </div>
</x-filament-cms::section>
