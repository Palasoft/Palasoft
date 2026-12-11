@extends('layouts.app')
@section('content')
<div style="max-width:800px;margin:0 auto;font-family:sans-serif">
<a href="{{ route('dashboard') }}">← Dashboard</a> | <a href="{{ route('reports.monthly') }}">📊 Report</a>
<h1>🔴 LIVE SALES <span style="font-size:13px;background:#dc3545;color:#fff;padding:5px 12px;border-radius:20px;vertical-align:middle">● LIVE</span></h1>
<!--<p style="color:#666;margin-top:-5px">Auto-updates every 5 seconds. No need to refresh.</p>-->

{{-- TOP STATS --}}
<div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:10px">
<div style="background:#fff;padding:15px;border-radius:12px;text-align:center;border:1px solid #ddd"><small style="color:#888">TODAY TOTAL</small><h2 id="todayTotal" style="margin:5px 0;color:#28a745">₦0</h2></div>
<div style="background:#fff;padding:15px;border-radius:12px;text-align:center;border:1px solid #ddd"><small style="color:#888">TODAY SALES</small><h2 id="todayCount" style="margin:5px 0">0</h2></div>
<div style="background:#fff;padding:15px;border-radius:12px;text-align:center;border:1px solid #ddd"><small style="color:#888">LAST UPDATE</small><h2 id="lastUpdate" style="margin:5px 0;font-size:15px">--:--:--</h2></div>
</div>

{{-- NEW SALE ALERT --}}
<div id="newAlert" style="display:none;background:#d4edda;border:1px solid #28a745;color:#155724;padding:12px;border-radius:10px;margin-top:15px;text-align:center;font-weight:bold">🎉 New Sale Just Came In!</div>

<div id="salesList" style="margin-top:15px"><p style="text-align:center;color:#888;padding:20px">Loading live sales...</p></div>

<div style="text-align:center;margin-top:15px">
<a href="{{ route('sales.index') }}" style="display:inline-block;background:#007bff;color:#fff;padding:13px 25px;border-radius:10px;text-decoration:none;font-weight:bold">🛒 + New Sale</a>
</div>
</div>

<script>
let lastId = 0;
let firstLoad = true;

function loadLive(){
  fetch("{{ route('sales.live-data') }}").then(r=>r.json()).then(d=>{
    document.getElementById('todayTotal').innerText = '₦' + Number(d.todayTotal || 0).toLocaleString();
    document.getElementById('todayCount').innerText = d.todayCount || 0;
    document.getElementById('lastUpdate').innerText = new Date().toLocaleTimeString();

    // New sale detection - show alert + flash
    if(!firstLoad && d.sales.length && d.sales[0].id != lastId){
        let alert = document.getElementById('newAlert');
        alert.style.display = 'block';
        alert.innerText = '🎉 New Sale: ' + (d.sales[0].size_name || '') + ' - ₦' + Number(d.sales[0].total_amount || 0).toLocaleString();
        setTimeout(()=>{ alert.style.display='none'; }, 5000);
        // Optional beep
        try{ new Audio('https://actions.google.com/sounds/v1/alarms/beep_short.ogg').play().catch(()=>{}); }catch(e){}
    }
    if(d.sales.length) lastId = d.sales[0].id;
    firstLoad = false;

    document.getElementById('salesList').innerHTML = d.sales.map(s=>{
        let isNew = s.id == lastId && !firstLoad ? 'border-left:5px solid #dc3545;' : 'border-left:5px solid #28a745;';
        let payColor = (s.payment_method === 'cash') ? '#28a745' : '#007bff';
        let payLabel = (s.payment_method || 'cash').toUpperCase();
        let qty = s.quantity || 1;
        let kg = s.weight_kg ? (Number(s.weight_kg) * qty) + 'kg' : '';
        let time = new Date(s.created_at).toLocaleTimeString([], {hour:'2-digit', minute:'2-digit'});
        let seller = s.sold_by ? ' • 👤 ' + s.sold_by : '';
        let customer = s.customer_name || 'Walk-in';

        return `
      <div style="background:#fff;padding:14px;border-radius:12px;margin-bottom:10px;display:flex;justify-content:space-between;align-items:center;gap:10px;border:1px solid #ddd;${isNew}">
        <div style="flex:1;min-width:0">
          <b style="font-size:16px">🧯 ${s.size_name || 'Gas Sale'} ${kg ? '<span style="color:#888;font-weight:normal;font-size:13px">('+kg+')</span>' : ''}</b><br>
          <small style="color:#666">${qty} x ₦${Number(s.unit_price || 0).toLocaleString()} • ${customer}${seller}</small><br>
          <small style="color:#999">🕒 ${time} • <span style="color:${payColor};font-weight:bold">${payLabel}</span></small>
        </div>
        <div style="text-align:right">
          <b style="color:#28a745;font-size:17px;white-space:nowrap">₦${Number(s.total_amount || 0).toLocaleString()}</b><br>
          <small style="color:#888">#${s.id}</small>
        </div>
      </div>`;
    }).join('') || '<div style="background:#fff;padding:30px;border-radius:12px;text-align:center;border:1px solid #ddd;color:#888">No sales yet today.<br><small>Sales go appear here as soon as attendant sell.</small></div>';
  }).catch(()=>{ document.getElementById('salesList').innerHTML = '<p style="text-align:center;color:#dc3545">Failed to load. Check internet / route.</p>'; });
}
loadLive(); setInterval(loadLive, 5000);
</script>
@endsection