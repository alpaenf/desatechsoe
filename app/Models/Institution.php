<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Institution extends Model
{
    use BelongsToVillage, HasFactory, SoftDeletes;

    protected $fillable = [
        'village_id',
        'name',
        'acronym',
        'type',
        'head_name',
        'member_count',
        'description',
        'work_program',
        'contact_info',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'member_count' => 'integer',
        ];
    }
}
