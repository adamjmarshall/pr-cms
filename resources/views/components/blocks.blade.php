@props(['blocks' => [], 'fullWidth' => false])

@if ($fullWidth)
    @php
        $isShown = fn (array $block): bool => view()->exists('filament-cms::blocks.'.$block['type']);
        // These have no background of their own, so a run of them shares one centred column.
        $isBasic = fn (array $block): bool => in_array($block['type'], ['heading', 'rich_text', 'image', 'button', 'enquiry_form'], true);
        $runs = collect($blocks ?? [])->filter($isShown)->values()->chunkWhile(fn (array $block, int $key, $run): bool => $isBasic($block) && $isBasic($run->last()));
    @endphp
    <div class="leading-relaxed">
        @foreach ($runs as $run)
            @if ($isBasic($run->first()))
                <div class="mx-auto w-full max-w-[77.5rem] px-5 py-10">
                    <div class="max-w-3xl space-y-4">
                        @foreach ($run as $block)
                            @include('filament-cms::blocks.'.$block['type'], ['data' => $block['data']])
                        @endforeach
                    </div>
                </div>
            @else
                @php($block = $run->first())
                @continue ($block['type'] === 'contact_box' && $loop->index > 0 && $runs[$loop->index - 1]->last()['type'] === 'questions')
                @include('filament-cms::blocks.'.$block['type'], [
                    'data' => $block['data'],
                    'contact' => $block['type'] === 'questions' && ($runs[$loop->index + 1] ?? null)?->first()['type'] === 'contact_box' ? $runs[$loop->index + 1]->first()['data'] : null,
                ])
            @endif
        @endforeach
    </div>
@else
<div class="space-y-4 leading-relaxed">
    @foreach ($blocks ?? [] as $block)
        @if (view()->exists('filament-cms::blocks.'.$block['type']))
            @include('filament-cms::blocks.'.$block['type'], ['data' => $block['data']])
        @endif
    @endforeach
</div>
@endif
