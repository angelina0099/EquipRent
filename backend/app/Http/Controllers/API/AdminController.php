<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminController extends Controller
{
    // ─── Users ───────────────────────────────────────────────────────────────

    public function listUsers(Request $request)
    {
        $query = User::withCount('reservations');

        if ($request->filled('search')) {
            $s = '%' . $request->search . '%';
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', $s)->orWhere('email', 'like', $s);
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        return response()->json($query->orderByDesc('created_at')->paginate(15));
    }

    public function showUser(User $user)
    {
        $user->loadCount('reservations');
        $user->load('reservations.equipment');
        return response()->json($user);
    }

    public function storeUser(Request $request)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|unique:users,email',
            'password' => 'required|string|min:8',
            'phone'    => 'nullable|string|max:20',
            'role'     => 'required|in:client,admin',
            'address'  => 'nullable|string|max:255',
        ]);

        $validated['password'] = Hash::make($validated['password']);
        $user = User::create($validated);

        return response()->json($user, 201);
    }

    public function updateUser(Request $request, User $user)
    {
        $validated = $request->validate([
            'name'    => 'sometimes|string|max:100',
            'email'   => 'sometimes|email|unique:users,email,' . $user->id,
            'phone'   => 'nullable|string|max:20',
            'role'    => 'sometimes|in:client,admin',
            'address' => 'nullable|string|max:255',
        ]);

        $user->update($validated);
        return response()->json($user);
    }

    public function destroyUser(User $user)
    {
        if ($user->reservations()->whereIn('status', ['pending', 'confirmed'])->exists()) {
            return response()->json([
                'message' => 'Impossible de supprimer un utilisateur ayant des réservations actives.'
            ], 422);
        }
        $user->delete();
        return response()->json(['message' => 'Utilisateur supprimé.']);
    }

    // ─── Statistics ───────────────────────────────────────────────────────────

    public function stats()
    {
        $totalUsers       = User::where('role', 'client')->count();
        $totalEquipment   = Equipment::count();
        $totalReservations = Reservation::count();

        $reservationsByStatus = Reservation::selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        $revenueConfirmed = Reservation::whereIn('status', ['confirmed', 'completed'])->sum('total_price');

        // Monthly reservations for the current year
        $currentYear = now()->year;
        $monthlyReservationsQuery = Reservation::query()
            ->whereYear('created_at', $currentYear);

        if (DB::getDriverName() === 'sqlite') {
            $monthlyReservationsQuery->selectRaw("CAST(strftime('%m', created_at) AS INTEGER) as month, COUNT(*) as count");
        } else {
            $monthlyReservationsQuery->selectRaw('MONTH(created_at) as month, COUNT(*) as count');
        }

        $monthlyReservations = $monthlyReservationsQuery
            ->groupBy('month')
            ->orderBy('month')
            ->get()
            ->keyBy('month');

        $monthlyData = [];
        for ($m = 1; $m <= 12; $m++) {
            $monthlyData[] = [
                'month' => $m,
                'count' => $monthlyReservations[$m]['count'] ?? 0,
            ];
        }

        // Top equipment by reservations
        $topEquipment = Equipment::withCount([
            'reservations as confirmed_count' => fn ($q) => $q->whereIn('status', ['confirmed', 'completed'])
        ])
            ->orderByDesc('confirmed_count')
            ->take(5)
            ->get(['id', 'name', 'daily_price', 'confirmed_count']);

        // Recent reservations
        $recentReservations = Reservation::with('user', 'equipment')
            ->orderByDesc('created_at')
            ->take(5)
            ->get();

        return response()->json([
            'total_users'          => $totalUsers,
            'total_equipment'      => $totalEquipment,
            'total_reservations'   => $totalReservations,
            'reservations_by_status' => $reservationsByStatus,
            'revenue_confirmed'    => $revenueConfirmed,
            'monthly_reservations' => $monthlyData,
            'top_equipment'        => $topEquipment,
            'recent_reservations'  => $recentReservations,
        ]);
    }
}
