<?php
require_once __DIR__ . '/../config/subscriptions.php';
require_once __DIR__ . '/../config/entitlements.php';

header('Content-Type: application/json');

$businessId = (int)($_GET['business_id'] ?? 0);
if (!$businessId) {
    http_response_code(422);
    echo json_encode(['success'=>false,'message'=>'business_id required']);
    exit;
}

$subscription = ensure_business_subscription($businessId);
$plan = business_plan_limits($businessId);

echo json_encode([
    'success' => true,
    'subscription' => $subscription,
    'entitlements' => [
        'max_products' => $plan['max_products'],
        'max_categories' => $plan['max_categories'],
        'analytics' => !empty($plan['analytics_enabled']),
        'custom_branding' => !empty($plan['custom_branding_enabled']),
        'advanced_store_builder' => !empty($plan['advanced_store_builder_enabled']),
        'priority_support' => !empty($plan['priority_support_enabled'])
    ]
]);
