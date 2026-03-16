<?php
// Both cashier and admin can access
include_once '../auth/auth_check.php';
include_once '../config/db.php';
include_once '../includes/header.php';
include_once '../includes/sidebar.php';

// Fetch existing settings
$settings = $conn->query("SELECT * FROM settings LIMIT 1")->fetch_assoc();

// Handle form submission
if($_SERVER['REQUEST_METHOD'] == 'POST'){
    $tax = floatval($_POST['tax'] ?? 0);
    $discount = floatval($_POST['discount'] ?? 0);
    $company_name = $conn->real_escape_string($_POST['company_name'] ?? '');

    if($conn->query("UPDATE settings SET tax=$tax, discount=$discount, company_name='$company_name'")){
        echo "<div class='alert alert-success'>Settings updated successfully!</div>";
        $settings['tax'] = $tax;
        $settings['discount'] = $discount;
        $settings['company_name'] = $company_name;
    } else {
        echo "<div class='alert alert-danger'>Failed to update settings</div>";
    }
}
?>

<div class="container-fluid">
    <h2>Settings</h2>
    <form method="POST">
        <div class="mb-3">
            <label>Default Tax (%)</label>
            <input type="number" step="0.01" name="tax" class="form-control" value="<?= $settings['tax'] ?>">
        </div>
        <div class="mb-3">
            <label>Default Discount (%)</label>
            <input type="number" step="0.01" name="discount" class="form-control" value="<?= $settings['discount'] ?>">
        </div>
        <div class="mb-3">
            <label>Company Name</label>
            <input type="text" name="company_name" class="form-control" value="<?= $settings['company_name'] ?>">
        </div>
        <button type="submit" class="btn btn-primary">Save Settings</button>
    </form>
</div>

<?php include '../includes/footer.php'; ?>
