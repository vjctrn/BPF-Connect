<?php
// Shared setup for every page: session, database, helpers, page header and footer.
session_start();
const LOW = 100; // low-stock threshold; your stock is in the hundreds of thousands, tune to taste
// product_types.type_id (1..21, in insert order) -> its detail table. Fixed list, never user input.
const TYPE_TABLES = [
  1 => 'powder_actuated_tools',
  'powder_loads',
  'drive_pins',
  'gas_tools',
  'gas_pins_fuel_cells',
  'nitro_ninja_tools',
  'nitro_ninja_pins_clips',
  'ninja_poles',
  'ninja_pole_adapters',
  'rivets',
  'riveters',
  'insulation_fasteners',
  'wire_hanging_systems',
  'toggle_bolts_screws',
  'hooks_hangers',
  'j_hooks',
  'anchors_concrete_screws',
  'drill_bits',
  'dump_carts',
  'service_carts',
  'air_water_hoses'
];
// Database connection: edit host, dbname, user and password for your Postgres.
$db = new PDO(
  'pgsql:host=localhost;dbname=bpf_connect',
  'postgres',
  '200924',
  [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
);
// Escapes text for safe output in HTML.
function e($s)
{
  return htmlspecialchars((string)$s);
}
// Formats a price, e.g. $1,299.00.
function money($n)
{
  return '$' . number_format($n, 2);
}
// Returns the logged-in user (id, name, role) or null.
function user()
{
  return $_SESSION['u'] ?? null;
}
// Redirects to the login page unless the user has this role ('customer' or 'admin').
function need($role)
{
  $u = user();
  if (!$u || $u['role'] !== $role) {
    $_SESSION['back'] = basename($_SERVER['REQUEST_URI']); // come back here after login
    header('Location: auth.php');
    exit;
  }
}
// Per-session token that every POST form must send back.
function csrf()
{
  return $_SESSION['t'] ??= bin2hex(random_bytes(16));
}
// Hidden form field carrying the CSRF token.
function tok()
{
  return '<input type="hidden" name="t" value="' . csrf() . '">';
}
// True for a valid POST request; stops with an error if the CSRF token is wrong.
function post()
{
  if ($_SERVER['REQUEST_METHOD'] !== 'POST') return false;
  if (!hash_equals(csrf(), $_POST['t'] ?? '')) die('Bad token');
  return true;
}
// Stock badge: out of stock, low (below LOW) or in stock.
function badge($s)
{
  [$c, $t] = $s <= 0 ? ['secondary', 'Out of stock'] : ($s < LOW ? ['warning text-dark', 'Low stock'] : ['success', 'In stock']);
  return "<span class='badge bg-$c'>$t</span>";
}
// Product image tag; shows a grey box if the file is missing.
function img($p, $cls)
{
  return '<img src="' . e(ltrim($p['image_path'], '/')) . '" alt="" class="' . $cls . '" onerror="this.removeAttribute(\'src\')">';
}
// One product card for the catalog grids.
function card($p)
{ ?>
  <div class="col-6 col-md-3"><a href="products.php?id=<?= $p['product_id'] ?>" class="card h-100 text-decoration-none text-body">
      <?= img($p, 'card-img-top p-2') ?>
      <div class="card-body">
        <div class="small text-muted"><?= e($p['item_no']) ?></div>
        <div class="fw-semibold mb-2"><?= e($p['product_name']) ?></div>
        <div class="d-flex justify-content-between align-items-center"><b><?= money($p['unit_price']) ?></b><?= badge($p['stock_qty']) ?></div>
      </div>
    </a></div>
<?php }
// Opens the HTML page: styles, navbar, cart count, login/logout links.
function head($t)
{
  $u = user();
  $n = count($_SESSION['cart'] ?? []); // number of items, not total qty 
?>
  <!doctype html>
  <html lang="en">

  <head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title><?= e($t) ?> · Blue Point Fasteners</title>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@400;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
      :root {
        --bs-primary: #1456B8;
        --bs-primary-rgb: 20, 86, 184;
        --bs-body-font-family: Barlow, sans-serif
      }

      .btn-primary {
        --bs-btn-bg: #1456B8;
        --bs-btn-border-color: #1456B8;
        --bs-btn-hover-bg: #0E4291;
        --bs-btn-hover-border-color: #0E4291
      }

      .btn-outline-primary {
        --bs-btn-color: #1456B8;
        --bs-btn-border-color: #1456B8;
        --bs-btn-hover-bg: #1456B8
      }

      .hero {
        background: #12263F;
        color: #fff
      }

      .card-img-top {
        height: 140px;
        object-fit: contain;
        background: #eee
      }
    </style>
  </head>

  <body class="bg-light">
    <nav class="navbar navbar-expand-md bg-white border-bottom">
      <div class="container">
        <a class="navbar-brand fw-bold text-primary" href="index.php">Blue Point <span class="text-body">Fasteners</span></a>
        <button class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
        <div class="collapse navbar-collapse" id="nav">
          <ul class="navbar-nav ms-auto align-items-md-center gap-md-2">
            <li class="nav-item"><a class="nav-link" href="products.php">Products</a></li>
            <li class="nav-item"><a class="nav-link" href="cart.php">Cart<?= $n ? " <span class='badge bg-primary'>$n</span>" : '' ?></a></li>
            <?php if ($u && $u['role'] === 'admin'): ?><li class="nav-item"><a class="nav-link" href="admin.php">Admin</a></li><?php endif ?>
            <li class="nav-item"><?= $u ? '<a class="nav-link" href="auth.php?out=1">Log out (' . e($u['name']) . ')</a>' : '<a class="btn btn-primary btn-sm" href="auth.php">Log in</a>' ?></li>
          </ul>
        </div>
      </div>
    </nav>
  <?php }
// Closes the HTML page.
function foot()
{ ?>
    <footer class="container py-4 small text-muted">© Blue Point Fasteners</footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
  </body>

  </html>
<?php }
