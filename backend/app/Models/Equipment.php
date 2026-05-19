<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Equipment extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'description',
        'category_id',
        'daily_price',
        'deposit',
        'quantity',
        'available_quantity',
        'image',
        'status', // 'available' | 'unavailable' | 'maintenance'
        'brand',
        'model_ref',
    ];

    protected $casts = [
        'daily_price'        => 'float',
        'deposit'            => 'float',
        'quantity'           => 'integer',
        'available_quantity' => 'integer',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function reservations()
    {
        return $this->hasMany(Reservation::class);
    }

    /**
     * Check availability for a date range.
     */
    public function isAvailableFor(string $startDate, string $endDate, int $qty = 1, ?int $excludeReservationId = null): bool
    {
        $query = $this->reservations()
            ->whereIn('status', ['pending', 'confirmed'])
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate, $endDate])
                  ->orWhereBetween('end_date', [$startDate, $endDate])
                  ->orWhere(function ($q2) use ($startDate, $endDate) {
                      $q2->where('start_date', '<=', $startDate)
                         ->where('end_date', '>=', $endDate);
                  });
            });

        if ($excludeReservationId) {
            $query->where('id', '!=', $excludeReservationId);
        }

        $reservedQty = $query->sum('quantity');
        return ($this->quantity - $reservedQty) >= $qty;
    }
}
