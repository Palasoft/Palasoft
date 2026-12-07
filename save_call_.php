<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

if(empty($_POST['additional_comments'])){
    die("<script>alert('Action Party is compulsory! Go back and select.'); window.history.back();</script>");
}

require("connect_help.php");
$conn = OpenCon();

if (!isset($_SESSION["User"])) {
    die("Error: User session not set");
}
$tuser = $_SESSION["User"];

function insertTicket($conn,$cid,$cdate,$ctime,$fname,$lname,$genda,$email,$phone_number,$address,$subject,$description,$priority,$category,$cmode,$cstatus,$additional_comments,$brcode,$tuser){
    $ap = $additional_comments;
    $sql = "INSERT IGNORE INTO tickets_register 
            (cid,call_date,call_time,fname,lname,genda,email,phone_number,address,subject,description,priority,category,call_mode,call_status,additional_comments,brcode,tuser,ap)
            VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
    $stmt = $conn->prepare($sql);
    if(!$stmt){ die("Prepare failed: ".$conn->error); }
    $stmt->bind_param("sssssssssssssssssss",$cid,$cdate,$ctime,$fname,$lname,$genda,$email,$phone_number,$address,$subject,$description,$priority,$category,$cmode,$cstatus,$additional_comments,$brcode,$tuser,$ap);
    $stmt->execute();
    $stmt->close();
}

if(isset($_POST["submit"])){
    $fname = trim($_POST["fname"]);
    $lname = trim($_POST["lname"]);
    $genda = $_POST["genda"];
    $email = trim($_POST["email"]);
    $phone_number = $_POST["phone_number"];
    $address = $_POST["address"];
    $subject = $_POST["subject"];
    $description = $_POST["comments"];
    $priority = $_POST["priority"];
    $category = $_POST["category"];
    $additional_comments = trim($_POST["additional_comments"]);
    $cdate = $_POST["idate"];
    $cid = $_POST["tid"];
    $ctime = $_POST["itime"];
    $cmode = $_POST["cmode"];
    $cstatus = $_POST["status"];
    $brcode = $_POST["bcode"];
    $upload = $_POST["upload"] ?? "NO";

    // upload_doc.php needs these
    $_SESSION['tickid'] = $cid;
    $_SESSION['docname'] = 'Att_'.$lname;
    // Remember where to return to after upload - U002
    $_SESSION['return_page'] = 'add_ticket_.php';

    insertTicket($conn,$cid,$cdate,$ctime,$fname,$lname,$genda,$email,$phone_number,$address,$subject,$description,$priority,$category,$cmode,$cstatus,$additional_comments,$brcode,$tuser);

    // ===== FIXED PART: Split if one field has 2 emails =====
    $to_emails = [];
    $stmt = $conn->prepare("SELECT email FROM action_party WHERE TRIM(LOWER(action_gruop)) = TRIM(LOWER(?))");
    $stmt->bind_param("s", $additional_comments);
    $stmt->execute();
    $res = $stmt->get_result();
    while($row = $res->fetch_assoc()){
        if(empty($row['email'])) continue;
        // Split if one field has 2 emails: comma, semicolon, or space
        $parts = preg_split('/[,\s;]+/', $row['email']);
        foreach($parts as $e){
            $e = trim($e);
            if(filter_var($e, FILTER_VALIDATE_EMAIL)){
                $to_emails[] = $e;
            }
        }
    }
    $stmt->close();
    // Remove duplicates
    $to_emails = array_values(array_unique($to_emails));

    if(empty($to_emails)){
        $to_emails[] = "palasoft.paulc@gmail.com";
    }

    $second_copy_email = "chetaelleh@gmail.com";
    $login_url = "https://uniquevisionschool.com/user_login.php";
    $name = $fname." ".$lname;
    $mail_subject = "New Incident [$additional_comments] - $cid - $subject";

    $message_html = "
    <html><body style='font-family:Arial,sans-serif; font-size:14px; background:#f6f7fb; margin:0; padding:20px'>
    <div style='max-width:600px; margin:0 auto; background:#fff; border-radius:12px; overflow:hidden;'>
        <div style='background:#0f3460; color:#fff; padding:20px;'><h3 style='margin:0'>New Incident: $additional_comments</h3><p>Ticket: $cid</p></div>
        <div style='padding:20px'>
            <p>Hello <b>$additional_comments</b>,</p>
            <table style='width:100%; border-collapse:collapse; font-size:13px'>
                <tr><td style='background:#f4f6f9;padding:8px;font-weight:bold'>Ticket</td><td style='padding:8px'>$cid</td></tr>
                <tr><td style='background:#f4f6f9;padding:8px;font-weight:bold'>Caller</td><td style='padding:8px'>$name / $phone_number</td></tr>
                <tr><td style='background:#f4f6f9;padding:8px;font-weight:bold'>Subject</td><td style='padding:8px'>$subject</td></tr>
                <tr><td style='background:#f4f6f9;padding:8px;font-weight:bold'>Details</td><td style='padding:8px'>".nl2br(htmlspecialchars($description))."</td></tr>
            </table>
            <div style='text-align:center; margin:20px 0'><a href='$login_url' style='background:#0f3460; color:#fff; padding:12px 28px; text-decoration:none; border-radius:30px; font-weight:bold'>Login to System</a></div>
        </div>
    </div></body></html>";

    $headers = "MIME-Version: 1.0\r\n";
    $headers.= "Content-type:text/html;charset=UTF-8\r\n";
    $headers.= "From: Ubeta HelpDesk <noreply@uniquevisionschool.com>\r\n";
    $headers.= "Bcc: $second_copy_email\r\n";
    $headers.= "Reply-To: $email\r\n";

    $mail_ok = false;
    foreach(array_unique($to_emails) as $to){
        if(mail($to, $mail_subject, $message_html, $headers)){
            $mail_ok = true;
        }
    }

    if(filter_var($email, FILTER_VALIDATE_EMAIL)){
        $headers2 = "MIME-Version: 1.0\r\nContent-type:text/html;charset=UTF-8\r\nFrom: UBD Helpdesk <noreply@uniquevisionschool.com>\r\n";
        mail($email, "Your Incident $cid Received", "<p>Dear $name, Ticket $cid received. Action Party: $additional_comments. <a href='$login_url'>Login</a></p>", $headers2);
    }

    $sent_to = implode(', ', $to_emails);

    // === CORRECT MOVEMENT FOR U002 ===
    // YES -> upload_doc.php -> back to add_ticket_.php
    // NO  -> back to add_ticket_.php directly
    $next_page = ($upload == "NO" ? "add_ticket_.php?success=1&tid=".urlencode($cid)."&mail=".($mail_ok ? "sent" : "failed") : "upload_doc.php");

    echo '<div class="alert alert-success" style="position:fixed;top:40%;left:50%;transform:translate(-50%,-50%);width:400px;text-align:center;z-index:9999">
    <h4>Success!</h4>
    <p>Ticket '.$cid.' saved.</p>
    <p><b>Mail To:</b><br>'.$sent_to.'<br><small>'.($mail_ok ? "Mail sent!" : "Mail function failed - check hosting email").'</small></p>
    <a href="'.$next_page.'" class="btn btn-success">OK</a>
    </div>';
}
$conn->close();
?>
<link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.0.0/css/bootstrap.min.css">