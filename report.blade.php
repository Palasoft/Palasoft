<!DOCTYPE html>
<html>
<head><title>Report</title><meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body{font-family:Arial;background:#f5f5f5;padding:20px;margin:0}
.box{max-width:1100px;margin:auto;background:white;padding:25px;border-radius:8px;box-shadow:0 2px 5px rgba(0,0,0,0.1)}
h2{color:#e65100;margin-top:0;display:inline-block}
.filter-info{background:#fff3cd;border:1px solid #ffeeba;padding:12px 15px;border-radius:6px;margin:15px 0;font-size:15px}
.filter-info b{color:#856404}
.item-block{border:1px solid #ddd;border-radius:6px;margin-bottom:20px;overflow:hidden}
.item-header{background:#e65100;color:white;padding:12px;font-weight:bold;font-size:18px}
.item-table{width:100%;border-collapse:collapse;font-size:14px}
.item-table th{background:#e9ecef;padding:10px;text-align:left;border-bottom:1px solid #ddd}
.item-table td{padding:10px;border-bottom:1px solid #eee}
.item-total{background:#ffccbc;font-weight:bold;font-size:16px}
.gross-total{background:#e65100;color:white;font-weight:bold;font-size:20px;text-align:right;padding:15px;margin-top:10px;border-radius:6px}
.btn{padding:9px 16px;background:#e65100;color:white;border:none;border-radius:4px;cursor:pointer;text-decoration:none;display:inline-block;font-size:15px;margin-right:5px}
.btn-blue{background:#007bff}.btn-red{background:#dc3545}.btn-secondary{background:#6c757d}
.filter-row{display:flex;gap:12px;flex-wrap:wrap;margin:20px 0;align-items:end;padding:15px;background:#f8f9fa;border-radius:6px}
.filter-row input{padding:8px;border:1px solid #ccc;border-radius:4px}
@media print{ .filter-row,.btn,.noprint{display:none !important} body{background:white} .box{box-shadow:none;padding:0} }
</style>
</head>
<body>
<div class="box">
<div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap">
    <h2>📊 Sales Report - {{ \Carbon\Carbon::parse($from)->format('d M Y') }} to {{ \Carbon\Carbon::parse($to)->format('d M Y') }}</h2>
    <div>
        <a href="{{ route('dashboard') }}" class="btn btn-secondary noprint">🏠 Dashboard</a>
        <button class="btn btn-blue noprint" onclick="window.print()">🖨️ Print Report</button>
        <button class="btn btn-red noprint" onclick="exportCSV()">📊 Excel</button>
    </div>
</div>

<form method="GET" class="filter-row noprint">
    <div><label>From: </label><input type="date" name="from" value="{{ $from }}"></div>
    <div><label>To: </label><input type="date" name="to" value="{{ $to }}"></div>
    <div><button class="btn" type="submit">Filter</button><a href="{{ request()->url() }}" class="btn btn-secondary">Reset</a></div>
</form>

@php
    // Group by item name - same logic as daily_report.php
    $grouped = $sales->groupBy(fn($s) => $s->cylinderSize->size_name ?? 'Unknown');
    $export_data = [];
@endphp

<div class="filter-info">Showing <b>{{ $grouped->count() }} items</b> • <b>{{ $sales->count() }} transactions</b> from <b>{{ $from }}</b> to <b>{{ $to }}</b></div>

@if($sales->isEmpty())
    <p style="text-align:center;padding:40px;color:#666">No sales found for this period</p>
@else
    @php $grandTotal = 0; @endphp
    @foreach($grouped as $itemName => $items)
        @php
            $itemQty = $items->sum('quantity');
            $itemSubtotal = $items->sum('total_amount');
            $grandTotal += $itemSubtotal;
        @endphp
        <div class="item-block">
            <div class="item-header">{{ $itemName }}</div>
            <table class="item-table">
                <tr><th>Date</th><th>Time</th><th>Qty</th><th style="text-align:right">Total</th><th>Payment</th></tr>
                @foreach($items as $s)
                @php $export_data[] = ['item_name' => $itemName, 'sale_date' => $s->created_at, 'qty' => $s->quantity, 'price' => $s->total_amount / max($s->quantity,1), 'subtotal' => $s->total_amount, 'payment' => $s->payment_method]; @endphp
                <tr>
                    <td>{{ $s->created_at->format('d M Y') }}</td>
                    <td>{{ $s->created_at->format('h:i A') }}</td>
                    <td>{{ $s->quantity }}</td>
                    <td style="text-align:right">₦{{ number_format($s->total_amount,2) }}</td>
                    <td>{{ ucfirst($s->payment_method) }}</td>
                </tr>
                @endforeach
                <tr class="item-total"><td colspan="2">Total Qty: {{ $itemQty }}</td><td colspan="3" style="text-align:right">Subtotal: ₦{{ number_format($itemSubtotal,2) }}</td></tr>
            </table>
        </div>
    @endforeach

    <div class="gross-total">GRAND TOTAL: ₦{{ number_format($grandTotal,2) }}</div>
@endif

</div>

<script>
const reportData = @json($export_data);
function exportCSV(){
    let rows = [["Item Name","Date","Time","Qty","Price","Total"]];
    reportData.forEach(row => {
        let d = new Date(row.sale_date);
        rows.push([
            '"'+row.item_name+'"',
            d.toLocaleDateString('en-CA'),
            d.toLocaleTimeString('en-US',{hour:'2-digit',minute:'2-digit'}),
            row.qty,
            parseFloat(row.price).toFixed(2),
            parseFloat(row.subtotal).toFixed(2)
        ].join(","));
    });
    let link = document.createElement("a");
    link.href = "data:text/csv;charset=utf-8,[STRIPPED] + encodeURIComponent(rows.join("\n"));
    link.download = "Sales_Report_{{ $from }}_to_{{ $to }}.csv";
    link.click();
}
</script>
</body>
</html>