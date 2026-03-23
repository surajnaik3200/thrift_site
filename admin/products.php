<?php
session_start();
require __DIR__.'/../includes/config.php';
requireAdmin();

$pdo = getDB();

// ── Handle actions ────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if (in_array($action, ['add', 'edit'])) {
        $f = [
            'name'           => trim($_POST['name'] ?? ''),
            'description'    => trim($_POST['description'] ?? ''),
            'price'          => (float)($_POST['price'] ?? 0),
            'original_price' => $_POST['original_price']!=='' ? (float)$_POST['original_price'] : null,
            'stock'          => (int)($_POST['stock'] ?? 0),
            'category'       => trim($_POST['category'] ?? ''),
            'image'          => trim($_POST['image'] ?? ''),
            'is_active'      => isset($_POST['is_active']) ? 1 : 0,
        ];
        $errors = [];
        if (!$f['name'])         $errors[] = 'Name is required.';
        if ($f['price'] <= 0)    $errors[] = 'Price must be greater than 0.';
        if ($f['stock'] < 0)     $errors[] = 'Stock cannot be negative.';

        if (!$errors) {
            if ($action === 'add') {
                $pdo->prepare('INSERT INTO products (name,description,price,original_price,stock,category,image,is_active)
                               VALUES (:n,:d,:p,:op,:s,:c,:i,:a)')
                    ->execute(['n'=>$f['name'],'d'=>$f['description'],'p'=>$f['price'],'op'=>$f['original_price'],
                               's'=>$f['stock'],'c'=>$f['category'],'i'=>$f['image'],'a'=>$f['is_active']]);
                flash('success', 'Product added successfully!');
            } else {
                $pid = (int)($_POST['product_id'] ?? 0);
                $pdo->prepare('UPDATE products SET name=:n,description=:d,price=:p,original_price=:op,
                               stock=:s,category=:c,image=:i,is_active=:a WHERE id=:id')
                    ->execute(['n'=>$f['name'],'d'=>$f['description'],'p'=>$f['price'],'op'=>$f['original_price'],
                               's'=>$f['stock'],'c'=>$f['category'],'i'=>$f['image'],'a'=>$f['is_active'],'id'=>$pid]);
                flash('success', 'Product updated!');
            }
            header('Location: products.php'); exit;
        }
        // fall through to show errors
    }

    if ($action === 'toggle') {
        $pid = (int)($_POST['product_id'] ?? 0);
        $pdo->prepare('UPDATE products SET is_active = 1-is_active WHERE id=:id')->execute(['id'=>$pid]);
        flash('success', 'Product status updated.');
        header('Location: products.php'); exit;
    }

    if ($action === 'delete') {
        $pid = (int)($_POST['product_id'] ?? 0);
        $pdo->prepare('UPDATE products SET is_active=0 WHERE id=:id')->execute(['id'=>$pid]);
        flash('success', 'Product deactivated.');
        header('Location: products.php'); exit;
    }
}

// ── Fetch products ────────────────────────────────────────────
$search = trim($_GET['q'] ?? '');
$filter = $_GET['filter'] ?? 'all';

$where = ['1=1'];
$params = [];
if ($search) {
    $where[] = '(name LIKE :q OR category LIKE :q2)';
    $params['q'] = "%$search%"; $params['q2'] = "%$search%";
}
if ($filter === 'active')   $where[] = 'is_active=1';
if ($filter === 'inactive') $where[] = 'is_active=0';
if ($filter === 'low_stock') { $where[] = 'stock <= 3 AND is_active=1'; }

$sql = 'SELECT * FROM products WHERE '.implode(' AND ',$where).' ORDER BY created_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll();

// Edit mode
$editProduct = null;
if (isset($_GET['edit'])) {
    $ep = $pdo->prepare('SELECT * FROM products WHERE id=:id');
    $ep->execute(['id'=>(int)$_GET['edit']]);
    $editProduct = $ep->fetch();
}

$pageTitle = 'Products — Admin';
include __DIR__.'/includes/admin_header.php';
?>
<style>
.top-actions{display:flex;gap:12px;align-items:center;flex-wrap:wrap;margin-bottom:24px}
.product-img-thumb{width:50px;height:50px;object-fit:cover;border:1px solid var(--border)}
.toggle-btn{background:none;border:none;cursor:pointer;font-size:18px;padding:2px 6px}
</style>

<!-- ── Add / Edit Form ── -->
<div class="form-section">
  <h3><?= $editProduct ? 'Edit Product: '.htmlspecialchars($editProduct['name']) : '+ Add New Product' ?></h3>
  <?php if(!empty($errors)): ?>
    <div class="flash flash-error"><ul><?php foreach($errors as $e) echo "<li>$e</li>"; ?></ul></div>
  <?php endif; ?>
  <form method="post">
    <input type="hidden" name="action" value="<?= $editProduct ? 'edit' : 'add' ?>">
    <?php if($editProduct): ?><input type="hidden" name="product_id" value="<?= $editProduct['id'] ?>"><?php endif; ?>
    <div class="form-grid">
      <div class="full">
        <label class="fl">Product Name *</label>
        <input type="text" name="name" value="<?= htmlspecialchars($editProduct['name'] ?? ($_POST['name']??'')) ?>" required>
      </div>
      <div>
        <label class="fl">Sale Price (₹) *</label>
        <input type="number" name="price" step="0.01" min="0" value="<?= $editProduct['price'] ?? ($_POST['price']??'') ?>" required>
      </div>
      <div>
        <label class="fl">Original Price (₹)</label>
        <input type="number" name="original_price" step="0.01" min="0" value="<?= $editProduct['original_price'] ?? ($_POST['original_price']??'') ?>" placeholder="For strike-through display">
      </div>
      <div>
        <label class="fl">Stock Quantity *</label>
        <input type="number" name="stock" min="0" value="<?= $editProduct['stock'] ?? ($_POST['stock']??'0') ?>" required>
      </div>
      <div>
        <label class="fl">Category</label>
        <input type="text" name="category" value="<?= htmlspecialchars($editProduct['category'] ?? ($_POST['category']??'')) ?>" placeholder="e.g. T-Shirts, Jackets">
      </div>
      <div class="full">
        <label class="fl">Image Path (relative)</label>
        <input type="text" name="image" value="<?= htmlspecialchars($editProduct['image'] ?? ($_POST['image']??'')) ?>" placeholder="imagematerials/filename.jpg">
      </div>
      <div class="full">
        <label class="fl">Description</label>
        <textarea name="description"><?= htmlspecialchars($editProduct['description'] ?? ($_POST['description']??'')) ?></textarea>
      </div>
      <div class="full" style="display:flex;align-items:center;gap:8px">
        <input type="checkbox" name="is_active" id="is_active" value="1"
               <?= ($editProduct['is_active']??1) ? 'checked' : '' ?>>
        <label for="is_active" style="text-transform:none;letter-spacing:0;font-size:14px;color:var(--text);font-weight:400">
          Product is active (visible on site)
        </label>
      </div>
    </div>
    <div style="display:flex;gap:12px;margin-top:4px">
      <button type="submit" class="btn btn-primary"><?= $editProduct ? 'Update Product' : 'Add Product' ?></button>
      <?php if($editProduct): ?>
        <a href="products.php" class="btn btn-secondary">Cancel</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<!-- ── Products Table ── -->
<div class="table-card">
  <div class="table-header">
    <h3>All Products <span style="font-size:14px;font-weight:400;color:var(--muted)">(<?= count($products) ?>)</span></h3>
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
      <form method="get" style="display:flex;gap:8px;align-items:center">
        <select name="filter" class="tbl-search" style="width:140px" onchange="this.form.submit()">
          <option value="all"       <?= $filter==='all'?'selected':'' ?>>All</option>
          <option value="active"    <?= $filter==='active'?'selected':'' ?>>Active</option>
          <option value="inactive"  <?= $filter==='inactive'?'selected':'' ?>>Inactive</option>
          <option value="low_stock" <?= $filter==='low_stock'?'selected':'' ?>>Low Stock</option>
        </select>
        <input type="text" name="q" class="tbl-search" placeholder="Search…" value="<?= htmlspecialchars($search) ?>">
        <button type="submit" class="btn btn-sm btn-primary">Go</button>
      </form>
    </div>
  </div>
  <div style="overflow-x:auto">
  <table class="data-table">
    <thead><tr>
      <th>IMG</th><th>Name</th><th>Category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th>
    </tr></thead>
    <tbody>
    <?php foreach($products as $p): ?>
      <tr>
        <td>
          <?php if($p['image']): ?>
            <img src="../<?= htmlspecialchars($p['image']) ?>" alt="" class="product-img-thumb">
          <?php else: ?>
            <div style="width:50px;height:50px;background:var(--warm-bg);border:1px solid var(--border);display:flex;align-items:center;justify-content:center;font-size:20px">👕</div>
          <?php endif; ?>
        </td>
        <td style="max-width:200px"><strong style="display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap"><?= htmlspecialchars($p['name']) ?></strong>
          <span style="font-size:12px;color:var(--muted)">#<?= $p['id'] ?></span>
        </td>
        <td><?= htmlspecialchars($p['category']??'—') ?></td>
        <td>
          <strong>₹<?= number_format($p['price'],0) ?></strong>
          <?php if($p['original_price']): ?><br><span style="font-size:11px;color:var(--muted);text-decoration:line-through">₹<?= number_format($p['original_price'],0) ?></span><?php endif; ?>
        </td>
        <td>
          <span style="font-weight:700;color:<?= $p['stock']<=3?'var(--accent)':($p['stock']<=10?'#856404':'var(--success)') ?>">
            <?= $p['stock'] ?>
          </span>
          <?php if($p['stock']<=3&&$p['stock']>0): ?><span style="font-size:10px;color:var(--accent);margin-left:4px">Low!</span><?php endif; ?>
          <?php if($p['stock']===0||$p['stock']==='0'): ?><span style="font-size:10px;color:var(--accent);margin-left:4px">Out</span><?php endif; ?>
        </td>
        <td>
          <span class="badge" style="background:<?= $p['is_active']?'#d4edda':'#f8d7da' ?>;color:<?= $p['is_active']?'#155724':'#721c24' ?>">
            <?= $p['is_active']?'Active':'Hidden' ?>
          </span>
        </td>
        <td style="white-space:nowrap">
          <a href="?edit=<?= $p['id'] ?>" class="btn btn-sm btn-secondary">Edit</a>
          <form method="post" style="display:inline">
            <input type="hidden" name="action" value="toggle">
            <input type="hidden" name="product_id" value="<?= $p['id'] ?>">
            <button type="submit" class="btn btn-sm" style="background:<?= $p['is_active']?'#fff3cd':'#d4edda' ?>;color:<?= $p['is_active']?'#856404':'#155724' ?>;border:1px solid <?= $p['is_active']?'#ffc107':'#28a745' ?>">
              <?= $p['is_active']?'Hide':'Show' ?>
            </button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if(empty($products)): ?>
      <tr><td colspan="7" style="text-align:center;color:var(--muted);padding:32px">No products found.</td></tr>
    <?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<?php include __DIR__.'/includes/admin_footer.php'; ?>
