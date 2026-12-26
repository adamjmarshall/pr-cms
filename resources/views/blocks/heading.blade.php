@if (($data['level'] ?? 'h2') === 'h3')
    <h3 class="mt-6 text-xl font-semibold text-stone-900">{{ $data['text'] }}</h3>
@else
    <h2 class="mt-8 border-b border-stone-200 pb-1 text-2xl font-bold text-brand-700">{{ $data['text'] }}</h2>
@endif
