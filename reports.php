<?php
$required_roles = ['admin'];
include_once '../auth/auth_check.php';
include_once '../config/db.php';
include_once '../includes/header.php';
include_once '../includes/sidebar.php';

if(!isset($_GET['id'])){
    echo "Product ID missing";
    exit();
}

$id = intval($_GET['id']);

// Fetch product
$product = $conn->query("SELECT * FROM products WHERE id=$id")->fetch_assoc();
if(!$product){
    echo "Product not found";
    exit();
}

// Handle form submission
if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $name = $conn->real_escape_string($_POST['name']);
    $category_id = intval($_POST['category_id']);
    $description = $conn->real_escape_string($_POST['description']);
    $price = floatval($_POST['price']);
    $stock = intval($_POST['stock']);
    $discount = floatval($_POST['product_discount']);

    $stmt = $conn->prepare("UPDATE products SET name=?, category_id=?, description=?, price=?, stock=?, product_discount=? WHERE id=?");
    $stmt->bind_param("sisddii", $name, $category_id, $description, $price, $stock, $discount, $id);

    if($stmt->execute()){
        echo "<script>alert('Product updated successfully'); window.location='products.php';</script>";
        exit();
    } else {
        $error = "Error updating product: " . $conn->error;
    }
}

// Fetch categories
$categories = $conn->query("SELECT id, name FROM categories ORDER BY name ASC");
?>

<div class="container-fluid">
    <h2 class="mb-4">Edit Product</h2>

    <?php if(!empty($error)): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="card-body">
            <form method="POST">
                <div class="mb-3">
                    <label>Product Name</label>
                    <input type="text" name="name" class="form-control" value="<?= htmlspecialchars($product['name']) ?>" required>
                </div>

                <div class="mb-3">
                    <label>Category</label>
                    <select name="category_id" class="form-select" required>
                        <option value="">Select Category</option>
                        <?php while($c = $categories->fetch_assoc()): ?>
                            <option value="<?= $c['id'] ?>" <?= $c['id']==$product['category_id']?'selected':'' ?>><?= htmlspecialchars($c['name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label>Description <small>(Optional)</small></label>
                    <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($product['description']) ?></textarea>
                </div>

                <div class="mb-3">
                    <label>Price</label>
                    <input type="number" step="1" min="0" name="price" class="form-control" value="<?= $product['price'] ?>" required>
                    <small class="text-muted">You can type decimals like 10.99, use arrows to increment/decrement by 1.</small>
                </div>

                <div class="mb-3">
                    <label>Stock</label>
                    <input type="number" step="1" min="0" name="stock" class="form-control" value="<?= $product['stock'] ?>" required>
                </div>

                <div class="mb-3">
                    <label>Discount (%) <small>(Optional)</small></label>
                    <input type="number" step="1" min="0" name="discount" class="form-control" value="<?= $product['product_discount'] ?>">
                </div>

                <button type="submit" class="btn btn-primary">Update Product</button>
                <a href="products.php" class="btn btn-secondary">Back</a>
            </form>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
