<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FinanceItem extends Model
{
    use BelongsToVillage;

    protected $fillable = [
        'village_id',
        'finance_year_id',
        'type',
        'category',
        'name',
        'budget_amount',
        'realization_amount',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'budget_amount' => 'decimal:2',
            'realization_amount' => 'decimal:2',
        ];
    }

    public function financeYear(): BelongsTo
    {
        return $this->belongsTo(FinanceYear::class);
    }
}
