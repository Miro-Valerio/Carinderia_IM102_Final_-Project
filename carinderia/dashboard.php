<?php
// dashboard.php
session_start();
require_once 'includes/config.php';
require_once 'includes/auth.php';
require_once 'includes/functions.php';
require_once 'includes/layout.php';

requireLogin();

$conn = getDbConnection();

// Stats
$todayDate = date('Y-m-d');

// Total sales today
$stmt = $conn->prepare("SELECT COALESCE(SUM(t.payment_amount),0) as total FROM transactions t JOIN orders o ON t.order_id = o.order_id WHERE t.payment_status='paid' AND DATE(t.created_at) = ?");
$stmt->bind_param("s", $todayDate);
$stmt->execute();
$salesToday = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Total sales this month
$thisMonth = date('Y-m');
$stmt = $conn->prepare("SELECT COALESCE(SUM(payment_amount),0) as total FROM transactions WHERE payment_status='paid' AND DATE_FORMAT(created_at,'%Y-%m') = ?");
$stmt->bind_param("s", $thisMonth);
$stmt->execute();
$salesMonth = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Total orders today
$stmt = $conn->prepare("SELECT COUNT(*) as total FROM orders WHERE DATE(created_at) = ?");
$stmt->bind_param("s", $todayDate);
$stmt->execute();
$ordersToday = $stmt->get_result()->fetch_assoc()['total'];
$stmt->close();

// Pending orders
$result = $conn->query("SELECT COUNT(*) as total FROM orders WHERE order_status='pending'");
$pendingOrders = $result->fetch_assoc()['total'];

// Low stock items
$result = $conn->query("SELECT COUNT(*) as total FROM inventory WHERE stock_status IN ('low','out_of_stock')");
$lowStock = $result->fetch_assoc()['total'];

// Recent orders
$result = $conn->query("SELECT o.order_id, o.customer_name, o.total_amount, o.order_status, o.created_at, u.fullname
    FROM orders o JOIN users u ON o.user_id = u.user_id
    ORDER BY o.created_at DESC LIMIT 8");
$recentOrders = $result->fetch_all(MYSQLI_ASSOC);

// Sales last 7 days
$salesChart = [];
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-$i days"));
    $label = date('D', strtotime($d));
    $stmt = $conn->prepare("SELECT COALESCE(SUM(t.payment_amount),0) as total FROM transactions t WHERE t.payment_status='paid' AND DATE(t.created_at)=?");
    $stmt->bind_param("s", $d);
    $stmt->execute();
    $salesChart[] = ['label' => $label, 'total' => (float)$stmt->get_result()->fetch_assoc()['total']];
    $stmt->close();
}
$maxSales = max(array_column($salesChart, 'total')) ?: 1;

// Top menu items
$result = $conn->query("SELECT m.item_name, SUM(oi.quantity) as sold FROM order_items oi JOIN menu m ON oi.menu_id = m.menu_id GROUP BY oi.menu_id ORDER BY sold DESC LIMIT 5");
$topItems = $result->fetch_all(MYSQLI_ASSOC);

$conn->close();

$pageTitle = 'Dashboard';
$activePage = 'dashboard';
?>

<?php showFlash(); ?>

<div class="stats-grid">
    <div class="stat-card accent">
        <div class="label">Today's Sales</div>
        <div class="value"><?php echo formatMoney($salesToday); ?></div>
        <div class="sub"><?php echo $todayDate; ?></div>
    </div>
    <div class="stat-card green">
        <div class="label">Monthly Sales</div>
        <div class="value"><?php echo formatMoney($salesMonth); ?></div>
        <div class="sub"><?php echo date('F Y'); ?></div>
    </div>
    <div class="stat-card yellow">
        <div class="label">Orders Today</div>
        <div class="value"><?php echo $ordersToday; ?></div>
        <div class="sub"><?php echo $pendingOrders; ?> pending</div>
    </div>
    <div class="stat-card red">
        <div class="label">Low Stock Items</div>
        <div class="value"><?php echo $lowStock; ?></div>
        <div class="sub">Needs attention</div>
    </div>
</div>

<div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;margin-bottom:20px;">
    <!-- Sales Chart -->
    <div class="card">
        <div class="card-title">Sales – Last 7 Days</div>
        <div class="chart-bar-wrap">
            <?php foreach ($salesChart as $day): ?>
            <div class="chart-bar-item">
                <div class="chart-bar-label">
                    <span><?php echo htmlspecialchars($day['label']); ?></span>
                    <span><?php echo formatMoney($day['total']); ?></span>
                </div>
                <div class="chart-bar-track">
                    <div class="chart-bar-fill" style="width:<?php echo round(($day['total']/$maxSales)*100); ?>%"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Top Items -->
    <div class="card">
        <div class="card-title">Top Selling Items</div>
        <?php if ($topItems): ?>
        <div class="chart-bar-wrap">
            <?php $maxSold = max(array_column($topItems, 'sold')) ?: 1; ?>
            <?php foreach ($topItems as $item): ?>
            <div class="chart-bar-item">
                <div class="chart-bar-label">
                    <span><?php echo htmlspecialchars($item['item_name']); ?></span>
                    <span><?php echo $item['sold']; ?> sold</span>
                </div>
                <div class="chart-bar-track">
                    <div class="chart-bar-fill" style="width:<?php echo round(($item['sold']/$maxSold)*100); ?>%;background:var(--secondary)"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <p class="text-muted text-small">No sales data yet.</p>
        <?php endif; ?>
    </div>
</div>

<!-- Recent Orders -->
<div class="card">
    <div class="flex-between mb-1">
        <div class="card-title" style="border:none;margin:0;padding:0;">Recent Orders</div>
        <a href="<?php echo BASE_URL; ?>/modules/orders/index.php" class="btn btn-sm btn-outline">View All</a>
    </div>
    <div class="table-wrap mt-2">
        <table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Customer</th>
                    <th>Amount</th>
                    <th>Status</th>
                    <th>Staff</th>
                    <th>Time</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($recentOrders): ?>
                    <?php foreach ($recentOrders as $o): ?>
                    <tr>
                        <td>#<?php echo $o['order_id']; ?></td>
                        <td><?php echo htmlspecialchars($o['customer_name']); ?></td>
                        <td><?php echo formatMoney($o['total_amount']); ?></td>
                        <td><?php echo getOrderStatusLabel($o['order_status']); ?></td>
                        <td><?php echo htmlspecialchars($o['fullname']); ?></td>
                        <td><?php echo formatDate($o['created_at']); ?></td>
                        <td>
                            <a href="<?php echo BASE_URL; ?>/modules/orders/view.php?id=<?php echo $o['order_id']; ?>" class="btn btn-sm btn-outline">View</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr><td colspan="7" class="text-center text-muted">No orders yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once 'includes/layout_end.php'; ?>