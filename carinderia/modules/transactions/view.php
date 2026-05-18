<?php
// modules/transactions/view.php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/csrf.php';
require_once '../../includes/functions.php';
require_once '../../includes/layout.php';

requireLogin();

$id   = (int)($_GET['id'] ?? 0);
$conn = getDbConnection();

$stmt = $conn->prepare("SELECT t.*, o.customer_name, o.order_status, o.total_amount FROM transactions t JOIN orders o ON t.order_id = o.order_id WHERE t.transaction_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$txn = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$txn) {
    $conn->close();
    setFlash('error', 'Transaction not found.');
    header('Location: ' . BASE_URL . '/modules/transactions/index.php');
    exit();
}

// Get order items
$stmt = $conn->prepare("SELECT oi.*, m.item_name FROM order_items oi JOIN menu m ON oi.menu_id = m.menu_id WHERE oi.order_id = ?");
$stmt->bind_param("i", $txn['order_id']);
$stmt->execute();
$items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isAdmin()) {
    checkCsrf();
    $newStatus = $_POST['payment_status'] ?? '';
    $allowed = ['paid', 'unpaid', 'refunded'];
    if (in_array($newStatus, $allowed)) {
        $stmt = $conn->prepare("UPDATE transactions SET payment_status=? WHERE transaction_id=?");
        $stmt->bind_param("si", $newStatus, $id);
        $stmt->execute();
        $stmt->close();
        setFlash('success', 'Payment status updated.');
        $conn->close();
        header('Location: ' . BASE_URL . '/modules/transactions/view.php?id=' . $id);
        exit();
    }
}
$conn->close();

$pageTitle  = 'Transaction #' . $id;
$activePage = 'transactions';
?>

<?php showFlash(); ?>

<div class="page-header">
    <h2>Transaction #<?php echo $id; ?></h2>
    <a href="<?php echo BASE_URL; ?>/modules/transactions/index.php" class="btn btn-outline">← Back</a>
</div>

<div style="display:grid;grid-template-columns:1fr 300px;gap:20px;align-items:start;">
    <div class="card">
        <div class="card-title">Order Items — #<?php echo $txn['order_id']; ?></div>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Item</th><th>Qty</th><th>Subtotal</th></tr></thead>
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
                        <td style="font-weight:700;"><?php echo formatMoney($txn['payment_amount']); ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <div>
        <div class="card" style="margin-bottom:16px;">
            <div class="card-title">Payment Details</div>
            <table>
                <tr><td class="text-muted text-small">Customer</td><td><?php echo htmlspecialchars($txn['customer_name']); ?></td></tr>
                <tr><td class="text-muted text-small">Amount</td><td><strong><?php echo formatMoney($txn['payment_amount']); ?></strong></td></tr>
                <tr><td class="text-muted text-small">Method</td><td><?php echo strtoupper(htmlspecialchars($txn['payment_method'])); ?></td></tr>
                <tr><td class="text-muted text-small">Status</td><td><?php echo getPaymentStatusLabel($txn['payment_status']); ?></td></tr>
                <tr><td class="text-muted text-small">Date</td><td><?php echo formatDate($txn['created_at']); ?></td></tr>
            </table>
        </div>

        <?php if (isAdmin()): ?>
        <div class="card">
            <div class="card-title">Update Status</div>
            <form method="POST">
                <?php echo csrfInput(); ?>
                <div class="form-group">
                    <label>Payment Status</label>
                    <select name="payment_status">
                        <option value="paid" <?php echo $txn['payment_status']==='paid'?'selected':''; ?>>Paid</option>
                        <option value="unpaid" <?php echo $txn['payment_status']==='unpaid'?'selected':''; ?>>Unpaid</option>
                        <option value="refunded" <?php echo $txn['payment_status']==='refunded'?'selected':''; ?>>Refunded</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary mt-1">Update</button>
            </form>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once '../../includes/layout_end.php'; ?>