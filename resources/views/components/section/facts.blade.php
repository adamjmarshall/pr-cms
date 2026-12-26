@props(['facts' => []])
@if ($facts)
    <dl {{ $attributes->class('border-t border-[var(--cms-line)]') }}>
        @foreach ($facts as $fact)
            <div class="flex gap-4 border-b border-[var(--cms-line)] py-2.5">
                <dt class="w-28 shrink-0">{{ $fact['label'] }}</dt>
                <dd class="min-w-0 font-semibold text-[color:var(--cms-heading)]">{{ $fact['value'] }}</dd>
            </div>
        @endforeach
    </dl>
@endif
