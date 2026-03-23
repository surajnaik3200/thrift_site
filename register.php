<?php
session_start();
require __DIR__.'/includes/config.php';

if (isLoggedIn()) { header('Location: index.php'); exit; }

$errors = []; $vals = ['phone'=>'','username'=>'','email'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $phone    = trim($_POST['phone'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $pass     = $_POST['password'] ?? '';
    $cpass    = $_POST['cpassword'] ?? '';
    $agree    = isset($_POST['agree']);

    $vals = compact('phone','username','email');

    if (!preg_match('/^[0-9]{10}$/', $phone)) $errors[] = 'Phone must be exactly 10 digits.';
    if (empty($username) || !preg_match('/^[a-zA-Z0-9_]{3,30}$/', $username))
        $errors[] = 'Username must be 3–30 alphanumeric characters.';
    if (strlen($pass) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($pass !== $cpass)  $errors[] = 'Passwords do not match.';
    if (!$agree)           $errors[] = 'You must accept the terms and conditions.';

    if (!$errors) {
        $pdo = getDB();
        $exists = $pdo->prepare('SELECT id FROM users WHERE username=:u LIMIT 1');
        $exists->execute(['u'=>$username]);
        if ($exists->fetch()) {
            $errors[] = 'Username already taken. Please choose another.';
        } else {
            $hash = password_hash($pass, PASSWORD_BCRYPT);
            $ins  = $pdo->prepare('INSERT INTO users (username,phone,email,password) VALUES(:u,:p,:e,:h)');
            $ins->execute(['u'=>$username,'p'=>$phone,'e'=>$email,'h'=>$hash]);
            flash('success', '✓ Account created! Please log in.');
            header('Location: login.php'); exit;
        }
    }
}

$pageTitle = 'Register — Shoply';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $pageTitle ?></title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;1,400&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--cream:#f5efe6;--warm-bg:#ede4d8;--card:#faf5ef;--brown-dark:#3d2b1f;--brown-mid:#6b4c3b;--brown-light:#9e7b6a;--accent:#c0392b;--accent2:#e07b39;--text:#2c1d13;--muted:#7a6357;--border:#c9b8a8}
*{margin:0;padding:0;box-sizing:border-box}
body{min-height:100vh;background:var(--warm-bg);display:flex;flex-direction:column;align-items:center;justify-content:center;padding:40px 20px;font-family:'DM Sans',sans-serif}
.brand{font-family:'Playfair Display',serif;font-style:italic;font-size:36px;color:var(--brown-dark);border:3px solid var(--brown-dark);padding:6px 20px;margin-bottom:32px;letter-spacing:2px}
.card{background:var(--card);border:2px solid var(--border);padding:40px;width:100%;max-width:420px;box-shadow:0 12px 40px rgba(61,43,31,.13)}
.card h2{font-family:'Playfair Display',serif;font-size:22px;color:var(--brown-dark);margin-bottom:24px;text-align:center}
label{display:block;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;color:var(--muted);margin-bottom:6px}
input[type=text],input[type=password],input[type=email]{width:100%;padding:11px 14px;border:1.5px solid var(--border);background:var(--cream);font-size:14px;font-family:'DM Sans',sans-serif;margin-bottom:16px;transition:border .2s}
input:focus{outline:none;border-color:var(--brown-mid)}
.check-row{display:flex;align-items:center;gap:8px;margin-bottom:20px;font-size:13px;color:var(--muted)}
.check-row a{color:var(--accent2);font-weight:600}
.btn-submit{width:100%;padding:13px;background:var(--brown-dark);color:var(--cream);border:none;font-family:'DM Sans',sans-serif;font-size:15px;font-weight:600;letter-spacing:1px;cursor:pointer;transition:background .25s}
.btn-submit:hover{background:var(--brown-mid)}
.errors{background:#f8d7da;border:1px solid #f1aeb5;color:#721c24;padding:12px 16px;margin-bottom:20px;font-size:13px;border-radius:2px}
.errors li{margin-left:16px;line-height:1.8}
.login-link{text-align:center;margin-top:18px;font-size:13px;color:var(--muted)}
.login-link a{color:var(--accent2);font-weight:600}
</style>
</head>
<body>
<div class="brand">Shoply</div>
<div class="card">
  <h2>Create Account</h2>
  <?php if($errors): ?>
    <div class="errors"><ul><?php foreach($errors as $e) echo "<li>$e</li>"; ?></ul></div>
  <?php endif; ?>
  <form method="post">
    <label>Phone Number</label>
    <input type="text" name="phone" placeholder="10-digit mobile number" value="<?= htmlspecialchars($vals['phone']) ?>" maxlength="10">
    <label>Username</label>
    <input type="text" name="username" placeholder="Choose a username" value="<?= htmlspecialchars($vals['username']) ?>">
    <label>Email (optional)</label>
    <input type="email" name="email" placeholder="your@email.com" value="<?= htmlspecialchars($vals['email']) ?>">
    <label>Password</label>
    <input type="password" name="password" placeholder="At least 8 characters">
    <label>Confirm Password</label>
    <input type="password" name="cpassword" placeholder="Re-enter password">
    <div class="check-row">
      <input type="checkbox" name="agree" id="agree">
      <label for="agree" style="text-transform:none;letter-spacing:0;font-weight:400">
        I accept the <a href="#">terms and conditions</a>
      </label>
    </div>
    <button type="submit" class="btn-submit">Create Account</button>
  </form>
  <div class="login-link">Already have an account? <a href="login.php">Log in</a></div>
</div>
</body></html>
