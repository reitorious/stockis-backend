<?php

namespace App\Http\Controllers;

use App\Models\Stock;
use App\Models\Number;
use App\Models\Receipt;
use App\Models\ReceiptLine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Exports\ReceiptExport;
use Maatwebsite\Excel\Facades\Excel;

class ReceiptController extends Controller
{
    public function exportExcel()
    {
        return Excel::download(new ReceiptExport, 'Riwayat_Dokumen_Gudang.xlsx');
    }
    public function printPdf($id)
    {
        $receipt = Receipt::with(['fromStorage', 'toStorage', 'receiptLines.stock.item'])
                          ->findOrFail($id);

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.receipt-document', ['receipt' => $receipt])
                  ->setPaper('a4', 'portrait');

        return $pdf->stream('Dokumen_' . $receipt->code . '.pdf');
    }

    public function store(Request $request)
    {
        $request->validate([
            'type' => 'required|in:IN,OUT,RETURN,DEFECT',
            'date' => 'required|date',
            'desc' => 'nullable|string',
            'to_storage_id' => 'nullable|exists:storages,id', // Kosong jika DEFECT
            'stock_ids' => 'required|array|min:1', // ID dus yang dipilih dari frontend
            'stock_ids.*' => 'exists:stocks,id'
        ]);

        $user = $request->user();
        $storage = $user->storage;

        return DB::transaction(function () use ($request, $user, $storage) {
            
            // 1. Tentukan Prefix Dokumen
            $prefix = match($request->type) {
                'IN' => 'BT',
                'OUT' => 'BK',
                'RETURN' => 'RT',
                'DEFECT' => 'DF'
            };

            // 2. Ambil Nomor Urut dari Tabel Numbers per Gudang & per Tipe Dokumen
            $numberRecord = Number::firstOrCreate(
                ['name' => 'doc_' . $request->type, 'storage_id' => $storage->id],
                ['number' => 0]
            );
            $numberRecord->increment('number');
            
            // 3. Bentuk Kode Dokumen (Format: PREFIX.KodeGudang.5DigitCounter)
            $docNumber = str_pad($numberRecord->number, 5, '0', STR_PAD_LEFT);
            $docCode = $prefix . '.' . $storage->code . '.' . $docNumber;

            // 4. Tentukan Status Pengiriman
            // Jika OUT/RETURN, status awalnya Sending. Jika IN/DEFECT, langsung Received.
            $deliveryStatus = in_array($request->type, ['OUT', 'RETURN']) ? 'Sending' : 'Received';

            // 5. Simpan Dokumen (Receipt)
            $receipt = Receipt::create([
                'code' => $docCode,
                'type' => $request->type,
                'date' => $request->date,
                'desc' => $request->desc,
                'delivery_status' => $deliveryStatus,
                'from_storage_id' => $storage->id,
                'to_storage_id' => $request->to_storage_id,
            ]);

            // 6. Simpan Receipt Lines & Update Status Stocks
            foreach ($request->stock_ids as $stockId) {
                ReceiptLine::create([
                    'receipt_id' => $receipt->id,
                    'stock_id' => $stockId
                ]);

                $stock = Stock::find($stockId);

                // Logika pemindahan status & lokasi dus
                if ($request->type === 'OUT' || $request->type === 'RETURN') {
                    $stock->update(['status' => 1]); // 1 = In Transit / Sedang Dikirim
                } 
                elseif ($request->type === 'IN') {
                    $stock->update([
                        'status' => 0, // 0 = Ada/Tersedia
                        'storage_id' => $storage->id // Lokasi dus berpindah ke gudang penerima
                    ]);
                } 
                elseif ($request->type === 'DEFECT') {
                    $stock->update(['status' => 2]); // 2 = Karantina/Cacat
                }
            }
            // Variabel untuk melacak item & gudang mana saja yang perlu dihitung ulang
            $affectedBalances = [];

            // 6. Simpan Receipt Lines & Update Status Stocks
            foreach ($request->stock_ids as $stockId) {
                ReceiptLine::create([
                    'receipt_id' => $receipt->id,
                    'stock_id' => $stockId
                ]);

                $stock = Stock::find($stockId);
                $itemId = $stock->item_id;

                // Logika pemindahan status & lokasi dus
                if ($request->type === 'OUT' || $request->type === 'RETURN') {
                    $stock->update(['status' => 1]); // Sedang Dikirim
                    // Gudang pengirim saldonya berkurang (barang sudah in-transit)
                    $affectedBalances[$storage->id][] = $itemId; 
                } 
                elseif ($request->type === 'IN') {
                    $stock->update([
                        'status' => 0, 
                        'storage_id' => $storage->id 
                    ]);
                    // Gudang penerima saldonya bertambah
                    $affectedBalances[$storage->id][] = $itemId;
                } 
                elseif ($request->type === 'DEFECT') {
                    $stock->update(['status' => 2]); // Karantina
                    $affectedBalances[$storage->id][] = $itemId;
                }
            }

            // 7. Sinkronisasi Saldo Harian agar Grafik/Dashboard selalu akurat
            foreach ($affectedBalances as $storageId => $itemIds) {
                $uniqueItemIds = array_unique($itemIds);
                foreach ($uniqueItemIds as $itemId) {
                    \App\Models\DailyStockBalance::syncBalance($storageId, $itemId, $request->date);
                }
            }

            return response()->json([
                'status' => 'success',
                'message' => 'Dokumen ' . $request->type . ' berhasil dibuat',
                'data' => $receipt->load('receiptLines.stock')
            ], 201);
        });
        
    }

    // Endpoint untuk melihat riwayat dokumen berdasarkan gudang
    public function index(Request $request)
    {
        $user = $request->user();
        
        $receipts = Receipt::with(['fromStorage', 'toStorage'])
            ->where('from_storage_id', $user->storage_id)
            ->orWhere('to_storage_id', $user->storage_id)
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $receipts
        ]);
    }
}
