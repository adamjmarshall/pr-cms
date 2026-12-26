@php
    $photos = collect($data['images'])->map(fn (array $item) => \AdamMarshall\FilamentCms\Images\SelectedImage::from($item['image'] ?? null))->filter()->values();
    $columns = match (true) {
        $photos->count() === 1 => '',
        $photos->count() === 2, $photos->count() === 4 => '@md:grid-cols-2',
        default => '@md:grid-cols-2 @3xl:grid-cols-3',
    };
@endphp
<x-filament-cms::section :background="$data['background'] ?? 'white'" :heading="$data['heading'] ?? null" :intro="$data['intro'] ?? null" :anchor="$data['anchor'] ?? null" class="cms-gallery">
    <div class="grid gap-5 {{ $columns }}">
        @foreach ($photos as $photo)
            <x-filament-cms::image :image="$photo" figure :sizes="$photos->count() === 1 ? '100vw' : '(min-width: 48rem) 50vw, 100vw'" @class(['w-full rounded', 'h-auto' => $photos->count() === 1, 'aspect-[4/3] object-cover' => $photos->count() > 1]) />
        @endforeach
    </div>
</x-filament-cms::section>
