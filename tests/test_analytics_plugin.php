<?php
/**
 * ============================================================================
 * Automatisierte Test-Suite: Weave Analytics (plugins/weave-analytics)
 * ============================================================================
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/libs/php/PluginManager.php';
require_once dirname(__DIR__) . '/plugins/weave-analytics/plugin.php';

function assert_true(bool $cond, string $msg): void {
    if (!$cond) {
        fwrite(STDERR, "FAIL: {$msg}\n");
        exit(1);
    }
}

$tmpDir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'weave_analytics_test_' . bin2hex(random_bytes(4));
$tmpPluginData = $tmpDir . DIRECTORY_SEPARATOR . 'plugin_data';
$tmpRootData = $tmpDir . DIRECTORY_SEPARATOR . 'root_data';
$tmpLogs = $tmpDir . DIRECTORY_SEPARATOR . 'logs';
$tmpPluginsBase = $tmpDir . DIRECTORY_SEPARATOR . 'plugins';
$tmpBackups = $tmpDir . DIRECTORY_SEPARATOR . 'backups';
@mkdir($tmpPluginData, 0755, true);
@mkdir($tmpRootData, 0755, true);
@mkdir($tmpLogs, 0755, true);
@mkdir($tmpPluginsBase . '/weave-fleamarket/data', 0755, true);
@mkdir($tmpPluginsBase . '/weave-calendar/data', 0755, true);
@mkdir($tmpPluginsBase . '/weave-polls/data', 0755, true);
@mkdir($tmpBackups, 0755, true);

AnalyticsManager::setTestDirs($tmpPluginData, $tmpRootData, $tmpLogs, $tmpPluginsBase, $tmpBackups);

try {
    // Testdaten für Shop, Forum, Helpdesk, Games, Media, Flohmarkt, Kalender, Security & Backups
    file_put_contents($tmpRootData . '/shop_products.json', json_encode([
        ['id' => 1, 'name' => 'Weidenkorb Groß', 'stock' => 3],
        ['id' => 2, 'name' => 'Rankhilfe', 'stock' => 15],
    ]));
    file_put_contents($tmpRootData . '/shop_orders.json', json_encode([
        [
            'id' => 'ORD-1',
            'status' => 'paid',
            'total' => 79.90,
            'created_at' => date('Y-m-d H:i:s'),
            'items' => [['name' => 'Weidenkorb Groß', 'quantity' => 2, 'total' => 79.90]],
        ],
        [
            'id' => 'ORD-2',
            'status' => 'pending',
            'total' => 25.00,
            'created_at' => date('Y-m-d H:i:s'),
            'items' => [['name' => 'Rankhilfe', 'quantity' => 1, 'total' => 25.00]],
        ],
    ]));
    file_put_contents($tmpRootData . '/shop_invoices.json', json_encode([['id' => 'INV-1']]));
    file_put_contents($tmpRootData . '/forum_data.json', json_encode([
        'threads' => [
            ['title' => 'Willkommen', 'views' => 42, 'replies' => [['id' => 1], ['id' => 2]]],
        ],
    ]));
    file_put_contents($tmpRootData . '/helpdesk_tickets.json', json_encode([
        ['id' => 'T1', 'status' => 'open'],
        ['id' => 'T2', 'status' => 'closed'],
    ]));
    file_put_contents($tmpRootData . '/games_players.json', json_encode([['name' => 'Vulfharban']]));
    file_put_contents($tmpRootData . '/games_servers.json', json_encode([['status' => 'online', 'players_online' => 4]]));
    file_put_contents($tmpRootData . '/media_meta.json', json_encode([['size' => 1048576]]));
    file_put_contents($tmpRootData . '/rate_limits.json', json_encode(['127.0.0.1' => ['count' => 2]]));
    file_put_contents($tmpLogs . '/app.log', "INFO ok\nWARNING slow query\nERROR failed login\n");

    file_put_contents($tmpPluginsBase . '/weave-fleamarket/data/fleamarket_data.json', json_encode([
        'items' => [
            ['title' => 'Alter Korb', 'status' => 'active', 'category' => 'Deko'],
            ['title' => 'Werkzeugset', 'status' => 'sold', 'category' => 'Werkzeug'],
        ],
    ]));
    file_put_contents($tmpPluginsBase . '/weave-calendar/data/calendar_data.json', json_encode([
        'events' => [
            ['title' => 'Messe', 'start' => date('Y-m-d', strtotime('+5 days'))],
            ['title' => 'Alt', 'start' => '2025-01-01'],
        ],
    ]));
    file_put_contents($tmpPluginsBase . '/weave-calendar/data/calendar_reminders.json', json_encode([['id' => 1]]));
    file_put_contents($tmpBackups . '/backup_test.zip', 'zip');

    $cmsData = [
        'plugins' => ['active' => ['weave-analytics', 'weave-shop', 'weave-calendar', 'weave-fleamarket']],
        'pages' => [
            ['slug' => 'ueber-uns', 'title' => 'Über uns', 'meta_description' => 'Infos'],
            ['slug' => 'ohne-meta', 'title' => 'Ohne Meta'],
        ],
        'blog' => [
            ['slug' => 'erster-post', 'title' => 'Erster Post', 'status' => 'published', 'category' => 'Tipps'],
        ],
        'gallery' => [['id' => 1, 'alt' => ''], ['id' => 2, 'alt' => 'Korb']],
        'courses' => [['id' => 1, 'booked' => 6]],
        'downloads' => [['title' => 'Fastadun Client', 'downloads' => 14]],
        'inbox' => [['id' => 1, 'read' => false], ['id' => 2, 'read' => true]],
        'users' => [
            ['username' => 'admin', 'role' => 'admin', 'totp_enabled' => true],
            ['username' => 'editor', 'role' => 'editor', 'totp_enabled' => false],
        ],
        'api_tokens' => [['id' => 'tok1']],
        'webhooks'   => [['id' => 'wh1'], ['id' => 'wh2']],
    ];

    // 1. Bot wird ignoriert
    $botHit = AnalyticsManager::recordFrontendHit($cmsData, [
        'HTTP_USER_AGENT' => 'Googlebot/2.1 (+http://www.google.com/bot.html)',
        'REMOTE_ADDR' => '66.249.66.1',
    ], [], true);
    assert_true($botHit === false, 'Bot must be ignored');

    // 2. Zwei Hits desselben Besuchers (mit Suche & Tag & Cookie-Consent)
    $srv1 = [
        'HTTP_USER_AGENT' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0.0.0 Safari/537.36',
        'REMOTE_ADDR' => '203.0.113.10',
        'HTTP_REFERER' => 'https://www.google.de/search?q=weavecms',
        'HTTP_HOST' => 'example.com',
        'HTTP_X_COOKIE_CONSENT' => 'all',
    ];
    assert_true(AnalyticsManager::recordFrontendHit($cmsData, $srv1, ['search' => 'Weidenkorb', 'tag' => 'handwerk'], true), 'First hit recorded');
    assert_true(AnalyticsManager::recordFrontendHit($cmsData, $srv1, ['blog' => 'erster-post', 'category' => 'Tipps'], true), 'Second hit same visitor recorded');

    // 3. Mobiler Besucher mit 404-Slug
    $srv2 = [
        'HTTP_USER_AGENT' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile/15E148 Safari/604.1',
        'REMOTE_ADDR' => '203.0.113.25',
        'HTTP_HOST' => 'example.com',
    ];
    assert_true(AnalyticsManager::recordFrontendHit($cmsData, $srv2, ['page' => 'gibts-nicht'], true), 'Mobile 404 hit recorded');

    // 4. Vollbericht prüfen
    $report = AnalyticsManager::buildFullReport($cmsData, '30d');
    assert_true($report['traffic']['total_views'] === 3, 'Total views must be 3');
    assert_true($report['traffic']['total_uniques'] === 2, 'Total uniques must be 2');
    assert_true($report['traffic']['views_per_visitor'] === 1.5, 'Views per visitor must be 1.5');
    assert_true(($report['traffic']['top_searches']['weidenkorb'] ?? 0) === 1, 'Search query tracked');
    assert_true(($report['traffic']['top_tags']['handwerk'] ?? 0) === 1, 'Tag tracked');
    assert_true(($report['traffic']['top_categories']['Tipps'] ?? 0) === 1, 'Category tracked');
    assert_true(($report['traffic']['cookie_consent']['all'] ?? 0) === 2, 'Cookie consent tracked');

    assert_true($report['content']['pages_missing_meta'] === 1, 'Missing page meta detected');
    assert_true(count($report['content']['pages_missing_meta_list']) === 1, 'Missing page meta list populated');
    assert_true($report['content']['blog_missing_meta'] === 1, 'Missing blog meta detected');
    assert_true(count($report['content']['blog_missing_meta_list']) === 1, 'Missing blog meta list populated');
    assert_true($report['content']['gallery_missing_alt'] === 1, 'Missing gallery alt detected');
    assert_true(count($report['content']['gallery_missing_alt_list']) === 1, 'Missing gallery alt list populated');
    assert_true(isset($report['content']['global_seo_missing']['meta_title'], $report['content']['global_seo_missing']['meta_description']), 'Global SEO check present');
    assert_true(count($report['traffic']['weekdays']) === 7 && array_sum($report['traffic']['weekdays']) === 3, 'Weekday distribution matches range views');
    assert_true(!empty($report['shop']['monthly_revenue']), 'Monthly shop revenue computed');
    assert_true($report['shop']['conversion_rate_pct'] > 0.0, 'Conversion rate computed');
    assert_true($report['fleamarket']['active'] === 1 && $report['fleamarket']['sold'] === 1, 'Fleamarket stats match');
    assert_true($report['calendar']['events_upcoming'] === 1 && $report['calendar']['events_past'] === 1, 'Calendar stats match');
    assert_true($report['workshops']['bookings_total'] === 6, 'Workshops bookings match');
    assert_true($report['security']['users_total'] === 2 && $report['security']['users_2fa_pct'] === 50.0, '2FA rate matches');
    assert_true($report['security']['backup_count'] === 1 && $report['security']['backup_age_days'] === 0, 'Backup age matches');
    assert_true($report['security']['api_tokens_total'] === 1 && $report['security']['webhooks_total'] === 2, 'API tokens & webhooks match');

    // 5. Dynamische Plugin-Reiter prüfen
    $subtabs = AnalyticsManager::getAvailableSubtabs($cmsData);
    assert_true(isset($subtabs['plugin_shop'], $subtabs['plugin_calendar'], $subtabs['plugin_fleamarket']), 'Active plugin tabs present');
    assert_true(!isset($subtabs['plugin_forum'], $subtabs['plugin_games']), 'Inactive plugin tabs hidden');

    // 6. CSV- & JSON-Export prüfen
    $csv = AnalyticsManager::exportCsv($cmsData, '30d');
    assert_true(strpos($csv, 'Seitenaufrufe Gesamt') !== false && strpos($csv, '79,90') !== false, 'CSV export contains traffic and revenue');
    $json = AnalyticsManager::exportJson($cmsData, '30d');
    $decoded = json_decode($json, true);
    assert_true(is_array($decoded) && ($decoded['traffic']['total_views'] ?? 0) === 3, 'JSON export valid');

    echo "OK: weave-analytics full suite passed!\n";
} finally {
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($tmpDir, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );
    foreach ($it as $item) {
        $item->isDir() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());
    }
    @rmdir($tmpDir);
}
