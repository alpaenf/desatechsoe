<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Dusun extends Model
{
    use BelongsToVillage, HasFactory, SoftDeletes;

    protected $fillable = [
        'village_id',
        'name',
        'code',
        'head_name',
        'description',
        'sort_order',
    ];

    public function rws(): HasMany
    {
        return $this->hasMany(Rw::class);
    }
}
