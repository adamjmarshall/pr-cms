@props(['links' => [], 'style' => 'buttons'])
@if ($links)
    <p {{ $attributes->class(['flex flex-wrap items-center', 'gap-3' => $style === 'buttons', 'gap-x-6 gap-y-2' => $style !== 'buttons']) }}>
        @foreach ($links as $link)
            <a href="{{ $link['url'] }}" @class([
                'font-semibold',
                'inline-block rounded border-2 px-5 py-2.5' => $style === 'buttons',
                'border-[var(--cms-button)] bg-[var(--cms-button)] text-[color:var(--cms-button-text)] hover:border-[var(--cms-button-hover)] hover:bg-[var(--cms-button-hover)]' => $style === 'buttons' && $loop->first,
                'border-current hover:underline' => $style === 'buttons' && ! $loop->first,
                'text-[color:var(--cms-heading)] underline underline-offset-4 hover:no-underline' => $style !== 'buttons',
            ])>{{ $link['label'] }}</a>
        @endforeach
    </p>
@endif
