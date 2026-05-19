<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reservation extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'equipment_id',
        'start_date',
        'end_date',
        'quantity',
        'total_price',
        'status',       // 'pending' | 'confirmed' | 'cancelled' | 'completed'
        'notes',
        'admin_notes',
    ];

    protected $casts = [
        'start_date'  => 'date',
        'end_date'    => 'date',
        'total_price' => 'float',
        'quantity'    => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function equipment()
    {
        return $this->belongsTo(Equipment::class);
    }

    /**
     * Calculate number of rental days.
     */
    public function getDaysAttribute(): int
    {
        return $this->start_date->diffInDays($this->end_date) + 1;
    }

    /**
     * Calculate total price from equipment daily rate.
     */
    public static function calculateTotal(Equipment $equipment, string $startDate, string $endDate, int $qty): float
    {
        $start = \Carbon\Carbon::parse($startDate);
        $end   = \Carbon\Carbon::parse($endDate);
        $days  = $start->diffInDays($end) + 1;
        return $equipment->daily_price * $days * $qty;
    }
}
