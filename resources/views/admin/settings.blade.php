@extends('admin.layout')

@section('title', 'Site info')

@section('content')

    <h1>Site info</h1>

    <form method="post" action="{{ route('admin.settings.update') }}" enctype="multipart/form-data">

        @csrf

        @foreach ($fields as $name => $f)
            @php $val = old($name, $values[$name] ?? ''); @endphp

            <label for="{{ $name }}">{{ $f['label'] }}</label>

            @if (($f['type'] ?? '') === 'textarea')
                <textarea id="{{ $name }}" name="{{ $name }}" rows="{{ $f['rows'] ?? 5 }}">{{ $val }}</textarea>
            @else
                <input id="{{ $name }}" name="{{ $name }}" type="text" value="{{ $val }}">
            @endif

            @error($name)
                <p class="err">{{ $message }}</p>
            @enderror
        @endforeach

        <label for="resume">Resume (PDF)</label>

        <input id="resume" type="file" name="resume" accept="application/pdf">

        <p class="hint">

            @if ($hasResume)
                A resume is saved:
                <a href="{{ route('admin.settings.resume') }}" target="_blank" rel="noopener">view it</a>.
                Choosing a new file replaces it.
            @else
                No resume uploaded yet. The download button stays hidden until you add one.
            @endif

        </p>

        @error('resume')
            <p class="err">{{ $message }}</p>
        @enderror

        <div class="actions">
            <button class="btn" type="submit">Save</button>
        </div>

    </form>

@endsection
