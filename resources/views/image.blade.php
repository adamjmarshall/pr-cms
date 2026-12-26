@php
    $image = $selected->image;
    $srcset = $image->srcset();
    $hasCaption = $figure && ($selected->caption() || $selected->credit());
@endphp
@if ($figure)
<figure @if ($figureClass) class="{{ $figureClass }}" @endif>
@endif
<img {{ $attributes->style(['object-position: '.$image->objectPosition()])->merge(array_filter([
    'src' => $image->url(1200),
    'srcset' => $srcset,
    'sizes' => $srcset ? $sizes : null,
    'width' => $image->width,
    'height' => $image->height,
    'loading' => 'lazy',
    'decoding' => 'async',
])) }} alt="{{ $alt ?? $selected->alt() }}">
@if ($hasCaption)
    <figcaption class="mt-1 text-sm text-stone-600">
        {{ $selected->caption() }}
        @if ($selected->credit())
            <small>{{ $selected->credit() }}</small>
        @endif
    </figcaption>
@endif
@if ($figure)
</figure>
@endif
