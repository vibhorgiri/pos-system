<?php
$required_roles = ['admin', 'cashier'];
include_once '../auth/auth_check.php';
include_once '../config/db.php';

// Validate
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    exit("Invalid invoice ID");
}

$id = intval($_GET['id']);

// Fetch sale
$stmt = $conn->prepare("
    SELECT s.*, 
           c.name AS customer_name, 
           u.name AS cashier_name,
           (SELECT name FROM users WHERE id = s.refunded_by) AS refunded_by_name
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.id
    LEFT JOIN users u ON s.created_by = u.id
    WHERE s.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$sale = $stmt->get_result()->fetch_assoc();

if (!$sale) exit("Sale not found");

// Fetch items
$stmt_items = $conn->prepare("
    SELECT si.*, p.name AS product_name
    FROM sales_items si
    LEFT JOIN products p ON si.product_id = p.id
    WHERE si.sale_id = ?
");
$stmt_items->bind_param("i", $id);
$stmt_items->execute();
$items = $stmt_items->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Invoice <?= htmlspecialchars($sale['invoice_no']) ?></title>

    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 25px;
            color: #000;
        }

        .invoice-container {
            max-width: 650px;
            margin: auto;
        }

        h2 {
            text-align: center;
            margin-bottom: 5px;
        }

        .business-info {
            text-align: center;
            font-size: 14px;
            margin-bottom: 20px;
            color: #444;
        }

        .section {
            margin-bottom: 18px;
            font-size: 15px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 14px;
            margin-top: 10px;
        }

        th {
            border-bottom: 2px solid #000;
            padding-bottom: 6px;
            text-align: left;
        }

        td {
            padding: 6px 0;
            border-bottom: 1px solid #ddd;
        }

        td:last-child, th:last-child,
        .text-end {
            text-align: right;
        }

        .totals-box {
            margin-top: 25px;
            float: right;
            width: 260px;
            font-size: 15px;
        }

        .totals-box p {
            margin: 4px 0;
        }

        .total-amount {
            font-size: 18px;
            font-weight: bold;
            border-top: 2px solid #000;
            padding-top: 8px;
            margin-top: 10px;
        }

        .refunded-box {
            margin-top: 20px;
            padding: 10px;
            border-left: 4px solid red;
            background: #ffeaea;
        }

        /* Hide buttons in print */
        @media print {
            .print-btn { display: none; }
            body { margin: 0; padding: 0; }
        }

        /* Print Button */
        .print-btn {
            text-align: center;
            margin-top: 25px;
        }

        .print-btn button {
            background: #28a745;
            border: none;
            padding: 10px 22px;
            font-size: 16px;
            cursor: pointer;
            color: white;
            border-radius: 6px;
        }

        .print-btn button:hover {
            background: #218838;
        }
    </style>
</head>

<body>

<div class="invoice-container">

    <h2>INVOICE</h2>
    <div class="business-info">
        <strong>General Store</strong><br>
        kathmandu-1,Nepal<br>
        Phone: 98XXXXXXXX<br>
    </div>

    <!-- Invoice Info -->
    <div class="section">
        <p><strong>Bill ID:</strong> <?= $sale['bill_id'] ?></p>
        <p><strong>Invoice No:</strong> <?= $sale['invoice_no'] ?></p>
        <p><strong>Customer:</strong> <?= htmlspecialchars($sale['customer_name'] ?? "Walk-in Customer") ?></p>
        <p><strong>Cashier:</strong> <?= htmlspecialchars($sale['cashier_name']) ?></p>
        <p><strong>Payment Method:</strong> <?= ucfirst($sale['payment_method']) ?></p>
        <p><strong>Date:</strong> <?= $sale['created_at'] ?></p>
    </div>

    <!-- Items -->
    <table>
        <thead>
            <tr>
                <th>Product</th>
                <th class="text-end">Price</th>
                <th class="text-end">Qty</th>
                <th class="text-end">Disc (%)</th>
                <th class="text-end">Total</th>
            </tr>
        </thead>
        <tbody>
        <?php while($item = $items->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($item['product_name']) ?></td>
                <td class="text-end"><?= number_format($item['price'], 2) ?></td>
                <td class="text-end"><?= $item['qty'] ?></td>
                <td class="text-end"><?= $item['discount'] ?></td>
                <td class="text-end"><?= number_format($item['total'], 2) ?></td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>

    <!-- Totals -->
    <div class="totals-box">
        <p><strong>Bill Discount:</strong> <?= number_format($sale['bill_discount'], 2) ?></p>
        <p><strong>Bill Tax:</strong> <?= number_format($sale['bill_tax'], 2) ?></p>

        <p class="total-amount">
            Total: <?= number_format($sale['total'], 2) ?>
        </p>
    </div>

    <div style="clear: both"></div>

    <!-- Refund info -->
    <?php if ($sale['is_refunded']): ?>
        <div class="refunded-box">
            <strong>REFUNDED</strong><br>
            Amount: <?= number_format($sale['total'], 2) ?><br>
            By: <?= htmlspecialchars($sale['refunded_by_name']) ?><br>
            On: <?= $sale['refunded_at'] ?>
        </div>
    <?php endif; ?>

    <!-- Print Button -->
    <div class="print-btn">
        <button onclick="window.print()">Print Invoice</button>
    </div>

</div>
</body>
</html>
