<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class MapFeature extends Model
{
    use BelongsToVillage, SoftDeletes;

    protected $fillable = [
        'village_id',
        'map_layer_id',
        'name',
        'category',
        'description',
        'geometry_type',
        'geojson',
        'latitude',
        'longitude',
        'address',
        'is_public',
    ];

    protected $casts = [
        'geojson' => 'array',
        'latitude' => 'float',
        'longitude' => 'float',
        'is_public' => 'boolean',
    ];

    public function layer(): BelongsTo
    {
        return $this->belongsTo(MapLayer::class, 'map_layer_id');
    }
}
