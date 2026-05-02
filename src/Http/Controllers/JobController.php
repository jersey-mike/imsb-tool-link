<?php

namespace JerseyMike\ImsbLink\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use JerseyMike\ImsbLink\Http\Requests\CreateJobRequest;
use JerseyMike\ImsbLink\Http\Requests\ImportResultRequest;
use JerseyMike\ImsbLink\Models\ImsbJob;
use JerseyMike\ImsbLink\Services\CsvExporter;
use JerseyMike\ImsbLink\Services\ResultImporter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class JobController extends Controller
{
    public function index(): View
    {
        $jobs = ImsbJob::orderByDesc('id')->paginate(25);

        return view('imsb::index', compact('jobs'));
    }

    public function create(): View
    {
        $exportables = (array) config('imsb.exportables', []);

        return view('imsb::create', compact('exportables'));
    }

    public function store(CreateJobRequest $request, CsvExporter $exporter): RedirectResponse
    {
        $job = $exporter->export($request->modelClass(), null, $request->input('name'));

        return redirect()
            ->route('imsb.show', $job)
            ->with('status', 'Export complete. Download the CSV and upload it to IMsb.');
    }

    public function show(ImsbJob $job): View
    {
        $job->load('pieces');

        return view('imsb::show', compact('job'));
    }

    public function download(ImsbJob $job): StreamedResponse
    {
        abort_unless($job->file_path, 404, 'Export file not available.');

        $disk = config('imsb.disk');

        return Storage::disk($disk)->download(
            $job->file_path,
            sprintf('imsb-job-%d.csv', $job->id),
            ['Content-Type' => 'text/csv'],
        );
    }

    public function import(ImportResultRequest $request, ImsbJob $job, ResultImporter $importer): RedirectResponse
    {
        $path = $request->file('file')->getRealPath();
        $importer->import($job, $path);

        return redirect()
            ->route('imsb.show', $job)
            ->with('status', 'Result file imported. Pieces updated with IMb data.');
    }
}
