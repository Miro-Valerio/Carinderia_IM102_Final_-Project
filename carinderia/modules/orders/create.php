<?php
// modules/orders/create.php
session_start();
require_once '../../includes/config.php';
require_once '../../includes/auth.php';
require_once '../../includes/csrf.php';
require_once '../../includes/functions.php';
require_once '../../includes/layout.php';

requireLogin();

$conn = getDbConnection();

// Load available menu items
$menuItems = $conn->query("SELECT * FROM menu WHERE stock_quantity > 0 ORDER BY category, item_name")->fetch_all(MYSQLI_ASSOC);

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();

    $customerName = trim($_POST['customer_name'] ?? 'Walk-in');
    if (empty($customerName)) $customerName = 'Walk-in';

    $itemIds  = $_POST['item_ids'] ?? [];
    $qtys     = $_POST['quantities'] ?? [];

    if (empty($itemIds)) {
        $errors[] = 'Please add at least one item to the order.';
    }

    if (empty($errors)) {
        // Begin transaction
        $conn->begin_transaction();
        try {
            // Insert order
            $userId = $_SESSION['user_id'];
            $stmt = $conn->prepare("INSERT INTO orders (user_id, customer_name, total_amount, order_status) VALUES (?, ?, 0, 'pending')");
            $stmt->bind_param("is", $userId, $customerName);
            $stmt->execute();
            $orderId = $conn->insert_id;
            $stmt->close();

            $total = 0;
            foreach ($itemIds as $i => $menuId) {
                $menuId = (int)$menuId;
                $qty    = max(1, (int)($qtys[$i] ?? 1));

                // Get price
                $ps = $conn->prepare("SELECT price, stock_quantity FROM menu WHERE menu_id = ?");
                $ps->bind_param("i", $menuId);
                $ps->execute();
                $menuRow = $ps->get_result()->fetch_assoc();
                $ps->close();

                if (!$menuRow) continue;
                if ($menuRow['stock_quantity'] < $qty) {
                    throw new Exception("Insufficient stock for item #$menuId.");
                }

                $subtotal = $menuRow['price'] * $qty;
                $total   += $subtotal;

                // Insert order item
                $si = $conn->prepare("INSERT INTO order_items (order_id, menu_id, quantity, subtotal) VALUES (?,?,?,?)");
                $si->bind_param("iiid", $orderId, $menuId, $qty, $subtotal);
                $si->execute();
                $si->close();

                // Deduct stock
                $sd = $conn->prepare("UPDATE menu SET stock_quantity = stock_quantity - ? WHERE menu_id = ?");
                $sd->bind_param("ii", $qty, $menuId);
                $sd->execute();
                $sd->close();
            }

            // Update total
            $ut = $conn->prepare("UPDATE orders SET total_amount = ? WHERE order_id = ?");
            $ut->bind_param("di", $total, $orderId);
            $ut->execute();
            $ut->close();

            // Create transaction record (unpaid by default)
            $tm = $_POST['payment_method'] ?? 'cash';
            $tt = $conn->prepare("INSERT INTO transactions (order_id, payment_amount, payment_method, payment_status) VALUES (?,?,?,'unpaid')");
            $tt->bind_param("ids", $orderId, $total, $tm);
            $tt->execute();
            $tt->close();

            $conn->commit();
            $conn->close();
            setFlash('success', "Order #$orderId created successfully!");
            header('Location: ' . BASE_URL . '/modules/orders/view.php?id=' . $orderId);
            exit();

        } catch (Exception $e) {
            $conn->rollback();
            $errors[] = 'Error: ' . $e->getMessage();
        }
    }
}

$conn->close();

$pageTitle  = 'New Order';
$activePage = 'orders-new';
?>

<?php showFlash(); ?>

<div class="page-header">
    <h2>New Order</h2>
    <a href="<?php echo BASE_URL; ?>/modules/orders/index.php" class="btn btn-outline">← Back</a>
</div>

<?php if ($errors): ?>
<div class="alert alert-danger">
    <?php foreach ($errors as $e): ?><div><?php echo htmlspecialchars($e); ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<form method="POST" id="orderForm">
    <?php echo csrfInput(); ?>
    <input type="hidden" name="item_ids[]" id="hiddenItemIds" disabled>

    <div class="order-builder">
        <!-- Menu Grid -->
        <div>
            <div class="card" style="margin-bottom:16px;">
                <div class="card-title">Customer & Payment</div>
                <div class="form-grid">
                    <div class="form-group">
                        <label>Customer Name</label>
                        <input type="text" name="customer_name" placeholder="Walk-in" value="<?php echo htmlspecialchars($_POST['customer_name'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Payment Method</label>
                        <select name="payment_method">
                            <option value="cash">Cash</option>
                            <option value="gcash">GCash</option>
                            <option value="maya">Maya</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Category filter -->
            <div class="flex-gap mb-2" id="catFilter">
                <button type="button" class="btn btn-sm btn-primary cat-btn" data-cat="all">All</button>
                <button type="button" class="btn btn-sm btn-outline cat-btn" data-cat="meal">Meal</button>
                <button type="button" class="btn btn-sm btn-outline cat-btn" data-cat="drinks">Drinks</button>
                <button type="button" class="btn btn-sm btn-outline cat-btn" data-cat="snacks">Snacks</button>
                <button type="button" class="btn btn-sm btn-outline cat-btn" data-cat="desserts">Desserts</button>
            </div>

            <div class="menu-grid" id="menuGrid">
                <?php foreach ($menuItems as $m): ?>
                <div class="menu-card" data-id="<?php echo $m['menu_id']; ?>" data-name="<?php echo htmlspecialchars($m['item_name']); ?>" data-price="<?php echo $m['price']; ?>" data-stock="<?php echo $m['stock_quantity']; ?>" data-cat="<?php echo $m['category']; ?>" onclick="addToCart(this)">
                    <div class="name"><?php echo htmlspecialchars($m['item_name']); ?></div>
                    <div class="price"><?php echo formatMoney($m['price']); ?></div>
                    <div class="stock">Stock: <?php echo $m['stock_quantity']; ?></div>
                </div>
                <?php endforeach; ?>
                <?php if (!$menuItems): ?>
                <p class="text-muted">No available menu items.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Cart -->
        <div class="cart-section">
            <div class="card-title">Order Summary</div>
            <div id="cartItems">
                <p class="text-muted text-small" id="emptyCart">Click items to add to order.</p>
            </div>
            <div class="cart-total" id="cartTotal" style="display:none;">
                <span>Total</span>
                <span id="totalDisplay">₱0.00</span>
            </div>
            <button type="submit" class="btn btn-primary" style="width:100%;justify-content:center;margin-top:14px;" id="submitBtn" disabled>
                Place Order
            </button>
        </div>
    </div>
</form>

<script>
const cart = {};

function addToCart(el) {
    const id    = el.dataset.id;
    const name  = el.dataset.name;
    const price = parseFloat(el.dataset.price);
    const stock = parseInt(el.dataset.stock);

    if (cart[id] && cart[id].qty >= stock) {
        alert('Not enough stock!');
        return;
    }

    if (cart[id]) {
        cart[id].qty++;
    } else {
        cart[id] = { name, price, qty: 1 };
    }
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
    const emptyEl = document.getElementById('emptyCart');
    const totalEl = document.getElementById('cartTotal');
    const totalDisp = document.getElementById('totalDisplay');
    const submitBtn = document.getElementById('submitBtn');
    const form = document.getElementById('orderForm');

    // Remove hidden inputs
    form.querySelectorAll('.cart-hidden').forEach(el => el.remove());

    const keys = Object.keys(cart);
    if (keys.length === 0) {
        cartEl.innerHTML = '<p class="text-muted text-small" id="emptyCart">Click items to add to order.</p>';
        totalEl.style.display = 'none';
        submitBtn.disabled = true;
        return;
    }

    let html = '';
    let total = 0;
    keys.forEach(id => {
        const item = cart[id];
        const sub = item.price * item.qty;
        total += sub;
        html += `<div class="cart-item">
            <div>
                <div style="font-weight:600;font-size:12px;">${item.name}</div>
                <div style="font-size:11px;color:var(--text-muted);">₱${item.price.toFixed(2)} each</div>
            </div>
            <div class="qty-control">
                <button type="button" class="qty-btn" onclick="changeQty('${id}',-1)">−</button>
                <span style="min-width:20px;text-align:center;">${item.qty}</span>
                <button type="button" class="qty-btn" onclick="changeQty('${id}',1)">+</button>
            </div>
            <div style="font-weight:700;">₱${sub.toFixed(2)}</div>
        </div>`;

        // Add hidden inputs
        ['item_ids[]', 'quantities[]'].forEach((name, i) => {
            const inp = document.createElement('input');
            inp.type = 'hidden';
            inp.name = name;
            inp.value = i === 0 ? id : item.qty;
            inp.className = 'cart-hidden';
            form.appendChild(inp);
        });
    });

    cartEl.innerHTML = html;
    totalEl.style.display = 'flex';
    totalDisp.textContent = '₱' + total.toFixed(2);
    submitBtn.disabled = false;
}

// Category filter
document.querySelectorAll('.cat-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.cat-btn').forEach(b => b.classList.replace('btn-primary','btn-outline'));
        this.classList.replace('btn-outline','btn-primary');
        const cat = this.dataset.cat;
        document.querySelectorAll('.menu-card').forEach(card => {
            card.style.display = (cat === 'all' || card.dataset.cat === cat) ? '' : 'none';
        });
    });
});
</script>

<?php require_once '../../includes/layout_end.php'; ?>