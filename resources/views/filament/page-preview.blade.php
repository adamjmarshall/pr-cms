{{-- Inline styles, because the panel's stylesheet isn't built from this package's views. --}}
<div>
    <x-filament::link :href="$url" target="_blank" icon="heroicon-m-arrow-top-right-on-square">
        Open in a new tab
    </x-filament::link>

    <iframe src="{{ $url }}" title="Page preview" style="display: block; width: 100%; height: 75vh; margin-top: 0.75rem; border: 1px solid rgb(128 128 128 / 0.3); border-radius: 0.5rem; background: white;"></iframe>
</div>
