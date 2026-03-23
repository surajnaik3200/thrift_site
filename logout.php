<?php
session_start();
require __DIR__.'/includes/config.php';
$username = $_SESSION['username'] ?? 'Guest';
session_unset(); session_destroy();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta http-equiv="refresh" content="3;url=index.php">
<title>Logged out — Shoply</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;1,400&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--cream:#f5efe6;--warm-bg:#ede4d8;--card:#faf5ef;--brown-dark:#3d2b1f;--accent2:#e07b39;--muted:#7a6357;--border:#c9b8a8}
*{margin:0;padding:0;box-sizing:border-box}
body{min-height:100vh;background:var(--warm-bg);display:flex;align-items:center;justify-content:center;font-family:'DM Sans',sans-serif}
.card{background:var(--card);border:2px solid var(--border);padding:60px 50px;text-align:center;box-shadow:0 12px 40px rgba(61,43,31,.12)}
.brand{font-family:'Playfair Display',serif;font-style:italic;font-size:34px;color:var(--brown-dark);border:3px solid var(--brown-dark);padding:5px 18px;display:inline-block;margin-bottom:24px;letter-spacing:2px}
h2{font-family:'Playfair Display',serif;font-size:26px;color:#2d6a4f;margin-bottom:12px}
p{color:var(--muted);font-size:15px;margin-bottom:24px}
a{display:inline-block;padding:11px 28px;background:var(--brown-dark);color:var(--cream);font-weight:600;font-size:14px;letter-spacing:.5px;margin:5px;transition:background .25s;text-decoration:none}
a:hover{background:var(--brown-mid,#6b4c3b)}
</style>
</head>
<body>
<div class="card">
  <div class="brand">Shoply</div>
  <h2>✓ See you soon, <?= htmlspecialchars($username) ?>!</h2>
  <p>You've been logged out. Redirecting to home in 3 seconds…</p>
  <a href="index.php">Go Home</a>
  <a href="login.php">Login Again</a>
</div>
</body></html>
