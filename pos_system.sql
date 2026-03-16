<?php
$required_roles = ['admin', 'cashier'];
include_once '../auth/auth_check.php';
include_once '../config/db.php';
include_once '../includes/header.php';
include_once '../includes/sidebar.php';

// Validate invoice ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<script>alert('Invalid invoice ID'); window.location='sales.php';</script>";
    exit();
}

$id = intval($_GET['id']);

// Fetch sale (Prepared Statement)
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

if (!$sale) {
    echo "<script>alert('Invoice not found'); window.location='sales.php';</script>";
    exit();
}

// Fetch sale items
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

<style>
.invoice-card {
    max-width: 900px;
    margin: auto;
}
.invoice-header {
    border-bottom: 2px solid #ddd;
    padding-bottom: 10px;
}
.table th, .table td {
    vertical-align: middle !important;
}
</style>

<div class="container-fluid invoice-card">
    <div class="card shadow-sm">
        <div class="card-body">

            <!-- Header -->
            <div class="invoice-header d-flex justify-content-between align-items-center mb-3">
                <h3 class="m-0">
                    <i class="bi bi-receipt"></i> Invoice #<?= htmlspecialchars($sale['invoice_no']) ?>
                </h3>

                <?php if ($sale['is_refunded']): ?>
                    <span class="badge bg-danger fs-6 px-3 py-2">
                        Refunded
                    </span>
                <?php endif; ?>
            </div>

            <!-- Invoice Info -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <h6 class="text-muted">Customer</h6>
                    <p class="fw-bold"><?= htmlspecialchars($sale['customer_name'] ?? 'Walk-in Customer') ?></p>

                    <h6 class="text-muted">Payment Method</h6>
                    <p class="fw-bold"><?= ucfirst($sale['payment_method']) ?></p>
                </div>

                <div class="col-md-6">
                    <h6 class="text-muted">Cashier</h6>
                    <p class="fw-bold"><?= htmlspecialchars($sale['cashier_name']) ?></p>

                    <h6 class="text-muted">Date</h6>
                    <p class="fw-bold"><?= $sale['created_at'] ?></p>
                </div>
            </div>

            <!-- Item Table -->
            <div class="table-responsive mb-4">
                <table class="table table-bordered table-hover table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th>Product</th>
                            <th class="text-end">Price</th>
                            <th class="text-center">Qty</th>
                            <th class="text-center">Discount (%)</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($item = $items->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars($item['product_name']) ?></td>
                                <td class="text-end"><?= number_format($item['price'], 2) ?></td>
                                <td class="text-center"><?= $item['qty'] ?></td>
                                <td class="text-center"><?= $item['discount'] ?></td>
                                <td class="text-end"><?= number_format($item['total'], 2) ?></td>
                            </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- Summary -->
            <div class="row justify-content-end">
                <div class="col-md-5">
                    <ul class="list-group mb-3">
                        <li class="list-group-item d-flex justify-content-between">
                            <strong>Bill Discount:</strong>
                            <span><?= number_format($sale['bill_discount'], 2) ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between">
                            <strong>Bill Tax:</strong>
                            <span><?= number_format($sale['bill_tax'], 2) ?></span>
                        </li>
                        <li class="list-group-item d-flex justify-content-between bg-light">
                            <strong class="fs-5">Total Amount:</strong>
                            <strong class="fs-5"><?= number_format($sale['total'], 2) ?></strong>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Refund Section -->
            <?php if ($sale['is_refunded']): ?>
                <div class="alert alert-danger mt-3">
                    <strong>Refunded:</strong>  
                    <?= number_format($sale['total'], 2) ?>  
                    by <strong><?= $sale['refunded_by_name'] ?></strong>  
                    on <?= $sale['refunded_at'] ?>
                </div>
            <?php endif; ?>

            <!-- Buttons -->
            <div class="text-end mt-4">
                <a href="invoice_print.php?id=<?= $sale['id'] ?>" target="_blank" class="btn btn-success btn-lg">
                    <i class="bi bi-printer"></i> Print Invoice
                </a>

                <a href="sales.php" class="btn btn-secondary btn-lg">
                    <i class="bi bi-arrow-left-circle"></i> Back
                </a>
            </div>

        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
