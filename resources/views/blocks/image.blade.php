<figure>
    <img src="{{ Storage::disk(config('filament-cms.disk'))->url($data['image']) }}" alt="{{ $data['alt'] ?? '' }}" loading="lazy" class="w-full rounded">
    @if (! empty($data['caption']))
        <figcaption class="mt-1 text-sm text-stone-600">{{ $data['caption'] }}</figcaption>
    @endif
</figure>
