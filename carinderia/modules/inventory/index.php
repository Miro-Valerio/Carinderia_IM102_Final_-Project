<?php
// modules/inventory/index.php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/layout.php';

requireLogin();

$conn = getDbConnection();

$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
$page   = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$where  = "WHERE 1=1";
$params = [];
$types  = '';

if ($search) {
    $where  .= " AND item_name LIKE ?";
    $params[] = "%$search%";
    $types   .= 's';
}
if ($status) {
    $where  .= " AND stock_status = ?";
    $params[] = $status;
    $types   .= 's';
}

$countSql = "SELECT COUNT(*) as total FROM inventory $where";
$stmt = $conn->prepare($countSql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$pager  = paginate($total, $perPage, $page);
$offset = $pager['offset'];

$sql  = "SELECT * FROM inventory $where ORDER BY item_name LIMIT ? OFFSET ?";
$p    = array_merge($params, [$perPage, $offset]);
$t    = $types . 'ii';
$stmt = $conn->prepare($sql);
$stmt->bind_param($t, ...$p);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

$baseUrl = BASE_URL . '/modules/inventory/index.php?search=' . urlencode($search) . '&status=' . urlencode($status);
$pageTitle  = 'Inventory';
$activePage = 'inventory';
?>

<?php showFlash(); ?>

<div class="page-header">
    <h2>Inventory</h2>
    <?php if (isAdmin()): ?>
    <a href="<?php echo BASE_URL; ?>/modules/inventory/create.php" class="btn btn-primary">+ Add Item</a>
    <?php endif; ?>
</div>

<div class="card">
    <form method="GET" class="search-bar">
        <input type="text" name="search" placeholder="Search inventory..." value="<?php echo htmlspecialchars($search); ?>">
        <select name="status">
            <option value="">All Status</option>
            <option value="available" <?php echo $status==='available'?'selected':''; ?>>Available</option>
            <option value="low" <?php echo $status==='low'?'selected':''; ?>>Low</option>
            <option value="out_of_stock" <?php echo $status==='out_of_stock'?'selected':''; ?>>Out of Stock</option>
        </select>
        <button type="submit" class="btn btn-secondary">Filter</button>
        <a href="<?php echo BASE_URL; ?>/modules/inventory/index.php" class="btn btn-outline">Reset</a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Item Name</th>
                    <th>Quantity</th>
                    <th>Unit</th>
                    <th>Status</th>
                    <th>Last Updated</th>
                    <?php if (isAdmin()): ?>
                    <th>Actions</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($items): ?>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?php echo $item['inventory_id']; ?></td>
                        <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                        <td><?php echo number_format($item['quantity'], 2); ?></td>
                        <td><?php echo htmlspecialchars($item['unit']); ?></td>
                        <td><?php echo getStockStatusLabel($item['stock_status']); ?></td>
                        <td><?php echo formatDate($item['updated_at']); ?></td>
                        <?php if (isAdmin()): ?>
                        <td class="flex-gap">
                            <a href="<?php echo BASE_URL; ?>/modules/inventory/edit.php?id=<?php echo $item['inventory_id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                            <a href="<?php echo BASE_URL; ?>/modules/inventory/delete.php?id=<?php echo $item['inventory_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this inventory item?')">Delete</a>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="text-center text-muted">No inventory items found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php echo renderPagination($pager, $baseUrl); ?>
</div>

<?php require_once '../../includes/layout_end.php'; ?>