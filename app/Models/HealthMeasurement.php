<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HealthMeasurement extends Model
{
    use BelongsToVillage;

    protected $fillable = [
        'village_id',
        'posyandu_activity_id',
        'subject_code',
        'subject_name',
        'age_months',
        'gender',
        'weight_kg',
        'height_cm',
        'nutrition_status',
        'measured_at',
        'notes',
        'recorded_by',
    ];

    protected $casts = [
        'age_months' => 'integer',
        'weight_kg' => 'float',
        'height_cm' => 'float',
        'measured_at' => 'date:Y-m-d',
    ];

    public function activity(): BelongsTo
    {
        return $this->belongsTo(PosyanduActivity::class, 'posyandu_activity_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
