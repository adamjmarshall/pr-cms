@php($control = 'cms-form-control mt-1 block w-full rounded border border-stone-500 bg-white px-3 py-2.5 text-stone-900')

@if ($sent)
    <div id="{{ $id }}" class="cms-form-sent outline-none rounded border-2 border-brand-700 p-5" role="status" tabindex="-1">
        <p class="font-semibold whitespace-pre-line">{{ $form->confirmation }}</p>
    </div>
@else
    <form id="{{ $id }}" class="cms-form space-y-5 outline-none" method="post" action="{{ route('filament-cms.forms.submit', $form) }}" tabindex="-1" aria-label="{{ $form->name }}" novalidate>
        @csrf

        @if ($styles)
            <style @if (Vite::cspNonce()) nonce="{{ Vite::cspNonce() }}" @endif>{!! $styles !!}</style>
        @endif

        @if ($problems->isNotEmpty())
            <div class="cms-form-problems rounded border-2 border-red-700 bg-white p-4 text-stone-900" role="alert">
                <p class="font-semibold">There’s a problem</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach ($problems as $problem)
                        <li>
                            @if ($problem['id'])
                                <a href="#{{ $problem['id'] }}" class="text-red-700 underline">{{ $problem['message'] }}</a>
                            @else
                                {{ $problem['message'] }}
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if (count($form->types) > 1 && $typesAs === 'list')
            <div class="cms-form-types">
                <label for="{{ $typeListId }}" class="font-semibold">{{ $form->types_label }}</label>
                <select id="{{ $typeListId }}" name="type" class="{{ $control }}">
                    @foreach ($form->types as $type)
                        <option value="{{ $type['key'] }}" id="{{ $typeIds[$type['key']] }}" @selected($type['key'] === $selected)>{{ $type['label'] }}</option>
                    @endforeach
                </select>
            </div>
        @elseif (count($form->types) > 1)
            <fieldset class="cms-form-types">
                <legend class="font-semibold">{{ $form->types_label }}</legend>
                <div class="mt-2 flex flex-wrap gap-x-6 gap-y-2">
                    @foreach ($form->types as $type)
                        <label class="cms-form-type flex items-center gap-2">
                            <input type="radio" name="type" value="{{ $type['key'] }}" id="{{ $typeIds[$type['key']] }}" class="size-5" @checked($type['key'] === $selected)>
                            {{ $type['label'] }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @else
            <input type="hidden" name="type" value="{{ $selected }}">
        @endif

        <div class="cms-form-fields grid gap-5 sm:grid-cols-2">
            @foreach ($fields as $field)
                @php($describedBy = trim((filled($field['help'] ?? null) ? "{$field['id']}-help " : '').($field['error'] ? "{$field['id']}-error" : '')))
                @php($shared = new Illuminate\View\ComponentAttributeBag(array_filter([
                    'id' => $field['id'],
                    'name' => $field['field'],
                    'required' => $field['required'],
                    'aria-invalid' => $field['error'] ? 'true' : null,
                    'aria-describedby' => $describedBy ?: null,
                ])))

                <div id="{{ $field['id'] }}-field" data-kind="{{ $field['kind'] }}" @class(['cms-form-field', 'cms-form-field-invalid' => $field['error'], 'sm:col-span-2' => in_array($field['kind'], ['textarea', 'checkbox'])])>
                    @if ($field['kind'] === 'checkbox')
                        <div class="flex items-start gap-3">
                            <input type="checkbox" value="1" {{ $shared->class('cms-form-checkbox mt-0.5 size-5 shrink-0') }} @checked(filled($field['value']))>
                            <label for="{{ $field['id'] }}">{{ $field['label'] }}</label>
                        </div>
                    @else
                        <label for="{{ $field['id'] }}" class="font-semibold">{{ $field['label'] }}@unless ($field['required']) <span class="cms-form-optional font-normal">(optional)</span>@endunless</label>
                    @endif

                    @if (filled($field['help'] ?? null))
                        <p id="{{ $field['id'] }}-help" class="cms-form-help text-sm">{{ $field['help'] }}</p>
                    @endif

                    @if ($field['error'])
                        <p id="{{ $field['id'] }}-error" class="cms-form-error font-semibold text-red-700">{{ $field['error'] }}</p>
                    @endif

                    @if ($field['kind'] === 'textarea')
                        <textarea rows="5" {{ $shared->class($control) }}>{{ "\n".$field['value'] }}</textarea>
                    @elseif ($field['kind'] === 'select')
                        <select {{ $shared->class($control) }}>
                            <option value="">Choose one</option>
                            @foreach ($field['options'] ?? [] as $option)
                                <option value="{{ $option }}" @selected($option === $field['value'])>{{ $option }}</option>
                            @endforeach
                        </select>
                    @elseif ($field['kind'] !== 'checkbox')
                        <input value="{{ $field['value'] }}" {{ $shared->class($control)->merge(match ($field['kind']) {
                            'name' => ['type' => 'text', 'autocomplete' => 'name'],
                            'email' => ['type' => 'email', 'autocomplete' => 'email'],
                            'tel' => ['type' => 'tel', 'autocomplete' => 'tel'],
                            'organisation' => ['type' => 'text', 'autocomplete' => 'organization'],
                            // Browsers throw away anything that isn't a number from number fields, so it couldn't be put right.
                            'number' => ['type' => 'text', 'inputmode' => 'numeric', 'autocomplete' => 'off'],
                            'date' => ['type' => 'date', 'autocomplete' => 'off'],
                            default => ['type' => 'text', 'autocomplete' => 'off'],
                        }) }}>
                    @endif
                </div>
            @endforeach
        </div>

        <div style="position: absolute; left: -9999px" aria-hidden="true">
            <label for="{{ $id }}-empty">Leave this empty</label>
            <input type="text" id="{{ $id }}-empty" name="{{ $honeypot }}" tabindex="-1" autocomplete="off">
        </div>

        @if (filled(strip_tags($form->note ?? '')))
            <div class="cms-form-note text-sm [&_a]:underline">{!! $form->note !!}</div>
        @endif

        <button type="submit" class="cms-form-button inline-block rounded bg-brand-700 px-5 py-2.5 font-medium text-white hover:bg-brand-800" @disabled($previewing)>{{ $form->button_label }}</button>

        @if ($previewing)
            <p class="text-sm">Enquiries can’t be sent from a preview.</p>
        @endif
    </form>
@endif
