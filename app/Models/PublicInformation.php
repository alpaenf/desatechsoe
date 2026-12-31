<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class PublicInformation extends Model
{
    use BelongsToVillage, SoftDeletes;

    protected $table = 'public_information';

    protected $fillable = [
        'village_id',
        'title',
        'classification',
        'summary',
        'responsible_unit',
        'exclusion_basis',
        'exclusion_period',
        'file_path',
        'year',
        'is_published',
    ];

    protected $appends = ['file_url'];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path ? Storage::disk('public')->url($this->file_path) : null;
    }
}
