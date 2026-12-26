<h1>{{ $page->title }}</h1>
@if ($page->image)
    <img src="{{ Storage::disk('cms')->url($page->image) }}" alt="">
@endif
<x-filament-cms::blocks :blocks="$page->content" />
@foreach ($page->children as $child)
    <a href="/{{ $child->slug }}">{{ $child->title }}</a>
@endforeach
