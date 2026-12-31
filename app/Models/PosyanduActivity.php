<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class PosyanduActivity extends Model
{
    use BelongsToVillage, SoftDeletes;

    protected $fillable = [
        'village_id',
        'title',
        'location',
        'activity_date',
        'activity_time',
        'target_group',
        'description',
        'attendance_count',
        'is_published',
    ];

    protected $casts = [
        'activity_date' => 'date:Y-m-d',
        'attendance_count' => 'integer',
        'is_published' => 'boolean',
    ];

    public function measurements(): HasMany
    {
        return $this->hasMany(HealthMeasurement::class);
    }
}
