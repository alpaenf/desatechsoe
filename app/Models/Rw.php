<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rw extends Model
{
    use BelongsToVillage;

    protected $fillable = [
        'village_id',
        'dusun_id',
        'number',
        'head_name',
    ];

    public function dusun(): BelongsTo
    {
        return $this->belongsTo(Dusun::class);
    }

    public function rts(): HasMany
    {
        return $this->hasMany(Rt::class);
    }
}
