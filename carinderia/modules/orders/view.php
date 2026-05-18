<?php
// modules/orders/view.php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/csrf.php';
require_once '../../includes/functions.php';
require_once '../../includes/layout.php';

requireLogin();

$id   = (int)($_GET['id'] ?? 0);
$conn = getDbConnection();

$stmt = $conn->prepare("SELECT o.*, u.fullname FROM orders o JOIN users u ON o.user_id = u.user_id WHERE o.order_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    $conn->close();
    setFlash('error', 'Order not found.');
    header('Location: ' . BASE_URL . '/modules/orders/index.php');
    exit();
}

$stmt = $conn->prepare("SELECT oi.*, m.item_name FROM order_items oi JOIN menu m ON oi.menu_id = m.menu_id WHERE oi.order_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stmt = $conn->prepare("SELECT * FROM transactions WHERE order_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$txn = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    checkCsrf();
    $action = $_POST['action'];

    if ($action === 'complete' && $order['order_status'] === 'pending') {
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("UPDATE orders SET order_status='completed' WHERE order_id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();

            $stmt = $conn->prepare("UPDATE transactions SET payment_status='paid' WHERE order_id=?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();

            $conn->commit();
            setFlash('success', 'Order marked as completed and paid.');
        } catch (Exception $e) {
            $conn->rollback();
            setFlash('error', 'Failed to update order.');
        }
    } elseif ($action === 'cancel' && isAdmin()) {
        $stmt = $conn->prepare("UPDATE orders SET order_status='cancelled' WHERE order_id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $stmt->close();
        setFlash('success', 'Order cancelled.');
    }

    $conn->close();
    header('Location: ' . BASE_URL . '/modules/orders/view.php?id=' . $id);
    exit();
}

$conn->close();
$pageTitle  = 'Order #' . $id;
$activePage = 'orders';
?>

<?php showFlash(); ?>

<div class="page-header">
    <h2>Order #<?php echo $id; ?></h2>
    <a href="<?php echo BASE_URL; ?>/modules/orders/index.php" class="btn btn-outline">← Back</a>
</div>

<div style="display:grid;grid-template-columns:1fr 320px;gap:20px;align-items:start;">
    <div>
        <div class="card">
            <div class="card-title">Order Items</div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Item</th><th>Qty</th><th>Subtotal</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($item['item_name']); ?></td>
                            <td><?php echo $item['quantity']; ?></td>
                            <td><?php echo formatMoney($item['subtotal']); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <tr>
                            <td colspan="2" style="text-align:right;font-weight:700;">Total</td>
                            <td style="font-weight:700;color:var(--primary);"><?php echo formatMoney($order['total_amount']); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div>
        <div class="card" style="margin-bottom:16px;">
            <div class="card-title">Order Info</div>
            <table>
                <tr><td class="text-muted text-small">Order ID</td><td><strong>#<?php echo $order['order_id']; ?></strong></td></tr>
                <tr><td class="text-muted text-small">Customer</td><td><?php echo htmlspecialchars($order['customer_name']); ?></td></tr>
                <tr><td class="text-muted text-small">Staff</td><td><?php echo htmlspecialchars($order['fullname']); ?></td></tr>
                <tr><td class="text-muted text-small">Status</td><td><?php echo getOrderStatusLabel($order['order_status']); ?></td></tr>
                <tr><td class="text-muted text-small">Date</td><td><?php echo formatDate($order['created_at']); ?></td></tr>
            </table>
        </div>

        <?php if ($txn): ?>
        <div class="card" style="margin-bottom:16px;">
            <div class="card-title">Payment</div>
            <table>
                <tr><td class="text-muted text-small">Amount</td><td><strong><?php echo formatMoney($txn['payment_amount']); ?></strong></td></tr>
                <tr><td class="text-muted text-small">Method</td><td><?php echo htmlspecialchars(strtoupper($txn['payment_method'])); ?></td></tr>
                <tr><td class="text-muted text-small">Status</td><td><?php echo getPaymentStatusLabel($txn['payment_status']); ?></td></tr>
            </table>
        </div>
        <?php endif; ?>

        <?php if ($order['order_status'] === 'pending'): ?>
        <div class="card">
            <div class="card-title">Actions</div>
            <form method="POST">
                <?php echo csrfInput(); ?>
                <div class="flex-gap">
                    <button type="submit" name="action" value="complete" class="btn btn-success" onclick="return confirm('Mark as completed and paid?')">
                        ✓ Complete & Pay
                    </button>
                    <?php if (isAdmin()): ?>
                    <button type="submit" name="action" value="cancel" class="btn btn-danger" onclick="return confirm('Cancel this order?')">
                        Cancel
                    </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../../includes/layout_end.php'; ?>