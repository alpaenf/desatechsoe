<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;

class AppNotification extends Model
{
    use BelongsToVillage;

    protected $fillable = [
        'village_id',
        'category',
        'title',
        'message',
        'link_url',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];
}
