@if ($film->embedUrl())
    {{-- YouTube refuses to play without a referrer. --}}
    <iframe {{ $attributes->merge([
        'src' => $film->embedUrl(),
        'title' => $title ? "Film: {$title}" : 'Film',
        'class' => 'aspect-video w-full rounded',
        'loading' => 'lazy',
        'allow' => 'encrypted-media; fullscreen; picture-in-picture; web-share',
        'referrerpolicy' => 'strict-origin-when-cross-origin',
    ]) }} allowfullscreen></iframe>
@else
    <p><a href="{{ $film->url }}" class="font-medium text-brand-700 underline">Watch the film{{ $title ? ": {$title}" : '' }}</a></p>
@endif
