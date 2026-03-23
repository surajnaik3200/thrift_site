<?php
session_start();
require __DIR__.'/../includes/config.php';
requireAdmin();

$pdo = getDB();

$stats = [
    'users'    => $pdo->query('SELECT COUNT(*) FROM users WHERE is_admin=0')->fetchColumn(),
    'products' => $pdo->query('SELECT COUNT(*) FROM products WHERE is_active=1')->fetchColumn(),
    'orders'   => $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn(),
    'revenue'  => $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status != 'cancelled'")->fetchColumn(),
    'pending'  => $pdo->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn(),
    'today'    => $pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at)=CURDATE()")->fetchColumn(),
];

$recentOrders = $pdo->query('
    SELECT o.id, o.total, o.status, o.payment_method, o.created_at, u.username
    FROM orders o JOIN users u ON u.id=o.user_id
    ORDER BY o.created_at DESC LIMIT 8
')->fetchAll();

$topProducts = $pdo->query('
    SELECT p.name, p.price, SUM(oi.quantity) AS sold, SUM(oi.quantity*oi.unit_price) AS revenue
    FROM order_items oi JOIN products p ON p.id=oi.product_id
    GROUP BY p.id ORDER BY sold DESC LIMIT 6
')->fetchAll();

$pageTitle = 'Dashboard — Admin';
include __DIR__.'/includes/admin_header.php';
?>
<style>
.welcome-bar{background:linear-gradient(135deg,var(--brown-dark),var(--brown-mid));color:var(--cream);padding:20px 28px;margin-bottom:28px;border-radius:2px}
.welcome-bar h2{font-family:'Playfair Display',serif;font-size:22px;margin-bottom:4px}
.welcome-bar p{font-size:13px;opacity:.7}
.two-col{display:grid;grid-template-columns:1fr 1fr;gap:24px}
@media(max-width:900px){.two-col{grid-template-columns:1fr}}
</style>

<div class="welcome-bar">
  <h2>Good <?= (date('H')<12?'Morning':( date('H')<17?'Afternoon':'Evening')) ?>, <?= htmlspecialchars($_SESSION['username']) ?>!</h2>
  <p><?= date('l, d F Y') ?> &nbsp;|&nbsp; Here's what's happening with your store.</p>
</div>

<div class="stats-grid">
  <div class="stat-card">
    <h4>Total Revenue</h4>
    <div class="value">₹<?= number_format($stats['revenue'],0) ?></div>
    <div class="sub">All completed orders</div>
  </div>
  <div class="stat-card">
    <h4>Total Orders</h4>
    <div class="value"><?= $stats['orders'] ?></div>
    <div class="sub"><?= $stats['today'] ?> today &nbsp;|&nbsp; <?= $stats['pending'] ?> pending</div>
  </div>
  <div class="stat-card">
    <h4>Customers</h4>
    <div class="value"><?= $stats['users'] ?></div>
    <div class="sub">Registered users</div>
  </div>
  <div class="stat-card">
    <h4>Active Products</h4>
    <div class="value"><?= $stats['products'] ?></div>
    <div class="sub">In your catalog</div>
  </div>
</div>

<div class="two-col">
  <!-- Recent Orders -->
  <div class="table-card">
    <div class="table-header">
      <h3>Recent Orders</h3>
      <a href="orders.php" class="btn btn-sm btn-secondary">View All</a>
    </div>
    <table class="data-table">
      <thead><tr>
        <th>#</th><th>Customer</th><th>Amount</th><th>Status</th><th>Date</th>
      </tr></thead>
      <tbody>
      <?php foreach($recentOrders as $o):
        $colors=['pending'=>['#fff3cd','#856404'],'confirmed'=>['#cce5ff','#004085'],
                 'shipped'=>['#d1ecf1','#0c5460'],'delivered'=>['#d4edda','#155724'],'cancelled'=>['#f8d7da','#721c24']];
        $c=$colors[$o['status']]??['#eee','#333'];
      ?>
        <tr>
          <td><strong>#<?= $o['id'] ?></strong></td>
          <td><?= htmlspecialchars($o['username']) ?></td>
          <td>₹<?= number_format($o['total'],0) ?></td>
          <td><span class="badge" style="background:<?=$c[0]?>;color:<?=$c[1]?>"><?= ucfirst($o['status']) ?></span></td>
          <td style="color:var(--muted);font-size:12px"><?= date('d M, H:i',strtotime($o['created_at'])) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <!-- Top Products -->
  <div class="table-card">
    <div class="table-header">
      <h3>Top Products</h3>
      <a href="products.php" class="btn btn-sm btn-secondary">Manage</a>
    </div>
    <table class="data-table">
      <thead><tr>
        <th>Product</th><th>Price</th><th>Sold</th><th>Revenue</th>
      </tr></thead>
      <tbody>
      <?php foreach($topProducts as $p): ?>
        <tr>
          <td style="max-width:180px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($p['name']) ?></td>
          <td>₹<?= number_format($p['price'],0) ?></td>
          <td><strong><?= $p['sold'] ?></strong></td>
          <td>₹<?= number_format($p['revenue'],0) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if(empty($topProducts)): ?>
        <tr><td colspan="4" style="text-align:center;color:var(--muted);padding:24px">No sales yet</td></tr>
      <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php include __DIR__.'/includes/admin_footer.php'; ?>
