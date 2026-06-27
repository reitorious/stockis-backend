<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Receipt extends Model
{
    // Pastikan semua kolom ini tertulis di dalam array fillable
    protected $fillable = [
        'code', 
        'type', 
        'from_storage_id', 
        'to_storage_id', 
        'stock_id', 
        'desc', 
        'date'
    ];

    // ... (relasi yang sudah ada biarkan saja)
}