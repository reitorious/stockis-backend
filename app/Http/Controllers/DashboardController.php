<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use App\Models\Receipt;
use App\Models\Storage;
use App\Models\DailyStockBalance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $storage = $user->storage;

        if (!$storage) {
            return response()->json(['status' => 'error', 'message' => 'Gudang tidak ditemukan'], 400);
        }

        $today = Carbon::today()->toDateString();
        $yesterday = Carbon::yesterday()->toDateString();
        $startOfWeek = Carbon::now()->startOfWeek()->toDateString();
        $now = Carbon::now()->toDateString();

        $data = [
            'storage_code' => $storage->code,
            'storage_name' => $storage->name,
            'storage_type' => $storage->type,
        ];

        if ($storage->type === 'QC') {
            $data['stats'] = [
                'produksi_hari_ini' => Stock::where('storage_id', $storage->id)->whereDate('produced_at', $today)->count(),
                'produksi_kemarin' => Stock::where('storage_id', $storage->id)->whereDate('produced_at', $yesterday)->count(),
                'produksi_minggu_ini' => Stock::where('storage_id', $storage->id)->whereBetween('produced_at', [$startOfWeek, $now])->count(),
            ];

            // PERBAIKAN 1: Gunakan select() sebelum withCount agar tidak error MySQL
            $data['stok_per_cabang'] = Storage::select('id', 'name', 'code')
                ->where('type', '!=', 'QC')
                ->withCount(['stocks' => function($query) {
                    $query->where('status', 0);
                }])
                ->get();

            // PERBAIKAN 2: Pastikan group by menggunakan DB::raw
            $data['grafik_produksi'] = Stock::select(
                    DB::raw('DATE(produced_at) as date'), 
                    DB::raw('count(*) as total')
                )
                ->where('storage_id', $storage->id)
                ->where('produced_at', '>=', Carbon::now()->subDays(7))
                ->groupBy(DB::raw('DATE(produced_at)'))
                ->orderBy('date', 'ASC')
                ->get();
        } 
        else {
            $data['stats'] = [
                'masuk_hari_ini' => Receipt::where('to_storage_id', $storage->id)->where('type', 'IN')->whereDate('date', $today)->count(),
                'masuk_kemarin' => Receipt::where('to_storage_id', $storage->id)->where('type', 'IN')->whereDate('date', $yesterday)->count(),
                'masuk_minggu_ini' => Receipt::where('to_storage_id', $storage->id)->where('type', 'IN')->whereBetween('date', [$startOfWeek, $now])->count(),
                
                'keluar_hari_ini' => Receipt::where('from_storage_id', $storage->id)->where('type', 'OUT')->whereDate('date', $today)->count(),
                'keluar_kemarin' => Receipt::where('from_storage_id', $storage->id)->where('type', 'OUT')->whereDate('date', $yesterday)->count(),
                'keluar_minggu_ini' => Receipt::where('from_storage_id', $storage->id)->where('type', 'OUT')->whereBetween('date', [$startOfWeek, $now])->count(),
            ];

            $data['grafik_saldo'] = DailyStockBalance::with('item:id,name,code')
                ->where('storage_id', $storage->id)
                ->where('date', '>=', Carbon::now()->subDays(7))
                ->orderBy('date', 'ASC')
                ->get()
                ->groupBy('date');
        }

        return response()->json([
            'status' => 'success',
            'data' => $data
        ]);
    }
}