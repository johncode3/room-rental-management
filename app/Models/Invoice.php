<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'contract_id',
        'meter_reading_id',
        'invoice_date',
        'total_amount',
        'payment_status',
        'room_rent',
        'electric_rate',
        'electric_cost',
        'water_rate',
        'water_cost',
        'extra_fee',
    ];

    protected function casts(): array
    {
        return [
            'invoice_date' => 'date',
            'total_amount' => 'decimal:2',
            'room_rent' => 'decimal:2',
            'electric_rate' => 'decimal:2',
            'electric_cost' => 'decimal:2',
            'water_rate' => 'decimal:2',
            'water_cost' => 'decimal:2',
            'extra_fee' => 'decimal:2',
        ];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function meterReading(): BelongsTo
    {
        return $this->belongsTo(MeterReading::class);
    }
}
