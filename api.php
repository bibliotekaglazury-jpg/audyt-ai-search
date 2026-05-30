<?php
/**
 * Audyt AI Search — Public Crawl API
 * 
 * Analyzes store's public-facing AI Search readiness.
 * No Shoper API needed — everything is crawled via public HTTP.
 */
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

$action = $_GET['action'] ?? '';
$storeUrl = rtrim($_GET['shop_url'] ?? $_GET['url'] ?? '', '/');

switch ($action) {
    case 'audit':
        if (!$storeUrl) {
            respond_error('Brak adresu sklepu (shop_url).', 400);
        }
        // Normalize URL
        if (strpos($storeUrl, 'http') !== 0) {
            $storeUrl = 'https://' . $storeUrl;
        }
        $result = runFullAudit($storeUrl);
        respond($result);
        break;

    case 'submit_audit':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            respond_error('POST required.', 405);
        }
        $body = json_decode(file_get_contents('php://input'), true);
        if (!$body || empty($body['shop_url']) || empty($body['email'])) {
            respond_error('Wymagane: shop_url, email.', 400);
        }
        $result = saveAuditRequest($body);
        respond($result);
        break;

    case 'health':
        respond(['status' => 'ok', 'app' => 'audyt-ai-search', 'version' => '0.2.0']);
        break;

    default:
        respond_error('Unknown action. Use ?action=audit&shop_url=...', 400);
        break;
}

// ═══════════════════════════════════════════
// SUBMIT & STORE AUDIT REQUEST
// ═══════════════════════════════════════════

function saveAuditRequest(array $data): array {
    $dbPath = __DIR__ . '/data/audyt-ai-search.db';
    $dataDir = dirname($dbPath);
    if (!is_dir($dataDir)) {
        @mkdir($dataDir, 0777, true);
    }

    $db = new SQLite3($dbPath);
    $db->exec('PRAGMA journal_mode=WAL;');
    $db->exec('CREATE TABLE IF NOT EXISTS audit_requests (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        shop_url TEXT NOT NULL,
        email TEXT NOT NULL,
        phone TEXT,
        branza TEXT,
        competitors TEXT,
        problem TEXT,
        channels TEXT,
        channels_other TEXT,
        status TEXT DEFAULT "new",
        created_at TEXT,
        updated_at TEXT
    )');

    $stmt = $db->prepare('INSERT INTO audit_requests (shop_url, email, phone, branza, competitors, problem, channels, channels_other, created_at)
                          VALUES (:url, :email, :phone, :branza, :comp, :problem, :ch, :cho, :cat)');
    $stmt->bindValue(':url', $data['shop_url'], SQLITE3_TEXT);
    $stmt->bindValue(':email', $data['email'], SQLITE3_TEXT);
    $stmt->bindValue(':phone', $data['phone'] ?? '', SQLITE3_TEXT);
    $stmt->bindValue(':branza', $data['branza'] ?? '', SQLITE3_TEXT);
    $stmt->bindValue(':comp', $data['competitors'] ?? '', SQLITE3_TEXT);
    $stmt->bindValue(':problem', $data['problem'] ?? '', SQLITE3_TEXT);
    $stmt->bindValue(':ch', json_encode($data['channels'] ?? []), SQLITE3_TEXT);
    $stmt->bindValue(':cho', $data['channels_other'] ?? '', SQLITE3_TEXT);
    $stmt->bindValue(':cat', date('Y-m-d H:i:s'), SQLITE3_TEXT);
    $stmt->execute();

    $insertId = $db->lastInsertRowID();

    // ── Build styled HTML email ──
    $shopUrl = htmlspecialchars($data['shop_url']);
    $email = htmlspecialchars($data['email']);
    $phone = htmlspecialchars($data['phone'] ?? '—');
    $branza = htmlspecialchars($data['branza'] ?? '—');
    $competitors = htmlspecialchars($data['competitors'] ?? '—');
    $problem = nl2br(htmlspecialchars($data['problem'] ?? '—'));
    $channels = $data['channels'] ?? [];
    $channelsOther = htmlspecialchars($data['channels_other'] ?? '');
    $channelsList = implode(', ', array_map('htmlspecialchars', $channels));
    if ($channelsOther) $channelsList .= ', ' . $channelsOther;
    $date = date('d.m.Y H:i');

    $branzaLabels = [
        'moda' => 'Moda i odzież', 'elektronika' => 'Elektronika',
        'dom' => 'Dom i ogród', 'zdrowie' => 'Zdrowie i uroda',
        'sport' => 'Sport i rekreacja', 'dziecko' => 'Dziecko',
        'auto' => 'Motoryzacja', 'food' => 'Żywność i napoje',
        'b2b' => 'B2B / Hurtownia', 'inne' => 'Inna',
    ];
    $branzaDisplay = $branzaLabels[$data['branza'] ?? ''] ?? $branza;

    $html = <<<HTML
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#F0F2F5;font-family:'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#F0F2F5;padding:32px 16px;">
<tr><td align="center">
<table width="600" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,0.08);">

<!-- HEADER -->
<tr><td style="background:linear-gradient(135deg,#2563EB,#1D4ED8);padding:28px 32px;">
    <table width="100%" cellpadding="0" cellspacing="0">
    <tr>
        <td style="color:#ffffff;font-size:22px;font-weight:800;letter-spacing:-0.5px;">AI Search Audit</td>
        <td align="right" style="color:rgba(255,255,255,0.7);font-size:12px;font-weight:500;">#{$insertId} · {$date}</td>
    </tr>
    </table>
    <p style="color:rgba(255,255,255,0.85);font-size:13px;margin:8px 0 0;font-weight:500;">Nowe zamówienie audytu widoczności w AI Search</p>
</td></tr>

<!-- BADGE -->
<tr><td style="padding:20px 32px 0;">
    <table cellpadding="0" cellspacing="0" style="background:#ECFDF5;border:1px solid #D1FAE5;border-radius:8px;padding:10px 16px;">
    <tr>
        <td style="color:#059669;font-size:12px;font-weight:700;">✓ Nowe zamówienie</td>
        <td style="color:#6B7280;font-size:11px;padding-left:12px;">Oczekuje na realizację</td>
    </tr>
    </table>
</td></tr>

<!-- MAIN DATA -->
<tr><td style="padding:24px 32px;">
    <p style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:1.2px;color:#2563EB;margin:0 0 12px;border-bottom:2px solid #2563EB;display:inline-block;padding-bottom:4px;">Dane sklepu</p>

    <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:8px;">
    <tr>
        <td width="50%" style="padding:8px 0;vertical-align:top;">
            <p style="font-size:10px;color:#9CA3AF;text-transform:uppercase;letter-spacing:0.5px;margin:0 0 2px;">Adres sklepu</p>
            <p style="font-size:14px;font-weight:700;color:#1A1A2E;margin:0;"><a href="{$shopUrl}" style="color:#2563EB;text-decoration:none;">{$shopUrl}</a></p>
        </td>
        <td width="50%" style="padding:8px 0 8px 16px;vertical-align:top;">
            <p style="font-size:10px;color:#9CA3AF;text-transform:uppercase;letter-spacing:0.5px;margin:0 0 2px;">E-mail kontaktowy</p>
            <p style="font-size:14px;font-weight:600;color:#1A1A2E;margin:0;"><a href="mailto:{$email}" style="color:#2563EB;text-decoration:none;">{$email}</a></p>
        </td>
    </tr>
    <tr>
        <td width="50%" style="padding:8px 0;vertical-align:top;">
            <p style="font-size:10px;color:#9CA3AF;text-transform:uppercase;letter-spacing:0.5px;margin:0 0 2px;">Telefon</p>
            <p style="font-size:14px;font-weight:600;color:#1A1A2E;margin:0;">{$phone}</p>
        </td>
        <td width="50%" style="padding:8px 0 8px 16px;vertical-align:top;">
            <p style="font-size:10px;color:#9CA3AF;text-transform:uppercase;letter-spacing:0.5px;margin:0 0 2px;">Branża</p>
            <p style="font-size:14px;font-weight:600;color:#1A1A2E;margin:0;">{$branzaDisplay}</p>
        </td>
    </tr>
    </table>
</td></tr>

<!-- DIVIDER -->
<tr><td style="padding:0 32px;"><hr style="border:none;border-top:1px solid #E5E7EB;margin:0;"></td></tr>

<!-- ADDITIONAL INFO -->
<tr><td style="padding:20px 32px;">
    <p style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:1.2px;color:#2563EB;margin:0 0 12px;border-bottom:2px solid #2563EB;display:inline-block;padding-bottom:4px;">Dodatkowe informacje</p>

    <table width="100%" cellpadding="0" cellspacing="0">
    <tr>
        <td style="padding:8px 0;vertical-align:top;">
            <p style="font-size:10px;color:#9CA3AF;text-transform:uppercase;letter-spacing:0.5px;margin:0 0 2px;">Główni konkurenci</p>
            <p style="font-size:13px;color:#1A1A2E;margin:0;line-height:1.5;">{$competitors}</p>
        </td>
    </tr>
    <tr>
        <td style="padding:8px 0;vertical-align:top;">
            <p style="font-size:10px;color:#9CA3AF;text-transform:uppercase;letter-spacing:0.5px;margin:0 0 2px;">Największy problem sklepu</p>
            <div style="font-size:13px;color:#1A1A2E;margin:0;line-height:1.5;background:#F9FAFB;border:1px solid #E5E7EB;border-radius:6px;padding:10px 12px;">{$problem}</div>
        </td>
    </tr>
    </table>
</td></tr>

<!-- DIVIDER -->
<tr><td style="padding:0 32px;"><hr style="border:none;border-top:1px solid #E5E7EB;margin:0;"></td></tr>

<!-- CHANNELS -->
<tr><td style="padding:20px 32px;">
    <p style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:1.2px;color:#2563EB;margin:0 0 10px;border-bottom:2px solid #2563EB;display:inline-block;padding-bottom:4px;">Kanały sprzedaży</p>
    <p style="font-size:13px;color:#1A1A2E;margin:0;line-height:1.6;">{$channelsList}</p>
</td></tr>

<!-- FOOTER -->
<tr><td style="background:#F9FAFB;padding:20px 32px;border-top:1px solid #E5E7EB;">
    <table width="100%" cellpadding="0" cellspacing="0">
    <tr>
        <td style="font-size:11px;color:#9CA3AF;">
            Booster Engine · AI Search Audit<br>
            <a href="https://booster-engine.pl" style="color:#2563EB;text-decoration:none;">booster-engine.pl</a>
        </td>
        <td align="right" style="font-size:11px;color:#9CA3AF;">
            ID zamówienia: <strong style="color:#1A1A2E;">#{$insertId}</strong>
        </td>
    </tr>
    </table>
</td></tr>

</table>
</td></tr>
</table>
</body>
</html>
HTML;

    $subject = "Nowy audyt AI Search: " . $data['shop_url'];
    $headers  = "From: Audyt AI Search <audyt@booster-engine.pl>\r\n";
    $headers .= "Reply-To: " . $data['email'] . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";

    @mail('kontakt@booster-engine.pl', $subject, $html, $headers);

    // ── Customer confirmation email ──
    $customerHtml = <<<CHTML
<!DOCTYPE html>
<html>
<head><meta charset="UTF-8"></head>
<body style="margin:0;padding:0;background:#F0F2F5;font-family:'Segoe UI',Roboto,'Helvetica Neue',Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#F0F2F5;padding:32px 16px;">
<tr><td align="center">
<table width="600" cellpadding="0" cellspacing="0" style="background:#ffffff;border-radius:12px;overflow:hidden;box-shadow:0 2px 12px rgba(0,0,0,0.08);">

<!-- HEADER -->
<tr><td style="background:linear-gradient(135deg,#2563EB,#1D4ED8);padding:32px;text-align:center;">
    <p style="color:#ffffff;font-size:24px;font-weight:800;margin:0;letter-spacing:-0.5px;">AI Search Audit</p>
    <p style="color:rgba(255,255,255,0.85);font-size:13px;margin:8px 0 0;font-weight:500;">Potwierdzenie zamówienia audytu</p>
</td></tr>

<!-- CONFIRMATION -->
<tr><td style="padding:28px 32px;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#ECFDF5;border:1px solid #D1FAE5;border-radius:10px;padding:16px 20px;margin-bottom:24px;">
    <tr>
        <td style="font-size:32px;width:48px;vertical-align:top;">✅</td>
        <td>
            <p style="font-size:16px;font-weight:700;color:#059669;margin:0 0 4px;">Zamówienie potwierdzone!</p>
            <p style="font-size:13px;color:#6B7280;margin:0;line-height:1.5;">Twój sklep <strong style="color:#1A1A2E;">{$shopUrl}</strong> został dodany do kolejki analizy.</p>
        </td>
    </tr>
    </table>

    <p style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:1.2px;color:#2563EB;margin:0 0 14px;border-bottom:2px solid #2563EB;display:inline-block;padding-bottom:4px;">Co otrzymasz</p>

    <table width="100%" cellpadding="0" cellspacing="0">
    <tr>
        <td width="50%" style="padding:6px 0;font-size:13px;color:#1A1A2E;">
            <span style="color:#2563EB;font-weight:700;margin-right:6px;">✓</span> Audyt AI Search
        </td>
        <td width="50%" style="padding:6px 0;font-size:13px;color:#1A1A2E;">
            <span style="color:#2563EB;font-weight:700;margin-right:6px;">✓</span> Analizę treści i kategorii
        </td>
    </tr>
    <tr>
        <td style="padding:6px 0;font-size:13px;color:#1A1A2E;">
            <span style="color:#2563EB;font-weight:700;margin-right:6px;">✓</span> Analizę techniczną SEO
        </td>
        <td style="padding:6px 0;font-size:13px;color:#1A1A2E;">
            <span style="color:#2563EB;font-weight:700;margin-right:6px;">✓</span> Raport PDF
        </td>
    </tr>
    <tr>
        <td style="padding:6px 0;font-size:13px;color:#1A1A2E;">
            <span style="color:#2563EB;font-weight:700;margin-right:6px;">✓</span> Analizę Google Search Console
        </td>
        <td style="padding:6px 0;font-size:13px;color:#1A1A2E;">
            <span style="color:#2563EB;font-weight:700;margin-right:6px;">✓</span> Plan działań krok po kroku
        </td>
    </tr>
    </table>
</td></tr>

<!-- DIVIDER -->
<tr><td style="padding:0 32px;"><hr style="border:none;border-top:1px solid #E5E7EB;margin:0;"></td></tr>

<!-- TIMELINE -->
<tr><td style="padding:24px 32px;">
    <table width="100%" cellpadding="0" cellspacing="0">
    <tr>
        <td width="50%" style="vertical-align:top;padding-right:12px;">
            <table cellpadding="0" cellspacing="0" style="background:#EFF6FF;border-radius:8px;padding:14px 16px;width:100%;">
            <tr>
                <td style="font-size:20px;padding-right:10px;vertical-align:top;">⏱️</td>
                <td>
                    <p style="font-size:12px;font-weight:700;color:#1A1A2E;margin:0 0 2px;">Czas realizacji</p>
                    <p style="font-size:12px;color:#6B7280;margin:0;line-height:1.4;"><strong>2–5 dni roboczych</strong></p>
                </td>
            </tr>
            </table>
        </td>
        <td width="50%" style="vertical-align:top;padding-left:12px;">
            <table cellpadding="0" cellspacing="0" style="background:#EFF6FF;border-radius:8px;padding:14px 16px;width:100%;">
            <tr>
                <td style="font-size:20px;padding-right:10px;vertical-align:top;">📧</td>
                <td>
                    <p style="font-size:12px;font-weight:700;color:#1A1A2E;margin:0 0 2px;">Powiadomienia</p>
                    <p style="font-size:12px;color:#6B7280;margin:0;line-height:1.4;">Wyślemy e-mail z wynikami</p>
                </td>
            </tr>
            </table>
        </td>
    </tr>
    </table>
</td></tr>

<!-- ORDER SUMMARY -->
<tr><td style="padding:0 32px 24px;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#F9FAFB;border:1px solid #E5E7EB;border-radius:8px;padding:14px 16px;">
    <tr>
        <td style="font-size:10px;color:#9CA3AF;text-transform:uppercase;letter-spacing:0.5px;">Nr zamówienia</td>
        <td align="right" style="font-size:13px;font-weight:700;color:#1A1A2E;">#{$insertId}</td>
    </tr>
    <tr>
        <td style="font-size:10px;color:#9CA3AF;text-transform:uppercase;letter-spacing:0.5px;padding-top:6px;">Sklep</td>
        <td align="right" style="font-size:13px;color:#2563EB;padding-top:6px;"><a href="{$shopUrl}" style="color:#2563EB;text-decoration:none;">{$shopUrl}</a></td>
    </tr>
    </table>
</td></tr>

<!-- FOOTER -->
<tr><td style="background:#F9FAFB;padding:20px 32px;border-top:1px solid #E5E7EB;text-align:center;">
    <p style="font-size:12px;margin:0 0 4px;"><a href="mailto:kontakt@booster-engine.pl" style="color:#6B7280;text-decoration:underline;">Masz pytania? Odpisz na tego maila.</a></p>
    <p style="font-size:11px;color:#9CA3AF;margin:0;">
        Booster Engine · <a href="https://booster-engine.pl" style="color:#2563EB;text-decoration:none;">booster-engine.pl</a>
    </p>
</td></tr>

</table>
</td></tr>
</table>
</body>
</html>
CHTML;

    $customerSubject = "✅ Audyt AI Search — zamówienie potwierdzone";
    $customerHeaders  = "From: Booster Engine <audyt@booster-engine.pl>\r\n";
    $customerHeaders .= "Reply-To: kontakt@booster-engine.pl\r\n";
    $customerHeaders .= "MIME-Version: 1.0\r\n";
    $customerHeaders .= "Content-Type: text/html; charset=UTF-8\r\n";

    @mail($data['email'], $customerSubject, $customerHtml, $customerHeaders);

    return [
        'id' => $insertId,
        'message' => 'Audyt został zamówiony. Wyniki otrzymasz na ' . $data['email'],
    ];
}

// ═══════════════════════════════════════════
// AUDIT ENGINE
// ═══════════════════════════════════════════

function runFullAudit(string $storeUrl): array {
    $checks = [];
    $startTime = microtime(true);

    // 1. Homepage reachability + meta
    $homepage = fetchUrl($storeUrl);
    $checks[] = checkHomepage($homepage, $storeUrl);

    // 2. robots.txt — AI bot access
    $robotsTxt = fetchUrl($storeUrl . '/robots.txt');
    $checks[] = checkRobotsTxt($robotsTxt, $storeUrl);

    // 3. llm.txt presence
    $llmTxt = fetchUrl($storeUrl . '/llm.txt');
    $checks[] = checkLlmTxt($llmTxt);

    // 4. sitemap.xml
    $sitemap = fetchUrl($storeUrl . '/sitemap.xml');
    $checks[] = checkSitemap($sitemap);

    // 5. Schema.org / structured data
    $checks[] = checkStructuredData($homepage);

    // 6. Meta tags quality
    $checks[] = checkMetaTags($homepage);

    // 7. Open Graph
    $checks[] = checkOpenGraph($homepage);

    // 8. Response headers
    $checks[] = checkHeaders($homepage);

    // Calculate score
    $totalPoints = 0;
    $maxPoints = 0;
    foreach ($checks as &$c) {
        $maxPoints += $c['max_points'];
        $totalPoints += $c['points'];
    }
    $score = $maxPoints > 0 ? round(($totalPoints / $maxPoints) * 100) : 0;

    $elapsed = round((microtime(true) - $startTime) * 1000);

    return [
        'store_url' => $storeUrl,
        'score' => $score,
        'max_score' => 100,
        'checks' => $checks,
        'summary' => buildSummary($score, $checks),
        'elapsed_ms' => $elapsed,
        'audited_at' => date('c'),
    ];
}

// ═══ INDIVIDUAL CHECKS ═══

function checkHomepage(array $response, string $url): array {
    $ok = $response['http_code'] === 200;
    $fast = $response['time_ms'] < 2000;
    $points = 0;
    $details = [];

    if ($ok) {
        $points += 5;
        $details[] = 'Strona główna dostępna (HTTP ' . $response['http_code'] . ')';
    } else {
        $details[] = 'Strona główna niedostępna (HTTP ' . $response['http_code'] . ')';
    }
    if ($fast) {
        $points += 5;
        $details[] = 'Czas odpowiedzi: ' . $response['time_ms'] . 'ms';
    } else {
        $points += 2;
        $details[] = 'Wolna odpowiedź: ' . $response['time_ms'] . 'ms (>2s)';
    }

    return [
        'id' => 'homepage',
        'name' => 'Dostępność strony',
        'status' => $ok ? ($fast ? 'pass' : 'warn') : 'fail',
        'points' => $points,
        'max_points' => 10,
        'details' => $details,
    ];
}

function checkRobotsTxt(array $response, string $storeUrl): array {
    $points = 0;
    $details = [];
    $status = 'fail';

    if ($response['http_code'] !== 200 || empty($response['body'])) {
        $details[] = 'Brak pliku robots.txt';
        return ['id' => 'robots_txt', 'name' => 'Robots.txt — dostęp AI botów', 'status' => 'fail', 'points' => 0, 'max_points' => 20, 'details' => $details];
    }

    $points += 5;
    $details[] = 'Plik robots.txt istnieje';
    $body = $response['body'];

    // Check AI bot access
    $aiBots = [
        'ChatGPT-User' => 'ChatGPT',
        'GPTBot' => 'GPTBot',
        'ClaudeBot' => 'Claude',
        'PerplexityBot' => 'Perplexity',
        'Google-Extended' => 'Google AI',
        'Googlebot' => 'Google Search',
    ];

    $blocked = [];
    $allowed = [];

    foreach ($aiBots as $botId => $botName) {
        if (isBotBlocked($body, $botId)) {
            $blocked[] = $botName;
        } else {
            $allowed[] = $botName;
        }
    }

    if (count($blocked) === 0) {
        $points += 15;
        $status = 'pass';
        $details[] = 'Wszystkie kluczowe boty AI mają dostęp';
    } elseif (count($allowed) > 0) {
        $points += 8;
        $status = 'warn';
        $details[] = 'Zablokowane boty: ' . implode(', ', $blocked);
        $details[] = 'Dozwolone boty: ' . implode(', ', $allowed);
    } else {
        $status = 'fail';
        $details[] = 'Wszystkie boty AI zablokowane!';
    }

    // Check sitemap directive
    if (stripos($body, 'Sitemap:') !== false) {
        $details[] = 'Dyrektywa Sitemap obecna';
    }

    return ['id' => 'robots_txt', 'name' => 'Robots.txt — dostęp AI botów', 'status' => $status, 'points' => $points, 'max_points' => 20, 'details' => $details];
}

function checkLlmTxt(array $response): array {
    $exists = $response['http_code'] === 200 && !empty($response['body']) && strlen($response['body']) > 20;

    if ($exists) {
        $lines = substr_count($response['body'], "\n") + 1;
        return [
            'id' => 'llm_txt',
            'name' => 'LLM.txt — AI Readiness Layer',
            'status' => 'pass',
            'points' => 15,
            'max_points' => 15,
            'details' => ["Plik llm.txt istnieje ({$lines} linii)", 'Sklep jest przygotowany na indeksowanie przez AI'],
        ];
    }

    return [
        'id' => 'llm_txt',
        'name' => 'LLM.txt — AI Readiness Layer',
        'status' => 'fail',
        'points' => 0,
        'max_points' => 15,
        'details' => ['Brak pliku llm.txt', 'Systemy AI nie mają strukturalnego opisu sklepu', 'Zainstaluj aplikację LLM.txt z Shoper AppStore'],
    ];
}

function checkSitemap(array $response): array {
    $exists = $response['http_code'] === 200 && !empty($response['body']);

    if ($exists) {
        $urlCount = substr_count($response['body'], '<loc>');
        $details = ['Sitemap.xml istnieje'];
        if ($urlCount > 0) $details[] = "Zawiera ~{$urlCount} URL-i";
        return ['id' => 'sitemap', 'name' => 'Sitemap.xml', 'status' => 'pass', 'points' => 10, 'max_points' => 10, 'details' => $details];
    }

    return ['id' => 'sitemap', 'name' => 'Sitemap.xml', 'status' => 'fail', 'points' => 0, 'max_points' => 10, 'details' => ['Brak pliku sitemap.xml', 'AI crawlery mogą nie odnaleźć wszystkich stron']];
}

function checkStructuredData(array $homepage): array {
    $body = $homepage['body'] ?? '';
    $points = 0;
    $details = [];
    $found = [];

    // JSON-LD
    if (preg_match_all('/<script[^>]*type=["\']application\/ld\+json["\'][^>]*>(.*?)<\/script>/si', $body, $matches)) {
        $points += 10;
        $found[] = 'JSON-LD';
        foreach ($matches[1] as $jsonBlock) {
            $data = json_decode($jsonBlock, true);
            if ($data) {
                $type = $data['@type'] ?? ($data['@graph'][0]['@type'] ?? 'unknown');
                if (is_array($type)) $type = implode(', ', $type);
                $details[] = "Schema: {$type}";
            }
        }
    }

    // Microdata
    if (stripos($body, 'itemtype="http') !== false) {
        $points += 3;
        $found[] = 'Microdata';
    }

    if (empty($found)) {
        return ['id' => 'structured_data', 'name' => 'Dane strukturalne (Schema.org)', 'status' => 'fail', 'points' => 0, 'max_points' => 15, 'details' => ['Brak danych strukturalnych', 'AI nie rozpozna typów treści (produkty, kategorie, firma)']];
    }

    $details = array_merge(['Formaty: ' . implode(', ', $found)], $details);
    $status = $points >= 10 ? 'pass' : 'warn';
    return ['id' => 'structured_data', 'name' => 'Dane strukturalne (Schema.org)', 'status' => $status, 'points' => min($points, 15), 'max_points' => 15, 'details' => $details];
}

function checkMetaTags(array $homepage): array {
    $body = $homepage['body'] ?? '';
    $points = 0;
    $details = [];

    // Title
    if (preg_match('/<title[^>]*>(.*?)<\/title>/si', $body, $m)) {
        $title = trim(strip_tags($m[1]));
        $len = mb_strlen($title);
        if ($len >= 20 && $len <= 70) {
            $points += 5;
            $details[] = "Title OK ({$len} zn.): \"{$title}\"";
        } else {
            $points += 2;
            $details[] = "Title: \"{$title}\" ({$len} zn.) — " . ($len < 20 ? 'za krótki' : 'za długi');
        }
    } else {
        $details[] = 'Brak tagu <title>';
    }

    // Meta description
    if (preg_match('/<meta[^>]*name=["\']description["\'][^>]*content=["\']([^"\']*)["\'][^>]*>/si', $body, $m)) {
        $desc = trim($m[1]);
        $len = mb_strlen($desc);
        if ($len >= 50 && $len <= 160) {
            $points += 5;
            $details[] = "Meta description OK ({$len} zn.)";
        } else {
            $points += 2;
            $details[] = "Meta description ({$len} zn.) — " . ($len < 50 ? 'za krótki' : 'za długi');
        }
    } else {
        $details[] = 'Brak meta description';
    }

    $status = $points >= 8 ? 'pass' : ($points >= 4 ? 'warn' : 'fail');
    return ['id' => 'meta_tags', 'name' => 'Meta tagi (Title + Description)', 'status' => $status, 'points' => $points, 'max_points' => 10, 'details' => $details];
}

function checkOpenGraph(array $homepage): array {
    $body = $homepage['body'] ?? '';
    $points = 0;
    $details = [];
    $tags = ['og:title', 'og:description', 'og:image', 'og:url'];
    $found = [];

    foreach ($tags as $tag) {
        if (preg_match('/<meta[^>]*property=["\']' . preg_quote($tag) . '["\'][^>]*>/si', $body)) {
            $found[] = $tag;
        }
    }

    $points = min(count($found) * 2, 10);

    if (count($found) >= 4) {
        $status = 'pass';
        $details[] = 'Wszystkie kluczowe tagi OG obecne';
    } elseif (count($found) >= 2) {
        $status = 'warn';
        $details[] = 'Częściowe OG: ' . implode(', ', $found);
        $missing = array_diff($tags, $found);
        $details[] = 'Brakuje: ' . implode(', ', $missing);
    } else {
        $status = 'fail';
        $details[] = 'Brak tagów Open Graph';
        $details[] = 'AI i social media nie mogą poprawnie prezentować sklepu';
    }

    return ['id' => 'open_graph', 'name' => 'Open Graph (social + AI preview)', 'status' => $status, 'points' => $points, 'max_points' => 10, 'details' => $details];
}

function checkHeaders(array $homepage): array {
    $headers = $homepage['headers'] ?? [];
    $points = 0;
    $details = [];

    // Content-Type
    $ct = $headers['content-type'] ?? '';
    if (stripos($ct, 'utf-8') !== false) {
        $points += 4;
        $details[] = 'UTF-8 encoding OK';
    } else {
        $points += 1;
        $details[] = 'Brak jawnego UTF-8 w Content-Type';
    }

    // HTTPS
    if (stripos($homepage['effective_url'] ?? '', 'https://') === 0) {
        $points += 4;
        $details[] = 'HTTPS aktywne';
    } else {
        $details[] = 'Brak HTTPS — problemy z zaufaniem AI';
    }

    // X-Robots-Tag
    $xrobots = $headers['x-robots-tag'] ?? '';
    if ($xrobots && stripos($xrobots, 'noindex') !== false) {
        $points -= 5;
        $details[] = '⚠ X-Robots-Tag: noindex — strona zablokowana!';
    }

    $status = $points >= 6 ? 'pass' : ($points >= 3 ? 'warn' : 'fail');
    return ['id' => 'headers', 'name' => 'Nagłówki HTTP', 'status' => $status, 'points' => max($points, 0), 'max_points' => 10, 'details' => $details];
}

// ═══ HELPERS ═══

function fetchUrl(string $url): array {
    $start = microtime(true);
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_MAXREDIRS => 5,
        CURLOPT_TIMEOUT => 15,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_USERAGENT => 'BoosterEngine-AuditBot/1.0 (+https://booster-engine.pl)',
        CURLOPT_HEADER => true,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);
    $raw = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $effectiveUrl = curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
    $headerSize = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);

    $elapsed = round((microtime(true) - $start) * 1000);
    $headerBlock = substr($raw, 0, $headerSize);
    $body = substr($raw, $headerSize);

    // Parse headers
    $headers = [];
    foreach (explode("\r\n", $headerBlock) as $line) {
        if (strpos($line, ':') !== false) {
            [$key, $val] = explode(':', $line, 2);
            $headers[strtolower(trim($key))] = trim($val);
        }
    }

    return [
        'http_code' => $httpCode,
        'body' => $body,
        'headers' => $headers,
        'time_ms' => $elapsed,
        'effective_url' => $effectiveUrl,
    ];
}

function isBotBlocked(string $robotsTxt, string $botName): bool {
    // Simple check: look for User-agent: BotName followed by Disallow: /
    $lines = explode("\n", $robotsTxt);
    $inBotSection = false;
    $inWildcard = false;

    foreach ($lines as $line) {
        $line = trim($line);
        if (stripos($line, 'User-agent:') === 0) {
            $agent = trim(substr($line, 11));
            $inBotSection = (strcasecmp($agent, $botName) === 0);
            $inWildcard = ($agent === '*');
        }
        if (($inBotSection || $inWildcard) && stripos($line, 'Disallow: /') === 0) {
            $path = trim(substr($line, 10));
            if ($path === '/') return true;
        }
        if (($inBotSection) && stripos($line, 'Allow: /') === 0) {
            return false;
        }
    }

    return false;
}

function buildSummary(int $score, array $checks): array {
    $pass = count(array_filter($checks, fn($c) => $c['status'] === 'pass'));
    $warn = count(array_filter($checks, fn($c) => $c['status'] === 'warn'));
    $fail = count(array_filter($checks, fn($c) => $c['status'] === 'fail'));

    if ($score >= 80) {
        $level = 'good';
        $label = 'Sklep dobrze przygotowany na AI Search';
    } elseif ($score >= 50) {
        $level = 'medium';
        $label = 'Sklep częściowo widoczny dla AI';
    } else {
        $level = 'critical';
        $label = 'Sklep słabo widoczny dla AI Search';
    }

    return [
        'level' => $level,
        'label' => $label,
        'pass' => $pass,
        'warn' => $warn,
        'fail' => $fail,
    ];
}

function respond(array $data): void {
    echo json_encode(array_merge(['success' => true], $data), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

function respond_error(string $message, int $code = 400): void {
    http_response_code($code);
    echo json_encode(['success' => false, 'message' => $message], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}
