@php
    $url = $getImageUrl();
    $isDisabled = $isDisabled();
@endphp
{{-- Panels don't build Tailwind classes used by packages, so this is styled inline. --}}
<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div x-data="{ point: $wire.{{ $applyStateBindingModifiers("\$entangle('{$getStatePath()}')") }} }" {{ $getExtraAttributeBag() }}>
        @if ($url)
            <div style="display: flex; flex-wrap: wrap; gap: 1.5rem; align-items: flex-start">
                <div
                    style="position: relative; line-height: 0; cursor: crosshair"
                    @unless ($isDisabled)
                        x-on:click="
                            const box = $el.getBoundingClientRect()
                            point = {
                                x: Math.min(100, Math.max(0, Math.round(($event.clientX - box.left) / box.width * 100))),
                                y: Math.min(100, Math.max(0, Math.round(($event.clientY - box.top) / box.height * 100))),
                            }
                        "
                    @endunless
                >
                    <img src="{{ $url }}" alt="" style="max-width: 100%; max-height: 20rem; border-radius: 0.5rem">
                    <span
                        aria-hidden="true"
                        style="position: absolute; width: 1.5rem; height: 1.5rem; transform: translate(-50%, -50%); border: 3px solid #fff; border-radius: 50%; background: rgb(0 0 0 / 0.35); box-shadow: 0 0 0 2px rgb(0 0 0 / 0.7); pointer-events: none"
                        x-bind:style="{ left: (point?.x ?? 50) + '%', top: (point?.y ?? 50) + '%' }"
                    ></span>
                </div>
                <div style="display: grid; gap: 0.75rem; font-size: 0.875rem">
                    @foreach (['x' => 'Left to right', 'y' => 'Top to bottom'] as $axis => $label)
                        <label style="display: grid; gap: 0.25rem">
                            {{ $label }}
                            <input type="range" min="0" max="100" x-bind:value="point?.{{ $axis }} ?? 50" x-on:input="point = { ...point, {{ $axis }}: Number($event.target.value) }" @disabled($isDisabled)>
                        </label>
                    @endforeach
                    <div aria-hidden="true" style="display: flex; gap: 0.5rem; align-items: flex-start">
                        @foreach (['8rem / 3rem', '4rem / 4rem', '3rem / 5rem'] as $shape)
                            <img
                                src="{{ $url }}"
                                alt=""
                                style="width: {{ str($shape)->before(' /') }}; height: {{ str($shape)->after('/ ') }}; object-fit: cover; border-radius: 0.25rem"
                                x-bind:style="{ objectPosition: (point?.x ?? 50) + '% ' + (point?.y ?? 50) + '%' }"
                            >
                        @endforeach
                    </div>
                </div>
            </div>
        @else
            <p style="font-size: 0.875rem; opacity: 0.7">Upload an image first.</p>
        @endif
    </div>
</x-dynamic-component>
