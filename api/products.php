<?php
require __DIR__ . '/db.php';


if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $products = query(
        'SELECT p.product_id, p.item_no, p.product_name, t.type_name, p.image_path, p.unit_price, p.stock_qty
         FROM products p JOIN product_types t USING (type_id)
         ORDER BY p.product_id'
    )->fetchAll();

    respond([
        'products' => array_map(fn($p) => [
            'id' => (int) $p['product_id'],
            'itemNo' => $p['item_no'],
            'name' => $p['product_name'],
            'category' => $p['type_name'],
            'image' => ltrim((string) $p['image_path'], '/'),
            'price' => (float) $p['unit_price'],
            'stock' => (int) $p['stock_qty'],
        ], $products),
        'categories' => query('SELECT type_name FROM product_types ORDER BY type_id')->fetchAll(PDO::FETCH_COLUMN),
    ]);
}

requireAdmin();
$data = input();
$id = (int) ($data['id'] ?? 0);

if (($data['action'] ?? '') === 'delete') {
    query('CALL sp_delete_product(?)', [$id]);
    respond(['ok' => true]);
}

$itemNo = trim((string) ($data['itemNo'] ?? ''));
$name = trim((string) ($data['name'] ?? ''));
$image = trim((string) ($data['image'] ?? ''));
$price = filter_var($data['price'] ?? null, FILTER_VALIDATE_FLOAT);
$stock = filter_var($data['stock'] ?? null, FILTER_VALIDATE_INT);
$type = query('SELECT type_id FROM product_types WHERE type_name = ?', [$data['category'] ?? ''])->fetchColumn();

if ($itemNo === '' || $name === '' || !$type || $price === false || $price < 0 || $stock === false || $stock < 0) {
    fail('Please check the product details.');
}

$values = [$itemNo, $name, $type, $image, $price, $stock];

if ($id) {
    query('CALL sp_update_products(?, ?, ?, ?, ?, ?, ?)', [$id, ...$values]);
} else {
    query(
        'INSERT INTO products (item_no, product_name, type_id, image_path, unit_price, stock_qty)
         VALUES (?, ?, ?, ?, ?, ?)',
        $values
    );
}
respond(['ok' => true]);
