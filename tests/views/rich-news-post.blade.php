<h1>{{ $post->title }}</h1>
<p>{{ $post->category?->label() }}, by {{ $post->author }}</p>
<x-filament-cms::image :image="$post->leadPhoto()" figure />
@foreach ($post->inThisIssue() as $heading)
    <a href="#{{ $heading['id'] }}">{{ $heading['text'] }}</a>
@endforeach
<x-filament-cms::blocks :blocks="$post->contentBlocks()" />
<x-filament-cms::film :url="$post->film_url" :title="$post->title" />
@foreach ($post->related() as $related)
    <a href="/news/{{ $related->slug }}">{{ $related->title }}</a>
@endforeach
