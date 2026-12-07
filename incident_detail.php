<?php
session_start();
include 'connect_help.php';
$conn = OpenCon();

if (isset($_POST['export_excel'])) {
    $sid = mysqli_real_escape_string($conn, $_POST['iid']);
    $sql = "SELECT * FROM tickets_register where cid= '$sid'";
    $result = mysqli_query($conn, $sql);

    header('Content-Type: application/vnd.ms-excel');
    header('Content-Disposition: attachment; filename="tickets_register_'. date('Y-m-d'). '.xls"');
    echo "CID\tName\tEmail\tPhone\tSubject\tPriority\tDate\tStatus\tdescription\n";
    while ($row = mysqli_fetch_assoc($result)) {
      echo $row['cid']. "\t\"". $row['fname']. ' '. $row['lname']. "\"\t\"". $row['email']. "\"\t\"". $row['phone_number']. "\"\t\"". $row['subject']. "\"\t\"". $row['priority']. "\"\t\"". $row['call_date']. "\"\t\"". $row['call_status']. "\"\t\"". str_replace("\n", " ", $row['description']). "\"\n";
    }
    exit;
}
if(isset($_GET['id'])) {
 $soma = mysqli_real_escape_string($conn, $_GET['id']);
 $query ="select * from tickets_register where cid='$soma'";
 $result= mysqli_query($conn,$query);
 $customa = mysqli_fetch_assoc($result);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Incident #<?=htmlspecialchars($customa['cid']??'')?> | Details</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>body{font-family:"Plus Jakarta Sans",sans-serif} @media print{.no-print{display:none!important}}</style>
</head>
<body class="bg-[#f6f7fb] min-h-screen">
<!-- Header -->
<div class="bg-white border-b sticky top-0 z-20 no-print">
  <div class="max-w-6xl mx-auto px-6 h-[70px] flex items-center justify-between">
    <div class="flex items-center gap-3">
      <img src="images/facto1.png" class="w-10 h-10 object-contain bg-white rounded-lg border p-1">
      <div>
        <h1 class="font-extrabold text-[15px] leading-none">FACTO HELP DESK</h1>
        <p class="text-[11px] text-slate-400 font-bold uppercase tracking-widest">Incident Details Portal</p>
      </div>
    </div>
    <div class="flex items-center gap-2">
      <a href="list_incidents.php" class="px-4 py-2 bg-slate-900 text-white rounded-xl text-sm font-bold hover:bg-black"><i class="fa-solid fa-arrow-left mr-2"></i>Back to List</a>
      <button id="btnPrint" class="px-4 py-2 bg-white border rounded-xl text-sm font-bold hover:bg-slate-50"><i class="fa-solid fa-print mr-2"></i>Print</button>
    </div>
  </div>
</div>

<div class="max-w-6xl mx-auto px-4 sm:px-6 py-6 space-y-6">
<?php if(empty($customa)):?>
  <div class="bg-white p-20 rounded-[24px] text-center shadow-sm border">
    <i class="fa-solid fa-triangle-exclamation text-4xl text-amber-400"></i>
    <p class="mt-4 font-bold">Incident ID not found</p>
  </div>
<?php else:
  $status = strtolower($customa['call_status']);
  $statusColor = $status=='open'?'bg-emerald-100 text-emerald-700 border-emerald-200':($status=='closed'?'bg-slate-100 text-slate-600':'bg-amber-100 text-amber-700');
  $priority = strtolower($customa['priority']);
  $priColor = $priority=='high'?'bg-rose-100 text-rose-700 border-rose-200':($priority=='low'?'bg-blue-100 text-blue-700':'bg-orange-100 text-orange-700');
?>
  <!-- Top Card -->
  <div class="bg-gradient-to-br from-slate-900 to-indigo-700 text-white rounded-[24px] p-6 sm:p-8 shadow-lg relative overflow-hidden">
    <div class="absolute -right-20 -top-20 w-64 h-64 bg-white/10 rounded-full blur-2xl"></div>
    <div class="flex flex-col sm:flex-row justify-between gap-4 relative z-10">
      <div>
        <div class="flex items-center gap-3">
          <span class="bg-white/15 border border-white/20 px-3 py-1 rounded-full text-[11px] font-bold tracking-widest">CID #<?=htmlspecialchars($customa['cid'])?></span>
          <span class="px-3 py-1 rounded-full text-[11px] font-extrabold border <?=$statusColor?>"><?=htmlspecialchars($customa['call_status'])?></span>
          <span class="px-3 py-1 rounded-full text-[11px] font-extrabold border <?=$priColor?>"><?=strtoupper(htmlspecialchars($customa['priority']))?> PRIORITY</span>
        </div>
        <h2 class="text-[28px] font-extrabold mt-4 leading-tight"><?=htmlspecialchars($customa['subject'])?></h2>
        <p class="text-indigo-200 text-sm mt-1"><i class="fa-regular fa-clock mr-1"></i> Logged on <?=date('d M Y, h:i A', strtotime($customa['call_date'].' '.$customa['call_time']))?> • Category: <?=htmlspecialchars($customa['category'])?></p>
      </div>
      <div class="flex gap-2 no-print">
        <form method="post"><input type="hidden" name="iid" value="<?=htmlspecialchars($customa['cid'])?>"><button name="export_excel" class="px-4 py-2.5 bg-white text-slate-900 rounded-xl text-sm font-bold hover:bg-amber-300"><i class="fa-solid fa-file-excel mr-2"></i>Excel</button></form>
      </div>
    </div>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <!-- Caller Info -->
    <div class="bg-white rounded-[20px] border shadow-sm p-6">
      <h3 class="text-[12px] font-extrabold uppercase tracking-widest text-slate-400 mb-4"><i class="fa-solid fa-user mr-2"></i>Caller Information</h3>
      <div class="flex items-center gap-4 mb-6">
        <div class="w-14 h-14 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-xl font-extrabold"><?=strtoupper(substr($customa['fname'],0,1).substr($customa['lname'],0,1))?></div>
        <div><p class="font-bold text-[15px]"><?=htmlspecialchars($customa['fname'].' '.$customa['lname'])?></p><p class="text-xs text-slate-500"><?=htmlspecialchars($customa['email'])?></p></div>
      </div>
      <div class="space-y-3 text-sm">
        <div class="flex justify-between py-2 border-b border-slate-50"><span class="text-slate-400">Phone</span><span class="font-semibold"><?=htmlspecialchars($customa['phone_number'])?></span></div>
        <div class="flex justify-between py-2 border-b border-slate-50"><span class="text-slate-400">Email</span><span class="font-semibold truncate max-w-[160px]"><?=htmlspecialchars($customa['email'])?></span></div>
        <div class="flex justify-between py-2 border-b border-slate-50"><span class="text-slate-400">Gender</span><span class="font-semibold"><?=htmlspecialchars($customa['genda'])?></span></div>
        <div class="flex justify-between py-2"><span class="text-slate-400">Call Time</span><span class="font-semibold"><?=htmlspecialchars($customa['call_time'])?></span></div>
      </div>
    </div>

    <!-- Main Details -->
    <div class="lg:col-span-2 bg-white rounded-[20px] border shadow-sm p-6">
      <h3 class="text-[12px] font-extrabold uppercase tracking-widest text-slate-400 mb-4"><i class="fa-solid fa-circle-info mr-2"></i>Incident Breakdown</h3>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div class="bg-slate-50 rounded-2xl p-4 border"><p class="text-[11px] font-bold text-slate-400 uppercase">Subject</p><p class="font-bold mt-1"><?=htmlspecialchars($customa['subject'])?></p></div>
        <div class="bg-slate-50 rounded-2xl p-4 border"><p class="text-[11px] font-bold text-slate-400 uppercase">Category / Priority</p><p class="font-bold mt-1"><?=htmlspecialchars($customa['category'])?> • <span class="<?=$priority=='high'?'text-rose-600':''?>"><?=htmlspecialchars($customa['priority'])?></span></p></div>
        <div class="bg-slate-50 rounded-2xl p-4 border sm:col-span-2"><p class="text-[11px] font-bold text-slate-400 uppercase">Description</p><p class="font-medium mt-2 leading-relaxed text-slate-700"><?=nl2br(htmlspecialchars($customa['description']))?></p></div>
        <div class="bg-amber-50 rounded-2xl p-4 border border-amber-200 sm:col-span-2"><p class="text-[11px] font-bold text-amber-600 uppercase"><i class="fa-solid fa-user-check mr-1"></i>Action Party</p><p class="font-medium mt-2 text-slate-800"><?= $customa['additional_comments']? nl2br(htmlspecialchars($customa['additional_comments'])) : '<span class="text-slate-400">No Action Party assigned</span>'?></p></div>
        <div class="flex gap-3 sm:col-span-2 mt-2">
          <div class="flex-1 bg-slate-900 text-white rounded-xl p-4"><p class="text-[11px] text-slate-300 uppercase">Call Date</p><p class="font-bold"><?=date('l, d M Y', strtotime($customa['call_date']))?></p></div>
          <div class="flex-1 bg-white border rounded-xl p-4"><p class="text-[11px] text-slate-400 uppercase">Status</p><p class="font-bold"><?=htmlspecialchars($customa['call_status'])?></p></div>
        </div>
      </div>
    </div>
  </div>
<?php endif;?>
</div>

<script>
document.getElementById('btnPrint')?.addEventListener('click',()=>window.print());
</script>
</body>
</html>