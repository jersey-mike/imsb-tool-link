<?php

namespace JerseyMike\ImsbLink\Tests\Stubs;

use Illuminate\Database\Eloquent\Model;
use JerseyMike\ImsbLink\Concerns\ImsbExportable;
use JerseyMike\ImsbLink\Contracts\Mappable;

class Customer extends Model implements Mappable
{
    use ImsbExportable;

    protected $guarded = [];

    public function imsbMap(): array
    {
        return [
            'name'        => fn ($c) => trim("{$c->first_name} {$c->last_name}"),
            'company'     => 'company',
            'address'     => 'street1',
            'sec-address' => 'street2',
            'city'        => 'city',
            'state'       => 'state',
            'zip'         => 'postal_code',
        ];
    }
}
