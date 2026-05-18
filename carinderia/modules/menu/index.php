<?php
// modules/menu/index.php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/layout.php';

requireLogin();

$conn = getDbConnection();

$search   = trim($_GET['search'] ?? '');
$category = $_GET['category'] ?? '';
$page     = max(1, (int)($_GET['page'] ?? 1));
$perPage  = 10;

$where  = "WHERE 1=1";
$params = [];
$types  = '';

if ($search) {
    $where  .= " AND m.item_name LIKE ?";
    $params[] = "%$search%";
    $types   .= 's';
}
if ($category) {
    $where  .= " AND m.category = ?";
    $params[] = $category;
    $types   .= 's';
}

// Count
$countSql = "SELECT COUNT(*) as total FROM menu m $where";
$stmt = $conn->prepare($countSql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$pager  = paginate($total, $perPage, $page);
$offset = $pager['offset'];

// Fetch
$sql  = "SELECT m.*, i.item_name as ingredient FROM menu m LEFT JOIN inventory i ON m.inventory_id = i.inventory_id $where ORDER BY m.category, m.item_name LIMIT ? OFFSET ?";
$p    = array_merge($params, [$perPage, $offset]);
$t    = $types . 'ii';
$stmt = $conn->prepare($sql);
$stmt->bind_param($t, ...$p);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

$baseUrl = BASE_URL . '/modules/menu/index.php?search=' . urlencode($search) . '&category=' . urlencode($category);

$pageTitle  = 'Menu';
$activePage = 'menu';
?>

<?php showFlash(); ?>

<div class="page-header">
    <h2>Menu Items</h2>
    <?php if (isAdmin()): ?>
    <a href="<?php echo BASE_URL; ?>/modules/menu/create.php" class="btn btn-primary">+ Add Item</a>
    <?php endif; ?>
</div>

<div class="card">
    <form method="GET" class="search-bar">
        <input type="text" name="search" placeholder="Search menu..." value="<?php echo htmlspecialchars($search); ?>">
        <select name="category">
            <option value="">All Categories</option>
            <option value="meal" <?php echo $category==='meal' ? 'selected' : ''; ?>>Meal</option>
            <option value="drinks" <?php echo $category==='drinks' ? 'selected' : ''; ?>>Drinks</option>
            <option value="snacks" <?php echo $category==='snacks' ? 'selected' : ''; ?>>Snacks</option>
            <option value="desserts" <?php echo $category==='desserts' ? 'selected' : ''; ?>>Desserts</option>
        </select>
        <button type="submit" class="btn btn-secondary">Filter</button>
        <a href="<?php echo BASE_URL; ?>/modules/menu/index.php" class="btn btn-outline">Reset</a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Item Name</th>
                    <th>Category</th>
                    <th>Price</th>
                    <th>Stock</th>
                    <th>Linked Ingredient</th>
                    <th>Added</th>
                    <?php if (isAdmin()): ?>
                    <th>Actions</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php if ($items): ?>
                    <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?php echo $item['menu_id']; ?></td>
                        <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                        <td><span class="badge badge-info"><?php echo htmlspecialchars($item['category']); ?></span></td>
                        <td><?php echo formatMoney($item['price']); ?></td>
                        <td>
                            <?php if ($item['stock_quantity'] > 5): ?>
                                <span class="badge badge-success"><?php echo $item['stock_quantity']; ?></span>
                            <?php elseif ($item['stock_quantity'] > 0): ?>
                                <span class="badge badge-warning"><?php echo $item['stock_quantity']; ?></span>
                            <?php else: ?>
                                <span class="badge badge-danger">Out</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo htmlspecialchars($item['ingredient'] ?? '—'); ?></td>
                        <td><?php echo formatDateShort($item['created_at']); ?></td>
                        <?php if (isAdmin()): ?>
                        <td class="flex-gap">
                            <a href="<?php echo BASE_URL; ?>/modules/menu/edit.php?id=<?php echo $item['menu_id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                            <a href="<?php echo BASE_URL; ?>/modules/menu/delete.php?id=<?php echo $item['menu_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Delete this item?')">Delete</a>
                        </td>
                        <?php endif; ?>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="text-center text-muted">No menu items found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php echo renderPagination($pager, $baseUrl); ?>
</div>

<?php require_once '../../includes/layout_end.php'; ?>