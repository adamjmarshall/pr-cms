{!! $enquiry->type !!}

@foreach ([['label' => 'Name', 'value' => $enquiry->name], ['label' => 'Email', 'value' => $enquiry->email], ...$enquiry->answers] as $answer)
{!! $answer['label'] !!}: {!! filled($answer['value']) ? $answer['value'] : 'Not answered' !!}

@endforeach
Reply to this email to write back to {!! $enquiry->name !!}.
@if ($url)

Open in the CMS: {!! $url !!}
@endif
