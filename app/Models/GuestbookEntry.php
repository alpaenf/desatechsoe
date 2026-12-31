<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;

class GuestbookEntry extends Model
{
    use BelongsToVillage;

    protected $fillable = [
        'village_id',
        'name',
        'institution',
        'phone',
        'purpose',
        'visit_target',
        'visit_date',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
        ];
    }
}
