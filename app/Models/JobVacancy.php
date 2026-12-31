<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class JobVacancy extends Model
{
    use BelongsToVillage, SoftDeletes;

    protected $fillable = [
        'village_id',
        'kind',
        'title',
        'organizer',
        'location',
        'requirements',
        'contact_info',
        'quota',
        'deadline',
        'status',
        'is_published',
    ];

    protected $casts = [
        'quota' => 'integer',
        'deadline' => 'date:Y-m-d',
        'is_published' => 'boolean',
    ];
}
