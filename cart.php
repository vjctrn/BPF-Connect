<?php require 'inc.php';
// Cart, checkout and the customer's recent orders. The cart lives in the session as [product_id => quantity].
$_SESSION['cart'] ??= [];
$cart = &$_SESSION['cart'];
$err = '';
$get = $db->prepare('SELECT * FROM products WHERE product_id=?');
// Remove an item, or place the order.
if (post()) {
  if (isset($_POST['rm'])) unset($cart[(int)$_POST['rm']]);
  if (isset($_POST['upd'])) { // change qty; 0 removes it
    $q = (int)$_POST['qty'];
    if ($q > 0) $cart[(int)$_POST['upd']] = $q;
    else unset($cart[(int)$_POST['upd']]);
  }
  if (isset($_POST['order']) && user() && user()['role'] === 'admin') $err = 'Admin accounts cannot place orders.';
  elseif (isset($_POST['order']) && $cart) {
    // Ordering needs a customer login; stock is re-checked and prices come from the database.
    need('customer');
    $rows = [];
    $tot = 0;
    foreach ($cart as $id => $q) {
      $get->execute([$id]);
      $p = $get->fetch();
      if (!$p || $p['stock_qty'] < $q) {
        $err = ($p['product_name'] ?? 'An item') . ' no longer has enough stock. Lower the quantity or remove it.';
        break;
      }
      $rows[] = [$id, $q, $p['unit_price']];
      $tot += $q * $p['unit_price'];
    }
    if (!$err) { // save as PENDING; stock is deducted later, when an admin marks it PAID
      $db->beginTransaction();
      $st = $db->prepare("INSERT INTO orders(customer_id,order_date,status,total_amount) VALUES(?,CURRENT_DATE,'PENDING',?) RETURNING order_id");
      $st->execute([user()['id'], $tot]);
      $oid = $st->fetchColumn();
      foreach ($rows as $r) $db->prepare('INSERT INTO order_items(order_id,product_id,quantity,unit_price) VALUES(?,?,?,?)')->execute([$oid, ...$r]);
      $db->commit();
      $cart = [];
      header('Location: cart.php?placed=1');
      exit;
    }
  }
}
head('Cart');
$tot = 0; ?>
<div class="container py-4" style="max-width:800px">
  <?php if (isset($_GET['placed'])): ?><div class="alert alert-success">Order placed. It stays pending until an admin confirms payment.</div><?php endif ?>
  <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif ?>
  <h1 class="h3">Your cart</h1>
  <?php if (!$cart): ?><p>Your cart is empty. <a href="products.php">Browse products</a></p><?php else: ?>
    <ul class="list-group mb-3"><?php foreach ($cart as $id => $q): $get->execute([$id]);
                                                                                              $p = $get->fetch();
                                                                                              if (!$p) {
                                                                                                unset($cart[$id]);
                                                                                                continue;
                                                                                              } // product was deleted
                                                                                              $tot += $q * $p['unit_price']; ?>
        <li class="list-group-item d-flex justify-content-between align-items-center">
          <span><?= e($p['product_name']) ?> × <?= $q ?> = <?= money($q * $p['unit_price']) ?> <?= $p['stock_qty'] < $q ? '<span class="badge bg-danger">Only ' . $p['stock_qty'] . ' left</span>' : badge($p['stock_qty']) ?></span>
          <form method="post" class="d-flex gap-1"><?= tok() ?>
            <input name="qty" type="number" min="0" value="<?= $q ?>" class="form-control form-control-sm" style="width:90px" aria-label="Quantity">
            <button name="upd" value="<?= $id ?>" class="btn btn-sm btn-outline-primary">Update</button>
            <button name="rm" value="<?= $id ?>" class="btn btn-sm btn-outline-secondary">Remove</button>
          </form>
        </li>
      <?php endforeach ?>
    </ul>
    <form method="post" class="d-flex justify-content-between align-items-center"><?= tok() ?><b>Total <?= money($tot) ?></b>
      <button name="order" value="1" class="btn btn-primary"><?= user() ? 'Place order' : 'Log in to place order' ?></button>
    </form>
    <?php endif;
                                                                                          // Last 20 orders for this customer.
                                                                                          if (user() && user()['role'] === 'customer') {
                                                                                            $o = $db->prepare("SELECT o.order_id, o.order_date, o.status, o.total_amount, (SELECT string_agg(p.product_name || ' × ' || i.quantity, ', ') FROM order_items i JOIN products p USING(product_id) WHERE i.order_id = o.order_id) items FROM orders o WHERE o.customer_id=? ORDER BY o.order_date DESC, o.order_id DESC LIMIT 20");
                                                                                            $o->execute([user()['id']]);
                                                                                            $os = $o->fetchAll();
                                                                                            if ($os): ?>
      <h2 class="h5 mt-5">Your orders</h2>
      <?php foreach ($os as $r): ?><div class="border-bottom py-2"><b>#<?= $r['order_id'] ?></b> <?= e($r['order_date']) ?> <span class="badge bg-secondary"><?= e($r['status']) ?></span> <?= money($r['total_amount']) ?><div class="small text-muted"><?= e($r['items']) ?></div>
        </div><?php endforeach;
                                                                                            endif;
                                                                                          } ?>
</div>
<?php foot();
