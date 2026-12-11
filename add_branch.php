<?php
ini_set('display_errors',1);
error_reporting(E_ALL);
session_start();
if(!isset($_SESSION['user_id'])){ header("Location: clogin.php"); exit; }
if(($_SESSION['role']??'User')!=='Admin'){ header("Location: cindex.php"); exit; }
require_once 'connect_church.php';

$msg = ''; $msgType = '';

// --- FIX TABLE STRUCTURE - add missing columns safely ---
try{
  $cols = $pdo->query("SHOW COLUMNS FROM branches")->fetchAll(PDO::FETCH_COLUMN);
  if(!in_array('branch_type',$cols)) $pdo->exec("ALTER TABLE branches ADD COLUMN branch_type ENUM('Zone','Church') DEFAULT 'Church' AFTER parent_id");
  if(!in_array('zone_code',$cols)) $pdo->exec("ALTER TABLE branches ADD COLUMN zone_code VARCHAR(20) NULL AFTER branch_type");
  if(!in_array('address',$cols)) $pdo->exec("ALTER TABLE branches ADD COLUMN address VARCHAR(255) NULL AFTER zone_code");
  if(!in_array('pastor_name',$cols)) $pdo->exec("ALTER TABLE branches ADD COLUMN pastor_name VARCHAR(150) NULL AFTER address");
  if(!in_array('branch_code',$cols)) $pdo->exec("ALTER TABLE branches ADD COLUMN branch_code VARCHAR(20) NULL AFTER branch_name");
} catch(Exception $e){ $msg = "Migration error: ".$e->getMessage(); $msgType='error'; }

if(isset($_POST['save_branch'])){
  $name = trim($_POST['branch_name']);
  $type = $_POST['branch_type']?? 'Church';
  $parent =!empty($_POST['parent_id'])? intval($_POST['parent_id']) : NULL;
  $code = trim($_POST['zone_code']?? '');
  $branch_code = trim($_POST['branch_code']?? $code);
  $addr = trim($_POST['address']?? '');
  $pastor = trim($_POST['pastor_name']?? '');

  if($name){
    if($type==='Zone') $parent = NULL;

    try{
      $stmt = $pdo->prepare("INSERT INTO branches (branch_name, branch_code, branch_type, parent_id, zone_code, address, pastor_name) VALUES (?,?,?,?,?,?,?)");
      $stmt->execute([$name, $branch_code, $type, $parent, $code, $addr, $pastor]);
      $msg = "Branch '$name' created as $type"; $msgType = "success";
    } catch(PDOException $e){
      $msg = "DB Error: ".$e->getMessage(); $msgType="error";
    }
  } else {
    $msg = "Branch name required"; $msgType="error";
  }
}

if(isset($_GET['delete'])){
  try{
    $pdo->prepare("DELETE FROM branches WHERE id=?")->execute([intval($_GET['delete'])]);
  } catch(Exception $e){}
  header("Location: add_branch.php"); exit;
}

try{
  $zones = $pdo->query("SELECT * FROM branches WHERE branch_type='Zone' ORDER BY branch_name")->fetchAll();
  $allBranches = $pdo->query("SELECT b.*, p.branch_name as parent_name FROM branches b LEFT JOIN branches p ON b.parent_id = p.id ORDER BY b.branch_type DESC, b.branch_name")->fetchAll();
} catch(Exception $e){
  $zones=[]; $allBranches=[]; $msg="Load error: ".$e->getMessage(); $msgType='error';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Branch - GCM</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
<style>body{font-family:"Plus Jakarta Sans",sans-serif}</style>
</head>
<body class="bg-[#f6f7fb] min-h-screen">
<header class="bg-slate-900 text-white sticky top-0 z-20">
  <div class="max-w-7xl mx-auto px-6 h-[70px] flex items-center justify-between">
    <div class="flex items-center gap-3"><a href="cdashboard.php" class="w-9 h-9 bg-white/10 rounded-xl flex items-center justify-center"><i class="fa-solid fa-arrow-left"></i></a><h1 class="font-extrabold">Manage Branches</h1></div>
    <a href="cdashboard.php" class="px-4 py-2 bg-amber-300 text-slate-900 rounded-xl text-sm font-bold">Dashboard</a>
  </div>
</header>

<div class="max-w-7xl mx-auto px-6 py-6 grid grid-cols-1 lg:grid-cols-5 gap-6">
  <div class="lg:col-span-2">
    <div class="bg-white rounded-[20px] border shadow-sm p-6">
      <h2 class="font-extrabold text-[16px] mb-1">Create New</h2><p class="text-xs text-slate-400 mb-6">Zones = Branch One, Churches = church-1,2,3 under them</p>

      <?php if($msg):?><div class="mb-4 p-3 rounded-xl text-sm font-bold <?=$msgType=='success'?'bg-emerald-50 text-emerald-700 border border-emerald-200':'bg-rose-50 text-rose-700 border border-rose-200'?>"><?=htmlspecialchars($msg)?></div><?php endif;?>

      <form method="post" class="space-y-4">
        <div><label class="text-[11px] font-extrabold uppercase text-slate-500">Branch Type</label>
          <select name="branch_type" id="branch_type" onchange="toggleParent()" class="w-full mt-2 bg-slate-50 border rounded-xl p-3 text-sm font-semibold">
            <option value="Zone">Zone / Main Branch (e.g. Branch One)</option>
            <option value="Church" selected>Sub-Branch Church (e.g. church-1)</option>
          </select>
        </div>

        <div><label class="text-[11px] font-extrabold uppercase text-slate-500">Branch Name *</label>
          <input name="branch_name" required placeholder="e.g. church-1" class="w-full mt-2 bg-slate-50 border rounded-xl p-3 text-sm">
        </div>

        <div id="parentBox"><label class="text-[11px] font-extrabold uppercase text-slate-500">Parent Zone</label>
          <select name="parent_id" class="w-full mt-2 bg-slate-50 border rounded-xl p-3 text-sm">
            <option value="">-- Select Zone (required for Church) --</option>
            <?php foreach($zones as $z):?><option value="<?=$z['id']?>"><?=htmlspecialchars($z['branch_name'])?> (<?=htmlspecialchars($z['zone_code']?? $z['branch_code']?? '')?>)</option><?php endforeach;?>
          </select>
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div><label class="text-[11px] font-extrabold uppercase">Branch Code</label><input name="branch_code" placeholder="CH-001" class="w-full mt-2 bg-slate-50 border rounded-xl p-3 text-sm"></div>
          <div><label class="text-[11px] font-extrabold uppercase">Zone Code</label><input name="zone_code" placeholder="PH-ZONE" class="w-full mt-2 bg-slate-50 border rounded-xl p-3 text-sm"></div>
        </div>

        <div><label class="text-[11px] font-extrabold uppercase">Pastor Name</label><input name="pastor_name" placeholder="Pastor name" class="w-full mt-2 bg-slate-50 border rounded-xl p-3 text-sm"></div>
        <div><label class="text-[11px] font-extrabold uppercase">Address</label><input name="address" placeholder="Location" class="w-full mt-2 bg-slate-50 border rounded-xl p-3 text-sm"></div>

        <button name="save_branch" class="w-full py-3.5 bg-slate-900 text-white rounded-xl font-bold text-sm mt-2"><i class="fa-solid fa-plus mr-2"></i>Create Branch</button>
      </form>
    </div>
  </div>

  <div class="lg:col-span-3">
    <div class="bg-white rounded-[20px] border shadow-sm overflow-hidden">
      <div class="p-5 border-b flex justify-between items-center"><h3 class="font-extrabold">Branch Hierarchy</h3><span class="text-xs bg-slate-900 text-white px-3 py-1 rounded-full"><?=count($allBranches)?> total</span></div>
      <div class="p-4 space-y-3">
      <?php foreach($zones as $zone):
          $churches = array_filter($allBranches, fn($b)=> $b['parent_id']==$zone['id']);
    ?>
        <div class="border rounded-2xl overflow-hidden">
          <div class="bg-slate-900 text-white p-4 flex justify-between items-center">
            <div class="flex items-center gap-3"><div class="w-8 h-8 bg-amber-300 text-slate-900 rounded-lg flex items-center justify-center"><i class="fa-solid fa-layer-group"></i></div><div><p class="font-bold text-sm"><?=htmlspecialchars($zone['branch_name'])?></p><p class="text-[11px] text-slate-400"><?=htmlspecialchars($zone['zone_code']?? $zone['branch_code'])?> • <?=count($churches)?> churches</p></div></div>
            <a href="?delete=<?=$zone['id']?>" onclick="return confirm('Delete?')" class="w-8 h-8 bg-white/10 rounded-lg flex items-center justify-center"><i class="fa-solid fa-trash text-xs"></i></a>
          </div>
          <div class="bg-slate-50 p-2 space-y-2">
            <?php if(!$churches):?><p class="text-xs text-slate-400 p-3 text-center">No churches yet</p>
            <?php else: foreach($churches as $c):?>
              <div class="bg-white border rounded-xl p-3 flex justify-between items-center"><div><p class="font-bold text-sm"><?=htmlspecialchars($c['branch_name'])?></p><p class="text-[11px] text-slate-400"><?=htmlspecialchars($c['address']??'')?> • <?=htmlspecialchars($c['pastor_name']??'')?></p></div><a href="?delete=<?=$c['id']?>" class="text-rose-500 text-xs"><i class="fa-solid fa-xmark"></i></a></div>
            <?php endforeach; endif;?>
          </div>
        </div>
      <?php endforeach;?>

      <?php $orphans = array_filter($allBranches, fn($b)=> $b['branch_type']=='Church' &&!$b['parent_id']); if($orphans):?>
        <div class="border border-amber-200 rounded-2xl p-3 bg-amber-50"><p class="text-xs font-bold text-amber-700 mb-2">Unassigned Churches</p><?php foreach($orphans as $o):?><div class="bg-white border rounded-xl p-2 mb-2 flex justify-between text-sm"><span><?=htmlspecialchars($o['branch_name'])?></span><a href="?delete=<?=$o['id']?>" class="text-rose-500"><i class="fa-solid fa-trash"></i></a></div><?php endforeach;?></div>
      <?php endif;?>
      </div>
    </div>
  </div>
</div>

<script>
function toggleParent(){
  const type=document.getElementById('branch_type').value;
  document.getElementById('parentBox').style.display = type==='Zone'? 'none' : 'block';
}
toggleParent();
</script>
</body>
</html>