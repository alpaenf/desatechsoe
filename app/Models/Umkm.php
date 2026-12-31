<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Umkm extends Model
{
    use BelongsToVillage, SoftDeletes;

    protected $fillable = [
        'village_id',
        'name',
        'slug',
        'owner_name',
        'category',
        'description',
        'featured_products',
        'address',
        'whatsapp',
        'operating_hours',
        'photo_path',
        'latitude',
        'longitude',
        'is_verified',
        'is_published',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'is_verified' => 'boolean',
        'is_published' => 'boolean',
    ];

    protected $appends = ['photo_url'];

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }
}
