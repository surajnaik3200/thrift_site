<?php
session_start();
require __DIR__.'/includes/config.php';
requireLogin();

$pdo = getDB();

// Load cart
$cart = $_SESSION['cart'] ?? [];
if (empty($cart)) { header('Location: cart.php'); exit; }

$ids   = implode(',', array_map('intval', array_keys($cart)));
$prods = $pdo->query("SELECT * FROM products WHERE id IN ($ids) AND is_active=1")->fetchAll();
$items = [];
$subtotal = 0;
foreach ($prods as $p) {
    $qty = $cart[$p['id']];
    $items[] = $p + ['qty' => $qty, 'line' => $p['price']*$qty];
    $subtotal += $p['price'] * $qty;
}
$shipping = $subtotal < 500 ? 49 : 0;
$total    = $subtotal + $shipping;

// Existing addresses
$addrStmt = $pdo->prepare('SELECT * FROM addresses WHERE user_id=:uid ORDER BY is_default DESC');
$addrStmt->execute(['uid' => $_SESSION['user_id']]);
$addresses = $addrStmt->fetchAll();

$errors = []; $step = 'address'; // address | payment | confirm

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ── Save new address ──────────────────────────────────────
    if ($action === 'save_address') {
        $f = [
            'full_name' => trim($_POST['full_name'] ?? ''),
            'phone'     => trim($_POST['addr_phone'] ?? ''),
            'line1'     => trim($_POST['line1'] ?? ''),
            'line2'     => trim($_POST['line2'] ?? ''),
            'city'      => trim($_POST['city'] ?? ''),
            'state'     => trim($_POST['state'] ?? ''),
            'pincode'   => trim($_POST['pincode'] ?? ''),
            'country'   => trim($_POST['country'] ?? 'India'),
        ];
        if (!$f['full_name']) $errors[] = 'Full name is required.';
        if (!preg_match('/^[0-9]{10}$/', $f['phone'])) $errors[] = 'Phone must be 10 digits.';
        if (!$f['line1'])  $errors[] = 'Address line 1 is required.';
        if (!$f['city'])   $errors[] = 'City is required.';
        if (!$f['state'])  $errors[] = 'State is required.';
        if (!preg_match('/^[0-9]{6}$/', $f['pincode'])) $errors[] = 'Pincode must be 6 digits.';

        if (!$errors) {
            // If first address, set as default
            $isDefault = empty($addresses) ? 1 : (isset($_POST['make_default']) ? 1 : 0);
            if ($isDefault) $pdo->prepare('UPDATE addresses SET is_default=0 WHERE user_id=:u')->execute(['u'=>$_SESSION['user_id']]);
            $ins = $pdo->prepare('INSERT INTO addresses (user_id,full_name,phone,line1,line2,city,state,pincode,country,is_default)
                                   VALUES (:uid,:fn,:ph,:l1,:l2,:ci,:st,:pc,:co,:def)');
            $ins->execute(['uid'=>$_SESSION['user_id'],'fn'=>$f['full_name'],'ph'=>$f['phone'],
                           'l1'=>$f['line1'],'l2'=>$f['line2'],'ci'=>$f['city'],'st'=>$f['state'],
                           'pc'=>$f['pincode'],'co'=>$f['country'],'def'=>$isDefault]);
            $addrStmt->execute(['uid'=>$_SESSION['user_id']]);
            $addresses = $addrStmt->fetchAll();
            flash('success', 'Address saved!');
        }
    }

    // ── Place order ───────────────────────────────────────────
    if ($action === 'place_order') {
        $addrId  = (int)($_POST['selected_address'] ?? 0);
        $payment = trim($_POST['payment_method'] ?? 'COD');

        if (!$addrId) { $errors[] = 'Please select a delivery address.'; }
        if (!in_array($payment, ['COD','UPI','Card','NetBanking'])) { $errors[] = 'Invalid payment method.'; }

        if (!$errors) {
            $pdo->beginTransaction();
            try {
                // Create order
                $ins = $pdo->prepare('INSERT INTO orders (user_id,address_id,subtotal,shipping,total,payment_method,payment_status)
                                       VALUES (:uid,:aid,:sub,:ship,:tot,:pay,:pstat)');
                $pstat = $payment === 'COD' ? 'pending' : 'paid';
                $ins->execute(['uid'=>$_SESSION['user_id'],'aid'=>$addrId,'sub'=>$subtotal,
                               'ship'=>$shipping,'tot'=>$total,'pay'=>$payment,'pstat'=>$pstat]);
                $orderId = $pdo->lastInsertId();

                // Order items
                $iins = $pdo->prepare('INSERT INTO order_items (order_id,product_id,quantity,unit_price) VALUES (:oid,:pid,:qty,:up)');
                foreach ($items as $it) {
                    $iins->execute(['oid'=>$orderId,'pid'=>$it['id'],'qty'=>$it['qty'],'up'=>$it['price']]);
                    // Decrement stock
                    $pdo->prepare('UPDATE products SET stock=stock-:q WHERE id=:id')->execute(['q'=>$it['qty'],'id'=>$it['id']]);
                }

                // Transaction record
                $ref = 'TXN_'.strtoupper(uniqid());
                $pdo->prepare('INSERT INTO transactions (order_id,amount,method,status,reference) VALUES (:oid,:amt,:mth,:stat,:ref)')
                    ->execute(['oid'=>$orderId,'amt'=>$total,'mth'=>$payment,'stat'=>$pstat,'ref'=>$ref]);

                $pdo->commit();
                unset($_SESSION['cart']);
                flash('success', "🎉 Order #$orderId placed successfully! Ref: $ref");
                header('Location: orders.php'); exit;
            } catch (Exception $e) {
                $pdo->rollBack();
                $errors[] = 'Could not place order. Please try again.';
            }
        }
    }
}

$pageTitle = 'Checkout — Shoply';
include __DIR__.'/includes/header.php';
?>
<style>
.checkout-wrap{max-width:1100px;margin:0 auto;padding:50px 40px;display:grid;grid-template-columns:1fr 340px;gap:40px;align-items:start}
@media(max-width:768px){.checkout-wrap{grid-template-columns:1fr;padding:30px 16px}}
.page-title{font-family:'Playfair Display',serif;font-size:30px;color:var(--brown-dark);margin-bottom:24px}
.section-card{background:var(--card);border:2px solid var(--border);padding:28px;margin-bottom:24px}
.section-card h3{font-family:'Playfair Display',serif;font-size:18px;color:var(--brown-dark);margin-bottom:18px;padding-bottom:10px;border-bottom:1px solid var(--border)}
/* address cards */
.addr-list{display:flex;flex-direction:column;gap:12px;margin-bottom:18px}
.addr-radio-card{border:2px solid var(--border);padding:16px;cursor:pointer;transition:border-color .2s;position:relative}
.addr-radio-card:has(input:checked),.addr-radio-card.selected{border-color:var(--brown-mid);background:rgba(107,76,59,.05)}
.addr-radio-card label{cursor:pointer;font-size:14px;color:var(--text);line-height:1.7;display:block;padding-left:24px}
.addr-radio-card input[type=radio]{position:absolute;top:18px;left:14px}
.default-tag{font-size:11px;background:var(--accent2);color:#fff;padding:2px 8px;border-radius:10px;margin-left:8px}
/* new addr form */
.addr-form-toggle{font-size:13px;color:var(--accent2);font-weight:600;cursor:pointer;border:none;background:none;padding:0;margin-bottom:18px;font-family:'DM Sans',sans-serif}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.form-grid .full{grid-column:1/-1}
label.field-lbl{display:block;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:1px;color:var(--muted);margin-bottom:5px}
input[type=text]{width:100%;padding:10px 12px;border:1.5px solid var(--border);background:var(--cream);font-size:14px;font-family:'DM Sans',sans-serif;transition:border .2s}
input[type=text]:focus{outline:none;border-color:var(--brown-mid)}
.check-row{display:flex;align-items:center;gap:8px;font-size:13px;color:var(--muted);margin-top:4px}
/* payment */
.pay-opts{display:flex;flex-wrap:wrap;gap:12px;margin-top:6px}
.pay-opt{border:2px solid var(--border);padding:12px 20px;cursor:pointer;display:flex;align-items:center;gap:8px;font-size:14px;transition:all .2s}
.pay-opt:has(input:checked){border-color:var(--brown-mid);background:rgba(107,76,59,.05);font-weight:600}
.pay-opt input{accent-color:var(--brown-mid)}
/* order summary sidebar */
.summary-card{background:var(--card);border:2px solid var(--border);padding:28px;position:sticky;top:84px}
.summary-card h3{font-family:'Playfair Display',serif;font-size:18px;margin-bottom:18px;padding-bottom:10px;border-bottom:1px solid var(--border)}
.summary-item{display:flex;gap:12px;margin-bottom:16px;align-items:center}
.summary-item img{width:54px;height:54px;object-fit:cover;border:1px solid var(--border)}
.summary-item-name{font-size:13px;font-weight:500;color:var(--brown-dark)}
.summary-item-sub{font-size:12px;color:var(--muted)}
.summary-row{display:flex;justify-content:space-between;font-size:14px;color:var(--muted);margin-bottom:10px}
.summary-row.total{font-size:18px;font-weight:700;color:var(--brown-dark);border-top:2px solid var(--border);padding-top:14px;margin-top:6px}
.btn-place{width:100%;padding:15px;background:var(--brown-dark);color:var(--cream);border:none;font-family:'DM Sans',sans-serif;font-size:16px;font-weight:700;letter-spacing:.5px;cursor:pointer;transition:background .25s;margin-top:20px}
.btn-place:hover{background:var(--brown-mid)}
.errors{background:#f8d7da;border:1px solid #f1aeb5;color:#721c24;padding:12px 16px;margin-bottom:18px;font-size:13px}
.errors li{margin-left:16px;line-height:1.8}
.btn-save-addr{padding:10px 22px;background:var(--brown-mid);color:#fff;border:none;font-family:'DM Sans',sans-serif;font-size:14px;font-weight:600;cursor:pointer;margin-top:14px;transition:background .2s}
.btn-save-addr:hover{background:var(--brown-dark)}
</style>

<form method="post" id="checkoutForm">
<div class="checkout-wrap">
  <div>
    <h1 class="page-title">Checkout</h1>

    <?php if($errors): ?>
      <div class="errors"><ul><?php foreach($errors as $e) echo "<li>$e</li>"; ?></ul></div>
    <?php endif; ?>

    <!-- ── STEP 1: Delivery Address ── -->
    <div class="section-card">
      <h3>📍 Delivery Address</h3>

      <?php if($addresses): ?>
        <div class="addr-list" id="addrList">
          <?php foreach($addresses as $a): ?>
            <div class="addr-radio-card">
              <input type="radio" name="selected_address" value="<?= $a['id'] ?>"
                     <?= $a['is_default'] ? 'checked' : '' ?> required>
              <label>
                <strong><?= htmlspecialchars($a['full_name']) ?></strong>
                <?php if($a['is_default']): ?><span class="default-tag">Default</span><?php endif; ?>
                <br>
                <?= htmlspecialchars($a['line1']) ?>
                <?= $a['line2'] ? ', '.htmlspecialchars($a['line2']) : '' ?><br>
                <?= htmlspecialchars($a['city']) ?>, <?= htmlspecialchars($a['state']) ?> – <?= htmlspecialchars($a['pincode']) ?><br>
                <?= htmlspecialchars($a['country']) ?> &nbsp;|&nbsp; 📞 <?= htmlspecialchars($a['phone']) ?>
              </label>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p style="color:var(--muted);font-size:14px;margin-bottom:16px">No saved addresses. Please add one below.</p>
      <?php endif; ?>

      <button type="button" class="addr-form-toggle" onclick="toggleAddrForm()">
        + Add new address
      </button>

      <div id="newAddrForm" style="display:none">
        <div class="form-grid">
          <div class="full">
            <label class="field-lbl">Full Name *</label>
            <input type="text" name="full_name" placeholder="As on ID">
          </div>
          <div>
            <label class="field-lbl">Phone *</label>
            <input type="text" name="addr_phone" placeholder="10-digit mobile" maxlength="10">
          </div>
          <div>
            <label class="field-lbl">Pincode *</label>
            <input type="text" name="pincode" placeholder="6-digit PIN" maxlength="6">
          </div>
          <div class="full">
            <label class="field-lbl">Address Line 1 *</label>
            <input type="text" name="line1" placeholder="House/Flat No, Street">
          </div>
          <div class="full">
            <label class="field-lbl">Address Line 2</label>
            <input type="text" name="line2" placeholder="Landmark, Area (optional)">
          </div>
          <div>
            <label class="field-lbl">City *</label>
            <input type="text" name="city">
          </div>
          <div>
            <label class="field-lbl">State *</label>
            <input type="text" name="state">
          </div>
          <div>
            <label class="field-lbl">Country</label>
            <input type="text" name="country" value="India">
          </div>
          <?php if($addresses): ?>
          <div class="check-row full">
            <input type="checkbox" name="make_default" id="make_default">
            <label for="make_default">Set as default address</label>
          </div>
          <?php endif; ?>
        </div>
        <button type="submit" name="action" value="save_address" class="btn-save-addr">
          Save Address
        </button>
      </div>
    </div>

    <!-- ── STEP 2: Payment Method ── -->
    <div class="section-card">
      <h3>💳 Payment Method</h3>
      <div class="pay-opts">
        <?php foreach(['COD'=>'💵 Cash on Delivery','UPI'=>'📲 UPI / GPay','Card'=>'💳 Credit / Debit Card','NetBanking'=>'🏦 Net Banking'] as $val=>$lbl): ?>
          <label class="pay-opt">
            <input type="radio" name="payment_method" value="<?= $val ?>" <?= $val==='COD'?'checked':'' ?> required>
            <?= $lbl ?>
          </label>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- ── Sidebar Summary ── -->
  <aside>
    <div class="summary-card">
      <h3>Order Summary</h3>
      <?php foreach($items as $it): ?>
        <div class="summary-item">
          <img src="<?= htmlspecialchars($it['image']) ?>" alt="">
          <div>
            <div class="summary-item-name"><?= htmlspecialchars($it['name']) ?></div>
            <div class="summary-item-sub">Qty: <?= $it['qty'] ?> × ₹<?= number_format($it['price'],0) ?></div>
          </div>
          <div style="margin-left:auto;font-weight:600;font-size:14px">₹<?= number_format($it['line'],0) ?></div>
        </div>
      <?php endforeach; ?>

      <div class="summary-row"><span>Subtotal</span><span>₹<?= number_format($subtotal,0) ?></span></div>
      <div class="summary-row"><span>Shipping</span><span><?= $shipping>0?"₹$shipping":'FREE' ?></span></div>
      <div class="summary-row total"><span>Total</span><span>₹<?= number_format($total,0) ?></span></div>

      <button type="submit" name="action" value="place_order" class="btn-place">
        Place Order →
      </button>
    </div>
  </aside>
</div>
</form>

<footer class="site-footer">
  <div class="footer-grid">
    <div class="footer-col"><h4>Shoply</h4><p>Vintage finds, unbeatable deals.</p></div>
    <div class="footer-col"><h4>Secure Checkout</h4><p>All transactions are encrypted.</p></div>
    <div class="footer-col"><h4>Contact</h4><p>📞 1234567890</p></div>
    <div class="footer-col"><h4>Support</h4><a href="#">FAQ</a><a href="#">Returns</a></div>
  </div>
  <div class="footer-bottom">&copy; <?= date('Y') ?> Shoply. All rights reserved.</div>
</footer>

<script>
function toggleAddrForm() {
  const f = document.getElementById('newAddrForm');
  f.style.display = f.style.display === 'none' ? 'block' : 'none';
}
<?php if(!empty($_POST['action']) && $_POST['action']==='save_address'): ?>
document.addEventListener('DOMContentLoaded',()=>{ document.getElementById('newAddrForm').style.display='block'; });
<?php endif; ?>
</script>
</body></html>
