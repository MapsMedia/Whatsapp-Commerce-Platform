<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/entitlements.php';

function analytics_allowed(int $businessId): bool {
    return plan_has_feature($businessId, 'analytics');
}

function analytics_event(
    int $businessId,
    string $eventType,
    ?string $sessionKey = null,
    ?int $productId = null,
    ?int $orderId = null,
    ?float $amount = null,
    ?array $metadata = null
): bool {
    global $pdo;

    if (!analytics_allowed($businessId)) return false;

    $stmt = $pdo->prepare(
        "INSERT INTO store_analytics_events
        (business_id,event_type,session_key,product_id,order_id,amount,metadata)
        VALUES (?,?,?,?,?,?,?)"
    );
    return $stmt->execute([
        $businessId,
        $eventType,
        $sessionKey,
        $productId,
        $orderId,
        $amount,
        $metadata ? json_encode($metadata) : null
    ]);
}

function analytics_require_access(int $businessId): void {
    require_plan_feature($businessId, 'analytics');
}
