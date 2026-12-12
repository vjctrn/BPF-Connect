<?php
require __DIR__ . '/config.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();
header('Content-Type: application/json');

function respond($data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data);
    exit;
}

function fail(string $message, int $code = 400): void
{
    respond(['error' => $message], $code);
}

set_exception_handler(function (Throwable $e) {
    
    if ($e->getCode() === 'P0001' && preg_match('/ERROR:\s+(.*)/', $e->getMessage(), $m)) {
        fail($m[1]);
    }
    if ($e->getCode() === '23505') {
        fail('That item number or email is already registered.');
    }
    error_log((string) $e);
    fail('Something went wrong on the server.', 500);
});

function db(): PDO
{
    static $pdo;
    return $pdo ??= new PDO(DB_DSN, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}

function query(string $sql, array $params = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($params);
    return $statement;
}

// Request body. Only JSON is accepted, so other websites cannot submit forms here.
function input(): array
{
    if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
        fail('Invalid request.');
    }
    return json_decode(file_get_contents('php://input'), true) ?? [];
}

function requireUser(): array
{
    return $_SESSION['user'] ?? fail('Please log in first.', 401);
}

function requireAdmin(): void
{
    if (requireUser()['role'] !== 'ADMIN') {
        fail('Admins only.', 403);
    }
}
