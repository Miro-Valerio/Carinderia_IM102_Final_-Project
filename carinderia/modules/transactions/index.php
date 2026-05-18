<?php
// modules/transactions/index.php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/functions.php';
require_once '../../includes/layout.php';

requireLogin();

$conn = getDbConnection();

$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
$method = $_GET['method'] ?? '';
$page   = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

$where  = "WHERE 1=1";
$params = [];
$types  = '';

if ($search) {
    $where  .= " AND (o.customer_name LIKE ? OR t.transaction_id LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $types   .= 'ss';
}
if ($status) {
    $where  .= " AND t.payment_status = ?";
    $params[] = $status;
    $types   .= 's';
}
if ($method) {
    $where  .= " AND t.payment_method = ?";
    $params[] = $method;
    $types   .= 's';
}

$countSql = "SELECT COUNT(*) as total FROM transactions t JOIN orders o ON t.order_id = o.order_id $where";
$stmt = $conn->prepare($countSql);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$total = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

$pager  = paginate($total, $perPage, $page);
$offset = $pager['offset'];

$sql  = "SELECT t.*, o.customer_name, o.total_amount FROM transactions t JOIN orders o ON t.order_id = o.order_id $where ORDER BY t.created_at DESC LIMIT ? OFFSET ?";
$p    = array_merge($params, [$perPage, $offset]);
$ty   = $types . 'ii';
$stmt = $conn->prepare($sql);
$stmt->bind_param($ty, ...$p);
$stmt->execute();
$txns = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Totals
$totalsResult = $conn->query("SELECT COALESCE(SUM(payment_amount),0) as total FROM transactions WHERE payment_status='paid'");
$totalPaid = $totalsResult->fetch_assoc()['total'];
$conn->close();

$baseUrl = BASE_URL . '/modules/transactions/index.php?search=' . urlencode($search) . '&status=' . urlencode($status) . '&method=' . urlencode($method);
$pageTitle  = 'Transactions';
$activePage = 'transactions';
?>

<?php showFlash(); ?>

<div class="page-header">
    <h2>Transactions</h2>
    <div style="font-size:13px;color:var(--text-muted);">Total Paid: <strong style="color:var(--success);"><?php echo formatMoney($totalPaid); ?></strong></div>
</div>

<div class="card">
    <form method="GET" class="search-bar">
        <input type="text" name="search" placeholder="Search..." value="<?php echo htmlspecialchars($search); ?>">
        <select name="status">
            <option value="">All Status</option>
            <option value="paid" <?php echo $status==='paid'?'selected':''; ?>>Paid</option>
            <option value="unpaid" <?php echo $status==='unpaid'?'selected':''; ?>>Unpaid</option>
            <option value="refunded" <?php echo $status==='refunded'?'selected':''; ?>>Refunded</option>
        </select>
        <select name="method">
            <option value="">All Methods</option>
            <option value="cash" <?php echo $method==='cash'?'selected':''; ?>>Cash</option>
            <option value="gcash" <?php echo $method==='gcash'?'selected':''; ?>>GCash</option>
            <option value="maya" <?php echo $method==='maya'?'selected':''; ?>>Maya</option>
        </select>
        <button type="submit" class="btn btn-secondary">Filter</button>
        <a href="<?php echo BASE_URL; ?>/modules/transactions/index.php" class="btn btn-outline">Reset</a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>#TXN</th>
                    <th>Order</th>
                    <th>Customer</th>
                    <th>Amount</th>
                    <th>Method</th>
                    <th>Status</th>
                    <th>Date</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($txns): ?>
                    <?php foreach ($txns as $t): ?>
                    <tr>
                        <td>#<?php echo $t['transaction_id']; ?></td>
                        <td><a href="<?php echo BASE_URL; ?>/modules/orders/view.php?id=<?php echo $t['order_id']; ?>">#<?php echo $t['order_id']; ?></a></td>
                        <td><?php echo htmlspecialchars($t['customer_name']); ?></td>
                        <td><?php echo formatMoney($t['payment_amount']); ?></td>
                        <td><span class="badge badge-info"><?php echo strtoupper(htmlspecialchars($t['payment_method'])); ?></span></td>
                        <td><?php echo getPaymentStatusLabel($t['payment_status']); ?></td>
                        <td><?php echo formatDate($t['created_at']); ?></td>
                        <td>
                            <a href="<?php echo BASE_URL; ?>/modules/transactions/view.php?id=<?php echo $t['transaction_id']; ?>" class="btn btn-sm btn-outline">View</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="8" class="text-center text-muted">No transactions found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php echo renderPagination($pager, $baseUrl); ?>
</div>

<?php require_once '../../includes/layout_end.php'; ?>