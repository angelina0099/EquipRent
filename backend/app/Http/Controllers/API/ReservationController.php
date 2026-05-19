<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\Reservation;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    /**
     * GET /api/reservations  — current user's reservations
     */
    public function index(Request $request)
    {
        $reservations = $request->user()
            ->reservations()
            ->with('equipment.category')
            ->orderByDesc('created_at')
            ->paginate(10);

        return response()->json($reservations);
    }

    /**
     * GET /api/reservations/{id}
     */
    public function show(Request $request, Reservation $reservation)
    {
        // Clients can only see their own reservations
        if (!$request->user()->isAdmin() && $reservation->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Accès refusé.'], 403);
        }

        $reservation->load('equipment.category', 'user');
        return response()->json($reservation);
    }

    /**
     * POST /api/reservations
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'equipment_id' => 'required|exists:equipment,id',
            'start_date'   => 'required|date|after_or_equal:today',
            'end_date'     => 'required|date|after_or_equal:start_date',
            'quantity'     => 'required|integer|min:1',
            'notes'        => 'nullable|string|max:500',
        ]);

        $equipment = Equipment::findOrFail($validated['equipment_id']);

        // Check availability
        if (!$equipment->isAvailableFor($validated['start_date'], $validated['end_date'], $validated['quantity'])) {
            return response()->json([
                'message' => 'L\'équipement n\'est pas disponible pour les dates sélectionnées.'
            ], 422);
        }

        $totalPrice = Reservation::calculateTotal(
            $equipment,
            $validated['start_date'],
            $validated['end_date'],
            $validated['quantity']
        );

        $reservation = Reservation::create([
            'user_id'      => $request->user()->id,
            'equipment_id' => $validated['equipment_id'],
            'start_date'   => $validated['start_date'],
            'end_date'     => $validated['end_date'],
            'quantity'     => $validated['quantity'],
            'total_price'  => $totalPrice,
            'status'       => 'pending',
            'notes'        => $validated['notes'] ?? null,
        ]);

        // Decrement available_quantity
        $equipment->decrement('available_quantity', $validated['quantity']);

        $reservation->load('equipment.category');
        return response()->json($reservation, 201);
    }

    /**
     * PUT /api/reservations/{id}/cancel  — client cancels own reservation
     */
    public function cancel(Request $request, Reservation $reservation)
    {
        if ($reservation->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Accès refusé.'], 403);
        }

        if (!in_array($reservation->status, ['pending', 'confirmed'])) {
            return response()->json(['message' => 'Cette réservation ne peut plus être annulée.'], 422);
        }

        $reservation->update(['status' => 'cancelled']);

        // Restore available_quantity
        $reservation->equipment()->increment('available_quantity', $reservation->quantity);

        return response()->json(['message' => 'Réservation annulée.', 'reservation' => $reservation]);
    }

    // ─── Admin ────────────────────────────────────────────────────────────────

    /**
     * GET /api/admin/reservations
     */
    public function adminIndex(Request $request)
    {
        $query = Reservation::with('user', 'equipment.category');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('equipment_id')) {
            $query->where('equipment_id', $request->equipment_id);
        }

        $reservations = $query->orderByDesc('created_at')->paginate(15);
        return response()->json($reservations);
    }

    /**
     * PUT /api/admin/reservations/{id}/status
     */
    public function updateStatus(Request $request, Reservation $reservation)
    {
        $validated = $request->validate([
            'status'      => 'required|in:pending,confirmed,cancelled,completed',
            'admin_notes' => 'nullable|string|max:500',
        ]);

        $oldStatus = $reservation->status;
        $newStatus = $validated['status'];

        // If cancelling from active state, restore inventory
        if ($newStatus === 'cancelled' && in_array($oldStatus, ['pending', 'confirmed'])) {
            $reservation->equipment()->increment('available_quantity', $reservation->quantity);
        }

        // If completing, make sure inventory was already restored by cancel flow
        // (completed means returned, inventory is freed)
        if ($newStatus === 'completed' && in_array($oldStatus, ['confirmed'])) {
            $reservation->equipment()->increment('available_quantity', $reservation->quantity);
        }

        $reservation->update([
            'status'      => $newStatus,
            'admin_notes' => $validated['admin_notes'] ?? $reservation->admin_notes,
        ]);

        $reservation->load('user', 'equipment.category');
        return response()->json($reservation);
    }
}
