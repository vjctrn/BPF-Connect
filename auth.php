<?php require 'inc.php';
// Login and registration (?register=1); logout is ?out=1. Customers and admins use the same login form.
if (isset($_GET['out'])) {
  session_destroy();
  header('Location: index.php');
  exit;
}
$err = '';
$reg = isset($_GET['register']);
if (post()) {
  $email = strtolower(trim($_POST['email']));
  $pw = $_POST['pass'];
  if ($reg) { // register a customer; the password is stored hashed
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pw) < 8 || !trim($_POST['name'])) $err = 'Enter your name, a valid email and a password of 8+ characters.';
    else try {
      $db->prepare('INSERT INTO customers(customer_name,email,date_registered,password_hash) VALUES(?,?,CURRENT_DATE,?)')->execute([trim($_POST['name']), $email, password_hash($pw, PASSWORD_DEFAULT)]);
      header('Location: auth.php?new=1');
      exit;
    } catch (PDOException $x) {
      $err = $x->getCode() == '23505' ? 'That email is already registered. Log in instead.' : 'Could not create account.';
    }
  } else { // log in: look the email up in customers, then admins
    $s = $db->prepare("SELECT customer_id AS id, customer_name AS name, password_hash AS h, 'customer' AS role FROM customers WHERE email=? UNION ALL SELECT admin_id, name, password_hash, 'admin' FROM admins WHERE email=?");
    $s->execute([$email, $email]);
    $u = $s->fetch();
    // On success: new session id, then admins go to the admin page.
    if ($u && $u['h'] && password_verify($pw, $u['h'])) {
      session_regenerate_id(true);
      $_SESSION['u'] = ['id' => $u['id'], 'name' => $u['name'], 'role' => $u['role']];
      $back = $_SESSION['back'] ?? 'products.php'; // page that asked for login
      unset($_SESSION['back']);
      header('Location: ' . ($u['role'] === 'admin' ? 'admin.php' : $back));
      exit;
    }
    $err = 'Email or password is incorrect.';
  }
}
head($reg ? 'Register' : 'Log in'); ?>
<div class="container py-5" style="max-width:420px">
  <h1 class="h3 mb-3"><?= $reg ? 'Create account' : 'Log in' ?></h1>
  <?php if (isset($_GET['new'])): ?><div class="alert alert-success">Account created. You can log in now.</div><?php endif ?>
  <?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif ?>
  <form method="post"><?= tok() ?>
    <?php if ($reg): ?><div class="mb-3"><label class="form-label" for="n">Name</label><input id="n" name="name" value="<?= e($_POST['name'] ?? '') ?>" class="form-control" required></div><?php endif ?>
    <div class="mb-3"><label class="form-label" for="e">Email</label><input id="e" name="email" type="email" value="<?= e($_POST['email'] ?? '') ?>" class="form-control" required></div>
    <div class="mb-3"><label class="form-label" for="p">Password</label><input id="p" name="pass" type="password" class="form-control" <?= $reg ? 'minlength="8"' : '' ?> required></div>
    <button class="btn btn-primary w-100"><?= $reg ? 'Create account' : 'Log in' ?></button>
  </form>
  <p class="mt-3"><a href="auth.php<?= $reg ? '' : '?register=1' ?>"><?= $reg ? 'Have an account? Log in' : 'New customer? Create an account' ?></a></p>
</div>
<?php foot();
