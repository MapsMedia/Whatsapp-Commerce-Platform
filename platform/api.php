<?php
require_once __DIR__ . '/../config/platform.php';

platform_admin_json_required();

$action = $_GET['action'] ?? 'overview';
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

function platform_business_by_id(int $id): ?array {
    global $pdo;
    $stmt = $pdo->prepare('SELECT * FROM businesses WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    return $row ?: null;
}

if ($action === 'overview' && $method === 'GET') {
    $stats = [
        'businesses' => (int)$pdo->query("SELECT COUNT(*) FROM businesses")->fetchColumn(),
        'active' => (int)$pdo->query("SELECT COUNT(*) FROM businesses WHERE status = 'active'")->fetchColumn(),
        'suspended' => (int)$pdo->query("SELECT COUNT(*) FROM businesses WHERE status = 'suspended'")->fetchColumn(),
        'orders' => (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn(),
        'orders_today' => (int)$pdo->query("SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()")->fetchColumn(),
        'gmv' => (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM orders WHERE status <> 'cancelled'")->fetchColumn(),
        'subscription_value' => (float)$pdo->query(
            "SELECT COALESCE(SUM(sp.monthly_price),0)
             FROM business_subscriptions bs
             JOIN subscription_plans sp ON sp.id = bs.plan_id
             WHERE bs.status IN ('active','trial','past_due')"
        )->fetchColumn()
    ];

    $plans = [];
    foreach (['free','pro','premium'] as $plan) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM businesses WHERE plan = ?");
        $stmt->execute([$plan]);
        $plans[$plan] = (int)$stmt->fetchColumn();
    }

    json_response(['success' => true, 'stats' => $stats, 'plans' => $plans]);
}

if ($action === 'businesses' && $method === 'GET') {
    $q = trim($_GET['q'] ?? '');
    $status = $_GET['status'] ?? '';
    $plan = $_GET['plan'] ?? '';

    $where = [];
    $params = [];

    if ($q !== '') {
        $where[] = '(name LIKE ? OR slug LIKE ? OR owner_email LIKE ?)';
        $like = '%' . $q . '%';
        array_push($params, $like, $like, $like);
    }
    if (in_array($status, ['active','suspended'], true)) {
        $where[] = 'status = ?';
        $params[] = $status;
    }
    if (in_array($plan, ['free','pro','premium'], true)) {
        $where[] = 'plan = ?';
        $params[] = $plan;
    }

    $sql = "SELECT id, name, slug, owner_email, whatsapp, status, plan, created_at, last_active_at
            FROM businesses";
    if ($where) $sql .= ' WHERE ' . implode(' AND ', $where);
    $sql .= ' ORDER BY created_at DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    json_response(['success' => true, 'businesses' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === 'business' && $method === 'GET') {
    $id = (int)($_GET['id'] ?? 0);
    $business = platform_business_by_id($id);
    if (!$business) json_response(['success' => false, 'message' => 'Business not found.'], 404);

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE business_id = ?");
    $stmt->execute([$id]);
    $business['product_count'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM orders WHERE business_id = ?");
    $stmt->execute([$id]);
    $business['order_count'] = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM orders WHERE business_id = ? AND status <> 'cancelled'");
    $stmt->execute([$id]);
    $business['gmv'] = (float)$stmt->fetchColumn();

    json_response(['success' => true, 'business' => $business]);
}

if ($action === 'business_status' && $method === 'POST') {
    $data = request_json();
    $id = (int)($data['business_id'] ?? 0);
    $status = $data['status'] ?? '';

    if (!in_array($status, ['active','suspended'], true)) {
        json_response(['success' => false, 'message' => 'Invalid business status.'], 422);
    }

    $business = platform_business_by_id($id);
    if (!$business) json_response(['success' => false, 'message' => 'Business not found.'], 404);

    $stmt = $pdo->prepare('UPDATE businesses SET status = ? WHERE id = ?');
    $stmt->execute([$status, $id]);

    platform_log(
        $status === 'active' ? 'business_activated' : 'business_suspended',
        $id,
        $business['name']
    );

    json_response(['success' => true]);
}

if ($action === 'business_plan' && $method === 'POST') {
    $data = request_json();
    $id = (int)($data['business_id'] ?? 0);
    $plan = $data['plan'] ?? '';

    if (!in_array($plan, ['free','pro','premium'], true)) {
        json_response(['success' => false, 'message' => 'Invalid plan.'], 422);
    }

    $business = platform_business_by_id($id);
    if (!$business) json_response(['success' => false, 'message' => 'Business not found.'], 404);

    $stmt = $pdo->prepare('UPDATE businesses SET plan = ? WHERE id = ?');
    $stmt->execute([$plan, $id]);

    platform_log('business_plan_changed', $id, $business['name'] . ' -> ' . $plan);

    json_response(['success' => true]);
}

if ($action === 'activity' && $method === 'GET') {
    $limit = min(max((int)($_GET['limit'] ?? 20), 1), 100);
    $stmt = $pdo->prepare(
        'SELECT pa.id, pa.action, pa.business_id, pa.details, pa.created_at,
                b.name AS business_name
         FROM platform_activity pa
         LEFT JOIN businesses b ON b.id = pa.business_id
         ORDER BY pa.created_at DESC LIMIT ' . $limit
    );
    $stmt->execute();
    json_response(['success' => true, 'activity' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}


if ($action === 'plans' && $method === 'GET') {
    $stmt = $pdo->query("SELECT * FROM subscription_plans WHERE active = 1 ORDER BY monthly_price ASC");
    json_response(['success' => true, 'plans' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
}

if ($action === 'subscription' && $method === 'GET') {
    $businessId = (int)($_GET['business_id'] ?? 0);
    $stmt = $pdo->prepare(
        "SELECT bs.*, sp.plan_key, sp.name AS plan_name, sp.monthly_price
         FROM business_subscriptions bs
         JOIN subscription_plans sp ON sp.id = bs.plan_id
         WHERE bs.business_id = ?
         ORDER BY bs.id DESC LIMIT 1"
    );
    $stmt->execute([$businessId]);
    $sub = $stmt->fetch(PDO::FETCH_ASSOC);
    json_response(['success' => true, 'subscription' => $sub ?: null]);
}

if ($action === 'assign_plan' && $method === 'POST') {
    $data = request_json();
    $businessId = (int)($data['business_id'] ?? 0);
    $planKey = $data['plan'] ?? '';

    $business = platform_business_by_id($businessId);
    $plan = get_plan_by_key($planKey);

    if (!$business) json_response(['success' => false, 'message' => 'Business not found.'], 404);
    if (!$plan) json_response(['success' => false, 'message' => 'Plan not found.'], 422);

    $pdo->beginTransaction();
    try {
        $pdo->prepare(
            "UPDATE business_subscriptions SET status = 'cancelled', cancelled_at = NOW()
             WHERE business_id = ? AND status IN ('active','trial','past_due')"
        )->execute([$businessId]);

        $pdo->prepare(
            "INSERT INTO business_subscriptions
             (business_id, plan_id, status, started_at, renews_at, assigned_by, notes)
             VALUES (?, ?, 'active', NOW(), DATE_ADD(NOW(), INTERVAL 30 DAY), ?, ?)"
        )->execute([
            $businessId,
            $plan['id'],
            $_SESSION['platform_admin_id'] ?? null,
            'Assigned manually by platform owner; payment gateway not connected.'
        ]);

        $pdo->prepare("UPDATE businesses SET plan = ? WHERE id = ?")
            ->execute([$planKey, $businessId]);

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        json_response(['success' => false, 'message' => 'Could not assign plan.'], 500);
    }

    platform_log('subscription_plan_assigned', $businessId, $business['name'] . ' -> ' . $planKey);
    json_response(['success' => true]);
}


if ($action === 'entitlements' && $method === 'GET') {
    $businessId = (int)($_GET['business_id'] ?? 0);
    $business = platform_business_by_id($businessId);
    if (!$business) json_response(['success'=>false,'message'=>'Business not found.'],404);

    $plan = business_plan_limits($businessId);

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM products WHERE business_id = ?");
    $stmt->execute([$businessId]);
    $productCount = (int)$stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE business_id = ?");
    $stmt->execute([$businessId]);
    $categoryCount = (int)$stmt->fetchColumn();

    json_response([
        'success'=>true,
        'plan'=>$plan,
        'usage'=>[
            'products'=>$productCount,
            'categories'=>$categoryCount
        ]
    ]);
}


if ($action === 'analytics_overview' && $method === 'GET') {
    $days = max(7, min(90, (int)($_GET['days'] ?? 30)));
    $start = date('Y-m-d 00:00:00', strtotime('-'.($days-1).' days'));

    $stmt = $pdo->prepare(
        "SELECT
            COUNT(CASE WHEN event_type='storefront_view' THEN 1 END) AS views,
            COUNT(DISTINCT session_key) AS visitors,
            COUNT(CASE WHEN event_type='whatsapp_click' THEN 1 END) AS whatsapp_clicks
         FROM store_analytics_events
         WHERE created_at >= ?"
    );
    $stmt->execute([$start]);
    $traffic = $stmt->fetch(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare(
        "SELECT COALESCE(SUM(total),0) AS revenue,
                COUNT(*) AS orders
         FROM orders
         WHERE created_at>=? AND status<>'cancelled'"
    );
    $stmt->execute([$start]);
    $sales = $stmt->fetch(PDO::FETCH_ASSOC);

    json_response([
        'success'=>true,
        'period'=>['days'=>$days,'start'=>$start],
        'traffic'=>$traffic,
        'sales'=>$sales
    ]);
}

json_response(['success' => false, 'message' => 'Unknown platform action.'], 404);
