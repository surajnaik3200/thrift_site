<?php
session_start();
require __DIR__.'/../includes/config.php';
requireAdmin();

$pdo = getDB();

// ── Filters ───────────────────────────────────────────────────
$statusFilter = $_GET['status'] ?? 'all';
$methodFilter = $_GET['method'] ?? 'all';
$search       = trim($_GET['q'] ?? '');
$dateFrom     = $_GET['date_from'] ?? '';
$dateTo       = $_GET['date_to'] ?? '';

$where = ['1=1']; $params = [];
if ($statusFilter !== 'all') { $where[] = 't.status=:st'; $params['st']=$statusFilter; }
if ($methodFilter !== 'all') { $where[] = 't.method=:mt'; $params['mt']=$methodFilter; }
if ($search) { $where[] = '(t.reference LIKE :q OR u.username LIKE :q2 OR CAST(t.id AS CHAR) LIKE :q3)'; $params['q']="%$search%"; $params['q2']="%$search%"; $params['q3']="%$search%"; }
if ($dateFrom) { $where[] = 'DATE(t.created_at)>=:df'; $params['df']=$dateFrom; }
if ($dateTo)   { $where[] = 'DATE(t.created_at)<=:dt'; $params['dt']=$dateTo; }

$sql = 'SELECT t.*, o.total AS order_total, o.status AS order_status, u.username, u.phone
        FROM transactions t
        JOIN orders o ON o.id=t.order_id
        JOIN users  u ON u.id=o.user_id
        WHERE '.implode(' AND ',$where).'
        ORDER BY t.created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$transactions = $stmt->fetchAll();

// Summary stats
$totalPaid    = $pdo->query("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE status='success'")->fetchColumn();
$totalFailed  = $pdo->query("SELECT COUNT(*) FROM transactions WHERE status='failed'")->fetchColumn();
$totalPending = $pdo->query("SELECT COUNT(*) FROM transactions WHERE status='pending'")->fetchColumn();
$totalCount   = $pdo->query("SELECT COUNT(*) FROM transactions")->fetchColumn();

$methods = $pdo->query("SELECT DISTINCT method FROM transactions ORDER BY method")->fetchAll(PDO::FETCH_COLUMN);

$statusColors = [
    'success'  => ['#d4edda','#155724'],
    'failed'   => ['#f8d7da','#721c24'],
    'pending'  => ['#fff3cd','#856404'],
    'refunded' => ['#cce5ff','#004085'],
];

$pageTitle = 'Transactions — Admin';
include __DIR__.'/includes/admin_header.php';
?>

<!-- Summary Cards -->
<div class="stats-grid" style="margin-bottom:24px">
  <div class="stat-card">
    <h4>Total Collected</h4>
    <div class="value">₹<?= number_format($totalPaid,0) ?></div>
    <div class="sub">Successful transactions</div>
  </div>
  <div class="stat-card">
    <h4>All Transactions</h4>
    <div class="value"><?= $totalCount ?></div>
    <div class="sub"><?= $totalPending ?> pending</div>
  </div>
  <div class="stat-card">
    <h4>Failed Payments</h4>
    <div class="value" style="color:var(--accent)"><?= $totalFailed ?></div>
    <div class="sub">Needs attention</div>
  </div>
</div>

<div class="table-card">
  <div class="table-header">
    <h3>Payment Transactions <span style="font-size:14px;font-weight:400;color:var(--muted)">(<?= count($transactions) ?> shown)</span></h3>
    <form method="get" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
      <select name="status" class="tbl-search" style="width:130px" onchange="this.form.submit()">
        <option value="all"      <?= $statusFilter==='all'?'selected':'' ?>>All Status</option>
        <option value="success"  <?= $statusFilter==='success'?'selected':'' ?>>Success</option>
        <option value="pending"  <?= $statusFilter==='pending'?'selected':'' ?>>Pending</option>
        <option value="failed"   <?= $statusFilter==='failed'?'selected':'' ?>>Failed</option>
        <option value="refunded" <?= $statusFilter==='refunded'?'selected':'' ?>>Refunded</option>
      </select>
      <select name="method" class="tbl-search" style="width:130px" onchange="this.form.submit()">
        <option value="all">All Methods</option>
        <?php foreach($methods as $m): ?>
          <option value="<?= htmlspecialchars($m) ?>" <?= $methodFilter===$m?'selected':'' ?>><?= htmlspecialchars($m) ?></option>
        <?php endforeach; ?>
      </select>
      <input type="date" name="date_from" class="tbl-search" style="width:145px" value="<?= $dateFrom ?>">
      <input type="date" name="date_to"   class="tbl-search" style="width:145px" value="<?= $dateTo ?>">
      <input type="text" name="q" class="tbl-search" placeholder="Search ref/user…" value="<?= htmlspecialchars($search) ?>">
      <button type="submit" class="btn btn-sm btn-primary">Filter</button>
      <a href="transactions.php" class="btn btn-sm btn-secondary">Clear</a>
    </form>
  </div>

  <!-- Method breakdown pills -->
  <?php
  $methodBreakdown = $pdo->query("SELECT method, COUNT(*) as cnt, COALESCE(SUM(amount),0) as total FROM transactions WHERE status='success' GROUP BY method ORDER BY total DESC")->fetchAll();
  if($methodBreakdown):
  ?>
  <div style="padding:14px 20px;border-bottom:1px solid var(--border);display:flex;gap:10px;flex-wrap:wrap">
    <?php foreach($methodBreakdown as $mb): ?>
      <span style="background:var(--warm-bg);border:1px solid var(--border);padding:5px 14px;border-radius:20px;font-size:12px">
        <strong><?= htmlspecialchars($mb['method']) ?></strong> &nbsp;
        <?= $mb['cnt'] ?> txns &nbsp;·&nbsp; ₹<?= number_format($mb['total'],0) ?>
      </span>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>

  <div style="overflow-x:auto">
  <table class="data-table">
    <thead><tr>
      <th>TXN ID</th><th>Order #</th><th>Customer</th><th>Amount</th>
      <th>Method</th><th>Status</th><th>Reference</th><th>Date & Time</th>
    </tr></thead>
    <tbody>
    <?php foreach($transactions as $t):
      $sc = $statusColors[$t['status']] ?? ['#eee','#333'];
    ?>
      <tr>
        <td style="color:var(--muted);font-size:12px">#<?= $t['id'] ?></td>
        <td>
          <strong>#<?= $t['order_id'] ?></strong><br>
          <span class="badge" style="font-size:10px;background:<?= ['pending'=>'#fff3cd','confirmed'=>'#cce5ff','shipped'=>'#d1ecf1','delivered'=>'#d4edda','cancelled'=>'#f8d7da'][$t['order_status']]??'#eee' ?>;color:<?= ['pending'=>'#856404','confirmed'=>'#004085','shipped'=>'#0c5460','delivered'=>'#155724','cancelled'=>'#721c24'][$t['order_status']]??'#333' ?>">
            <?= ucfirst($t['order_status']) ?>
          </span>
        </td>
        <td>
          <strong><?= htmlspecialchars($t['username']) ?></strong><br>
          <span style="font-size:11px;color:var(--muted)"><?= htmlspecialchars($t['phone']) ?></span>
        </td>
        <td style="font-weight:700;font-size:16px">₹<?= number_format($t['amount'],2) ?></td>
        <td>
          <?= ['COD'=>'💵','UPI'=>'📲','Card'=>'💳','NetBanking'=>'🏦'][$t['method']]??'💰' ?>
          <?= htmlspecialchars($t['method']) ?>
        </td>
        <td>
          <span class="badge" style="background:<?= $sc[0] ?>;color:<?= $sc[1] ?>">
            <?= ucfirst($t['status']) ?>
          </span>
        </td>
        <td style="font-family:monospace;font-size:12px;color:var(--muted);max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="<?= htmlspecialchars($t['reference']??'') ?>">
          <?= htmlspecialchars($t['reference'] ?? '—') ?>
        </td>
        <td style="font-size:12px;color:var(--muted);white-space:nowrap">
          <?= date('d M Y',strtotime($t['created_at'])) ?><br>
          <strong><?= date('H:i:s',strtotime($t['created_at'])) ?></strong>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if(empty($transactions)): ?>
      <tr><td colspan="8" style="text-align:center;color:var(--muted);padding:40px">No transactions found.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>

  <!-- Footer total -->
  <?php if($transactions):
    $shownTotal = array_sum(array_column(array_filter($transactions,fn($t)=>$t['status']==='success'),'amount'));
  ?>
  <div style="padding:14px 20px;border-top:2px solid var(--border);text-align:right;font-size:14px">
    Shown total (success): <strong>₹<?= number_format($shownTotal,2) ?></strong>
  </div>
  <?php endif; ?>
</div>

<?php include __DIR__.'/includes/admin_footer.php'; ?>
