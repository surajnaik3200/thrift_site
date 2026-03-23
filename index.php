<?php
session_start();
require __DIR__.'/includes/config.php';

$pageTitle = 'Shoply — Vintage Thrift Store';
$pdo = getDB();

// Filters
$category = trim($_GET['category'] ?? '');
$search   = trim($_GET['q'] ?? '');
$sort     = $_GET['sort'] ?? 'newest';

$where = ['p.is_active = 1'];
$params = [];

if ($category) { $where[] = 'p.category = :cat'; $params['cat'] = $category; }
if ($search)   { $where[] = '(p.name LIKE :q OR p.description LIKE :q2)'; $params['q'] = "%$search%"; $params['q2'] = "%$search%"; }

$orderBy = match($sort) {
    'price_asc'  => 'p.price ASC',
    'price_desc' => 'p.price DESC',
    'discount'   => '(p.original_price - p.price) DESC',
    default      => 'p.created_at DESC',
};

$sql = 'SELECT * FROM products p WHERE '.implode(' AND ',$where)." ORDER BY $orderBy";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

$cats = $pdo->query("SELECT DISTINCT category FROM products WHERE is_active=1 AND category IS NOT NULL ORDER BY category")->fetchAll(PDO::FETCH_COLUMN);

include __DIR__.'/includes/header.php';
?>
<style>
.hero{background:linear-gradient(135deg,var(--brown-dark) 0%,var(--brown-mid) 100%);padding:70px 40px;text-align:center;position:relative;overflow:hidden}
.hero::before{content:'';position:absolute;inset:0;background:repeating-linear-gradient(45deg,transparent,transparent 35px,rgba(255,255,255,.03) 35px,rgba(255,255,255,.03) 70px)}
.hero h1{font-family:'Playfair Display',serif;font-size:52px;color:var(--cream);letter-spacing:2px;margin-bottom:12px}
.hero h1 em{color:var(--accent2)}
.hero p{color:#c9b8a8;font-size:16px;max-width:500px;margin:0 auto 28px}
.hero-cta{display:inline-block;background:var(--accent2);color:#fff;padding:13px 32px;font-weight:600;letter-spacing:1px;border:2px solid var(--accent2);transition:all .3s}
.hero-cta:hover{background:transparent;color:var(--accent2)}
/* filters */
.filters-bar{background:var(--card);border-bottom:2px solid var(--border);padding:16px 40px;display:flex;gap:12px;align-items:center;flex-wrap:wrap;position:sticky;top:64px;z-index:90}
.filter-chip{padding:6px 16px;border:1.5px solid var(--border);background:transparent;cursor:pointer;font-size:13px;font-family:'DM Sans',sans-serif;transition:all .2s;border-radius:20px;color:var(--muted)}
.filter-chip.active,.filter-chip:hover{background:var(--brown-mid);color:#fff;border-color:var(--brown-mid)}
.search-wrap{position:relative;margin-left:auto}
.search-wrap input{padding:8px 14px 8px 36px;border:1.5px solid var(--border);background:var(--cream);font-size:13px;width:220px;border-radius:20px;font-family:'DM Sans',sans-serif}
.search-wrap input:focus{outline:none;border-color:var(--brown-mid)}
.search-icon{position:absolute;left:12px;top:50%;transform:translateY(-50%);color:var(--muted);font-size:14px}
.sort-select{padding:7px 12px;border:1.5px solid var(--border);background:var(--cream);font-size:13px;border-radius:20px;font-family:'DM Sans',sans-serif;color:var(--muted);cursor:pointer}
/* products grid */
.products-section{padding:50px 40px;max-width:1400px;margin:0 auto}
.section-title{font-family:'Playfair Display',serif;font-size:32px;color:var(--brown-dark);margin-bottom:8px}
.section-sub{color:var(--muted);font-size:14px;margin-bottom:36px}
.products-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:28px}
.product-card{background:var(--card);border:2px solid var(--border);overflow:hidden;transition:all .3s;position:relative}
.product-card:hover{transform:translateY(-6px);box-shadow:0 16px 40px rgba(61,43,31,.18);border-color:var(--brown-mid)}
.product-img{width:100%;height:220px;object-fit:cover;display:block;transition:transform .4s}
.product-card:hover .product-img{transform:scale(1.04)}
.product-body{padding:18px}
.product-category{font-size:11px;color:var(--accent2);letter-spacing:1.5px;text-transform:uppercase;font-weight:600;margin-bottom:6px}
.product-name{font-family:'Playfair Display',serif;font-size:17px;color:var(--brown-dark);margin-bottom:10px;line-height:1.3}
.product-pricing{display:flex;align-items:baseline;gap:10px;margin-bottom:14px}
.price-now{font-size:20px;font-weight:700;color:var(--brown-dark)}
.price-orig{font-size:13px;color:var(--muted);text-decoration:line-through}
.discount-badge{position:absolute;top:14px;left:14px;background:var(--accent);color:#fff;font-size:11px;font-weight:700;padding:4px 9px;letter-spacing:.5px}
.out-of-stock-badge{position:absolute;top:14px;right:14px;background:rgba(0,0,0,.7);color:#fff;font-size:11px;font-weight:600;padding:4px 9px}
.btn-add{width:100%;padding:11px;background:var(--brown-dark);color:var(--cream);border:none;font-family:'DM Sans',sans-serif;font-size:14px;font-weight:600;letter-spacing:.5px;cursor:pointer;transition:all .25s}
.btn-add:hover{background:var(--brown-mid)}
.btn-add:disabled{background:#ccc;cursor:not-allowed}
.empty-state{text-align:center;padding:80px 20px;color:var(--muted)}
.empty-state h3{font-family:'Playfair Display',serif;font-size:24px;margin-bottom:8px}
</style>

<div class="hero">
  <h1>Vintage Finds, <em>Real Deals</em></h1>
  <p>Handpicked thrift treasures — music merch, vintage jackets, rare tees. New drops every week.</p>
  <a href="#shop" class="hero-cta">Shop Now</a>
</div>

<form method="get" id="filterForm">
<div class="filters-bar">
  <button type="submit" name="category" value="" class="filter-chip <?= !$category ? 'active' : '' ?>">All</button>
  <?php foreach($cats as $c): ?>
    <button type="submit" name="category" value="<?= htmlspecialchars($c) ?>"
            class="filter-chip <?= $category===$c ? 'active' : '' ?>">
      <?= htmlspecialchars($c) ?>
    </button>
  <?php endforeach; ?>

  <select name="sort" class="sort-select" onchange="this.form.submit()">
    <option value="newest"     <?= $sort==='newest'?'selected':'' ?>>Newest</option>
    <option value="price_asc"  <?= $sort==='price_asc'?'selected':'' ?>>Price ↑</option>
    <option value="price_desc" <?= $sort==='price_desc'?'selected':'' ?>>Price ↓</option>
    <option value="discount"   <?= $sort==='discount'?'selected':'' ?>>Best Discount</option>
  </select>

  <div class="search-wrap">
    <span class="search-icon">🔍</span>
    <input type="text" name="q" placeholder="Search products…" value="<?= htmlspecialchars($search) ?>"
           onchange="this.form.submit()">
  </div>
</div>
</form>

<div class="products-section" id="shop">
  <h2 class="section-title">
    <?= $category ? htmlspecialchars($category) : ($search ? "Results for \"$search\"" : 'All Products') ?>
  </h2>
  <p class="section-sub"><?= count($products) ?> item<?= count($products)!=1?'s':'' ?> found</p>

  <?php if(empty($products)): ?>
    <div class="empty-state">
      <h3>No products found</h3>
      <p>Try adjusting your filters or search term.</p>
    </div>
  <?php else: ?>
    <div class="products-grid">
      <?php foreach($products as $p):
        $disc = $p['original_price'] ? round(100 - ($p['price']/$p['original_price']*100)) : 0;
      ?>
        <div class="product-card">
          <?php if($disc>0): ?><div class="discount-badge">-<?= $disc ?>%</div><?php endif; ?>
          <?php if($p['stock']<=0): ?><div class="out-of-stock-badge">Out of Stock</div><?php endif; ?>
          <img src="<?= htmlspecialchars($p['image']) ?>" alt="<?= htmlspecialchars($p['name']) ?>" class="product-img">
          <div class="product-body">
            <div class="product-category"><?= htmlspecialchars($p['category'] ?? '') ?></div>
            <div class="product-name"><?= htmlspecialchars($p['name']) ?></div>
            <div class="product-pricing">
              <span class="price-now">₹<?= number_format($p['price'],0) ?></span>
              <?php if($p['original_price']): ?>
                <span class="price-orig">₹<?= number_format($p['original_price'],0) ?></span>
              <?php endif; ?>
            </div>
            <form method="post" action="cart.php">
              <input type="hidden" name="action" value="add">
              <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
              <button class="btn-add" <?= $p['stock']<=0?'disabled':'' ?>>
                <?= $p['stock']>0 ? 'Add to Cart' : 'Sold Out' ?>
              </button>
            </form>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>

<footer class="site-footer">
  <div class="footer-grid">
    <div class="footer-col"><h4>Shoply</h4><p>Your trusted destination for vintage thrift finds & music merch.</p></div>
    <div class="footer-col"><h4>Contact</h4><p>📞 1234567890</p><a href="mailto:hello@shoply.com">hello@shoply.com</a></div>
    <div class="footer-col"><h4>Follow Us</h4><a href="#">Instagram</a><a href="#">Facebook</a></div>
    <div class="footer-col"><h4>Support</h4><a href="#">FAQ</a><a href="#">Returns</a><a href="#">Feedback</a></div>
  </div>
  <div class="footer-bottom">&copy; <?= date('Y') ?> Shoply. All rights reserved.</div>
</footer>
</body></html>
