<?php

namespace JerseyMike\ImsbLink\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImsbJob extends Model
{
    public const STATUS_DRAFT     = 'draft';
    public const STATUS_EXPORTED  = 'exported';
    public const STATUS_IMPORTED  = 'imported';
    public const STATUS_CANCELLED = 'cancelled';

    protected $table = 'imsb_jobs';

    protected $guarded = [];

    protected $casts = [
        'options'     => 'array',
        'warnings'    => 'array',
        'exported_at' => 'datetime',
        'imported_at' => 'datetime',
    ];

    public function pieces(): HasMany
    {
        return $this->hasMany(ImsbPiece::class);
    }
}
