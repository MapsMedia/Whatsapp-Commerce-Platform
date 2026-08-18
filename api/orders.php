<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['success' => false, 'message' => 'Method not allowed.'], 405);
}

try {
    $data = request_json();
    $storeSlug = trim($data['store'] ?? '');
    $name = clean_text($data['name'] ?? '');
    $phone = clean_text($data['phone'] ?? '');
    $fulfilment = ($data['fulfilment'] ?? 'Collection') === 'Delivery' ? 'Delivery' : 'Collection';
    $notes = clean_text($data['notes'] ?? '');
    $items = is_array($data['items'] ?? null) ? $data['items'] : [];

    if ($name === '' || $phone === '') {
        json_response(['success' => false, 'message' => 'Name and phone number are required.'], 422);
    }
    if (!$items) {
        json_response(['success' => false, 'message' => 'Your cart is empty.'], 422);
    }
    if (count($items) > 50) {
        json_response(['success' => false, 'message' => 'Too many different products in one order.'], 422);
    }

    $pdo = db();
    if ($storeSlug === '') throw new RuntimeException('Store link is missing.');
    $businessStmt = $pdo->prepare('SELECT id, name, whatsapp FROM businesses WHERE slug = ? LIMIT 1');
    $businessStmt->execute([$storeSlug]);
    $business = $businessStmt->fetch();
    if (!$business) throw new RuntimeException('Store not found.');
    $businessId = (int)$business['id'];
    $pdo->beginTransaction();

    $ids = [];
    $requested = [];
    foreach ($items as $item) {
        $id = (int)($item['id'] ?? 0);
        $qty = (int)($item['quantity'] ?? 0);
        if ($id < 1 || $qty < 1 || $qty > 99) {
            throw new RuntimeException('One of the cart items is invalid.');
        }
        $requested[$id] = ($requested[$id] ?? 0) + $qty;
        $ids[$id] = $id;
    }

    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $params = array_merge([$businessId], array_values($ids));
    $stmt = $pdo->prepare("SELECT id, name, price FROM products WHERE business_id = ? AND is_available = 1 AND id IN ($placeholders)");
    $stmt->execute($params);
    $products = [];
    foreach ($stmt->fetchAll() as $product) $products[(int)$product['id']] = $product;

    if (count($products) !== count($ids)) {
        throw new RuntimeException('One or more products are no longer available. Please refresh the store.');
    }

    $subtotal = 0.0;
    $lineItems = [];
    foreach ($requested as $id => $qty) {
        $p = $products[$id];
        $unit = (float)$p['price'];
        $line = $unit * $qty;
        $subtotal += $line;
        $lineItems[] = ['id' => $id, 'name' => $p['name'], 'unit_price' => $unit, 'quantity' => $qty, 'line_total' => $line];
    }

    $temporary = 'TEMP-' . bin2hex(random_bytes(8));
    $stmt = $pdo->prepare('INSERT INTO orders (business_id, order_number, customer_name, customer_phone, fulfilment, address_notes, subtotal) VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([$businessId, $temporary, $name, $phone, $fulfilment, $notes, $subtotal]);
    $orderId = (int)$pdo->lastInsertId();
    $orderNumber = 'UG-' . date('ymd') . '-' . str_pad((string)$orderId, 4, '0', STR_PAD_LEFT);
    $pdo->prepare('UPDATE orders SET order_number = ? WHERE id = ?')->execute([$orderNumber, $orderId]);

    $itemStmt = $pdo->prepare('INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity, line_total) VALUES (?, ?, ?, ?, ?, ?)');
    foreach ($lineItems as $line) {
        $itemStmt->execute([$orderId, $line['id'], $line['name'], $line['unit_price'], $line['quantity'], $line['line_total']]);
    }

    $pdo->commit();

    $messageLines = ["Hello {$business['name']}! I'd like to place order {$orderNumber}:", ''];
    foreach ($lineItems as $line) {
        $messageLines[] = $line['quantity'] . ' x ' . $line['name'] . ' - R' . number_format($line['line_total'], 2);
    }
    $messageLines[] = '';
    $messageLines[] = 'Total: R' . number_format($subtotal, 2);
    $messageLines[] = '';
    $messageLines[] = 'Name: ' . $name;
    $messageLines[] = 'Phone: ' . $phone;
    $messageLines[] = 'Order type: ' . $fulfilment;
    $messageLines[] = 'Notes: ' . ($notes ?: 'None');
    $messageLines[] = '';
    $messageLines[] = 'Please confirm availability and the next steps. Thank you!';
    $message = implode("
", $messageLines);
    $waUrl = 'https://wa.me/' . preg_replace('/\D+/', '', $business['whatsapp']) . '?text=' . rawurlencode($message);

    json_response([
        'success' => true,
        'order' => ['id' => $orderId, 'order_number' => $orderNumber, 'subtotal' => $subtotal],
        'whatsapp_url' => $waUrl
    ], 201);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    json_response(['success' => false, 'message' => $e->getMessage()], 422);
}
