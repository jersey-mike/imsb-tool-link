<?php

namespace JerseyMike\ImsbLink\Contracts;

interface Mappable
{
    /**
     * Map IMsb canonical column names to model attributes or closures.
     *
     * Values may be:
     *  - a string column name on the model
     *  - a closure receiving the model instance and returning a scalar
     *
     * Example:
     *   ['address' => 'street1', 'name' => fn($m) => "$m->first $m->last"]
     *
     * @return array<string, string|\Closure>
     */
    public function imsbMap(): array;

    /**
     * The value used as the IMsb `contactid` for a record.
     * Defaults to the model's primary key.
     */
    public function imsbContactId(): int|string;

    /**
     * Default query for picking which records to export.
     * Override in your model if you want a custom default scope.
     */
    public static function imsbQuery(): \Illuminate\Database\Eloquent\Builder;
}
