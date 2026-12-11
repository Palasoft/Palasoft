<?php 
session_start();
include 'connectBukka.php';
$conn = OpenCon();

if(empty($_SESSION['cart'])){
    die('Cart is empty');
}

$table_number = intval($_POST['table_number']);
$special_requests = $conn->real_escape_string($_POST['special_requests']);

$conn->begin_transaction();

try {
    foreach ($_SESSION['cart'] as $item) {
        $item_id = intval($item['id']);
        $qty = intval($item['quantity']);
        $price = floatval($item['price']);
        $name = $conn->real_escape_string($item['name']);
        $status = 'Pending';

        // 8 columns = 8 values now
        $stmt = $conn->prepare("INSERT INTO iorders (item_id, table_number, menu_item, quantity, special_requests, price, status, order_date) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmt->bind_param("iisisds", $item_id, $table_number, $name, $qty, $special_requests, $price, $status);
        $stmt->execute();
    }

    $conn->commit();

    echo"<div style='margin: auto; margin-top:20%; border:10px solid #FFFFFF;color:#FFFFFF;width:25%;padding: 20px;border-radius:20px;font-size:1.5em;text-align:center;background-color:#32CD32'>
    <a href='order_form.php' style='text-decoration: none;color:#fff;'>Order submitted successfully<br><br>OK</a></div>";  
    unset($_SESSION['cart']);

} catch (Exception $e) {
    $conn->rollback();
    die("Order failed: ".$e->getMessage());
}
 
exit;
?>