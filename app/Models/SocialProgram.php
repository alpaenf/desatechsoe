<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class SocialProgram extends Model
{
    use BelongsToVillage, SoftDeletes;

    protected $fillable = [
        'village_id',
        'kind',
        'title',
        'source',
        'period',
        'target_criteria',
        'location',
        'assistance_value',
        'status',
        'document_path',
        'notes',
        'is_published',
    ];

    protected $casts = [
        'assistance_value' => 'decimal:2',
        'is_published' => 'boolean',
    ];

    protected $appends = ['document_url'];

    public function getDocumentUrlAttribute(): ?string
    {
        return $this->document_path ? Storage::disk('public')->url($this->document_path) : null;
    }
}
