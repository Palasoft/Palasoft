<?php 
session_start();
if($_SESSION["User"] == null){
    header("location:admin_login.php");
    exit;
}
include 'connect_help.php';
$conn = OpenCon();

// Ensure email column exists in help_user
$col_check = mysqli_query($conn, "SHOW COLUMNS FROM help_user LIKE 'email'");
if(mysqli_num_rows($col_check)==0){
    mysqli_query($conn, "ALTER TABLE help_user ADD COLUMN email VARCHAR(150) NOT NULL AFTER username");
}

$query = "SELECT *, CASE WHEN call_status != 'Resolved' THEN DATEDIFF(CURDATE(), call_date) ELSE NULL END AS days_elapsed FROM tickets_register";
$result=mysqli_query($conn,$query);
$_SESSION['myid']=$row["cid"] ?? null;
$total_tickets = mysqli_num_rows($result);
$resolved_tickets = 0;
$next_action_tickets = 0;
$open_tickets = 0;
$Community_tickets = 0;
$Enquiry_tickets = 0;
$Payment_tickets = 0;
$Supervisory_tickets = 0;
$Security_tickets = 0;
$Employee_tickets = 0;
$other_tickets = 0;
mysqli_data_seek($result, 0);
while ($row = mysqli_fetch_assoc($result)) {
    if ($row['call_status'] == 'Resolved') {
        $resolved_tickets++;
    } elseif ($row['call_status'] == 'Next_Action') {
        $next_action_tickets++;
    } else {
        $open_tickets++;
    }
    if (strpos($row['category'], 'Community') !== false) {
        $Community_tickets++;
    } elseif (strpos($row['category'], 'Enquiry') !== false) {
        $Enquiry_tickets++;
    } elseif (strpos($row['category'], 'Supervisory') !== false) {
        $Supervisory_tickets++;
    } elseif (strpos($row['category'], 'Payment') !== false) {
        $Payment_tickets++;
    } elseif (strpos($row['category'], 'Security') !== false) {
        $Security_tickets++;
    } elseif (strpos($row['category'], 'Dissatisfied_Employee') !== false) {
        $Employee_tickets++;
    } else {
        $other_tickets++;
    }
}
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['usercode'])) {
    $usercode = $_POST['usercode'];
    $check_sql = "SELECT * FROM user_code WHERE ucode = '$usercode'";
    $result = mysqli_query($conn, $check_sql);
    if (mysqli_num_rows($result) > 0) {
        $alert = ['type'=>'danger', 'msg'=>'User '.$usercode.' already exists!'];
    } else {
        $sql = "INSERT INTO user_code (ucode) VALUES ('$usercode')";
        if (mysqli_query($conn, $sql)) {
            $alert = ['type'=>'success', 'msg'=>'User Code.'.$usercode.'. Code generated successfully!'];
        } else {
            $alert = ['type'=>'danger', 'msg'=>'Error: ' . mysqli_error($conn)];
        }
    }
}
if (isset($_POST['submit'])) {
    $username = trim($_POST['username']);
    $email = trim($_POST['email']); // NEW - COMPULSORY
    $mycode = $_POST['code'];
    $mytype = $_POST['utype'];
    $act = $mytype;
    $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
    
    // VALIDATE EMAIL COMPULSORY
    if(empty($email)){
        $alert = ['type'=>'danger', 'msg'=>'Email is compulsory! Please enter email.'];
    } elseif(!filter_var($email, FILTER_VALIDATE_EMAIL)){
        $alert = ['type'=>'danger', 'msg'=>'Invalid email format!'];
    } else {
        $check_sql = "SELECT * FROM help_user WHERE username = ? OR usercode = ? OR email = ?";
        $stmt = mysqli_prepare($conn, $check_sql);
        mysqli_stmt_bind_param($stmt, "sss", $username, $mycode, $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        
        if (mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            if ($row['username'] == $username) {
                $alert = ['type'=>'danger', 'msg'=>'User '.$username.' already exists!'];
            } elseif ($row['usercode'] == $mycode) {
                $alert = ['type'=>'danger', 'msg'=>'User Code '.$mycode.' already exists!'];
            } elseif ($row['email'] == $email) {
                $alert = ['type'=>'danger', 'msg'=>'Email '.$email.' already exists!'];
            }
        } else {
            $sql = "INSERT INTO help_user (username, email, password, usercode, user_type, `action`) VALUES (?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $sql);
            mysqli_stmt_bind_param($stmt, "ssssss", $username, $email, $password, $mycode, $mytype, $act);
            if (mysqli_stmt_execute($stmt)) {
                $alert = ['type'=>'success', 'msg'=>'User '.$username.' ('.$email.') - Type: '.$mytype.' - Registered successfully!'];
            } else {
                $alert = ['type'=>'danger', 'msg'=>'Error: ' . mysqli_error($conn)];
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Admin | Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://maxst.icons8.com/vue-static/landings/line-awesome/line-awesome/1.3.0/css/line-awesome.min.css">
    <style>
        :root { --sidebar-width: 260px; --primary: #66356E; --primary-dark: #4a2750; }
        body { background: #f5f7fb; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .sidebar { width: var(--sidebar-width); height: 100vh; position: fixed; left: 0; top: 0; background: var(--primary); color: #fff; overflow-y: auto; z-index: 1000; }
        .sidebar-brand { padding: 20px; border-bottom: 1px solid rgba(255,255,255,0.1); }
        .sidebar-menu ul { list-style: none; padding: 15px 0; margin: 0; }
        .sidebar-menu ul li a { display: flex; align-items: center; gap: 10px; padding: 12px 20px; color: #e0e0e0; text-decoration: none; font-size: 14px; transition: all 0.2s; }
        .sidebar-menu ul li a:hover, .sidebar-menu ul li a.active { background: rgba(255,255,255,0.1); color: #fff; border-left: 3px solid #fff; }
        .sidebar-menu ul li ul { padding-left: 40px; }
        .main-content { margin-left: var(--sidebar-width); padding: 20px; }
        .top-header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: #fff; padding: 20px; border-radius: 12px; margin-bottom: 25px; }
        .user-badge { background: rgba(255,255,255,0.2); padding: 10px 20px; border-radius: 30px; text-align: center; }
        .user-badge a { color: #fff; text-decoration: none; font-size: 12px; }
        .stat-card { background: #fff; border-radius: 12px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); display: flex; justify-content: space-between; align-items: center; transition: transform 0.2s; }
        .stat-card:hover { transform: translateY(-3px); }
        .stat-card h1 { font-size: 2rem; margin: 0; color: var(--primary); }
        .stat-card span { color: #6c757d; font-size: 14px; }
        .stat-card .icon { font-size: 2.5rem; opacity: 0.3; color: var(--primary); }
        .card-box { background: #fff; border-radius: 12px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); height: 100%; }
        th { background: var(--primary); color: #fff; padding: 10px; text-align: left; font-size: 13px; }
        td { border-bottom: 1px solid #eee; padding: 10px; font-size: 13px; }
        .btn-primary { background: #4CAF50; border: none; border-radius: 8px; padding: 10px; width: 100%; }
        .btn-primary:hover { background: #3e8e41; }
    </style>
</head>
<body>

<div class="sidebar">
    <div class="sidebar-brand"><h2><span class="las la-accusoft"></span> BR-Pro Web Solution</h2></div>
    <div class="sidebar-menu">
        <ul>
            <li><a href="" class="active"><span class="las la-igloo"></span> Admin | Dashboard</a></li>
            <li><a href="user_login.php"><span class="las la-user"></span> Incidents Dashboard</a></li>
            <li><a href="login_help.php"><span class="las la-clipboard-list"></span> Create Incident</a>
                <ul><li><a href="search_ticket.php">Search Ticket</a></li><li><a href="search_ticket.php">Export Incidents to Excel</a></li></ul>
            </li>
            <li><a href=""><span class="las la-shopping-bag"></span> User Management</a></li>
            <li><a href="#"><span class="las la-clipboard-list"></span> Reports</a></li>
            <li><a href="help_home.php"><span class="las la-users"></span> Home</a></li>
        </ul>
    </div>
</div>

<div class="main-content">
    <header class="top-header d-flex justify-content-between align-items-center">
        <h1 class="h4 mb-0"><span class="las la-bars me-2"></span>Factotum-Admin<img src="images/fac_logo.jpg" alt="logo" style="width: 80px; height: 60px; margin-left: 10px; border-radius: 8px;"></h1>
        <div class="user-badge"><?php echo "Welcome, ".$_SESSION['User']; ?><br><a href="logout_admin.php">Sign Out</a></div>
    </header>

    <?php if(isset($alert)): ?>
    <div class="alert alert-<?php echo $alert['type']; ?> alert-dismissible fade show" role="alert">
        <strong><?php echo $alert['type']=='success'?'Success!':'Error!'; ?></strong> <?php echo $alert['msg']; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <main>
        <div class="row g-3 mb-3">
            <div class="col-md-3"><div class="stat-card"><div><a href="list_community.php" style="color:inherit; text-decoration:none"><h1><?php echo $Community_tickets; ?></h1><span>Community Tickets</span></a></div><div class="icon"><span class="las la-users"></span></div></div></div>
            <div class="col-md-3"><div class="stat-card"><div><a href="list_enquiry.php" style="color:inherit; text-decoration:none"><h1><?php echo $Enquiry_tickets; ?></h1><span>Enquiry Tickets</span></a></div><div class="icon"><span class="las la-clipboard"></span></div></div></div>
            <div class="col-md-3"><div class="stat-card"><div><a href="list_security.php" style="color:inherit; text-decoration:none"><h1><?php echo $Security_tickets; ?></h1><span>Security Tickets</span></a></div><div class="icon"><span class="las la-shopping-bag"></span></div></div></div>
            <div class="col-md-3"><div class="stat-card"><div><h1><?php echo $total_tickets; ?></h1><span>Total Tickets</span></div><div class="icon"><span class="lab la-google-wallet"></span></div></div></div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-3"><div class="stat-card"><div><a href="list_payment.php" style="color:inherit; text-decoration:none"><h1><?php echo $Payment_tickets; ?></h1><span>Payment Tickets</span></a></div><div class="icon"><span class="las la-users"></span></div></div></div>
            <div class="col-md-3"><div class="stat-card"><div><a href="list_employe.php" style="color:inherit; text-decoration:none"><h1><?php echo $Employee_tickets; ?></h1><span>Employee Issues</span></a></div><div class="icon"><span class="las la-clipboard"></span></div></div></div>
            <div class="col-md-3"><div class="stat-card"><div><a href="list_supervise.php" style="color:inherit; text-decoration:none"><h1><?php echo $Supervisory_tickets; ?></h1><span>Supervisory Tickets</span></a></div><div class="icon"><span class="las la-shopping-bag"></span></div></div></div>
            <div class="col-md-3"><div class="stat-card" style="background: #4CAF50; color: #fff;"><div><a href="list_incident_pull.php" style="color:#fff; text-decoration:none"><h1><?php echo $resolved_tickets; ?></h1><span style="color:#e0e0e0">Resolved Tickets</span></a></div><div class="icon" style="color:#fff; opacity:0.5"><span class="lab la-google-wallet"></span></div></div></div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-3"><div class="card-box"><form action="" method="post"><label class="form-label">Generate User Code</label><input type="text" name="usercode" id="tid" class="form-control mb-3" style="text-align:center" required><button type="submit" class="btn btn-primary">Get User Code</button></form></div></div>
            <div class="col-md-3"><div class="card-box"><h6 class="mb-3">User Codes</h6><div style="max-height: 250px; overflow-y: auto;"><table><thead><tr><th>S/No.</th><th>USER CODE</th></tr></thead><tbody><?php $sql = "SELECT cid, ucode FROM user_code"; $result = mysqli_query($conn, $sql); if (mysqli_num_rows($result) > 0) { while($row = mysqli_fetch_assoc($result)) { echo "<tr><td>".$row['cid']."</td><td>".$row['ucode']."</td></tr>"; } } else { echo "<tr><td colspan='2'>No codes generated yet.</td></tr>"; } ?></tbody></table></div></div></div>
            <div class="col-md-3"><div class="stat-card"><div><a href="list_modify.php" style="color:inherit; text-decoration:none"><h3>Modify</h3><span>Ticket Details</span></a></div><div class="icon"><span class="lab la-google-wallet"></span></div></div></div>
            <div class="col-md-3"><div class="stat-card" style="background: #dc3545; color: #fff;"><div><a href="list_uresolved.php" style="color:#fff; text-decoration:none"><h1><?php echo $open_tickets; ?></h1><span style="color:#f8d7da">Open Tickets</span></a></div><div class="icon" style="color:#fff; opacity:0.5"><span class="lab la-google-wallet"></span></div></div></div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="card-box">
                    <h6 class="mb-3">Register User <span class="text-danger">*</span></h6>
                    <form action="" method="post">
                        <label class="form-label">Username: <span class="text-danger">*</span></label>
                        <input type="text" name="username" class="form-control mb-2" required>
                        
                        <label class="form-label">Email: <span class="text-danger">*</span></label>
                        <input type="email" name="email" class="form-control mb-2" placeholder="user@company.com" required>
                        
                        <label class="form-label">Password: <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control mb-2" required>
                        
                        <label class="form-label">User Type:</label>
                        <select class="form-select mb-2" name="utype">
                            <option value="Officer">Officer</option>
                            <option value="Call_Center">Call_Center</option>
                            <option value="Rep">Rep</option>
                            <option value="Admin">Admin</option>
                            <option value="Assemply_Rep">Assemply_Rep</option>
                            <option value="Oil_Serv_Rep">Oil_Serv_Rep</option>
                            <option value="Ponticelli_Rep">Ponticelli_Rep</option>
                            <option value="Supper">Supper</option>
                        </select>
                        <label class="form-label">User Code: <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control mb-3" required>
                        <button type="submit" name="submit" class="btn btn-primary">Register User</button>
                    </form>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card-box">
                    <h6 class="mb-3">Users List</h6>
                    <div style="max-height: 400px; overflow-y: auto;">
                        <table>
                            <thead><tr><th>User Name</th><th>Email</th><th>User Type</th></tr></thead>
                            <tbody>
                            <?php 
                            $sql = "SELECT username, email, user_type FROM help_user";
                            $result = mysqli_query($conn, $sql);
                            if (mysqli_num_rows($result) > 0) {
                                while($row = mysqli_fetch_assoc($result)) {
                                    echo "<tr><td>".$row['username']."</td><td>".$row['email']."</td><td>".$row['user_type']."</td></tr>";
                                }
                            } else {
                                echo "<tr><td colspan='3'>No users to display.</td></tr>";
                            }
                            ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card-box">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="mb-0">Mail Center Reports</h5>
                        <a href="list_incidents.php" class="btn btn-sm btn-outline-primary">See all incidents <span class="las la-arrow-right"></span></a>
                    </div>
                    <table><thead><tr><th>Ubio Mail Center</th><th>Ihuaje Mail Center</th><th>Obite Mail Center</th></tr></thead><tbody><tr><td>Oboburu Mail Center</td><td><a href="">Export to PDF</a></td><td>Ogbogu Mail Center</td></tr><tr><td><a href="">Periodic Reports</a></td><td>Incident Attachments</td><td>Anwunugboko Mail Center</td></tr></tbody></table>
                </div>
            </div>
        </div>
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    var serialNumber = localStorage.getItem('serialNumber') || 1;
    function generateRandomNumber(length) { var min = Math.pow(10, length - 1); var max = Math.pow(10, length) - 1; return Math.floor(Math.random() * (max - min + 1)) + min; }
    function generateUniqueCode(length) { var randomNumber = generateRandomNumber(length); var uniqueCode = serialNumber + randomNumber; serialNumber++; localStorage.setItem('serialNumber', serialNumber); return uniqueCode; }
    document.getElementById('tid').value = "U00" + generateUniqueCode(4);
</script>
</body>
</html>