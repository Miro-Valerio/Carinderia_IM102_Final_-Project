<?php
// modules/inventory/edit.php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/csrf.php';
require_once '../../includes/validate.php';
require_once '../../includes/functions.php';
require_once '../../includes/layout.php';

requireAdmin();

$id   = (int)($_GET['id'] ?? 0);
$conn = getDbConnection();
$stmt = $conn->prepare("SELECT * FROM inventory WHERE inventory_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$item = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$item) {
    $conn->close();
    setFlash('error', 'Item not found.');
    header('Location: ' . BASE_URL . '/modules/inventory/index.php');
    exit();
}

$errors = [];
$data = $item;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $data = [
        'item_name'    => trim($_POST['item_name'] ?? ''),
        'quantity'     => $_POST['quantity'] ?? '',
        'unit'         => trim($_POST['unit'] ?? ''),
        'stock_status' => $_POST['stock_status'] ?? 'available',
    ];
    $errors = validateInventory($data);

    if (empty($errors)) {
        $stmt = $conn->prepare("UPDATE inventory SET item_name=?, quantity=?, unit=?, stock_status=? WHERE inventory_id=?");
        $stmt->bind_param("sdssi", $data['item_name'], $data['quantity'], $data['unit'], $data['stock_status'], $id);
        $stmt->execute();
        $stmt->close();
        $conn->close();
        setFlash('success', 'Inventory item updated.');
        header('Location: ' . BASE_URL . '/modules/inventory/index.php');
        exit();
    }
}
$conn->close();

$pageTitle  = 'Edit Inventory Item';
$activePage = 'inventory';
?>

<?php showFlash(); ?>

<div class="page-header">
    <h2>Edit: <?php echo htmlspecialchars($item['item_name']); ?></h2>
    <a href="<?php echo BASE_URL; ?>/modules/inventory/index.php" class="btn btn-outline">← Back</a>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger">
    <?php foreach ($errors as $e): ?><div><?php echo htmlspecialchars($e); ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<div class="card">
    <form method="POST">
        <?php echo csrfInput(); ?>
        <div class="form-grid">
            <div class="form-group">
                <label>Item Name *</label>
                <input type="text" name="item_name" value="<?php echo htmlspecialchars($data['item_name']); ?>" required>
            </div>
            <div class="form-group">
                <label>Quantity *</label>
                <input type="number" name="quantity" step="0.01" min="0" value="<?php echo htmlspecialchars($data['quantity']); ?>" required>
            </div>
            <div class="form-group">
                <label>Unit *</label>
                <input type="text" name="unit" value="<?php echo htmlspecialchars($data['unit']); ?>" required>
            </div>
            <div class="form-group">
                <label>Stock Status</label>
                <select name="stock_status">
                    <option value="available" <?php echo $data['stock_status']==='available'?'selected':''; ?>>Available</option>
                    <option value="low" <?php echo $data['stock_status']==='low'?'selected':''; ?>>Low</option>
                    <option value="out_of_stock" <?php echo $data['stock_status']==='out_of_stock'?'selected':''; ?>>Out of Stock</option>
                </select>
            </div>
        </div>
        <div class="flex-gap mt-3">
            <button type="submit" class="btn btn-primary">Update</button>
            <a href="<?php echo BASE_URL; ?>/modules/inventory/index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once '../../includes/layout_end.php'; ?>