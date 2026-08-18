<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/subscriptions.php';

/*
 * V1.7 read-only subscription endpoint.
 * Wire business authentication from your existing admin session before
 * exposing this endpoint in production.
 */
$businessId = (int)($_GET['business_id'] ?? 0);
if (!$businessId) {
    http_response_code(422);
    header('Content-Type: application/json');
    echo json_encode(['success'=>false,'message'=>'business_id required']);
    exit;
}
header('Content-Type: application/json');
echo json_encode(['success'=>true,'subscription'=>ensure_business_subscription($businessId)]);
