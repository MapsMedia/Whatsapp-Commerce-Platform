<?php
require_once __DIR__ . '/subscriptions.php';

function plan_has_feature(int $businessId, string $feature): bool {
    $plan = business_plan_limits($businessId);
    $map = [
        'analytics' => 'analytics_enabled',
        'custom_branding' => 'custom_branding_enabled',
        'advanced_store_builder' => 'advanced_store_builder_enabled',
        'priority_support' => 'priority_support_enabled'
    ];
    return !empty($plan[$map[$feature] ?? $feature]);
}

function enforce_product_limit(int $businessId): void {
    global $pdo;
    $plan = business_plan_limits($businessId);
    $max = $plan['max_products'] ?? null;
    if ($max === null) return;

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE business_id = ?");
    $stmt->execute([$businessId]);
    $count = (int)$stmt->fetchColumn();

    if ($count >= (int)$max) {
        json_response([
            'success' => false,
            'code' => 'PLAN_LIMIT',
            'feature' => 'products',
            'message' => 'Your ' . ($plan['plan_key'] ?? 'Free') . ' plan has reached its product limit.',
            'limit' => (int)$max,
            'current' => $count
        ], 403);
    }
}

function enforce_category_limit(int $businessId): void {
    global $pdo;
    $plan = business_plan_limits($businessId);
    $max = $plan['max_categories'] ?? null;
    if ($max === null) return;

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE business_id = ?");
    $stmt->execute([$businessId]);
    $count = (int)$stmt->fetchColumn();

    if ($count >= (int)$max) {
        json_response([
            'success' => false,
            'code' => 'PLAN_LIMIT',
            'feature' => 'categories',
            'message' => 'Your ' . ($plan['plan_key'] ?? 'Free') . ' plan has reached its category limit.',
            'limit' => (int)$max,
            'current' => $count
        ], 403);
    }
}

function require_plan_feature(int $businessId, string $feature): void {
    if (!plan_has_feature($businessId, $feature)) {
        $names = [
            'analytics' => 'Analytics',
            'custom_branding' => 'Custom Branding',
            'advanced_store_builder' => 'Advanced Store Builder',
            'priority_support' => 'Priority Support'
        ];
        json_response([
            'success' => false,
            'code' => 'FEATURE_LOCKED',
            'feature' => $feature,
            'message' => ($names[$feature] ?? 'This feature') . ' is not included in your current plan.'
        ], 403);
    }
}
