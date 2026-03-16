<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
include_once '../config/db.php';

$product_id = intval($_POST['product_id'] ?? 0);
$qty = max(intval($_POST['qty'] ?? 1), 1);

// Fetch product
$product = $conn->query("SELECT * FROM products WHERE id=$product_id")->fetch_assoc();
if(!$product) {
    echo json_encode(['status'=>0, 'message'=>'Product not found']);
    exit;
}

// Initialize cart
if(!isset($_SESSION['cart'])) $_SESSION['cart'] = [];

// Add or update
if(isset($_SESSION['cart'][$product_id])) {
    $_SESSION['cart'][$product_id]['qty'] += $qty;
} else {
    $_SESSION['cart'][$product_id] = [
        'id' => $product_id,
        'name' => $product['name'],
        'price' => $product['price'],
        'qty' => $qty,
        'discount' => 0
    ];
}

// Return updated cart
require_once 'fetch_cart.php';
