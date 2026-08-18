<?php
require_once __DIR__ . '/db.php';

function get_plan_by_key(string $key): ?array {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM subscription_plans WHERE plan_key = ? AND active = 1 LIMIT 1");
    $stmt->execute([$key]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function get_business_subscription(int $businessId): ?array {
    global $pdo;
    $stmt = $pdo->prepare(
        "SELECT bs.*, sp.plan_key, sp.name AS plan_name, sp.description,
                sp.monthly_price, sp.max_products, sp.max_categories,
                sp.analytics_enabled, sp.custom_branding_enabled,
                sp.advanced_store_builder_enabled, sp.priority_support_enabled
         FROM business_subscriptions bs
         JOIN subscription_plans sp ON sp.id = bs.plan_id
         WHERE bs.business_id = ? AND bs.status IN ('active','trial','past_due')
         ORDER BY bs.id DESC LIMIT 1"
    );
    $stmt->execute([$businessId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

function ensure_business_subscription(int $businessId, string $planKey = 'free'): ?array {
    global $pdo;
    $current = get_business_subscription($businessId);
    if ($current) return $current;

    $plan = get_plan_by_key($planKey) ?: get_plan_by_key('free');
    if (!$plan) return null;

    $stmt = $pdo->prepare(
        "INSERT INTO business_subscriptions
         (business_id, plan_id, status, started_at, renews_at)
         VALUES (?, ?, 'active', NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY))"
    );
    $stmt->execute([$businessId, $plan['id']]);

    return get_business_subscription($businessId);
}

function business_plan_limits(int $businessId): array {
    $sub = ensure_business_subscription($businessId);
    return $sub ?: [
        'plan_key' => 'free',
        'max_products' => 25,
        'max_categories' => 5,
        'analytics_enabled' => 0,
        'custom_branding_enabled' => 0,
        'advanced_store_builder_enabled' => 0,
        'priority_support_enabled' => 0
    ];
}
