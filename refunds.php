<?php
$required_roles = ['admin','cashier'];
include_once '../auth/auth_check.php';
include_once '../config/db.php';
include_once '../includes/header.php';
include_once '../includes/sidebar.php';
?>

<style>
    .invoices-section-title {
        font-weight: 600;
        font-size: 1.2rem;
        margin-bottom: 15px;
        border-left: 4px solid #0d6efd;
        padding-left: 10px;
        color: #212529; /* Dark text */
    }

    .filter-card .form-control-sm,
    .filter-card .form-select-sm {
        height: calc(1.5em + 0.5rem + 2px);
        font-size: 0.85rem;
        padding: 0.25rem 0.5rem;
    }

    .filter-card .form-label.small {
        font-size: 0.85rem;
        margin-bottom: 0.25rem;
    }

    .filter-card .row.g-2 > [class*='col-'] {
        margin-bottom: 5px;
    }


    table.table thead th {
        background-color: #343a40;
        color: #fff;
    }

    table.table tbody tr:hover {
        background-color: #e9ecef;
    }

    .btn-view {
        font-size: 0.85rem;
        padding: 0.35rem 0.6rem;
    }

    @media(max-width: 768px){
        .filter-card .row > [class*='col-'] {
            margin-bottom: 10px;
        }
    }
</style>

<div class="container-fluid py-3">

    <h2 class="mb-4"><i class="bi bi-receipt me-2"></i>Invoices</h2>

    <!-- FILTER FORM -->
    <div class="card filter-card mb-4 p-3">
        <div class="invoices-section-title"><i class="bi bi-funnel me-2"></i> Filter Invoices</div>
        <form method="GET" class="row g-2 align-items-end">

            <div class="col-md-2">
                <label class="form-label fw-semibold small mb-1">Bill ID</label>
                <input type="text" name="bill_id" class="form-control form-control-sm" placeholder="Bill ID" value="<?= $_GET['bill_id'] ?? '' ?>">
            </div>

            <div class="col-md-2">
                <label class="form-label fw-semibold small mb-1">Invoice No</label>
                <input type="text" name="invoice_no" class="form-control form-control-sm" placeholder="Invoice No" value="<?= $_GET['invoice_no'] ?? '' ?>">
            </div>

            <div class="col-md-2">
                <label class="form-label fw-semibold small mb-1">Customer</label>
                <select name="customer_id" class="form-select form-select-sm">
                    <option value="">All Customers</option>
                    <?php
                    $customers = $conn->query("SELECT id, name FROM customers ORDER BY name ASC");
                    while($c = $customers->fetch_assoc()){
                        $selected = (isset($_GET['customer_id']) && $_GET['customer_id']==$c['id']) ? 'selected' : '';
                        echo "<option value='{$c['id']}' $selected>{$c['name']}</option>";
                    }
                    ?>
                </select>
            </div>

            <div class="col-md-2">
                <label class="form-label fw-semibold small mb-1">Start Date</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="<?= $_GET['start_date'] ?? '' ?>">
            </div>

            <div class="col-md-2">
                <label class="form-label fw-semibold small mb-1">End Date</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="<?= $_GET['end_date'] ?? '' ?>">
            </div>

            <div class="col-md-2 d-grid">
                <button type="submit" class="btn btn-primary btn-sm"><i class="bi bi-search me-1"></i> Filter</button>
                <a href="invoices.php" class="btn btn-secondary btn-sm mt-1"><i class="bi bi-arrow-counterclockwise me-1"></i> Reset</a>
            </div>

        </form>
    </div>


    <!-- INVOICES TABLE -->
    <div class="card mb-4 p-3">
        <div class="invoices-section-title"><i class="bi bi-card-list me-2"></i> Invoice List</div>
        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead>
                    <tr>
                        <th>Bill ID</th>
                        <th>Invoice No</th>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Payment Method</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                $where = [];
                if(!empty($_GET['bill_id'])){
                    $bill_id = $conn->real_escape_string($_GET['bill_id']);
                    $where[] = "s.bill_id LIKE '%$bill_id%'";
                }
                if(!empty($_GET['invoice_no'])){
                    $invoice_no = $conn->real_escape_string($_GET['invoice_no']);
                    $where[] = "s.invoice_no LIKE '%$invoice_no%'";
                }
                if(!empty($_GET['customer_id'])){
                    $customer_id = intval($_GET['customer_id']);
                    $where[] = "s.customer_id = $customer_id";
                }
                if(!empty($_GET['start_date'])){
                    $start = $conn->real_escape_string($_GET['start_date']);
                    $where[] = "DATE(s.created_at) >= '$start'";
                }
                if(!empty($_GET['end_date'])){
                    $end = $conn->real_escape_string($_GET['end_date']);
                    $where[] = "DATE(s.created_at) <= '$end'";
                }

                $where_sql = '';
                if(count($where) > 0){
                    $where_sql = 'WHERE ' . implode(' AND ', $where);
                }

                $query = "SELECT s.*, c.name AS customer_name 
                          FROM sales s
                          LEFT JOIN customers c ON s.customer_id = c.id
                          $where_sql
                          ORDER BY s.created_at DESC
                          LIMIT 100";
                $result = $conn->query($query);

                if($result->num_rows > 0){
                    while($row = $result->fetch_assoc()){
                        echo "<tr>
                            <td>{$row['bill_id']}</td>
                            <td>{$row['invoice_no']}</td>
                            <td>".($row['customer_name'] ?? 'Walk-in')."</td>
                            <td>".date('d M Y H:i', strtotime($row['created_at']))."</td>
                            <td>$".number_format($row['total'],2)."</td>
                            <td>{$row['payment_method']}</td>
                            <td><a href='invoice_view.php?id={$row['id']}' class='btn btn-sm btn-primary btn-view'>
                                <i class='bi bi-eye me-1'></i> View</a></td>
                        </tr>";
                    }
                } else {
                    echo "<tr><td colspan='7' class='text-center text-muted py-3'>No invoices found</td></tr>";
                }
                ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<?php include '../includes/footer.php'; ?>
