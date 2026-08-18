<?php
require_once __DIR__ . '/config/db.php';

$message = '';
$error = '';

function slugify(string $value): string {
    $value = strtolower(trim($value));
    $value = preg_replace('/[^a-z0-9]+/', '-', $value);
    $value = trim($value, '-');
    return substr($value ?: 'store', 0, 70);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $businessName = trim($_POST['business_name'] ?? '');
    $adminName = trim($_POST['admin_name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $whatsapp = preg_replace('/\D+/', '', $_POST['whatsapp'] ?? '');
    $slug = slugify($_POST['slug'] ?? $businessName);

    if ($businessName === '' || $adminName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8 || $whatsapp === '') {
        $error = 'Please complete all required fields. Password must be at least 8 characters.';
    } elseif (!preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug)) {
        $error = 'Store link can only contain lowercase letters, numbers and hyphens.';
    } else {
        try {
            $pdo = db();
            $check = $pdo->prepare('SELECT COUNT(*) FROM businesses WHERE slug = ?');
            $check->execute([$slug]);
            if ((int)$check->fetchColumn() > 0) {
                $error = 'That store link is already taken. Choose another one.';
            } else {
                $check = $pdo->prepare('SELECT COUNT(*) FROM admins WHERE email = ?');
                $check->execute([$email]);
                if ((int)$check->fetchColumn() > 0) {
                    $error = 'That email is already registered. Please use another email.';
                } else {
                    $pdo->beginTransaction();
                    $stmt = $pdo->prepare('INSERT INTO businesses (name, slug, tagline, whatsapp) VALUES (?, ?, ?, ?)');
                    $stmt->execute([$businessName, $slug, 'Your online store', $whatsapp]);
                    $businessId = (int)$pdo->lastInsertId();

                    $categories = ['Featured', 'New Arrivals', 'Popular'];
                    $catStmt = $pdo->prepare('INSERT INTO categories (business_id, name) VALUES (?, ?)');
                    foreach ($categories as $category) $catStmt->execute([$businessId, $category]);

                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $admin = $pdo->prepare('INSERT INTO admins (business_id, name, email, password_hash) VALUES (?, ?, ?, ?)');
                    $admin->execute([$businessId, $adminName, $email, $hash]);
                    $pdo->commit();

                    $message = 'Store created successfully. You can now sign in to your dashboard.';
                }
            }
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
            $error = 'Could not create the store. Check that V1.5 database.sql has been imported.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Create your store</title><link rel="stylesheet" href="admin/admin.css">
</head>
<body class="admin-login-page">
<main class="login-card onboarding-card">
  <div class="admin-logo">WS</div><span class="eyebrow">VERSION 1.5 · STORE BUILDER</span>
  <h1>Create your store</h1><p>Set up a separate storefront, admin account and unique public store link.</p>
  <?php if ($error): ?><div class="error-box"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <?php if ($message): ?><div class="success-box"><?= htmlspecialchars($message) ?></div><a class="btn btn-dark full" href="admin/login.php">Go to admin login</a><?php else: ?>
  <form method="post" class="onboarding-form">
    <div class="onboarding-block"><span class="eyebrow">BUSINESS</span>
      <label>Business name<input name="business_name" required placeholder="e.g. Glow Beauty"></label>
      <label>Store link<input name="slug" placeholder="glow-beauty"><small>Your public link will look like <b>index.html?store=glow-beauty</b></small></label>
      <label>WhatsApp number<input name="whatsapp" required placeholder="27821234567"></label>
    </div>
    <div class="onboarding-block"><span class="eyebrow">OWNER ACCOUNT</span>
      <label>Your name<input name="admin_name" required></label>
      <label>Email<input type="email" name="email" required></label>
      <label>Password<input type="password" name="password" minlength="8" required></label>
    </div>
    <button class="btn btn-dark full" type="submit">Create store</button>
  </form>
  <?php endif; ?>
  <a class="back-link" href="index.html">← View demo store</a>
</main>
</body></html>
