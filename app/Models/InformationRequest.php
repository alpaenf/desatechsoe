<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InformationRequest extends Model
{
    use BelongsToVillage;

    protected $fillable = [
        'village_id',
        'ticket_number',
        'requester_name',
        'requester_email',
        'requester_phone',
        'information_needed',
        'purpose',
        'status',
        'response_text',
        'handled_by',
        'responded_at',
    ];

    protected function casts(): array
    {
        return [
            'responded_at' => 'datetime',
        ];
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
