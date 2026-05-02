@extends('imsb::layout')
@section('title', 'New export')
@section('content')
    <h1>New IMsb export</h1>

    @if (count($exportables) === 0)
        <p>No exportable models are configured. Add them to <code>config/imsb.php</code> under <code>exportables</code>.</p>
    @else
        <form method="POST" action="{{ route('imsb.store') }}">
            @csrf
            <label for="exportable">Source model</label>
            <select id="exportable" name="exportable" required>
                @foreach ($exportables as $key => $class)
                    <option value="{{ $key }}">{{ $key }} ({{ class_basename($class) }})</option>
                @endforeach
            </select>

            <label for="name">Job name (optional)</label>
            <input id="name" name="name" type="text" placeholder="e.g. Spring 2026 mailer">

            <p><button type="submit">Generate CSV</button></p>
        </form>
    @endif
@endsection
