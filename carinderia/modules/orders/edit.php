<?php
// modules/orders/edit.php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/csrf.php';
require_once '../../includes/functions.php';
require_once '../../includes/layout.php';

requireLogin();

$id   = (int)($_GET['id'] ?? 0);
$conn = getDbConnection();

$stmt = $conn->prepare("SELECT * FROM orders WHERE order_id = ? AND order_status = 'pending'");
$stmt->bind_param("i", $id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    $conn->close();
    setFlash('error', 'Order not found or cannot be edited.');
    header('Location: ' . BASE_URL . '/modules/orders/index.php');
    exit();
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $customerName = trim($_POST['customer_name'] ?? 'Walk-in');
    if (empty($customerName)) $customerName = 'Walk-in';

    $conn->begin_transaction();
    try {
        // Restore stock
        $ois = $conn->prepare("SELECT menu_id, quantity FROM order_items WHERE order_id = ?");
        $ois->bind_param("i", $id);
        $ois->execute();
        $oldItems = $ois->get_result()->fetch_all(MYSQLI_ASSOC);
        $ois->close();
        foreach ($oldItems as $oi) {
            $rst = $conn->prepare("UPDATE menu SET stock_quantity = stock_quantity + ? WHERE menu_id = ?");
            $rst->bind_param("ii", $oi['quantity'], $oi['menu_id']);
            $rst->execute();
            $rst->close();
        }
        // Delete old items
        $del = $conn->prepare("DELETE FROM order_items WHERE order_id = ?");
        $del->bind_param("i", $id);
        $del->execute();
        $del->close();

        $itemIds = $_POST['item_ids'] ?? [];
        $qtys    = $_POST['quantities'] ?? [];
        $total   = 0;

        foreach ($itemIds as $i2 => $menuId) {
            $menuId = (int)$menuId;
            $qty    = max(1, (int)($qtys[$i2] ?? 1));

            $ps = $conn->prepare("SELECT price, stock_quantity FROM menu WHERE menu_id = ?");
            $ps->bind_param("i", $menuId);
            $ps->execute();
            $menuRow = $ps->get_result()->fetch_assoc();
            $ps->close();

            if (!$menuRow || $menuRow['stock_quantity'] < $qty) {
                throw new Exception("Insufficient stock.");
            }

            $subtotal = $menuRow['price'] * $qty;
            $total   += $subtotal;

            $si = $conn->prepare("INSERT INTO order_items (order_id, menu_id, quantity, subtotal) VALUES (?,?,?,?)");
            $si->bind_param("iiid", $id, $menuId, $qty, $subtotal);
            $si->execute();
            $si->close();

            $sd = $conn->prepare("UPDATE menu SET stock_quantity = stock_quantity - ? WHERE menu_id = ?");
            $sd->bind_param("ii", $qty, $menuId);
            $sd->execute();
            $sd->close();
        }

        $ut = $conn->prepare("UPDATE orders SET customer_name=?, total_amount=? WHERE order_id=?");
        $ut->bind_param("sdi", $customerName, $total, $id);
        $ut->execute();
        $ut->close();

        $utt = $conn->prepare("UPDATE transactions SET payment_amount=? WHERE order_id=?");
        $utt->bind_param("di", $total, $id);
        $utt->execute();
        $utt->close();

        $conn->commit();
        $conn->close();
        setFlash('success', 'Order updated.');
        header('Location: ' . BASE_URL . '/modules/orders/view.php?id=' . $id);
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        $errors[] = 'Error: ' . $e->getMessage();
    }
}

// Get current items
$stmt = $conn->prepare("SELECT oi.*, m.item_name FROM order_items oi JOIN menu m ON oi.menu_id = m.menu_id WHERE oi.order_id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$currentItems = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// All menu items
$menuItems = $conn->query("SELECT * FROM menu ORDER BY category, item_name")->fetch_all(MYSQLI_ASSOC);
$conn->close();

$pageTitle  = 'Edit Order #' . $id;
$activePage = 'orders';
?>

<?php showFlash(); ?>

<div class="page-header">
    <h2>Edit Order #<?php echo $id; ?></h2>
    <a href="<?php echo BASE_URL; ?>/modules/orders/view.php?id=<?php echo $id; ?>" class="btn btn-outline">← Back</a>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger">
    <?php foreach ($errors as $e): ?><div><?php echo htmlspecialchars($e); ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<form method="POST" id="orderForm">
    <?php echo csrfInput(); ?>

    <div class="order-builder">
        <div>
            <div class="card" style="margin-bottom:16px;">
                <div class="card-title">Customer</div>
                <div class="form-group">
                    <label>Customer Name</label>
                    <input type="text" name="customer_name" value="<?php echo htmlspecialchars($order['customer_name']); ?>">
                </div>
            </div>
            <div class="menu-grid" id="menuGrid">
                <?php foreach ($menuItems as $m): ?>
                <div class="menu-card <?php echo $m['stock_quantity'] <= 0 ? 'out' : ''; ?>"
                     data-id="<?php echo $m['menu_id']; ?>" data-name="<?php echo htmlspecialchars($m['item_name']); ?>"
                     data-price="<?php echo $m['price']; ?>" data-stock="<?php echo $m['stock_quantity']; ?>"
                     onclick="addToCart(this)">
                    <div class="name"><?php echo htmlspecialchars($m['item_name']); ?></div>
                    <div class="price"><?php echo formatMoney($m['price']); ?></div>
                    <div class="stock">Stock: <?php echo $m['stock_quantity']; ?></div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="cart-section">
            <div class="card-title">Items</div>
            <div id="cartItems"><p class="text-muted text-small">Loading...</p></div>
            <div class="cart-total"><span>Total</span><span id="totalDisplay">₱0.00</span></div>
            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:14px;" id="submitBtn">
                Update Order
            </button>
        </div>
    </div>
</form>

<script>
const cart = {};
const existing = <?php echo json_encode($currentItems); ?>;
existing.forEach(item => {
    cart[item.menu_id] = { name: item.item_name, price: parseFloat(item.subtotal)/parseInt(item.quantity), qty: parseInt(item.quantity) };
});
renderCart();

function addToCart(el) {
    if (el.classList.contains('out')) return;
    const id    = el.dataset.id;
    const name  = el.dataset.name;
    const price = parseFloat(el.dataset.price);
    if (cart[id]) { cart[id].qty++; } else { cart[id] = { name, price, qty: 1 }; }
    renderCart();
}

function changeQty(id, delta) {
    if (!cart[id]) return;
    cart[id].qty += delta;
    if (cart[id].qty <= 0) delete cart[id];
    renderCart();
}

function renderCart() {
    const cartEl = document.getElementById('cartItems');
    const totalDisp = document.getElementById('totalDisplay');
    const form = document.getElementById('orderForm');
    form.querySelectorAll('.cart-hidden').forEach(el => el.remove());

    const keys = Object.keys(cart);
    if (keys.length === 0) { cartEl.innerHTML = '<p class="text-muted text-small">No items.</p>'; return; }

    let html = '', total = 0;
    keys.forEach(id => {
        const item = cart[id];
        const sub = item.price * item.qty;
        total += sub;
        html += `<div class="cart-item">
            <div><div style="font-weight:600;font-size:12px;">${item.name}</div><div style="font-size:11px;color:var(--text-muted);">₱${item.price.toFixed(2)}</div></div>
            <div class="qty-control">
                <button type="button" class="qty-btn" onclick="changeQty('${id}',-1)">−</button>
                <span style="min-width:20px;text-align:center;">${item.qty}</span>
                <button type="button" class="qty-btn" onclick="changeQty('${id}',1)">+</button>
            </div>
            <div style="font-weight:700;">₱${sub.toFixed(2)}</div>
        </div>`;

        ['item_ids[]','quantities[]'].forEach((name,i) => {
            const inp = document.createElement('input');
            inp.type='hidden'; inp.name=name; inp.value=i===0?id:item.qty; inp.className='cart-hidden';
            form.appendChild(inp);
        });
    });
    cartEl.innerHTML = html;
    totalDisp.textContent = '₱' + total.toFixed(2);
}
</script>

<?php require_once '../../includes/layout_end.php'; ?>