@extends('admin.layout')
@section('title', $d['label'])

@section('content')
<h1>{{ $d['label'] }}</h1>
<p><a class="btn" href="{{ route('admin.create', $res) }}">New</a></p>

<div class="list">
    @forelse ($rows as $row)
        @php
            $cols = collect($d['list'])->map(function ($c) use ($row) {
                $v = $row->{$c};
                return is_bool($v) ? ($v ? 'Yes' : 'No') : $v;
            });
            $first = $cols->shift();
            $labels = collect($d['list'])->slice(1)->values();
        @endphp
        <div class="item">
            <div>
                {{ $first }}
                <small>
                    @foreach ($cols as $i => $v){{ \Illuminate\Support\Str::headline($labels[$i]) }}: {{ $v ?: 'none' }}@if (! $loop->last), @endif @endforeach
                </small>
            </div>
            <a class="btn alt" href="{{ route('admin.edit', [$res, $row->id]) }}">Edit</a>
        </div>
    @empty
        <p class="empty">Nothing here yet. Choose New to add the first entry.</p>
    @endforelse
</div>
@endsection
