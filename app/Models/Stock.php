<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Stock extends Model
{
    // 1. Izinkan kolom-kolom ini untuk diisi
    protected $fillable = [
        'code', 
        'item_id', 
        'storage_id', 
        'pcs', 
        'produced_at', 
        'expired_at', 
        'status'
    ];

    // 2. Pastikan relasi ini ada agar Vue bisa membaca nama item & gudang
    public function item()
    {
        return $this->belongsTo(Item::class, 'item_id');
    }

    public function storage()
    {
        return $this->belongsTo(Storage::class, 'storage_id');
    }
}
