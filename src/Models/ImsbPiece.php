<?php

namespace JerseyMike\ImsbLink\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class ImsbPiece extends Model
{
    public const AMS_MATCHED   = 'matched';
    public const AMS_UNMATCHED = 'unmatched';

    protected $table = 'imsb_pieces';

    protected $guarded = [];

    protected $casts = [
        'corrected' => 'array',
    ];

    public function job(): BelongsTo
    {
        return $this->belongsTo(ImsbJob::class, 'imsb_job_id');
    }

    public function source(): MorphTo
    {
        return $this->morphTo(__FUNCTION__, 'source_type', 'source_id');
    }
}
