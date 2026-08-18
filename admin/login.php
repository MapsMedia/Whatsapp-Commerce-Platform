<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/auth.php';

if (admin_logged_in()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    try {
        $stmt = db()->prepare('
            SELECT id, business_id, name, email, password_hash
            FROM admins WHERE email = ? LIMIT 1
        ');
        $stmt->execute([$email]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['business_id'] = $admin['business_id'];
            $_SESSION['admin_name'] = $admin['name'];
            header('Location: index.php');
            exit;
        }

        $error = 'Incorrect email or password.';
    } catch (Throwable $e) {
        $error = 'Database connection failed. Check config/db.php and your MySQL database.';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Store Admin Login</title>
<link rel="stylesheet" href="admin.css">
</head>
<body class="admin-login-page">
<main class="login-card">
  <div class="admin-logo">UG</div>
  <span class="eyebrow">STORE ADMIN</span>
  <h1>Welcome back</h1>
  <p>Manage your products and store settings.</p>
  <?php if ($error): ?><div class="error-box"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <form method="post">
    <label>Email<input type="email" name="email" required autocomplete="email"></label>
    <label>Password<input type="password" name="password" required autocomplete="current-password"></label>
    <button class="btn btn-dark full" type="submit">Sign in</button>
  </form>
  <a class="back-link" href="../onboarding.php">Create a new store</a><a class="back-link" href="../index.html">← View demo store</a>
</main>
</body>
</html>
