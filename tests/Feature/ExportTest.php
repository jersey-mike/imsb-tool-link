<?php

namespace JerseyMike\ImsbLink\Tests\Feature;

use Illuminate\Support\Facades\Storage;
use JerseyMike\ImsbLink\Models\ImsbJob;
use JerseyMike\ImsbLink\Models\ImsbPiece;
use JerseyMike\ImsbLink\Services\CsvExporter;
use JerseyMike\ImsbLink\Tests\Stubs\Customer;
use JerseyMike\ImsbLink\Tests\TestCase;

class ExportTest extends TestCase
{
    public function test_exports_eloquent_records_to_imsb_csv(): void
    {
        Storage::fake('local');

        Customer::create([
            'first_name'  => 'Bill',
            'last_name'   => 'Jones',
            'company'     => 'Daisys Flower Service',
            'street1'     => '475 Lenfant Plza SW',
            'street2'     => 'Third Floor',
            'city'        => 'Washington',
            'state'       => 'DC',
            'postal_code' => '20260-0912',
        ]);

        $job = (new CsvExporter())->export(Customer::class);

        $this->assertSame(ImsbJob::STATUS_EXPORTED, $job->status);
        $this->assertSame(1, $job->piece_count);
        $this->assertNotNull($job->file_path);

        $csv = Storage::disk('local')->get($job->file_path);
        $this->assertStringContainsString('name,company,urbanization,address,sec-address,city,state,zip,contactid', $csv);
        $this->assertStringContainsString('Bill Jones', $csv);
        $this->assertStringContainsString('20260-0912', $csv);

        $piece = ImsbPiece::where('imsb_job_id', $job->id)->first();
        $this->assertSame('Bill Jones', $piece->name);
        $this->assertSame('1', $piece->contactid);
        $this->assertSame(Customer::class, $piece->source_type);
    }

    public function test_truncates_overlong_values(): void
    {
        Storage::fake('local');

        Customer::create([
            'first_name'  => 'X',
            'last_name'   => str_repeat('Y', 80),
            'street1'     => str_repeat('A', 80),
            'city'        => 'Mesa',
            'state'       => 'AZ',
            'postal_code' => '85203',
        ]);

        $job   = (new CsvExporter())->export(Customer::class);
        $piece = ImsbPiece::where('imsb_job_id', $job->id)->first();

        $this->assertSame(50, mb_strlen($piece->name));
        $this->assertSame(50, mb_strlen($piece->address));
        $this->assertNotEmpty($job->warnings);
    }

    public function test_escapes_formula_injection_in_csv(): void
    {
        Storage::fake('local');

        Customer::create([
            'first_name'  => 'A',
            'last_name'   => 'B',
            'company'     => '=SUM(1)',
            'street1'     => '1 Main',
            'city'        => 'Mesa',
            'state'       => 'AZ',
            'postal_code' => '85203',
        ]);

        $job = (new CsvExporter())->export(Customer::class);
        $csv = Storage::disk('local')->get($job->file_path);

        $this->assertStringContainsString("'=SUM(1)", $csv);
    }
}
