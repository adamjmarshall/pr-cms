@php($photo = \AdamMarshall\FilamentCms\Images\SelectedImage::from($data['image'] ?? null))
<x-filament-cms::section :background="$data['background'] ?? 'white'" :anchor="$data['anchor'] ?? null" class="cms-photo-text">
    <div @class(['grid gap-8 @3xl:items-center @3xl:gap-14', '@3xl:grid-cols-2' => $photo])>
        <x-filament-cms::image :image="$photo" figure sizes="(min-width: 48rem) 50vw, 100vw" class="h-auto w-full rounded" :figure-class="($data['side'] ?? 'left') === 'right' ? '@3xl:order-2' : ''" />
        <div class="space-y-5">
            <x-filament-cms::section.heading>{{ $data['heading'] }}</x-filament-cms::section.heading>
            <x-filament-cms::section.text :html="$data['text'] ?? null" />
            <x-filament-cms::section.facts :facts="$data['facts'] ?? []" />
            <x-filament-cms::section.links :links="$data['links'] ?? []" />
        </div>
    </div>
</x-filament-cms::section>
