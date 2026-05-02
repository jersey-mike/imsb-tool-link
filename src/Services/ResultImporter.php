<?php

namespace JerseyMike\ImsbLink\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use League\Csv\Reader;
use JerseyMike\ImsbLink\Models\ImsbJob;
use JerseyMike\ImsbLink\Models\ImsbPiece;
use JerseyMike\ImsbLink\Support\ImsbColumns;
use PhpOffice\PhpSpreadsheet\IOFactory;
use RuntimeException;

/**
 * Parse one of the two IMsb result downloads (Mail Merge file or Updated
 * Address List) and reconcile rows against an existing ImsbJob's pieces
 * by `contactid`.
 *
 * - Mail Merge file is detected by presence of `encodedimbno`.
 * - Updated Address List is detected by absence of `encodedimbno` and
 *   presence of address columns.
 *
 * Both shapes are merged into the same `imsb_pieces` rows; subsequent
 * imports update existing pieces (idempotent on (job_id, contactid)).
 */
class ResultImporter
{
    /** @var array<int,string> */
    private array $warnings = [];

    public function import(ImsbJob $job, string $filePath): ImsbJob
    {
        $rows = $this->readRows($filePath);

        if ($rows === []) {
            throw new RuntimeException('Result file contained no data rows.');
        }

        $headers   = array_keys($rows[0]);
        $isMailMrg = in_array(ImsbColumns::ENCODED_IMB_NO, $headers, true);

        foreach ($rows as $row) {
            $contactId = (string) ($row[ImsbColumns::CONTACT_ID] ?? '');
            if ($contactId === '') {
                $this->warnings[] = 'Skipped row with no contactid.';
                continue;
            }

            $piece = ImsbPiece::firstOrNew([
                'imsb_job_id' => $job->id,
                'contactid'   => $contactId,
            ]);

            if (!$piece->exists) {
                $this->warnings[] = sprintf(
                    'contactid=%s appeared in the result file but was not in the original export.',
                    $contactId,
                );
            }

            if ($isMailMrg) {
                $piece->encodedimbno  = $row[ImsbColumns::ENCODED_IMB_NO]   ?? $piece->encodedimbno;
                $piece->presorttrayid = $row[ImsbColumns::PRESORT_TRAY_ID]  ?? $piece->presorttrayid;
                $piece->presortdate   = $row[ImsbColumns::PRESORT_DATE]     ?? $piece->presortdate;
                $piece->ams_status    = ImsbPiece::AMS_MATCHED;
            } else {
                // Updated Address List — addresses with no IMb are unmatched.
                $piece->ams_status = ($row[ImsbColumns::ENCODED_IMB_NO] ?? null)
                    ? ImsbPiece::AMS_MATCHED
                    : ImsbPiece::AMS_UNMATCHED;
            }

            $piece->corrected = array_intersect_key($row, array_flip([
                ImsbColumns::NAME, ImsbColumns::COMPANY, ImsbColumns::URBANIZATION,
                ImsbColumns::ADDRESS, ImsbColumns::SEC_ADDRESS,
                ImsbColumns::CITY_STATE_ZIP, ImsbColumns::CITY,
                ImsbColumns::STATE, ImsbColumns::ZIP,
            ]));

            $piece->save();

            $this->writeBackToSource($piece);
        }

        $job->update([
            'status'      => ImsbJob::STATUS_IMPORTED,
            'imported_at' => Carbon::now(),
            'warnings'    => array_merge($job->warnings ?? [], $this->warnings),
        ]);

        return $job->refresh();
    }

    /** @return array<int,string> */
    public function warnings(): array
    {
        return $this->warnings;
    }

    /**
     * Locate the source model and copy mapped IMsb columns onto it.
     */
    private function writeBackToSource(ImsbPiece $piece): void
    {
        if (!$piece->source_type || !$piece->source_id) {
            return;
        }

        /** @var class-string<Model> $class */
        $class = $piece->source_type;
        if (!class_exists($class)) {
            $this->warnings[] = "Source model class {$class} not found; skipping write-back.";
            return;
        }

        /** @var Model|null $model */
        $model = $class::find($piece->source_id);
        if (!$model) {
            $this->warnings[] = "Source record {$class}#{$piece->source_id} not found.";
            return;
        }

        $writeBack = (array) config('imsb.write_back', []);
        $table     = $model->getTable();
        $dirty     = false;

        foreach ($writeBack as $modelColumn => $imsbColumn) {
            if (!Schema::hasColumn($table, $modelColumn)) {
                continue;
            }
            $value = $piece->getAttribute($imsbColumn);
            if ($value !== null && $model->getAttribute($modelColumn) !== $value) {
                $model->setAttribute($modelColumn, $value);
                $dirty = true;
            }
        }

        if ($dirty) {
            $model->save();
        }
    }

    /**
     * @return array<int, array<string,string|null>>
     */
    private function readRows(string $filePath): array
    {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        return match ($ext) {
            'csv'         => $this->readCsv($filePath),
            'xls', 'xlsx' => $this->readSpreadsheet($filePath),
            default       => throw new RuntimeException("Unsupported result file extension: .{$ext}"),
        };
    }

    /** @return array<int, array<string,string|null>> */
    private function readCsv(string $filePath): array
    {
        $csv = Reader::createFromPath($filePath, 'r');
        $csv->setHeaderOffset(0);

        $headers = array_map([ImsbColumns::class, 'canonicalize'], $csv->getHeader());

        $out = [];
        foreach ($csv->getRecords() as $rec) {
            $values = array_values($rec);
            $row    = [];
            foreach ($headers as $i => $h) {
                $row[$h] = isset($values[$i]) && $values[$i] !== '' ? (string) $values[$i] : null;
            }
            $out[] = $row;
        }

        return $out;
    }

    /** @return array<int, array<string,string|null>> */
    private function readSpreadsheet(string $filePath): array
    {
        $ss    = IOFactory::load($filePath);
        $sheet = $ss->getSheet(0)->toArray(null, true, true, false);

        if ($sheet === []) {
            return [];
        }

        $headers = array_map(
            [ImsbColumns::class, 'canonicalize'],
            array_map(static fn ($v) => (string) $v, array_shift($sheet)),
        );

        $out = [];
        foreach ($sheet as $values) {
            $row = [];
            foreach ($headers as $i => $h) {
                $v = $values[$i] ?? null;
                $row[$h] = ($v === null || $v === '') ? null : (string) $v;
            }
            $out[] = $row;
        }

        return $out;
    }
}
