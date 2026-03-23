<?php
session_start();
require __DIR__.'/includes/config.php';
requireLogin();

$pdo = getDB();
$stmt = $pdo->prepare('
    SELECT o.*, a.full_name, a.city, a.state, a.pincode,
           COUNT(oi.id) AS item_count
    FROM orders o
    LEFT JOIN addresses a ON a.id = o.address_id
    LEFT JOIN order_items oi ON oi.order_id = o.id
    WHERE o.user_id = :uid
    GROUP BY o.id
    ORDER BY o.created_at DESC
');
$stmt->execute(['uid'=>$_SESSION['user_id']]);
$orders = $stmt->fetchAll();

$statusColors = [
    'pending'=>['#fff3cd','#856404'],
    'confirmed'=>['#cce5ff','#004085'],
    'shipped'=>['#d1ecf1','#0c5460'],
    'delivered'=>['#d4edda','#155724'],
    'cancelled'=>['#f8d7da','#721c24'],
];

$pageTitle = 'My Orders — Shoply';
include __DIR__.'/includes/header.php';
?>
<style>
.orders-wrap{max-width:900px;margin:0 auto;padding:50px 40px}
.page-title{font-family:'Playfair Display',serif;font-size:32px;color:var(--brown-dark);margin-bottom:8px}
.order-card{background:var(--card);border:2px solid var(--border);margin-bottom:20px;overflow:hidden}
.order-header{display:flex;justify-content:space-between;align-items:center;padding:16px 20px;background:rgba(61,43,31,.04);border-bottom:1px solid var(--border);flex-wrap:wrap;gap:10px}
.order-id{font-weight:700;font-size:15px;color:var(--brown-dark)}
.order-date{font-size:12px;color:var(--muted)}
.status-badge{padding:4px 12px;border-radius:12px;font-size:12px;font-weight:600;letter-spacing:.3px}
.order-body{padding:20px}
.order-meta{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;margin-bottom:16px}
.meta-field label{font-size:11px;text-transform:uppercase;letter-spacing:1px;color:var(--muted);font-weight:600;display:block;margin-bottom:3px}
.meta-field p{font-size:14px;color:var(--text)}
.order-items-preview{border-top:1px solid var(--border);padding-top:14px;margin-top:4px}
.order-items-preview p{font-size:13px;color:var(--muted)}
a.view-link{font-size:13px;color:var(--accent2);font-weight:600;text-decoration:none}
.empty-state{text-align:center;padding:80px;color:var(--muted)}
.empty-state h2{font-family:'Playfair Display',serif;font-size:26px;margin-bottom:10px;color:var(--brown-dark)}
.empty-state a{display:inline-block;margin-top:16px;padding:12px 28px;background:var(--brown-dark);color:var(--cream);font-weight:600}
</style>

<div class="orders-wrap">
  <h1 class="page-title">My Orders</h1>
  <p style="color:var(--muted);font-size:13px;margin-bottom:30px"><?= count($orders) ?> order<?= count($orders)!=1?'s':'' ?></p>

  <?php if(empty($orders)): ?>
    <div class="empty-state">
      <h2>No orders yet</h2>
      <p>Looks like you haven't placed any orders.</p>
      <a href="index.php">Start Shopping</a>
    </div>
  <?php else: ?>
    <?php foreach($orders as $o):
      $sc = $statusColors[$o['status']] ?? ['#eee','#333'];
    ?>
      <div class="order-card">
        <div class="order-header">
          <div>
            <div class="order-id">Order #<?= $o['id'] ?></div>
            <div class="order-date"><?= date('d M Y, h:i A', strtotime($o['created_at'])) ?></div>
          </div>
          <span class="status-badge" style="background:<?= $sc[0] ?>;color:<?= $sc[1] ?>">
            <?= ucfirst($o['status']) ?>
          </span>
        </div>
        <div class="order-body">
          <div class="order-meta">
            <div class="meta-field"><label>Total</label><p style="font-weight:700;font-size:16px">₹<?= number_format($o['total'],0) ?></p></div>
            <div class="meta-field"><label>Items</label><p><?= $o['item_count'] ?> item<?= $o['item_count']!=1?'s':'' ?></p></div>
            <div class="meta-field"><label>Payment</label><p><?= htmlspecialchars($o['payment_method']) ?> — <span style="color:<?= $o['payment_status']==='paid'?'#155724':'#856404' ?>"><?= ucfirst($o['payment_status']) ?></span></p></div>
            <div class="meta-field"><label>Ship to</label><p><?= $o['full_name'] ? htmlspecialchars($o['full_name'].', '.$o['city']) : '—' ?></p></div>
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<footer class="site-footer">
  <div class="footer-grid">
    <div class="footer-col"><h4>Shoply</h4><p>Vintage finds, unbeatable deals.</p></div>
    <div class="footer-col"><h4>Contact</h4><p>📞 1234567890</p></div>
    <div class="footer-col"><h4>Follow Us</h4><a href="#">Instagram</a></div>
    <div class="footer-col"><h4>Support</h4><a href="#">Returns</a></div>
  </div>
  <div class="footer-bottom">&copy; <?= date('Y') ?> Shoply. All rights reserved.</div>
</footer>
</body></html>
