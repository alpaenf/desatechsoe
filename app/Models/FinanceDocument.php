<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class FinanceDocument extends Model
{
    use BelongsToVillage;

    protected $fillable = [
        'village_id',
        'finance_year_id',
        'title',
        'document_type',
        'file_path',
        'original_name',
        'is_published',
    ];

    protected $appends = ['file_url'];

    protected function casts(): array
    {
        return [
            'is_published' => 'boolean',
        ];
    }

    public function getFileUrlAttribute(): ?string
    {
        return $this->file_path ? Storage::disk('public')->url($this->file_path) : null;
    }

    public function financeYear(): BelongsTo
    {
        return $this->belongsTo(FinanceYear::class);
    }
}
