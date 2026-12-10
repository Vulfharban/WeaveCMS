<?php
/**
 * Weave Analytics – Admin Dashboard View (mit dynamischen Plugin-Reitern & i18n)
 *
 * @var array $data
 * @var string $csrf_token
 */

if (!defined('WEAVE_VERSION') && !class_exists('AnalyticsManager')) {
    exit;
}

$trA = static fn(string $key, string $fallback, array $params = []): string =>
    function_exists('__a') ? __a($key, $fallback, null, $params) : strtr($fallback, array_combine(array_map(fn($k) => '{' . $k . '}', array_keys($params)), array_values($params)) ?: []);

$range = (string)($_GET['analytics_range'] ?? '30d');
if (!in_array($range, ['7d', '30d', 'all'], true)) {
    $range = '30d';
}

$tabs = AnalyticsManager::getAvailableSubtabs($data);
$subtab = (string)($_GET['analytics_subtab'] ?? 'traffic');
if (!isset($tabs[$subtab])) {
    $subtab = 'traffic';
}

$report = AnalyticsManager::buildFullReport($data, $range);
$cfg = AnalyticsManager::getConfig();
$t = $report['traffic'];
$c = $report['content'];
$s = $report['shop'];
$cm = $report['community'];
$fm = $report['fleamarket'];
$cal = $report['calendar'];
$ws = $report['workshops'];
$sec = $report['security'];

$flash = $_SESSION['weave_analytics_admin_msg'] ?? null;
unset($_SESSION['weave_analytics_admin_msg']);

$baseUrl = '?tab=tab-plugin-weave-analytics&analytics_range=' . urlencode($range);
?>
<div class="weave-analytics-wrap" style="margin-top: 1.25rem;">
    <?php if ($flash): ?>
        <div style="padding: 12px 16px; border-radius: 10px; margin-bottom: 1rem; border: 1px solid <?php echo !empty($flash['ok']) ? 'rgba(16,185,129,0.35)' : 'rgba(239,68,68,0.35)'; ?>; background: <?php echo !empty($flash['ok']) ? 'rgba(16,185,129,0.08)' : 'rgba(239,68,68,0.08)'; ?>; color: var(--text-primary); font-size: 0.9rem;">
            <?php echo htmlspecialchars((string)($flash['text'] ?? '')); ?>
        </div>
    <?php endif; ?>

    <!-- Kopfzeile & Export -->
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:1.25rem; padding:1rem 1.25rem; background:rgba(0,0,0,0.02); border:1px solid var(--border-color); border-radius:14px;">
        <div>
            <h3 style="margin:0 0 4px 0; color:var(--primary); display:flex; align-items:center; gap:8px;">
                <span class="material-icons">analytics</span> <?php echo htmlspecialchars($trA('admin.analytics.title', 'Weave Analytics – Gesamtauswertung')); ?>
            </h3>
            <div style="font-size:0.84rem; color:var(--text-secondary);">
                <?php echo htmlspecialchars($trA('admin.analytics.subtitle', 'Cookielos & DSGVO-konform • Dynamische Reiter je aktiviertem Plugin • Stand: {generated}', ['generated' => $report['generated']])); ?>
            </div>
        </div>
        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
            <?php foreach ([
                '7d'  => $trA('admin.analytics.range_7d', '7 Tage'),
                '30d' => $trA('admin.analytics.range_30d', '30 Tage'),
                'all' => $trA('admin.analytics.range_all', 'Gesamt'),
            ] as $rk => $rl): ?>
                <a href="?tab=tab-plugin-weave-analytics&analytics_subtab=<?php echo urlencode($subtab); ?>&analytics_range=<?php echo urlencode($rk); ?>#tab-plugin-weave-analytics"
                   class="btn <?php echo $range === $rk ? 'btn-primary' : 'btn-outline'; ?>"
                   style="padding:5px 12px; font-size:0.8rem; text-decoration:none;">
                    <?php echo htmlspecialchars($rl); ?>
                </a>
            <?php endforeach; ?>
            <a href="?action=analytics_export_csv&analytics_range=<?php echo urlencode($range); ?>&csrf_token=<?php echo urlencode($csrf_token); ?>"
               class="btn btn-outline" style="padding:5px 12px; font-size:0.8rem; text-decoration:none; display:inline-flex; align-items:center; gap:4px;">
                <span class="material-icons" style="font-size:15px;">table_view</span> CSV
            </a>
            <a href="?action=analytics_export_json&analytics_range=<?php echo urlencode($range); ?>&csrf_token=<?php echo urlencode($csrf_token); ?>"
               class="btn btn-outline" style="padding:5px 12px; font-size:0.8rem; text-decoration:none; display:inline-flex; align-items:center; gap:4px;">
                <span class="material-icons" style="font-size:15px;">data_object</span> JSON
            </a>
        </div>
    </div>

    <!-- KPI-Karten -->
    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(175px, 1fr)); gap:12px; margin-bottom:1.25rem;">
        <div style="padding:1rem; border:1px solid var(--border-color); border-radius:12px; background:var(--card-bg, #fff);">
            <div style="font-size:0.78rem; color:var(--text-secondary);"><?php echo htmlspecialchars($trA('admin.analytics.kpi_today_yesterday', 'Aufrufe Heute / Gestern')); ?></div>
            <div style="font-size:1.45rem; font-weight:800; color:var(--primary); margin:4px 0;"><?php echo number_format($t['today_views'], 0, ',', '.'); ?> <span style="font-size:0.85rem; font-weight:500; color:var(--text-secondary);">/ <?php echo number_format($t['yesterday_views'], 0, ',', '.'); ?></span></div>
            <div style="font-size:0.78rem; color:var(--text-secondary);"><?php echo htmlspecialchars($trA('admin.analytics.kpi_unique_today', 'Eindeutig heute:')); ?> <strong><?php echo number_format($t['today_uniques'], 0, ',', '.'); ?></strong></div>
        </div>
        <div style="padding:1rem; border:1px solid var(--border-color); border-radius:12px; background:var(--card-bg, #fff);">
            <div style="font-size:0.78rem; color:var(--text-secondary);"><?php echo htmlspecialchars($trA('admin.analytics.kpi_range', 'Zeitraum ({range})', ['range' => $range])); ?></div>
            <div style="font-size:1.45rem; font-weight:800; color:var(--primary); margin:4px 0;"><?php echo number_format($t['range_views'], 0, ',', '.'); ?></div>
            <div style="font-size:0.78rem; color:var(--text-secondary);"><?php echo htmlspecialchars($trA('admin.analytics.kpi_pages_per_visitor', 'Seiten/Besucher:')); ?> <strong><?php echo number_format($t['views_per_visitor'], 2, ',', '.'); ?></strong> &bull; 7T: <strong style="color:<?php echo $t['growth_7d_pct'] >= 0 ? '#10b981' : '#ef4444'; ?>;"><?php echo ($t['growth_7d_pct'] >= 0 ? '+' : '') . $t['growth_7d_pct']; ?>%</strong></div>
        </div>
        <a href="<?php echo $baseUrl . '&analytics_subtab=content'; ?>#tab-plugin-weave-analytics" style="padding:1rem; border:1px solid var(--border-color); border-radius:12px; background:var(--card-bg, #fff); text-decoration:none; color:inherit; display:block;">
            <div style="font-size:0.78rem; color:var(--text-secondary);"><?php echo htmlspecialchars($trA('admin.analytics.kpi_seo_quality', 'SEO & Qualität')); ?></div>
            <div style="font-size:1.45rem; font-weight:800; color:<?php echo ($c['pages_missing_meta'] + $c['blog_missing_meta'] + $c['gallery_missing_alt']) > 0 ? '#d97706' : '#10b981'; ?>; margin:4px 0;"><?php echo htmlspecialchars($trA('admin.analytics.kpi_hints', '{count} Hinweise', ['count' => (int)($c['pages_missing_meta'] + $c['blog_missing_meta'] + $c['gallery_missing_alt'])])); ?></div>
            <div style="font-size:0.78rem; color:var(--text-secondary);"><?php echo htmlspecialchars($trA('admin.analytics.kpi_meta_missing', 'Meta fehlt: {count}', ['count' => (int)($c['pages_missing_meta'] + $c['blog_missing_meta'])])); ?> &bull; <?php echo htmlspecialchars($trA('admin.analytics.kpi_alt_missing', 'Alt fehlt: {count}', ['count' => (int)$c['gallery_missing_alt']])); ?></div>
        </a>
        <div style="padding:1rem; border:1px solid var(--border-color); border-radius:12px; background:var(--card-bg, #fff);">
            <div style="font-size:0.78rem; color:var(--text-secondary);"><?php echo htmlspecialchars($trA('admin.analytics.kpi_sec_backups', 'Sicherheit & Backups')); ?></div>
            <div style="font-size:1.45rem; font-weight:800; color:<?php echo ($sec['backup_age_days'] === null || $sec['backup_age_days'] > 7) ? '#d97706' : '#10b981'; ?>; margin:4px 0;"><?php echo $sec['backup_age_days'] !== null ? htmlspecialchars($trA('admin.analytics.kpi_days_old', '{days}T alt', ['days' => (int)$sec['backup_age_days']])) : htmlspecialchars($trA('admin.analytics.kpi_no_backup', 'Kein Backup')); ?></div>
            <div style="font-size:0.78rem; color:var(--text-secondary);"><?php echo htmlspecialchars($trA('admin.analytics.kpi_2fa_rate', '2FA-Quote:')); ?> <strong><?php echo number_format($sec['users_2fa_pct'], 0); ?>%</strong> (<?php echo (int)$sec['users_2fa'] . '/' . (int)$sec['users_total']; ?>)</div>
        </div>
    </div>

    <!-- Dynamische Reiter je aktiviertem Plugin -->
    <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:1.25rem; border-bottom:1px solid var(--border-color); padding-bottom:0.75rem;">
        <?php foreach ($tabs as $tk => $tv): ?>
            <a href="<?php echo $baseUrl . '&analytics_subtab=' . urlencode($tk); ?>#tab-plugin-weave-analytics"
               class="btn <?php echo $subtab === $tk ? 'btn-primary' : 'btn-outline'; ?>"
               style="padding:6px 13px; font-size:0.84rem; text-decoration:none; display:inline-flex; align-items:center; gap:5px;">
                <span class="material-icons" style="font-size:16px;"><?php echo $tv['icon']; ?></span>
                <?php echo htmlspecialchars($tv['label']); ?>
            </a>
        <?php endforeach; ?>
    </div>

    <?php if ($subtab === 'traffic'): ?>
        <!-- Tagesverlauf Balkendiagramm -->
        <div style="padding:1.25rem; border:1px solid var(--border-color); border-radius:12px; margin-bottom:1.25rem;">
            <h4 style="margin:0 0 1rem 0;"><?php echo htmlspecialchars($trA('admin.analytics.daily_trend', 'Tagesverlauf (Aufrufe & eindeutige Besucher)')); ?></h4>
            <?php
            $maxV = 1;
            foreach ($t['series'] as $pt) {
                if ($pt['views'] > $maxV) {
                    $maxV = $pt['views'];
                }
            }
            ?>
            <div style="display:flex; align-items:flex-end; gap:4px; height:140px; padding:8px 4px; border-bottom:1px solid var(--border-color); overflow-x:auto;">
                <?php foreach ($t['series'] as $pt):
                    $hPct = max(3, (int)round(($pt['views'] / $maxV) * 100));
                ?>
                    <div title="<?php echo htmlspecialchars($pt['date'] . ': ' . $pt['views'] . ' / ' . $pt['uniques']); ?>"
                         style="flex:1; min-width:12px; display:flex; flex-direction:column; align-items:center; justify-content:flex-end; height:100%;">
                        <div style="width:100%; max-width:24px; height:<?php echo $hPct; ?>%; background:var(--primary); border-radius:4px 4px 0 0; opacity:0.88;"></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div style="display:flex; justify-content:space-between; font-size:0.75rem; color:var(--text-secondary); margin-top:6px;">
                <span><?php echo !empty($t['series']) ? htmlspecialchars($t['series'][0]['label']) : ''; ?></span>
                <span><?php echo htmlspecialchars($trA('admin.analytics.total_summary', 'Gesamt: {views} Aufrufe / {uniques} eindeutige Besucher', ['views' => number_format($t['total_views'], 0, ',', '.'), 'uniques' => number_format($t['total_uniques'], 0, ',', '.')])); ?></span>
                <span><?php echo !empty($t['series']) ? htmlspecialchars($t['series'][count($t['series']) - 1]['label']) : ''; ?></span>
            </div>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:14px; margin-bottom:1.25rem;">
            <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px;">
                <h4 style="margin:0 0 0.75rem 0;"><?php echo htmlspecialchars($trA('admin.analytics.top_pages', 'Top-Seiten & Artikel')); ?></h4>
                <?php if (empty($t['top_pages'])): ?>
                    <p style="font-size:0.85rem; color:var(--text-secondary); margin:0;"><?php echo htmlspecialchars($trA('admin.analytics.no_views_yet', 'Noch keine Seitenaufrufe erfasst.')); ?></p>
                <?php else: ?>
                    <table style="width:100%; border-collapse:collapse; font-size:0.86rem;">
                        <?php foreach ($t['top_pages'] as $pg => $cnt): ?>
                            <tr style="border-bottom:1px solid var(--border-color);">
                                <td style="padding:5px 4px;"><?php echo htmlspecialchars((string)$pg); ?></td>
                                <td style="padding:5px 4px; text-align:right; font-weight:700;"><?php echo (int)$cnt; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php endif; ?>
            </div>

            <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px;">
                <h4 style="margin:0 0 0.75rem 0;"><?php echo htmlspecialchars($trA('admin.analytics.referrers', 'Herkunft (Referrer)')); ?></h4>
                <?php if (empty($t['top_referrers'])): ?>
                    <p style="font-size:0.85rem; color:var(--text-secondary); margin:0;"><?php echo htmlspecialchars($trA('admin.analytics.no_referrers', 'Noch keine Referrer-Daten vorhanden.')); ?></p>
                <?php else: ?>
                    <table style="width:100%; border-collapse:collapse; font-size:0.86rem;">
                        <?php foreach ($t['top_referrers'] as $rf => $cnt): ?>
                            <tr style="border-bottom:1px solid var(--border-color);">
                                <td style="padding:5px 4px;"><?php echo htmlspecialchars((string)$rf); ?></td>
                                <td style="padding:5px 4px; text-align:right; font-weight:700;"><?php echo (int)$cnt; ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </table>
                <?php endif; ?>
            </div>

            <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px;">
                <h4 style="margin:0 0 0.75rem 0;"><?php echo htmlspecialchars($trA('admin.analytics.search_tags_cats', 'Suchbegriffe, Tags & Kategorien')); ?></h4>
                <div style="font-size:0.84rem; margin-bottom:8px;">
                    <strong><?php echo htmlspecialchars($trA('admin.analytics.top_searches', 'Top-Suchen:')); ?></strong>
                    <?php echo empty($t['top_searches']) ? '—' : htmlspecialchars(implode(', ', array_map(fn($k, $v) => "$k ($v)", array_keys($t['top_searches']), $t['top_searches']))); ?>
                </div>
                <div style="font-size:0.84rem; margin-bottom:8px;">
                    <strong><?php echo htmlspecialchars($trA('admin.analytics.top_tags', 'Beliebte Tags:')); ?></strong>
                    <?php echo empty($t['top_tags']) ? '—' : htmlspecialchars(implode(', ', array_map(fn($k, $v) => "#$k ($v)", array_keys($t['top_tags']), $t['top_tags']))); ?>
                </div>
                <div style="font-size:0.84rem;">
                    <strong><?php echo htmlspecialchars($trA('admin.analytics.categories', 'Kategorien:')); ?></strong>
                    <?php echo empty($t['top_categories']) ? '—' : htmlspecialchars(implode(', ', array_map(fn($k, $v) => "$k ($v)", array_keys($t['top_categories']), $t['top_categories']))); ?>
                </div>
            </div>
        </div>

        <!-- Stundenverteilung & Wochentage -->
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:14px; margin-bottom:1.25rem;">
            <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px;">
                <h4 style="margin:0 0 0.75rem 0;"><?php echo htmlspecialchars($trA('admin.analytics.hourly_title', 'Besuchszeiten nach Uhrzeit (00–23 Uhr)')); ?></h4>
                <?php $maxH = max(1, max($t['hours'] ?: [1])); ?>
                <div style="display:grid; grid-template-columns:repeat(24, 1fr); gap:3px; align-items:end; height:70px;">
                    <?php foreach ($t['hours'] as $hh => $hv):
                        $hp = max(4, (int)round(($hv / $maxH) * 100));
                    ?>
                        <div title="<?php echo htmlspecialchars($hh . ':00 – ' . $hv); ?>" style="display:flex; flex-direction:column; align-items:center; height:100%; justify-content:flex-end;">
                            <div style="width:100%; height:<?php echo $hp; ?>%; background:#3b82f6; border-radius:3px 3px 0 0; opacity:0.8;"></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div style="display:flex; justify-content:space-between; font-size:0.72rem; color:var(--text-secondary); margin-top:4px;">
                    <span>00:00</span><span>06:00</span><span>12:00</span><span>18:00</span><span>23:00</span>
                </div>
            </div>

            <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px;">
                <h4 style="margin:0 0 0.75rem 0;"><?php echo htmlspecialchars($trA('admin.analytics.weekday_title', 'Wochentags-Verteilung (Mo–So)')); ?></h4>
                <?php
                $weekdays = $t['weekdays'] ?? array_fill(1, 7, 0);
                $maxW = max(1, max($weekdays ?: [1]));
                $wdLabels = [
                    1 => $trA('admin.analytics.wd_mon', 'Mo'),
                    2 => $trA('admin.analytics.wd_tue', 'Di'),
                    3 => $trA('admin.analytics.wd_wed', 'Mi'),
                    4 => $trA('admin.analytics.wd_thu', 'Do'),
                    5 => $trA('admin.analytics.wd_fri', 'Fr'),
                    6 => $trA('admin.analytics.wd_sat', 'Sa'),
                    7 => $trA('admin.analytics.wd_sun', 'So'),
                ];
                ?>
                <div style="display:grid; grid-template-columns:repeat(7, 1fr); gap:8px; align-items:end; height:70px;">
                    <?php foreach ($wdLabels as $wdNum => $wdLabel):
                        $wv = (int)($weekdays[$wdNum] ?? 0);
                        $wp = max(4, (int)round(($wv / $maxW) * 100));
                    ?>
                        <div title="<?php echo htmlspecialchars($wdLabel . ': ' . $wv); ?>" style="display:flex; flex-direction:column; align-items:center; height:100%; justify-content:flex-end;">
                            <div style="width:100%; max-width:28px; height:<?php echo $wp; ?>%; background:#10b981; border-radius:4px 4px 0 0; opacity:0.85;"></div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div style="display:grid; grid-template-columns:repeat(7, 1fr); gap:8px; text-align:center; font-size:0.72rem; color:var(--text-secondary); margin-top:4px;">
                    <?php foreach ($wdLabels as $wdLabel): ?>
                        <span><?php echo htmlspecialchars($wdLabel); ?></span>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <?php
        $insights = [];
        $seoTotalMissing = (int)$c['pages_missing_meta'] + (int)$c['blog_missing_meta'] + (int)$c['gallery_missing_alt'];
        $gSeo = $c['global_seo_missing'] ?? ['meta_title' => false, 'meta_description' => false];
        if ($seoTotalMissing > 0 || !empty($gSeo['meta_title']) || !empty($gSeo['meta_description'])) {
            $insights[] = [
                'text'   => $trA('admin.analytics.insight_seo', 'SEO/Alt-Texte unvollständig ({count} Einträge)', ['count' => $seoTotalMissing + (!empty($gSeo['meta_title']) ? 1 : 0) + (!empty($gSeo['meta_description']) ? 1 : 0)]),
                'href'   => $baseUrl . '&analytics_subtab=content#tab-plugin-weave-analytics',
                'onclick'=> '',
            ];
        }
        if ($sec['backup_age_days'] === null || $sec['backup_age_days'] > 7) {
            $insights[] = [
                'text'   => $trA('admin.analytics.insight_backup', 'Backup veraltet oder nicht vorhanden'),
                'href'   => '#tab-security',
                'onclick'=> "switchTab('tab-security'); return false;",
            ];
        }
        if ((int)$sec['users_total'] > 0 && (int)$sec['users_2fa'] < (int)$sec['users_total']) {
            $insights[] = [
                'text'   => $trA('admin.analytics.insight_2fa', '2FA nicht bei allen Benutzern aktiv ({active}/{total})', ['active' => (int)$sec['users_2fa'], 'total' => (int)$sec['users_total']]),
                'href'   => '#tab-users',
                'onclick'=> "switchTab('tab-users'); return false;",
            ];
        }
        if ((int)$cm['inbox_unread'] > 0) {
            $insights[] = [
                'text'   => $trA('admin.analytics.insight_inbox', '{count} ungelesene Kontaktanfragen', ['count' => (int)$cm['inbox_unread']]),
                'href'   => '#tab-inbox',
                'onclick'=> "switchTab('tab-inbox'); return false;",
            ];
        }
        if (isset($tabs['plugin_shop']) && !empty($s['low_stock'])) {
            $insights[] = [
                'text'   => $trA('admin.analytics.insight_low_stock', '{count} Shop-Produkte mit niedrigem Lagerbestand', ['count' => count($s['low_stock'])]),
                'href'   => '#tab-plugin-weave-shop',
                'onclick'=> "switchTab('tab-plugin-weave-shop'); return false;",
            ];
        }
        ?>
        <?php if (!empty($insights) || !empty($t['not_found'])): ?>
            <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:14px;">
                <?php if (!empty($insights)): ?>
                    <div style="padding:1.1rem; border:1px solid rgba(245,158,11,0.35); background:rgba(245,158,11,0.04); border-radius:12px;">
                        <h4 style="margin:0 0 0.75rem 0; color:#b45309;"><?php echo htmlspecialchars($trA('admin.analytics.insights_title', 'Handlungsempfehlungen')); ?></h4>
                        <ul style="margin:0; padding-left:18px; display:grid; gap:6px; font-size:0.86rem;">
                            <?php foreach ($insights as $ins): ?>
                                <li>
                                    <a href="<?php echo htmlspecialchars($ins['href']); ?>"
                                       <?php if ($ins['onclick'] !== ''): ?>onclick="<?php echo htmlspecialchars($ins['onclick']); ?>"<?php endif; ?>
                                       style="color:var(--primary); font-weight:600; text-decoration:underline;">
                                        <?php echo htmlspecialchars($ins['text']); ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
                <?php if (!empty($t['not_found'])): ?>
                    <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px;">
                        <h4 style="margin:0 0 0.75rem 0;"><?php echo htmlspecialchars($trA('admin.analytics.top_404', 'Häufigste 404-Aufrufe')); ?></h4>
                        <ul style="margin:0; padding-left:18px; display:grid; gap:4px; font-size:0.84rem;">
                            <?php foreach (array_slice($t['not_found'], 0, 8, true) as $nf => $info): ?>
                                <li><code><?php echo htmlspecialchars((string)$nf); ?></code> (<?php echo (int)($info['count'] ?? 0); ?>×, <?php echo htmlspecialchars((string)($info['last_seen'] ?? '')); ?>)</li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    <?php elseif ($subtab === 'content'): ?>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:14px;">
            <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px;">
                <h4 style="margin:0 0 0.75rem 0;"><?php echo htmlspecialchars($trA('admin.analytics.content_media', 'Inhaltsbestand & Mediathek')); ?></h4>
                <table style="width:100%; border-collapse:collapse; font-size:0.88rem;">
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Pages</td><td style="text-align:right; font-weight:700;"><?php echo (int)$c['pages_total']; ?></td></tr>
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Blog (Pub / Draft / Sched)</td><td style="text-align:right; font-weight:700;"><?php echo (int)$c['blog_published'] . ' / ' . (int)$c['blog_drafts'] . ' / ' . (int)$c['blog_scheduled']; ?></td></tr>
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Gallery / FAQs</td><td style="text-align:right; font-weight:700;"><?php echo (int)$c['gallery_total'] . ' / ' . (int)$c['faqs_total']; ?></td></tr>
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Inbox (Unread / Total)</td><td style="text-align:right; font-weight:700;"><?php echo (int)$cm['inbox_unread'] . ' / ' . (int)$cm['inbox_total']; ?></td></tr>
                    <tr><td style="padding:6px 4px;">Media</td><td style="text-align:right; font-weight:700;"><?php echo (int)$c['media_files']; ?> (<?php echo number_format($c['media_mb'], 2, ',', '.'); ?> MB)</td></tr>
                </table>
            </div>

            <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px;">
                <h4 style="margin:0 0 0.75rem 0;"><?php echo htmlspecialchars($trA('admin.analytics.seo_audit', 'SEO- & Barrierefreiheits-Audit')); ?></h4>
                <table style="width:100%; border-collapse:collapse; font-size:0.88rem; margin-bottom:10px;">
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;"><?php echo htmlspecialchars($trA('admin.analytics.kpi_meta_missing', 'Meta fehlt: {count}', ['count' => ''])); ?> (Pages)</td><td style="text-align:right; font-weight:700; color:<?php echo $c['pages_missing_meta'] > 0 ? '#d97706' : '#10b981'; ?>;"><?php echo (int)$c['pages_missing_meta']; ?></td></tr>
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;"><?php echo htmlspecialchars($trA('admin.analytics.kpi_meta_missing', 'Meta fehlt: {count}', ['count' => ''])); ?> (Blog)</td><td style="text-align:right; font-weight:700; color:<?php echo $c['blog_missing_meta'] > 0 ? '#d97706' : '#10b981'; ?>;"><?php echo (int)$c['blog_missing_meta']; ?></td></tr>
                    <tr><td style="padding:6px 4px;"><?php echo htmlspecialchars($trA('admin.analytics.kpi_alt_missing', 'Alt fehlt: {count}', ['count' => ''])); ?> (Gallery)</td><td style="text-align:right; font-weight:700; color:<?php echo $c['gallery_missing_alt'] > 0 ? '#d97706' : '#10b981'; ?>;"><?php echo (int)$c['gallery_missing_alt']; ?></td></tr>
                </table>
                <?php if (!empty($c['blog_categories'])): ?>
                    <div style="font-size:0.84rem; margin-bottom:10px;"><strong><?php echo htmlspecialchars($trA('admin.analytics.categories', 'Kategorien:')); ?></strong> <?php echo htmlspecialchars(implode(', ', array_map(fn($k, $v) => "$k ($v)", array_keys($c['blog_categories']), $c['blog_categories']))); ?></div>
                <?php endif; ?>

                <?php
                $gSeo = $c['global_seo_missing'] ?? ['meta_title' => false, 'meta_description' => false];
                $pagesMissingList = $c['pages_missing_meta_list'] ?? [];
                $blogMissingList = $c['blog_missing_meta_list'] ?? [];
                $galleryMissingList = $c['gallery_missing_alt_list'] ?? [];
                ?>
                <?php if (!empty($gSeo['meta_title']) || !empty($gSeo['meta_description'])): ?>
                    <div style="margin-top:8px; padding:8px 10px; border-radius:8px; background:rgba(245,158,11,0.08); font-size:0.83rem; display:flex; justify-content:space-between; align-items:center; gap:8px; flex-wrap:wrap;">
                        <span>
                            <strong><?php echo htmlspecialchars($trA('admin.analytics.global_seo_label', 'Globales SEO:')); ?></strong>
                            <?php
                            $missingParts = [];
                            if (!empty($gSeo['meta_title'])) $missingParts[] = 'Meta-Title';
                            if (!empty($gSeo['meta_description'])) $missingParts[] = 'Meta-Description';
                            echo htmlspecialchars(implode(', ', $missingParts));
                            ?>
                        </span>
                        <button type="button" class="btn btn-outline" onclick="switchTab('tab-seo')" style="padding:3px 9px; font-size:0.76rem;"><?php echo htmlspecialchars($trA('admin.analytics.btn_edit', 'Bearbeiten')); ?></button>
                    </div>
                <?php endif; ?>

                <?php if (!empty($pagesMissingList)): ?>
                    <div style="margin-top:10px; font-size:0.83rem;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                            <strong><?php echo htmlspecialchars($trA('admin.analytics.missing_pages_list', 'Seiten ohne Meta-Description:')); ?></strong>
                            <button type="button" class="btn btn-outline" onclick="switchTab('tab-pages')" style="padding:2px 8px; font-size:0.75rem;"><?php echo htmlspecialchars($trA('admin.analytics.btn_edit', 'Bearbeiten')); ?></button>
                        </div>
                        <ul style="margin:0; padding-left:18px; display:grid; gap:2px;">
                            <?php foreach ($pagesMissingList as $pm): ?>
                                <li><?php echo htmlspecialchars((string)$pm['title']); ?><?php if (!empty($pm['slug'])): ?> <code>?page=<?php echo htmlspecialchars((string)$pm['slug']); ?></code><?php endif; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if (!empty($blogMissingList)): ?>
                    <div style="margin-top:10px; font-size:0.83rem;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                            <strong><?php echo htmlspecialchars($trA('admin.analytics.missing_blog_list', 'Blog-Beiträge ohne Meta-Description:')); ?></strong>
                            <button type="button" class="btn btn-outline" onclick="switchTab('tab-blog')" style="padding:2px 8px; font-size:0.75rem;"><?php echo htmlspecialchars($trA('admin.analytics.btn_edit', 'Bearbeiten')); ?></button>
                        </div>
                        <ul style="margin:0; padding-left:18px; display:grid; gap:2px;">
                            <?php foreach ($blogMissingList as $bm): ?>
                                <li><?php echo htmlspecialchars((string)$bm['title']); ?><?php if (!empty($bm['slug'])): ?> <code><?php echo htmlspecialchars((string)$bm['slug']); ?></code><?php endif; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if (!empty($galleryMissingList)): ?>
                    <div style="margin-top:10px; font-size:0.83rem;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:4px;">
                            <strong><?php echo htmlspecialchars($trA('admin.analytics.missing_gallery_list', 'Galerie-Bilder ohne Alt-Text:')); ?></strong>
                            <button type="button" class="btn btn-outline" onclick="switchTab('tab-gallery')" style="padding:2px 8px; font-size:0.75rem;"><?php echo htmlspecialchars($trA('admin.analytics.btn_edit', 'Bearbeiten')); ?></button>
                        </div>
                        <ul style="margin:0; padding-left:18px; display:grid; gap:2px;">
                            <?php foreach ($galleryMissingList as $gm): ?>
                                <li><code><?php echo htmlspecialchars((string)$gm['label']); ?></code><?php if (!empty($gm['category'])): ?> (<?php echo htmlspecialchars((string)$gm['category']); ?>)<?php endif; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    <?php elseif ($subtab === 'plugin_shop'): ?>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:14px;">
            <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px;">
                <h4 style="margin:0 0 0.75rem 0;"><?php echo htmlspecialchars($trA('admin.analytics.shop_metrics', 'Shop-Kennzahlen & Konversion')); ?></h4>
                <table style="width:100%; border-collapse:collapse; font-size:0.88rem; margin-bottom:0.75rem;">
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:5px 4px;">Products / Invoices</td><td style="text-align:right; font-weight:700;"><?php echo (int)$s['products_total'] . ' / ' . (int)$s['invoices_total']; ?></td></tr>
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:5px 4px;">Orders (Paid / Open / Cancel)</td><td style="text-align:right; font-weight:700;"><?php echo (int)$s['orders_paid'] . ' / ' . (int)$s['orders_open'] . ' / ' . (int)$s['orders_cancelled']; ?></td></tr>
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:5px 4px;">Revenue (Paid / Open)</td><td style="text-align:right; font-weight:700;"><?php echo number_format($s['revenue_paid'], 2, ',', '.'); ?> € / <?php echo number_format($s['revenue_open'], 2, ',', '.'); ?> €</td></tr>
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:5px 4px;">AOV / Conversion</td><td style="text-align:right; font-weight:700;"><?php echo number_format($s['avg_order_value'], 2, ',', '.'); ?> € / <?php echo number_format($s['conversion_rate_pct'], 2, ',', '.'); ?>%</td></tr>
                    <tr><td style="padding:5px 4px;">Cancel Rate / Inventory Log</td><td style="text-align:right; font-weight:700;"><?php echo number_format($s['cancel_rate_pct'], 1, ',', '.'); ?>% / <?php echo (int)$s['inventory_events']; ?></td></tr>
                </table>
                <?php if (!empty($s['low_stock'])): ?>
                    <div style="font-size:0.82rem; color:#d97706;"><strong>Low stock:</strong> <?php echo htmlspecialchars(implode(', ', array_map(fn($ls) => $ls['name'] . ' (' . $ls['stock'] . ')', $s['low_stock']))); ?></div>
                <?php endif; ?>
            </div>
            <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px;">
                <h4 style="margin:0 0 0.75rem 0;"><?php echo htmlspecialchars($trA('admin.analytics.monthly_bestsellers', 'Monatsumsatz & Bestseller')); ?></h4>
                <?php if (!empty($s['monthly_revenue'])): ?>
                    <table style="width:100%; border-collapse:collapse; font-size:0.86rem; margin-bottom:10px;">
                        <?php foreach ($s['monthly_revenue'] as $ym => $rev): ?>
                            <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:4px;"><?php echo htmlspecialchars((string)$ym); ?></td><td style="padding:4px; text-align:right; font-weight:700;"><?php echo number_format((float)$rev, 2, ',', '.'); ?> €</td></tr>
                        <?php endforeach; ?>
                    </table>
                <?php endif; ?>
                <?php if (!empty($s['top_products'])): ?>
                    <ul style="margin:4px 0 0 18px; font-size:0.84rem;">
                        <?php foreach ($s['top_products'] as $pn => $ps): ?>
                            <li><?php echo htmlspecialchars((string)$pn); ?> (<?php echo (int)$ps['qty']; ?>×, <?php echo number_format($ps['revenue'], 2, ',', '.'); ?> €)</li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

    <?php elseif ($subtab === 'plugin_downloads'): ?>
        <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px;">
            <h4 style="margin:0 0 0.75rem 0;"><?php echo htmlspecialchars($trA('admin.analytics.downloads_title', 'Download-Center ({files} Dateien, {total} Downloads gesamt)', ['files' => (int)$c['downloads_files'], 'total' => number_format($c['downloads_total'], 0, ',', '.')])); ?></h4>
            <table style="width:100%; border-collapse:collapse; font-size:0.88rem;">
                <?php foreach ($c['top_downloads'] as $dl): ?>
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;"><?php echo htmlspecialchars((string)$dl['title']); ?></td><td style="padding:6px 4px; text-align:right; font-weight:700;"><?php echo (int)$dl['count']; ?></td></tr>
                <?php endforeach; ?>
            </table>
        </div>

    <?php elseif ($subtab === 'plugin_forum'): ?>
        <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px;">
            <h4 style="margin:0 0 0.75rem 0;"><?php echo htmlspecialchars($trA('admin.analytics.forum_title', 'Forum-Auswertung ({threads} Themen, {posts} Beiträge)', ['threads' => (int)$cm['forum_threads'], 'posts' => (int)$cm['forum_posts']])); ?></h4>
            <table style="width:100%; border-collapse:collapse; font-size:0.88rem;">
                <?php foreach ($cm['top_threads'] as $th): ?>
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;"><?php echo htmlspecialchars((string)$th['title']); ?></td><td style="padding:6px 4px; text-align:right; font-weight:700;"><?php echo (int)$th['replies']; ?> / <?php echo (int)$th['views']; ?></td></tr>
                <?php endforeach; ?>
            </table>
        </div>

    <?php elseif ($subtab === 'plugin_helpdesk'): ?>
        <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px; max-width:460px;">
            <h4 style="margin:0 0 0.75rem 0;"><?php echo htmlspecialchars($trA('admin.analytics.helpdesk_title', 'Helpdesk & Support')); ?></h4>
            <table style="width:100%; border-collapse:collapse; font-size:0.88rem;">
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Total</td><td style="text-align:right; font-weight:700;"><?php echo (int)$cm['tickets_total']; ?></td></tr>
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Open</td><td style="text-align:right; font-weight:700; color:#d97706;"><?php echo (int)$cm['tickets_open']; ?></td></tr>
                <tr><td style="padding:6px 4px;">Closed</td><td style="text-align:right; font-weight:700; color:#10b981;"><?php echo (int)$cm['tickets_closed']; ?></td></tr>
            </table>
        </div>

    <?php elseif ($subtab === 'plugin_polls'): ?>
        <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px; max-width:460px;">
            <h4 style="margin:0 0 0.75rem 0;"><?php echo htmlspecialchars($trA('admin.analytics.polls_title', 'Umfragen (Weave Polls)')); ?></h4>
            <table style="width:100%; border-collapse:collapse; font-size:0.88rem;">
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Active</td><td style="text-align:right; font-weight:700;"><?php echo (int)$cm['polls_active']; ?></td></tr>
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Total</td><td style="text-align:right; font-weight:700;"><?php echo (int)$cm['polls_total']; ?></td></tr>
                <tr><td style="padding:6px 4px;">Votes</td><td style="text-align:right; font-weight:700;"><?php echo (int)$cm['polls_votes']; ?></td></tr>
            </table>
        </div>

    <?php elseif ($subtab === 'plugin_fleamarket'): ?>
        <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px; max-width:520px;">
            <h4 style="margin:0 0 0.75rem 0;"><?php echo htmlspecialchars($trA('admin.analytics.fleamarket_title', 'Flohmarkt-Auswertung')); ?></h4>
            <table style="width:100%; border-collapse:collapse; font-size:0.88rem; margin-bottom:8px;">
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Total</td><td style="text-align:right; font-weight:700;"><?php echo (int)$fm['total']; ?></td></tr>
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Active</td><td style="text-align:right; font-weight:700; color:#10b981;"><?php echo (int)$fm['active']; ?></td></tr>
                <tr><td style="padding:6px 4px;">Sold / Archived</td><td style="text-align:right; font-weight:700;"><?php echo (int)$fm['sold']; ?></td></tr>
            </table>
            <?php if (!empty($fm['categories'])): ?>
                <div style="font-size:0.84rem;"><strong><?php echo htmlspecialchars($trA('admin.analytics.categories', 'Kategorien:')); ?></strong> <?php echo htmlspecialchars(implode(', ', array_map(fn($k, $v) => "$k ($v)", array_keys($fm['categories']), $fm['categories']))); ?></div>
            <?php endif; ?>
        </div>

    <?php elseif ($subtab === 'plugin_calendar'): ?>
        <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px; max-width:460px;">
            <h4 style="margin:0 0 0.75rem 0;"><?php echo htmlspecialchars($trA('admin.analytics.calendar_title', 'Kalender & Termine')); ?></h4>
            <table style="width:100%; border-collapse:collapse; font-size:0.88rem;">
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Total</td><td style="text-align:right; font-weight:700;"><?php echo (int)$cal['events_total']; ?></td></tr>
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Upcoming</td><td style="text-align:right; font-weight:700; color:#10b981;"><?php echo (int)$cal['events_upcoming']; ?></td></tr>
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Past</td><td style="text-align:right; font-weight:700;"><?php echo (int)$cal['events_past']; ?></td></tr>
                <tr><td style="padding:6px 4px;">Reminders</td><td style="text-align:right; font-weight:700;"><?php echo (int)$cal['reminders_total']; ?></td></tr>
            </table>
        </div>

    <?php elseif ($subtab === 'plugin_workshops'): ?>
        <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px; max-width:460px;">
            <h4 style="margin:0 0 0.75rem 0;"><?php echo htmlspecialchars($trA('admin.analytics.workshops_title', 'Workshops & Kurse')); ?></h4>
            <table style="width:100%; border-collapse:collapse; font-size:0.88rem;">
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Active</td><td style="text-align:right; font-weight:700;"><?php echo (int)$ws['active_courses']; ?></td></tr>
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Past</td><td style="text-align:right; font-weight:700;"><?php echo (int)$ws['past_courses']; ?></td></tr>
                <tr><td style="padding:6px 4px;">Bookings</td><td style="text-align:right; font-weight:700;"><?php echo (int)$ws['bookings_total']; ?></td></tr>
            </table>
        </div>

    <?php elseif ($subtab === 'plugin_games'): ?>
        <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px; max-width:460px;">
            <h4 style="margin:0 0 0.75rem 0;"><?php echo htmlspecialchars($trA('admin.analytics.games_title', 'Games & Server')); ?></h4>
            <table style="width:100%; border-collapse:collapse; font-size:0.88rem;">
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Players</td><td style="text-align:right; font-weight:700;"><?php echo (int)$cm['games_players']; ?></td></tr>
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Servers (Online / Total)</td><td style="text-align:right; font-weight:700;"><?php echo (int)$cm['games_online_srv'] . ' / ' . (int)$cm['games_servers']; ?></td></tr>
                <tr><td style="padding:6px 4px;">Online Players</td><td style="text-align:right; font-weight:700; color:#10b981;"><?php echo (int)$cm['games_online_pl']; ?></td></tr>
            </table>
        </div>

    <?php elseif ($subtab === 'tech_security'): ?>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:14px;">
            <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px;">
                <h4 style="margin:0 0 0.75rem 0;"><?php echo htmlspecialchars($trA('admin.analytics.tech_title', 'Geräte, Browser, Sprachen & Cookies')); ?></h4>
                <div style="font-size:0.85rem; margin-bottom:8px;"><strong>Devices:</strong> <?php echo empty($t['devices']) ? '—' : htmlspecialchars(implode(', ', array_map(fn($k, $v) => "$k: $v", array_keys($t['devices']), $t['devices']))); ?></div>
                <div style="font-size:0.85rem; margin-bottom:8px;"><strong>Browsers:</strong> <?php echo empty($t['browsers']) ? '—' : htmlspecialchars(implode(', ', array_map(fn($k, $v) => "$k: $v", array_keys($t['browsers']), $t['browsers']))); ?></div>
                <div style="font-size:0.85rem; margin-bottom:8px;"><strong>Languages:</strong> <?php echo empty($t['languages']) ? '—' : htmlspecialchars(implode(', ', array_map(fn($k, $v) => "$k: $v", array_keys($t['languages']), $t['languages']))); ?></div>
                <div style="font-size:0.85rem;"><strong>Cookie Consent:</strong> All: <?php echo (int)($t['cookie_consent']['all'] ?? 0); ?> &bull; Necessary: <?php echo (int)($t['cookie_consent']['necessary'] ?? 0); ?></div>
            </div>

            <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px;">
                <h4 style="margin:0 0 0.75rem 0;"><?php echo htmlspecialchars($trA('admin.analytics.sec_title', 'Sicherheit, Benutzer & Backups')); ?></h4>
                <table style="width:100%; border-collapse:collapse; font-size:0.86rem; margin-bottom:8px;">
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:5px 4px;">Users (2FA)</td><td style="text-align:right; font-weight:700;"><?php echo (int)$sec['users_total'] . ' (' . (int)$sec['users_2fa'] . ' / ' . number_format($sec['users_2fa_pct'], 0) . '%)'; ?></td></tr>
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:5px 4px;">Backups</td><td style="text-align:right; font-weight:700; color:<?php echo ($sec['backup_age_days'] === null || $sec['backup_age_days'] > 7) ? '#d97706' : '#10b981'; ?>;"><?php echo (int)$sec['backup_count']; ?> (<?php echo $sec['backup_age_days'] !== null ? ((int)$sec['backup_age_days'] . 'd') : '—'; ?>)</td></tr>
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:5px 4px;">API Tokens / Webhooks</td><td style="text-align:right; font-weight:700;"><?php echo (int)$sec['api_tokens_total'] . ' / ' . (int)$sec['webhooks_total']; ?></td></tr>
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:5px 4px;">Rate Limits</td><td style="text-align:right; font-weight:700;"><?php echo (int)$sec['rate_limit_entries']; ?></td></tr>
                    <tr><td style="padding:5px 4px;">Logs (Files / Warn / Err)</td><td style="text-align:right; font-weight:700;"><?php echo (int)$sec['log_files'] . ' / ' . (int)$sec['log_warnings'] . ' / ' . (int)$sec['log_errors']; ?></td></tr>
                </table>
                <?php if (!empty($t['not_found'])): ?>
                    <strong style="font-size:0.82rem;">404:</strong>
                    <ul style="margin:4px 0 0 18px; font-size:0.82rem;">
                        <?php foreach ($t['not_found'] as $nf => $info): ?>
                            <li><code><?php echo htmlspecialchars((string)$nf); ?></code> (<?php echo (int)($info['count'] ?? 0); ?>×, <?php echo htmlspecialchars((string)($info['last_seen'] ?? '')); ?>)</li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

    <?php elseif ($subtab === 'settings'): ?>
        <div style="padding:1.25rem; border:1px solid var(--border-color); border-radius:12px;">
            <h4 style="margin:0 0 1rem 0;"><?php echo htmlspecialchars($trA('admin.analytics.settings_title', 'Datenschutz & Aufbewahrung')); ?></h4>
            <form method="POST" action="" style="display:grid; gap:10px; max-width:520px; margin-bottom:1.5rem;">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="action" value="analytics_save_config">
                <input type="hidden" name="analytics_from_page" value="1">
                <label style="display:flex; align-items:center; gap:8px;">
                    <input type="checkbox" name="enabled" value="1" <?php echo !empty($cfg['enabled']) ? 'checked' : ''; ?>>
                    <span><?php echo htmlspecialchars($trA('admin.analytics.opt_enabled', 'Cookielose Erfassung im Frontend aktivieren')); ?></span>
                </label>
                <label style="display:flex; align-items:center; gap:8px;">
                    <input type="checkbox" name="ignore_bots" value="1" <?php echo !empty($cfg['ignore_bots']) ? 'checked' : ''; ?>>
                    <span><?php echo htmlspecialchars($trA('admin.analytics.opt_bots', 'Bekannte Bots & Crawler herausfiltern')); ?></span>
                </label>
                <label style="display:flex; align-items:center; gap:8px;">
                    <input type="checkbox" name="ignore_admins" value="1" <?php echo !empty($cfg['ignore_admins']) ? 'checked' : ''; ?>>
                    <span><?php echo htmlspecialchars($trA('admin.analytics.opt_admins', 'Angemeldete Administratoren nicht mitzählen')); ?></span>
                </label>
                <label style="display:flex; align-items:center; gap:8px;">
                    <input type="checkbox" name="track_404" value="1" <?php echo !empty($cfg['track_404']) ? 'checked' : ''; ?>>
                    <span><?php echo htmlspecialchars($trA('admin.analytics.opt_404', 'Unbekannte Seiten-/Blog-Slugs (404) protokollieren')); ?></span>
                </label>
                <label style="display:flex; align-items:center; gap:8px;">
                    <span><?php echo htmlspecialchars($trA('admin.analytics.opt_retention', 'Aufbewahrungsdauer (Tage, 7–365):')); ?></span>
                    <input type="number" name="retention_days" min="7" max="365" value="<?php echo (int)($cfg['retention_days'] ?? 90); ?>" style="width:90px; padding:4px 8px;">
                </label>
                <div>
                    <button type="submit" class="btn btn-primary" style="padding:7px 16px;"><?php echo htmlspecialchars($trA('admin.analytics.btn_save', 'Einstellungen speichern')); ?></button>
                </div>
            </form>

            <form method="POST" action="" onsubmit="return confirm('<?php echo htmlspecialchars($trA('admin.analytics.confirm_reset', 'Alle erfassten Analytics-Daten wirklich zurücksetzen?'), ENT_QUOTES); ?>');">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="action" value="analytics_reset_data">
                <input type="hidden" name="analytics_from_page" value="1">
                <button type="submit" class="btn btn-outline" style="padding:6px 14px; color:#dc2626; border-color:rgba(220,38,38,0.4);"><?php echo htmlspecialchars($trA('admin.analytics.btn_reset', 'Statistikdaten zurücksetzen')); ?></button>
            </form>
        </div>
    <?php endif; ?>
</div>
