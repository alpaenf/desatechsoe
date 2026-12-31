<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Official extends Model
{
    use BelongsToVillage, HasFactory, SoftDeletes;

    protected $fillable = [
        'village_id',
        'name',
        'position',
        'position_group',
        'nip',
        'term_period',
        'term_start',
        'term_end',
        'duties',
        'career_history',
        'phone_public',
        'photo_path',
        'sort_order',
        'is_active',
    ];

    protected $appends = ['photo_url'];

    protected function casts(): array
    {
        return [
            'term_start' => 'date',
            'term_end' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }
}
