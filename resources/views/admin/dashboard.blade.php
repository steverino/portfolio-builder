@extends('admin.layout')
@section('title', 'Dashboard')

@section('content')
<h1>What would you like to update?</h1>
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
