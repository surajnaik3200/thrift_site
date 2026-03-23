<?php
session_start();
require __DIR__.'/includes/config.php';

if (isLoggedIn()) { header('Location: index.php'); exit; }

$error = ''; $username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $pass     = $_POST['password'] ?? '';

    if (empty($username) || empty($pass)) {
        $error = 'Please fill in all fields.';
    } else {
        $pdo  = getDB();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username=:u LIMIT 1');
        $stmt->execute(['u' => $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($pass, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['is_admin'] = (bool)$user['is_admin'];
            $redirect = $_SESSION['redirect_after_login'] ?? 'index.php';
            unset($_SESSION['redirect_after_login']);
            header('Location: ' . $redirect); exit;
        } else {
            $error = 'Invalid username or password.';
        }
    }
}

$pageTitle = 'Login — Shoply';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= $pageTitle ?></title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;1,400&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--cream:#f5efe6;--warm-bg:#ede4d8;--card:#faf5ef;--brown-dark:#3d2b1f;--brown-mid:#6b4c3b;--accent:#c0392b;--accent2:#e07b39;--text:#2c1d13;--muted:#7a6357;--border:#c9b8a8}
*{margin:0;padding:0;box-sizing:border-box}
body{min-height:100vh;background:var(--warm-bg);display:flex;flex-direction:column;align-items:center;justify-content:center;padding:40px 20px;font-family:'DM Sans',sans-serif}
.brand{font-family:'Playfair Display',serif;font-style:italic;font-size:36px;color:var(--brown-dark);border:3px solid var(--brown-dark);padding:6px 20px;margin-bottom:32px;letter-spacing:2px}
.card{background:var(--card);border:2px solid var(--border);padding:40px;width:100%;max-width:380px;box-shadow:0 12px 40px rgba(61,43,31,.13)}
.card h2{font-family:'Playfair Display',serif;font-size:22px;color:var(--brown-dark);margin-bottom:24px;text-align:center}
label{display:block;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:1px;color:var(--muted);margin-bottom:6px}
input[type=text],input[type=password]{width:100%;padding:11px 14px;border:1.5px solid var(--border);background:var(--cream);font-size:14px;font-family:'DM Sans',sans-serif;margin-bottom:18px;transition:border .2s}
input:focus{outline:none;border-color:var(--brown-mid)}
.btn-submit{width:100%;padding:13px;background:var(--brown-dark);color:var(--cream);border:none;font-family:'DM Sans',sans-serif;font-size:15px;font-weight:600;letter-spacing:1px;cursor:pointer;transition:background .25s;margin-top:4px}
.btn-submit:hover{background:var(--brown-mid)}
.error-msg{background:#f8d7da;border:1px solid #f1aeb5;color:#721c24;padding:11px 14px;margin-bottom:18px;font-size:13px}
.flash-success{background:#d4edda;border:1px solid #a3cfbb;color:#155724;padding:11px 14px;margin-bottom:18px;font-size:13px}
.register-link{text-align:center;margin-top:18px;font-size:13px;color:var(--muted)}
.register-link a{color:var(--accent2);font-weight:600}
</style>
</head>
<body>
<div class="brand">Shoply</div>
<div class="card">
  <h2>Welcome Back</h2>
  <?php
  $sf = flash('success');
  if ($sf) echo "<div class='flash-success'>$sf</div>";
  if ($error) echo "<div class='error-msg'>$error</div>";
  ?>
  <form method="post">
    <label>Username</label>
    <input type="text" name="username" value="<?= htmlspecialchars($username) ?>" autofocus>
    <label>Password</label>
    <input type="password" name="password">
    <button type="submit" class="btn-submit">Login</button>
  </form>
  <div class="register-link">Don't have an account? <a href="register.php">Register</a></div>
</div>
</body></html>
