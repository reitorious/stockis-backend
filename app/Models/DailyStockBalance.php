<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class DailyStockBalance extends Model
{
    protected $fillable = [
        'key',
        'date',
        'storage_id',
        'item_id',
        'total_box',
        'total_pcs'
    ];

    /**
     * Fungsi untuk merekap ulang saldo harian untuk Gudang & Item tertentu
     */
    public static function syncBalance($storageId, $itemId, $date = null)
    {
        $date = $date ?? Carbon::today()->toDateString();
        
        // Buat unique key harian (contoh: 2026-06-24-1-5)
        $key = $date . '-' . $storageId . '-' . $itemId;

        // Hitung HANYA stok yang fisiknya ada di gudang tersebut (status = 0)
        $totalBox = Stock::where('storage_id', $storageId)
            ->where('item_id', $itemId)
            ->where('status', 0)
            ->count();

        $totalPcs = Stock::where('storage_id', $storageId)
            ->where('item_id', $itemId)
            ->where('status', 0)
            ->sum('pcs');

        // Update jika data hari ini sudah ada, atau Create jika belum ada
        self::updateOrCreate(
            ['key' => $key],
            [
                'date' => $date,
                'storage_id' => $storageId,
                'item_id' => $itemId,
                'total_box' => $totalBox,
                'total_pcs' => $totalPcs
            ]
        );
    }
}
