<?php
declare(strict_types=1);

header('Content-Type: application/json');
require_once __DIR__ . '/db_connection.php';


// $db_host = 'localhost'; $db_user = 'chuser'; $db_pass = 'st2026'; $db_name = 'ch_db';
$pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);

try {
    $stmt = $pdo->prepare("INSERT INTO branch_activities (branch_name, program_name, service_date, activity_description, message_topic, preacher_name, male_attendance, female_attendance, children_attendance, regular_offering, tithes, special_thanksgiving) VALUES (:branch_name, :program_name, :service_date, :activity_description, :message_topic, :preacher_name, :male, :female, :children, :regular, :tithes, :thanksgiving)");
    $stmt->execute([
        ':branch_name' => $_POST['branch_name'],
        ':program_name' => $_POST['program_name'],
        ':service_date' => $_POST['program_date'],
        ':activity_description' => $_POST['activity_description'],
        ':message_topic' => $_POST['message_topic'],
        ':preacher_name' => $_POST['preacher_name'],
        ':male' => intval($_POST['male_attendance']),
        ':female' => intval($_POST['female_attendance']),
        ':children' => intval($_POST['children_attendance']),
        ':regular' => floatval($_POST['regular_offering']),
        ':tithes' => floatval($_POST['tithes']),
        ':thanksgiving' => floatval($_POST['special_thanksgiving']),
    ]);
    echo json_encode(['status'=>'success']);
} catch(Exception $e){
    echo json_encode(['status'=>'error','message'=>$e->getMessage()]);
}