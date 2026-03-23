<?php
session_start();
require __DIR__.'/../includes/config.php';
requireAdmin();

$pdo = getDB();

// ── Update order status ───────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $oid    = (int)($_POST['order_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $valid  = ['pending','confirmed','shipped','delivered','cancelled'];

    if ($oid && in_array($status, $valid)) {
        $pdo->prepare('UPDATE orders SET status=:s WHERE id=:id')->execute(['s'=>$status,'id'=>$oid]);
        // If cancelled, mark payment as refunded if it was paid
        if ($status === 'cancelled') {
            $pdo->prepare("UPDATE orders SET payment_status='refunded' WHERE id=:id AND payment_status='paid'")->execute(['id'=>$oid]);
        }
        flash('success', "Order #$oid updated to ".ucfirst($status).".");
        header('Location: orders.php'); exit;
    }
}

// ── Filters ───────────────────────────────────────────────────
$statusFilter = $_GET['status'] ?? 'all';
$search       = trim($_GET['q'] ?? '');
$dateFrom     = $_GET['date_from'] ?? '';
$dateTo       = $_GET['date_to'] ?? '';

$where = ['1=1']; $params = [];
if ($statusFilter !== 'all') { $where[] = 'o.status=:st'; $params['st'] = $statusFilter; }
if ($search) { $where[] = '(u.username LIKE :q OR CAST(o.id AS CHAR) LIKE :q2)'; $params['q']="%$search%"; $params['q2']="%$search%"; }
if ($dateFrom) { $where[] = 'DATE(o.created_at)>=:df'; $params['df']=$dateFrom; }
if ($dateTo)   { $where[] = 'DATE(o.created_at)<=:dt'; $params['dt']=$dateTo; }

$sql = 'SELECT o.*, u.username, u.phone,
               a.full_name as ship_name, a.city, a.state, a.pincode,
               COUNT(oi.id) as item_count
        FROM orders o
        JOIN users u ON u.id=o.user_id
        LEFT JOIN addresses a ON a.id=o.address_id
        LEFT JOIN order_items oi ON oi.order_id=o.id
        WHERE '.implode(' AND ',$where).'
        GROUP BY o.id
        ORDER BY o.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll();

// Stats
$totalOrders   = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pendingOrders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status='pending'")->fetchColumn();
$totalRevenue  = $pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status NOT IN ('cancelled')")->fetchColumn();

$statusColors=['pending'=>['#fff3cd','#856404'],'confirmed'=>['#cce5ff','#004085'],
               'shipped'=>['#d1ecf1','#0c5460'],'delivered'=>['#d4edda','#155724'],'cancelled'=>['#f8d7da','#721c24']];

$pageTitle = 'Orders — Admin';
include __DIR__.'/includes/admin_header.php';
?>

<div class="stats-grid" style="margin-bottom:24px">
  <div class="stat-card"><h4>Total Orders</h4><div class="value"><?= $totalOrders ?></div></div>
  <div class="stat-card"><h4>Pending</h4><div class="value" style="color:var(--accent)"><?= $pendingOrders ?></div></div>
  <div class="stat-card"><h4>Total Revenue</h4><div class="value">₹<?= number_format($totalRevenue,0) ?></div></div>
</div>

<div class="table-card">
  <div class="table-header">
    <h3>Orders <span style="font-size:14px;font-weight:400;color:var(--muted)">(<?= count($orders) ?> shown)</span></h3>
    <form method="get" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
      <select name="status" class="tbl-search" style="width:130px" onchange="this.form.submit()">
        <option value="all"       <?= $statusFilter==='all'?'selected':'' ?>>All Status</option>
        <option value="pending"   <?= $statusFilter==='pending'?'selected':'' ?>>Pending</option>
        <option value="confirmed" <?= $statusFilter==='confirmed'?'selected':'' ?>>Confirmed</option>
        <option value="shipped"   <?= $statusFilter==='shipped'?'selected':'' ?>>Shipped</option>
        <option value="delivered" <?= $statusFilter==='delivered'?'selected':'' ?>>Delivered</option>
        <option value="cancelled" <?= $statusFilter==='cancelled'?'selected':'' ?>>Cancelled</option>
      </select>
      <input type="text" name="q" class="tbl-search" placeholder="Order # or username" value="<?= htmlspecialchars($search) ?>">
      <input type="date" name="date_from" class="tbl-search" style="width:145px" value="<?= $dateFrom ?>">
      <input type="date" name="date_to"   class="tbl-search" style="width:145px" value="<?= $dateTo ?>">
      <button type="submit" class="btn btn-sm btn-primary">Filter</button>
      <a href="orders.php" class="btn btn-sm btn-secondary">Clear</a>
    </form>
  </div>
  <div style="overflow-x:auto">
  <table class="data-table">
    <thead><tr>
      <th>Order #</th><th>Customer</th><th>Ship To</th><th>Items</th>
      <th>Total</th><th>Payment</th><th>Status</th><th>Date</th><th>Update Status</th>
    </tr></thead>
    <tbody>
    <?php foreach($orders as $o):
      $sc = $statusColors[$o['status']]??['#eee','#333'];
    ?>
      <tr>
        <td><strong>#<?= $o['id'] ?></strong></td>
        <td>
          <strong><?= htmlspecialchars($o['username']) ?></strong><br>
          <span style="font-size:11px;color:var(--muted)"><?= htmlspecialchars($o['phone']) ?></span>
        </td>
        <td style="font-size:12px">
          <?php if($o['ship_name']): ?>
            <?= htmlspecialchars($o['ship_name']) ?><br>
            <?= htmlspecialchars($o['city'].', '.$o['state'].' '.$o['pincode']) ?>
          <?php else: ?>—<?php endif; ?>
        </td>
        <td><?= $o['item_count'] ?></td>
        <td><strong>₹<?= number_format($o['total'],0) ?></strong></td>
        <td style="font-size:12px">
          <?= htmlspecialchars($o['payment_method']) ?><br>
          <span style="color:<?= $o['payment_status']==='paid'?'#155724':($o['payment_status']==='refunded'?'#004085':'#856404') ?>">
            <?= ucfirst($o['payment_status']) ?>
          </span>
        </td>
        <td><span class="badge" style="background:<?= $sc[0] ?>;color:<?= $sc[1] ?>"><?= ucfirst($o['status']) ?></span></td>
        <td style="font-size:12px;color:var(--muted);white-space:nowrap"><?= date('d M Y',strtotime($o['created_at'])) ?><br><?= date('H:i',strtotime($o['created_at'])) ?></td>
        <td>
          <form method="post" style="display:flex;gap:6px;align-items:center">
            <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
            <select name="status" style="padding:5px 8px;border:1px solid var(--border);font-size:12px;background:var(--cream);font-family:'DM Sans',sans-serif">
              <?php foreach(['pending','confirmed','shipped','delivered','cancelled'] as $st): ?>
                <option value="<?= $st ?>" <?= $o['status']===$st?'selected':'' ?>><?= ucfirst($st) ?></option>
              <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-sm btn-primary">Save</button>
          </form>
        </td>
      </tr>
      <!-- Expandable items row -->
      <tr style="background:rgba(61,43,31,.02)">
        <td colspan="9" style="padding:0 16px 12px 48px">
          <?php
          $itemsStmt = $pdo->prepare('SELECT oi.*, p.name, p.image FROM order_items oi JOIN products p ON p.id=oi.product_id WHERE oi.order_id=:oid');
          $itemsStmt->execute(['oid'=>$o['id']]);
          $orderItems = $itemsStmt->fetchAll();
          ?>
          <div style="display:flex;gap:12px;flex-wrap:wrap;padding-top:8px">
          <?php foreach($orderItems as $it): ?>
            <div style="display:flex;align-items:center;gap:8px;background:var(--card);border:1px solid var(--border);padding:6px 12px;font-size:12px">
              <?php if($it['image']): ?><img src="../<?= htmlspecialchars($it['image']) ?>" style="width:32px;height:32px;object-fit:cover"><?php endif; ?>
              <span><?= htmlspecialchars($it['name']) ?></span>
              <span style="color:var(--muted)">× <?= $it['quantity'] ?></span>
              <span style="font-weight:600">₹<?= number_format($it['unit_price']*$it['quantity'],0) ?></span>
            </div>
          <?php endforeach; ?>
          </div>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if(empty($orders)): ?>
      <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:40px">No orders found.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<?php include __DIR__.'/includes/admin_footer.php'; ?>
