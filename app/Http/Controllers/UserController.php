<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    // Menampilkan daftar user beserta lokasi gudangnya
    public function index(Request $request)
    {
        $users = User::with('storage')->orderBy('created_at', 'desc')->get();
        return response()->json(['status' => 'success', 'data' => $users]);
    }

    // Menyimpan user baru
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6',
            'role' => 'required|in:admin,user',
            'storage_id' => 'nullable|exists:storages,id'
        ]);

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password), // Password dienkripsi
            'role' => $request->role,
            'storage_id' => $request->storage_id,
            'is_active' => 1
        ]);

        return response()->json([
            'status' => 'success', 
            'message' => 'User berhasil ditambahkan', 
            'data' => $user
        ]);
    }
}