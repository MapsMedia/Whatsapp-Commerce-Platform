<?php
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/helpers.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function platform_admin_required(): void {
    if (empty($_SESSION['platform_admin_id'])) {
        header('Location: login.php');
        exit;
    }
}

function platform_admin_json_required(): void {
    if (empty($_SESSION['platform_admin_id'])) {
        json_response(['success' => false, 'message' => 'Platform admin authentication required.'], 401);
    }
}

function platform_log(string $action, ?int $businessId = null, string $details = ''): void {
    global $pdo;
    $stmt = $pdo->prepare(
        'INSERT INTO platform_activity (platform_admin_id, action, business_id, details)
         VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([
        $_SESSION['platform_admin_id'] ?? null,
        $action,
        $businessId,
        mb_substr($details, 0, 500)
    ]);
}
