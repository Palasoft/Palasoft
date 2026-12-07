<?php
session_start();
if (!isset($_SESSION["User"]) || $_SESSION["User"] == null){
   header("location:user_login.php"); exit;
}
include 'connect_help.php';
$conn = OpenCon();

$tuser_raw = $_SESSION["User"];
$tuser = $conn->real_escape_string($tuser_raw);
$user_type = $_SESSION['user_type']?? '';
if(empty($user_type)){
    $resU = $conn->query("SELECT * FROM help_user WHERE username='$tuser' LIMIT 1");
    if($resU && $rowU = $resU->fetch_assoc()){
        $user_type = $rowU['user_type']?? $rowU['usertype']?? $rowU['role']?? '';
        $_SESSION['user_type'] = $user_type;
    }
}
// ADD Company_Rep HERE
$restricted_types = ['Assemply_Rep','Assembly_Rep','Oil_Serv_Rep','Ponticelli_Rep','Company_Rep'];
$is_restricted = false;
foreach($restricted_types as $rt){ if(strcasecmp($user_type,$rt)===0){ $is_restricted=true; break; } }

// FILTERS
$filter_start = $_GET['start_date']?? '';
$filter_end = $_GET['end_date']?? '';
$filter_month = $_GET['month']?? '';
$filter_ap = $_GET['ap']?? '';

$where = " WHERE 1=1 ";
if($is_restricted){
    if(strcasecmp($user_type,'Assembly_Rep')===0 || strcasecmp($user_type,'Assemply_Rep')===0){
        $where.= " AND ap IN ('Assembly_Rep','Assemply_Rep') ";
    } else {
        $where.= " AND ap = '".$conn->real_escape_string($user_type)."' ";
    }
} else {
    if($filter_ap){
        if($filter_ap=='Assembly_Rep'){
            $where.= " AND ap IN ('Assembly_Rep','Assemply_Rep') ";
        } else {
            $where.= " AND ap = '".$conn->real_escape_string($filter_ap)."' ";
        }
    }
}
if($filter_start && $filter_end){
    $where.= " AND call_date BETWEEN '".$conn->real_escape_string($filter_start)."' AND '".$conn->real_escape_string($filter_end)."' ";
} elseif($filter_start){
    $where.= " AND call_date >= '".$conn->real_escape_string($filter_start)."' ";
} elseif($filter_end){
    $where.= " AND call_date <= '".$conn->real_escape_string($filter_end)."' ";
}
if($filter_month){
    $where.= " AND DATE_FORMAT(call_date, '%Y-%m') = '".$conn->real_escape_string($filter_month)."' ";
}

$query = "SELECT *, CASE WHEN call_status!= 'Resolved' THEN DATEDIFF(CURDATE(), call_date) ELSE NULL END AS days_elapsed FROM tickets_register $where";
$result = $conn->query($query);
if(!$result) die("Query Error: ".$conn->error);
$total_tickets = $result->num_rows;

$resolved_tickets = $next_action_tickets = $open_tickets = 0;
$Community_tickets = $Enquiry_tickets = $Payment_tickets = $Supervisory_tickets = $Security_tickets = $Employee_tickets = $other_tickets = 0;

while ($row = $result->fetch_assoc()) {
    if ($row['call_status'] == 'Resolved') $resolved_tickets++;
    elseif ($row['call_status'] == 'Next_Action') $next_action_tickets++;
    else $open_tickets++;
    if (strpos($row['category'], 'Community')!== false) $Community_tickets++;
    elseif (strpos($row['category'], 'Enquiry')!== false) $Enquiry_tickets++;
    elseif (strpos($row['category'], 'Supervisory')!== false) $Supervisory_tickets++;
    elseif (strpos($row['category'], 'Payment')!== false) $Payment_tickets++;
    elseif (strpos($row['category'], 'Security')!== false) $Security_tickets++;
    elseif (strpos($row['category'], 'Dissatisfied_Employee')!== false) $Employee_tickets++;
    else $other_tickets++;
}

// AP COUNTS FOR INDEPENDENT LINKS - NOW 4
$apCounts = [];
$apList = ['Assembly_Rep','Oil_Serv_Rep','Ponticelli_Rep','Company_Rep'];
foreach($apList as $ap){
    if($ap=='Assembly_Rep'){
        $r = $conn->query("SELECT COUNT(*) as c FROM tickets_register WHERE ap IN ('Assembly_Rep','Assemply_Rep')");
    } else {
        $r = $conn->query("SELECT COUNT(*) as c FROM tickets_register WHERE ap='$ap'");
    }
    $apCounts[$ap] = $r? (int)$r->fetch_assoc()['c'] : 0;
}

// Monthly trend
$trendWhere = $where;
$trendQuery = "SELECT DATE_FORMAT(call_date, '%Y-%m') as ym, DATE_FORMAT(call_date, '%b %Y') as label,
 COUNT(*) as total,
 SUM(CASE WHEN call_status='Resolved' THEN 1 ELSE 0 END) as resolved,
 SUM(CASE WHEN call_status!='Resolved' THEN 1 ELSE 0 END) as open_cnt
 FROM tickets_register $trendWhere GROUP BY ym ORDER BY ym ASC LIMIT 12";
if(empty($filter_start) && empty($filter_end) && empty($filter_month) && empty($filter_ap)){
    if($is_restricted && (strcasecmp($user_type,'Assembly_Rep')===0 || strcasecmp($user_type,'Assemply_Rep')===0)){
        $apCondition = " AND ap IN ('Assembly_Rep','Assemply_Rep') ";
    } else {
        $apCondition = $is_restricted? " AND ap = '".$conn->real_escape_string($user_type)."' " : "";
    }
    $trendQuery = "SELECT DATE_FORMAT(call_date, '%Y-%m') as ym, DATE_FORMAT(call_date, '%b %Y') as label,
     COUNT(*) as total,
     SUM(CASE WHEN call_status='Resolved' THEN 1 ELSE 0 END) as resolved,
     SUM(CASE WHEN call_status!='Resolved' THEN 1 ELSE 0 END) as open_cnt
     FROM tickets_register WHERE call_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) $apCondition
     GROUP BY ym ORDER BY ym ASC";
}
$trendRes = $conn->query($trendQuery);
$trendLabels=[]; $trendTotal=[]; $trendResolved=[]; $trendOpen=[];
if($trendRes){ while($t=$trendRes->fetch_assoc()){ $trendLabels[]=$t['label']; $trendTotal[]=$t['total']; $trendResolved[]=$t['resolved']; $trendOpen[]=$t['open_cnt']; } }

if($is_restricted){
    if(strcasecmp($user_type,'Assembly_Rep')===0 || strcasecmp($user_type,'Assemply_Rep')===0){
        $monthWhere = "WHERE ap IN ('Assembly_Rep','Assemply_Rep')";
    } else {
        $monthWhere = "WHERE ap = '".$conn->real_escape_string($user_type)."'";
    }
} else {
    $monthWhere = "";
}
$monthListRes = $conn->query("SELECT DISTINCT DATE_FORMAT(call_date, '%Y-%m') as ym, DATE_FORMAT(call_date, '%M %Y') as label FROM tickets_register $monthWhere ORDER BY ym DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Incidents | Analytics</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>body{font-family:"Plus Jakarta Sans",sans-serif}.gradient-header{background:linear-gradient(135deg,#0f172a 0%,#1e3a5f 40%,#1d4ed8 70%,#3b82f6 100%)}.disabled-card{pointer-events:none;opacity:0.55;position:relative;background:#f8fafc!important}</style>
</head>
<body class="bg-slate-100 min-h-screen flex flex-col">
<header class="gradient-header text-white sticky top-0 z-30 shadow-lg">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex items-center justify-between h-16">
    <div class="flex items-center gap-3">
      <img src="images/facto1.png" alt="Facto Logo" class="h-11 w-11 object-contain rounded-xl bg-white p-1 border border-white/30 shadow-md" onerror="this.style.display='none'">
      <div><h1 class="font-extrabold text-[15px] leading-none">Incidents Portal</h1><p class="text-[11px] text-blue-200">Welcome, <?=htmlspecialchars($tuser_raw)?> - <?=htmlspecialchars($user_type)?> <?= $is_restricted? '(Restricted - Read Only)' : ''?></p></div>
    </div>
    <div class="flex items-center gap-2">
      <?php if($filter_ap):?><a href="?" class="px-3 py-2 bg-amber-300 text-slate-900 rounded-xl text-[11px] font-extrabold">Clear AP: <?=htmlspecialchars($filter_ap)?> ✕</a><?php endif;?>
      <a href="https://uniquevisionschool.com/periodic_report.php" class="hidden md:inline-flex px-4 py-2 bg-white/10 border border-white/20 text-xs font-bold rounded-xl hover:bg-white/20">Periodic Analysis</a>
      <a href="ubeta_log_out.php" class="px-3 py-2 text-xs font-bold rounded-xl bg-amber-300 text-slate-900"><i class="fa-solid fa-right-from-bracket mr-1"></i> Sign Out</a>
    </div>
  </div>
</header>
<main class="flex-1 max-w-7xl w-full mx-auto px-3 sm:px-6 lg:px-8 py-5 space-y-5">
<?php if($is_restricted):?>
<div class="bg-amber-100 border border-amber-300 text-amber-900 px-4 py-3 rounded-xl text-sm font-bold flex justify-between items-center">
  <span><i class="fa-solid fa-lock mr-2"></i> Restricted View: AP = <span class="bg-white px-2 py-0.5 rounded border"><?=htmlspecialchars($user_type)?></span> — Resolved & Categories are Read Only</span>
  <span class="text-[10px] bg-slate-900 text-white px-2 py-1 rounded-full">READ ONLY MODE</span>
</div>
<?php endif;?>
<section class="bg-white p-4 rounded-2xl shadow-sm border flex flex-col lg:flex-row gap-3 justify-between items-end lg:items-center">
  <form method="GET" class="flex flex-col sm:flex-row gap-3 w-full">
    <div class="flex-1"><label class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Month Filter</label>
      <select name="month" class="w-full bg-slate-50 border rounded-xl p-2.5 text-sm font-semibold">
        <option value="">All Months</option>
        <?php if($monthListRes) while($m = $monthListRes->fetch_assoc()):?><option value="<?=$m['ym']?>" <?=($filter_month==$m['ym'])?'selected':''?>><?=$m['label']?></option><?php endwhile;?>
      </select>
    </div>
    <div class="flex-1"><label class="text-[11px] font-bold text-slate-400 uppercase tracking-wider">Date Window</label>
      <div class="flex items-center bg-slate-50 border rounded-xl p-1.5 gap-1"><input type="date" name="start_date" value="<?=$filter_start?>" class="bg-transparent text-xs font-semibold text-center w-full outline-none"><span class="px-1 text-slate-400">-</span><input type="date" name="end_date" value="<?=$filter_end?>" class="bg-transparent text-xs font-semibold text-center w-full outline-none"></div>
    </div>
    <div class="flex gap-2"><button type="submit" class="px-5 py-2.5 bg-indigo-600 text-white rounded-xl text-xs font-bold hover:bg-indigo-700"><i class="fa-solid fa-filter mr-1"></i> Apply</button><a href="?" class="px-5 py-2.5 bg-slate-200 text-slate-700 rounded-xl text-xs font-bold">Clear</a></div>
  </form>
  <div class="text-[11px] bg-indigo-50 border border-indigo-100 px-3 py-2 rounded-xl font-bold text-indigo-700 whitespace-nowrap">Showing: <?=$total_tickets?> tickets <?= $filter_ap? " — ".htmlspecialchars($filter_ap) : ($is_restricted? "for $user_type" : "")?></div>
</section>

<section>
  <h2 class="text-[11px] font-extrabold uppercase tracking-widest text-slate-400 mb-3 flex items-center gap-2"><i class="fa-solid fa-chart-simple"></i> Status Summary</h2>
  <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    <div class="bg-white p-5 rounded-2xl border shadow-sm"><span class="text-[10px] font-extrabold bg-slate-900 text-white px-2 py-0.5 rounded">TOTAL</span><h3 class="text-3xl font-extrabold mt-3"><?=$total_tickets?></h3><p class="text-xs text-slate-500 mt-1">Total Tickets</p></div>
    <?php if($is_restricted):?>
    <div class="disabled-card p-5 rounded-2xl border border-emerald-200 shadow-sm" style="background:linear-gradient(135deg,#fff 0%,#f0fdf4 100%)"><span class="absolute top-2 right-2 bg-slate-900 text-white text-[9px] px-2 py-0.5 rounded-full"><i class="fa-solid fa-lock mr-1"></i>READ ONLY</span><span class="text-[10px] font-extrabold bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded">RESOLVED</span><h3 class="text-3xl font-extrabold mt-3 text-emerald-800"><?=$resolved_tickets?></h3><p class="text-xs text-slate-500 mt-1">Locked for reps</p></div>
    <?php else:?>
    <a href="list_incident_pull.php?month=<?=$filter_month?>&start_date=<?=$filter_start?>&end_date=<?=$filter_end?><?= $filter_ap?'&ap='.$filter_ap:''?>" class="bg-white p-5 rounded-2xl border border-emerald-200 shadow-sm hover:shadow-md transition block" style="background:linear-gradient(135deg,#fff 0%,#f0fdf4 100%)"><span class="text-[10px] font-extrabold bg-emerald-100 text-emerald-800 px-2 py-0.5 rounded">RESOLVED</span><h3 class="text-3xl font-extrabold mt-3 text-emerald-800"><?=$resolved_tickets?></h3><p class="text-xs text-slate-500 mt-1">View →</p></a>
    <?php endif;?>
    <a href="list_uresolved.php?month=<?=$filter_month?>&start_date=<?=$filter_start?>&end_date=<?=$filter_end?><?= $filter_ap?'&ap='.$filter_ap:''?>" class="bg-white p-5 rounded-2xl border border-rose-200 shadow-sm hover:shadow-md transition block" style="background:linear-gradient(135deg,#fff 0%,#fef2f2 100%)"><span class="text-[10px] font-extrabold bg-rose-100 text-rose-800 px-2 py-0.5 rounded">OPEN</span><h3 class="text-3xl font-extrabold mt-3 text-rose-800"><?=$open_tickets?></h3><p class="text-xs text-slate-500 mt-1">View →</p></a>
    <a href="list_pending.php?month=<?=$filter_month?>&start_date=<?=$filter_start?>&end_date=<?=$filter_end?><?= $filter_ap?'&ap='.$filter_ap:''?>" class="bg-white p-5 rounded-2xl border border-amber-200 shadow-sm hover:shadow-md transition block" style="background:linear-gradient(135deg,#fff 0%,#fef3c7 100%)"><span class="text-[10px] font-extrabold bg-amber-100 text-amber-800 px-2 py-0.5 rounded">PENDING</span><h3 class="text-3xl font-extrabold mt-3 text-amber-800"><?=$next_action_tickets?></h3><p class="text-xs text-slate-500 mt-1">View →</p></a>
  </div>
</section>

<?php if(!$is_restricted):?>
<section class="bg-slate-900 rounded-2xl p-4 border border-slate-800">
  <h2 class="text-[11px] font-extrabold uppercase tracking-widest text-slate-400 mb-3 flex items-center gap-2"><i class="fa-solid fa-diagram-project text-indigo-400"></i> AP ASSIGNED TICKETS <span class="bg-white/10 text-white px-2 py-0.5 rounded-full text-[9px]">INDEPENDENT - 4 CATEGORIES</span></h2>
  <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
    <a href="list_ap.php?ap=Assembly_Rep" class="bg-white p-4 rounded-xl flex justify-between items-center hover:bg-indigo-50 transition border-2 <?= $filter_ap=='Assembly_Rep'?'border-indigo-600': 'border-transparent'?>">
      <div><p class="text-[11px] font-extrabold text-slate-500">ASSEMBLY REP</p><h3 class="text-2xl font-extrabold"><?=$apCounts['Assembly_Rep']?></h3><p class="text-[10px] text-indigo-600 font-bold mt-1">View Assigned →</p></div>
      <div class="h-10 w-10 bg-indigo-100 text-indigo-600 rounded-xl flex items-center justify-center"><i class="fa-solid fa-screwdriver-wrench"></i></div>
    </a>
    <a href="list_ap.php?ap=Oil_Serv_Rep" class="bg-white p-4 rounded-xl flex justify-between items-center hover:bg-amber-50 transition border-2 <?= $filter_ap=='Oil_Serv_Rep'?'border-amber-500': 'border-transparent'?>">
      <div><p class="text-[11px] font-extrabold text-slate-500">OIL SERV REP</p><h3 class="text-2xl font-extrabold"><?=$apCounts['Oil_Serv_Rep']?></h3><p class="text-[10px] text-amber-600 font-bold mt-1">View Assigned →</p></div>
      <div class="h-10 w-10 bg-amber-100 text-amber-600 rounded-xl flex items-center justify-center"><i class="fa-solid fa-oil-can"></i></div>
    </a>
    <a href="list_ap.php?ap=Ponticelli_Rep" class="bg-white p-4 rounded-xl flex justify-between items-center hover:bg-emerald-50 transition border-2 <?= $filter_ap=='Ponticelli_Rep'?'border-emerald-500': 'border-transparent'?>">
      <div><p class="text-[11px] font-extrabold text-slate-500">PONTICELLI REP</p><h3 class="text-2xl font-extrabold"><?=$apCounts['Ponticelli_Rep']?></h3><p class="text-[10px] text-emerald-600 font-bold mt-1">View Assigned →</p></div>
      <div class="h-10 w-10 bg-emerald-100 text-emerald-600 rounded-xl flex items-center justify-center"><i class="fa-solid fa-helmet-safety"></i></div>
    </a>
    <a href="list_ap.php?ap=Company_Rep" class="bg-white p-4 rounded-xl flex justify-between items-center hover:bg-violet-50 transition border-2 <?= $filter_ap=='Company_Rep'?'border-violet-600': 'border-transparent'?>">
      <div><p class="text-[11px] font-extrabold text-slate-500">TOTAL ENERGIES REP</p><h3 class="text-2xl font-extrabold"><?=$apCounts['Company_Rep']?></h3><p class="text-[10px] text-violet-600 font-bold mt-1">View Assigned →</p></div>
      <div class="h-10 w-10 bg-violet-100 text-violet-600 rounded-xl flex items-center justify-center"><i class="fa-solid fa-building"></i></div>
    </a>
  </div>
  <p class="text-[10px] text-slate-500 mt-3">Clicking takes you to <code class="bg-white/10 text-slate-200 px-1 rounded">list_ap.php?ap=...</code> — independent page outside dashboard. Now 4 APs.</p>
</section>
<?php endif;?>

<section>
  <h2 class="text-[11px] font-extrabold uppercase tracking-widest text-slate-400 mb-3 flex items-center gap-2"><i class="fa-solid fa-layer-group"></i> Category Summary <?= $is_restricted? '<span class="bg-slate-900 text-white px-2 py-0.5 rounded-full ml-2 text-[10px]"><i class="fa-solid fa-lock"></i> READ ONLY FOR REPS</span>' : ''?></h2>
  <div class="grid grid-cols-2 lg:grid-cols-3 gap-4">
    <?php
    $cats = [
        ['label'=>'COMMUNITY','count'=>$Community_tickets,'link'=>'list_community.php','icon'=>'people-group','bg'=>'violet'],
        ['label'=>'PAYMENT','count'=>$Payment_tickets,'link'=>'list_payment.php','icon'=>'credit-card','bg'=>'emerald'],
        ['label'=>'ENQUIRY','count'=>$Enquiry_tickets,'link'=>'list_enquiry.php','icon'=>'circle-question','bg'=>'blue'],
        ['label'=>'SECURITY','count'=>$Security_tickets,'link'=>'list_security.php','icon'=>'shield-halved','bg'=>'rose'],
        ['label'=>'SUPERVISORY','count'=>$Supervisory_tickets,'link'=>'list_supervise.php','icon'=>'user-tie','bg'=>'amber'],
        ['label'=>'EMPLOYEE ISSUES','count'=>$Employee_tickets,'link'=>'list_employe.php','icon'=>'id-badge','bg'=>'slate'],
    ];
    foreach($cats as $c):
        if($is_restricted):
  ?>
        <div class="disabled-card p-4 rounded-2xl border flex justify-between items-center">
            <span class="absolute top-2 right-2 bg-slate-900 text-white text-[8px] px-1.5 py-0.5 rounded-full"><i class="fa-solid fa-lock"></i> READ ONLY</span>
            <div><p class="text-[11px] font-bold text-slate-400"><?=$c['label']?></p><h3 class="text-xl font-extrabold"><?=$c['count']?></h3><p class="text-[10px] text-slate-400">Locked</p></div>
            <div class="h-10 w-10 bg-<?=$c['bg']?>-100 rounded-xl flex items-center justify-center text-<?=$c['bg']?>-600"><i class="fa-solid fa-<?=$c['icon']?>"></i></div>
        </div>
    <?php else:?>
        <a href="<?=$c['link']?>" class="bg-white p-4 rounded-2xl border flex justify-between items-center hover:shadow"><div><p class="text-[11px] font-bold text-slate-400"><?=$c['label']?></p><h3 class="text-xl font-extrabold"><?=$c['count']?></h3></div><div class="h-10 w-10 bg-<?=$c['bg']?>-100 rounded-xl flex items-center justify-center text-<?=$c['bg']?>-600"><i class="fa-solid fa-<?=$c['icon']?>"></i></div></a>
    <?php endif; endforeach;?>
  </div>
</section>

<section class="grid grid-cols-1 lg:grid-cols-2 gap-5">
  <div class="bg-white p-5 rounded-2xl border shadow-sm"><h2 class="text-sm font-bold mb-1"><i class="fa-solid fa-chart-column text-indigo-500 mr-2"></i>Cumulative Analysis</h2><p class="text-xs text-slate-400 mb-4">Filtered results <?= $is_restricted? "for $user_type" : ""?></p><div class="min-h-[300px]"><canvas id="myChart"></canvas></div></div>
  <div class="bg-white p-5 rounded-2xl border shadow-sm"><h2 class="text-sm font-bold mb-1"><i class="fa-solid fa-chart-pie text-emerald-500 mr-2"></i>Status Distribution</h2><p class="text-xs text-slate-400 mb-4">Resolved vs Open vs Pending</p><div class="min-h-[300px] flex justify-center"><canvas id="statusDoughnut"></canvas></div></div>
  <div class="bg-white p-5 rounded-2xl border shadow-sm lg:col-span-2"><h2 class="text-sm font-bold mb-1"><i class="fa-solid fa-calendar-days text-indigo-600 mr-2"></i>Monthly Incident Trend</h2><p class="text-xs text-slate-400 mb-4">Total Created vs Resolved vs Open (Last 12 months)</p><div class="min-h-[340px]"><canvas id="trendChart"></canvas></div></div>
</section>
</main>
<script>
new Chart(document.getElementById('myChart'),{type:'bar',data:{labels:['Total','Resolved','Open','In Progress','Community','Payment','Enquiry','Employee','Supervisory','Security'],datasets:[{label:'Tickets',data:[<?=$total_tickets?>,<?=$resolved_tickets?>,<?=$open_tickets?>,<?=$next_action_tickets?>,<?=$Community_tickets?>,<?=$Payment_tickets?>,<?=$Enquiry_tickets?>,<?=$Employee_tickets?>,<?=$Supervisory_tickets?>,<?=$Security_tickets?>],backgroundColor:['#0f172a','#10b981','#ef4444','#f59e0b','#8b5cf6','#06b6d4','#3b82f6','#64748b','#d97706','#e11d48'],borderRadius:8}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{display:false}},scales:{y:{beginAtZero:true}}}});
new Chart(document.getElementById('statusDoughnut'),{type:'doughnut',data:{labels:['Resolved','Open','Pending'],datasets:[{data:[<?=$resolved_tickets?>,<?=$open_tickets?>,<?=$next_action_tickets?>],backgroundColor:['#10b981','#ef4444','#f59e0b']}]},options:{responsive:true,maintainAspectRatio:false,plugins:{legend:{position:'bottom'}}}});
new Chart(document.getElementById('trendChart'),{type:'line',data:{labels:<?=json_encode($trendLabels)?>,datasets:[{label:'Total Created',data:<?=json_encode($trendTotal)?>,borderColor:'#0f172a',backgroundColor:'#0f172a',tension:0.4},{label:'Resolved',data:<?=json_encode($trendResolved)?>,borderColor:'#10b981',backgroundColor:'rgba(16,185,129,0.1)',tension:0.4,fill:true},{label:'Still Open',data:<?=json_encode($trendOpen)?>,borderColor:'#ef4444',borderDash:[5,5],tension:0.4}]},options:{responsive:true,maintainAspectRatio:false,interaction:{mode:'index',intersect:false},scales:{y:{beginAtZero:true}}}});
</script>
</body>
</html>
<?php $conn->close();?>