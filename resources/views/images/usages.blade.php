<ul style="display: grid; gap: 0.25rem; font-size: 0.875rem; text-align: left">
    @forelse ($usages as $usage)
        <li>
            {{ $usage->type() }}:
            @if ($url = $usage->url())
                <a href="{{ $url }}" target="_blank" style="text-decoration: underline">{{ $usage->title() }}</a>
            @else
                {{ $usage->title() }}
            @endif
        </li>
    @empty
        <li>Not used anywhere yet.</li>
    @endforelse
</ul>
