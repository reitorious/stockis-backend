<?php

namespace App\Http\Controllers;

use App\Models\Item;
use Illuminate\Http\Request;

class ItemController extends Controller
{
    public function index()
    {
        return response()->json([
            'status' => 'success',
            'data' => Item::all()
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|unique:items,code',
            'mat' => 'nullable|string|max:255',
            'exp' => 'required|integer|min:1|max:50',
            'image_path' => 'nullable|string'
        ]);

        $item = Item::create($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Item berhasil ditambahkan',
            'data' => $item
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $item = Item::findOrFail($id);

        // Code tidak divalidasi dan tidak diupdate
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'mat' => 'nullable|string|max:255',
            'exp' => 'required|integer|min:1|max:50',
            'image_path' => 'nullable|string'
        ]);

        $item->update($validated);

        return response()->json([
            'status' => 'success',
            'message' => 'Data item berhasil diperbarui',
            'data' => $item
        ]);
    }
}