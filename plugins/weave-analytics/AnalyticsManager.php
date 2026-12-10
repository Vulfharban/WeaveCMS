<?php
/**
 * ============================================================================
 * Weave Analytics – Auswertungs- & Statistik-Manager
 * ============================================================================
 * Datenschutzkonforme, cookielose Erfassung und zentrale Auswertung aller
 * WeaveCMS-Module (Traffic, Inhalte, Downloads, Shop, Forum, Helpdesk,
 * Umfragen, Games, Sicherheit).
 * ============================================================================
 */

class AnalyticsManager {

    protected static ?string $testPluginDataDir = null;
    protected static ?string $testRootDataDir = null;
    protected static ?string $testLogsDir = null;
    protected static ?string $testPluginsBaseDir = null;
    protected static ?string $testBackupsDir = null;
    protected static bool $hitRecordedThisRequest = false;

    /**
     * Erlaubt isolierte Verzeichnisse für automatisierte CLI-Tests.
     */
    public static function setTestDirs(
        ?string $pluginDataDir,
        ?string $rootDataDir = null,
        ?string $logsDir = null,
        ?string $pluginsBaseDir = null,
        ?string $backupsDir = null
    ): void {
        self::$testPluginDataDir = $pluginDataDir !== null ? rtrim($pluginDataDir, '/\\') : null;
        self::$testRootDataDir = $rootDataDir !== null ? rtrim($rootDataDir, '/\\') : null;
        self::$testLogsDir = $logsDir !== null ? rtrim($logsDir, '/\\') : null;
        self::$testPluginsBaseDir = $pluginsBaseDir !== null ? rtrim($pluginsBaseDir, '/\\') : null;
        self::$testBackupsDir = $backupsDir !== null ? rtrim($backupsDir, '/\\') : null;
        self::$hitRecordedThisRequest = false;
    }

    protected static function getPluginsBaseDir(): string {
        return self::$testPluginsBaseDir ?? dirname(__DIR__);
    }

    protected static function getBackupsDir(): string {
        return self::$testBackupsDir ?? (dirname(__DIR__, 2) . '/backups');
    }

    protected static function getPluginDataDir(): string {
        $dir = self::$testPluginDataDir ?? (__DIR__ . '/data');
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        return $dir;
    }

    protected static function getRootDataDir(): string {
        return self::$testRootDataDir ?? (dirname(__DIR__, 2) . '/data');
    }

    protected static function getLogsDir(): string {
        return self::$testLogsDir ?? (dirname(__DIR__, 2) . '/logs');
    }

    protected static function getDataFile(): string {
        return self::getPluginDataDir() . '/analytics_data.json';
    }

    protected static function getConfigFile(): string {
        return self::getPluginDataDir() . '/analytics_config.json';
    }

    public static function getDefaultConfig(): array {
        return [
            'enabled'         => true,
            'ignore_bots'     => true,
            'ignore_admins'   => true,
            'track_404'       => true,
            'retention_days'  => 90,
            'daily_salt_seed' => '',
        ];
    }

    public static function getConfig(): array {
        $file = self::getConfigFile();
        $defaults = self::getDefaultConfig();
        if (!file_exists($file)) {
            return $defaults;
        }
        $raw = json_decode((string)@file_get_contents($file), true);
        if (!is_array($raw)) {
            return $defaults;
        }
        return array_merge($defaults, $raw);
    }

    public static function saveConfig(array $input): array {
        $cur = self::getConfig();
        $retention = max(7, min(365, (int)($input['retention_days'] ?? $cur['retention_days'] ?? 90)));
        if (empty($cur['daily_salt_seed'])) {
            $cur['daily_salt_seed'] = bin2hex(random_bytes(16));
        }
        $cfg = [
            'enabled'         => !empty($input['enabled']),
            'ignore_bots'     => !empty($input['ignore_bots']),
            'ignore_admins'   => !empty($input['ignore_admins']),
            'track_404'       => !empty($input['track_404']),
            'retention_days'  => $retention,
            'daily_salt_seed' => $cur['daily_salt_seed'],
        ];
        @file_put_contents(self::getConfigFile(), json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
        return $cfg;
    }

    public static function loadAnalyticsData(): array {
        $file = self::getDataFile();
        $empty = [
            'total_views'   => 0,
            'total_uniques' => 0,
            'daily'         => [],
            'not_found'     => [],
            'updated_at'    => null,
        ];
        if (!file_exists($file)) {
            return $empty;
        }
        $decoded = json_decode((string)@file_get_contents($file), true);
        if (!is_array($decoded)) {
            return $empty;
        }
        return array_merge($empty, $decoded);
    }

    protected static function saveAnalyticsData(array $analytics): void {
        $analytics['updated_at'] = date('c');
        @file_put_contents(
            self::getDataFile(),
            json_encode($analytics, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            LOCK_EX
        );
    }

    public static function resetAnalyticsData(): void {
        self::saveAnalyticsData([
            'total_views'   => 0,
            'total_uniques' => 0,
            'daily'         => [],
            'not_found'     => [],
        ]);
    }

    /**
     * Erfasst einen Frontend-Seitenaufruf datenschutzkonform (ohne Cookies, ohne IP-Speicherung).
     */
    public static function recordFrontendHit(array $cmsData, ?array $serverOverride = null, ?array $getOverride = null, bool $forceCli = false): bool {
        if (self::$hitRecordedThisRequest && !$forceCli) {
            return false;
        }
        if (!$forceCli && php_sapi_name() === 'cli') {
            return false;
        }

        $cfg = self::getConfig();
        if (empty($cfg['enabled'])) {
            return false;
        }
        if (!empty($cfg['ignore_admins']) && !empty($_SESSION['admin_logged_in'])) {
            return false;
        }

        $srv = $serverOverride ?? $_SERVER;
        $get = $getOverride ?? $_GET;
        $ua = (string)($srv['HTTP_USER_AGENT'] ?? '');
        if (!empty($cfg['ignore_bots']) && self::isBotUserAgent($ua)) {
            return false;
        }

        $today = date('Y-m-d');
        $hour = date('H');

        // Salt sicherstellen (wird nur lokal für den Tages-Hash genutzt)
        if (empty($cfg['daily_salt_seed'])) {
            $cfg['daily_salt_seed'] = bin2hex(random_bytes(16));
            @file_put_contents(self::getConfigFile(), json_encode($cfg, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
        }

        $ip = (string)($srv['REMOTE_ADDR'] ?? '0.0.0.0');
        $visitorHash = substr(hash('sha256', $today . '|' . $cfg['daily_salt_seed'] . '|' . $ip . '|' . $ua), 0, 16);

        $targetInfo = self::resolveRequestTarget($cmsData, $get, $srv);
        $referrer = self::extractReferrerLabel((string)($srv['HTTP_REFERER'] ?? ''), (string)($srv['HTTP_HOST'] ?? ''));
        $device = self::detectDeviceClass($ua);
        $browser = self::detectBrowserFamily($ua);
        $lang = class_exists('LanguageManager') ? LanguageManager::detectLanguage($cmsData) : 'de';

        $analytics = self::loadAnalyticsData();
        $fp = @fopen(self::getDataFile(), 'c+');
        if ($fp !== false && @flock($fp, LOCK_EX)) {
            $rawLocked = stream_get_contents($fp);
            $decodedLocked = is_string($rawLocked) && $rawLocked !== '' ? json_decode($rawLocked, true) : null;
            if (is_array($decodedLocked)) {
                $analytics = array_merge($analytics, $decodedLocked);
            }
        }
        $analytics['total_views'] = (int)($analytics['total_views'] ?? 0) + 1;

        if (!isset($analytics['daily'][$today]) || !is_array($analytics['daily'][$today])) {
            $analytics['daily'][$today] = [
                'views'         => 0,
                'uniques'       => 0,
                'unique_hashes' => [],
                'pages'         => [],
                'referrers'     => [],
                'devices'       => [],
                'browsers'      => [],
                'languages'     => [],
                'hours'         => [],
            ];
        }

        $day = &$analytics['daily'][$today];
        $day['views'] = (int)($day['views'] ?? 0) + 1;

        $hashes = $day['unique_hashes'] ?? [];
        if (!is_array($hashes)) {
            $hashes = [];
        }
        if (!in_array($visitorHash, $hashes, true)) {
            if (count($hashes) < 5000) {
                $hashes[] = $visitorHash;
            }
            $day['unique_hashes'] = $hashes;
            $day['uniques'] = (int)($day['uniques'] ?? 0) + 1;
            $analytics['total_uniques'] = (int)($analytics['total_uniques'] ?? 0) + 1;
        }

        $targetKey = $targetInfo['label'];
        $day['pages'][$targetKey] = (int)($day['pages'][$targetKey] ?? 0) + 1;
        $day['referrers'][$referrer] = (int)($day['referrers'][$referrer] ?? 0) + 1;
        $day['devices'][$device] = (int)($day['devices'][$device] ?? 0) + 1;
        $day['browsers'][$browser] = (int)($day['browsers'][$browser] ?? 0) + 1;
        $day['languages'][$lang] = (int)($day['languages'][$lang] ?? 0) + 1;
        $day['hours'][$hour] = (int)($day['hours'][$hour] ?? 0) + 1;

        // Suchbegriffe, Tags & Kategorien erfassen
        $searchTerm = trim((string)($get['search'] ?? $get['q'] ?? ''));
        if ($searchTerm !== '') {
            $searchKey = mb_strtolower(mb_substr($searchTerm, 0, 60));
            $day['searches'][$searchKey] = (int)($day['searches'][$searchKey] ?? 0) + 1;
        }
        $tagTerm = trim((string)($get['tag'] ?? ''));
        if ($tagTerm !== '') {
            $day['tags'][$tagTerm] = (int)($day['tags'][$tagTerm] ?? 0) + 1;
        }
        $catTerm = trim((string)($get['category'] ?? ''));
        if ($catTerm !== '') {
            $day['categories'][$catTerm] = (int)($day['categories'][$catTerm] ?? 0) + 1;
        }

        // Anonyme Cookie-Consent-Verteilung (falls Cookie-Präferenz mitgesendet wird)
        $rawConsent = (string)($_COOKIE['weave_cookie_consent'] ?? $srv['HTTP_X_COOKIE_CONSENT'] ?? '');
        if ($rawConsent !== '') {
            $cDecoded = json_decode($rawConsent, true);
            $isAll = is_array($cDecoded)
                ? (!empty($cDecoded['analytics']) || !empty($cDecoded['marketing']) || ($cDecoded['level'] ?? '') === 'all')
                : (stripos($rawConsent, 'all') !== false);
            $cKey = $isAll ? 'all' : 'necessary';
            $day['cookie_consent'][$cKey] = (int)($day['cookie_consent'][$cKey] ?? 0) + 1;
        }

        if (!empty($cfg['track_404']) && !empty($targetInfo['is_404'])) {
            $nfPath = $targetInfo['raw_target'];
            if (!isset($analytics['not_found'][$nfPath])) {
                $analytics['not_found'][$nfPath] = ['count' => 0, 'last_seen' => $today];
            }
            $analytics['not_found'][$nfPath]['count'] = (int)$analytics['not_found'][$nfPath]['count'] + 1;
            $analytics['not_found'][$nfPath]['last_seen'] = $today;
            if (count($analytics['not_found']) > 100) {
                uasort($analytics['not_found'], fn($a, $b) => ($b['count'] ?? 0) <=> ($a['count'] ?? 0));
                $analytics['not_found'] = array_slice($analytics['not_found'], 0, 100, true);
            }
        }

        unset($day);

        // Aufbewahrungsdauer anwenden & ältere Hash-Arrays komprimieren (spart Speicher)
        $retention = max(7, (int)($cfg['retention_days'] ?? 90));
        ksort($analytics['daily']);
        if (count($analytics['daily']) > $retention) {
            $analytics['daily'] = array_slice($analytics['daily'], -$retention, $retention, true);
        }
        foreach ($analytics['daily'] as $dKey => &$dVal) {
            if ($dKey !== $today && isset($dVal['unique_hashes'])) {
                unset($dVal['unique_hashes']);
            }
        }
        unset($dVal);

        if ($fp !== false) {
            $analytics['updated_at'] = date('c');
            rewind($fp);
            ftruncate($fp, 0);
            fwrite($fp, json_encode($analytics, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '{}');
            fflush($fp);
            @flock($fp, LOCK_UN);
            @fclose($fp);
        } else {
            self::saveAnalyticsData($analytics);
        }
        self::$hitRecordedThisRequest = true;
        return true;
    }

    public static function isBotUserAgent(string $ua): bool {
        if (trim($ua) === '') {
            return false;
        }
        $lower = strtolower($ua);
        $bots = [
            'bot', 'crawler', 'spider', 'slurp', 'curl/', 'wget/', 'python-requests',
            'headless', 'lighthouse', 'pingdom', 'uptime', 'facebookexternalhit',
            'mediapartners-google', 'whatsapp', 'discordbot', 'telegrambot',
        ];
        foreach ($bots as $b) {
            if (strpos($lower, $b) !== false) {
                return true;
            }
        }
        return false;
    }

    public static function detectDeviceClass(string $ua): string {
        $l = strtolower($ua);
        if ($l === '') {
            return 'Unbekannt';
        }
        if (preg_match('/ipad|tablet|playbook|silk|(android(?!.*mobi))/i', $l)) {
            return 'Tablet';
        }
        if (preg_match('/mobile|iphone|ipod|android.*mobi|windows phone|blackberry/i', $l)) {
            return 'Mobil';
        }
        return 'Desktop';
    }

    public static function detectBrowserFamily(string $ua): string {
        $l = strtolower($ua);
        if ($l === '') {
            return 'Unbekannt';
        }
        if (strpos($l, 'edg/') !== false || strpos($l, 'edge/') !== false) {
            return 'Edge';
        }
        if (strpos($l, 'opr/') !== false || strpos($l, 'opera') !== false) {
            return 'Opera';
        }
        if (strpos($l, 'firefox/') !== false) {
            return 'Firefox';
        }
        if (strpos($l, 'chrome/') !== false || strpos($l, 'crios/') !== false) {
            return 'Chrome';
        }
        if (strpos($l, 'safari/') !== false) {
            return 'Safari';
        }
        return 'Sonstige';
    }

    public static function extractReferrerLabel(string $referer, string $currentHost): string {
        $referer = trim($referer);
        if ($referer === '') {
            return 'Direkt / Lesezeichen';
        }
        $host = strtolower((string)(parse_url($referer, PHP_URL_HOST) ?? ''));
        if ($host === '') {
            return 'Direkt / Lesezeichen';
        }
        $curHost = strtolower(preg_replace('/:\d+$/', '', trim($currentHost)) ?? '');
        if ($curHost !== '' && $host === $curHost) {
            return 'Intern';
        }
        return preg_replace('/^www\./', '', $host) ?: $host;
    }

    public static function resolveRequestTarget(array $cmsData, array $get, array $srv): array {
        $blogSlug = trim((string)($get['blog'] ?? ''));
        if ($blogSlug !== '') {
            foreach (($cmsData['blog'] ?? []) as $post) {
                if (($post['slug'] ?? '') === $blogSlug) {
                    if (class_exists('RevisionManager') && !RevisionManager::isItemVisible($post, (string)($get['preview'] ?? ''))) {
                        continue;
                    }
                    $title = trim((string)($post['title'] ?? $blogSlug));
                    return [
                        'label'      => 'Blog: ' . $title,
                        'raw_target' => '?blog=' . $blogSlug,
                        'is_404'     => false,
                    ];
                }
            }
            return [
                'label'      => '404: ?blog=' . $blogSlug,
                'raw_target' => '?blog=' . $blogSlug,
                'is_404'     => true,
            ];
        }

        $pageSlug = trim((string)($get['page'] ?? ''));
        if ($pageSlug !== '') {
            foreach (($cmsData['pages'] ?? []) as $pg) {
                if (($pg['slug'] ?? '') === $pageSlug) {
                    if (class_exists('RevisionManager') && !RevisionManager::isItemVisible($pg, (string)($get['preview'] ?? ''))) {
                        continue;
                    }
                    $title = trim((string)($pg['title'] ?? $pageSlug));
                    return [
                        'label'      => 'Seite: ' . $title,
                        'raw_target' => '?page=' . $pageSlug,
                        'is_404'     => false,
                    ];
                }
            }
            if (class_exists('SectionManager')) {
                $sec = SectionManager::getSectionById($pageSlug, $cmsData);
                if (is_array($sec)) {
                    $title = trim((string)($sec['title'] ?? $pageSlug));
                    return [
                        'label'      => 'Sektion: ' . $title,
                        'raw_target' => '?page=' . $pageSlug,
                        'is_404'     => false,
                    ];
                }
            }
            foreach (($cmsData['sections'] ?? []) as $sec) {
                if (($sec['id'] ?? '') === $pageSlug) {
                    $title = trim((string)($sec['title'] ?? $pageSlug));
                    return [
                        'label'      => 'Sektion: ' . $title,
                        'raw_target' => '?page=' . $pageSlug,
                        'is_404'     => false,
                    ];
                }
            }
            return [
                'label'      => '404: ?page=' . $pageSlug,
                'raw_target' => '?page=' . $pageSlug,
                'is_404'     => true,
            ];
        }

        if (!empty($get['course'])) {
            return [
                'label'      => 'Kurs #' . (int)$get['course'],
                'raw_target' => '?course=' . (int)$get['course'],
                'is_404'     => false,
            ];
        }

        return [
            'label'      => 'Startseite (/)',
            'raw_target' => '/',
            'is_404'     => false,
        ];
    }

    /**
     * Erstellt den vollständigen Auswertungsbericht über alle CMS-Module.
     */
    public static function buildFullReport(array $cmsData, string $range = '30d'): array {
        $analytics = self::loadAnalyticsData();
        $coreStats = class_exists('StatsManager') ? StatsManager::getStats() : ['total_views' => 0, 'daily' => []];

        $daily = $analytics['daily'] ?? [];
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));

        // Core-Stats als Fallback für Tage ohne Plugin-Eintrag einmischen
        foreach (($coreStats['daily'] ?? []) as $d => $views) {
            if (!isset($daily[$d])) {
                $daily[$d] = ['views' => (int)$views, 'uniques' => (int)$views];
            }
        }
        ksort($daily);

        $daysCount = match ($range) {
            '7d'  => 7,
            'all' => max(30, count($daily)),
            default => 30,
        };

        $series = [];
        $rangeViews = 0;
        $rangeUniques = 0;
        $pagesAgg = [];
        $refAgg = [];
        $devAgg = [];
        $browserAgg = [];
        $langAgg = [];
        $searchAgg = [];
        $tagAgg = [];
        $catAgg = [];
        $consentAgg = ['all' => 0, 'necessary' => 0];
        $hourAgg = array_fill_keys(array_map(fn($h) => str_pad((string)$h, 2, '0', STR_PAD_LEFT), range(0, 23)), 0);
        $weekdayAgg = array_fill(1, 7, 0);

        $cutoffDate = date('Y-m-d', strtotime('-' . ($daysCount - 1) . ' days'));
        if ($range === 'all' && !empty($daily)) {
            $firstKey = (string)array_key_first($daily);
            $cutoffDate = $firstKey;
        }

        if ($range !== 'all') {
            for ($i = $daysCount - 1; $i >= 0; $i--) {
                $d = date('Y-m-d', strtotime("-{$i} days"));
                $entry = $daily[$d] ?? ['views' => 0, 'uniques' => 0];
                $series[$d] = [
                    'date'    => $d,
                    'label'   => date('d.m.', strtotime($d)),
                    'views'   => (int)($entry['views'] ?? 0),
                    'uniques' => (int)($entry['uniques'] ?? 0),
                ];
            }
        } else {
            foreach ($daily as $d => $entry) {
                $series[$d] = [
                    'date'    => $d,
                    'label'   => date('d.m.', strtotime($d)),
                    'views'   => (int)($entry['views'] ?? 0),
                    'uniques' => (int)($entry['uniques'] ?? 0),
                ];
            }
        }

        foreach ($daily as $d => $entry) {
            if ($d < $cutoffDate) {
                continue;
            }
            $rangeViews += (int)($entry['views'] ?? 0);
            $rangeUniques += (int)($entry['uniques'] ?? 0);
            $tsDay = strtotime($d);
            if ($tsDay !== false) {
                $wd = (int)date('N', $tsDay);
                if (isset($weekdayAgg[$wd])) {
                    $weekdayAgg[$wd] += (int)($entry['views'] ?? 0);
                }
            }
            foreach (($entry['pages'] ?? []) as $k => $v) {
                $pagesAgg[$k] = ($pagesAgg[$k] ?? 0) + (int)$v;
            }
            foreach (($entry['referrers'] ?? []) as $k => $v) {
                $refAgg[$k] = ($refAgg[$k] ?? 0) + (int)$v;
            }
            foreach (($entry['devices'] ?? []) as $k => $v) {
                $devAgg[$k] = ($devAgg[$k] ?? 0) + (int)$v;
            }
            foreach (($entry['browsers'] ?? []) as $k => $v) {
                $browserAgg[$k] = ($browserAgg[$k] ?? 0) + (int)$v;
            }
            foreach (($entry['languages'] ?? []) as $k => $v) {
                $langAgg[$k] = ($langAgg[$k] ?? 0) + (int)$v;
            }
            foreach (($entry['searches'] ?? []) as $k => $v) {
                $searchAgg[$k] = ($searchAgg[$k] ?? 0) + (int)$v;
            }
            foreach (($entry['tags'] ?? []) as $k => $v) {
                $tagAgg[$k] = ($tagAgg[$k] ?? 0) + (int)$v;
            }
            foreach (($entry['categories'] ?? []) as $k => $v) {
                $catAgg[$k] = ($catAgg[$k] ?? 0) + (int)$v;
            }
            foreach (($entry['cookie_consent'] ?? []) as $k => $v) {
                if (isset($consentAgg[$k])) {
                    $consentAgg[$k] += (int)$v;
                }
            }
            foreach (($entry['hours'] ?? []) as $h => $v) {
                $hk = str_pad((string)$h, 2, '0', STR_PAD_LEFT);
                if (isset($hourAgg[$hk])) {
                    $hourAgg[$hk] += (int)$v;
                }
            }
        }

        arsort($pagesAgg);
        arsort($refAgg);
        arsort($devAgg);
        arsort($browserAgg);
        arsort($langAgg);
        arsort($searchAgg);
        arsort($tagAgg);
        arsort($catAgg);

        $engagementRatio = $rangeUniques > 0 ? round($rangeViews / $rangeUniques, 2) : 0.0;
        $shopStats = self::collectShopStats($rangeUniques);

        // 7-Tage-Wachstum vs. Vorwoche
        $last7Views = 0;
        $prev7Views = 0;
        for ($i = 0; $i < 7; $i++) {
            $d1 = date('Y-m-d', strtotime("-{$i} days"));
            $d2 = date('Y-m-d', strtotime('-' . ($i + 7) . ' days'));
            $last7Views += (int)($daily[$d1]['views'] ?? 0);
            $prev7Views += (int)($daily[$d2]['views'] ?? 0);
        }
        $growthPct = $prev7Views > 0 ? round((($last7Views - $prev7Views) / $prev7Views) * 100, 1) : ($last7Views > 0 ? 100.0 : 0.0);

        $notFound = $analytics['not_found'] ?? [];
        uasort($notFound, fn($a, $b) => ($b['count'] ?? 0) <=> ($a['count'] ?? 0));

        return [
            'range'      => $range,
            'generated'  => date('Y-m-d H:i:s'),
            'traffic'    => [
                'total_views'       => max((int)($analytics['total_views'] ?? 0), (int)($coreStats['total_views'] ?? 0)),
                'total_uniques'     => (int)($analytics['total_uniques'] ?? 0),
                'today_views'       => (int)($daily[$today]['views'] ?? 0),
                'today_uniques'     => (int)($daily[$today]['uniques'] ?? 0),
                'yesterday_views'   => (int)($daily[$yesterday]['views'] ?? 0),
                'range_views'       => $rangeViews,
                'range_uniques'     => $rangeUniques,
                'avg_per_day'       => count($series) > 0 ? round($rangeViews / count($series), 1) : 0.0,
                'views_per_visitor' => $engagementRatio,
                'growth_7d_pct'     => $growthPct,
                'series'            => array_values($series),
                'top_pages'         => array_slice($pagesAgg, 0, 12, true),
                'top_referrers'     => array_slice($refAgg, 0, 10, true),
                'top_searches'      => array_slice($searchAgg, 0, 10, true),
                'top_tags'          => array_slice($tagAgg, 0, 10, true),
                'top_categories'    => array_slice($catAgg, 0, 10, true),
                'cookie_consent'    => $consentAgg,
                'devices'           => $devAgg,
                'browsers'          => $browserAgg,
                'languages'         => $langAgg,
                'hours'             => $hourAgg,
                'weekdays'          => $weekdayAgg,
                'not_found'         => array_slice($notFound, 0, 15, true),
            ],
            'content'    => self::collectContentStats($cmsData),
            'shop'       => $shopStats,
            'community'  => self::collectCommunityStats($cmsData),
            'fleamarket' => self::collectFleamarketStats(),
            'calendar'   => self::collectCalendarStats(),
            'workshops'  => self::collectWorkshopsStats($cmsData),
            'security'   => self::collectSecurityStats($cmsData),
        ];
    }

    protected static function readJsonFile(string $path): array {
        if (!file_exists($path)) {
            return [];
        }
        $data = json_decode((string)@file_get_contents($path), true);
        return is_array($data) ? $data : [];
    }

    protected static function collectContentStats(array $cmsData): array {
        $blog = $cmsData['blog'] ?? [];
        $blogPublished = 0;
        $blogDrafts = 0;
        $blogScheduled = 0;
        $blogMissingMeta = 0;
        $blogMissingMetaList = [];
        $blogCategories = [];
        foreach ($blog as $p) {
            $st = $p['status'] ?? 'published';
            if ($st === 'draft') {
                $blogDrafts++;
            } elseif ($st === 'scheduled') {
                $blogScheduled++;
            } else {
                $blogPublished++;
                if (trim((string)($p['meta_description'] ?? $p['teaser'] ?? '')) === '') {
                    $blogMissingMeta++;
                    $blogMissingMetaList[] = [
                        'title' => (string)($p['title'] ?? $p['slug'] ?? 'Blog'),
                        'slug'  => (string)($p['slug'] ?? ''),
                    ];
                }
            }
            $cat = trim((string)($p['category'] ?? ''));
            if ($cat !== '') {
                $blogCategories[$cat] = ($blogCategories[$cat] ?? 0) + 1;
            }
        }
        arsort($blogCategories);

        $pagesMissingMeta = 0;
        $pagesMissingMetaList = [];
        foreach (($cmsData['pages'] ?? []) as $pg) {
            if (is_array($pg) && trim((string)($pg['meta_description'] ?? '')) === '') {
                $pagesMissingMeta++;
                $pagesMissingMetaList[] = [
                    'title' => (string)($pg['title'] ?? $pg['slug'] ?? 'Seite'),
                    'slug'  => (string)($pg['slug'] ?? ''),
                ];
            }
        }

        $galleryMissingAlt = 0;
        $galleryMissingAltList = [];
        foreach (($cmsData['gallery'] ?? []) as $idx => $gl) {
            if (is_array($gl) && trim((string)($gl['alt'] ?? $gl['title'] ?? $gl['description'] ?? '')) === '') {
                $galleryMissingAlt++;
                $rawImg = (string)($gl['image'] ?? $gl['src'] ?? $gl['file'] ?? '');
                $galleryMissingAltList[] = [
                    'label'    => $rawImg !== '' ? basename($rawImg) : ('#' . ($idx + 1)),
                    'category' => (string)($gl['category'] ?? ''),
                ];
            }
        }

        $seo = is_array($cmsData['seo'] ?? null) ? $cmsData['seo'] : [];
        $globalSeoMissing = [
            'meta_title'       => trim((string)($seo['meta_title'] ?? '')) === '',
            'meta_description' => trim((string)($seo['meta_description'] ?? '')) === '',
        ];

        $downloads = $cmsData['downloads'] ?? [];
        $totalDownloads = 0;
        $topDownloads = [];
        foreach ($downloads as $dl) {
            $cnt = (int)($dl['downloads'] ?? $dl['download_count'] ?? $dl['count'] ?? 0);
            $totalDownloads += $cnt;
            $label = (string)($dl['title'] ?? $dl['name'] ?? $dl['file'] ?? 'Datei');
            $topDownloads[] = ['title' => $label, 'count' => $cnt];
        }
        usort($topDownloads, fn($a, $b) => $b['count'] <=> $a['count']);

        $mediaMeta = self::readJsonFile(self::getRootDataDir() . '/media_meta.json');
        $mediaCount = count($mediaMeta);
        $mediaBytes = 0;
        foreach ($mediaMeta as $m) {
            $mediaBytes += (int)($m['size'] ?? $m['file_size'] ?? 0);
        }

        return [
            'pages_total'             => count($cmsData['pages'] ?? []),
            'pages_missing_meta'      => $pagesMissingMeta,
            'pages_missing_meta_list' => $pagesMissingMetaList,
            'blog_total'              => count($blog),
            'blog_published'          => $blogPublished,
            'blog_drafts'             => $blogDrafts,
            'blog_scheduled'          => $blogScheduled,
            'blog_missing_meta'       => $blogMissingMeta,
            'blog_missing_meta_list'  => $blogMissingMetaList,
            'blog_categories'         => array_slice($blogCategories, 0, 10, true),
            'gallery_total'           => count($cmsData['gallery'] ?? []),
            'gallery_missing_alt'     => $galleryMissingAlt,
            'gallery_missing_alt_list'=> $galleryMissingAltList,
            'global_seo_missing'      => $globalSeoMissing,
            'courses_active'     => count($cmsData['courses'] ?? []),
            'courses_past'       => count($cmsData['past_courses'] ?? []),
            'faqs_total'         => count($cmsData['faqs'] ?? []),
            'downloads_files'    => count($downloads),
            'downloads_total'    => $totalDownloads,
            'top_downloads'      => array_slice($topDownloads, 0, 8),
            'media_files'        => $mediaCount,
            'media_mb'           => round($mediaBytes / (1024 * 1024), 2),
        ];
    }

    protected static function collectShopStats(int $rangeUniques = 0): array {
        $rootData = self::getRootDataDir();
        $orders = self::readJsonFile($rootData . '/shop_orders.json');
        $products = self::readJsonFile($rootData . '/shop_products.json');
        $invoices = self::readJsonFile($rootData . '/shop_invoices.json');
        $invLog = self::readJsonFile($rootData . '/inventory_log.json');

        $totalRevenue = 0.0;
        $openRevenue = 0.0;
        $ordersPaid = 0;
        $ordersOpen = 0;
        $ordersCancelled = 0;
        $orders30d = 0;
        $productSales = [];
        $monthlyRevenue = [];
        $cutoff30 = date('Y-m-d', strtotime('-30 days'));

        foreach ($orders as $ord) {
            if (!is_array($ord)) {
                continue;
            }
            $status = strtolower((string)($ord['status'] ?? 'pending'));
            $total = (float)($ord['total'] ?? $ord['total_amount'] ?? $ord['amount'] ?? 0);
            $created = substr((string)($ord['created_at'] ?? $ord['date'] ?? ''), 0, 10);
            $monthKey = strlen($created) >= 7 ? substr($created, 0, 7) : date('Y-m');
            if ($created >= $cutoff30) {
                $orders30d++;
            }

            if (in_array($status, ['cancelled', 'canceled', 'refunded', 'storniert'], true)) {
                $ordersCancelled++;
            } elseif (in_array($status, ['paid', 'completed', 'bezahlt', 'shipped', 'delivered', 'done'], true)) {
                $ordersPaid++;
                $totalRevenue += $total;
                $monthlyRevenue[$monthKey] = ($monthlyRevenue[$monthKey] ?? 0.0) + $total;
            } else {
                $ordersOpen++;
                $openRevenue += $total;
            }

            foreach (($ord['items'] ?? []) as $it) {
                $pName = (string)($it['name'] ?? $it['title'] ?? $it['product_id'] ?? 'Artikel');
                $qty = (int)($it['quantity'] ?? $it['qty'] ?? 1);
                $lineTotal = (float)($it['total'] ?? ((float)($it['price'] ?? 0) * $qty));
                if (!isset($productSales[$pName])) {
                    $productSales[$pName] = ['qty' => 0, 'revenue' => 0.0];
                }
                $productSales[$pName]['qty'] += $qty;
                $productSales[$pName]['revenue'] += $lineTotal;
            }
        }

        ksort($monthlyRevenue);
        if (count($monthlyRevenue) > 12) {
            $monthlyRevenue = array_slice($monthlyRevenue, -12, 12, true);
        }
        uasort($productSales, fn($a, $b) => $b['revenue'] <=> $a['revenue']);

        $lowStock = [];
        foreach ($products as $prod) {
            if (!is_array($prod)) {
                continue;
            }
            if (isset($prod['stock'])) {
                $stock = (int)$prod['stock'];
                if ($stock <= 5) {
                    $lowStock[] = [
                        'name'  => (string)($prod['name'] ?? $prod['title'] ?? 'Produkt'),
                        'stock' => $stock,
                    ];
                }
            }
        }

        $orderCount = count($orders);
        $validOrders = max(0, $orderCount - $ordersCancelled);
        $aov = $validOrders > 0 ? round(($totalRevenue + $openRevenue) / $validOrders, 2) : 0.0;
        $cancelRatePct = $orderCount > 0 ? round(($ordersCancelled / $orderCount) * 100, 1) : 0.0;
        $conversionRatePct = $rangeUniques > 0 ? round(($validOrders / $rangeUniques) * 100, 2) : 0.0;

        return [
            'products_total'      => count($products),
            'orders_total'        => $orderCount,
            'orders_30d'          => $orders30d,
            'orders_paid'         => $ordersPaid,
            'orders_open'         => $ordersOpen,
            'orders_cancelled'    => $ordersCancelled,
            'revenue_paid'        => round($totalRevenue, 2),
            'revenue_open'        => round($openRevenue, 2),
            'avg_order_value'     => $aov,
            'cancel_rate_pct'     => $cancelRatePct,
            'conversion_rate_pct' => $conversionRatePct,
            'monthly_revenue'     => $monthlyRevenue,
            'invoices_total'      => count($invoices),
            'top_products'        => array_slice($productSales, 0, 8, true),
            'low_stock'           => array_slice($lowStock, 0, 10),
            'inventory_events'    => count($invLog),
        ];
    }

    protected static function collectCommunityStats(array $cmsData): array {
        $rootData = self::getRootDataDir();

        // Forum
        $forum = self::readJsonFile($rootData . '/forum_data.json');
        $threads = $forum['threads'] ?? $forum['topics'] ?? (isset($forum[0]) ? $forum : []);
        $postsCount = 0;
        $topThreads = [];
        if (is_array($threads)) {
            foreach ($threads as $t) {
                if (!is_array($t)) {
                    continue;
                }
                $replies = count($t['replies'] ?? $t['posts'] ?? []);
                $postsCount += 1 + $replies;
                $topThreads[] = [
                    'title'   => (string)($t['title'] ?? 'Thema'),
                    'replies' => $replies,
                    'views'   => (int)($t['views'] ?? 0),
                ];
            }
        }
        usort($topThreads, fn($a, $b) => $b['replies'] <=> $a['replies']);

        // Helpdesk
        $tickets = self::readJsonFile($rootData . '/helpdesk_tickets.json');
        $ticketsOpen = 0;
        $ticketsClosed = 0;
        foreach ($tickets as $tk) {
            if (!is_array($tk)) {
                continue;
            }
            $st = strtolower((string)($tk['status'] ?? 'open'));
            if (in_array($st, ['closed', 'resolved', 'done', 'geschlossen', 'gelöst'], true)) {
                $ticketsClosed++;
            } else {
                $ticketsOpen++;
            }
        }

        // Polls
        $pollsFile = self::getPluginsBaseDir() . '/weave-polls/data/polls_data.json';
        $votesFile = self::getPluginsBaseDir() . '/weave-polls/data/polls_votes.json';
        $polls = self::readJsonFile($pollsFile);
        $votes = self::readJsonFile($votesFile);
        $activePolls = 0;
        foreach ($polls as $pl) {
            if (is_array($pl) && ($pl['status'] ?? '') === 'active') {
                $activePolls++;
            }
        }

        // Inbox
        $inbox = $cmsData['inbox'] ?? [];
        $inboxUnread = 0;
        foreach ($inbox as $msg) {
            if (is_array($msg) && empty($msg['read']) && ($msg['status'] ?? '') !== 'read') {
                $inboxUnread++;
            }
        }

        // Games
        $players = self::readJsonFile($rootData . '/games_players.json');
        $servers = self::readJsonFile($rootData . '/games_servers.json');
        $onlinePlayers = 0;
        $onlineServers = 0;
        foreach ($servers as $srv) {
            if (!is_array($srv)) {
                continue;
            }
            $isOnline = !empty($srv['online']) || strtolower((string)($srv['status'] ?? '')) === 'online';
            if ($isOnline) {
                $onlineServers++;
            }
            $onlinePlayers += (int)($srv['players_online'] ?? $srv['player_count'] ?? 0);
        }

        return [
            'forum_threads'    => is_array($threads) ? count($threads) : 0,
            'forum_posts'      => $postsCount,
            'top_threads'      => array_slice($topThreads, 0, 5),
            'tickets_total'    => count($tickets),
            'tickets_open'     => $ticketsOpen,
            'tickets_closed'   => $ticketsClosed,
            'polls_total'      => count($polls),
            'polls_active'     => $activePolls,
            'polls_votes'      => count($votes),
            'inbox_total'      => count($inbox),
            'inbox_unread'     => $inboxUnread,
            'games_players'    => count($players),
            'games_servers'    => count($servers),
            'games_online_srv' => $onlineServers,
            'games_online_pl'  => $onlinePlayers,
        ];
    }

    protected static function collectFleamarketStats(): array {
        $raw = self::readJsonFile(self::getPluginsBaseDir() . '/weave-fleamarket/data/fleamarket_data.json');
        $items = $raw['items'] ?? $raw['listings'] ?? (isset($raw[0]) ? $raw : []);
        $active = 0;
        $sold = 0;
        $categories = [];
        if (is_array($items)) {
            foreach ($items as $it) {
                if (!is_array($it)) {
                    continue;
                }
                $st = strtolower((string)($it['status'] ?? 'active'));
                if (in_array($st, ['sold', 'verkauft', 'archived', 'closed'], true)) {
                    $sold++;
                } else {
                    $active++;
                }
                $cat = trim((string)($it['category'] ?? 'Sonstiges'));
                if ($cat !== '') {
                    $categories[$cat] = ($categories[$cat] ?? 0) + 1;
                }
            }
        }
        arsort($categories);
        return [
            'total'      => is_array($items) ? count($items) : 0,
            'active'     => $active,
            'sold'       => $sold,
            'categories' => array_slice($categories, 0, 8, true),
        ];
    }

    protected static function collectCalendarStats(): array {
        $calDir = self::getPluginsBaseDir() . '/weave-calendar/data';
        $raw = self::readJsonFile($calDir . '/calendar_data.json');
        $reminders = self::readJsonFile($calDir . '/calendar_reminders.json');
        $events = $raw['events'] ?? (isset($raw[0]) ? $raw : []);
        $today = date('Y-m-d');
        $upcoming = 0;
        $past = 0;
        if (is_array($events)) {
            foreach ($events as $ev) {
                if (!is_array($ev)) {
                    continue;
                }
                $start = substr((string)($ev['start'] ?? $ev['date'] ?? ''), 0, 10);
                if ($start >= $today) {
                    $upcoming++;
                } else {
                    $past++;
                }
            }
        }
        return [
            'events_total'    => is_array($events) ? count($events) : 0,
            'events_upcoming' => $upcoming,
            'events_past'     => $past,
            'reminders_total' => count($reminders),
        ];
    }

    protected static function collectWorkshopsStats(array $cmsData): array {
        $active = $cmsData['courses'] ?? [];
        $past = $cmsData['past_courses'] ?? [];
        $bookings = 0;
        foreach ($active as $c) {
            if (is_array($c)) {
                $bookings += (int)($c['booked'] ?? $c['participants_count'] ?? count($c['participants'] ?? []));
            }
        }
        return [
            'active_courses' => count($active),
            'past_courses'   => count($past),
            'bookings_total' => $bookings,
        ];
    }

    protected static function collectSecurityStats(array $cmsData = []): array {
        $rateLimits = self::readJsonFile(self::getRootDataDir() . '/rate_limits.json');
        $logsDir = self::getLogsDir();
        $logFiles = 0;
        $recentWarnings = 0;
        $recentErrors = 0;

        if (is_dir($logsDir)) {
            $files = @glob($logsDir . '/*.log') ?: [];
            $logFiles = count($files);
            foreach (array_slice($files, -5) as $f) {
                $size = @filesize($f);
                if ($size === false || $size === 0) {
                    continue;
                }
                $fh = @fopen($f, 'rb');
                if ($fh === false) {
                    continue;
                }
                if ($size > 262144) {
                    @fseek($fh, -262144, SEEK_END);
                }
                $content = (string)@stream_get_contents($fh);
                @fclose($fh);
                if ($content !== '') {
                    $recentWarnings += preg_match_all('/\b(WARN|WARNING)\b/i', $content);
                    $recentErrors += preg_match_all('/\b(ERROR|CRITICAL|FATAL|FAIL)\b/i', $content);
                }
            }
        }

        // Benutzer & 2FA-Quote
        $users = $cmsData['users'] ?? [];
        $usersTotal = count($users);
        $users2fa = 0;
        $roleCounts = [];
        foreach ($users as $u) {
            if (!is_array($u)) {
                continue;
            }
            $role = (string)($u['role'] ?? 'editor');
            $roleCounts[$role] = ($roleCounts[$role] ?? 0) + 1;
            if (!empty($u['totp_enabled']) || !empty($u['totp_secret']) || !empty($u['2fa_enabled'])) {
                $users2fa++;
            }
        }
        $totpPct = $usersTotal > 0 ? round(($users2fa / $usersTotal) * 100, 1) : 0.0;

        // Backups prüfen
        $backupsDir = self::getBackupsDir();
        $backupCount = 0;
        $latestBackupName = null;
        $latestBackupTs = 0;
        if (is_dir($backupsDir)) {
            $bFiles = array_merge(
                @glob($backupsDir . '/*.zip') ?: [],
                @glob($backupsDir . '/*.json') ?: []
            );
            $backupCount = count($bFiles);
            foreach ($bFiles as $bf) {
                $mt = @filemtime($bf) ?: 0;
                if ($mt > $latestBackupTs) {
                    $latestBackupTs = $mt;
                    $latestBackupName = basename($bf);
                }
            }
        }
        $backupAgeDays = $latestBackupTs > 0 ? max(0, (int)floor((time() - $latestBackupTs) / 86400)) : null;

        return [
            'rate_limit_entries' => count($rateLimits),
            'log_files'          => $logFiles,
            'log_warnings'       => $recentWarnings,
            'log_errors'         => $recentErrors,
            'users_total'        => $usersTotal,
            'users_2fa'          => $users2fa,
            'users_2fa_pct'      => $totpPct,
            'user_roles'         => $roleCounts,
            'backup_count'       => $backupCount,
            'latest_backup'      => $latestBackupName,
            'backup_age_days'    => $backupAgeDays,
            'api_tokens_total'   => count($cmsData['api_tokens'] ?? []),
            'webhooks_total'     => count($cmsData['webhooks'] ?? []),
        ];
    }

    /**
     * Liefert die verfügbaren Plugin-Auswertungsreiter abhängig von den aktivierten Plugins.
     */
    public static function getAvailableSubtabs(array $cmsData): array {
        $isActive = static function (string $slug) use ($cmsData): bool {
            if (class_exists('PluginManager')) {
                return PluginManager::isPluginActive($slug, $cmsData);
            }
            $active = $cmsData['plugins']['active'] ?? [];
            return in_array($slug, is_array($active) ? $active : [], true);
        };

        $tr = static fn(string $key, string $fallback): string => function_exists('__a') ? __a($key, $fallback) : $fallback;

        $tabs = [
            'traffic' => ['icon' => 'trending_up', 'label' => $tr('admin.analytics.tab_traffic', 'Traffic & Suche')],
            'content' => ['icon' => 'article', 'label' => $tr('admin.analytics.tab_content', 'Inhalte & SEO')],
        ];

        if ($isActive('weave-shop') || $isActive('weave-inventory')) {
            $tabs['plugin_shop'] = ['icon' => 'storefront', 'label' => $tr('admin.analytics.tab_shop', 'Shop & Lager')];
        }
        if ($isActive('weave-downloads')) {
            $tabs['plugin_downloads'] = ['icon' => 'file_download', 'label' => $tr('admin.analytics.tab_downloads', 'Downloads')];
        }
        if ($isActive('weave-forum') || $isActive('weave-forum-users')) {
            $tabs['plugin_forum'] = ['icon' => 'forum', 'label' => $tr('admin.analytics.tab_forum', 'Forum')];
        }
        if ($isActive('weave-helpdesk')) {
            $tabs['plugin_helpdesk'] = ['icon' => 'support_agent', 'label' => $tr('admin.analytics.tab_helpdesk', 'Helpdesk')];
        }
        if ($isActive('weave-polls')) {
            $tabs['plugin_polls'] = ['icon' => 'poll', 'label' => $tr('admin.analytics.tab_polls', 'Umfragen')];
        }
        if ($isActive('weave-fleamarket')) {
            $tabs['plugin_fleamarket'] = ['icon' => 'local_offer', 'label' => $tr('admin.analytics.tab_fleamarket', 'Flohmarkt')];
        }
        if ($isActive('weave-calendar')) {
            $tabs['plugin_calendar'] = ['icon' => 'calendar_month', 'label' => $tr('admin.analytics.tab_calendar', 'Kalender')];
        }
        if ($isActive('weave-workshops')) {
            $tabs['plugin_workshops'] = ['icon' => 'school', 'label' => $tr('admin.analytics.tab_workshops', 'Workshops')];
        }
        if ($isActive('weave-games')) {
            $tabs['plugin_games'] = ['icon' => 'sports_esports', 'label' => $tr('admin.analytics.tab_games', 'Games')];
        }

        $tabs['tech_security'] = ['icon' => 'shield', 'label' => $tr('admin.analytics.tab_tech_security', 'Technik & Sicherheit')];
        $tabs['settings'] = ['icon' => 'tune', 'label' => $tr('admin.analytics.tab_settings', 'Einstellungen & Reset')];

        return $tabs;
    }

    public static function exportCsv(array $cmsData, string $range = '30d'): string {
        $report = self::buildFullReport($cmsData, $range);
        $lines = [];
        $csvLine = static function (array $cols): string {
            $escaped = array_map(static function ($v) {
                $str = (string)$v;
                if ($str !== '' && !is_numeric($v) && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                    $str = "'" . $str;
                }
                $s = str_replace('"', '""', $str);
                return '"' . $s . '"';
            }, $cols);
            return implode(';', $escaped);
        };

        $lines[] = $csvLine(['Kategorie', 'Kennzahl', 'Wert']);
        $t = $report['traffic'];
        $lines[] = $csvLine(['Traffic', 'Seitenaufrufe Gesamt', $t['total_views']]);
        $lines[] = $csvLine(['Traffic', 'Eindeutige Besucher Gesamt', $t['total_uniques']]);
        $lines[] = $csvLine(['Traffic', 'Aufrufe Zeitraum (' . $range . ')', $t['range_views']]);
        $lines[] = $csvLine(['Traffic', 'Eindeutige Besucher Zeitraum', $t['range_uniques']]);
        $lines[] = $csvLine(['Traffic', 'Wachstum 7 Tage (%)', $t['growth_7d_pct']]);
        $lines[] = $csvLine(['Traffic', 'Seiten pro Besucher', number_format($t['views_per_visitor'], 2, ',', '.')]);

        $s = $report['shop'];
        $lines[] = $csvLine(['Shop', 'Bestellungen Gesamt', $s['orders_total']]);
        $lines[] = $csvLine(['Shop', 'Bezahlter Umsatz (EUR)', number_format($s['revenue_paid'], 2, ',', '.')]);
        $lines[] = $csvLine(['Shop', 'Offener Umsatz (EUR)', number_format($s['revenue_open'], 2, ',', '.')]);
        $lines[] = $csvLine(['Shop', 'Ø Bestellwert (EUR)', number_format($s['avg_order_value'], 2, ',', '.')]);
        $lines[] = $csvLine(['Shop', 'Konversionsrate (%)', number_format($s['conversion_rate_pct'], 2, ',', '.')]);
        $lines[] = $csvLine(['Shop', 'Stornoquote (%)', number_format($s['cancel_rate_pct'], 1, ',', '.')]);

        $c = $report['community'];
        $lines[] = $csvLine(['Community', 'Forum-Themen', $c['forum_threads']]);
        $lines[] = $csvLine(['Community', 'Offene Helpdesk-Tickets', $c['tickets_open']]);
        $lines[] = $csvLine(['Community', 'Abgegebene Umfrage-Stimmen', $c['polls_votes']]);
        $lines[] = $csvLine(['Community', 'Registrierte Games-Spieler', $c['games_players']]);

        $fm = $report['fleamarket'];
        $cal = $report['calendar'];
        $ws = $report['workshops'];
        $sec = $report['security'];
        $lines[] = $csvLine(['Flohmarkt', 'Aktive / Verkaufte Inserate', $fm['active'] . ' / ' . $fm['sold']]);
        $lines[] = $csvLine(['Kalender', 'Anstehende / Vergangene Termine', $cal['events_upcoming'] . ' / ' . $cal['events_past']]);
        $lines[] = $csvLine(['Workshops', 'Aktive Kurse / Anmeldungen', $ws['active_courses'] . ' / ' . $ws['bookings_total']]);
        $lines[] = $csvLine(['Sicherheit', '2FA-Quote (%)', number_format($sec['users_2fa_pct'], 1, ',', '.')]);
        $lines[] = $csvLine(['Sicherheit', 'Letztes Backup Alter (Tage)', $sec['backup_age_days'] ?? 'keins']);

        $lines[] = '';
        $lines[] = $csvLine(['Datum', 'Seitenaufrufe', 'Eindeutige Besucher']);
        foreach ($t['series'] as $row) {
            $lines[] = $csvLine([$row['date'], $row['views'], $row['uniques']]);
        }

        $lines[] = '';
        $lines[] = $csvLine(['Top-Seite / Ziel', 'Aufrufe', '']);
        foreach ($t['top_pages'] as $page => $cnt) {
            $lines[] = $csvLine([$page, $cnt, '']);
        }

        return implode("\r\n", $lines) . "\r\n";
    }

    public static function exportJson(array $cmsData, string $range = '30d'): string {
        return json_encode(self::buildFullReport($cmsData, $range), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) ?: '{}';
    }
}
