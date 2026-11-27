<?php
require_once __DIR__ . '/../config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || empty($_POST['credential'])) {
    header('Location: login.php');
    exit;
}

$idToken = $_POST['credential'];

// Verify token via Google tokeninfo endpoint
$verifyUrl = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($idToken);
$response = @file_get_contents($verifyUrl);
$payload = $response ? json_decode($response, true) : null;

if (!$payload || empty($payload['email']) || empty($payload['sub'])) {
    die('Invalid Google token.');
}

$email = $payload['email'];
$googleSub = $payload['sub'];
$name = $payload['name'] ?? explode('@', $email)[0];
$picture = $payload['picture'] ?? null;

// Check if user already exists
$stmt = $pdo->prepare("
    SELECT u.*, r.role_name, t.business_name
    FROM users u
    JOIN roles r ON u.role_id = r.role_id
    JOIN tenants t ON u.tenant_id = t.tenant_id
    WHERE u.email = ? OR u.google_sub = ?
    LIMIT 1
");
$stmt->execute([$email, $googleSub]);
$user = $stmt->fetch();

if (!$user) {
    // First-time Google user: create a new tenant & Owner account automatically
    $pdo->beginTransaction();
    try {
        $bizName = $name . "'s Business";
        $pdo->prepare("INSERT INTO tenants (business_name, business_type) VALUES (?, 'General')")->execute([$bizName]);
        $tenantId = (int)$pdo->lastInsertId();

        $pdo->prepare("INSERT INTO branches (tenant_id, branch_name, location) VALUES (?, 'Main Branch', 'Primary')")->execute([$tenantId]);
        $branchId = (int)$pdo->lastInsertId();

        $ownerRoleId = (int)$pdo->query("SELECT role_id FROM roles WHERE role_name = 'Owner' LIMIT 1")->fetchColumn();

        $username = preg_replace('/[^a-zA-Z0-9_]/', '_', strtolower(explode('@', $email)[0]));
        $insertUser = $pdo->prepare("
            INSERT INTO users (tenant_id, branch_id, role_id, username, email, google_sub, avatar_url, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'active')
        ");
        $insertUser->execute([$tenantId, $branchId, $ownerRoleId, $username, $email, $googleSub, $picture]);
        $userId = (int)$pdo->lastInsertId();

        $pdo->commit();

        $stmt->execute([$email, $googleSub]);
        $user = $stmt->fetch();
    } catch (Exception $e) {
        $pdo->rollBack();
        die('Failed to provision Google account: ' . htmlspecialchars($e->getMessage()));
    }
} else {
    // Link google_sub if user previously signed up with email
    if (empty($user['google_sub'])) {
        $pdo->prepare("UPDATE users SET google_sub = ?, avatar_url = ? WHERE user_id = ?")
            ->execute([$googleSub, $picture, $user['user_id']]);
    }
}

$_SESSION['user_id'] = $user['user_id'];
$_SESSION['tenant_id'] = $user['tenant_id'];
$_SESSION['branch_id'] = $user['branch_id'];
$_SESSION['username'] = $user['username'];
$_SESSION['role_name'] = $user['role_name'];
$_SESSION['business_name'] = $user['business_name'];

$pdo->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?")->execute([$user['user_id']]);
log_activity($pdo, (int)$user['tenant_id'], (int)$user['user_id'], 'Logged in via Google');

header('Location: ../dashboard.php');
exit;