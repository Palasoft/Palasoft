<?php
session_start();
include 'connect_help.php';
$conn = OpenCon();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
  $username = $_POST['uname'];
  $password = $_POST['pword'];

  $sql = "SELECT * FROM help_user WHERE username =?";
  $stmt = mysqli_prepare($conn, $sql);
  mysqli_stmt_bind_param($stmt, 's', $username);
  mysqli_stmt_execute($stmt);
  $result = mysqli_stmt_get_result($stmt);

  if (mysqli_num_rows($result) > 0) {
    $user = mysqli_fetch_assoc($result);

    if (password_verify($password, $user['password'])) {
      if ($user['user_type'] == 'Supper') {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['User'] = $username;
        header('Location: help_admin.php');
        exit;
      } else {
        header('Location: admin_login.php?error='.urlencode('You are not authorized to access this page! Admin only.'));
        exit;
      }
    } else {
      header('Location: admin_login.php?error='.urlencode('Invalid password!'));
      exit;
    }
  } else {
    header('Location: admin_login.php?error='.urlencode('User not found!'));
    exit;
  }
}
?>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin | Login Portal</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@500;700;800&display=swap" rel="stylesheet">
<style>body{font-family:"Plus Jakarta Sans",sans-serif} @keyframes scaleIn{from{transform:scale(.9);opacity:0}to{transform:scale(1);opacity:1}}</style>
</head>
<body class="bg-[#f6f7fb] min-h-screen flex items-center justify-center p-4 relative overflow-hidden">

<div class="absolute -top-32 -left-32 w-[400px] h-[400px] bg-indigo-300 rounded-full blur-[100px] opacity-30"></div>
<div class="absolute -bottom-32 -right-32 w-[400px] h-[400px] bg-rose-200 rounded-full blur-[100px] opacity-30"></div>

<?php if(isset($_GET['error']) &&!empty($_GET['error'])):?>
<div id="msgBox" class="fixed inset-0 bg-black/40 backdrop-blur-sm flex items-center justify-center z-50 p-4">
  <div class="bg-white rounded-2xl shadow-2xl p-6 max-w-sm w-full text-center animate-[scaleIn_.2s_ease]">
    <div class="h-14 w-14 bg-rose-100 text-rose-600 rounded-full flex items-center justify-center mx-auto mb-3 text-2xl">
      <i class="fa-solid fa-shield-xmark"></i>
    </div>
    <h3 class="font-extrabold text-[18px] text-slate-900">Access Denied</h3>
    <p class="text-[13px] text-slate-500 mt-1 leading-relaxed"><?=htmlspecialchars($_GET['error'])?></p>
    <button onclick="document.getElementById('msgBox').style.display='none'" class="mt-5 w-full px-5 py-3 bg-slate-900 text-white rounded-xl font-bold text-sm hover:bg-black transition">
      OK - Try Again
    </button>
  </div>
</div>
<?php endif;?>

<div class="w-full max-w-[900px] bg-white rounded-[24px] shadow-[0_20px_60px_rgba(0,0,0,0.08)] border border-slate-100 overflow-hidden flex flex-col md:flex-row">

  <div class="md:w-[48%] bg-gradient-to-br from-slate-900 via-indigo-900 to-indigo-700 p-8 flex flex-col justify-between relative">
    <div>
      <div class="h-10 w-10 bg-white rounded-xl flex items-center justify-center text-slate-900 font-extrabold text-lg">A</div>
      <h2 class="text-white font-extrabold text-[26px] leading-tight mt-6">Admin<br>Control<br>Center</h2>
      <p class="text-indigo-200 text-[13px] mt-3">Restricted access - Super Admin only. Monitor all tickets and action parties.</p>
      <div class="mt-4 inline-flex items-center gap-2 bg-white/10 border border-white/10 rounded-full px-3 py-1.5">
        <div class="h-2 w-2 bg-emerald-400 rounded-full animate-pulse"></div>
        <span class="text-[10px] font-bold text-white tracking-widest uppercase">Super Admin Portal</span>
      </div>
    </div>
    <div class="mt-6 bg-white rounded-[18px] p-3 shadow-xl">
      <img src="images/facto1.png" alt="Login Image" class="w-full h-auto rounded-[12px] object-contain">
      <div class="flex items-center gap-2 mt-3 px-1">
        <div class="h-2 w-2 bg-rose-500 rounded-full animate-pulse"></div>
        <span class="text-[11px] font-bold text-slate-500 uppercase">Secure • Encrypted • Admin Only</span>
      </div>
    </div>
  </div>

  <div class="md:w-[52%] p-8 md:p-10 flex flex-col justify-center">
    <div class="mb-6">
      <span class="inline-flex bg-rose-50 text-rose-700 border border-rose-100 text-[10px] font-extrabold px-2.5 py-1 rounded-full uppercase tracking-widest"><i class="fa-solid fa-lock mr-1"></i> Admin Login</span>
      <h2 class="font-extrabold text-[22px] text-slate-900 mt-3">Welcome Admin</h2>
      <p class="text-slate-500 text-[13px] mt-1">Enter super admin credentials to continue</p>
    </div>

    <form action="" method="post" class="space-y-4">
      <div>
        <label class="text-[11px] font-extrabold text-slate-500 uppercase">Username</label>
        <div class="relative mt-1.5">
          <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"><i class="fa-solid fa-user-shield"></i></span>
          <input type="text" name="uname" required placeholder="Admin username" class="w-full pl-10 pr-4 py-3.5 bg-slate-50 border border-slate-200 rounded-xl text-[14px] font-semibold outline-none focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
        </div>
      </div>
      <div>
        <label class="text-[11px] font-extrabold text-slate-500 uppercase">Password</label>
        <div class="relative mt-1.5">
          <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"><i class="fa-solid fa-key"></i></span>
          <input type="password" name="pword" required placeholder="Admin password" class="w-full pl-10 pr-4 py-3.5 bg-slate-50 border border-slate-200 rounded-xl text-[14px] font-semibold outline-none focus:bg-white focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10">
        </div>
      </div>
      <button type="submit" name="submit" class="w-full py-3.5 bg-slate-900 hover:bg-black text-white rounded-xl font-extrabold text-[14px] shadow-lg flex items-center justify-center gap-2">
        Login as Admin <i class="fa-solid fa-arrow-right-to-bracket"></i>
      </button>
    </form>

    <div class="mt-6 flex gap-2">
      <a href="help_dash_log.php" class="flex-1 text-center bg-slate-50 border border-dashed rounded-xl py-3 text-[12px] font-bold text-slate-600 hover:bg-slate-100"><i class="fa-solid fa-user mr-1"></i> User Login</a>
      <a href="login_help.php" class="flex-1 text-center bg-indigo-50 border border-indigo-100 rounded-xl py-3 text-[12px] font-bold text-indigo-700 hover:bg-indigo-100">Portal Home</a>
    </div>
  </div>
</div>

</body>
</html>