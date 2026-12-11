<?php require 'inc.php';
// Product pages: ?id= shows one product, otherwise the searchable catalog.
if (isset($_GET['id'])) {
  $s = $db->prepare('SELECT p.*, t.type_name FROM products p JOIN product_types t USING(type_id) WHERE product_id=?');
  $s->execute([(int)$_GET['id']]);
  $p = $s->fetch();
  if (!$p) {
    http_response_code(404);
    head('Not found');
    echo '<div class="container py-5"><h1 class="h4">Product not found</h1><a href="products.php">Back to products</a></div>';
    foot();
    exit;
  }
  $err = '';
  // Add to cart; the quantity is re-checked against stock on the server.
  if (post()) {
    $q = max(1, (int)$_POST['qty']);
    $have = $_SESSION['cart'][$p['product_id']] ?? 0; // already in cart
    if ($have + $q > $p['stock_qty']) $err = "Only {$p['stock_qty']} available.";
    else {
      $_SESSION['cart'][$p['product_id']] = $have + $q;
      header('Location: cart.php');
      exit;
    }
  }
  // Specs come from this category's detail table (table names are from the fixed TYPE_TABLES list).
  $spec = [];
  if (isset(TYPE_TABLES[$p['type_id']])) $spec = $db->query('SELECT * FROM ' . TYPE_TABLES[$p['type_id']] . ' WHERE product_id=' . (int)$p['product_id'])->fetch() ?: [];
  unset($spec['product_id']);
  head($p['product_name']); ?>
  <div class="container py-4" style="max-width:760px">
    <a href="products.php?type=<?= $p['type_id'] ?>">← <?= e($p['type_name']) ?></a>
    <?= img($p, 'd-block my-3 mw-100') ?>
    <h1 class="h2"><?= e($p['product_name']) ?></h1>
    <p class="text-muted">Item no. <?= e($p['item_no']) ?></p>
    <p class="h4"><?= money($p['unit_price']) ?> <?= badge($p['stock_qty']) ?></p>
    <form method="post" class="row g-2 align-items-end"><?= tok() ?>
      <div class="col-auto"><label class="form-label" for="qty">Quantity</label>
        <input id="qty" name="qty" type="number" min="1" value="1" class="form-control" data-stock="<?= $p['stock_qty'] ?>" <?= $p['stock_qty'] > 0 ? '' : 'disabled' ?>>
      </div>
      <div class="col-auto"><button class="btn btn-primary" id="add" <?= $p['stock_qty'] > 0 ? '' : 'disabled' ?>>Add to cart</button></div>
    </form>
    <div id="msg" class="mt-2 text-danger" role="alert"><?= e($err) ?></div>
    <?php if (array_filter($spec, fn($v) => $v !== null)): ?>
      <h2 class="h5 mt-4">Specifications</h2>
      <dl class="row"><?php foreach ($spec as $k => $v) if ($v !== null): ?>
          <dt class="col-sm-4"><?= e(ucfirst(str_replace('_', ' ', $k))) ?></dt>
          <dd class="col-sm-8"><?= implode('<br>', array_map('e', explode('; ', $v))) ?></dd>
        <?php endif ?>
      </dl><?php endif ?>
  </div>
  <script>
    // Live quantity check: warn and disable the button when the quantity is above stock.
    const q = document.getElementById('qty'),
      m = document.getElementById('msg'),
      b = document.getElementById('add');
    q.addEventListener('input', () => {
      const over = +q.value > +q.dataset.stock;
      m.textContent = over ? 'Only ' + q.dataset.stock + ' in stock.' : '';
      b.disabled = over || +q.value < 1;
    });
  </script>
<?php foot();
  exit;
}
// Catalog: optional name/item-number search and category filter, up to 100 rows.
$q = trim($_GET['q'] ?? '');
$t = (int)($_GET['type'] ?? 0);
$sql = 'SELECT * FROM products WHERE (product_name ILIKE ? OR item_no ILIKE ?)';
$a = ["%$q%", "%$q%"];
if ($t) {
  $sql .= ' AND type_id=?';
  $a[] = $t;
}
$s = $db->prepare($sql . ' ORDER BY product_name LIMIT 100');
$s->execute($a);
$rows = $s->fetchAll();
$types = $db->query('SELECT * FROM product_types WHERE type_id IN (SELECT type_id FROM products) ORDER BY type_id')->fetchAll();
$title = $t ? (array_column($types, 'type_name', 'type_id')[$t] ?? 'Products') : 'All products';
head('Products'); ?>
<div class="container py-4">
  <form class="row g-2 mb-4">
    <div class="col-md-6"><input name="q" value="<?= e($q) ?>" class="form-control" placeholder="Name or item number" aria-label="Search"></div>
    <div class="col-md-4"><select name="type" class="form-select" aria-label="Category">
        <option value="">All categories</option>
        <?php foreach ($types as $x): ?><option value="<?= $x['type_id'] ?>" <?= $x['type_id'] == $t ? 'selected' : '' ?>><?= e($x['type_name']) ?></option><?php endforeach ?>
      </select></div>
    <div class="col-md-2"><button class="btn btn-primary w-100">Search</button></div>
  </form>
  <h1 class="h4 mb-3"><?= e($title) ?> <small class="text-muted">(<?= count($rows) ?>)</small></h1>
  <div class="row g-3"><?php foreach ($rows as $p) card($p);
                        if (!$rows) echo '<p>No products match. Try a shorter name or clear the category.</p>'; ?></div>
</div>
<?php foot();
