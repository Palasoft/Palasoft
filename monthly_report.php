<?php
require 'db2.php';
session_start();
if(!isset($_SESSION['user_id'])){ header("Location: nlogin.php"); exit; }

$month = $_GET['month'] ?? date('Y-m');
if(!preg_match('/^\d{4}-\d{2}$/', $month)){ $month = date('Y-m'); }
$start = $month. '-01 00:00:00';
$end = date('Y-m-t 23:59:59', strtotime($month. '-01'));
$month_label = date('F Y', strtotime($start));

// Stats
$gross_total = 0; $total_qty = 0; $total_transactions = 0;
$best_item = ''; $best_qty = 0;
$item_stats = []; // name => [qty, total]

$stmt = $conn->prepare("
    SELECT si.item_name, si.qty, si.price, si.subtotal as item_sub,
           s.sale_date, s.id as sale_id, s.subtotal, s.grand_total, s.total_amount
    FROM sales_items si
    JOIN sales s ON si.sale_id = s.id
    WHERE s.sale_date BETWEEN ? AND ?
    ORDER BY si.item_name, s.sale_date
");
$stmt->bind_param("ss", $start, $end);
$stmt->execute();
$res = $stmt->get_result();
$rows = $res->fetch_all(MYSQLI_ASSOC);

// Build stats for chart & cards
foreach($rows as $r){
    $name = $r['item_name'];
    if(!isset($item_stats[$name])) $item_stats[$name]=['qty'=>0,'total'=>0];
    $item_stats[$name]['qty'] += $r['qty'];
    $item_stats[$name]['total'] += $r['item_sub'];
    $total_qty += $r['qty'];
}
$gross_total = array_sum(array_column($rows, 'item_sub')); // use item level for breakdown
// For true revenue use sales table to avoid double count if you want grand_total:
$stmt2 = $conn->prepare("SELECT COUNT(DISTINCT id) as trans, SUM(CASE WHEN grand_total>0 THEN grand_total WHEN total_amount>0 THEN total_amount ELSE subtotal END) as rev FROM sales WHERE sale_date BETWEEN ? AND ?");
$stmt2->bind_param("ss", $start, $end);
$stmt2->execute();
$summary = $stmt2->get_result()->fetch_assoc();
$real_gross = $summary['rev'] ?? 0;
$total_transactions = $summary['trans'] ?? 0;

if(!empty($item_stats)){
    uasort($item_stats, fn($a,$b)=> $b['qty'] <=> $a['qty']);
    $best_item = array_key_first($item_stats);
    $best_qty = $item_stats[$best_item]['qty'];
}

$chart_labels = array_keys($item_stats);
$chart_qty = array_column($item_stats, 'qty');
$chart_revenue = array_column($item_stats, 'total');
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Monthly Report - <?php echo $month_label;?></title>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<style>
:root{--primary:#31C950;--dark:#0F172A;--light:#F8FAFC;--card:#fff}
*{box-sizing:border-box}body{font-family:'Poppins',sans-serif;background:var(--light);margin:0;color:var(--dark)}
.header{padding:18px 20px;background:linear-gradient(135deg,#31C950,#22A341);color:#fff;display:flex;justify-content:space-between;align-items:center}
.box{max-width:1100px;margin:20px auto;padding:0 15px}
.card{background:var(--card);border-radius:16px;padding:20px;box-shadow:0 6px 20px rgba(0,0,0,.06);border:1px solid #E2E8F0;margin-bottom:18px}
.stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:12px;margin:20px 0}
.stat{display:flex;gap:12px;align-items:center}
.stat-icon{width:48px;height:48px;border-radius:12px;display:grid;place-items:center;font-size:22px}
.btn{padding:9px 16px;background:var(--primary);color:#fff;border:none;border-radius:10px;cursor:pointer;text-decoration:none;font-weight:600;display:inline-flex;gap:6px;align-items:center}
.btn.dark{background:var(--dark)} .btn.outline{background:#fff;color:var(--dark);border:1px solid #E2E8F0}
.controls{display:flex;gap:10px;flex-wrap:wrap;align-items:center;justify-content:space-between}
input[type=month]{padding:9px 12px;border-radius:10px;border:1px solid #E2E8F0}
.chart-wrap{height:380px;position:relative}
.item-block{border:1px solid #E2E8F0;border-radius:12px;overflow:hidden;margin-bottom:16px}
.item-header{background:#F8FAFC;padding:12px 15px;font-weight:700;display:flex;justify-content:space-between}
.item-table{width:100%;border-collapse:collapse;font-size:14px}
.item-table th{background:#F1F5F9;padding:10px;text-align:left;font-size:12px;text-transform:uppercase;color:#64748B}
.item-table td{padding:10px;border-top:1px solid #F1F5F9}
.item-total{background:#E8FDF0;font-weight:700}
.gross{background:linear-gradient(135deg,#31C950,#22A341);color:#fff;font-weight:800;font-size:20px;text-align:right;padding:18px;border-radius:14px;margin-top:25px}
@media print{.no-print{display:none}.box{margin:0}body{background:#fff}}
</style>
</head>
<body>
<div class="header">
  <div><h2 style="margin:0;font-family:Montserrat">Monthly Report</h2><small><?php echo $month_label;?></small></div>
  <a href="fud_index.php" class="btn dark no-print"><i class="bi bi-house"></i> Dashboard</a>
</div>

<div class="box">
<div class="card no-print">
<div class="controls">
  <form method="get" style="display:flex;gap:8px;align-items:center">
    <input type="month" name="month" value="<?php echo $month;?>">
    <button class="btn"><i class="bi bi-funnel"></i> Filter</button>
    <a href="daily_report.php" class="btn outline"><i class="bi bi-calendar-day"></i> Daily</a>
  </form>
  <div style="display:flex;gap:8px">
    <button onclick="window.print()" class="btn outline"><i class="bi bi-printer"></i> Print</button>
    <button onclick="exportCSV()" class="btn outline"><i class="bi bi-download"></i> CSV</button>
  </div>
</div>
</div>

<?php if(empty($rows)): ?>
<div class="card" style="text-align:center;padding:40px"><i class="bi bi-inbox" style="font-size:40px;color:#CBD5E1"></i><p>No sales for <?php echo $month_label;?></p></div>
<?php else: ?>

<div class="stats">
  <div class="card stat"><div class="stat-icon" style="background:#E0F2FE;color:#0284C7"><i class="bi bi-cash-stack"></i></div><div><h3 style="margin:0">₦<?php echo number_format($real_gross);?></h3><small style="color:#64748B">Total Revenue</small></div></div>
  <div class="card stat"><div class="stat-icon" style="background:#E8FDF0;color:#16A34A"><i class="bi bi-box-seam"></i></div><div><h3 style="margin:0"><?php echo $total_qty;?></h3><small style="color:#64748B">Items Sold</small></div></div>
  <div class="card stat"><div class="stat-icon" style="background:#FEF3C7;color:#D97706"><i class="bi bi-receipt"></i></div><div><h3 style="margin:0"><?php echo $total_transactions;?></h3><small style="color:#64748B">Transactions</small></div></div>
  <div class="card stat"><div class="stat-icon" style="background:#F3E8FF;color:#9333EA"><i class="bi bi-trophy"></i></div><div><h3 style="margin:0"><?php echo htmlspecialchars($best_item);?></h3><small style="color:#64748B">Best Seller (<?php echo $best_qty;?>)</small></div></div>
</div>

<div class="card"><h4 style="margin:0 0 15px"><i class="bi bi-bar-chart"></i> Sales by Item</h4><div class="chart-wrap"><canvas id="salesChart"></canvas></div></div>

<div class="card"><h4 style="margin:0 0 15px"><i class="bi bi-pie-chart"></i> Quantity Breakdown</h4><div class="chart-wrap" style="height:320px"><canvas id="qtyChart"></canvas></div></div>

<?php
$current = '';
$iqty=0;$itotal=0;
foreach($rows as $row){
  if($current !== $row['item_name']){
    if($current!==''){ echo "<tr class='item-total'><td colspan='2'>Total Qty: $iqty</td><td colspan='3' style='text-align:right'>₦".number_format($itotal,2)."</td></tr></table></div>"; }
    $current=$row['item_name']; $iqty=0; $itotal=0;
    echo "<div class='item-block'><div class='item-header'><span>{$current}</span><span>{$item_stats[$current]['qty']} pcs | ₦".number_format($item_stats[$current]['total'],2)."</span></div><table class='item-table'><tr><th>Date</th><th>Time</th><th>Qty</th><th>Price</th><th>Total</th></tr>";
  }
  echo "<tr><td>".date('d M Y',strtotime($row['sale_date']))."</td><td>".date('h:i A',strtotime($row['sale_date']))."</td><td>{$row['qty']}</td><td>₦".number_format($row['price'],2)."</td><td>₦".number_format($row['item_sub'],2)."</td></tr>";
  $iqty+=$row['qty']; $itotal+=$row['item_sub'];
}
if($current!==''){ echo "<tr class='item-total'><td colspan='2'>Total Qty: $iqty</td><td colspan='3' style='text-align:right'>₦".number_format($itotal,2)."</td></tr></table></div>"; }
?>

<div class="gross">GROSS TOTAL REVENUE: ₦<?php echo number_format($real_gross,2);?> (<?php echo $total_transactions;?> sales)</div>
<?php endif; ?>
</div>

<script>
// Bar - Revenue
new Chart(document.getElementById('salesChart'),{
  type:'bar',
  data:{
    labels:<?php echo json_encode($chart_labels);?>,
    datasets:[{
      label:'Revenue ₦',
      data:<?php echo json_encode($chart_revenue);?>,
      backgroundColor:<?php echo json_encode(array_map(fn($i)=>'rgba(49,201,80,'.(0.6+$i*0.05).')', array_keys($chart_labels)));?>,
      borderColor:'#22A341',
      borderWidth:1,
      borderRadius:10,
      borderSkipped:false,
    }]
  },
  options:{
    responsive:true,maintainAspectRatio:false,
    plugins:{legend:{display:false},tooltip:{callbacks:{label:c=>' ₦'+c.parsed.y.toLocaleString()}}},
    scales:{y:{beginAtZero:true,ticks:{callback:v=>'₦'+v}},x:{grid:{display:false}}}
  }
});

// Doughnut - Qty
new Chart(document.getElementById('qtyChart'),{
  type:'doughnut',
  data:{
    labels:<?php echo json_encode($chart_labels);?>,
    datasets:[{data:<?php echo json_encode($chart_qty);?>,backgroundColor:['#31C950','#3B82F6','#F59E0B','#EF4444','#8B5CF6','#06B6D4','#84CC16','#F97316'],borderWidth:0}]
  },
  options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom'}}}
});

function exportCSV(){
  let csv="Item,Qty,Revenue\n";
  <?php foreach($item_stats as $name=>$d){ echo "csv+=\"".addslashes($name).",{$d['qty']},{$d['total']}\\n\";\n"; } ?>
  let blob=new Blob([csv],{type:'text/csv'}); let a=document.createElement('a'); a.href=URL.createObjectURL(blob); a.download="monthly-<?php echo $month;?>.csv"; a.click();
}
</script>
</body>
</html>