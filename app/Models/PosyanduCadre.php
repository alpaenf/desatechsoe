<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;

class PosyanduCadre extends Model
{
    use BelongsToVillage;

    protected $fillable = [
        'village_id',
        'name',
        'role_title',
        'unit_name',
        'phone',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];
}
