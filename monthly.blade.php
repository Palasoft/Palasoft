@extends('layouts.app')
@section('content')
<div style="max-width:1100px;margin:0 auto;font-family:sans-serif;padding:10px">
<a href="{{ route('dashboard') }}">← Dashboard</a> | <a href="{{ route('sales.live') }}">🔴 Live Sales</a>

<div style="display:flex;flex-wrap:wrap;gap:10px;align-items:end;justify-content:space-between">
  <div>
    <h1 style="margin-bottom:2px">📈 Monthly Report</h1>
    <p style="color:#666;margin:0">Sales analysis for <b id="monthTitle">{{ now()->format('F Y') }}</b></p>
  </div>
  {{-- ✅ MONTH PICKER - default = present month --}}
  <div style="background:#fff;border:1px solid #ddd;padding:10px 12px;border-radius:12px">
    <label style="font-size:12px;color:#666">Select Month</label><br>
    <input type="month" id="monthPicker" value="{{ now()->format('Y-m') }}" style="padding:8px;border:1px solid #ddd;border-radius:8px;font-size:15px">
    <button onclick="loadReport()" style="padding:8px 14px;background:#007bff;color:#fff;border:none;border-radius:8px;margin-left:5px;cursor:pointer">Show</button>
    <button onclick="resetMonth()" style="padding:8px 12px;background:#f1f1f1;border:1px solid #ddd;border-radius:8px;margin-left:3px;cursor:pointer">This Month</button>
  </div>
</div>

{{-- ANALYSIS CARDS --}}
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin:20px 0">
  <div style="background:#fff;border:1px solid #ddd;padding:16px;border-radius:12px;text-align:center"><small id="labelThisMonth">THIS MONTH</small><h2 id="cardThisMonth" style="margin:5px 0;color:#007bff">₦0</h2><p id="cardThisMonthCount" style="margin:0;color:#666">0 sales</p></div>
  <div style="background:#fff;border:1px solid #ddd;padding:16px;border-radius:12px;text-align:center"><small>PREVIOUS MONTH</small><h2 id="cardLastMonth" style="margin:5px 0">₦0</h2></div>
  <div style="background:#fff;border:1px solid #ddd;padding:16px;border-radius:12px;text-align:center"><small>TODAY</small><h2 id="cardToday" style="margin:5px 0;color:#28a745">₦0</h2><p id="cardTodayCount" style="margin:0;color:#666">0 sales</p></div>
  <div style="background:#fff;border:1px solid #ddd;padding:16px;border-radius:12px;text-align:center"><small>TODAY QTY</small><h2 id="cardTodayQty" style="margin:5px 0">0</h2><p style="margin:0;color:#666">cylinders</p></div>
</div>

{{-- CHARTS --}}
<div style="display:grid;grid-template-columns:1fr 1fr;gap:15px">
  <div style="background:#fff;border:1px solid #ddd;padding:18px;border-radius:12px"><h3>Monthly Revenue (Bar)</h3><canvas id="barChart"></canvas></div>
  <div style="background:#fff;border:1px solid #ddd;padding:18px;border-radius:12px"><h3 id="lineTitle">Daily Sales Trend</h3><canvas id="lineChart"></canvas></div>
  <div style="background:#fff;border:1px solid #ddd;padding:18px;border-radius:12px"><h3>By Payment</h3><canvas id="payChart"></canvas><p id="payEmpty" style="display:none;color:#888;text-align:center">No payment data for this month</p></div>
  <div style="background:#fff;border:1px solid #ddd;padding:18px;border-radius:12px"><h3>By Size (Selected Month)</h3><canvas id="sizeChart"></canvas><p id="sizeEmpty" style="display:none;color:#888;text-align:center">No size data for this month</p></div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
let charts = {};
function destroyCharts(){ Object.values(charts).forEach(c=>{ try{c.destroy()}catch(e){} }); charts={}; }

function loadReport(){
  let month = document.getElementById('monthPicker').value || "{{ now()->format('Y-m') }}";
  // Keep URL in sync so you fit refresh / share link: ?month=2026-11
  let url = new URL(window.location.href);
  url.searchParams.set('month', month);
  window.history.replaceState({}, '', url);

  fetch("{{ route('reports.data') }}?month=" + month)
  .then(r=>r.json())
  .then(d=>{
    console.log(d);
    destroyCharts();

    document.getElementById('monthTitle').innerText = d.selected_label;
    document.getElementById('lineTitle').innerText = 'Daily Sales Trend - ' + d.selected_label;
    document.getElementById('labelThisMonth').innerText = d.selected_label.toUpperCase();

    document.getElementById('cardThisMonth').innerText = '₦' + Number(d.thisMonth || 0).toLocaleString();
    document.getElementById('cardThisMonthCount').innerText = (d.thisMonthCount || 0) + ' sales';
    document.getElementById('cardLastMonth').innerText = '₦' + Number(d.lastMonth || 0).toLocaleString();
    document.getElementById('cardToday').innerText = '₦' + Number(d.today || 0).toLocaleString();
    document.getElementById('cardTodayCount').innerText = (d.todayCount || 0) + ' sales';
    document.getElementById('cardTodayQty').innerText = (d.todayQty || 0);

    charts.bar = new Chart(document.getElementById('barChart'), {
      type:'bar',
      data:{ labels:d.monthly_labels, datasets:[{ label:'Revenue ₦', data:d.monthly_totals, backgroundColor:'#007bff', borderRadius:10, borderSkipped:false, barThickness:42, maxBarThickness:50 }] },
      options:{ responsive:true, scales:{ y:{beginAtZero:true, grid:{color:'#f0f0f0'}}, x:{grid:{display:false}} }, plugins:{ legend:{display:false} } }
    });

    charts.line = new Chart(document.getElementById('lineChart'), {
      type:'line',
      data:{ labels:d.daily_labels, datasets:[{label:'Sales per Day', data:d.daily_counts, borderColor:'#28a745', backgroundColor:'rgba(40,167,69,0.1)', fill:true, tension:0.4, borderWidth:3, pointRadius:4, pointBackgroundColor:'#28a745'}] },
      options:{responsive:true, scales:{y:{beginAtZero:true, grid:{color:'#f0f0f0'}, ticks:{stepSize:1}}, x:{grid:{display:false}, title:{display:true, text:'Day of Month'}}}}
    });

    document.getElementById('payEmpty').style.display='none';
    if(d.payment_labels && d.payment_labels.length){
      charts.pay = new Chart(document.getElementById('payChart'), {type:'doughnut', data:{labels:d.payment_labels, datasets:[{data:d.payment_totals, backgroundColor:['#28a745','#007bff','#ffc107','#dc3545'], borderWidth:0, borderRadius:6}]}, options:{cutout:'65%'}});
    } else { document.getElementById('payEmpty').style.display='block'; }

    document.getElementById('sizeEmpty').style.display='none';
    if(d.size_labels && d.size_labels.length){
      charts.size = new Chart(document.getElementById('sizeChart'), {type:'doughnut', data:{labels:d.size_labels, datasets:[{data:d.size_totals, backgroundColor:['#007bff','#fd7e14','#6f42c1','#28a745'], borderWidth:0, borderRadius:6}]}, options:{cutout:'65%'}});
    } else { document.getElementById('sizeEmpty').style.display='block'; }
  })
  .catch(e=>{ console.log(e); alert('Failed to load report data'); });
}

function resetMonth(){
  document.getElementById('monthPicker').value = "{{ now()->format('Y-m') }}";
  loadReport();
}

// ✅ On load: if URL get ?month=... use am, else default present month
(function(){
  let params = new URLSearchParams(window.location.search);
  if(params.get('month')){ document.getElementById('monthPicker').value = params.get('month'); }
  loadReport();
})();

// Auto reload when picker change
document.getElementById('monthPicker').addEventListener('change', loadReport);
</script>
@endsection