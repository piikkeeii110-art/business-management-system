<?php
require_once __DIR__ . '/../config/db.php';

$error = '';

// Replace with your real Google Cloud OAuth Client ID
$googleClientId = 'YOUR_GOOGLE_CLIENT_ID.apps.googleusercontent.com';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['email'], $_POST['password'])) {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("
        SELECT u.*, r.role_name, t.business_name
        FROM users u
        JOIN roles r ON u.role_id = r.role_id
        JOIN tenants t ON u.tenant_id = t.tenant_id
        WHERE u.email = ? AND u.status = 'active'
        LIMIT 1
    ");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if ($user && $user['password_hash'] && password_verify($password, $user['password_hash'])) {
        $_SESSION['user_id'] = $user['user_id'];
        $_SESSION['tenant_id'] = $user['tenant_id'];
        $_SESSION['branch_id'] = $user['branch_id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role_name'] = $user['role_name'];
        $_SESSION['business_name'] = $user['business_name'];

        $pdo->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?")->execute([$user['user_id']]);
        log_activity($pdo, (int)$user['tenant_id'], (int)$user['user_id'], 'Logged in via email/password');

        header('Location: ../dashboard.php');
        exit;
    } else {
        $error = 'Invalid email or password.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>BMS v2.0 — Sign In</title>
  <script src="https://accounts.google.com/gsi/client" async defer></script>
  <style>
    body { font-family: system-ui, sans-serif; background: #0f172a; color: #e2e8f0; display: grid; place-items: center; min-height: 100vh; margin: 0; }
    .card { background: #1e293b; padding: 2rem; border-radius: 12px; width: 100%; max-width: 380px; box-shadow: 0 12px 30px rgba(0,0,0,.35); }
    h1 { margin: 0 0 0.25rem; font-size: 1.4rem; }
    p.sub { margin: 0 0 1.5rem; color: #94a3b8; font-size: 0.9rem; }
    label { display: block; font-size: 0.85rem; margin-bottom: 0.35rem; color: #cbd5e1; }
    input { width: 100%; box-sizing: border-box; padding: 0.65rem 0.75rem; border-radius: 8px; border: 1px solid #334155; background: #0f172a; color: #fff; margin-bottom: 1rem; }
    button { width: 100%; padding: 0.7rem; border: none; border-radius: 8px; background: #2563eb; color: #fff; font-weight: 600; cursor: pointer; }
    button:hover { background: #1d4ed8; }
    .divider { text-align: center; margin: 1.25rem 0; color: #64748b; font-size: 0.8rem; }
    .error { background: #7f1d1d; color: #fecaca; padding: 0.6rem 0.75rem; border-radius: 8px; margin-bottom: 1rem; font-size: 0.85rem; }
    .google-box { display: flex; justify-content: center; }
  </style>
</head>
<body>
  <div class="card">
    <h1>BMS v2.0</h1>
    <p class="sub">Multi-Tenant Business Management System</p>

    <?php if ($error): ?>
      <div class="error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST">
      <label for="email">Email Address</label>
      <input type="email" id="email" name="email" required placeholder="you@business.com" />

      <label for="password">Password</label>
      <input type="password" id="password" name="password" required placeholder="••••••••" />

      <button type="submit">Sign In</button>
    </form>

    <div class="divider">OR CONTINUE WITH</div>

    <div class="google-box">
      <div id="g_id_onload"
           data-client_id="<?= htmlspecialchars($googleClientId) ?>"
           data-login_uri="http://localhost/bms_v2/auth/google_callback.php"
           data-auto_prompt="false">
      </div>
      <div class="g_id_signin" data-type="standard" data-size="large" data-theme="outline" data-text="signin_with" data-shape="rectangular"></div>
    </div>
  </div>
</body>
</html>