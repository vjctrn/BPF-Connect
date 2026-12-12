<?php
require __DIR__ . '/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    respond(['user' => $_SESSION['user'] ?? null]);
}

function signIn(array $row): void
{
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'role' => $row['account_role'],
        'customerId' => $row['customer_id'],
    ];
    respond(['user' => $_SESSION['user']]);
}

$data = input();
$action = $data['action'] ?? '';
$email = trim((string) ($data['email'] ?? ''));
$password = (string) ($data['password'] ?? '');

if ($action === 'login') {

    $row = query(
        'SELECT u.customer_id, u.password_hash, u.account_role
         FROM user_accounts u LEFT JOIN customers c USING (customer_id)
         WHERE u.username = ? OR c.email = ?',
        [$email, $email]
    )->fetch();

    if (!$row || !password_verify($password, $row['password_hash'])) {
        fail('Wrong email or password.', 401);
    }
    signIn($row);
}

if ($action === 'register') {
    $name = trim((string) ($data['name'] ?? ''));

    if ($name === '' || strlen($name) > 100 || strlen($email) > 50
        || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
        fail('Enter a name, a valid email (up to 50 characters) and a password of 8 or more characters.');
    }

    db()->beginTransaction();
    $id = query(
        'INSERT INTO customers (customer_name, email, date_registered)
         VALUES (?, ?, CURRENT_DATE) RETURNING customer_id',
        [$name, $email]
    )->fetchColumn();
    query('CALL sp_create_user_login(?, ?, ?)', [$id, $email, password_hash($password, PASSWORD_DEFAULT)]);
    db()->commit();

    signIn(['account_role' => 'CUSTOMER', 'customer_id' => $id]);
}

if ($action === 'logout') {
    $_SESSION = [];
    session_destroy();
    respond(['user' => null]);
}

fail('Unknown action.');
