<?php

namespace App\Models;

use App\Models\Concerns\BelongsToVillage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TourismReservation extends Model
{
    use BelongsToVillage;

    protected $fillable = [
        'village_id',
        'tourism_destination_id',
        'reservation_code',
        'visitor_name',
        'visitor_phone',
        'visit_date',
        'visitor_count',
        'notes',
        'status',
        'admin_notes',
    ];

    protected $casts = [
        'visit_date' => 'date:Y-m-d',
        'visitor_count' => 'integer',
    ];

    public function destination(): BelongsTo
    {
        return $this->belongsTo(TourismDestination::class, 'tourism_destination_id');
    }
}
