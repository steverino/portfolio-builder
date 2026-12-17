@extends('layouts.site')
@section('title', 'Blog | ' . ($s['site_name'] ?? ''))

@section('content')
    <section>
        <h2>Blog</h2>
        @forelse ($posts as $post)
            <article class="post-item">
                <p class="when">{{ $post->published_at->format('F j, Y') }}</p>
                <div>
                    <h3><a
                            href="{{ isset($publicPortfolio)
                                ? route('portfolio.blog.show', [$publicPortfolio->slug, $post->slug])
                                : route('blog.show', $post->slug) }}">{{ $post->title }}</a>
                    </h3>
                    @if ($post->excerpt)
                        <p>{{ $post->excerpt }}</p>
                    @endif
                </div>
            </article>
        @empty
            <p class="muted">No posts yet. Check back soon.</p>
        @endforelse

        <p class="pager">
            @if ($posts->previousPageUrl())
                <a href="{{ $posts->previousPageUrl() }}">Newer posts</a>
            @endif
            @if ($posts->nextPageUrl())
                <a href="{{ $posts->nextPageUrl() }}">Older posts</a>
            @endif
        </p>
    </section>
@endsection
