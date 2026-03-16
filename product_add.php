<?php
$required_roles = ['admin','cashier'];
include_once '../auth/auth_check.php';
include_once '../config/db.php';
include_once '../includes/header.php';
include_once '../includes/sidebar.php';
?>

<div class="container-fluid py-3">
    <h2 class="mb-4"><i class="bi bi-box-seam me-2"></i> Products</h2>

    <div class="mb-3">
        <a href="product_add.php" class="btn btn-success">
            <i class="bi bi-plus-circle me-1"></i> Add New Product
        </a>
    </div>

    <!-- Filter Form -->
    <div class="card mb-3 pos-card p-3">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label fw-semibold">Search</label>
                <input type="text" name="search" class="form-control" placeholder="Search by product name" value="<?= $_GET['search'] ?? '' ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold">Category</label>
                <select name="category_id" class="form-select">
                    <option value="">All Categories</option>
                    <?php
                    $categories = $conn->query("SELECT id, name FROM categories ORDER BY name ASC");
                    while($c = $categories->fetch_assoc()){
                        $selected = (isset($_GET['category_id']) && $_GET['category_id']==$c['id']) ? 'selected' : '';
                        echo "<option value='{$c['id']}' $selected>{$c['name']}</option>";
                    }
                    ?>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-primary me-2">
                    <i class="bi bi-funnel-fill me-1"></i> Filter
                </button>
                <a href="products.php" class="btn btn-secondary">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Products Table -->
    <div class="card pos-card p-3">
        <div class="table-responsive">
            <table class="table table-bordered table-striped align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Description</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Stock</th>
                        <th>Discount (%)</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                <?php
                // Build filters
                $where = [];
                if(!empty($_GET['search'])){
                    $search = $conn->real_escape_string($_GET['search']);
                    $where[] = "p.name LIKE '%$search%'";
                }
                if(!empty($_GET['category_id'])){
                    $category_id = intval($_GET['category_id']);
                    $where[] = "p.category_id = $category_id";
                }

                $where_sql = '';
                if(count($where) > 0){
                    $where_sql = 'WHERE ' . implode(' AND ', $where);
                }

                $query = "SELECT p.*, c.name AS category_name
                          FROM products p
                          LEFT JOIN categories c ON p.category_id = c.id
                          $where_sql
                          ORDER BY p.id DESC
                          LIMIT 200";
                $result = $conn->query($query);

                if($result->num_rows > 0){
                    while($row = $result->fetch_assoc()){
                        echo "<tr>
                            <td>{$row['id']}</td>
                            <td>{$row['name']}</td>
                            <td>".htmlspecialchars($row['description'] ?? '')."</td>
                            <td>".($row['category_name'] ?? 'N/A')."</td>
                            <td>".number_format($row['price'],2)."</td>
                            <td>{$row['stock']}</td>
                            <td>{$row['product_discount']}</td>
                            <td>
                                <a href='product_edit.php?id={$row['id']}' class='btn btn-sm btn-primary me-1'>
                                    <i class='bi bi-pencil-square'></i>
                                </a>
                                <a href='product_delete.php?id={$row['id']}' class='btn btn-sm btn-danger' onclick=\"return confirm('Are you sure?')\">
                                    <i class='bi bi-trash'></i>
                                </a>
                            </td>
                        </tr>";
                    }
                } else {
                    echo "<tr><td colspan='8' class='text-center text-muted py-3'>No products found</td></tr>";
                }
                ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
