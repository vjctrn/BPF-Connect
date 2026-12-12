<?php
require __DIR__ . '/db.php';

const PAGE_SIZE = 20;
$user = requireUser();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $where = [];
    $params = [];
    $limit = '';
    $page = max(1, (int) ($_GET['page'] ?? 1));

    if (isset($_GET['all'])) {
        requireAdmin();
        if (!empty($_GET['status'])) {
            $where[] = 'o.status = ?';
            $params[] = $_GET['status'];
        }
        
        $limit = 'LIMIT ' . (PAGE_SIZE + 1) . ' OFFSET ' . (($page - 1) * PAGE_SIZE);
    } else {
        $where[] = 'o.customer_id = ?';
        $params[] = $user['customerId'];
    }

    $orders = query(
        "SELECT o.order_id AS id, o.order_date AS date, o.status, o.total_amount AS total,
                (SELECT string_agg(p.product_name || ' × ' || i.quantity, ', ')
                 FROM order_items i JOIN products p USING (product_id)
                 WHERE i.order_id = o.order_id) AS items
         FROM orders o " . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . "
         ORDER BY o.order_id DESC $limit",
        $params
    )->fetchAll();

    $hasNext = $limit && count($orders) > PAGE_SIZE;
    respond(['orders' => $limit ? array_slice($orders, 0, PAGE_SIZE) : $orders, 'hasNext' => $hasNext]);
}

$data = input();

if (($data['action'] ?? '') === 'status') {
    requireAdmin();
    query('CALL sp_update_order_status(?, ?)', [(int) ($data['id'] ?? 0), (string) ($data['status'] ?? '')]);
    respond(['ok' => true]);
}


if (!$user['customerId']) {
    fail('Log in with a customer account to order.', 403);
}
$items = $data['items'] ?? [];
if (!is_array($items) || !$items) {
    fail('Your cart is empty.');
}
ksort($items);

db()->beginTransaction();
$orderId = query(
    "INSERT INTO orders (customer_id, order_date, status) VALUES (?, CURRENT_DATE, 'PENDING') RETURNING order_id",
    [$user['customerId']]
)->fetchColumn();

foreach ($items as $productId => $qty) {
    if (!is_int($qty) || $qty < 1) {
        fail('Invalid quantity.'); 
    }
    /
    $price = query(
        'UPDATE products SET stock_qty = stock_qty - ? WHERE product_id = ? AND stock_qty >= ? RETURNING unit_price',
        [$qty, (int) $productId, $qty]
    )->fetchColumn();

    if ($price === false) {
        fail('Not enough stock for one of the items in your cart.');
    }
    query(
        'INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)',
        [$orderId, (int) $productId, $qty, $price]
    );
}
db()->commit();
respond(['id' => (int) $orderId]);
