<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Rt extends Model
{
    use BelongsToVillage;

    protected $fillable = [
        'village_id',
        'rw_id',
        'number',
        'head_name',
    ];

    public function rw(): BelongsTo
    {
        return $this->belongsTo(Rw::class);
    }
}
