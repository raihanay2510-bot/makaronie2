<?php

namespace App\Http\Controllers;

use App\Models\Courier;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminCourierController extends Controller
{
    // Semua kurir, termasuk yang nonaktif
    public function index()
    {
        return response()->json(Courier::orderBy('name')->get());
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name'        => 'required|string|max:100|unique:couriers,name',
            'base_cost'   => 'required|integer|min:0',
            'cost_per_kg' => 'required|integer|min:0',
            'is_active'   => 'nullable|boolean',
        ]);

        // Kalau is_active tidak dikirim, pakai nilai bawaan (aktif)
        if (array_key_exists('is_active', $data) && $data['is_active'] === null) {
            unset($data['is_active']);
        }

        return response()->json(Courier::create($data), 201);
    }

    public function update(Request $request, Courier $courier)
    {
        $data = $request->validate([
            'name'        => ['sometimes', 'required', 'string', 'max:100', Rule::unique('couriers', 'name')->ignore($courier->id)],
            'base_cost'   => 'sometimes|required|integer|min:0',
            'cost_per_kg' => 'sometimes|required|integer|min:0',
            'is_active'   => 'sometimes|required|boolean',
        ]);

        $courier->update($data);

        return response()->json($courier);
    }

    public function destroy(Courier $courier)
    {
        // Riwayat pesanan tetap utuh karena nama kurir sudah disalin ke tabel orders
        $courier->delete();

        return response()->json(['message' => 'Kurir dihapus']);
    }
}