<?php
session_start();
if (!isset($_SESSION["User"]) || $_SESSION["User"] == null) {
    header("location:login_help.php");
    exit;
}
$tuser = $_SESSION["User"];

// Fetch action_gruop WITH EMAIL
include 'connect_help.php';
$conn = OpenCon();
$action_gruops = [];
$error_msg = "";

$check = mysqli_query($conn, "SHOW TABLES LIKE 'action_party'");
if(mysqli_num_rows($check) == 0){
    $error_msg = "Table 'action_party' not found.";
} else {
    $cols = mysqli_query($conn, "SHOW COLUMNS FROM action_party");
    $col_names = [];
    while($c = mysqli_fetch_assoc($cols)){ $col_names[] = $c['Field']; }
    
    $possible_group = ['action_gruop','action_group','action_gruop_name','group_name','action_name','ap'];
    $found_group = null;
    foreach($possible_group as $pc){ if(in_array($pc, $col_names)){ $found_group=$pc; break; } }

    $possible_email = ['email','email_address','action_email','group_email','official_email'];
    $found_email = null;
    foreach($possible_email as $pe){ if(in_array($pe, $col_names)){ $found_email=$pe; break; } }
    if(!$found_email){
        foreach($col_names as $cn){ if(stripos($cn,'email')!==false){ $found_email=$cn; break; } }
    }

    if($found_group){
        $select = "`$found_group` as ag";
        if($found_email) $select .= ", `$found_email` as em";
        $q = mysqli_query($conn, "SELECT DISTINCT $select FROM action_party WHERE `$found_group` IS NOT NULL AND `$found_group` != '' ORDER BY `$found_group` ASC");
        if($q){
            while($row = mysqli_fetch_assoc($q)){
                $action_gruops[] = ['name'=>$row['ag'], 'email'=>$row['em'] ?? ''];
            }
        } else {
            $error_msg = "Query error: ".mysqli_error($conn);
        }
    } else {
        $error_msg = "Column 'action_gruop' not found. Columns are: ".implode(", ", $col_names);
    }
}
mysqli_close($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>UBD | Ticket</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <style>
        body { background: linear-gradient(135deg, #1a1a2e, #16213e, #0f3460); min-height: 100vh; font-family: 'Segoe UI', sans-serif; }
        .form-card { background: #fff; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.2); padding: 2rem; margin: 20px auto; max-width: 900px; }
        .header-bar { background: rgba(255,255,255,0.1); backdrop-filter: blur(10px); padding: 1rem 2rem; border-radius: 12px; color: white; }
        .header-bar a { color: #fff; text-decoration: none; }
        .section-title { font-weight: 600; color: #16213e; border-bottom: 2px solid #e0e0e0; padding-bottom: 0.5rem; margin: 1.5rem 0 1rem 0; }
        .form-label { font-weight: 500; font-size: 0.9rem; color: #333; }
        #loader{ display:none; position:fixed; inset:0; background:rgba(0,0,0,0.6); z-index:9999; align-items:center; justify-content:center; }
    </style>
</head>
<body>
<div id="loader">
    <div class="text-center text-white">
        <div class="spinner-border" role="status"></div>
        <div class="mt-2">Saving & Notifying Action Party...</div>
    </div>
</div>

<div class="container py-4">
    <div class="header-bar d-flex justify-content-between align-items-center mb-4">
        <div class="d-flex align-items-center gap-3">
            <a href="help_home.php"><img src="images/facto1.png" alt="logo" style="width:50px;height:50px;border-radius:50%"></a>
            <h5 class="text-white mb-0">UBD Ticket System</h5>
        </div>
        <div class="text-end">
            <div class="text-white-50 small">Welcome, <?php echo htmlspecialchars($tuser); ?></div>
            <a href="login_help.php">Sign Out</a>
        </div>
    </div>

    <?php if($error_msg): ?>
    <div class="alert alert-danger">DEBUG: <?php echo htmlspecialchars($error_msg); ?></div>
    <?php endif; ?>

    <?php if(isset($_GET['success'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle-fill"></i> Ticket <b><?php echo htmlspecialchars($_GET['tid'] ?? ''); ?></b> submitted! 
        <?php if(($_GET['mail'] ?? '')=='sent'): ?> Mail sent to Action Party.
        <?php elseif(($_GET['mail'] ?? '')=='noemail'): ?> No email found for party - saved anyway.
        <?php endif; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
    <?php endif; ?>

    <div class="form-card" style="background-color:#BEDBFF">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h4 class="section-title mb-0">Caller's Data</h4>
            <a href="list_modify.php"><img src="images/modi.jpg" alt="modify" style="width:45px;height:45px;border-radius:50%"></a>
        </div>

        <form method="post" action="save_call_.php" enctype="multipart/form-data" id="ticketForm2">
            <div class="row g-3 mb-3">
                <div class="col-md-4"><label class="form-label">Ticket ID</label><input type="text" class="form-control" name="tid" id="tid" readonly></div>
                <div class="col-md-4"><label class="form-label">Branch Code</label><input type="text" name="bcode" class="form-control" value="U002" readonly></div>
                <div class="col-md-4"><label class="form-label">Incident Date</label><input type="date" name="idate" class="form-control" value="<?php echo date('Y-m-d'); ?>" required></div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-6"><label class="form-label">First Name *</label><input type="text" class="form-control" name="fname" required></div>
                <div class="col-md-6"><label class="form-label">Last Name *</label><input type="text" class="form-control" name="lname" required></div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-4"><label class="form-label">Gender</label><select class="form-select" name="genda"><option value="">--select--</option><option>Male</option><option>Female</option><option>Group</option></select></div>
                <div class="col-md-4"><label class="form-label">Call Mode</label><select class="form-select" name="cmode"><option value="">--select--</option><option>Physical visit</option><option>Phone Call</option><option>Written Document</option></select></div>
                <div class="col-md-4"><label class="form-label">Email</label><input type="email" class="form-control" name="email" placeholder="caller email"></div>
            </div>
            <div class="row g-3 mb-4">
                <div class="col-md-6"><label class="form-label">Phone</label><input type="text" class="form-control" name="phone_number"></div>
                <div class="col-md-6"><label class="form-label">Location *</label><input type="text" class="form-control" name="address" required></div>
            </div>

            <div class="section-title">Incident Details</div>
            <div class="row g-3 mb-3">
                <div class="col-md-4"><label class="form-label">Category</label><select class="form-select" name="category" required><option value="">--select--</option><option>Enquiry</option><option>Community</option><option>Dissatisfied_Employee</option><option>Supervisory</option><option>Payment</option><option>Security</option></select></div>
                <div class="col-md-4"><label class="form-label">Priority</label><select class="form-select" name="priority" required><option value="">--select--</option><option>Low</option><option>Medium</option><option>High</option></select></div>
                <div class="col-md-4"><label class="form-label">Status</label><select class="form-select" name="status"><option value="Active" selected>Active</option><option>Pending</option><option>Closed</option></select></div>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-md-6"><label class="form-label">Subject</label><input type="text" class="form-control" name="subject" maxlength="100" required></div>
                <div class="col-md-6"><label class="form-label">Description *</label><textarea name="comments" rows="3" class="form-control" required></textarea></div>
            </div>

            <div class="row g-3 mb-4">
                <div class="col-md-4"><label class="form-label">Time Recorded</label><input type="time" name="itime" class="form-control" value="<?php echo date('H:i'); ?>"></div>
                <div class="col-md-4">
                    <label class="form-label">Action Party *</label>
                    <select class="form-select" name="additional_comments" id="additional_comments" required>
                        <option value="">--select action group--</option>
                        <?php foreach($action_gruops as $ag): ?>
                            <option value="<?php echo htmlspecialchars($ag['name']); ?>" data-email="<?php echo htmlspecialchars($ag['email']); ?>">
                                <?php echo htmlspecialchars($ag['name']); ?> <?php if(!empty($ag['email'])) echo '('.htmlspecialchars($ag['email']).')'; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small id="emailPreview" class="text-muted"></small>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Confirm File Upload</label>
                    <div class="d-flex gap-4 mt-2">
                        <div class="form-check"><input class="form-check-input" type="radio" name="upload" value="YES" checked><label class="form-check-label">YES</label></div>
                        <div class="form-check"><input class="form-check-input" type="radio" name="upload" value="NO"><label class="form-check-label">NO</label></div>
                    </div>
                    <!-- REMOVED: file input block don comot, same as first form -->
                </div>
            </div>

            <div class="d-flex justify-content-between mt-4">
                <a href="list_incidents.php" class="btn btn-outline-secondary"><i class="bi bi-list"></i> View Incidents List</a>
                <button type="submit" name="submit" class="btn btn-primary"><i class="bi bi-send"></i> Submit & Notify</button>
            </div>
        </form>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
    var serialNumber = localStorage.getItem('serialNumber') || 1;
    function generateRandomNumber(l){var min=Math.pow(10,l-1),max=Math.pow(10,l)-1;return Math.floor(Math.random()*(max-min+1))+min;}
    function generateUniqueCode(l){var r=generateRandomNumber(l),u=serialNumber+r;serialNumber++;localStorage.setItem('serialNumber',serialNumber);return u;}
    document.getElementById('tid').value="FUBR-02"+generateUniqueCode(4);

    document.getElementById('additional_comments').addEventListener('change', function(){
        var email = this.options[this.selectedIndex].getAttribute('data-email');
        document.getElementById('emailPreview').innerText = email ? 'Will notify: ' + email : '⚠️ No email set for this group';
    });

    document.getElementById('ticketForm2').addEventListener('submit', function(e){
        var ac = document.getElementById('additional_comments');
        if(!ac.value){
            e.preventDefault();
            alert('Action Party is compulsory!');
            return false;
        }
        document.getElementById('loader').style.display='flex';
    });
</script>
</body>
</html>