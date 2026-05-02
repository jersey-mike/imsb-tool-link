<?php

namespace JerseyMike\ImsbLink\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use League\Csv\Writer;
use JerseyMike\ImsbLink\Concerns\ImsbExportable;
use JerseyMike\ImsbLink\Models\ImsbJob;
use JerseyMike\ImsbLink\Models\ImsbPiece;
use JerseyMike\ImsbLink\Support\ImsbColumns;
use RuntimeException;
use SplTempFileObject;

/**
 * Build an IMsb-ready CSV from an Eloquent query.
 *
 * Snapshots each piece into the imsb_pieces table so the import side
 * can match results back via contactid.
 */
class CsvExporter
{
    /** @var array<int,string> */
    private array $warnings = [];

    /**
     * @param class-string<Model> $modelClass A class using ImsbExportable.
     */
    public function export(string $modelClass, ?Builder $query = null, ?string $name = null): ImsbJob
    {
        $this->assertExportable($modelClass);

        $config = $this->resolveOptions();

        $query ??= $modelClass::imsbQuery();

        $job = ImsbJob::create([
            'name'            => $name ?? sprintf('%s — %s', class_basename($modelClass), now()->toDateTimeString()),
            'exportable_type' => $modelClass,
            'status'          => ImsbJob::STATUS_DRAFT,
            'options'         => $config,
        ]);

        $headers = ImsbColumns::exportHeaders($config['name_format'], $config['city_state_zip_format']);

        $csv = Writer::createFromFileObject(new SplTempFileObject());
        $csv->insertOne($headers);

        $count = 0;
        $query->chunk(500, function ($models) use (&$count, $csv, $headers, $job, $config) {
            foreach ($models as $model) {
                $row = $this->normaliseRow($model->toImsbRow(), $config);

                $this->validateMinimumFields($row, $model, $job);

                $csv->insertOne(array_map(
                    static fn (string $h) => ImsbColumns::escapeFormula($row[$h] ?? null) ?? '',
                    $headers,
                ));

                ImsbPiece::create([
                    'imsb_job_id'    => $job->id,
                    'contactid'      => (string) $model->imsbContactId(),
                    'source_type'    => $model::class,
                    'source_id'      => (string) $model->getKey(),
                    'name'           => $row[ImsbColumns::NAME] ?? null,
                    'company'        => $row[ImsbColumns::COMPANY] ?? null,
                    'urbanization'   => $row[ImsbColumns::URBANIZATION] ?? null,
                    'address'        => $row[ImsbColumns::ADDRESS] ?? null,
                    'sec_address'    => $row[ImsbColumns::SEC_ADDRESS] ?? null,
                    'city'           => $row[ImsbColumns::CITY] ?? null,
                    'state'          => $row[ImsbColumns::STATE] ?? null,
                    'zip'            => $row[ImsbColumns::ZIP] ?? null,
                    'city_state_zip' => $row[ImsbColumns::CITY_STATE_ZIP] ?? null,
                ]);

                $count++;
            }
        });

        $disk = config('imsb.disk');
        $path = trim(config('imsb.path', 'imsb'), '/') . sprintf('/job-%d-%s.csv', $job->id, Carbon::now()->format('Ymd-His'));

        Storage::disk($disk)->put($path, $csv->toString());

        $job->update([
            'piece_count' => $count,
            'file_path'   => $path,
            'status'      => ImsbJob::STATUS_EXPORTED,
            'exported_at' => Carbon::now(),
            'warnings'    => $this->warnings ?: null,
        ]);

        return $job->refresh();
    }

    /** @return array<int,string> */
    public function warnings(): array
    {
        return $this->warnings;
    }

    /**
     * Apply max-length policy and formula escaping; produce a row keyed
     * only by canonical IMsb columns.
     */
    private function normaliseRow(array $row, array $config): array
    {
        $out = [];
        foreach ($row as $col => $value) {
            $value = $value === null ? null : (string) $value;

            if ($value !== null && isset(ImsbColumns::MAX_LENGTHS[$col])) {
                $max = ImsbColumns::MAX_LENGTHS[$col];
                if ($max !== null && mb_strlen($value) > $max) {
                    match ($config['overflow']) {
                        'reject' => throw new RuntimeException(
                            sprintf("Value for '%s' exceeds %d characters and overflow=reject.", $col, $max),
                        ),
                        'ignore' => null,
                        default  => $this->warnings[] = sprintf("Truncated '%s' from %d to %d chars.", $col, mb_strlen($value), $max),
                    };
                    if ($config['overflow'] === 'truncate') {
                        $value = ImsbColumns::truncate($col, $value);
                    }
                }
            }

            $out[$col] = $value;
        }

        return $out;
    }

    private function validateMinimumFields(array $row, Model $model, ImsbJob $job): void
    {
        $hasName = !empty($row[ImsbColumns::NAME])
            || !empty($row[ImsbColumns::FNAME]) && !empty($row[ImsbColumns::LNAME]);

        $hasAddress = !empty($row[ImsbColumns::ADDRESS]);

        $hasCsz = !empty($row[ImsbColumns::CITY_STATE_ZIP])
            || (!empty($row[ImsbColumns::CITY]) && !empty($row[ImsbColumns::STATE]) && !empty($row[ImsbColumns::ZIP]));

        if (!$hasName || !$hasAddress || !$hasCsz) {
            $this->warnings[] = sprintf(
                'contactid=%s missing required fields (name/address/city-state-zip).',
                $model->imsbContactId(),
            );
        }
    }

    private function resolveOptions(): array
    {
        return [
            'name_format'           => config('imsb.export.name_format', 'combined'),
            'city_state_zip_format' => config('imsb.export.city_state_zip_format', 'split'),
            'overflow'              => config('imsb.export.overflow', 'truncate'),
        ];
    }

    private function assertExportable(string $modelClass): void
    {
        if (!class_exists($modelClass)) {
            throw new RuntimeException("Model class {$modelClass} does not exist.");
        }
        if (!in_array(ImsbExportable::class, class_uses_recursive($modelClass), true)) {
            throw new RuntimeException("Model {$modelClass} must use the ImsbExportable trait.");
        }
    }
}
