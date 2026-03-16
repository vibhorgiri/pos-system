<?php
if (session_status() === PHP_SESSION_NONE) session_start();
include_once '../config/db.php';

/* ---------------- GET POST DATA ---------------- */
$customer_id = intval($_POST['customer_id'] ?? 0);
$bill_discount = floatval($_POST['bill_discount'] ?? 0);
$bill_discount_type = $_POST['bill_discount_type'] ?? 'percent';
$bill_tax = floatval($_POST['bill_tax'] ?? 0);
$payment_method = $_POST['payment_method'] ?? 'cash';

/* ---------------- VALIDATIONS ---------------- */
if (!$customer_id) {
    echo json_encode(['status'=>0,'message'=>'Invalid customer']);
    exit;
}

/* Check cart */
$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) {
    echo json_encode(['status'=>0,'message'=>'Cart is empty']);
    exit;
}

/* ---------------- CALCULATIONS ---------------- */
$subtotal = 0;

foreach ($cart as $item) {
    $price = $item['price'] ?? 0;
    $qty = $item['qty'] ?? 0;
    $discount = $item['discount'] ?? 0;

    $line = $price * $qty;
    $line -= ($line * $discount / 100); // item discount
    $subtotal += $line;
}

/* Bill discount */
$discount_amount = 0;
if ($bill_discount_type === 'percent') {
    $discount_amount = $subtotal * ($bill_discount / 100);
} else {
    $discount_amount = $bill_discount;
}

$after_discount = max($subtotal - $discount_amount, 0);

/* Tax */
$tax_amount = $after_discount * ($bill_tax / 100);

$total = round($after_discount + $tax_amount, 2);

/* ---------------- SAVE SALE ---------------- */
$bill_id = 'B' . time();
$invoice_no = 'INV' . date('YmdHis');
$created_by = $_SESSION['user_id'] ?? 0;

$stmt = $conn->prepare("
    INSERT INTO sales 
    (invoice_no, bill_id, customer_id, subtotal, bill_discount, bill_tax, total, payment_method, created_by)
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
");

$stmt->bind_param(
    'ssiddidsi',
    $invoice_no,
    $bill_id,
    $customer_id,
    $subtotal,
    $bill_discount,
    $bill_tax,
    $total,
    $payment_method,
    $created_by
);

$stmt->execute();
$sale_id = $stmt->insert_id;

/* ---------------- SALE ITEMS & STOCK UPDATE ---------------- */
$itemStmt = $conn->prepare("
    INSERT INTO sales_items 
    (sale_id, product_id, qty, price, discount, total)
    VALUES (?, ?, ?, ?, ?, ?)
");

foreach ($cart as $item) {
    $product_id = $item['id'];
    $qty = $item['qty'] ?? 0;
    $price = $item['price'] ?? 0;
    $discount = $item['discount'] ?? 0;

    $line_total = ($price * $qty) - (($price * $qty) * $discount / 100);

    // Save item
    $itemStmt->bind_param(
        'iiiddd',
        $sale_id,
        $product_id,
        $qty,
        $price,
        $discount,
        $line_total
    );
    $itemStmt->execute();

    // Deduct stock safely
    $conn->query("UPDATE products SET stock = stock - $qty WHERE id = $product_id AND stock >= $qty");
}

/* ---------------- CLEANUP ---------------- */
unset($_SESSION['cart']);

/* ---------------- RESPONSE ---------------- */
echo json_encode([
    'status' => 1,
    'bill_id' => $bill_id,
    'invoice_no' => $invoice_no
]);
