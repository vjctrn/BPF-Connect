<?php require 'inc.php';
head('Home');
// Category list with product counts, and the first four products.
$cats = $db->query('SELECT t.type_id, t.type_name, count(p.product_id) n FROM product_types t JOIN products p USING(type_id) GROUP BY 1,2 ORDER BY 1')->fetchAll();
$new = $db->query('SELECT * FROM products ORDER BY product_id LIMIT 4')->fetchAll(); ?>
<section class="hero py-5">
  <div class="container py-4">
    <h1 class="display-5 fw-bold">Find a fastener. See if it's in stock.</h1>
    <form action="products.php" class="input-group input-group-lg mt-4" style="max-width:640px">
      <input name="q" class="form-control" placeholder="Search by name or item number" aria-label="Search products">
      <button class="btn btn-warning">Search</button>
    </form>
  </div>
</section>
<div class="container py-4">
  <h2 class="h4">Shop by category</h2>
  <div class="row g-3 mb-5"><?php foreach ($cats as $c): ?>
      <div class="col-6 col-md-3"><a class="btn btn-outline-primary w-100 text-start py-3" href="products.php?type=<?= $c['type_id'] ?>"><?= e($c['type_name']) ?> <small>(<?= $c['n'] ?>)</small></a></div>
    <?php endforeach ?>
  </div>
  <h2 class="h4">Products</h2>
  <div class="row g-3"><?php foreach ($new as $p) card($p) ?></div>
</div>
<?php foot();
