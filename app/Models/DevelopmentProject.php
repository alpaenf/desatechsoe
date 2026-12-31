<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class DevelopmentProject extends Model
{
    use BelongsToVillage, SoftDeletes;

    protected $fillable = [
        'village_id',
        'dusun_id',
        'plan_type',
        'title',
        'sector',
        'fiscal_year',
        'location',
        'person_in_charge',
        'budget_amount',
        'funding_source',
        'target_output',
        'realization_output',
        'progress_percent',
        'status',
        'photo_before',
        'photo_process',
        'photo_after',
        'latitude',
        'longitude',
        'is_published',
    ];

    protected $casts = [
        'fiscal_year' => 'integer',
        'budget_amount' => 'decimal:2',
        'progress_percent' => 'integer',
        'latitude' => 'float',
        'longitude' => 'float',
        'is_published' => 'boolean',
    ];

    protected $appends = ['photo_before_url', 'photo_process_url', 'photo_after_url'];

    public function dusun(): BelongsTo
    {
        return $this->belongsTo(Dusun::class);
    }

    public function getPhotoBeforeUrlAttribute(): ?string
    {
        return $this->photo_before ? Storage::disk('public')->url($this->photo_before) : null;
    }

    public function getPhotoProcessUrlAttribute(): ?string
    {
        return $this->photo_process ? Storage::disk('public')->url($this->photo_process) : null;
    }

    public function getPhotoAfterUrlAttribute(): ?string
    {
        return $this->photo_after ? Storage::disk('public')->url($this->photo_after) : null;
    }
}
