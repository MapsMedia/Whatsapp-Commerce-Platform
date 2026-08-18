<?php
require_once __DIR__ . '/../config/platform.php';

$message = '';
$error = '';

$count = (int)$pdo->query("SELECT COUNT(*) FROM platform_admins")->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $count === 0) {
    $name = trim($_POST['name'] ?? 'Platform Owner');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Enter a valid email.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters.';
    } else {
        $stmt = $pdo->prepare(
            'INSERT INTO platform_admins (email, password_hash, name) VALUES (?, ?, ?)'
        );
        $stmt->execute([$email, password_hash($password, PASSWORD_DEFAULT), $name]);
        $message = 'Platform owner created. Delete setup.php now, then sign in.';
        $count = 1;
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Platform Setup</title>
<link rel="stylesheet" href="assets/platform.css">
</head>
<body class="platform-auth">
<div class="auth-card">
  <div class="platform-mark">WS</div>
  <span class="eyebrow">ONE-TIME SETUP</span>
  <h1>Create platform owner</h1>
  <?php if ($message): ?><div class="success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
  <?php if ($error): ?><div class="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if ($count === 0): ?>
  <form method="post">
    <label>Name<input name="name" required value="Platform Owner"></label>
    <label>Email<input name="email" type="email" required></label>
    <label>Password<input name="password" type="password" required minlength="8"></label>
    <button class="primary-btn" type="submit">Create owner</button>
  </form>
  <?php else: ?>
    <a class="primary-btn link-btn" href="login.php">Go to platform login</a>
  <?php endif; ?>
</div>
</body>
</html>
