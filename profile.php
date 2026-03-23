<?php
session_start();
require __DIR__.'/includes/config.php';
requireLogin();

$pdo = getDB();
$user = $pdo->prepare('SELECT * FROM users WHERE id=:id'); 
$user->execute(['id'=>$_SESSION['user_id']]);
$u = $user->fetch();

$errors=[]; $success='';

if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action = $_POST['action']??'';
    if ($action==='update_profile') {
        $email = trim($_POST['email']??'');
        $phone = trim($_POST['phone']??'');
        if (!preg_match('/^[0-9]{10}$/',$phone)) $errors[]='Phone must be 10 digits.';
        if (!$errors) {
            $pdo->prepare('UPDATE users SET phone=:p,email=:e WHERE id=:id')
                ->execute(['p'=>$phone,'e'=>$email,'id'=>$_SESSION['user_id']]);
            flash('success','Profile updated!');
            header('Location: profile.php'); exit;
        }
    }
    if ($action==='change_password') {
        $old = $_POST['old_pass']??'';
        $new = $_POST['new_pass']??'';
        $cnf = $_POST['confirm_pass']??'';
        if (!password_verify($old,$u['password'])) $errors[]='Current password is incorrect.';
        if (strlen($new)<8) $errors[]='New password must be at least 8 characters.';
        if ($new!==$cnf) $errors[]='Passwords do not match.';
        if (!$errors) {
            $pdo->prepare('UPDATE users SET password=:h WHERE id=:id')
                ->execute(['h'=>password_hash($new,PASSWORD_BCRYPT),'id'=>$_SESSION['user_id']]);
            flash('success','Password changed!');
            header('Location: profile.php'); exit;
        }
    }
}

$pageTitle = 'Profile — Shoply';
include __DIR__.'/includes/header.php';
?>
<style>
.profile-wrap{max-width:800px;margin:0 auto;padding:50px 40px}
.page-title{font-family:'Playfair Display',serif;font-size:32px;color:var(--brown-dark);margin-bottom:32px}
.section-card{background:var(--card);border:2px solid var(--border);padding:28px;margin-bottom:24px}
.section-card h3{font-family:'Playfair Display',serif;font-size:18px;color:var(--brown-dark);margin-bottom:18px;padding-bottom:10px;border-bottom:1px solid var(--border)}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
.full{grid-column:1/-1}
label.fl{display:block;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:1px;color:var(--muted);margin-bottom:5px}
input[type=text],input[type=email],input[type=password]{width:100%;padding:10px 12px;border:1.5px solid var(--border);background:var(--cream);font-size:14px;font-family:'DM Sans',sans-serif;transition:border .2s}
input:focus{outline:none;border-color:var(--brown-mid)}
.btn-save{padding:11px 24px;background:var(--brown-dark);color:var(--cream);border:none;font-family:'DM Sans',sans-serif;font-size:14px;font-weight:600;cursor:pointer;margin-top:14px;transition:background .2s}
.btn-save:hover{background:var(--brown-mid)}
.errors{background:#f8d7da;border:1px solid #f1aeb5;color:#721c24;padding:12px;margin-bottom:16px;font-size:13px}
.errors li{margin-left:16px;line-height:1.8}
.info-row{display:flex;justify-content:space-between;padding:12px 0;border-bottom:1px solid var(--border);font-size:14px}
.info-row:last-child{border-bottom:none}
.info-row label{font-weight:600;color:var(--muted);font-size:12px;text-transform:uppercase;letter-spacing:.5px;align-self:center}
</style>

<div class="profile-wrap">
  <h1 class="page-title">My Profile</h1>

  <?php if($errors): ?>
    <div class="errors"><ul><?php foreach($errors as $e) echo "<li>$e</li>"; ?></ul></div>
  <?php endif; ?>

  <div class="section-card">
    <h3>Account Information</h3>
    <div class="info-row"><label>Username</label><span><?= htmlspecialchars($u['username']) ?></span></div>
    <div class="info-row"><label>Member Since</label><span><?= date('d M Y', strtotime($u['created_at'])) ?></span></div>
    <div class="info-row"><label>Role</label><span><?= $u['is_admin']?'Administrator':'Customer' ?></span></div>
  </div>

  <div class="section-card">
    <h3>Edit Profile</h3>
    <form method="post">
      <input type="hidden" name="action" value="update_profile">
      <div class="form-grid">
        <div>
          <label class="fl">Phone</label>
          <input type="text" name="phone" value="<?= htmlspecialchars($u['phone']) ?>" maxlength="10">
        </div>
        <div>
          <label class="fl">Email</label>
          <input type="email" name="email" value="<?= htmlspecialchars($u['email']??'') ?>">
        </div>
      </div>
      <button type="submit" class="btn-save">Save Changes</button>
    </form>
  </div>

  <div class="section-card">
    <h3>Change Password</h3>
    <form method="post">
      <input type="hidden" name="action" value="change_password">
      <div class="form-grid">
        <div class="full">
          <label class="fl">Current Password</label>
          <input type="password" name="old_pass">
        </div>
        <div>
          <label class="fl">New Password</label>
          <input type="password" name="new_pass" placeholder="Min 8 characters">
        </div>
        <div>
          <label class="fl">Confirm New Password</label>
          <input type="password" name="confirm_pass">
        </div>
      </div>
      <button type="submit" class="btn-save">Change Password</button>
    </form>
  </div>

  <div style="text-align:center;margin-top:10px">
    <a href="orders.php" style="color:var(--accent2);font-weight:600;font-size:14px">View My Orders →</a>
  </div>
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
