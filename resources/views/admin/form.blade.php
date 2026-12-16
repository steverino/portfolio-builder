@extends('admin.layout')
@section('title', ($item->exists ? 'Edit' : 'New') . ' ' . $d['label'])

@section('content')
<h1>{{ $item->exists ? 'Edit' : 'New' }}: {{ $d['label'] }}</h1>

<form method="post" action="{{ $item->exists ? route('admin.update', [$res, $item->id]) : route('admin.store', $res) }}">
    @csrf
    @if ($item->exists) @method('PUT') @endif

    @foreach ($d['fields'] as $name => $f)
        @php $type = $f['type'] ?? 'text'; $val = old($name, $item->{$name}); @endphp
        @if ($type === 'checkbox')
            <label class="check"><input type="checkbox" name="{{ $name }}" value="1" @checked($val)> {{ $f['label'] }}</label>
        @else
            <label for="{{ $name }}">{{ $f['label'] }}</label>
            @if ($type === 'textarea')
                <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $f['rows'] ?? 5 }}">{{ $val }}</textarea>
            @else
                <input id="{{ $name }}" name="{{ $name }}" type="{{ in_array($type, ['url', 'number']) ? $type : 'text' }}" value="{{ $val }}">
            @endif
        @endif
        @error($name)<p class="err">{{ $message }}</p>@enderror
    @endforeach

    <div class="actions">
        <button class="btn" type="submit">Save</button>
        <a class="btn alt" href="{{ route('admin.index', $res) }}">Cancel</a>
    </div>
</form>

@if ($item->exists)
    <form method="post" action="{{ route('admin.destroy', [$res, $item->id]) }}" onsubmit="return confirm('Delete this entry? This cannot be undone.')">
        @csrf @method('DELETE')
        <div class="actions"><button class="btn danger" type="submit">Delete</button></div>
    </form>
@endif
@endsection
