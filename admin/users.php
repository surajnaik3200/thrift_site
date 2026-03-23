<?php
session_start();
require __DIR__.'/../includes/config.php';
requireAdmin();

$pdo = getDB();

// ── Actions ───────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $uid    = (int)($_POST['user_id'] ?? 0);

    if ($action === 'toggle_admin' && $uid && $uid !== $_SESSION['user_id']) {
        $pdo->prepare('UPDATE users SET is_admin=1-is_admin WHERE id=:id')->execute(['id'=>$uid]);
        flash('success', 'User role updated.');
        header('Location: users.php'); exit;
    }

    if ($action === 'reset_password' && $uid) {
        $newPass = trim($_POST['new_password'] ?? '');
        if (strlen($newPass) < 8) {
            flash('error', 'Password must be at least 8 characters.');
        } else {
            $pdo->prepare('UPDATE users SET password=:h WHERE id=:id')
                ->execute(['h'=>password_hash($newPass,PASSWORD_BCRYPT),'id'=>$uid]);
            flash('success', 'Password reset successfully.');
        }
        header('Location: users.php'); exit;
    }

    if ($action === 'add_user') {
        $username = trim($_POST['username']??'');
        $phone    = trim($_POST['phone']??'');
        $email    = trim($_POST['email']??'');
        $pass     = trim($_POST['password']??'');
        $isAdmin  = isset($_POST['is_admin']) ? 1 : 0;
        $errors   = [];

        if (!preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username)) $errors[] = 'Invalid username.';
        if (!preg_match('/^[0-9]{10}$/', $phone)) $errors[] = 'Phone must be 10 digits.';
        if (strlen($pass) < 8) $errors[] = 'Password must be ≥ 8 chars.';

        $exists = $pdo->prepare('SELECT id FROM users WHERE username=:u');
        $exists->execute(['u'=>$username]);
        if ($exists->fetch()) $errors[] = 'Username already exists.';

        if (!$errors) {
            $pdo->prepare('INSERT INTO users (username,phone,email,password,is_admin) VALUES(:u,:p,:e,:h,:a)')
                ->execute(['u'=>$username,'p'=>$phone,'e'=>$email,'h'=>password_hash($pass,PASSWORD_BCRYPT),'a'=>$isAdmin]);
            flash('success', "User '$username' created.");
            header('Location: users.php'); exit;
        }
    }
}

// ── Fetch users ───────────────────────────────────────────────
$search = trim($_GET['q']??'');
$role   = $_GET['role']??'all';

$where=[]; $params=[];
if ($search) { $where[]='(username LIKE :q OR phone LIKE :q2 OR email LIKE :q3)'; $params['q']="%$search%"; $params['q2']="%$search%"; $params['q3']="%$search%"; }
if ($role==='admin')    $where[]='is_admin=1';
if ($role==='customer') $where[]='is_admin=0';

$sql = 'SELECT u.*, (SELECT COUNT(*) FROM orders WHERE user_id=u.id) AS order_count,
               (SELECT COALESCE(SUM(total),0) FROM orders WHERE user_id=u.id AND status!="cancelled") AS total_spent
        FROM users u'
      .($where ? ' WHERE '.implode(' AND ',$where) : '')
      .' ORDER BY u.created_at DESC';

$stmt=$pdo->prepare($sql);
$stmt->execute($params);
$users=$stmt->fetchAll();

$pageTitle = 'Users — Admin';
include __DIR__.'/includes/admin_header.php';
?>

<!-- Add User Form -->
<div class="form-section">
  <h3>+ Add New User</h3>
  <?php if(!empty($errors)): ?>
    <div class="flash flash-error"><ul><?php foreach($errors as $e) echo "<li>$e</li>"; ?></ul></div>
  <?php endif; ?>
  <form method="post">
    <input type="hidden" name="action" value="add_user">
    <div class="form-grid">
      <div>
        <label class="fl">Username *</label>
        <input type="text" name="username" value="<?= htmlspecialchars($_POST['username']??'') ?>">
      </div>
      <div>
        <label class="fl">Phone *</label>
        <input type="text" name="phone" maxlength="10" value="<?= htmlspecialchars($_POST['phone']??'') ?>">
      </div>
      <div>
        <label class="fl">Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($_POST['email']??'') ?>">
      </div>
      <div>
        <label class="fl">Password *</label>
        <input type="password" name="password" placeholder="Min 8 characters">
      </div>
      <div class="full" style="display:flex;align-items:center;gap:8px">
        <input type="checkbox" name="is_admin" id="is_admin_new" value="1">
        <label for="is_admin_new" style="text-transform:none;letter-spacing:0;font-size:14px;color:var(--text);font-weight:400">
          Grant admin access
        </label>
      </div>
    </div>
    <button type="submit" class="btn btn-primary" style="margin-top:8px">Create User</button>
  </form>
</div>

<!-- Users Table -->
<div class="table-card">
  <div class="table-header">
    <h3>All Users <span style="font-size:14px;font-weight:400;color:var(--muted)">(<?= count($users) ?>)</span></h3>
    <form method="get" style="display:flex;gap:8px;align-items:center;flex-wrap:wrap">
      <select name="role" class="tbl-search" style="width:130px" onchange="this.form.submit()">
        <option value="all"      <?= $role==='all'?'selected':'' ?>>All Roles</option>
        <option value="admin"    <?= $role==='admin'?'selected':'' ?>>Admins</option>
        <option value="customer" <?= $role==='customer'?'selected':'' ?>>Customers</option>
      </select>
      <input type="text" name="q" class="tbl-search" placeholder="Search name/phone…" value="<?= htmlspecialchars($search) ?>">
      <button type="submit" class="btn btn-sm btn-primary">Search</button>
    </form>
  </div>
  <div style="overflow-x:auto">
  <table class="data-table">
    <thead><tr>
      <th>ID</th><th>Username</th><th>Phone</th><th>Email</th><th>Role</th>
      <th>Orders</th><th>Spent</th><th>Joined</th><th>Actions</th>
    </tr></thead>
    <tbody>
    <?php foreach($users as $u): ?>
      <tr>
        <td style="color:var(--muted)">#<?= $u['id'] ?></td>
        <td><strong><?= htmlspecialchars($u['username']) ?></strong></td>
        <td><?= htmlspecialchars($u['phone']) ?></td>
        <td style="font-size:12px;color:var(--muted)"><?= htmlspecialchars($u['email']??'—') ?></td>
        <td>
          <span class="badge" style="background:<?= $u['is_admin']?'#cce5ff':'#e2e3e5' ?>;color:<?= $u['is_admin']?'#004085':'#383d41' ?>">
            <?= $u['is_admin']?'Admin':'Customer' ?>
          </span>
        </td>
        <td><?= $u['order_count'] ?></td>
        <td>₹<?= number_format($u['total_spent'],0) ?></td>
        <td style="font-size:12px;color:var(--muted)"><?= date('d M Y',strtotime($u['created_at'])) ?></td>
        <td style="white-space:nowrap">
          <!-- Toggle admin -->
          <?php if($u['id'] != $_SESSION['user_id']): ?>
          <form method="post" style="display:inline" onsubmit="return confirm('Change role for <?= htmlspecialchars($u['username']) ?>?')">
            <input type="hidden" name="action" value="toggle_admin">
            <input type="hidden" name="user_id" value="<?= $u['id'] ?>">
            <button type="submit" class="btn btn-sm <?= $u['is_admin']?'btn-danger':'btn-success' ?>">
              <?= $u['is_admin']?'Remove Admin':'Make Admin' ?>
            </button>
          </form>
          <?php else: ?>
            <span style="font-size:12px;color:var(--muted);font-style:italic">You</span>
          <?php endif; ?>

          <!-- Reset password modal trigger -->
          <button class="btn btn-sm btn-secondary" onclick="showReset(<?= $u['id'] ?>, '<?= htmlspecialchars($u['username'],ENT_QUOTES) ?>')">Reset PW</button>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if(empty($users)): ?>
      <tr><td colspan="9" style="text-align:center;color:var(--muted);padding:32px">No users found.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<!-- Reset Password Modal -->
<div id="resetModal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:1000;align-items:center;justify-content:center">
  <div style="background:var(--card);border:2px solid var(--border);padding:32px;max-width:380px;width:90%">
    <h3 style="font-family:'Playfair Display',serif;font-size:18px;margin-bottom:16px" id="resetTitle">Reset Password</h3>
    <form method="post">
      <input type="hidden" name="action" value="reset_password">
      <input type="hidden" name="user_id" id="resetUserId">
      <label class="fl">New Password</label>
      <input type="password" name="new_password" placeholder="Min 8 characters" style="margin-bottom:16px">
      <div style="display:flex;gap:10px">
        <button type="submit" class="btn btn-primary">Reset</button>
        <button type="button" class="btn btn-secondary" onclick="closeReset()">Cancel</button>
      </div>
    </form>
  </div>
</div>

<script>
function showReset(id, name) {
  document.getElementById('resetUserId').value = id;
  document.getElementById('resetTitle').textContent = 'Reset Password for ' + name;
  const m = document.getElementById('resetModal');
  m.style.display = 'flex';
}
function closeReset() {
  document.getElementById('resetModal').style.display = 'none';
}
</script>

<?php include __DIR__.'/includes/admin_footer.php'; ?>
