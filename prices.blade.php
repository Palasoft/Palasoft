<!DOCTYPE html>
<html>
<head><title>Manage Prices</title><meta name="viewport" content="width=device-width, initial-scale=1">
<style>
body{font-family:Arial;background:#f4f4f4;padding:15px;margin:0;box-sizing:border-box}
.card{background:#fff;padding:20px;border-radius:10px;max-width:650px;margin:auto;box-sizing:border-box}
.table-wrap{overflow-x:auto;-webkit-overflow-scrolling:touch;margin:0 -5px;padding:0 5px}
table{width:100%;border-collapse:collapse;min-width:520px}
td,th{padding:10px;border-bottom:1px solid #ddd;font-size:14px}
input[type=number]{width:100%;padding:10px;border:1px solid #ccc;border-radius:6px;box-sizing:border-box;font-size:16px}
input[type=checkbox]{width:22px;height:22px;cursor:pointer;accent-color:#e65100}
button{width:100%;padding:15px;background:#e65100;color:#fff;border:none;border-radius:8px;font-size:16px;margin-top:15px;cursor:pointer}
a{color:#e65100;font-weight:bold;text-decoration:none}
.calc-box{background:#fff3e0;padding:15px;border-radius:8px;margin:15px 0}
.calc-box h3{margin:0 0 10px}
.calc-row{display:flex;gap:10px;margin-top:8px}
.calc-row label{flex:1;font-size:13px;font-weight:bold}
.calc-row input{margin-top:3px}
/* MOBILE FIX */
@media(max-width:600px){
  body{padding:8px}
  .card{padding:14px}
  .calc-row{flex-direction:column;gap:8px}
  h1{font-size:22px}
}
</style>
</head>
<body>
<div class="card">
<a href="{{ route('dashboard') }}">← Back to Dashboard</a>
<h1>💰 Manage Prices</h1>
@if(session('success'))<p style="background:#e8f5e9;padding:10px;border-radius:6px">{{ session('success') }}</p>@endif

<div class="calc-box">
<h3>⚡ Quick Set by 1kg Price</h3>
<p style="font-size:13px;color:#666;margin:0">Type price for 1kg, all sizes will auto update for that category. E.g 1kg = ₦1,850 → 12.5kg = ₦23,125</p>
<div class="calc-row">
  <label>1kg - Regular (₦)<input type="number" id="perKg1" placeholder="e.g. 1850" oninput="applyPerKg(1)"></label>
  <label>1kg - Distributor (₦)<input type="number" id="perKg2" placeholder="e.g. 1750" oninput="applyPerKg(2)"></label>
  <label>1kg - Special (₦)<input type="number" id="perKg3" placeholder="e.g. 1650" oninput="applyPerKg(3)"></label>
</div>
<p style="font-size:12px;color:#888;margin:8px 0 0">You can also edit any size manually</p>
</div>

<form method="POST" action="{{ route('prices.update') }}">
@csrf
<div class="table-wrap">
<table>
<tr><th>Size</th><th>Regular (₦)</th><th>Distributor (₦)</th><th>Special (₦)</th><th>Active?</th></tr>
@foreach($sizes as $s)
<tr>
<td><b>{{ $s->size_name }}</b><br><small style="color:#999">{{ $s->weight_kg }}kg</small></td>
<td><input type="number" class="p1" data-weight="{{ $s->weight_kg }}" name="prices[{{ $s->id }}]" value="{{ $s->price }}" required></td>
<td><input type="number" class="p2" data-weight="{{ $s->weight_kg }}" name="prices2[{{ $s->id }}]" value="{{ $s->price_2 ?? $s->price }}"></td>
<td><input type="number" class="p3" data-weight="{{ $s->weight_kg }}" name="prices3[{{ $s->id }}]" value="{{ $s->price_3 ?? $s->price }}"></td>
<td style="text-align:center"><input type="checkbox" name="active[{{ $s->id }}]" {{ $s->is_active ? 'checked' : '' }}></td>
</tr>
@endforeach
</table>
</div>
<button type="submit">✅ SAVE ALL PRICES</button>
</form>
<p style="font-size:13px;color:#666">Tip: Uncheck Active if that size is not available, it will display on sales page.</p>
</div>

<script>
function applyPerKg(cat){
  let perKg = parseFloat(document.getElementById('perKg'+cat).value || 0);
  if(!perKg) return;
  let inputs = document.querySelectorAll('.p'+cat);
  inputs.forEach(function(inp){
    let w = parseFloat(inp.getAttribute('data-weight') || 0);
    inp.value = Math.round(perKg * w);
  });
}
</script>
</body>
</html>