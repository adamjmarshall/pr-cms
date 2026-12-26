@php
    $selected = $getSelectedImage();
    $actions = array_filter(
        array_map(fn (string $name) => $getAction($name), ['chooseImage', 'uploadImage', 'changeImageText', 'removeImage']),
        fn ($action): bool => (bool) $action?->isVisible(),
    );
@endphp
{{-- Panels don't build Tailwind classes used by packages, so this is styled inline. --}}
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div {{ $getExtraAttributeBag() }} style="display: grid; gap: 0.75rem">
        @if ($selected)
            <div style="display: flex; flex-wrap: wrap; gap: 1rem; align-items: flex-start; font-size: 0.875rem">
                <img src="{{ $selected->image->url(400) }}" alt="" style="width: 12rem; max-height: 9rem; object-fit: contain; border-radius: 0.5rem; background: rgb(128 128 128 / 0.15)">
                <div style="display: grid; gap: 0.25rem; flex: 1; min-width: 12rem">
                    <strong>{{ $selected->image->title }}</strong>
                    <span>Alt text: {{ $selected->alt() ?: 'none, as it\'s decorative' }}</span>
                    @if ($selected->caption())
                        <span>Caption: {{ $selected->caption() }}</span>
                    @endif
                    @if ($selected->credit())
                        <span>Credit: {{ $selected->credit() }}</span>
                    @endif
                </div>
            </div>
        @elseif (filled($getState()))
            <p style="font-size: 0.875rem">This image is no longer in the library.</p>
        @endif

        @if ($actions)
            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem">
                @foreach ($actions as $action)
                    {{ $action }}
                @endforeach
            </div>
        @endif
    </div>
</x-dynamic-component>
