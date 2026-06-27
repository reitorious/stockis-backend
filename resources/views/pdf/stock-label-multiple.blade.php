<!DOCTYPE html>
<html>
<head>
    <style>
        @page { size: A6 portrait; margin: 10px; }
        body { font-family: Arial, sans-serif; }
        .label-box { 
            border: 3px solid #1e293b; 
            padding: 15px; 
            text-align: center; 
            border-radius: 10px;
            box-sizing: border-box;
            height: 95%; /* Memastikan tidak terlalu lebar */
        }
        .page-break { page-break-after: always; }
    </style>
</head>
<body>
    @foreach($stocks as $index => $stock)
        <div class="label-box">
            <div class="title">STOCKIS QC LABEL</div>
            <div class="item-name">{{ $stock->item->name }}</div>
            <div class="code">*{{ $stock->code }}*</div>
        </div>
        
        @if(!$loop->last)
            <div class="page-break"></div>
        @endif
    @endforeach
</body>
</html>