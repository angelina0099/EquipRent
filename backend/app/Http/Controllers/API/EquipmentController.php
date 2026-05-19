<?php

namespace App\Http\Controllers\API;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EquipmentController extends Controller
{
    /**
     * GET /api/equipment  — public catalog with filters
     */
    public function index(Request $request)
    {
        $query = Equipment::with('category');

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        } else {
            // By default, only show available
            $query->where('status', '!=', 'unavailable');
        }

        if ($request->filled('search')) {
            $search = '%' . $request->search . '%';
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', $search)
                  ->orWhere('description', 'like', $search)
                  ->orWhere('brand', 'like', $search);
            });
        }

        if ($request->filled('min_price')) {
            $query->where('daily_price', '>=', $request->min_price);
        }

        if ($request->filled('max_price')) {
            $query->where('daily_price', '<=', $request->max_price);
        }

        // Availability filter by date range
        if ($request->filled('start_date') && $request->filled('end_date')) {
            $start = $request->start_date;
            $end   = $request->end_date;
            $qty   = $request->integer('qty', 1);

            $query->where(function ($q) use ($start, $end, $qty) {
                $q->whereRaw('available_quantity >= ?', [$qty]);
            });
        }

        $equipment = $query->orderBy('name')->paginate($request->integer('per_page', 12));

        return response()->json($equipment);
    }

    /**
     * GET /api/equipment/{id}
     */
    public function show(Equipment $equipment)
    {
        $equipment->load('category');
        return response()->json($equipment);
    }

    /**
     * POST /api/admin/equipment
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'               => 'required|string|max:150',
            'description'        => 'nullable|string',
            'category_id'        => 'required|exists:categories,id',
            'daily_price'        => 'required|numeric|min:0',
            'deposit'            => 'nullable|numeric|min:0',
            'quantity'           => 'required|integer|min:1',
            'available_quantity' => 'required|integer|min:0',
            'brand'              => 'nullable|string|max:100',
            'model_ref'          => 'nullable|string|max:100',
            'status'             => 'required|in:available,unavailable,maintenance',
            'image'              => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('equipment', 'public');
        }

        $equipment = Equipment::create($validated);
        $equipment->load('category');

        return response()->json($equipment, 201);
    }

    /**
     * PUT /api/admin/equipment/{id}
     */
    public function update(Request $request, Equipment $equipment)
    {
        $validated = $request->validate([
            'name'               => 'sometimes|string|max:150',
            'description'        => 'nullable|string',
            'category_id'        => 'sometimes|exists:categories,id',
            'daily_price'        => 'sometimes|numeric|min:0',
            'deposit'            => 'nullable|numeric|min:0',
            'quantity'           => 'sometimes|integer|min:1',
            'available_quantity' => 'sometimes|integer|min:0',
            'brand'              => 'nullable|string|max:100',
            'model_ref'          => 'nullable|string|max:100',
            'status'             => 'sometimes|in:available,unavailable,maintenance',
            'image'              => 'nullable|image|max:2048',
        ]);

        if ($request->hasFile('image')) {
            if ($equipment->image) {
                Storage::disk('public')->delete($equipment->image);
            }
            $validated['image'] = $request->file('image')->store('equipment', 'public');
        }

        $equipment->update($validated);
        $equipment->load('category');

        return response()->json($equipment);
    }

    /**
     * DELETE /api/admin/equipment/{id}
     */
    public function destroy(Equipment $equipment)
    {
        if ($equipment->image) {
            Storage::disk('public')->delete($equipment->image);
        }
        $equipment->delete();
        return response()->json(['message' => 'Équipement supprimé.']);
    }
}
