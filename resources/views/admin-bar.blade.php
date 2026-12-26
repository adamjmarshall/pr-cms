@php
    $edit = $editLink();
    $copy = $copyAction();
    $button = 'flex cursor-pointer items-center gap-1.5 whitespace-nowrap px-2 py-2 hover:bg-white/15 focus-visible:bg-white/15 sm:px-3';
    $icon = 'hidden h-4 w-4 sm:block';
@endphp
<nav aria-label="Website CMS" class="sticky top-0 z-20 flex justify-between bg-stone-900 text-xs text-white sm:px-1 sm:text-sm print:hidden">
    <div class="flex">
        <a href="{{ $dashboardUrl() }}" class="{{ $button }}">@svg('heroicon-o-squares-2x2', $icon)Dashboard</a>
        @if ($edit)
            <a href="{{ $edit['url'] }}" class="{{ $button }}">@svg('heroicon-o-pencil-square', $icon){{ $edit['label'] }}</a>
        @endif
        @if ($copy)
            <form method="POST" action="{{ $copy['url'] }}">
                @csrf
                <button class="{{ $button }}">@svg('heroicon-o-document-duplicate', $icon){{ $copy['label'] }}</button>
            </form>
        @endif
    </div>
    <form method="POST" action="{{ $logoutUrl() }}">
        @csrf
        <button class="{{ $button }}">@svg('heroicon-o-arrow-right-start-on-rectangle', $icon)Log out</button>
    </form>
</nav>
