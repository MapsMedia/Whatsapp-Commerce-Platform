<?php
require_once __DIR__ . '/../config/analytics.php';

header('Content-Type: application/json');

$businessId = (int)($_GET['business_id'] ?? 0);
$days = max(7, min(90, (int)($_GET['days'] ?? 30)));

if (!$businessId) {
    http_response_code(422);
    echo json_encode(['success'=>false,'message'=>'business_id required']);
    exit;
}

analytics_require_access($businessId);

$start = date('Y-m-d 00:00:00', strtotime('-'.($days-1).' days'));

$stmt = $pdo->prepare(
    "SELECT
        COUNT(CASE WHEN event_type='storefront_view' THEN 1 END) AS storefront_views,
        COUNT(CASE WHEN event_type='product_view' THEN 1 END) AS product_views,
        COUNT(CASE WHEN event_type='add_to_cart' THEN 1 END) AS add_to_cart,
        COUNT(CASE WHEN event_type='whatsapp_click' THEN 1 END) AS whatsapp_clicks,
        COUNT(DISTINCT CASE WHEN event_type='storefront_view' THEN session_key END) AS unique_visitors
     FROM store_analytics_events
     WHERE business_id=? AND created_at>=?"
);
$stmt->execute([$businessId,$start]);
$traffic = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare(
    "SELECT
        COUNT(*) AS orders_count,
        COALESCE(SUM(total),0) AS revenue,
        COALESCE(SUM(
            CASE WHEN status <> 'cancelled' THEN 1 ELSE 0 END
        ),0) AS completed_orders
     FROM orders
     WHERE business_id=? AND created_at>=?"
);
$stmt->execute([$businessId,$start]);
$orders = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(oi.quantity),0)
     FROM order_items oi
     JOIN orders o ON o.id=oi.order_id
     WHERE o.business_id=? AND o.created_at>=? AND o.status<>'cancelled'"
);
$stmt->execute([$businessId,$start]);
$productsSold = (int)$stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT DATE(created_at) AS metric_date,
            COUNT(CASE WHEN event_type='storefront_view' THEN 1 END) AS views,
            COUNT(CASE WHEN event_type='product_view' THEN 1 END) AS product_views,
            COUNT(CASE WHEN event_type='whatsapp_click' THEN 1 END) AS whatsapp_clicks
     FROM store_analytics_events
     WHERE business_id=? AND created_at>=?
     GROUP BY DATE(created_at)
     ORDER BY metric_date ASC"
);
$stmt->execute([$businessId,$start]);
$series = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare(
    "SELECT p.id,p.name,
            COALESCE(SUM(oi.quantity),0) AS units_sold,
            COALESCE(SUM(oi.quantity * oi.price),0) AS sales_value
     FROM order_items oi
     JOIN orders o ON o.id=oi.order_id
     JOIN products p ON p.id=oi.product_id
     WHERE o.business_id=? AND o.created_at>=? AND o.status<>'cancelled'
     GROUP BY p.id,p.name
     ORDER BY units_sold DESC
     LIMIT 5"
);
$stmt->execute([$businessId,$start]);
$topProducts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$revenue = (float)($orders['revenue'] ?? 0);
$completed = (int)($orders['completed_orders'] ?? 0);

echo json_encode([
    'success'=>true,
    'period'=>['days'=>$days,'start'=>$start],
    'traffic'=>[
        'storefront_views'=>(int)$traffic['storefront_views'],
        'product_views'=>(int)$traffic['product_views'],
        'unique_visitors'=>(int)$traffic['unique_visitors'],
        'add_to_cart'=>(int)$traffic['add_to_cart'],
        'whatsapp_clicks'=>(int)$traffic['whatsapp_clicks']
    ],
    'sales'=>[
        'orders'=>(int)$orders['orders_count'],
        'completed_orders'=>$completed,
        'products_sold'=>$productsSold,
        'revenue'=>$revenue,
        'average_order'=>$completed ? round($revenue/$completed,2) : 0
    ],
    'series'=>$series,
    'top_products'=>$topProducts
]);
