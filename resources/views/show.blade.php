@extends('imsb::layout')
@section('title', 'Job ' . $job->id)
@section('content')
    <h1>Job #{{ $job->id }} — {{ $job->name }}</h1>

    <p>
        <span class="status status-{{ $job->status }}">{{ $job->status }}</span>
        — {{ $job->piece_count }} pieces from <code>{{ $job->exportable_type }}</code>
    </p>

    <h2>1. Download CSV and upload it to IMsb</h2>
    @if ($job->file_path)
        <p><a class="btn" href="{{ route('imsb.download', $job) }}">Download {{ basename($job->file_path) }}</a></p>
    @else
        <p>No CSV available.</p>
    @endif
    <p>Sign into the <a href="https://gateway.usps.com/" target="_blank" rel="noopener">Business Customer Gateway</a>, open the IMsb tool, and upload this file as your address list.</p>

    <h2>2. Upload IMsb result back</h2>
    <p>After IMsb finishes, download either the <em>Mail Merge</em> file (with IMb barcodes) or the <em>Updated Address List</em> and upload it here.</p>
    <form method="POST" action="{{ route('imsb.import', $job) }}" enctype="multipart/form-data">
        @csrf
        <input type="file" name="file" accept=".csv,.xls,.xlsx" required>
        <button type="submit">Import results</button>
    </form>

    @if (!empty($job->warnings))
        <h3>Warnings</h3>
        <div class="warnings">
            <ul>
                @foreach ($job->warnings as $w)
                    <li>{{ $w }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <h2>Pieces</h2>
    <table>
        <thead>
            <tr>
                <th>contactid</th><th>Name</th><th>Address</th><th>City/State/ZIP</th>
                <th>IMb</th><th>Tray</th><th>Date</th><th>AMS</th>
            </tr>
        </thead>
        <tbody>
        @foreach ($job->pieces as $p)
            <tr>
                <td>{{ $p->contactid }}</td>
                <td>{{ $p->name }}</td>
                <td>{{ $p->address }} @if ($p->sec_address)<br><small>{{ $p->sec_address }}</small>@endif</td>
                <td>{{ $p->city_state_zip ?: trim("{$p->city} {$p->state} {$p->zip}") }}</td>
                <td><code>{{ $p->encodedimbno }}</code></td>
                <td>{{ $p->presorttrayid }}</td>
                <td>{{ $p->presortdate }}</td>
                <td>{{ $p->ams_status }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
@endsection
