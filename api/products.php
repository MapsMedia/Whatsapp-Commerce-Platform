<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/helpers.php';

try {
    $pdo = db();
    $slug = trim($_GET['store'] ?? '');
    if ($slug === '') $slug = 'urban-glow';

    $business = $pdo->prepare('
        SELECT id, name, tagline, logo, whatsapp, location, hours,
               delivery_enabled, delivery_note,
               hero_title, hero_text, hero_image,
               primary_color, secondary_color,
               show_hero, show_categories, show_contact,
               instagram, facebook, tiktok
        FROM businesses WHERE slug = ?
    ');
    $business->execute([$slug]);
    $business = $business->fetch();

    if (!$business) {
        json_response(['success' => false, 'message' => 'Business not found.'], 404);
    }

    $stmt = $pdo->prepare('
        SELECT p.id, p.name, p.description, p.price, p.image, p.tag,
               p.is_available, c.name AS category
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        WHERE p.business_id = ? AND p.is_available = 1
        ORDER BY p.created_at DESC, p.id DESC
    ');
    $stmt->execute([(int)$business['id']]);

    json_response([
        'success' => true,
        'store' => $business,
        'products' => $stmt->fetchAll()
    ]);
} catch (Throwable $e) {
    json_response(['success' => false, 'message' => 'Could not load store data.'], 500);
}
?>
