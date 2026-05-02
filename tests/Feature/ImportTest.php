<?php

namespace JerseyMike\ImsbLink\Tests\Feature;

use Illuminate\Support\Facades\Storage;
use JerseyMike\ImsbLink\Models\ImsbJob;
use JerseyMike\ImsbLink\Models\ImsbPiece;
use JerseyMike\ImsbLink\Services\CsvExporter;
use JerseyMike\ImsbLink\Services\ResultImporter;
use JerseyMike\ImsbLink\Tests\Stubs\Customer;
use JerseyMike\ImsbLink\Tests\TestCase;

class ImportTest extends TestCase
{
    public function test_round_trip_with_mail_merge_file_writes_back_to_source(): void
    {
        Storage::fake('local');

        $customer = Customer::create([
            'first_name'  => 'Tito',
            'last_name'   => 'Auto',
            'company'     => 'Tito Auto Parts Inc',
            'street1'     => '312 Ave Barbosa',
            'city'        => 'San Juan',
            'state'       => 'PR',
            'postal_code' => '00917-3315',
        ]);

        $job = (new CsvExporter())->export(Customer::class);

        // Simulate the IMsb "Mail Merge" download.
        $mailMerge = $this->fixtureMailMerge((string) $customer->id);
        $tmp = tempnam(sys_get_temp_dir(), 'imsb') . '.csv';
        file_put_contents($tmp, $mailMerge);

        $job = (new ResultImporter())->import($job, $tmp);

        $this->assertSame(ImsbJob::STATUS_IMPORTED, $job->status);

        $piece = ImsbPiece::where('imsb_job_id', $job->id)->first();
        $this->assertSame('AT123456789012345678901', $piece->encodedimbno);
        $this->assertSame('T08503', $piece->presorttrayid);
        $this->assertSame('matched', $piece->ams_status);

        $customer->refresh();
        $this->assertSame('AT123456789012345678901', $customer->imb_barcode);
        $this->assertSame('T08503', $customer->imb_tray_id);
    }

    public function test_updated_address_list_marks_unmatched_when_no_imb(): void
    {
        Storage::fake('local');

        $customer = Customer::create([
            'first_name' => 'Sandy', 'last_name' => 'Bottoms',
            'street1' => '20786 Vendel', 'city' => 'Conneautville',
            'state' => 'PA', 'postal_code' => '16406',
        ]);

        $job = (new CsvExporter())->export(Customer::class);

        $csv = "name,address,city,state,zip,contactid\n"
             . "Sandy Bottoms,20786 Vendel,Conneautville,PA,16406,{$customer->id}\n";

        $tmp = tempnam(sys_get_temp_dir(), 'imsb') . '.csv';
        file_put_contents($tmp, $csv);

        (new ResultImporter())->import($job, $tmp);

        $piece = ImsbPiece::where('imsb_job_id', $job->id)->first();
        $this->assertSame('unmatched', $piece->ams_status);
        $this->assertNull($piece->encodedimbno);
    }

    public function test_unknown_contactid_creates_piece_warning_recorded(): void
    {
        Storage::fake('local');

        Customer::create([
            'first_name' => 'A', 'last_name' => 'B',
            'street1' => '1 Main', 'city' => 'Mesa', 'state' => 'AZ', 'postal_code' => '85203',
        ]);

        $job = (new CsvExporter())->export(Customer::class);

        $csv = "name,address,city,state,zip,contactid,encodedimbno,presorttrayid,presortdate\n"
             . "Ghost,9 Where,Nowhere,NV,00000,9999,IMB,T1,01/01/2026\n";

        $tmp = tempnam(sys_get_temp_dir(), 'imsb') . '.csv';
        file_put_contents($tmp, $csv);

        $importer = new ResultImporter();
        $job = $importer->import($job, $tmp);

        // Piece created for the orphan, but write-back skipped (no matching source row).
        $orphan = ImsbPiece::where('imsb_job_id', $job->id)->where('contactid', '9999')->first();
        $this->assertNotNull($orphan);
        $this->assertSame('IMB', $orphan->encodedimbno);
        $this->assertNotEmpty($job->warnings);
    }

    private function fixtureMailMerge(string $contactId): string
    {
        return "name,company,address,city,state,zip,contactid,encodedimbno,presorttrayid,presortdate\n"
             . "Tito Auto,Tito Auto Parts Inc,312 Ave Barbosa,San Juan,PR,00917-3315,{$contactId},AT123456789012345678901,T08503,11/20/2026\n";
    }
}
