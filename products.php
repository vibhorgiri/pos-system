<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$required_roles = ['admin'];
include_once '../auth/auth_check.php';
include_once '../config/db.php';
include_once '../includes/header.php';
include_once '../includes/sidebar.php';

/* LOW STOCK */
$threshold = 5;
$low_stock_res = $conn->query(
    "SELECT name, stock FROM products WHERE stock <= $threshold ORDER BY stock ASC"
);
$low_stock_items = $low_stock_res->fetch_all(MYSQLI_ASSOC);

/* SALES SUMMARY */
$today = date('Y-m-d');
$this_month = date('Y-m');

$today_sales = $conn->query(
    "SELECT SUM(total) AS total FROM sales WHERE DATE(created_at)='$today'"
)->fetch_assoc()['total'] ?? 0;

$month_sales = $conn->query(
    "SELECT SUM(total) AS total FROM sales WHERE DATE_FORMAT(created_at,'%Y-%m')='$this_month'"
)->fetch_assoc()['total'] ?? 0;

$total_sales = $conn->query(
    "SELECT SUM(total) AS total FROM sales"
)->fetch_assoc()['total'] ?? 0;

/* RECENT SALES */
$recent_sales = $conn->query("
    SELECT s.*, c.name AS customer_name
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.id
    ORDER BY s.created_at DESC
    LIMIT 10
");

/* PENDING REFUNDS */
$pending_refunds = $conn->query("
    SELECT s.*, c.name AS customer_name
    FROM sales s
    LEFT JOIN customers c ON s.customer_id = c.id
    WHERE s.is_refunded = 0
    ORDER BY s.created_at DESC
    LIMIT 5
");
?>

<style>
/* SIMPLE ADMIN DASHBOARD */

h2 {
    margin-bottom: 20px;
}

.summary-box {
    border: 1px solid #ccc;
    padding: 15px;
    margin-bottom: 15px;
}

.summary-box strong {
    font-size: 20px;
}

.alert-box {
    border: 1px solid #f0ad4e;
    background: #fff3cd;
    padding: 10px;
    margin-bottom: 20px;
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 10px;
}

table th,
table td {
    border: 1px solid #ccc;
    padding: 8px;
}

table th {
    background: #f2f2f2;
}

button {
    padding: 5px 10px;
}
</style>

<div class="container-fluid">

    <h2>Admin Dashboard</h2>

    <!-- LOW STOCK -->
    <?php if (count($low_stock_items) > 0): ?>
        <div class="alert-box">
            <strong>Low Stock Products:</strong>
            <ul>
                <?php foreach ($low_stock_items as $item): ?>
                    <li><?= htmlspecialchars($item['name']) ?> (<?= $item['stock'] ?> left)</li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- SALES SUMMARY -->
    <div class="row">
        <div class="col-md-4">
            <div class="summary-box">
                <div>Today Sales</div>
                <strong>$<?= number_format($today_sales, 2) ?></strong>
            </div>
        </div>

        <div class="col-md-4">
            <div class="summary-box">
                <div>This Month Sales</div>
                <strong>$<?= number_format($month_sales, 2) ?></strong>
            </div>
        </div>

        <div class="col-md-4">
            <div class="summary-box">
                <div>Total Sales</div>
                <strong>$<?= number_format($total_sales, 2) ?></strong>
            </div>
        </div>
    </div>

    <!-- RECENT SALES -->
    <h4 style="margin-top:30px;">Recent Sales</h4>
    <table>
        <tr>
            <th>Bill ID</th>
            <th>Customer</th>
            <th>Total</th>
            <th>Payment</th>
            <th>Date</th>
            <th>Action</th>
        </tr>

        <?php if ($recent_sales->num_rows > 0): ?>
            <?php while ($sale = $recent_sales->fetch_assoc()): ?>
                <tr>
                    <td><?= $sale['bill_id'] ?></td>
                    <td><?= htmlspecialchars($sale['customer_name']) ?></td>
                    <td>$<?= number_format($sale['total'], 2) ?></td>
                    <td><?= $sale['payment_method'] ?></td>
                    <td><?= date('d M Y H:i', strtotime($sale['created_at'])) ?></td>
                    <td>
                        <a href="invoice_view.php?id=<?= $sale['id'] ?>">View</a>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="6">No recent sales</td>
            </tr>
        <?php endif; ?>
    </table>

    <!-- PENDING REFUNDS -->
    <h4 style="margin-top:30px;">Pending Refunds</h4>
    <table>
        <tr>
            <th>Bill ID</th>
            <th>Customer</th>
            <th>Total</th>
            <th>Payment</th>
            <th>Date</th>
            <th>Action</th>
        </tr>

        <?php if ($pending_refunds->num_rows > 0): ?>
            <?php while ($refund = $pending_refunds->fetch_assoc()): ?>
                <tr>
                    <td><?= $refund['bill_id'] ?></td>
                    <td><?= htmlspecialchars($refund['customer_name']) ?></td>
                    <td>$<?= number_format($refund['total'], 2) ?></td>
                    <td><?= $refund['payment_method'] ?></td>
                    <td><?= date('d M Y H:i', strtotime($refund['created_at'])) ?></td>
                    <td>
                        <button onclick="refundSale(<?= $refund['id'] ?>)">Refund</button>
                    </td>
                </tr>
            <?php endwhile; ?>
        <?php else: ?>
            <tr>
                <td colspan="6">No pending refunds</td>
            </tr>
        <?php endif; ?>
    </table>

</div>

<script>
function refundSale(id) {
    if (!confirm('Refund this sale?')) return;

    fetch('api/process_refund.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'sale_id=' + id
    })
    .then(res => res.json())
    .then(data => {
        alert(data.status ? 'Refund successful' : data.message);
        location.reload();
    });
}
</script>

<?php include '../includes/footer.php'; ?>
