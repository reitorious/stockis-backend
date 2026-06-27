<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use App\Models\Item;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class StockController extends Controller
{
    // Fungsi untuk menampilkan tabel di Vue
    public function index(Request $request)
    {
        // PENTING: Gunakan with() agar Vue bisa membaca stock.item.name
        $stocks = Stock::with(['item', 'storage'])->orderBy('created_at', 'desc')->get();

        return response()->json([
            'status' => 'success',
            'data' => $stocks
        ]);
    }

    // Fungsi untuk menyimpan data dari Modal Vue
    public function store(Request $request)
    {
        $request->validate([
            'code' => 'required|string|unique:stocks,code',
            'item_id' => 'required|exists:items,id',
            'pcs' => 'required|integer|min:1',
            'produced_at' => 'required|date'
        ]);

        // Ambil data Item untuk mendapatkan EXP
        $item = Item::findOrFail($request->item_id);

        // Rumus Otomatis: Tanggal Produksi + (EXP * 30 Hari)
        $expired_at = Carbon::parse($request->produced_at)->addDays($item->exp * 30);

        $user = $request->user();

        // Simpan ke Database
        $stock = Stock::create([
            'code' => $request->code,
            'item_id' => $request->item_id,
            'storage_id' => $user->storage_id, // Ambil ID Gudang milik user (QC)
            'pcs' => $request->pcs,
            'produced_at' => $request->produced_at,
            'expired_at' => $expired_at,
            'status' => 0 // Status 0 = Tersedia
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Stock berhasil ditambahkan',
            'data' => $stock
        ]);
    }
    public function printPdf(Request $request)
    {
        // 1. Ambil ID dari request (bisa satu ID, bisa array ID)
        // Jika dari checkbox, kirim array IDs via query string
        $ids = $request->input('ids'); 
        
        // Jika hanya satu ID (seperti tombol aksi per baris), kita jadikan array
        if (!is_array($ids)) {
            $ids = [$ids];
        }

        // 2. Ambil semua data stock yang diminta
        $stocks = Stock::with(['item', 'storage'])->whereIn('id', $ids)->get();

        // 3. Load view
        $pdf = Pdf::loadView('pdf.stock-label-multiple', compact('stocks'));
        $pdf->setPaper('a6', 'portrait');

        return $pdf->stream('Label_Stocks.pdf');
    }

    public function stockOut(Request $request)
    {
        $request->validate([
            'stock_ids' => 'required|array',
            'stock_ids.*' => 'exists:stocks,id',
            'to_storage_id' => 'required|exists:storages,id',
            'desc' => 'nullable|string'
        ]);

        $stocks = \App\Models\Stock::whereIn('id', $request->stock_ids)
                                   ->where('status', 0)
                                   ->get();

        if ($stocks->count() !== count($request->stock_ids)) {
            return response()->json(['message' => 'Beberapa dus sudah tidak tersedia.'], 400);
        }

        // 1. Buat SATU kode resi unik untuk pengiriman massal ini
        $receiptCode = 'OUT-' . date('YmdHis') . '-' . rand(100, 999);

        foreach ($stocks as $stock) {
            // Update status stok
            $stock->update([
                'status' => 1,
                'to_storage_id' => $request->to_storage_id
            ]);

            // Catat ke tabel riwayat dengan menyertakan 'code'
            \App\Models\Receipt::create([
                'code' => $receiptCode, // <-- Masukkan kode unik di sini
                'type' => 'OUT',
                'from_storage_id' => $stock->storage_id,
                'to_storage_id' => $request->to_storage_id,
                'stock_id' => $stock->id,
                'desc' => $request->desc,
                'date' => now()
            ]);
        }

        return response()->json(['status' => 'success', 'message' => count($stocks) . ' dus berhasil dikirim.']);
    }

    // Menampilkan barang yang sedang dikirim ke gudang user (Cabang)
    public function incoming(Request $request)
    {
        $user = $request->user();
        
        $incomingStocks = Stock::with('item')
            ->where('to_storage_id', $user->storage_id)
            ->where('status', 1) // 1 = Sedang Dikirim
            ->orderBy('updated_at', 'desc')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $incomingStocks
        ]);
    }

    // Proses Cabang Menerima Barang
    public function receive(Request $request)
    {
        $request->validate([
            'stock_id' => 'required|exists:stocks,id'
        ]);

        $user = $request->user();
        $stock = Stock::where('id', $request->stock_id)
            ->where('to_storage_id', $user->storage_id)
            ->where('status', 1)
            ->firstOrFail();

        $old_storage_id = $stock->storage_id; // Simpan ID Gudang QC asal

        // Pindahkan kepemilikan stok ke cabang dan ubah status jadi tersedia
        $stock->update([
            'storage_id' => $user->storage_id, // Sekarang resmi milik cabang
            'to_storage_id' => null,
            'status' => 0 // 0 = Tersedia di cabang
        ]);

        // Catat transaksi masuk (IN) di tabel Receipts
        \App\Models\Receipt::create([
            'type' => 'IN',
            'from_storage_id' => $old_storage_id,
            'to_storage_id' => $user->storage_id,
            'stock_id' => $stock->id,
            'date' => now()
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Barang berhasil diterima dan masuk ke stok cabang.'
        ]);
    }
    // Menampilkan daftar stok yang ADA di gudang cabang user yang sedang login
    public function branchStocks(Request $request)
    {
        $user = $request->user();
        
        $stocks = Stock::with(['item'])
            ->where('storage_id', $user->storage_id)
            ->where('status', 0) // 0 = Tersedia di rak cabang
            ->orderBy('expired_at', 'asc') // Urutkan dari yang paling cepat expired (FEFO)
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $stocks
        ]);
    }

    // Proses Cabang Memakai / Menjual Barang (Scan Barcode Out)
    public function consume(Request $request)
    {
        $request->validate([
            'stock_id' => 'required|exists:stocks,id'
        ]);

        $user = $request->user();
        
        // Pastikan barang ini memang ada di gudang cabang tersebut dan statusnya tersedia
        $stock = Stock::where('id', $request->stock_id)
            ->where('storage_id', $user->storage_id)
            ->where('status', 0)
            ->firstOrFail();

        // Ubah status menjadi 2 (Habis Dipakai / Terjual)
        $stock->update([
            'status' => 2 
        ]);

        // Catat transaksi pemakaian (OUT) di tabel Receipts
        \App\Models\Receipt::create([
            'type' => 'OUT_CONSUME', // Penanda bahwa ini keluar karena dipakai, bukan dipindah
            'from_storage_id' => $user->storage_id,
            'to_storage_id' => null,
            'stock_id' => $stock->id,
            'date' => now()
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Barang berhasil digunakan/dikeluarkan dari stok.'
        ]);
    }
}