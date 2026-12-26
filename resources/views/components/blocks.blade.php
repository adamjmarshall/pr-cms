@props(['blocks' => []])

<div class="space-y-4 leading-relaxed">
    @foreach ($blocks ?? [] as $block)
        @if (view()->exists('filament-cms::blocks.'.$block['type']))
            @include('filament-cms::blocks.'.$block['type'], ['data' => $block['data']])
        @endif
    @endforeach
</div>
