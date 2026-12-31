<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FinanceYear extends Model
{
    use BelongsToVillage;

    protected $fillable = [
        'village_id',
        'year',
        'title',
        'data_source',
        'is_published',
        'is_verified',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'is_published' => 'boolean',
            'is_verified' => 'boolean',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(FinanceItem::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(FinanceDocument::class);
    }
}
