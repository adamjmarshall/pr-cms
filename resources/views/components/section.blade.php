{{--
    A band of the page with one of the brand's background colours. The colours below are passed
    down as CSS variables, so whatever is inside stays readable on any of them.
--}}
@aware(['fullWidth' => false])
@props(['background' => 'white', 'heading' => null, 'intro' => null, 'anchor' => null, 'padded' => true, 'compact' => false])
@php
    $brand = '[--cms-heading:var(--color-brand-700)] [--cms-line:rgb(0_0_0/0.15)] [--cms-button:var(--color-brand-700)] [--cms-button-hover:var(--color-brand-800)] [--cms-button-text:#fff] [--cms-box:var(--color-brand-700)] [--cms-box-text:#fff]';
    $colours = match ($background) {
        'light' => 'bg-[var(--color-brand-50,#fafaf9)] '.$brand,
        'tinted' => 'bg-[var(--color-brand-100,#f5f5f4)] '.$brand,
        'accent' => 'bg-[var(--color-brand-accent,#fef3c7)] '.$brand,
        'brand' => 'bg-brand-700 text-white [--cms-heading:var(--color-brand-accent,#fef3c7)] [--cms-line:rgb(255_255_255/0.3)] [--cms-button:var(--color-brand-accent,#fef3c7)] [--cms-button-hover:#fff] [--cms-button-text:var(--color-brand-800)] [--cms-box:var(--color-brand-accent,#fef3c7)] [--cms-box-text:var(--color-brand-800)]',
        default => $brand,
    };
    $isPlain = ! in_array($background, ['light', 'tinted', 'accent', 'brand'], true);
    $space = match (true) {
        ! $padded => 'bg-inherit',
        $fullWidth && $compact => 'mx-auto w-full max-w-[77.5rem] px-5 py-6',
        $fullWidth => 'mx-auto w-full max-w-[77.5rem] px-5 py-12 @3xl:py-16',
        $isPlain => 'py-4',
        default => 'p-5 @3xl:p-8',
    };
@endphp
<section @if ($anchor) id="{{ $anchor }}" @endif {{ $attributes->class(['cms-section @container scroll-mt-6', $colours, 'overflow-hidden rounded' => ! $fullWidth && ! $isPlain]) }}>
    <div class="{{ $space }}">
        @if (filled($heading) || filled($intro))
            <div class="mb-6 max-w-2xl">
                @if (filled($heading))
                    <x-filament-cms::section.heading>{{ $heading }}</x-filament-cms::section.heading>
                @endif
                @if (filled($intro))
                    <p class="mt-2 text-lg whitespace-pre-line">{{ $intro }}</p>
                @endif
            </div>
        @endif
        {{ $slot }}
    </div>
</section>
