<?php
// modules/orders/index.php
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
    $where  .= " AND (o.customer_name LIKE ? OR o.order_id LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types   .= 'ss';
}
if ($status) {
    $where  .= " AND o.order_status = ?";
    $params[] = $status;
    $types   .= 's';
}

$countSql = "SELECT COUNT(*) as total FROM orders o $where";
$stmt = $conn->prepare($countSql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$pager  = paginate($total, $perPage, $page);
$offset = $pager['offset'];

$sql  = "SELECT o.*, u.fullname FROM orders o JOIN users u ON o.user_id = u.user_id $where ORDER BY o.created_at DESC LIMIT ? OFFSET ?";
$p    = array_merge($params, [$perPage, $offset]);
$t    = $types . 'ii';
$stmt = $conn->prepare($sql);
$stmt->bind_param($t, ...$p);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$conn->close();

$baseUrl = BASE_URL . '/modules/orders/index.php?search=' . urlencode($search) . '&status=' . urlencode($status);

$pageTitle  = 'Orders';
$activePage = 'orders';
?>

<?php showFlash(); ?>

<div class="page-header">
    <h2>Orders</h2>
    <a href="<?php echo BASE_URL; ?>/modules/orders/create.php" class="btn btn-primary">+ New Order</a>
</div>

<div class="card">
    <form method="GET" class="search-bar">
        <input type="text" name="search" placeholder="Search orders..." value="<?php echo htmlspecialchars($search); ?>">
        <select name="status">
            <option value="">All Status</option>
            <option value="pending" <?php echo $status==='pending'?'selected':''; ?>>Pending</option>
            <option value="completed" <?php echo $status==='completed'?'selected':''; ?>>Completed</option>
            <option value="cancelled" <?php echo $status==='cancelled'?'selected':''; ?>>Cancelled</option>
        </select>
        <button type="submit" class="btn btn-secondary">Filter</button>
        <a href="<?php echo BASE_URL; ?>/modules/orders/index.php" class="btn btn-outline">Reset</a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Customer</th>
                    <th>Total</th>
                    <th>Status</th>
                    <th>Staff</th>
                    <th>Date</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($orders): ?>
                    <?php foreach ($orders as $o): ?>
                    <tr>
                        <td>#<?php echo $o['order_id']; ?></td>
                        <td><?php echo htmlspecialchars($o['customer_name']); ?></td>
                        <td><?php echo formatMoney($o['total_amount']); ?></td>
                        <td><?php echo getOrderStatusLabel($o['order_status']); ?></td>
                        <td><?php echo htmlspecialchars($o['fullname']); ?></td>
                        <td><?php echo formatDate($o['created_at']); ?></td>
                        <td class="flex-gap">
                            <a href="<?php echo BASE_URL; ?>/modules/orders/view.php?id=<?php echo $o['order_id']; ?>" class="btn btn-sm btn-outline">View</a>
                            <?php if ($o['order_status'] === 'pending'): ?>
                            <a href="<?php echo BASE_URL; ?>/modules/orders/edit.php?id=<?php echo $o['order_id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                            <?php endif; ?>
                            <?php if (isAdmin()): ?>
                            <a href="<?php echo BASE_URL; ?>/modules/orders/delete.php?id=<?php echo $o['order_id']; ?>" class="btn btn-sm btn-danger" onclick="return confirm('Cancel this order?')">Cancel</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="text-center text-muted">No orders found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php echo renderPagination($pager, $baseUrl); ?>
</div>

<?php require_once '../../includes/layout_end.php'; ?>