<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once '../config/db.php';

$sale_id = intval($_POST['sale_id'] ?? 0);

if(!$sale_id){
    echo json_encode(['status'=>0,'message'=>'Invalid sale ID']);
    exit;
}

// Check if sale exists and not already refunded
$sale = $conn->query("SELECT * FROM sales WHERE id=$sale_id AND is_refunded=0")->fetch_assoc();
if(!$sale){
    echo json_encode(['status'=>0,'message'=>'Sale not found or already refunded']);
    exit;
}

// Get sale items
$items = $conn->query("SELECT * FROM sales_items WHERE sale_id=$sale_id");

// Refund stock
while($item = $items->fetch_assoc()){
    $conn->query("UPDATE products SET stock = stock + ".intval($item['qty'])." WHERE id=".intval($item['product_id']));
}

// Mark sale as refunded
$stmt = $conn->prepare("UPDATE sales SET is_refunded=1, refunded_by=?, refunded_at=NOW() WHERE id=?");
$stmt->bind_param("ii", $_SESSION['user_id'], $sale_id);
$stmt->execute();

echo json_encode(['status'=>1,'message'=>'Sale refunded successfully']);
