<?php require 'inc.php';
need('admin');
$err = '';
// Order statuses an admin can set.
const ST = ['PENDING', 'PAID', 'PACKAGING', 'SHIPPED', 'CANCELLED'];
function specCols($db, $t)
{ // spec columns come from the DB itself, so the form always matches the table
  $s = $db->prepare("SELECT column_name AS n, data_type AS d FROM information_schema.columns WHERE table_schema='public' AND table_name=? AND column_name<>'product_id' ORDER BY ordinal_position");
  $s->execute([$t]);
  return $s->fetchAll();
}
// Handle form posts: save a product (with specs) or change an order's status.
if (post()) {
  if (isset($_POST['save'])) {
    // Save a product: core fields, then specs, in one transaction.
    $id = (int)$_POST['id'];
    $type = (int)$_POST['type_id'];
    $f = [trim($_POST['item_no']), trim($_POST['product_name']), $type, trim($_POST['image_path']), (float)$_POST['unit_price'], max(0, (int)$_POST['stock_qty'])];
    if (!$f[0] || !$f[1] || !isset(TYPE_TABLES[$type])) $err = 'Item no., name and category are required.';
    else try {
      $db->beginTransaction();
      if ($id) {
        $o = $db->prepare('SELECT type_id FROM products WHERE product_id=?');
        $o->execute([$id]);
        $old = (int)$o->fetchColumn();
        $db->prepare('UPDATE products SET item_no=?,product_name=?,type_id=?,image_path=?,unit_price=?,stock_qty=? WHERE product_id=?')->execute([...$f, $id]);
        if ($old !== $type) $db->exec('DELETE FROM ' . TYPE_TABLES[$old] . ' WHERE product_id=' . $id); // old specs no longer apply
        elseif (isset($_POST['s'])) { // same category: upsert the specs; blank values save as NULL
          $n = array_column(specCols($db, TYPE_TABLES[$type]), 'n');
          $v = [];
          foreach ($n as $c) {
            $x = trim($_POST['s'][$c] ?? '');
            $v[] = $x === '' ? null : $x;
          }
          $set = implode(',', array_map(fn($c) => "\"$c\"=EXCLUDED.\"$c\"", $n));
          $db->prepare('INSERT INTO ' . TYPE_TABLES[$type] . ' (product_id,"' . implode('","', $n) . '") VALUES (?' . str_repeat(',?', count($n)) . ") ON CONFLICT (product_id) DO UPDATE SET $set")->execute([$id, ...$v]);
        }
      } else {
        $st = $db->prepare('INSERT INTO products(item_no,product_name,type_id,image_path,unit_price,stock_qty) VALUES(?,?,?,?,?,?) RETURNING product_id');
        $st->execute($f);
        $id = $st->fetchColumn();
      }
      $db->commit();
      header("Location: admin.php?edit=$id&ok=1");
      exit;
    } catch (PDOException $x) {
      $db->rollBack();
      $err = 'Could not save. The item number may already exist, or a spec number is invalid.';
    }
  }
  // Change an order's status. PENDING to PAID deducts stock, so the order row is locked first.
  if (isset($_POST['status']) && in_array($_POST['status'], ST, true)) {
    $id = (int)$_POST['oid'];
    $db->beginTransaction();
    $s = $db->prepare('SELECT status FROM orders WHERE order_id=? FOR UPDATE');
    $s->execute([$id]);
    $old = $s->fetchColumn();
    if ($old === 'PENDING' && $_POST['status'] === 'PAID') { // stock goes down here only; shortcut: no restore if a PAID order is later cancelled, add if needed
      $it = $db->prepare('SELECT product_id, quantity FROM order_items WHERE order_id=?');
      $it->execute([$id]);
      foreach ($it->fetchAll() as $r) {
        $u = $db->prepare('UPDATE products SET stock_qty=stock_qty-? WHERE product_id=? AND stock_qty>=?');
        $u->execute([$r['quantity'], $r['product_id'], $r['quantity']]);
        if (!$u->rowCount()) {
          $err = "Can't mark order #$id paid: not enough stock for product {$r['product_id']}.";
          break;
        }
      }
    }
    if ($err) $db->rollBack();
    else {
      $db->prepare('UPDATE orders SET status=? WHERE order_id=?')->execute([$_POST['status'], $id]);
      $db->commit();
    }
  }
}
$types = $db->query('SELECT * FROM product_types ORDER BY type_id')->fetchAll();
head('Admin');
// Product edit form (?edit=ID, or ?edit=new). Specs only show for saved products.
if (isset($_GET['edit'])) {
  $id = (int)$_GET['edit'];
  $s = $db->prepare('SELECT * FROM products WHERE product_id=?');
  $s->execute([$id]);
  $p = $s->fetch() ?: ['product_id' => '', 'item_no' => '', 'product_name' => '', 'type_id' => 1, 'image_path' => '', 'unit_price' => '', 'stock_qty' => 0];
  if ($_POST['save'] ?? 0) $p = array_merge($p, array_intersect_key($_POST, $p)); // keep typed values after an error
  $cols = $p['product_id'] ? specCols($db, TYPE_TABLES[$p['type_id']]) : [];
  $sp = $cols ? ($db->query('SELECT * FROM ' . TYPE_TABLES[$p['type_id']] . ' WHERE product_id=' . (int)$p['product_id'])->fetch() ?: []) : []; ?>
  <div class="container py-4" style="max-width:900px">
    <a href="admin.php">← Admin</a>
    <h1 class="h3 mt-2"><?= $p['product_id'] ? e($p['product_name']) : 'Add product' ?></h1>
    <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif ?>
    <?php if (isset($_GET['ok'])): ?><div class="alert alert-success">Saved.</div><?php endif ?>
    <form method="post" class="row g-3"><?= tok() ?><input type="hidden" name="id" value="<?= $p['product_id'] ?>">
      <div class="col-md-3"><label class="form-label" for="i">Item no.</label><input id="i" name="item_no" value="<?= e($p['item_no']) ?>" class="form-control" required></div>
      <div class="col-md-9"><label class="form-label" for="n">Name</label><input id="n" name="product_name" value="<?= e($p['product_name']) ?>" class="form-control" required></div>
      <div class="col-md-4"><label class="form-label" for="t">Category</label><select id="t" name="type_id" class="form-select"><?php foreach ($types as $t): ?><option value="<?= $t['type_id'] ?>" <?= $t['type_id'] == $p['type_id'] ? 'selected' : '' ?>><?= e($t['type_name']) ?></option><?php endforeach ?></select>
        <?php if ($p['product_id']): ?><div class="form-text">Changing the category clears this product's specs.</div><?php endif ?></div>
      <div class="col-md-4"><label class="form-label" for="im">Image path</label><input id="im" name="image_path" value="<?= e($p['image_path']) ?>" class="form-control" placeholder="/images/BP-361.png"></div>
      <div class="col-md-2"><label class="form-label" for="pr">Price</label><input id="pr" name="unit_price" type="number" step="0.01" min="0" value="<?= e($p['unit_price']) ?>" class="form-control" required></div>
      <div class="col-md-2"><label class="form-label" for="st">Stock</label><input id="st" name="stock_qty" type="number" min="0" value="<?= $p['stock_qty'] ?>" class="form-control" required></div>
      <?php if ($cols): ?><h2 class="h5 mt-4">Specifications</h2>
        <?php foreach ($cols as $c): $k = $c['n'];
          $num = in_array($c['d'], ['integer', 'numeric']); ?>
          <div class="<?= $c['d'] === 'text' ? 'col-12' : 'col-md-4' ?>"><label class="form-label" for="s_<?= e($k) ?>"><?= e(ucfirst(str_replace('_', ' ', $k))) ?></label>
            <?php if ($c['d'] === 'text'): ?><textarea id="s_<?= e($k) ?>" name="s[<?= e($k) ?>]" rows="2" class="form-control"><?= e($sp[$k] ?? '') ?></textarea>
            <?php else: ?><input id="s_<?= e($k) ?>" name="s[<?= e($k) ?>]" <?= $num ? 'type="number" step="any"' : '' ?> value="<?= e($sp[$k] ?? '') ?>" class="form-control"><?php endif ?></div>
        <?php endforeach ?>
      <?php elseif ($p['product_id']): ?><p class="text-muted">This category has no spec fields.</p>
      <?php else: ?><p class="text-muted">Save the product first, then add its specs.</p><?php endif ?>
      <div class="col-12"><button name="save" value="1" class="btn btn-primary"><?= $p['product_id'] ? 'Save changes' : 'Add product' ?></button></div>
    </form>
  </div>
<?php foot();
  exit;
}
// Lists page: orders filtered by status (latest 50), then the products table.
$fs = in_array($_GET['s'] ?? '', ST, true) ? $_GET['s'] : 'PENDING';
$ps = $db->query('SELECT p.*, t.type_name FROM products p JOIN product_types t USING(type_id) ORDER BY type_id, product_name')->fetchAll();
$os = $db->prepare("SELECT o.order_id, o.order_date, o.status, o.total_amount, c.customer_name, (SELECT string_agg(p.product_name || ' × ' || i.quantity, ', ') FROM order_items i JOIN products p USING(product_id) WHERE i.order_id = o.order_id) items FROM orders o JOIN customers c USING(customer_id) WHERE o.status=? ORDER BY o.order_id DESC LIMIT 50");
$os->execute([$fs]);
$os = $os->fetchAll(); ?>
<div class="container py-4">
  <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif ?>
  <h1 class="h3">Orders</h1>
  <ul class="nav nav-pills mb-3"><?php foreach (ST as $x): ?><li class="nav-item"><a class="nav-link <?= $x === $fs ? 'active' : '' ?>" href="?s=<?= $x ?>"><?= $x ?></a></li><?php endforeach ?></ul>
  <?php foreach ($os as $o): ?><form method="post" class="d-flex justify-content-between align-items-center gap-3 border-bottom py-2"><?= tok() ?><input type="hidden" name="oid" value="<?= $o['order_id'] ?>">
      <span><b>#<?= $o['order_id'] ?></b> <?= e($o['customer_name']) ?>, <?= e($o['order_date']) ?>, <?= money($o['total_amount']) ?><div class="small text-muted"><?= e($o['items']) ?></div></span>
      <span class="d-flex gap-2"><select name="status" class="form-select form-select-sm" aria-label="Status"><?php foreach (ST as $x): ?><option <?= $x === $o['status'] ? 'selected' : '' ?>><?= $x ?></option><?php endforeach ?></select><button class="btn btn-sm btn-primary">Update</button></span>
    </form>
  <?php endforeach;
  if (!$os) echo '<p class="text-muted">No ' . e($fs) . ' orders.</p>'; ?>
  <div class="d-flex justify-content-between align-items-center mt-5 mb-2">
    <h2 class="h3 mb-0">Products</h2><a class="btn btn-primary btn-sm" href="?edit=new">Add product</a>
  </div>
  <div class="table-responsive">
    <table class="table table-sm align-middle">
      <thead>
        <tr>
          <th>Item no.</th>
          <th>Name</th>
          <th>Category</th>
          <th class="text-end">Price</th>
          <th class="text-end">Stock</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($ps as $p): ?><tr>
            <td><?= e($p['item_no']) ?></td>
            <td><?= e($p['product_name']) ?></td>
            <td><?= e($p['type_name']) ?></td>
            <td class="text-end"><?= money($p['unit_price']) ?></td>
            <td class="text-end"><?= number_format($p['stock_qty']) ?> <?= badge($p['stock_qty']) ?></td>
            <td><a href="?edit=<?= $p['product_id'] ?>">Edit</a></td>
          </tr><?php endforeach ?>
      </tbody>
    </table>
  </div>
</div>
<?php foot();
