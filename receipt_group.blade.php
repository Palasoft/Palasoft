<!DOCTYPE html>
<html>
<head>
<title>Receipt</title>
<meta name="viewport" content="width=device-width, initial-scale=1">
<style>
  *{box-sizing:border-box}
  body{
    font-family:'Courier New', monospace;
    margin:0;
    padding:0;
    background:#eee;
    display:flex;
    justify-content:center;
  }
  .receipt{
    width:80mm;
    max-width:80mm;
    padding:5mm 3mm;
    background:#fff;
    color:#000;
    text-align:center;
    font-size:13.5px;
    line-height:1.45;
  }
  h2{font-size:20px; margin:0 0 3px 0; letter-spacing:0.5px}
  h3{font-size:17px; margin:5px 0}
  p{margin:3px 0}
  hr{
    border:none;
    border-top:1px dashed #000;
    margin:7px 0;
  }
  table{width:100%; border-collapse:collapse; text-align:left; font-size:13.5px}
  table td{padding:2.5px 0; vertical-align:top}
  table td:last-child{text-align:right; white-space:nowrap}
  .small{font-size:11.5px; color:#000}
  .total{font-size:18px; font-weight:800}

  .no-print{
    padding:12px;
    display:flex;
    gap:8px;
    justify-content:center;
    position:fixed;
    bottom:0; left:0; right:0;
    background:#fff;
    border-top:1px solid #ddd;
    z-index:9999;
  }
  .no-print button{
    padding:12px 18px;
    background:#000; color:#fff;
    border:none; border-radius:8px;
    text-decoration:none;
    font-size:14px; cursor:pointer;
    font-family:inherit;
  }
  .no-print button.back{background:#eee; color:#000}

  @page{
    size: 80mm auto;
    margin: 0;
  }
  @media print{
    html, body{
      width:80mm;
      background:#fff;
      margin:0; padding:0;
    }
    body{display:block}
    .receipt{
      width:80mm;
      max-width:80mm;
      padding:3mm 3mm 5mm 3mm;
      margin:0;
      box-shadow:none;
    }
    .no-print{display:none !important}
  }
</style>
</head>
<body>

<div class="receipt">
  <h2>GasTrack_Pro</h2>
  <p>LPG Sales Receipt</p>
  <p>{{ $sales->first()->created_at->format('d M Y, h:i A') }}</p>
  <p>Receipt #: {{ str_pad($sales->first()->id, 5, '0', STR_PAD_LEFT) }}</p>

  @if($sales->first()->customer_name)
  <p>Customer: {{ $sales->first()->customer_name }}</p>
  @endif
  <p>Payment: {{ ucfirst($sales->first()->payment_method) }}</p>

  <hr>

  <table>
    @foreach($sales as $s)
    <tr>
      <td>{{ $s->cylinderSize->size_name }} x {{ $s->quantity }}</td>
      <td>₦{{ number_format($s->total_amount) }}</td>
    </tr>
    <tr>
      <td colspan="2" class="small">@ ₦{{ number_format($s->unit_price) }} each</td>
    </tr>
    @endforeach
  </table>

  <hr>

  <h3 class="total">TOTAL: ₦{{ number_format($grandTotal) }}</h3>

  <hr>
  <p>Thank you for your patronage!</p>
  <p><strong>*** GasTrack_Pro ***</strong></p>
  <p class="small">. . . . . . . . . . . . . . . . . . . . . . . .</p>
  <br>
</div>

<div class="no-print">
  <button type="button" onclick="window.print()">🖨️ PRINT</button>
  <button type="button" class="back" onclick="goToSales()">← Back to Sales</button>
</div>

<script>
  function goToSales(){
    // ✅ Force fresh sales page, no cached receipt
    window.location.replace("{{ route('sales.index') }}?t=" + Date.now());
  }

  // ✅ Auto-print ONCE only
  if(new URLSearchParams(window.location.search).get('autoprint') === '1'){
    window.onload = () => setTimeout(() => window.print(), 400);
  }

  // ❌ NO onafterprint here - make user click Back by hand
</script>

</body>
</html>