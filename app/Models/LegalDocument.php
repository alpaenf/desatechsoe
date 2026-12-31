<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class LegalDocument extends Model
{
    use BelongsToVillage, SoftDeletes;

    protected $fillable = [
        'village_id',
        'type',
        'number',
        'year',
        'title',
        'summary',
        'status',
        'file_path',
        'enacted_date',
        'is_published',
    ];

    protected $appends = ['file_url'];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'enacted_date' => 'date',
            'is_published' => 'boolean',
        ];
    }

    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path ? Storage::disk('public')->url($this->file_path) : null;
    }
}
