<?php

namespace JerseyMike\ImsbLink\Concerns;

use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Add to any Eloquent model to make it exportable to IMsb.
 *
 * Required: declare an `imsbMap(): array` method (see Mappable contract).
 *
 * Optional: override `imsbContactId()` and `imsbQuery()`.
 */
trait ImsbExportable
{
    /**
     * Resolve the IMsb canonical row for this model instance.
     * Returns an associative array keyed by IMsb column name.
     *
     * @return array<string, string|null>
     */
    public function toImsbRow(): array
    {
        /** @var Model $this */
        $row = [];

        foreach ($this->imsbMap() as $column => $source) {
            $value = $source instanceof Closure
                ? $source($this)
                : $this->getAttribute($source);

            $row[$column] = $value === null ? null : (string) $value;
        }

        $row['contactid'] = (string) $this->imsbContactId();

        return $row;
    }

    public function imsbContactId(): int|string
    {
        /** @var Model $this */
        return $this->getKey();
    }

    public static function imsbQuery(): Builder
    {
        /** @var class-string<Model> $class */
        $class = static::class;

        return $class::query();
    }
}
