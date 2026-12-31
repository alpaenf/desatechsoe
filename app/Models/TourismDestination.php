<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class TourismDestination extends Model
{
    use BelongsToVillage, SoftDeletes;

    protected $fillable = [
        'village_id',
        'name',
        'slug',
        'category',
        'description',
        'location',
        'operating_hours',
        'ticket_price',
        'facilities',
        'contact_info',
        'manager_name',
        'photo_path',
        'latitude',
        'longitude',
        'is_published',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'is_published' => 'boolean',
    ];

    protected $appends = ['photo_url'];

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }
}
