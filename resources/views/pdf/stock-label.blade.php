<!DOCTYPE html>
<html>
<head>
    <title>Label Stock - {{ $stock->code }}</title>
    <style>
        /* 1. Atur margin langsung di kertas PDF-nya */
        @page {
        size: A6 portrait; /* Ukuran kertas A6 */
        margin: 10px;      /* Margin lebih kecil agar lebih banyak ruang */
         }
        
        body { 
            font-family: Arial, sans-serif; 
            margin: 0; 
            padding: 0;
        }
        
        .label-box {
            border: 3px solid #1e293b;
            padding: 15px;
            /* 2. Hapus width: 350px dan margin: 0 auto */
            /* Biarkan block div otomatis mengisi ruang kertas yang tersisa */
            text-align: center;
            border-radius: 10px;
            box-sizing: border-box;
        }
        
        .title {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 15px;
            border-bottom: 2px solid #1e293b;
            padding-bottom: 10px;
            letter-spacing: 2px;
        }
        
        .item-name {
            font-size: 20px;
            font-weight: bold;
            color: #d97706; 
            margin-bottom: 15px;
        }
        
        .details {
            text-align: left;
            margin-bottom: 15px;
            font-size: 14px;
        }
        
        .details p {
            margin: 5px 0;
            border-bottom: 1px dashed #cbd5e1;
            padding-bottom: 5px;
        }
        
        .code {
            font-family: 'Courier New', Courier, monospace;
            font-size: 22px;
            font-weight: bold;
            background-color: #f1f5f9;
            padding: 10px;
            border: 1px solid #cbd5e1;
            margin-top: 20px;
        }
        .page-break {
        page-break-after: always;
    }
    </style>
</head>
<body>
    <div class="label-box">
        <div class="title">STOCKIS QC LABEL</div>
        <div class="item-name">{{ $stock->item->name }}</div>
        
        <div class="details">
            <p><strong>Isi:</strong> {{ $stock->pcs }} PCS</p>
            <p><strong>Gudang:</strong> {{ $stock->storage->name }}</p>
            <p><strong>Tgl Produksi:</strong> {{ \Carbon\Carbon::parse($stock->produced_at)->format('d M Y') }}</p>
            <p><strong>Expired:</strong> <span style="color: red;">{{ \Carbon\Carbon::parse($stock->expired_at)->format('d M Y') }}</span></p>
        </div>

        <div class="code">*{{ $stock->code }}*</div>
    </div>
</body>
</html>