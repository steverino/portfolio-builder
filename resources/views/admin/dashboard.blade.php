@extends('admin.layout')
@section('title', 'Dashboard')

@section('content')
<h1>What would you like to update?</h1>

<section class="publication" aria-labelledby="publication-heading">
    <h2 id="publication-heading">Portfolio visibility</h2>
    @if ($portfolio->status === 'published')
        <p><strong class="publication-status published">Published</strong></p>
        <p>Your portfolio is publicly accessible.</p>
        <p class="public-url"><a href="{{ $publicUrl }}" target="_blank" rel="noopener">{{ $publicUrl }}</a></p>
        <p class="hint">Unpublishing hides your portfolio, blog and resume download. It does not delete your content or previously downloaded copies.</p>
        <div class="actions">
            <a class="btn alt" href="{{ $publicUrl }}" target="_blank" rel="noopener">View public portfolio</a>
            <form method="post" action="{{ route('admin.portfolio.unpublish') }}">
                @csrf
                <button class="btn danger" type="submit">Unpublish portfolio</button>
            </form>
        </div>
    @else
        <p><strong class="publication-status">Draft</strong></p>
        <p>Your portfolio is not publicly accessible.</p>
        <p class="hint">Publishing makes your profile, visible content, published articles and uploaded resume available to visitors. Review your contact details first.</p>
        <div class="actions">
            <form method="post" action="{{ route('admin.portfolio.publish') }}">
                @csrf
                <button class="btn" type="submit">Publish portfolio</button>
            </form>
        </div>
    @endif
</section>
<div class="list">
    <div class="item">
        <div>Site info, About text, and resume PDF<small>Name, headline, contact details</small></div>
        <a class="btn" href="{{ route('admin.settings') }}">Edit</a>
    </div>
    @foreach ($resources as $key => $r)
        <div class="item">
            <div>{{ $r['label'] }}<small>{{ $r['count'] }} {{ $r['count'] === 1 ? 'entry' : 'entries' }}</small></div>
            <a class="btn" href="{{ route('admin.index', $key) }}">Open</a>
        </div>
    @endforeach
</div>
<p class="hint">Tip: to write a blog post, open Blog posts and choose New.</p>
@endsection
