<?php
require_once __DIR__ . '/config/db.php';
$businessSlug = 'urban-glow';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
        $error = 'Enter a name, valid email and password of at least 8 characters.';
    } else {
        try {
            $pdo = db();
            $exists = $pdo->prepare('SELECT COUNT(*) FROM admins WHERE email = ?');
            $exists->execute([$email]);

            if ((int)$exists->fetchColumn() > 0) {
                $error = 'An admin with that email already exists.';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare('
                    INSERT INTO admins (business_id, name, email, password_hash)
                    VALUES (?, ?, ?, ?)
                ');
                $biz = $pdo->prepare('SELECT id FROM businesses WHERE slug = ?');
                $biz->execute([$businessSlug]);
                $businessId = (int)$biz->fetchColumn();
                $stmt->execute([$businessId, $name, $email, $hash]);
                $message = 'Admin created. Delete setup_admin.php now, then sign in through /admin/login.php.';
            }
        } catch (Throwable $e) {
            $error = 'Could not create admin. Make sure database.sql has been imported and config/db.php is correct.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Create Store Admin</title>
<link rel="stylesheet" href="admin/admin.css">
</head>
<body class="admin-login-page">
<main class="login-card">
  <div class="admin-logo">UG</div>
  <span class="eyebrow">ONE-TIME SETUP</span>
  <h1>Create admin</h1>
  <p>Use this once after importing the database.</p>
  <?php if ($error): ?><div class="error-box"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if ($message): ?><div class="success-box"><?= htmlspecialchars($message) ?></div><?php endif; ?>
  <form method="post">
    <label>Name<input name="name" required></label>
    <label>Email<input type="email" name="email" required></label>
    <label>Password<input type="password" name="password" minlength="8" required></label>
    <button class="btn btn-dark full" type="submit">Create admin</button>
  </form>
</main>
</body>
</html>
