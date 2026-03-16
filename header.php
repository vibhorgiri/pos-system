<?php
$required_role = 'cashier';
include_once '../auth/auth_check.php';
include_once '../config/db.php';
include_once '../includes/header.php';
include_once '../includes/sidebar.php';

// Fetch sales that are not refunded
$sales = $conn->query("SELECT s.*, c.name AS customer_name 
                       FROM sales s
                       LEFT JOIN customers c ON s.customer_id=c.id
                       WHERE s.is_refunded=0
                       ORDER BY s.created_at DESC");
?>

<div class="container-fluid">
    <h2 class="mb-4">Refunds / Returns</h2>

    <div class="card">
        <div class="card-body">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Bill ID</th>
                        <th>Customer</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php if($sales->num_rows>0): ?>
                    <?php while($row = $sales->fetch_assoc()): ?>
                        <tr>
                            <td><?= $row['bill_id'] ?></td>
                            <td><?= $row['customer_name'] ?? 'Walk-in' ?></td>
                            <td><?= number_format($row['total'],2) ?></td>
                            <td><?= $row['payment_method'] ?></td>
                            <td><?= $row['created_at'] ?></td>
                            <td>
                                <button onclick="refundSale(<?= $row['id'] ?>)" class="btn btn-sm btn-danger">Refund</button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr><td colspan="6" class="text-center">No refundable sales</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function refundSale(id){
    if(!confirm('Are you sure you want to refund this sale?')) return;

    $.post('../api/process_refund.php', {sale_id: id}, function(resp){
        if(resp.status){
            alert('Sale refunded successfully!');
            location.reload();
        } else {
            alert(resp.message);
        }
    }, 'json');
}
</script>

<?php include '../includes/footer.php'; ?>
