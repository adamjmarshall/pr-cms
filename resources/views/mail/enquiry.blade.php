<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $enquiry->type }}</title>
</head>
<body style="font-family: sans-serif; font-size: 16px; line-height: 1.5; color: #1c1917">
    <h1 style="font-size: 20px">{{ $enquiry->type }}</h1>
    @foreach ([['label' => 'Name', 'value' => $enquiry->name], ['label' => 'Email', 'value' => $enquiry->email], ...$enquiry->answers] as $answer)
        <p style="margin: 0 0 12px"><strong>{{ $answer['label'] }}</strong><br>{!! filled($answer['value']) ? nl2br(e($answer['value'])) : 'Not answered' !!}</p>
    @endforeach
    <p style="margin-top: 24px">Reply to this email to write back to {{ $enquiry->name }}.</p>
    @if ($url)
        <p><a href="{{ $url }}">Open in the CMS</a></p>
    @endif
</body>
</html>
