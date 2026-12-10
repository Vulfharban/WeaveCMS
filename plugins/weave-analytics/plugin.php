<?php
/**
 * ============================================================================
 * Weave Analytics – Einstiegspunkt (plugins/weave-analytics/plugin.php)
 * ============================================================================
 */

if (!defined('WEAVE_VERSION') && !defined('DEFAULT_ADMIN_PASSWORD') && !class_exists('PluginManager')) {
    exit;
}

require_once __DIR__ . '/AnalyticsManager.php';

// 1. Admin-Aktionen & Exporte (CSV / JSON / Einstellungen / Reset)
if (!empty($_SESSION['admin_logged_in']) && !(class_exists('SandboxManager') && SandboxManager::isDemoActive())) {
    if (isset($_GET['action']) && in_array($_GET['action'], ['analytics_export_csv', 'analytics_export_json'], true)) {
        $csrf = (string)($_GET['csrf_token'] ?? '');
        if (hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
            $range = (string)($_GET['analytics_range'] ?? '30d');
            if (!in_array($range, ['7d', '30d', 'all'], true)) {
                $range = '30d';
            }
            $cmsData = (isset($GLOBALS['data']) && is_array($GLOBALS['data']))
                ? $GLOBALS['data']
                : (function_exists('load_data') ? load_data(dirname(__DIR__, 2) . '/data.json', []) : []);
            if ($_GET['action'] === 'analytics_export_csv') {
                header('Content-Type: text/csv; charset=UTF-8');
                header('Content-Disposition: attachment; filename="weave-analytics-' . $range . '.csv"');
                echo "\xEF\xBB\xBF" . AnalyticsManager::exportCsv($cmsData, $range);
            } else {
                header('Content-Type: application/json; charset=UTF-8');
                header('Content-Disposition: attachment; filename="weave-analytics-' . $range . '.json"');
                echo AnalyticsManager::exportJson($cmsData, $range);
            }
            exit;
        }
    }

    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['action'])) {
        $action = (string)$_POST['action'];
        if (in_array($action, ['analytics_save_config', 'analytics_reset_data'], true)) {
            $csrf = (string)($_POST['csrf_token'] ?? '');
            if (hash_equals($_SESSION['csrf_token'] ?? '', $csrf)) {
                if ($action === 'analytics_save_config') {
                    AnalyticsManager::saveConfig($_POST);
                    $_SESSION['weave_analytics_admin_msg'] = [
                        'ok'   => true,
                        'text' => function_exists('__a') ? __a('admin.analytics.msg_saved', 'Analytics-Einstellungen gespeichert.') : 'Analytics-Einstellungen gespeichert.',
                    ];
                } else {
                    AnalyticsManager::resetAnalyticsData();
                    $_SESSION['weave_analytics_admin_msg'] = [
                        'ok'   => true,
                        'text' => function_exists('__a') ? __a('admin.analytics.msg_reset', 'Alle erfassten Analytics-Daten wurden zurückgesetzt.') : 'Alle erfassten Analytics-Daten wurden zurückgesetzt.',
                    ];
                }
                $redirectTarget = !empty($_POST['analytics_from_page'])
                    ? '?tab=tab-plugin-weave-analytics&analytics_subtab=settings#tab-plugin-weave-analytics'
                    : '?tab=tab-plugins&plugin_settings=weave-analytics#tab-plugins';
                header('Location: ' . $redirectTarget);
                exit;
            }
        }
    }
}

// 2. Vollbild-Reports unter Plugins -> Öffnen (tab-plugin-weave-analytics) & kompakte Einstellungen im Drawer
PluginManager::addAction('admin_render_plugin_page_weave-analytics', function ($data, $csrf_token) {
    require __DIR__ . '/views/admin_dashboard.php';
});
PluginManager::addAction('admin_render_plugin_settings_weave-analytics', function ($data, $csrf_token) {
    require __DIR__ . '/views/admin_settings.php';
});

// 3. Passives, cookieloses Frontend-Tracking bei aktivem Plugin (ohne Admin-/API-Aufrufe)
$scriptName = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
if (
    empty($_SESSION['admin_logged_in'])
    && php_sapi_name() !== 'cli'
    && !defined('WEAVE_ADMIN_CONTEXT')
    && strpos($scriptName, '/admin/') === false
    && strpos($scriptName, '/api/') === false
) {
    $cmsData = $GLOBALS['data'] ?? [];
    if (is_array($cmsData)) {
        AnalyticsManager::recordFrontendHit($cmsData);
    }
}

// 4. Optionaler Shortcode [analytics_counter] für öffentliche Seiten/Footer
PluginManager::addFilter('content_shortcodes', function ($content, $data) {
    if (empty($content) || !is_string($content) || strpos($content, '[analytics_counter]') === false) {
        return $content;
    }
    $report = AnalyticsManager::buildFullReport(is_array($data) ? $data : [], '30d');
    $views = number_format((int)($report['traffic']['total_views'] ?? 0), 0, ',', '.');
    $counterLabel = function_exists('__') ? __('analytics.counter_label', 'Besucheraufrufe') : 'Besucheraufrufe';
    $html = '<span class="weave-analytics-counter" style="display:inline-flex;align-items:center;gap:6px;font-size:0.85rem;">'
        . '<span class="material-icons" style="font-size:16px;">visibility</span>'
        . '<span>' . htmlspecialchars($counterLabel) . ': <strong>' . htmlspecialchars($views) . '</strong></span>'
        . '</span>';
    return str_replace('[analytics_counter]', $html, $content);
});
