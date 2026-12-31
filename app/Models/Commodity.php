<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;

class Commodity extends Model
{
    use BelongsToVillage;

    protected $fillable = [
        'village_id',
        'name',
        'category',
        'unit',
        'price',
        'source',
        'recorded_at',
        'notes',
        'is_published',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'recorded_at' => 'date:Y-m-d',
        'is_published' => 'boolean',
    ];
}
