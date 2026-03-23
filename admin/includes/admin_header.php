<?php
// admin/includes/admin_header.php
$currentPage = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($pageTitle ?? 'Admin — Shoply') ?></title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,700;1,400&family=DM+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<style>
:root{--dark:#1a0f09;--sidebar:#231510;--cream:#f5efe6;--warm-bg:#ede4d8;--card:#faf5ef;
      --brown-dark:#3d2b1f;--brown-mid:#6b4c3b;--accent:#c0392b;--accent2:#e07b39;
      --success:#2d6a4f;--text:#2c1d13;--muted:#7a6357;--border:#c9b8a8;
      --sidebar-w:240px}
*{margin:0;padding:0;box-sizing:border-box}
body{display:flex;min-height:100vh;font-family:'DM Sans',sans-serif;background:var(--warm-bg);color:var(--text)}
/* sidebar */
.admin-sidebar{width:var(--sidebar-w);background:var(--sidebar);min-height:100vh;position:fixed;top:0;left:0;z-index:200;display:flex;flex-direction:column}
.sidebar-brand{padding:24px 20px;border-bottom:1px solid rgba(255,255,255,.08)}
.sidebar-brand .logo{font-family:'Playfair Display',serif;font-style:italic;font-size:24px;color:var(--cream);border:2px solid var(--cream);padding:4px 12px;display:inline-block;letter-spacing:2px}
.sidebar-brand p{font-size:11px;color:rgba(245,239,230,.4);letter-spacing:2px;text-transform:uppercase;margin-top:8px}
.sidebar-nav{flex:1;padding:16px 0}
.nav-section{padding:12px 20px 6px;font-size:10px;letter-spacing:2px;color:rgba(245,239,230,.3);text-transform:uppercase}
.sidebar-nav a{display:flex;align-items:center;gap:10px;padding:11px 20px;color:rgba(245,239,230,.7);font-size:14px;transition:all .2s;border-left:3px solid transparent;text-decoration:none}
.sidebar-nav a:hover,.sidebar-nav a.active{background:rgba(245,239,230,.08);color:var(--cream);border-left-color:var(--accent2)}
.sidebar-nav a .icon{width:20px;text-align:center;font-size:16px}
.sidebar-footer{padding:16px 20px;border-top:1px solid rgba(255,255,255,.08)}
.sidebar-footer a{color:rgba(245,239,230,.5);font-size:13px;text-decoration:none;display:block}
.sidebar-footer a:hover{color:var(--cream)}
/* main */
.admin-main{margin-left:var(--sidebar-w);flex:1;display:flex;flex-direction:column;min-height:100vh}
.admin-topbar{background:var(--card);border-bottom:2px solid var(--border);padding:0 32px;height:60px;display:flex;align-items:center;justify-content:space-between;position:sticky;top:0;z-index:100}
.admin-topbar h1{font-family:'Playfair Display',serif;font-size:20px;color:var(--brown-dark)}
.topbar-right{display:flex;align-items:center;gap:16px;font-size:13px;color:var(--muted)}
.topbar-right span strong{color:var(--brown-dark)}
.admin-content{padding:32px;flex:1}
/* cards */
.stats-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:20px;margin-bottom:32px}
.stat-card{background:var(--card);border:2px solid var(--border);padding:24px;position:relative;overflow:hidden}
.stat-card::before{content:'';position:absolute;top:0;left:0;right:0;height:3px;background:var(--accent2)}
.stat-card h4{font-size:12px;text-transform:uppercase;letter-spacing:1.5px;color:var(--muted);margin-bottom:10px}
.stat-card .value{font-size:30px;font-weight:700;color:var(--brown-dark);font-family:'Playfair Display',serif}
.stat-card .sub{font-size:12px;color:var(--muted);margin-top:4px}
/* tables */
.table-card{background:var(--card);border:2px solid var(--border);overflow:hidden;margin-bottom:28px}
.table-header{display:flex;justify-content:space-between;align-items:center;padding:18px 24px;border-bottom:1px solid var(--border);flex-wrap:wrap;gap:12px}
.table-header h3{font-family:'Playfair Display',serif;font-size:18px;color:var(--brown-dark)}
.data-table{width:100%;border-collapse:collapse}
.data-table th{text-align:left;font-size:11px;text-transform:uppercase;letter-spacing:1px;color:var(--muted);padding:10px 16px;border-bottom:1px solid var(--border);background:rgba(61,43,31,.03);white-space:nowrap}
.data-table td{padding:13px 16px;border-bottom:1px solid var(--border);font-size:14px;vertical-align:middle}
.data-table tr:last-child td{border-bottom:none}
.data-table tr:hover td{background:rgba(61,43,31,.02)}
.badge{display:inline-block;padding:3px 10px;border-radius:12px;font-size:11px;font-weight:600;letter-spacing:.3px}
/* forms */
.form-section{background:var(--card);border:2px solid var(--border);padding:28px;margin-bottom:24px}
.form-section h3{font-family:'Playfair Display',serif;font-size:18px;color:var(--brown-dark);margin-bottom:20px;padding-bottom:10px;border-bottom:1px solid var(--border)}
.form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px}
.form-grid .full{grid-column:1/-1}
label.fl{display:block;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:1px;color:var(--muted);margin-bottom:5px}
input[type=text],input[type=number],input[type=email],input[type=password],select,textarea{width:100%;padding:10px 12px;border:1.5px solid var(--border);background:var(--cream);font-size:14px;font-family:'DM Sans',sans-serif;transition:border .2s;border-radius:2px}
input:focus,select:focus,textarea:focus{outline:none;border-color:var(--brown-mid)}
textarea{resize:vertical;min-height:80px}
.btn{padding:10px 20px;border:none;font-family:'DM Sans',sans-serif;font-size:14px;font-weight:600;cursor:pointer;transition:all .2s;letter-spacing:.3px;text-decoration:none;display:inline-block}
.btn-primary{background:var(--brown-dark);color:var(--cream)}
.btn-primary:hover{background:var(--brown-mid)}
.btn-danger{background:var(--accent);color:#fff}
.btn-danger:hover{background:#a93226}
.btn-sm{padding:6px 14px;font-size:12px}
.btn-success{background:var(--success);color:#fff}
.btn-success:hover{background:#1d4d35}
.btn-secondary{background:var(--border);color:var(--brown-dark)}
.btn-secondary:hover{background:#b8a898}
.flash{padding:12px 20px;margin-bottom:20px;font-size:14px;font-weight:500}
.flash-success{background:#d4edda;border:1px solid #a3cfbb;color:#155724}
.flash-error  {background:#f8d7da;border:1px solid #f1aeb5;color:#721c24}
/* search bar in table header */
.tbl-search{padding:7px 12px;border:1.5px solid var(--border);background:var(--warm-bg);font-size:13px;width:220px;border-radius:20px;font-family:'DM Sans',sans-serif}
.tbl-search:focus{outline:none;border-color:var(--brown-mid)}
</style>

<div class="admin-sidebar">
  <div class="sidebar-brand">
    <div class="logo">Shoply</div>
    <p>Admin Panel</p>
  </div>
  <nav class="sidebar-nav">
    <div class="nav-section">Dashboard</div>
    <a href="index.php"    class="<?= $currentPage==='index.php'?'active':'' ?>"><span class="icon">📊</span> Overview</a>
    <div class="nav-section">Catalog</div>
    <a href="products.php" class="<?= $currentPage==='products.php'?'active':'' ?>"><span class="icon">👕</span> Products</a>
    <div class="nav-section">People</div>
    <a href="users.php"    class="<?= $currentPage==='users.php'?'active':'' ?>"><span class="icon">👥</span> Users</a>
    <div class="nav-section">Commerce</div>
    <a href="orders.php"   class="<?= $currentPage==='orders.php'?'active':'' ?>"><span class="icon">📦</span> Orders</a>
    <a href="transactions.php" class="<?= $currentPage==='transactions.php'?'active':'' ?>"><span class="icon">💳</span> Transactions</a>
    <div class="nav-section">Site</div>
    <a href="../index.php"  target="_blank"><span class="icon">🔗</span> View Site</a>
  </nav>
  <div class="sidebar-footer">
    <a href="../logout.php">← Logout</a>
  </div>
</div>

<div class="admin-main">
  <div class="admin-topbar">
    <h1><?= htmlspecialchars($pageTitle ?? 'Dashboard') ?></h1>
    <div class="topbar-right">
      <span>Logged in as <strong><?= htmlspecialchars($_SESSION['username']) ?></strong></span>
    </div>
  </div>
  <div class="admin-content">
<?php
$fe = flash('error'); $fs = flash('success');
if($fe) echo "<div class='flash flash-error'>$fe</div>";
if($fs) echo "<div class='flash flash-success'>$fs</div>";
?>
