@php
    $isLarge = ($data['style'] ?? 'strip') === 'numbers';
    // A <dl> needs a label for every value.
    $isPairs = collect($data['items'])->every(fn (array $item): bool => filled($item['label'] ?? null));
    [$list, $item, $label, $value] = $isPairs ? ['dl', 'div', 'dt', 'dd'] : ['ul', 'li', 'p', 'p'];
@endphp
<x-filament-cms::section :background="$data['background'] ?? 'accent'" :heading="$data['heading'] ?? null" :intro="$data['intro'] ?? null" :anchor="$data['anchor'] ?? null" :compact="! $isLarge" class="cms-key-facts">
    <{{ $list }} class="grid grid-cols-[repeat(auto-fit,minmax(min(11rem,100%),1fr))] gap-x-8 gap-y-5" @if (! $isPairs) role="list" @endif>
        @foreach ($data['items'] as $fact)
            <{{ $item }} @class(['flex flex-col', 'border-t-2 border-[var(--cms-heading)] pt-2' => $isLarge])>
                @if (filled($fact['label'] ?? null))
                    <{{ $label }} @class(['order-2 font-semibold' => $isLarge])>{{ $fact['label'] }}</{{ $label }}>
                @endif
                <{{ $value }} @class(['font-bold text-[color:var(--cms-heading)]', 'order-1 text-4xl leading-tight' => $isLarge, 'text-xl leading-snug' => ! $isLarge])>
                    @if (filled($fact['url'] ?? null))
                        <a href="{{ $fact['url'] }}" class="underline underline-offset-4 hover:no-underline">{{ $fact['value'] }}</a>
                    @else
                        {{ $fact['value'] }}
                    @endif
                </{{ $value }}>
                @if (filled($fact['note'] ?? null))
                    <{{ $value }} class="order-3">{{ $fact['note'] }}</{{ $value }}>
                @endif
            </{{ $item }}>
        @endforeach
    </{{ $list }}>
</x-filament-cms::section>
