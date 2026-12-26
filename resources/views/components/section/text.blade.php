@props(['html' => null])
@if (filled(trim(strip_tags($html ?? ''))))
    <div {{ $attributes->class('max-w-prose space-y-3 [&_a]:font-semibold [&_a]:text-[color:var(--cms-heading)] [&_a]:underline [&_a]:underline-offset-4 [&_h3]:pt-3 [&_h3]:text-xl [&_h3]:font-bold [&_h3]:text-[color:var(--cms-heading)] [&_ol]:list-decimal [&_ol]:pl-6 [&_ul]:list-disc [&_ul]:pl-6') }}>
        {!! str($html)->sanitizeHtml() !!}
    </div>
@endif
