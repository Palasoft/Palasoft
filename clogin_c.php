<?php
session_start();
require_once 'connect_church.php';

$error='';
if($_SERVER['REQUEST_METHOD']=='POST'){
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $stmt = $pdo->prepare("SELECT * FROM church_users WHERE username=? LIMIT 1");
    $stmt->execute([$username]);
    $u = $stmt->fetch();
    if($u && password_verify($password, $u['password_hash'])){
        $_SESSION['user_id']=$u['id'];
        $_SESSION['full_name']=$u['full_name'];
        $_SESSION['username']=$u['username'];
        $_SESSION['role']=$u['role'];
        $_SESSION['branch_name']=$u['branch_name'];
        if($u['role']=='Admin'){
            header("Location: cdashboard.php");
        } else {
            header("Location: cindex.php");
        }
        exit;
    } else {
        $error="Invalid username or password";
    }
}
?>
<!DOCTYPE html>
<html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&display=swap" rel="stylesheet">
<style>body{font-family:"Plus Jakarta Sans",sans-serif}</style>
</head>
<body class="bg-slate-900 min-h-screen flex items-center justify-center p-3 sm:p-4">
<div class="bg-white rounded-[1.5rem] overflow-hidden w-full max-w-4xl shadow-2xl grid grid-cols-1 md:grid-cols-2">

  <!-- IMAGE SIDE -->
  <div class="relative bg-gradient-to-br from-indigo-900 via-indigo-800 to-indigo-600 p-6 sm:p-8 flex flex-col justify-between">
    <div>
      <!-- WIDE LOGO - reduced height, increased width -->
      <div class="w-full max-w-[280px] h-[56px] bg-white rounded-xl p-2 shadow-lg flex items-center justify-center overflow-hidden">
        <img src="church_images/heada.jpg" alt="Church Logo" class="w-full h-full object-contain" style="object-fit:contain;" onerror="this.src='https://via.placeholder.com/280x56?text=GCM+Logo'">
      </div>

      <h1 class="text-white font-extrabold text-2xl sm:text-3xl leading-tight mt-6">GO YE OVERCOMERS<br>Head Office</h1>
      <p class="text-indigo-200 text-xs sm:text-sm mt-2 font-semibold">Multi-Branch Reporting & Analytics Portal</p>
    </div>
    <div class="mt-8 hidden md:block">
      <!--<p class="text-[11px] text-indigo-300 leading-relaxed">Admin sees all branches, Users report only for their branch.<br>Secure • Fast • Mobile Friendly</p>-->
    </div>
    <div class="absolute bottom-0 right-0 w-32 h-32 bg-white/10 rounded-full blur-2xl"></div>
  </div>

  <!-- FORM SIDE -->
  <div class="p-6 sm:p-8 flex flex-col justify-center">
    <!--<h2 class="font-extrabold text-xl sm:text-2xl text-slate-900">Church Login</h2>-->
    <!--<p class="text-xs text-slate-500 mb-5 mt-1">Admin sees all, Users report only</p>-->

    <?php if($error):?><div class="bg-rose-50 border border-rose-200 text-rose-700 p-3 rounded-xl text-xs mb-4 font-semibold"><?=$error?></div><?php endif;?>

    <form method="POST" class="space-y-4">
      <div>
        <label class="text-[11px] font-bold uppercase text-slate-400">Username</label>
        <input name="username" required placeholder="e.g. admin" class="w-full mt-1 p-3.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:bg-white">
      </div>
      <div>
        <label class="text-[11px] font-bold uppercase text-slate-400">Password</label>
        <input name="password" type="password" required placeholder="••••••••" class="w-full mt-1 p-3.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:bg-white">
      </div>
      <button class="w-full py-3.5 bg-indigo-600 hover:bg-indigo-700 active:scale-[0.98] transition text-white rounded-xl font-bold text-sm shadow-lg shadow-indigo-200">Login to Portal</button>
    </form>

    <p class="text-[11px] text-slate-400 mt-5 text-center bg-slate-50 py-2 rounded-lg">Default admin: <b class="text-slate-600">admin / password</b></p>
  </div>

</div>
</body></html>