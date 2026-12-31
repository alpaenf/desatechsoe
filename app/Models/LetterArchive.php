<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LetterArchive extends Model
{
    use BelongsToVillage;

    protected $fillable = [
        'village_id',
        'letter_request_id',
        'letter_type_id',
        'letter_number',
        'recipient_name',
        'subject',
        'rendered_content',
        'issued_date',
        'signed_by_name',
        'verification_code',
    ];

    protected function casts(): array
    {
        return [
            'issued_date' => 'date',
        ];
    }

    public function letterRequest(): BelongsTo
    {
        return $this->belongsTo(LetterRequest::class);
    }

    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class);
    }
}
