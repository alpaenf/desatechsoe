<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LetterRequestDocument extends Model
{
    use BelongsToVillage;

    protected $fillable = [
        'village_id',
        'letter_request_id',
        'original_name',
        'file_path',
        'mime_type',
        'file_size',
    ];

    public function letterRequest(): BelongsTo
    {
        return $this->belongsTo(LetterRequest::class);
    }
}
