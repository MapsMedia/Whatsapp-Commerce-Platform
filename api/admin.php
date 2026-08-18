<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';

if (!admin_logged_in()) {
    json_response(['success' => false, 'message' => 'Unauthorized.'], 401);
}

$pdo = db();
$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

try {
    if ($action === 'orders' && $method === 'GET') {
        $status = trim($_GET['status'] ?? '');
        $sql = 'SELECT o.id, o.order_number, o.customer_name, o.customer_phone, o.fulfilment, o.subtotal, o.status, o.created_at, o.updated_at,
                       COUNT(oi.id) AS line_count, COALESCE(SUM(oi.quantity),0) AS item_count
                FROM orders o LEFT JOIN order_items oi ON oi.order_id = o.id
                WHERE o.business_id = ?';
        $params = [current_business_id()];
        $allowed = ['Pending','Confirmed','Preparing','Ready','Completed','Cancelled'];
        if (in_array($status, $allowed, true)) { $sql .= ' AND o.status = ?'; $params[] = $status; }
        $sql .= ' GROUP BY o.id ORDER BY o.created_at DESC, o.id DESC LIMIT 200';
        $stmt = $pdo->prepare($sql); $stmt->execute($params);
        json_response(['success' => true, 'orders' => $stmt->fetchAll()]);
    }

    if ($action === 'order' && $method === 'GET') {
        $id = (int)($_GET['id'] ?? 0);
        $stmt = $pdo->prepare('SELECT * FROM orders WHERE id = ? AND business_id = ?');
        $stmt->execute([$id, current_business_id()]);
        $order = $stmt->fetch();
        if (!$order) json_response(['success' => false, 'message' => 'Order not found.'], 404);
        $items = $pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY id');
        $items->execute([$id]);
        $order['items'] = $items->fetchAll();
        json_response(['success' => true, 'order' => $order]);
    }

    if ($action === 'order' && $method === 'POST') {
        $data = request_json();
        $id = (int)($data['id'] ?? 0);
        $status = clean_text($data['status'] ?? '');
        $allowed = ['Pending','Confirmed','Preparing','Ready','Completed','Cancelled'];
        if ($id < 1 || !in_array($status, $allowed, true)) json_response(['success' => false, 'message' => 'Invalid order status.'], 422);
        $stmt = $pdo->prepare('UPDATE orders SET status = ? WHERE id = ? AND business_id = ?');
        $stmt->execute([$status, $id, current_business_id()]);
        if (!$stmt->rowCount()) json_response(['success' => false, 'message' => 'Order not found.'], 404);
        json_response(['success' => true, 'message' => 'Order status updated.']);
    }

    if ($action === 'order-stats' && $method === 'GET') {
        $stmt = $pdo->prepare("SELECT
            COUNT(*) AS total,
            SUM(status = 'Pending') AS pending,
            SUM(status = 'Confirmed') AS confirmed,
            SUM(status = 'Preparing') AS preparing,
            SUM(status = 'Ready') AS ready,
            SUM(status = 'Completed') AS completed,
            SUM(status = 'Cancelled') AS cancelled,
            COALESCE(SUM(CASE WHEN status <> 'Cancelled' THEN subtotal ELSE 0 END),0) AS value
            FROM orders WHERE business_id = ?");
        $stmt->execute([current_business_id()]);
        json_response(['success' => true, 'stats' => $stmt->fetch()]);
    }

    if ($action === 'products' && $method === 'GET') {
        $stmt = $pdo->prepare('
            SELECT p.*, c.name AS category
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            WHERE p.business_id = ?
            ORDER BY p.id DESC
        ');
        $stmt->execute([current_business_id()]);
        json_response(['success' => true, 'products' => $stmt->fetchAll()]);
    }

    if ($action === 'categories' && $method === 'GET') {
        $stmt = $pdo->prepare('SELECT id, name FROM categories WHERE business_id = ? ORDER BY name');
        $stmt->execute([current_business_id()]);
        json_response(['success' => true, 'categories' => $stmt->fetchAll()]);
    }

    if ($action === 'business' && $method === 'GET') {
        $stmt = $pdo->prepare('SELECT * FROM businesses WHERE id = ?');
        $stmt->execute([current_business_id()]);
        json_response(['success' => true, 'business' => $stmt->fetch()]);
    }

    if ($action === 'business' && $method === 'POST') {
        $name = clean_text($_POST['name'] ?? '');
        $tagline = clean_text($_POST['tagline'] ?? '');
        $whatsapp = clean_text($_POST['whatsapp'] ?? '');
        $location = clean_text($_POST['location'] ?? '');
        $hours = clean_text($_POST['hours'] ?? '');
        $deliveryNote = clean_text($_POST['delivery_note'] ?? '');
        $heroTitle = clean_text($_POST['hero_title'] ?? '');
        $heroText = clean_text($_POST['hero_text'] ?? '');
        $primary = clean_text($_POST['primary_color'] ?? '#d8ef63');
        $secondary = clean_text($_POST['secondary_color'] ?? '#171717');
        $showHero = !empty($_POST['show_hero']) ? 1 : 0;
        $showCategories = !empty($_POST['show_categories']) ? 1 : 0;
        $showContact = !empty($_POST['show_contact']) ? 1 : 0;
        $instagram = clean_text($_POST['instagram'] ?? '');
        $facebook = clean_text($_POST['facebook'] ?? '');
        $tiktok = clean_text($_POST['tiktok'] ?? '');

        if ($name === '' || $whatsapp === '') {
            json_response(['success' => false, 'message' => 'Business name and WhatsApp number are required.'], 422);
        }

        if (!preg_match('/^#[0-9a-fA-F]{6}$/', $primary) || !preg_match('/^#[0-9a-fA-F]{6}$/', $secondary)) {
            json_response(['success' => false, 'message' => 'Colours must be valid 6-digit hex colours.'], 422);
        }

        $logo = upload_store_image('logo');
        $heroImage = upload_store_image('hero_image');

        if ($logo && $heroImage) {
            $stmt = $pdo->prepare('
                UPDATE businesses
                SET name=?, tagline=?, whatsapp=?, location=?, hours=?, delivery_enabled=?, delivery_note=?,
                    hero_title=?, hero_text=?, hero_image=?, logo=?, primary_color=?, secondary_color=?,
                    show_hero=?, show_categories=?, show_contact=?, instagram=?, facebook=?, tiktok=?
                WHERE id=?
            ');
            $stmt->execute([
                $name, $tagline, $whatsapp, $location, $hours,
                !empty($_POST['delivery_enabled']) ? 1 : 0, $deliveryNote,
                $heroTitle, $heroText, $heroImage, $logo, $primary, $secondary,
                $showHero, $showCategories, $showContact, $instagram, $facebook, $tiktok, current_business_id()
            ]);
        } elseif ($logo) {
            $stmt = $pdo->prepare('
                UPDATE businesses
                SET name=?, tagline=?, whatsapp=?, location=?, hours=?, delivery_enabled=?, delivery_note=?,
                    hero_title=?, hero_text=?, logo=?, primary_color=?, secondary_color=?,
                    show_hero=?, show_categories=?, show_contact=?, instagram=?, facebook=?, tiktok=?
                WHERE id=?
            ');
            $stmt->execute([
                $name, $tagline, $whatsapp, $location, $hours,
                !empty($_POST['delivery_enabled']) ? 1 : 0, $deliveryNote,
                $heroTitle, $heroText, $logo, $primary, $secondary,
                $showHero, $showCategories, $showContact, $instagram, $facebook, $tiktok, current_business_id()
            ]);
        } elseif ($heroImage) {
            $stmt = $pdo->prepare('
                UPDATE businesses
                SET name=?, tagline=?, whatsapp=?, location=?, hours=?, delivery_enabled=?, delivery_note=?,
                    hero_title=?, hero_text=?, hero_image=?, primary_color=?, secondary_color=?,
                    show_hero=?, show_categories=?, show_contact=?, instagram=?, facebook=?, tiktok=?
                WHERE id=?
            ');
            $stmt->execute([
                $name, $tagline, $whatsapp, $location, $hours,
                !empty($_POST['delivery_enabled']) ? 1 : 0, $deliveryNote,
                $heroTitle, $heroText, $heroImage, $primary, $secondary,
                $showHero, $showCategories, $showContact, $instagram, $facebook, $tiktok, current_business_id()
            ]);
        } else {
            $stmt = $pdo->prepare('
                UPDATE businesses
                SET name=?, tagline=?, whatsapp=?, location=?, hours=?, delivery_enabled=?, delivery_note=?,
                    hero_title=?, hero_text=?, primary_color=?, secondary_color=?,
                    show_hero=?, show_categories=?, show_contact=?, instagram=?, facebook=?, tiktok=?
                WHERE id=?
            ');
            $stmt->execute([
                $name, $tagline, $whatsapp, $location, $hours,
                !empty($_POST['delivery_enabled']) ? 1 : 0, $deliveryNote,
                $heroTitle, $heroText, $primary, $secondary,
                $showHero, $showCategories, $showContact, $instagram, $facebook, $tiktok, current_business_id()
            ]);
        }

        json_response(['success' => true]);
    }

    if ($action === 'categories' && $method === 'POST') {
        $data = request_json();
        $name = clean_text($data['name'] ?? '');
        if ($name === '') json_response(['success' => false, 'message' => 'Category name is required.'], 422);

        $stmt = $pdo->prepare('require_once __DIR__ . '/../config/entitlements.php';
enforce_category_limit($businessId);

INSERT INTO categories (business_id, name) VALUES (?, ?)');
        $stmt->execute([current_business_id(), $name]);
        json_response(['success' => true, 'id' => $pdo->lastInsertId()]);
    }

    if ($action === 'product' && $method === 'POST') {
        $id = (int)($_POST['id'] ?? 0);
        $name = clean_text($_POST['name'] ?? '');
        $description = clean_text($_POST['description'] ?? '');
        $price = (float)($_POST['price'] ?? 0);
        $categoryId = (int)($_POST['category_id'] ?? 0) ?: null;
        if ($categoryId) {
            $catCheck = $pdo->prepare('SELECT id FROM categories WHERE id = ? AND business_id = ?');
            $catCheck->execute([$categoryId, current_business_id()]);
            if (!$catCheck->fetchColumn()) $categoryId = null;
        }
        $tag = clean_text($_POST['tag'] ?? '');
        $available = isset($_POST['is_available']) ? (int)$_POST['is_available'] : 1;

        if ($name === '' || $price < 0) {
            json_response(['success' => false, 'message' => 'Product name and valid price are required.'], 422);
        }

        $image = '';
        if (!empty($_FILES['image']['name'])) {
            $image = upload_product_image('image');
        }

        if ($id > 0) {
            if ($image) {
                $stmt = $pdo->prepare('
                    UPDATE products SET name=?, description=?, price=?, category_id=?, image=?, tag=?, is_available=?
                    WHERE id=? AND business_id=?
                ');
                $stmt->execute([$name, $description, $price, $categoryId, $image, $tag, $available, $id, current_business_id()]);
            } else {
                $stmt = $pdo->prepare('
                    UPDATE products SET name=?, description=?, price=?, category_id=?, tag=?, is_available=?
                    WHERE id=? AND business_id=?
                ');
                $stmt->execute([$name, $description, $price, $categoryId, $tag, $available, $id, current_business_id()]);
            }
            json_response(['success' => true, 'message' => 'Product updated.']);
        }

        $stmt = $pdo->prepare('
            require_once __DIR__ . '/../config/entitlements.php';
enforce_product_limit($businessId);

INSERT INTO products (business_id, category_id, name, description, price, image, tag, is_available)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([current_business_id(), $categoryId, $name, $description, $price, $image, $tag, $available]);
        json_response(['success' => true, 'id' => $pdo->lastInsertId()]);
    }

    if ($action === 'product' && $method === 'DELETE') {
        $id = (int)($_GET['id'] ?? 0);
        if ($id < 1) json_response(['success' => false, 'message' => 'Invalid product.'], 422);

        $stmt = $pdo->prepare('DELETE FROM products WHERE id=? AND business_id=?');
        $stmt->execute([$id, current_business_id()]);
        json_response(['success' => true]);
    }

    json_response(['success' => false, 'message' => 'Unknown request.'], 404);
} catch (PDOException $e) {
    $message = $e->getCode() === '23000'
        ? 'That category already exists.'
        : 'Database operation failed.';
    json_response(['success' => false, 'message' => $message], 500);
} catch (Throwable $e) {
    json_response(['success' => false, 'message' => $e->getMessage()], 500);
}
?>
