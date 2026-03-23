<?php
session_start();
require __DIR__.'/includes/config.php';

$pdo = getDB();

// Handle cart actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $pid    = (int)($_POST['product_id'] ?? 0);

    if ($action === 'add' && $pid > 0) {
        $p = $pdo->prepare('SELECT id,stock FROM products WHERE id=:id AND is_active=1');
        $p->execute(['id'=>$pid]);
        $prod = $p->fetch();
        if ($prod) {
            $cur = $_SESSION['cart'][$pid] ?? 0;
            if ($cur < $prod['stock']) {
                $_SESSION['cart'][$pid] = $cur + 1;
                flash('success', 'Item added to cart!');
            } else {
                flash('error', 'Not enough stock.');
            }
        }
        $ref = $_SERVER['HTTP_REFERER'] ?? 'index.php';
        header('Location: '.$ref); exit;
    }

    if ($action === 'update' && $pid > 0) {
        $qty = (int)($_POST['qty'] ?? 0);
        if ($qty <= 0) unset($_SESSION['cart'][$pid]);
        else $_SESSION['cart'][$pid] = $qty;
        header('Location: cart.php'); exit;
    }

    if ($action === 'remove' && $pid > 0) {
        unset($_SESSION['cart'][$pid]);
        header('Location: cart.php'); exit;
    }

    if ($action === 'clear') {
        unset($_SESSION['cart']);
        header('Location: cart.php'); exit;
    }
}

// Fetch cart products
$cart    = $_SESSION['cart'] ?? [];
$items   = [];
$subtotal = 0;

if ($cart) {
    $ids  = implode(',', array_map('intval', array_keys($cart)));
    $rows = $pdo->query("SELECT * FROM products WHERE id IN ($ids) AND is_active=1")->fetchAll();
    foreach ($rows as $r) {
        $qty = $cart[$r['id']];
        $items[] = $r + ['qty' => $qty, 'line' => $r['price'] * $qty];
        $subtotal += $r['price'] * $qty;
    }
}

$shipping = $subtotal > 0 && $subtotal < 500 ? 49 : 0;
$total    = $subtotal + $shipping;

$pageTitle = 'Cart — Shoply';
include __DIR__.'/includes/header.php';
?>
<style>
.page-wrap{max-width:1100px;margin:0 auto;padding:50px 40px;display:grid;grid-template-columns:1fr 320px;gap:40px;align-items:start}
@media(max-width:768px){.page-wrap{grid-template-columns:1fr;padding:30px 20px}}
.page-title{font-family:'Playfair Display',serif;font-size:32px;color:var(--brown-dark);margin-bottom:8px}
.cart-table{width:100%;border-collapse:collapse}
.cart-table th{text-align:left;font-size:11px;text-transform:uppercase;letter-spacing:1px;color:var(--muted);padding:10px 0;border-bottom:2px solid var(--border)}
.cart-table td{padding:18px 0;border-bottom:1px solid var(--border);vertical-align:middle}
.cart-item-img{width:70px;height:70px;object-fit:cover;border:1px solid var(--border)}
.cart-item-info{display:flex;align-items:center;gap:16px}
.cart-item-name{font-weight:500;font-size:15px;color:var(--brown-dark)}
.cart-item-cat{font-size:12px;color:var(--muted);margin-top:2px}
.qty-ctrl{display:flex;align-items:center;gap:0;border:1px solid var(--border)}
.qty-ctrl button{width:30px;height:30px;border:none;background:var(--warm-bg);cursor:pointer;font-size:16px;font-weight:700}
.qty-ctrl input{width:40px;height:30px;border:none;border-left:1px solid var(--border);border-right:1px solid var(--border);text-align:center;font-family:'DM Sans',sans-serif;font-size:14px;background:var(--cream)}
.remove-btn{background:none;border:none;color:var(--accent);cursor:pointer;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:.5px;padding:4px 8px;transition:opacity .2s}
.remove-btn:hover{opacity:.7}
/* summary card */
.summary-card{background:var(--card);border:2px solid var(--border);padding:28px;position:sticky;top:84px}
.summary-card h3{font-family:'Playfair Display',serif;font-size:20px;color:var(--brown-dark);margin-bottom:20px;padding-bottom:12px;border-bottom:2px solid var(--border)}
.summary-row{display:flex;justify-content:space-between;font-size:14px;color:var(--muted);margin-bottom:10px}
.summary-row.total{font-size:18px;font-weight:700;color:var(--brown-dark);border-top:2px solid var(--border);padding-top:14px;margin-top:6px}
.free-ship{font-size:12px;color:#2d6a4f;margin-top:6px;margin-bottom:16px}
.btn-checkout{display:block;width:100%;padding:14px;background:var(--brown-dark);color:var(--cream);border:none;font-family:'DM Sans',sans-serif;font-size:15px;font-weight:700;letter-spacing:.5px;cursor:pointer;text-align:center;transition:background .25s;text-decoration:none;margin-top:18px}
.btn-checkout:hover{background:var(--brown-mid)}
.btn-continue{display:block;text-align:center;margin-top:12px;font-size:13px;color:var(--accent2);font-weight:600}
.empty-cart{grid-column:1/-1;text-align:center;padding:80px 20px}
.empty-cart h2{font-family:'Playfair Display',serif;font-size:28px;color:var(--brown-dark);margin-bottom:10px}
.empty-cart p{color:var(--muted);margin-bottom:24px}
.empty-cart a{display:inline-block;padding:12px 28px;background:var(--brown-dark);color:var(--cream);font-weight:600;transition:background .25s}
.empty-cart a:hover{background:var(--brown-mid)}
</style>

<div class="page-wrap">
<?php if(empty($items)): ?>
  <div class="empty-cart">
    <h2>Your cart is empty</h2>
    <p>Looks like you haven't added anything yet.</p>
    <a href="index.php">Start Shopping</a>
  </div>
<?php else: ?>
  <div>
    <h1 class="page-title">Shopping Cart</h1>
    <p style="color:var(--muted);font-size:13px;margin-bottom:28px"><?= count($items) ?> item<?= count($items)!=1?'s':'' ?></p>

    <table class="cart-table">
      <thead><tr>
        <th style="width:50%">Product</th>
        <th>Price</th>
        <th>Qty</th>
        <th>Total</th>
        <th></th>
      </tr></thead>
      <tbody>
      <?php foreach($items as $item): ?>
        <tr>
          <td>
            <div class="cart-item-info">
              <img src="<?= htmlspecialchars($item['image']) ?>" alt="" class="cart-item-img">
              <div>
                <div class="cart-item-name"><?= htmlspecialchars($item['name']) ?></div>
                <div class="cart-item-cat"><?= htmlspecialchars($item['category']??'') ?></div>
              </div>
            </div>
          </td>
          <td>₹<?= number_format($item['price'],0) ?></td>
          <td>
            <form method="post" style="display:flex;align-items:center;gap:8px">
              <input type="hidden" name="action" value="update">
              <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
              <div class="qty-ctrl">
                <button type="button" onclick="adj(this,-1)">−</button>
                <input type="number" name="qty" value="<?= $item['qty'] ?>" min="0" max="<?= $item['stock'] ?>" onchange="this.form.submit()" id="qty_<?= $item['id'] ?>">
                <button type="button" onclick="adj(this,1)">+</button>
              </div>
            </form>
          </td>
          <td style="font-weight:600">₹<?= number_format($item['line'],0) ?></td>
          <td>
            <form method="post">
              <input type="hidden" name="action" value="remove">
              <input type="hidden" name="product_id" value="<?= $item['id'] ?>">
              <button class="remove-btn">✕ Remove</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>

    <div style="margin-top:20px">
      <form method="post" style="display:inline">
        <input type="hidden" name="action" value="clear">
        <button style="background:none;border:1px solid var(--accent);color:var(--accent);padding:8px 16px;cursor:pointer;font-size:13px;font-family:'DM Sans',sans-serif">
          Clear Cart
        </button>
      </form>
    </div>
  </div>

  <aside>
    <div class="summary-card">
      <h3>Order Summary</h3>
      <div class="summary-row"><span>Subtotal</span><span>₹<?= number_format($subtotal,0) ?></span></div>
      <div class="summary-row"><span>Shipping</span><span><?= $shipping>0 ? '₹'.$shipping : '<span style="color:#2d6a4f">FREE</span>' ?></span></div>
      <?php if($shipping>0): ?>
        <p class="free-ship">Add ₹<?= number_format(500-$subtotal,0) ?> more for free shipping</p>
      <?php else: ?>
        <p class="free-ship">🎉 You qualify for free shipping!</p>
      <?php endif; ?>
      <div class="summary-row total"><span>Total</span><span>₹<?= number_format($total,0) ?></span></div>
      <a href="<?= isLoggedIn() ? 'checkout.php' : 'login.php' ?>" class="btn-checkout">
        <?= isLoggedIn() ? 'Proceed to Checkout' : 'Login to Checkout' ?>
      </a>
      <a href="index.php" class="btn-continue">← Continue Shopping</a>
    </div>
  </aside>
<?php endif; ?>
</div>

<footer class="site-footer">
  <div class="footer-grid">
    <div class="footer-col"><h4>Shoply</h4><p>Vintage finds, unbeatable deals.</p></div>
    <div class="footer-col"><h4>Contact</h4><p>📞 1234567890</p></div>
    <div class="footer-col"><h4>Follow Us</h4><a href="#">Instagram</a><a href="#">Facebook</a></div>
    <div class="footer-col"><h4>Support</h4><a href="#">FAQ</a><a href="#">Returns</a></div>
  </div>
  <div class="footer-bottom">&copy; <?= date('Y') ?> Shoply. All rights reserved.</div>
</footer>

<script>
function adj(btn, delta) {
  const inp = btn.parentElement.querySelector('input[name=qty]');
  const v = Math.max(0, Math.min(parseInt(inp.max)||99, parseInt(inp.value)+delta));
  inp.value = v;
  inp.dispatchEvent(new Event('change'));
}
</script>
</body></html>
