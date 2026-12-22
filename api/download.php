<?php
/**
 * WeaveCMS – Sicherer Download-Proxy & Klick-Counter (Phase 16)
 * 
 * Liefert Downloads manipulationsgeschützt aus, filtert Bots/Crawler
 * und inkrementiert den Download-Zähler im Speichertreiber.
 */

require_once dirname(__DIR__) . '/config.php';

if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    SecurityManager::initSecureSession();
}

$downloadId = trim($_GET['id'] ?? '');
$honeytrapParam = trim((string)($_GET['hp'] ?? ''));

// 0. Honeytrap-Falle: Bots/Scraper, die den unsichtbaren Fallen-Link aufrufen, werden 1 Stunde gesperrt
if ($downloadId === '__hp_trap' || $honeytrapParam !== '') {
    SecurityManager::recordFailedAttempt('download_honeytrap', 3600);
    SecurityManager::logEvent(
        'HONEYTRAP_TRIGGERED',
        'Download-Honeytrap ausgelöst – IP für 60 Min. für Downloads gesperrt.',
        'WARNING'
    );
    http_response_code(403);
    die('Zugriff verweigert.');
}

// 0b. Prüfen, ob IP bereits durch die Honeytrap gesperrt ist
if (SecurityManager::isRateLimited('download_honeytrap', 1, 3600)) {
    SecurityManager::logEvent(
        'DOWNLOAD_BOT_BLOCKED',
        'Gesperrte Honeytrap-IP versuchte Download: ' . ($downloadId !== '' ? $downloadId : '(leer)'),
        'WARNING'
    );
    http_response_code(403);
    die('Zugriff vorübergehend gesperrt.');
}

if (empty($downloadId)) {
    http_response_code(400);
    die('Fehlende Download-ID.');
}

// 1. Strikte Crawler- & Bot-Erkennung (blockiert Auslieferung & Zähler für Suchmaschinen/Scraper)
$userAgent = trim((string)($_SERVER['HTTP_USER_AGENT'] ?? ''));
$crawlerRegex = '/(bot|crawl|slurp|spider|mediapartners|google|yandex|bing|duckduck|baidu|teoma|yahoo|facebookexternalhit|whatsapp|preview|ahrefs|semrush|mj12|bytespider|claudebot|gptbot|anthropic|ccbot|curl|wget|python|libwww|go-http-client|headless|scrapy|httpclient|nikto|sqlmap|petalbot|applebot|meta-externalagent)/i';
$isCrawler = ($userAgent === '') || (bool)preg_match($crawlerRegex, $userAgent);

if ($isCrawler) {
    SecurityManager::logEvent(
        'DOWNLOAD_BOT_BLOCKED',
        'Bot/Crawler-Download blockiert: ' . $downloadId,
        'INFO'
    );
    http_response_code(403);
    header('X-Robots-Tag: noindex, nofollow');
    die('Downloads stehen für automatisierte Bots/Crawler nicht zur Verfügung.');
}

// 1b. Sitzungsgebundenes Download-Token prüfen (verhindert automatisiertes Direkt-Abrufen aller IDs)
$reqToken = (string)($_GET['t'] ?? '');
$sessionToken = (string)($_SESSION['weave_dl_token'] ?? '');
if ($reqToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $reqToken)) {
    SecurityManager::logEvent(
        'DOWNLOAD_BOT_BLOCKED',
        'Download ohne gültiges Session-Token blockiert: ' . $downloadId,
        'WARNING'
    );
    http_response_code(403);
    header('X-Robots-Tag: noindex, nofollow');
    die('Bitte starte den Download direkt über die Download-Seite.');
}

// 1c. Burst-Rate-Limit pro IP (max. 8 Downloads / 60 Sekunden)
if (SecurityManager::isRateLimited('download_burst', 8, 60)) {
    SecurityManager::logEvent(
        'DOWNLOAD_RATE_LIMITED',
        'Zu viele gleichzeitige Downloads blockiert: ' . $downloadId,
        'WARNING'
    );
    http_response_code(429);
    header('X-Robots-Tag: noindex, nofollow');
    die('Zu viele Download-Anfragen. Bitte warte kurz und versuche es erneut.');
}

$dataFile = dirname(__DIR__) . '/data.json';
$data = load_data($dataFile, ['downloads' => []]);
$downloads = $data['downloads'] ?? [];

$targetItem = null;
$targetIndex = -1;

foreach ($downloads as $idx => $item) {
    if ((string)($item['id'] ?? '') === (string)$downloadId) {
        $targetItem = $item;
        $targetIndex = $idx;
        break;
    }
}

if (!$targetItem) {
    http_response_code(404);
    die('Download-Eintrag nicht gefunden.');
}

// 2. Burst-Zähler & Download-Zähler für echte Besucher erhöhen
SecurityManager::recordFailedAttempt('download_burst', 60);
if ($targetIndex !== -1) {
    $currentCount = (int)($data['downloads'][$targetIndex]['download_count'] ?? 0);
    $data['downloads'][$targetIndex]['download_count'] = $currentCount + 1;
    save_data($dataFile, $data);

    SecurityManager::logEvent(
        'DOWNLOAD',
        'Download ausgeliefert: ' . ($targetItem['title'] ?? $downloadId) . ' (Neuer Zählerstand: ' . ($currentCount + 1) . ')',
        'INFO'
    );
}

header('X-Robots-Tag: noindex, nofollow');

// 3. Auslieferung: Externer Link vs. Lokale Datei
$fileSource = $targetItem['file_source'] ?? (!empty($targetItem['external_url']) ? 'external' : 'upload');
$externalUrl = trim($targetItem['external_url'] ?? '');

if ($fileSource === 'external' || (!empty($externalUrl) && preg_match('~^https?://~i', $externalUrl))) {
    // Sicherheitsvalidierung der Ziel-URL gegen Header Injection
    $safeUrl = filter_var($externalUrl, FILTER_VALIDATE_URL);
    if (!$safeUrl) {
        http_response_code(400);
        die('Ungültige externe Download-URL.');
    }
    header('Location: ' . $safeUrl, true, 302);
    exit;
}

// Lokale Datei ausliefern
$filePathRaw = $targetItem['file_path'] ?? '';
if (empty($filePathRaw)) {
    http_response_code(404);
    die('Keine Download-Datei hinterlegt.');
}

$rootPath = realpath(dirname(__DIR__));
$fullPath = realpath($rootPath . '/' . ltrim($filePathRaw, '/\\'));

// Strikter Directory-Traversal-Schutz: Datei muss zwingend innerhalb des CMS-Wurzelverzeichnisses liegen
if (!$fullPath || !file_exists($fullPath) || !is_file($fullPath) || strpos($fullPath, $rootPath) !== 0) {
    SecurityManager::logEvent(
        'SECURITY_TRAVERSAL_BLOCKED',
        'Unbefugter Pfadzugriff im Download-Proxy: ' . $filePathRaw,
        'WARNING'
    );
    http_response_code(404);
    die('Datei nicht gefunden oder unzulässiger Zugriffspfad.');
}

// Dateiname & MIME-Typ aufbereiten
$filename = basename($fullPath);
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeType = $finfo ? finfo_file($finfo, $fullPath) : 'application/octet-stream';
if ($finfo) {
    finfo_close($finfo);
}
if (!$mimeType) {
    $mimeType = 'application/octet-stream';
}

// Output-Puffer leeren, damit keine unerwünschten Leerzeichen die Binärdatei beschädigen
while (ob_get_level()) {
    ob_end_clean();
}

header('Content-Description: File Transfer');
header('Content-Type: ' . $mimeType);
header('Content-Disposition: attachment; filename="' . addslashes($filename) . '"');
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Pragma: public');
header('Content-Length: ' . filesize($fullPath));

readfile($fullPath);
exit;
