<?php
require_once __DIR__ . '/config/db.php';

if (empty($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit;
}

if (empty($_SESSION['is_platform_owner']) || (int)$_SESSION['is_platform_owner'] !== 1) {
    header('Location: dashboard.php');
    exit;
}

$totalTenants = (int)$pdo->query("SELECT COUNT(*) FROM tenants")->fetchColumn();
$totalUsers   = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalSales   = (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM sales")->fetchColumn();

$tenants = $pdo->query("
    SELECT t.*,
           (SELECT COUNT(*) FROM users u WHERE u.tenant_id = t.tenant_id) AS user_count,
           (SELECT COUNT(*) FROM branches b WHERE b.tenant_id = t.tenant_id) AS branch_count
    FROM tenants t
    ORDER BY t.created_at DESC
")->fetchAll();

$recentJoins = $pdo->query("
    SELECT a.created_at, a.action, t.business_name, t.join_code
    FROM activity_logs a
    JOIN tenants t ON a.tenant_id = t.tenant_id
    WHERE a.action LIKE 'NEW TENANT JOINED%'
    ORDER BY a.created_at DESC
    LIMIT 15
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>BMS v2.0 — Owner Panel</title>
  <style>
    body { font-family: system-ui, sans-serif; background: #0f172a; color: #e2e8f0; margin: 0; padding: 2rem; }
    .top { display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; }
    .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 2rem; }
    .stat, .box { background: #1e293b; border-radius: 12px; padding: 1.25rem; }
    .stat .num { font-size: 1.6rem; font-weight: 700; margin-top: 0.35rem; color: #38bdf8; }
    table { width: 100%; border-collapse: collapse; margin-top: 0.75rem; font-size: 0.9rem; }
    th, td { text-align: left; padding: 0.65rem; border-bottom: 1px solid #334155; }
    .badge { background: #14532d; color: #86efac; padding: 0.2rem 0.5rem; border-radius: 6px; font-size: 0.75rem; }
    a.btn { color: #f87171; text-decoration: none; font-weight: 600; }
    .grid-2 { display: grid; grid-template-columns: 2fr 1fr; gap: 1.5rem; }
    @media (max-width: 850px) { .grid-2 { grid-template-columns: 1fr; } }
  </style>
</head>
<body>
  <div class="top">
    <div>
      <h1 style="margin:0;">BMS v2.0 — Owner Panel</h1>
      <small style="color:#94a3b8;">Signed in as <?= htmlspecialchars($_SESSION['username'] ?? 'Owner') ?></small>
    </div>
    <a class="btn" href="auth/logout.php">Sign Out</a>
  </div>

  <div class="stats">
    <div class="stat"><div>Total Tenants</div><div class="num"><?= $totalTenants ?></div></div>
    <div class="stat"><div>Total Users</div><div class="num"><?= $totalUsers ?></div></div>
    <div class="stat"><div>Platform Sales Volume</div><div class="num"><?= number_format($totalSales, 2) ?></div></div>
  </div>

  <div class="grid-2">
    <div class="box">
      <h2 style="margin-top:0;">Registered Tenants</h2>
      <table>
        <thead>
          <tr>
            <th>Business</th>
            <th>Join Code</th>
            <th>Users</th>
            <th>Branches</th>
            <th>Status</th>
            <th>Joined</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($tenants as $t): ?>
            <tr>
              <td><?= htmlspecialchars($t['business_name']) ?></td>
              <td><code><?= htmlspecialchars($t['join_code'] ?? '') ?></code></td>
              <td><?= (int)$t['user_count'] ?></td>
              <td><?= (int)$t['branch_count'] ?></td>
              <td><span class="badge"><?= htmlspecialchars($t['subscription_status']) ?></span></td>
              <td><?= htmlspecialchars($t['created_at']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="box">
      <h2 style="margin-top:0;">New Tenant Join Feed</h2>
      <?php if (!$recentJoins): ?>
        <p style="color:#94a3b8;">No new tenant join events logged yet.</p>
      <?php else: ?>
        <ul style="padding-left:1.1rem; margin:0;">
          <?php foreach ($recentJoins as $j): ?>
            <li style="margin-bottom:0.8rem;">
              <strong><?= htmlspecialchars($j['action']) ?></strong><br>
              <small style="color:#94a3b8;"><?= htmlspecialchars($j['created_at']) ?></small>
            </li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>
  </div>
</body>
</html>