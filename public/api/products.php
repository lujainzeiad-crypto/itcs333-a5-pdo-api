<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../../src/db.php';

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];

$body = file_get_contents('php://input');
$data = json_decode($body, true) ?? [];

$id = null;
if (isset($_GET['id'])) {
$id = filter_var($_GET['id'], FILTER_VALIDATE_INT);
}

try {
switch ($method) {
case 'GET':
if (isset($_GET['id'])) {
if ($id === false || $id === null) {
http_response_code(404);
echo json_encode(['error' => 'not found']);
break;
}

$stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
$stmt->execute([$id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if ($product) {
http_response_code(200);
echo json_encode($product, JSON_UNESCAPED_UNICODE);
} else {
http_response_code(404);
echo json_encode(['error' => 'not found']);
}
} else {
$stmt = $pdo->query('SELECT * FROM products');
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
http_response_code(200);
echo json_encode($products, JSON_UNESCAPED_UNICODE);
}
break;

case 'POST':
$errors = [];

if (!isset($data['name']) || trim($data['name']) === '') {
$errors['name'] = 'Name is required.';
} elseif (mb_strlen(trim($data['name'])) > 100) {
$errors['name'] = 'Name must be 100 characters or less.';
}

if (!isset($data['price']) || !is_numeric($data['price']) || $data['price'] < 0) {
$errors['price'] = 'Price is required and must be a number >= 0.';
}

$stock = $data['stock'] ?? 0;
if (filter_var($stock, FILTER_VALIDATE_INT) === false || $stock < 0) {
$errors['stock'] = 'Stock must be an integer >= 0.';
}

if (!empty($errors)) {
http_response_code(422);
echo json_encode(['error' => 'validation', 'fields' => $errors]);
break;
}

$stmt = $pdo->prepare('INSERT INTO products (name, price, stock) VALUES (?, ?, ?)');
$stmt->execute([trim($data['name']), $data['price'], $stock]);

$newId = $pdo->lastInsertId();

$stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
$stmt->execute([$newId]);
$newProduct = $stmt->fetch(PDO::FETCH_ASSOC);

http_response_code(201);
echo json_encode($newProduct, JSON_UNESCAPED_UNICODE);
break;

case 'PUT':
if ($id === false || $id === null) {
http_response_code(404);
echo json_encode(['error' => 'not found']);
break;
}

$stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
$stmt->execute([$id]);
$existing = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$existing) {
http_response_code(404);
echo json_encode(['error' => 'not found']);
break;
}

$errors = [];
if (!isset($data['name']) || trim($data['name']) === '') {
$errors['name'] = 'Name is required.';
} elseif (mb_strlen(trim($data['name'])) > 100) {
$errors['name'] = 'Name must be 100 characters or less.';
}

if (!isset($data['price']) || !is_numeric($data['price']) || $data['price'] < 0) {
$errors['price'] = 'Price is required and must be a number >= 0.';
}

$stock = $data['stock'] ?? 0;
if (filter_var($stock, FILTER_VALIDATE_INT) === false || $stock < 0) {
$errors['stock'] = 'Stock must be an integer >= 0.';
}

if (!empty($errors)) {
http_response_code(422);
echo json_encode(['error' => 'validation', 'fields' => $errors]);
break;
}

$stmt = $pdo->prepare('UPDATE products SET name = ?, price = ?, stock = ? WHERE id = ?');
$stmt->execute([trim($data['name']), $data['price'], $stock, $id]);

$stmt = $pdo->prepare('SELECT * FROM products WHERE id = ?');
$stmt->execute([$id]);
$updated = $stmt->fetch(PDO::FETCH_ASSOC);

http_response_code(200);
echo json_encode($updated, JSON_UNESCAPED_UNICODE);
break;

case 'DELETE':
if ($id === false || $id === null) {
http_response_code(404);
echo json_encode(['error' => 'not found']);
break;
}

$stmt = $pdo->prepare('SELECT id FROM products WHERE id = ?');
$stmt->execute([$id]);
if (!$stmt->fetch(PDO::FETCH_ASSOC)) {
http_response_code(404);
echo json_encode(['error' => 'not found']);
break;
}

$stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
$stmt->execute([$id]);

http_response_code(200);
echo json_encode(['deleted' => true]);
break;

default:
http_response_code(405);
echo json_encode(['error' => 'method not allowed']);
break;
}
} catch (Throwable $e) {
http_response_code(500);
echo json_encode(['error' => 'server error']);
}