@extends('imsb::layout')
@section('title', 'Jobs')
@section('content')
    <h1>IMsb Jobs</h1>

    <p><a class="btn" href="{{ route('imsb.create') }}">New export</a></p>

    <table>
        <thead>
            <tr>
                <th>#</th><th>Name</th><th>Model</th><th>Pieces</th><th>Status</th><th>Exported</th><th>Imported</th><th></th>
            </tr>
        </thead>
        <tbody>
        @forelse ($jobs as $job)
            <tr>
                <td>{{ $job->id }}</td>
                <td>{{ $job->name }}</td>
                <td><code>{{ class_basename($job->exportable_type) }}</code></td>
                <td>{{ $job->piece_count }}</td>
                <td><span class="status status-{{ $job->status }}">{{ $job->status }}</span></td>
                <td>{{ optional($job->exported_at)->diffForHumans() }}</td>
                <td>{{ optional($job->imported_at)->diffForHumans() }}</td>
                <td><a href="{{ route('imsb.show', $job) }}">Open</a></td>
            </tr>
        @empty
            <tr><td colspan="8">No jobs yet.</td></tr>
        @endforelse
        </tbody>
    </table>

    {{ $jobs->links() }}
@endsection
