<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LetterNumberSequence extends Model
{
    use BelongsToVillage;

    protected $fillable = [
        'village_id',
        'letter_type_id',
        'year',
        'last_number',
    ];

    public function letterType(): BelongsTo
    {
        return $this->belongsTo(LetterType::class);
    }
}
