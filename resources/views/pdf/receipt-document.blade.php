<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dokumen {{ $receipt->code }}</title>
    <style>
        body { font-family: Arial, sans-serif; font-size: 14px; }
        .header { text-align: center; margin-bottom: 20px; border-bottom: 2px solid #000; padding-bottom: 10px; }
        .info-table { width: 100%; margin-bottom: 20px; }
        .info-table td { padding: 5px; }
        .item-table { width: 100%; border-collapse: collapse; }
        .item-table th, .item-table td { border: 1px solid #000; padding: 8px; text-align: left; }
    </style>
</head>
<body>
    <div class="header">
        <h2>DOKUMEN {{ $receipt->type }} BARANG</h2>
        <h3>No: {{ $receipt->code }}</h3>
    </div>

    <table class="info-table">
        <tr>
            <td width="15%"><b>Tanggal</b></td><td width="35%">: {{ $receipt->date }}</td>
            <td width="15%"><b>Status</b></td><td width="35%">: {{ $receipt->delivery_status }}</td>
        </tr>
        <tr>
            <td><b>Asal</b></td><td>: {{ $receipt->fromStorage->name ?? '-' }}</td>
            <td><b>Tujuan</b></td><td>: {{ $receipt->toStorage->name ?? '-' }}</td>
        </tr>
    </table>

    <table class="item-table">
        <thead>
            <tr>
                <th>No</th>
                <th>Kode Dus</th>
                <th>Item</th>
                <th>Qty (Pcs)</th>
                <th>Kadaluarsa</th>
            </tr>
        </thead>
        <tbody>
            @foreach($receipt->receiptLines as $index => $line)
            <tr>
                <td>{{ $index + 1 }}</td>
                <td>{{ $line->stock->code }}</td>
                <td>{{ $line->stock->item->name }}</td>
                <td>{{ $line->stock->pcs }}</td>
                <td>{{ $line->stock->expired_at }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
</body>
</html>