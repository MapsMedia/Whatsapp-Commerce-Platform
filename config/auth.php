<?php
session_start();

function require_admin(): void {
    if (empty($_SESSION['admin_id'])) {
        header('Location: login.php');
        exit;
    }
}

function admin_logged_in(): bool {
    return !empty($_SESSION['admin_id']) && !empty($_SESSION['business_id']);
}

function current_business_id(): int {
    return (int)($_SESSION['business_id'] ?? 0);
}
?>
