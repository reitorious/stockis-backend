<?php

namespace App\Exports;

use App\Models\Receipt;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Illuminate\Support\Facades\Auth;

class ReceiptExport implements FromCollection, WithHeadings, WithMapping
{
    public function collection()
    {
        $user = Auth::user();

        // Ambil riwayat dokumen yang melibatkan gudang user ini (sebagai pengirim atau penerima)
        return Receipt::with(['fromStorage', 'toStorage'])
            ->where('from_storage_id', $user->storage_id)
            ->orWhere('to_storage_id', $user->storage_id)
            ->orderBy('created_at', 'desc')
            ->get();
    }

    public function headings(): array
    {
        return [
            'No', 
            'Nomor Dokumen', 
            'Tipe', 
            'Tanggal', 
            'Gudang Asal', 
            'Gudang Tujuan', 
            'Status Pengiriman', 
            'Keterangan'
        ];
    }

    public function map($receipt): array
    {
        static $rowNumber = 0;
        $rowNumber++;

        return [
            $rowNumber,
            $receipt->code,
            $receipt->type,
            $receipt->date,
            $receipt->fromStorage->name ?? '-',
            $receipt->toStorage->name ?? '-',
            $receipt->delivery_status,
            $receipt->desc ?? '-',
        ];
    }
}