<?php

namespace App\Http\Controllers;

use App\Models\Storage;
use Illuminate\Http\Request;

class StorageController extends Controller
{
    public function index()
    {
        return response()->json([
            'status' => 'success',
            'data' => Storage::all()
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|unique:storages,code',
            'type' => 'required|in:QC,Warehouse,Agent',
            'address' => 'nullable|string',
            'tlp' => 'nullable|string'
        ]);

        $storage = Storage::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Gudang berhasil ditambahkan',
            'data' => $storage
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $storage = Storage::findOrFail($id);

        // Validasi tanpa menyertakan 'code' karena code bersifat immutable (tidak boleh diubah)
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:QC,Warehouse,Agent',
            'address' => 'nullable|string',
            'tlp' => 'nullable|string'
        ]);

        $storage->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Data gudang berhasil diperbarui',
            'data' => $storage
        ]);
    }
}