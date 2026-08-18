<?php
require_once __DIR__ . '/../config/platform.php';

if (!empty($_SESSION['platform_admin_id'])) {
    header('Location: index.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM platform_admins WHERE email = ? LIMIT 1');
    $stmt->execute([$email]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin && password_verify($password, $admin['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['platform_admin_id'] = (int)$admin['id'];
        $_SESSION['platform_admin_name'] = $admin['name'];

        $pdo->prepare('UPDATE platform_admins SET last_login_at = NOW() WHERE id = ?')
            ->execute([$admin['id']]);

        header('Location: index.php');
        exit;
    }

    $error = 'Incorrect platform owner credentials.';
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Platform Owner Login</title>
<link rel="stylesheet" href="assets/platform.css">
</head>
<body class="platform-auth">
<div class="auth-card">
  <div class="platform-mark">WS</div>
  <span class="eyebrow">PLATFORM CONTROL</span>
  <h1>Platform Owner</h1>
  <p>Manage businesses, plans and platform activity.</p>
  <?php if ($error): ?><div class="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <form method="post">
    <label>Email<input name="email" type="email" required autocomplete="username"></label>
    <label>Password<input name="password" type="password" required autocomplete="current-password"></label>
    <button class="primary-btn" type="submit">Sign in</button>
  </form>
</div>
</body>
</html>
