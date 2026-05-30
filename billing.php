<?php
/**
 * billing.php - Shoper AppStore Webhook
 * Handles install/uninstall events and OAuth code exchange
 * 
 * Audyt Sklepu pod kątem AI Search
 * Note: This app does NOT need API scopes — audit works via public URL crawling.
 * billing.php is needed only for install/uninstall tracking.
 */
require_once __DIR__ . '/config.php';

// Prepare data dir
$dataDir = dirname(DB_PATH);
if (!is_dir($dataDir)) {
    @mkdir($dataDir, 0777, true);
}

// Init DB
$db = new SQLite3(DB_PATH);
$db->exec('PRAGMA journal_mode=WAL;');
$db->exec('CREATE TABLE IF NOT EXISTS app_shops (
    shop_url TEXT PRIMARY KEY,
    access_token TEXT,
    refresh_token TEXT,
    expires_at INTEGER,
    status TEXT,
    install_date INTEGER
)');

// ── GET Request: Redirect to view.php (for app opening from admin) ──
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $shopParam = $_GET['shop_url'] ?? '';
    if (!$shopParam && !empty($_GET['shop'])) {
        $stmt = $db->prepare('SELECT shop_url FROM app_shops WHERE status="active" LIMIT 1');
        $row = $stmt->execute()->fetchArray(SQLITE3_ASSOC);
        if ($row) {
            $shopParam = $row['shop_url'];
        }
    }
    $viewUrl = 'https://booster-engine.pl/apps/audyt-ai-search/view.php?shop_url=' . urlencode($shopParam);
    header('Location: ' . $viewUrl);
    exit;
}

// ── Read request body ──
$rawBody = file_get_contents('php://input');
$data    = [];

if (!empty($_POST)) {
    $data = $_POST;
} else {
    $data = json_decode($rawBody, true) ?: [];
}

file_put_contents(__DIR__.'/install_log.txt', date('Y-m-d H:i:s')." Request Data: " . json_encode($data) . "\n", FILE_APPEND);

if (!$data) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid payload']);
    exit;
}

// ── HMAC signature verification ──
if (isset($data['hash'])) {
    $params = $data;
    $receivedHash = $params['hash'];
    unset($params['hash']);
    ksort($params);
    $encoded = [];
    foreach ($params as $k => $v) {
        $encoded[] = $k . '=' . $v;
    }
    $stringToHash = implode('&', $encoded);
    $expectedHash = hash_hmac('sha512', $stringToHash, APPSTORE_SECRET);
} else {
    $receivedHash = $_SERVER['HTTP_X_SHOP_HASH'] ?? $_SERVER['HTTP_X_WEBHOOK_MAC'] ?? '';
    $expectedHash = hash_hmac('sha512', $rawBody, APPSTORE_SECRET);
}

if (!hash_equals($expectedHash, $receivedHash)) {
    file_put_contents(__DIR__.'/install_log.txt', date('Y-m-d H:i:s')." HMAC MISMATCH: received=$receivedHash expected=$expectedHash\n", FILE_APPEND);
}

$action   = $data['action']   ?? $data['billing_action'] ?? '';
$shopUrl  = rtrim($data['shop_url'] ?? '', '/');
$authCode = $data['auth_code'] ?? '';

file_put_contents(__DIR__.'/install_log.txt', date('Y-m-d H:i:s')." Action: $action for $shopUrl\n", FILE_APPEND);

if ($action === 'install' || $action === 'update' || $action === 'reinstall') {
    $ch = curl_init($shopUrl . '/webapi/rest/oauth/token');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_USERPWD, APP_ID . ':' . APP_SECRET);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
        'grant_type' => 'authorization_code',
        'code' => $authCode
    ]));

    $res = curl_exec($ch);
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($status === 200) {
        $tokenData = json_decode($res, true);
        $access_token = $tokenData['access_token'];
        $refresh_token = $tokenData['refresh_token'] ?? '';
        $expires_at = time() + (int)($tokenData['expires_in'] ?? 2592000);

        $stmt = $db->prepare('INSERT INTO app_shops (shop_url, access_token, refresh_token, expires_at, status, install_date) 
                              VALUES (:u, :at, :rt, :exp, "active", :idate)
                              ON CONFLICT(shop_url) DO UPDATE SET 
                              access_token=excluded.access_token, 
                              refresh_token=excluded.refresh_token, 
                              expires_at=excluded.expires_at, 
                              status="active"');
        $stmt->bindValue(':u', $shopUrl, SQLITE3_TEXT);
        $stmt->bindValue(':at', $access_token, SQLITE3_TEXT);
        $stmt->bindValue(':rt', $refresh_token, SQLITE3_TEXT);
        $stmt->bindValue(':exp', $expires_at, SQLITE3_INTEGER);
        $stmt->bindValue(':idate', time(), SQLITE3_INTEGER);
        $stmt->execute();
        
        file_put_contents(__DIR__.'/install_log.txt', date('Y-m-d H:i:s')." Success: Token saved for $shopUrl\n", FILE_APPEND);
    } else {
        file_put_contents(__DIR__.'/install_log.txt', date('Y-m-d H:i:s')." Error exchanging token: $res\n", FILE_APPEND);
        http_response_code(500);
        exit('Token exchange failed: ' . $res);
    }
} elseif ($action === 'uninstall') {
    $stmt = $db->prepare('UPDATE app_shops SET status="uninstalled" WHERE shop_url=:u');
    $stmt->bindValue(':u', $shopUrl, SQLITE3_TEXT);
    $stmt->execute();
}

http_response_code(200);
echo json_encode(['status' => 'OK']);
