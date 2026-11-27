<?php

namespace App\Models;

use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BookingDraft extends Model
{
    use HasUuid;

    protected $fillable = [
        'agency_id',
        'created_by',
        'offer_id',
        'current_step',
        'offer_data',
        'search_context',
        'passengers',
        'selected_services',
        'selected_seats',
        'expires_at',
    ];

    protected $casts = [
        'offer_data'        => 'json',
        'search_context'    => 'json',
        'passengers'        => 'json',
        'selected_services' => 'json',
        'selected_seats'    => 'json',
        'expires_at'        => 'datetime',
    ];

    public function agency(): BelongsTo
    {
        return $this->belongsTo(TravelAgency::class, 'agency_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }
}
