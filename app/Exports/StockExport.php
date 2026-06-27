<?php

namespace App\Exports;

use App\Models\Stock;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Illuminate\Support\Facades\Auth;

class StockExport implements FromCollection, WithHeadings, WithMapping
{
    public function collection()
    {
        $user = Auth::user();
        
        // Ambil stok beserta relasi item dan gudangnya, khusus untuk gudang user yang sedang login
        return Stock::with(['item', 'storage'])
            ->where('storage_id', $user->storage_id)
            ->get();
    }

    public function headings(): array
    {
        return [
            'No', 
            'Kode Dus', 
            'Nama Item (Toples)', 
            'Jumlah (Pcs)', 
            'Lokasi Gudang', 
            'Status', 
            'Tgl Produksi', 
            'Tgl Kadaluarsa'
        ];
    }

    public function map($stock): array
    {
        static $rowNumber = 0;
        $rowNumber++;

        // Ubah angka status menjadi teks yang mudah dibaca
        $statusText = match($stock->status) {
            0 => 'Tersedia',
            1 => 'Sedang Dikirim',
            2 => 'Karantina/Cacat',
            default => 'Tidak Diketahui'
        };

        return [
            $rowNumber,
            $stock->code,
            $stock->item->name,
            $stock->pcs,
            $stock->storage->name ?? '-',
            $statusText,
            $stock->produced_at,
            $stock->expired_at,
        ];
    }
}