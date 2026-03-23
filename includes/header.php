<?php
// includes/header.php
// Usage: include __DIR__.'/includes/header.php'; — at top of every page
$cartCount = cartCount();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle ?? SITE_NAME) ?></title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;1,400&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{
  --cream:#f5efe6;--warm-bg:#ede4d8;--card:#faf5ef;
  --brown-dark:#3d2b1f;--brown-mid:#6b4c3b;--brown-light:#9e7b6a;
  --accent:#c0392b;--accent2:#e07b39;--success:#2d6a4f;
  --text:#2c1d13;--muted:#7a6357;--border:#c9b8a8;
  --shadow:0 4px 24px rgba(61,43,31,.12);
  --radius:4px;
}
*{margin:0;padding:0;box-sizing:border-box}
body{background:var(--warm-bg);color:var(--text);font-family:'DM Sans',sans-serif;min-height:100vh}
a{color:inherit;text-decoration:none}
/* ── NAV ── */
nav{background:var(--brown-dark);padding:0 40px;display:flex;align-items:center;justify-content:space-between;height:64px;box-shadow:0 2px 12px rgba(0,0,0,.3);position:sticky;top:0;z-index:100}
.nav-brand{font-family:'Playfair Display',serif;font-style:italic;font-size:26px;color:var(--cream);letter-spacing:2px;border:2px solid var(--cream);padding:4px 14px}
.nav-links{display:flex;align-items:center;gap:6px}
.nav-links a{color:var(--cream);font-size:13px;font-weight:500;letter-spacing:.5px;padding:8px 14px;border:1.5px solid transparent;transition:all .25s}
.nav-links a:hover,.nav-links a.active{border-color:var(--cream);background:rgba(245,239,230,.1)}
.nav-links .cart-btn{position:relative;background:var(--accent2);border-color:var(--accent2);padding:8px 18px;font-weight:600}
.cart-badge{position:absolute;top:-6px;right:-6px;background:var(--accent);color:#fff;border-radius:50%;width:18px;height:18px;font-size:10px;display:flex;align-items:center;justify-content:center;font-weight:700}
/* ── FLASH ── */
.flash{padding:12px 20px;margin:16px 40px;border-radius:var(--radius);font-size:14px;font-weight:500}
.flash-success{background:#d4edda;border:1px solid #a3cfbb;color:#155724}
.flash-error  {background:#f8d7da;border:1px solid #f1aeb5;color:#721c24}
/* ── FOOTER ── */
.site-footer{background:var(--brown-dark);color:var(--cream);padding:50px 40px 30px;margin-top:80px}
.footer-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:40px;max-width:1200px;margin:0 auto 40px}
.footer-col h4{font-family:'Playfair Display',serif;font-style:italic;font-size:16px;margin-bottom:14px;color:var(--cream)}
.footer-col p,.footer-col a{font-size:13px;line-height:2;color:#c9b8a8;display:block}
.footer-col a:hover{color:var(--accent2)}
.footer-bottom{text-align:center;border-top:1px solid rgba(255,255,255,.1);padding-top:20px;font-size:12px;color:#7a6357}
</style>
</head>
<body>
<nav>
  <a href="index.php" class="nav-brand">Shoply</a>
  <div class="nav-links">
    <a href="index.php">Shop</a>
    <?php if(isLoggedIn()): ?>
      <a href="orders.php">My Orders</a>
      <a href="profile.php">Profile</a>
      <?php if(isAdmin()): ?><a href="admin/index.php" style="color:var(--accent2)">Admin</a><?php endif; ?>
      <a href="cart.php" class="cart-btn">
        Cart<?php if($cartCount>0): ?><span class="cart-badge"><?= $cartCount ?></span><?php endif; ?>
      </a>
      <a href="logout.php">Logout</a>
    <?php else: ?>
      <a href="register.php">Register</a>
      <a href="login.php">Login</a>
      <a href="cart.php" class="cart-btn">
        Cart<?php if($cartCount>0): ?><span class="cart-badge"><?= $cartCount ?></span><?php endif; ?>
      </a>
    <?php endif; ?>
  </div>
</nav>
<?php
$fe = flash('error'); $fs = flash('success');
if($fe) echo "<div class='flash flash-error'>$fe</div>";
if($fs) echo "<div class='flash flash-success'>$fs</div>";
?>
