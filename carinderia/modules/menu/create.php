<?php
// modules/menu/create.php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/csrf.php';
require_once '../../includes/validate.php';
require_once '../../includes/functions.php';
require_once '../../includes/layout.php';

requireAdmin();

$conn = getDbConnection();
$errors = [];
$data = [];

// Load inventory for dropdown
$inventory = $conn->query("SELECT inventory_id, item_name FROM inventory ORDER BY item_name")->fetch_all(MYSQLI_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $data = [
        'item_name'      => trim($_POST['item_name'] ?? ''),
        'category'       => $_POST['category'] ?? '',
        'price'          => $_POST['price'] ?? '',
        'stock_quantity' => $_POST['stock_quantity'] ?? 0,
        'inventory_id'   => !empty($_POST['inventory_id']) ? (int)$_POST['inventory_id'] : null,
    ];
    $errors = validateMenu($data);

    if (empty($errors)) {
        $stmt = $conn->prepare("INSERT INTO menu (item_name, category, price, stock_quantity, inventory_id) VALUES (?,?,?,?,?)");
        $stmt->bind_param("ssdii", $data['item_name'], $data['category'], $data['price'], $data['stock_quantity'], $data['inventory_id']);
        $stmt->execute();
        $stmt->close();
        $conn->close();
        setFlash('success', 'Menu item added successfully.');
        header('Location: ' . BASE_URL . '/modules/menu/index.php');
        exit();
    }
}
$conn->close();

$pageTitle  = 'Add Menu Item';
$activePage = 'menu';
?>

<?php showFlash(); ?>

<div class="page-header">
    <h2>Add Menu Item</h2>
    <a href="<?php echo BASE_URL; ?>/modules/menu/index.php" class="btn btn-outline">← Back</a>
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
                <input type="text" name="item_name" value="<?php echo htmlspecialchars($data['item_name'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label>Category *</label>
                <select name="category" required>
                    <option value="">-- Select --</option>
                    <?php foreach (['meal','drinks','snacks','desserts'] as $cat): ?>
                    <option value="<?php echo $cat; ?>" <?php echo ($data['category'] ?? '') === $cat ? 'selected' : ''; ?>>
                        <?php echo ucfirst($cat); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Price (₱) *</label>
                <input type="number" name="price" step="0.01" min="0" value="<?php echo htmlspecialchars($data['price'] ?? ''); ?>" required>
            </div>
            <div class="form-group">
                <label>Stock Quantity *</label>
                <input type="number" name="stock_quantity" min="0" value="<?php echo htmlspecialchars($data['stock_quantity'] ?? 0); ?>" required>
            </div>
            <div class="form-group full">
                <label>Linked Inventory Item (optional)</label>
                <select name="inventory_id">
                    <option value="">-- None --</option>
                    <?php foreach ($inventory as $inv): ?>
                    <option value="<?php echo $inv['inventory_id']; ?>" <?php echo ($data['inventory_id'] ?? '') == $inv['inventory_id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($inv['item_name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <div class="flex-gap mt-3">
            <button type="submit" class="btn btn-primary">Save Item</button>
            <a href="<?php echo BASE_URL; ?>/modules/menu/index.php" class="btn btn-secondary">Cancel</a>
        </div>
    </form>
</div>

<?php require_once '../../includes/layout_end.php'; ?>