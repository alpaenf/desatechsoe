<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MapLayer extends Model
{
    use BelongsToVillage;

    protected $fillable = [
        'village_id',
        'name',
        'slug',
        'color',
        'is_public',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'is_public' => 'boolean',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function features(): HasMany
    {
        return $this->hasMany(MapFeature::class);
    }
}
