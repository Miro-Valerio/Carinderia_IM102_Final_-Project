<?php
// reports/index.php
session_start();
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdmin();

$conn = getDbConnection();

// Date filters
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo   = $_GET['date_to']   ?? date('Y-m-d');
$report   = $_GET['report']    ?? 'sales';

// ── SALES REPORT ──
$salesRows  = [];
$salesTotal = 0;
if ($report === 'sales') {
    $stmt = $conn->prepare("
        SELECT t.transaction_id, t.order_id, o.customer_name,
               t.payment_amount, t.payment_method, t.payment_status, t.created_at,
               u.fullname AS staff
        FROM transactions t
        JOIN orders o ON t.order_id = o.order_id
        JOIN users  u ON o.user_id  = u.user_id
        WHERE DATE(t.created_at) BETWEEN ? AND ?
        ORDER BY t.created_at DESC
    ");
    $stmt->bind_param("ss", $dateFrom, $dateTo);
    $stmt->execute();
    $salesRows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    foreach ($salesRows as $r) {
        if ($r['payment_status'] === 'paid') $salesTotal += $r['payment_amount'];
    }
}

// ── INVENTORY REPORT ──
$inventoryRows = [];
if ($report === 'inventory') {
    $inventoryRows = $conn->query("SELECT * FROM inventory ORDER BY stock_status, item_name")->fetch_all(MYSQLI_ASSOC);
}

// ── TOP ITEMS REPORT ──
$topItemsRows = [];
if ($report === 'top_items') {
    $stmt = $conn->prepare("
        SELECT m.item_name, m.category, SUM(oi.quantity) AS total_sold,
               SUM(oi.subtotal) AS total_revenue
        FROM order_items oi
        JOIN menu m   ON oi.menu_id  = m.menu_id
        JOIN orders o ON oi.order_id = o.order_id
        WHERE DATE(o.created_at) BETWEEN ? AND ?
          AND o.order_status = 'completed'
        GROUP BY oi.menu_id
        ORDER BY total_sold DESC
    ");
    $stmt->bind_param("ss", $dateFrom, $dateTo);
    $stmt->execute();
    $topItemsRows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// ── CSV EXPORT ──
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $conn->close();
    header('Content-Type: text/csv');
    $filename = $report . '_' . $dateFrom . '_to_' . $dateTo . '.csv';
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    if ($report === 'sales') {
        fputcsv($out, ['TXN #', 'Order #', 'Customer', 'Amount', 'Method', 'Status', 'Staff', 'Date']);
        foreach ($salesRows as $r) {
            fputcsv($out, [$r['transaction_id'], $r['order_id'], $r['customer_name'],
                $r['payment_amount'], strtoupper($r['payment_method']),
                $r['payment_status'], $r['staff'], $r['created_at']]);
        }
        fputcsv($out, ['', '', 'TOTAL PAID', $salesTotal, '', '', '', '']);
    } elseif ($report === 'inventory') {
        fputcsv($out, ['#', 'Item', 'Quantity', 'Unit', 'Status', 'Last Updated']);
        foreach ($inventoryRows as $r) {
            fputcsv($out, [$r['inventory_id'], $r['item_name'], $r['quantity'],
                $r['unit'], $r['stock_status'], $r['updated_at']]);
        }
    } elseif ($report === 'top_items') {
        fputcsv($out, ['Item', 'Category', 'Total Sold', 'Total Revenue']);
        foreach ($topItemsRows as $r) {
            fputcsv($out, [$r['item_name'], $r['category'], $r['total_sold'], $r['total_revenue']]);
        }
    }
    fclose($out);
    exit();
}

$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports — Check'N Jos</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>/assets/css/style.css">
</head>
<body>
<div class="layout">

    <!-- SIDEBAR -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <h2>🍽 Check'N Jos</h2>
            <p>Carinderia Management</p>
        </div>
        <div class="sidebar-user" style="display:flex;align-items:center;gap:10px;">
            <?php $sPhoto = $_SESSION['profile_photo'] ?? null; ?>
            <div style="width:38px;height:38px;border-radius:50%;overflow:hidden;border:2px solid rgba(255,255,255,0.2);flex-shrink:0;background:rgba(255,255,255,0.1);display:flex;align-items:center;justify-content:center;">
                <?php if ($sPhoto): ?>
                    <img src="<?php echo BASE_URL . '/assets/uploads/profiles/' . htmlspecialchars($sPhoto); ?>" style="width:100%;height:100%;object-fit:cover;" alt="photo">
                <?php else: ?>
                    <span style="font-size:18px;"></span>
                <?php endif; ?>
            </div>
            <div>
                <strong style="display:block;font-size:13px;"><?php echo htmlspecialchars($_SESSION['fullname'] ?? ''); ?></strong>
                <span><?php echo htmlspecialchars($_SESSION['role'] ?? ''); ?></span>
            </div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-label">Main</div>
            <a href="<?php echo BASE_URL; ?>/dashboard.php">
                <span class="icon">Dashboard</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/profile.php">
                <span class="icon">Profile</span>
            </a>
            <div class="nav-label">Operations</div>
            <a href="<?php echo BASE_URL; ?>/modules/orders/index.php">
                <span class="icon">Orders</span>
            </a>

            <a href="<?php echo BASE_URL; ?>/modules/transactions/index.php">
                <span class="icon">Transactions</span>
            </a>
            <div class="nav-label">Catalog</div>
            <a href="<?php echo BASE_URL; ?>/modules/menu/index.php">
                <span class="icon">Menu</span>
            </a>
            <a href="<?php echo BASE_URL; ?>/modules/inventory/index.php">
                <span class="icon">Inventory</span>
            </a>
            <div class="nav-label">Admin</div>
            <a href="<?php echo BASE_URL; ?>/modules/users/index.php">
                <span class="icon">Users</span> 
            </a>
            <a href="<?php echo BASE_URL; ?>/reports/index.php" class="active">
                <span class="icon">Reports</span> 
            </a>
        </nav>
        <div class="sidebar-footer">
            <a href="<?php echo BASE_URL; ?>/logout.php">
                <span>Logout</span> 
            </a>
        </div>
    </aside>

    <!-- MAIN -->
    <div class="main">
        <div class="topbar">
            <h1>Reports</h1>
            <div class="topbar-right"><?php echo date('l, F j, Y'); ?></div>
        </div>
        <div class="content">

            <!-- Report Tabs -->
            <div class="flex-gap mb-2">
                <a href="?report=sales&date_from=<?php echo $dateFrom; ?>&date_to=<?php echo $dateTo; ?>"
                   class="btn <?php echo $report === 'sales' ? 'btn-primary' : 'btn-outline'; ?>">
                    Sales Report
                </a>
                <a href="?report=inventory&date_from=<?php echo $dateFrom; ?>&date_to=<?php echo $dateTo; ?>"
                   class="btn <?php echo $report === 'inventory' ? 'btn-primary' : 'btn-outline'; ?>">
                    Inventory Report
                </a>
                <a href="?report=top_items&date_from=<?php echo $dateFrom; ?>&date_to=<?php echo $dateTo; ?>"
                   class="btn <?php echo $report === 'top_items' ? 'btn-primary' : 'btn-outline'; ?>">
                    Top Items
                </a>
            </div>

            <!-- Date Filter -->
            <div class="card" style="margin-bottom:20px;">
                <form method="GET" class="search-bar" style="align-items:flex-end;">
                    <input type="hidden" name="report" value="<?php echo htmlspecialchars($report); ?>">
                    <div>
                        <label style="display:block;font-size:11px;font-weight:600;color:var(--text-muted);margin-bottom:4px;text-transform:uppercase;letter-spacing:.5px;">Date From</label>
                        <input type="date" name="date_from" value="<?php echo htmlspecialchars($dateFrom); ?>">
                    </div>
                    <div>
                        <label style="display:block;font-size:11px;font-weight:600;color:var(--text-muted);margin-bottom:4px;text-transform:uppercase;letter-spacing:.5px;">Date To</label>
                        <input type="date" name="date_to" value="<?php echo htmlspecialchars($dateTo); ?>">
                    </div>
                    <button type="submit" class="btn btn-secondary">Apply</button>
                    <a href="?report=<?php echo urlencode($report); ?>&date_from=<?php echo urlencode($dateFrom); ?>&date_to=<?php echo urlencode($dateTo); ?>&export=csv"
                       class="btn btn-success">⬇ Export CSV</a>
                </form>
            </div>

            <?php if ($report === 'sales'): ?>
            <!-- SALES REPORT -->
            <div class="stats-grid" style="margin-bottom:20px;">
                <div class="stat-card accent">
                    <div class="label">Total Paid</div>
                    <div class="value"><?php echo formatMoney($salesTotal); ?></div>
                    <div class="sub"><?php echo $dateFrom; ?> → <?php echo $dateTo; ?></div>
                </div>
                <div class="stat-card green">
                    <div class="label">Transactions</div>
                    <div class="value"><?php echo count($salesRows); ?></div>
                    <div class="sub">in this period</div>
                </div>
                <div class="stat-card yellow">
                    <div class="label">Paid Count</div>
                    <div class="value"><?php echo count(array_filter($salesRows, fn($r) => $r['payment_status'] === 'paid')); ?></div>
                    <div class="sub">paid transactions</div>
                </div>
                <div class="stat-card red">
                    <div class="label">Unpaid Count</div>
                    <div class="value"><?php echo count(array_filter($salesRows, fn($r) => $r['payment_status'] === 'unpaid')); ?></div>
                    <div class="sub">unpaid transactions</div>
                </div>
            </div>
            <div class="card">
                <div class="card-title">Sales Transactions — <?php echo htmlspecialchars($dateFrom); ?> to <?php echo htmlspecialchars($dateTo); ?></div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>TXN #</th><th>Order #</th><th>Customer</th><th>Amount</th><th>Method</th><th>Status</th><th>Staff</th><th>Date</th></tr>
                        </thead>
                        <tbody>
                            <?php if ($salesRows): ?>
                                <?php foreach ($salesRows as $r): ?>
                                <tr>
                                    <td>#<?php echo $r['transaction_id']; ?></td>
                                    <td><a href="<?php echo BASE_URL; ?>/modules/orders/view.php?id=<?php echo $r['order_id']; ?>">#<?php echo $r['order_id']; ?></a></td>
                                    <td><?php echo htmlspecialchars($r['customer_name']); ?></td>
                                    <td><?php echo formatMoney($r['payment_amount']); ?></td>
                                    <td><span class="badge badge-info"><?php echo strtoupper(htmlspecialchars($r['payment_method'])); ?></span></td>
                                    <td><?php echo getPaymentStatusLabel($r['payment_status']); ?></td>
                                    <td><?php echo htmlspecialchars($r['staff']); ?></td>
                                    <td><?php echo formatDate($r['created_at']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <tr style="background:var(--surface-2);">
                                    <td colspan="3" style="text-align:right;font-weight:700;">Total Paid:</td>
                                    <td style="font-weight:700;color:var(--success);"><?php echo formatMoney($salesTotal); ?></td>
                                    <td colspan="4"></td>
                                </tr>
                            <?php else: ?>
                                <tr><td colspan="8" class="text-center text-muted">No transactions in this period.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php elseif ($report === 'inventory'): ?>
            <!-- INVENTORY REPORT -->
            <div class="card">
                <div class="card-title">Inventory Status Report</div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>#</th><th>Item</th><th>Quantity</th><th>Unit</th><th>Status</th><th>Last Updated</th></tr>
                        </thead>
                        <tbody>
                            <?php if ($inventoryRows): ?>
                                <?php foreach ($inventoryRows as $r): ?>
                                <tr>
                                    <td><?php echo $r['inventory_id']; ?></td>
                                    <td><?php echo htmlspecialchars($r['item_name']); ?></td>
                                    <td><?php echo number_format($r['quantity'], 2); ?></td>
                                    <td><?php echo htmlspecialchars($r['unit']); ?></td>
                                    <td><?php echo getStockStatusLabel($r['stock_status']); ?></td>
                                    <td><?php echo formatDate($r['updated_at']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="text-center text-muted">No inventory data.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php elseif ($report === 'top_items'): ?>
            <!-- TOP ITEMS REPORT -->
            <div class="card">
                <div class="card-title">Top Selling Items — <?php echo htmlspecialchars($dateFrom); ?> to <?php echo htmlspecialchars($dateTo); ?></div>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr><th>Rank</th><th>Item</th><th>Category</th><th>Total Sold</th><th>Revenue</th></tr>
                        </thead>
                        <tbody>
                            <?php if ($topItemsRows): ?>
                                <?php foreach ($topItemsRows as $i => $r): ?>
                                <tr>
                                    <td>
                                        <?php if ($i === 0): ?><span class="badge badge-warning"> 1st</span>
                                        <?php elseif ($i === 1): ?><span class="badge badge-info"> 2nd</span>
                                        <?php elseif ($i === 2): ?><span class="badge badge-success"> 3rd</span>
                                        <?php else: echo '#' . ($i + 1); endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($r['item_name']); ?></td>
                                    <td><span class="badge badge-info"><?php echo htmlspecialchars($r['category']); ?></span></td>
                                    <td><?php echo number_format($r['total_sold']); ?> pcs</td>
                                    <td><?php echo formatMoney($r['total_revenue']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="text-center text-muted">No sales data in this period.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <?php endif; ?>

        </div><!-- .content -->
    </div><!-- .main -->
</div><!-- .layout -->
<script src="<?php echo BASE_URL; ?>/assets/js/main.js"></script>
</body>
</html>