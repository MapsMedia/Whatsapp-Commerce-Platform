<?php
require_once __DIR__ . '/../config/analytics.php';

header('Content-Type: application/json');

$data = json_decode(file_get_contents('php://input'), true) ?: $_POST;
$businessId = (int)($data['business_id'] ?? 0);
$type = trim((string)($data['event_type'] ?? ''));
$productId = isset($data['product_id']) ? (int)$data['product_id'] : null;

$allowed = ['storefront_view','product_view','add_to_cart','whatsapp_click'];
if (!$businessId || !in_array($type,$allowed,true)) {
    http_response_code(422);
    echo json_encode(['success'=>false,'message'=>'Invalid analytics event.']);
    exit;
}

$session = substr(preg_replace('/[^a-zA-Z0-9_-]/','',(string)($data['session_key'] ?? '')),0,100) ?: null;
analytics_event($businessId,$type,$session,$productId,null,null,['source'=>'storefront']);

echo json_encode(['success'=>true]);
