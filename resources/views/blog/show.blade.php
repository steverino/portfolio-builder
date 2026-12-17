@extends('layouts.site')
@section('title', $post->title . ' | ' . ($s['site_name'] ?? ''))
@section('description', $post->excerpt ?? '')

@section('content')
    <article>
        <p class="when"><a href="{{ $portfolioBlogUrl ?? route('blog') }}">Blog</a> /
            {{ $post->published_at->format('F j, Y') }}</p>
        <h1 class="post-title">{{ $post->title }}</h1>
        <div class="prose">{!! $post->html() !!}</div>
    </article>
@endsection
