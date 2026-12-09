<?php
/**
 * Weave Analytics – Admin Dashboard View (mit dynamischen Plugin-Reitern)
 *
 * @var array $data
 * @var string $csrf_token
 */

if (!defined('WEAVE_VERSION') && !class_exists('AnalyticsManager')) {
    exit;
}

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

$baseUrl = '?tab=tab-plugins&plugin_settings=weave-analytics&analytics_range=' . urlencode($range);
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
                <span class="material-icons">analytics</span> Weave Analytics – Gesamtauswertung
            </h3>
            <div style="font-size:0.84rem; color:var(--text-secondary);">
                Cookielos &amp; DSGVO-konform &bull; Dynamische Reiter je aktiviertem Plugin &bull; Stand: <?php echo htmlspecialchars($report['generated']); ?>
            </div>
        </div>
        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
            <?php foreach (['7d' => '7 Tage', '30d' => '30 Tage', 'all' => 'Gesamt'] as $rk => $rl): ?>
                <a href="?tab=tab-plugins&plugin_settings=weave-analytics&analytics_subtab=<?php echo urlencode($subtab); ?>&analytics_range=<?php echo urlencode($rk); ?>#tab-plugins"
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
            <div style="font-size:0.78rem; color:var(--text-secondary);">Aufrufe Heute / Gestern</div>
            <div style="font-size:1.45rem; font-weight:800; color:var(--primary); margin:4px 0;"><?php echo number_format($t['today_views'], 0, ',', '.'); ?> <span style="font-size:0.85rem; font-weight:500; color:var(--text-secondary);">/ <?php echo number_format($t['yesterday_views'], 0, ',', '.'); ?></span></div>
            <div style="font-size:0.78rem; color:var(--text-secondary);">Eindeutig heute: <strong><?php echo number_format($t['today_uniques'], 0, ',', '.'); ?></strong></div>
        </div>
        <div style="padding:1rem; border:1px solid var(--border-color); border-radius:12px; background:var(--card-bg, #fff);">
            <div style="font-size:0.78rem; color:var(--text-secondary);">Zeitraum (<?php echo htmlspecialchars($range); ?>)</div>
            <div style="font-size:1.45rem; font-weight:800; color:var(--primary); margin:4px 0;"><?php echo number_format($t['range_views'], 0, ',', '.'); ?></div>
            <div style="font-size:0.78rem; color:var(--text-secondary);">Seiten/Besucher: <strong><?php echo number_format($t['views_per_visitor'], 2, ',', '.'); ?></strong> &bull; 7T: <strong style="color:<?php echo $t['growth_7d_pct'] >= 0 ? '#10b981' : '#ef4444'; ?>;"><?php echo ($t['growth_7d_pct'] >= 0 ? '+' : '') . $t['growth_7d_pct']; ?>%</strong></div>
        </div>
        <div style="padding:1rem; border:1px solid var(--border-color); border-radius:12px; background:var(--card-bg, #fff);">
            <div style="font-size:0.78rem; color:var(--text-secondary);">SEO &amp; Qualität</div>
            <div style="font-size:1.45rem; font-weight:800; color:<?php echo ($c['pages_missing_meta'] + $c['blog_missing_meta'] + $c['gallery_missing_alt']) > 0 ? '#d97706' : '#10b981'; ?>; margin:4px 0;"><?php echo (int)($c['pages_missing_meta'] + $c['blog_missing_meta'] + $c['gallery_missing_alt']); ?> Hinweise</div>
            <div style="font-size:0.78rem; color:var(--text-secondary);">Meta fehlt: <?php echo (int)($c['pages_missing_meta'] + $c['blog_missing_meta']); ?> &bull; Alt fehlt: <?php echo (int)$c['gallery_missing_alt']; ?></div>
        </div>
        <div style="padding:1rem; border:1px solid var(--border-color); border-radius:12px; background:var(--card-bg, #fff);">
            <div style="font-size:0.78rem; color:var(--text-secondary);">Sicherheit &amp; Backups</div>
            <div style="font-size:1.45rem; font-weight:800; color:<?php echo ($sec['backup_age_days'] === null || $sec['backup_age_days'] > 7) ? '#d97706' : '#10b981'; ?>; margin:4px 0;"><?php echo $sec['backup_age_days'] !== null ? ((int)$sec['backup_age_days'] . 'T alt') : 'Kein Backup'; ?></div>
            <div style="font-size:0.78rem; color:var(--text-secondary);">2FA-Quote: <strong><?php echo number_format($sec['users_2fa_pct'], 0); ?>%</strong> (<?php echo (int)$sec['users_2fa'] . '/' . (int)$sec['users_total']; ?>)</div>
        </div>
    </div>

    <!-- Dynamische Reiter je aktiviertem Plugin -->
    <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:1.25rem; border-bottom:1px solid var(--border-color); padding-bottom:0.75rem;">
        <?php foreach ($tabs as $tk => $tv): ?>
            <a href="<?php echo $baseUrl . '&analytics_subtab=' . urlencode($tk); ?>#tab-plugins"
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
            <h4 style="margin:0 0 1rem 0;">Tagesverlauf (Aufrufe &amp; eindeutige Besucher)</h4>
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
                    <div title="<?php echo htmlspecialchars($pt['date'] . ': ' . $pt['views'] . ' Aufrufe / ' . $pt['uniques'] . ' eindeutig'); ?>"
                         style="flex:1; min-width:12px; display:flex; flex-direction:column; align-items:center; justify-content:flex-end; height:100%;">
                        <div style="width:100%; max-width:24px; height:<?php echo $hPct; ?>%; background:var(--primary); border-radius:4px 4px 0 0; opacity:0.88;"></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div style="display:flex; justify-content:space-between; font-size:0.75rem; color:var(--text-secondary); margin-top:6px;">
                <span><?php echo !empty($t['series']) ? htmlspecialchars($t['series'][0]['label']) : ''; ?></span>
                <span>Gesamt: <?php echo number_format($t['total_views'], 0, ',', '.'); ?> Aufrufe / <?php echo number_format($t['total_uniques'], 0, ',', '.'); ?> eindeutige Besucher</span>
                <span><?php echo !empty($t['series']) ? htmlspecialchars($t['series'][count($t['series']) - 1]['label']) : ''; ?></span>
            </div>
        </div>

        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:14px; margin-bottom:1.25rem;">
            <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px;">
                <h4 style="margin:0 0 0.75rem 0;">Top-Seiten &amp; Artikel</h4>
                <?php if (empty($t['top_pages'])): ?>
                    <p style="font-size:0.85rem; color:var(--text-secondary); margin:0;">Noch keine Seitenaufrufe erfasst.</p>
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
                <h4 style="margin:0 0 0.75rem 0;">Herkunft (Referrer)</h4>
                <?php if (empty($t['top_referrers'])): ?>
                    <p style="font-size:0.85rem; color:var(--text-secondary); margin:0;">Noch keine Referrer-Daten vorhanden.</p>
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
                <h4 style="margin:0 0 0.75rem 0;">Suchbegriffe, Tags &amp; Kategorien</h4>
                <div style="font-size:0.84rem; margin-bottom:8px;">
                    <strong>Top-Suchen:</strong>
                    <?php echo empty($t['top_searches']) ? '—' : htmlspecialchars(implode(', ', array_map(fn($k, $v) => "$k ($v)", array_keys($t['top_searches']), $t['top_searches']))); ?>
                </div>
                <div style="font-size:0.84rem; margin-bottom:8px;">
                    <strong>Beliebte Tags:</strong>
                    <?php echo empty($t['top_tags']) ? '—' : htmlspecialchars(implode(', ', array_map(fn($k, $v) => "#$k ($v)", array_keys($t['top_tags']), $t['top_tags']))); ?>
                </div>
                <div style="font-size:0.84rem;">
                    <strong>Kategorien:</strong>
                    <?php echo empty($t['top_categories']) ? '—' : htmlspecialchars(implode(', ', array_map(fn($k, $v) => "$k ($v)", array_keys($t['top_categories']), $t['top_categories']))); ?>
                </div>
            </div>
        </div>

        <!-- Stundenverteilung -->
        <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px;">
            <h4 style="margin:0 0 0.75rem 0;">Besuchszeiten nach Uhrzeit (00–23 Uhr)</h4>
            <?php $maxH = max(1, max($t['hours'] ?: [1])); ?>
            <div style="display:grid; grid-template-columns:repeat(24, 1fr); gap:3px; align-items:end; height:70px;">
                <?php foreach ($t['hours'] as $hh => $hv):
                    $hp = max(4, (int)round(($hv / $maxH) * 100));
                ?>
                    <div title="<?php echo htmlspecialchars($hh . ':00 Uhr – ' . $hv . ' Aufrufe'); ?>" style="display:flex; flex-direction:column; align-items:center; height:100%; justify-content:flex-end;">
                        <div style="width:100%; height:<?php echo $hp; ?>%; background:#3b82f6; border-radius:3px 3px 0 0; opacity:0.8;"></div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div style="display:flex; justify-content:space-between; font-size:0.72rem; color:var(--text-secondary); margin-top:4px;">
                <span>00:00</span><span>06:00</span><span>12:00</span><span>18:00</span><span>23:00</span>
            </div>
        </div>

    <?php elseif ($subtab === 'content'): ?>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:14px;">
            <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px;">
                <h4 style="margin:0 0 0.75rem 0;">Inhaltsbestand &amp; Mediathek</h4>
                <table style="width:100%; border-collapse:collapse; font-size:0.88rem;">
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Eigene Seiten</td><td style="text-align:right; font-weight:700;"><?php echo (int)$c['pages_total']; ?></td></tr>
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Blog (veröffentlicht / Entwurf / geplant)</td><td style="text-align:right; font-weight:700;"><?php echo (int)$c['blog_published'] . ' / ' . (int)$c['blog_drafts'] . ' / ' . (int)$c['blog_scheduled']; ?></td></tr>
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Galerie-Einträge / FAQs</td><td style="text-align:right; font-weight:700;"><?php echo (int)$c['gallery_total'] . ' / ' . (int)$c['faqs_total']; ?></td></tr>
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Posteingang (Ungelesen / Gesamt)</td><td style="text-align:right; font-weight:700;"><?php echo (int)$cm['inbox_unread'] . ' / ' . (int)$cm['inbox_total']; ?></td></tr>
                    <tr><td style="padding:6px 4px;">Mediathek (Dateien / Größe)</td><td style="text-align:right; font-weight:700;"><?php echo (int)$c['media_files']; ?> (<?php echo number_format($c['media_mb'], 2, ',', '.'); ?> MB)</td></tr>
                </table>
            </div>

            <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px;">
                <h4 style="margin:0 0 0.75rem 0;">SEO- &amp; Barrierefreiheits-Audit</h4>
                <table style="width:100%; border-collapse:collapse; font-size:0.88rem; margin-bottom:10px;">
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Seiten ohne Meta-Description</td><td style="text-align:right; font-weight:700; color:<?php echo $c['pages_missing_meta'] > 0 ? '#d97706' : '#10b981'; ?>;"><?php echo (int)$c['pages_missing_meta']; ?></td></tr>
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Blogposts ohne Teaser/Meta</td><td style="text-align:right; font-weight:700; color:<?php echo $c['blog_missing_meta'] > 0 ? '#d97706' : '#10b981'; ?>;"><?php echo (int)$c['blog_missing_meta']; ?></td></tr>
                    <tr><td style="padding:6px 4px;">Galeriebilder ohne Alt-/Titeltext</td><td style="text-align:right; font-weight:700; color:<?php echo $c['gallery_missing_alt'] > 0 ? '#d97706' : '#10b981'; ?>;"><?php echo (int)$c['gallery_missing_alt']; ?></td></tr>
                </table>
                <?php if (!empty($c['blog_categories'])): ?>
                    <div style="font-size:0.84rem;"><strong>Blog-Kategorien:</strong> <?php echo htmlspecialchars(implode(', ', array_map(fn($k, $v) => "$k ($v)", array_keys($c['blog_categories']), $c['blog_categories']))); ?></div>
                <?php endif; ?>
            </div>
        </div>

    <?php elseif ($subtab === 'plugin_shop'): ?>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(280px, 1fr)); gap:14px;">
            <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px;">
                <h4 style="margin:0 0 0.75rem 0;">Shop-Kennzahlen &amp; Konversion</h4>
                <table style="width:100%; border-collapse:collapse; font-size:0.88rem; margin-bottom:0.75rem;">
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:5px 4px;">Produkte / Rechnungen</td><td style="text-align:right; font-weight:700;"><?php echo (int)$s['products_total'] . ' / ' . (int)$s['invoices_total']; ?></td></tr>
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:5px 4px;">Bestellungen (Bezahlt / Offen / Storno)</td><td style="text-align:right; font-weight:700;"><?php echo (int)$s['orders_paid'] . ' / ' . (int)$s['orders_open'] . ' / ' . (int)$s['orders_cancelled']; ?></td></tr>
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:5px 4px;">Umsatz (Bezahlt / Offen)</td><td style="text-align:right; font-weight:700;"><?php echo number_format($s['revenue_paid'], 2, ',', '.'); ?> € / <?php echo number_format($s['revenue_open'], 2, ',', '.'); ?> €</td></tr>
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:5px 4px;">Ø Bestellwert / Konversionsrate</td><td style="text-align:right; font-weight:700;"><?php echo number_format($s['avg_order_value'], 2, ',', '.'); ?> € / <?php echo number_format($s['conversion_rate_pct'], 2, ',', '.'); ?>%</td></tr>
                    <tr><td style="padding:5px 4px;">Stornoquote / Lager-Events</td><td style="text-align:right; font-weight:700;"><?php echo number_format($s['cancel_rate_pct'], 1, ',', '.'); ?>% / <?php echo (int)$s['inventory_events']; ?></td></tr>
                </table>
                <?php if (!empty($s['low_stock'])): ?>
                    <div style="font-size:0.82rem; color:#d97706;"><strong>Niedriger Bestand:</strong> <?php echo htmlspecialchars(implode(', ', array_map(fn($ls) => $ls['name'] . ' (' . $ls['stock'] . ')', $s['low_stock']))); ?></div>
                <?php endif; ?>
            </div>
            <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px;">
                <h4 style="margin:0 0 0.75rem 0;">Monatsumsatz &amp; Bestseller</h4>
                <?php if (!empty($s['monthly_revenue'])): ?>
                    <table style="width:100%; border-collapse:collapse; font-size:0.86rem; margin-bottom:10px;">
                        <?php foreach ($s['monthly_revenue'] as $ym => $rev): ?>
                            <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:4px;"><?php echo htmlspecialchars((string)$ym); ?></td><td style="padding:4px; text-align:right; font-weight:700;"><?php echo number_format((float)$rev, 2, ',', '.'); ?> €</td></tr>
                        <?php endforeach; ?>
                    </table>
                <?php else: ?>
                    <p style="font-size:0.85rem; color:var(--text-secondary);">Noch keine bezahlten Bestellungen vorhanden.</p>
                <?php endif; ?>
                <?php if (!empty($s['top_products'])): ?>
                    <strong style="font-size:0.82rem;">Bestseller:</strong>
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
            <h4 style="margin:0 0 0.75rem 0;">Download-Center (<?php echo (int)$c['downloads_files']; ?> Dateien, <?php echo number_format($c['downloads_total'], 0, ',', '.'); ?> Downloads gesamt)</h4>
            <?php if (empty($c['top_downloads'])): ?>
                <p style="font-size:0.85rem; color:var(--text-secondary); margin:0;">Keine Downloads konfiguriert.</p>
            <?php else: ?>
                <table style="width:100%; border-collapse:collapse; font-size:0.88rem;">
                    <?php foreach ($c['top_downloads'] as $dl): ?>
                        <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;"><?php echo htmlspecialchars((string)$dl['title']); ?></td><td style="padding:6px 4px; text-align:right; font-weight:700;"><?php echo (int)$dl['count']; ?></td></tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </div>

    <?php elseif ($subtab === 'plugin_forum'): ?>
        <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px;">
            <h4 style="margin:0 0 0.75rem 0;">Forum-Auswertung (<?php echo (int)$cm['forum_threads']; ?> Themen, <?php echo (int)$cm['forum_posts']; ?> Beiträge)</h4>
            <?php if (empty($cm['top_threads'])): ?>
                <p style="font-size:0.85rem; color:var(--text-secondary); margin:0;">Noch keine Forum-Themen vorhanden.</p>
            <?php else: ?>
                <table style="width:100%; border-collapse:collapse; font-size:0.88rem;">
                    <?php foreach ($cm['top_threads'] as $th): ?>
                        <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;"><?php echo htmlspecialchars((string)$th['title']); ?></td><td style="padding:6px 4px; text-align:right; font-weight:700;"><?php echo (int)$th['replies']; ?> Antworten &bull; <?php echo (int)$th['views']; ?> Aufrufe</td></tr>
                    <?php endforeach; ?>
                </table>
            <?php endif; ?>
        </div>

    <?php elseif ($subtab === 'plugin_helpdesk'): ?>
        <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px; max-width:460px;">
            <h4 style="margin:0 0 0.75rem 0;">Helpdesk &amp; Support</h4>
            <table style="width:100%; border-collapse:collapse; font-size:0.88rem;">
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Tickets Gesamt</td><td style="text-align:right; font-weight:700;"><?php echo (int)$cm['tickets_total']; ?></td></tr>
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Offene Tickets</td><td style="text-align:right; font-weight:700; color:#d97706;"><?php echo (int)$cm['tickets_open']; ?></td></tr>
                <tr><td style="padding:6px 4px;">Gelöste / Geschlossene Tickets</td><td style="text-align:right; font-weight:700; color:#10b981;"><?php echo (int)$cm['tickets_closed']; ?></td></tr>
            </table>
        </div>

    <?php elseif ($subtab === 'plugin_polls'): ?>
        <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px; max-width:460px;">
            <h4 style="margin:0 0 0.75rem 0;">Umfragen (Weave Polls)</h4>
            <table style="width:100%; border-collapse:collapse; font-size:0.88rem;">
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Aktive Umfragen</td><td style="text-align:right; font-weight:700;"><?php echo (int)$cm['polls_active']; ?></td></tr>
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Umfragen Gesamt</td><td style="text-align:right; font-weight:700;"><?php echo (int)$cm['polls_total']; ?></td></tr>
                <tr><td style="padding:6px 4px;">Abgegebene Stimmen</td><td style="text-align:right; font-weight:700;"><?php echo (int)$cm['polls_votes']; ?></td></tr>
            </table>
        </div>

    <?php elseif ($subtab === 'plugin_fleamarket'): ?>
        <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px; max-width:520px;">
            <h4 style="margin:0 0 0.75rem 0;">Flohmarkt-Auswertung</h4>
            <table style="width:100%; border-collapse:collapse; font-size:0.88rem; margin-bottom:8px;">
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Inserate Gesamt</td><td style="text-align:right; font-weight:700;"><?php echo (int)$fm['total']; ?></td></tr>
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Aktive Inserate</td><td style="text-align:right; font-weight:700; color:#10b981;"><?php echo (int)$fm['active']; ?></td></tr>
                <tr><td style="padding:6px 4px;">Verkauft / Archiviert</td><td style="text-align:right; font-weight:700;"><?php echo (int)$fm['sold']; ?></td></tr>
            </table>
            <?php if (!empty($fm['categories'])): ?>
                <div style="font-size:0.84rem;"><strong>Kategorien:</strong> <?php echo htmlspecialchars(implode(', ', array_map(fn($k, $v) => "$k ($v)", array_keys($fm['categories']), $fm['categories']))); ?></div>
            <?php endif; ?>
        </div>

    <?php elseif ($subtab === 'plugin_calendar'): ?>
        <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px; max-width:460px;">
            <h4 style="margin:0 0 0.75rem 0;">Kalender &amp; Termine</h4>
            <table style="width:100%; border-collapse:collapse; font-size:0.88rem;">
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Termine Gesamt</td><td style="text-align:right; font-weight:700;"><?php echo (int)$cal['events_total']; ?></td></tr>
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Anstehende Termine</td><td style="text-align:right; font-weight:700; color:#10b981;"><?php echo (int)$cal['events_upcoming']; ?></td></tr>
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Vergangene Termine</td><td style="text-align:right; font-weight:700;"><?php echo (int)$cal['events_past']; ?></td></tr>
                <tr><td style="padding:6px 4px;">Erinnerungen</td><td style="text-align:right; font-weight:700;"><?php echo (int)$cal['reminders_total']; ?></td></tr>
            </table>
        </div>

    <?php elseif ($subtab === 'plugin_workshops'): ?>
        <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px; max-width:460px;">
            <h4 style="margin:0 0 0.75rem 0;">Workshops &amp; Kurse</h4>
            <table style="width:100%; border-collapse:collapse; font-size:0.88rem;">
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Aktive Workshops</td><td style="text-align:right; font-weight:700;"><?php echo (int)$ws['active_courses']; ?></td></tr>
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Vergangene Workshops</td><td style="text-align:right; font-weight:700;"><?php echo (int)$ws['past_courses']; ?></td></tr>
                <tr><td style="padding:6px 4px;">Erfasste Anmeldungen</td><td style="text-align:right; font-weight:700;"><?php echo (int)$ws['bookings_total']; ?></td></tr>
            </table>
        </div>

    <?php elseif ($subtab === 'plugin_games'): ?>
        <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px; max-width:460px;">
            <h4 style="margin:0 0 0.75rem 0;">Games &amp; Server</h4>
            <table style="width:100%; border-collapse:collapse; font-size:0.88rem;">
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Registrierte Spieler</td><td style="text-align:right; font-weight:700;"><?php echo (int)$cm['games_players']; ?></td></tr>
                <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:6px 4px;">Server (Online / Gesamt)</td><td style="text-align:right; font-weight:700;"><?php echo (int)$cm['games_online_srv'] . ' / ' . (int)$cm['games_servers']; ?></td></tr>
                <tr><td style="padding:6px 4px;">Aktive Online-Spieler</td><td style="text-align:right; font-weight:700; color:#10b981;"><?php echo (int)$cm['games_online_pl']; ?></td></tr>
            </table>
        </div>

    <?php elseif ($subtab === 'tech_security'): ?>
        <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(260px, 1fr)); gap:14px;">
            <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px;">
                <h4 style="margin:0 0 0.75rem 0;">Geräte, Browser, Sprachen &amp; Cookies</h4>
                <div style="font-size:0.85rem; margin-bottom:8px;"><strong>Geräte:</strong> <?php echo empty($t['devices']) ? '—' : htmlspecialchars(implode(', ', array_map(fn($k, $v) => "$k: $v", array_keys($t['devices']), $t['devices']))); ?></div>
                <div style="font-size:0.85rem; margin-bottom:8px;"><strong>Browser:</strong> <?php echo empty($t['browsers']) ? '—' : htmlspecialchars(implode(', ', array_map(fn($k, $v) => "$k: $v", array_keys($t['browsers']), $t['browsers']))); ?></div>
                <div style="font-size:0.85rem; margin-bottom:8px;"><strong>Sprachen:</strong> <?php echo empty($t['languages']) ? '—' : htmlspecialchars(implode(', ', array_map(fn($k, $v) => "$k: $v", array_keys($t['languages']), $t['languages']))); ?></div>
                <div style="font-size:0.85rem;"><strong>Cookie-Consent:</strong> Alle: <?php echo (int)($t['cookie_consent']['all'] ?? 0); ?> &bull; Nur notwendige: <?php echo (int)($t['cookie_consent']['necessary'] ?? 0); ?></div>
            </div>

            <div style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px;">
                <h4 style="margin:0 0 0.75rem 0;">Sicherheit, Benutzer &amp; Backups</h4>
                <table style="width:100%; border-collapse:collapse; font-size:0.86rem; margin-bottom:8px;">
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:5px 4px;">Benutzer (2FA aktiv)</td><td style="text-align:right; font-weight:700;"><?php echo (int)$sec['users_total'] . ' (' . (int)$sec['users_2fa'] . ' / ' . number_format($sec['users_2fa_pct'], 0) . '%)'; ?></td></tr>
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:5px 4px;">Backups (Letztes Alter)</td><td style="text-align:right; font-weight:700; color:<?php echo ($sec['backup_age_days'] === null || $sec['backup_age_days'] > 7) ? '#d97706' : '#10b981'; ?>;"><?php echo (int)$sec['backup_count']; ?> (<?php echo $sec['backup_age_days'] !== null ? ((int)$sec['backup_age_days'] . ' Tage') : 'keins'; ?>)</td></tr>
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:5px 4px;">API-Tokens / Webhooks</td><td style="text-align:right; font-weight:700;"><?php echo (int)$sec['api_tokens_total'] . ' / ' . (int)$sec['webhooks_total']; ?></td></tr>
                    <tr style="border-bottom:1px solid var(--border-color);"><td style="padding:5px 4px;">Aktive Rate-Limit-Einträge</td><td style="text-align:right; font-weight:700;"><?php echo (int)$sec['rate_limit_entries']; ?></td></tr>
                    <tr><td style="padding:5px 4px;">Logs (Dateien / Warnungen / Fehler)</td><td style="text-align:right; font-weight:700;"><?php echo (int)$sec['log_files'] . ' / ' . (int)$sec['log_warnings'] . ' / ' . (int)$sec['log_errors']; ?></td></tr>
                </table>
                <?php if (!empty($t['not_found'])): ?>
                    <strong style="font-size:0.82rem;">Häufige 404-Ziele:</strong>
                    <ul style="margin:4px 0 0 18px; font-size:0.82rem;">
                        <?php foreach ($t['not_found'] as $nf => $info): ?>
                            <li><code><?php echo htmlspecialchars((string)$nf); ?></code> (<?php echo (int)($info['count'] ?? 0); ?>×, zuletzt <?php echo htmlspecialchars((string)($info['last_seen'] ?? '')); ?>)</li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

    <?php elseif ($subtab === 'settings'): ?>
        <div style="padding:1.25rem; border:1px solid var(--border-color); border-radius:12px;">
            <h4 style="margin:0 0 1rem 0;">Datenschutz &amp; Aufbewahrung</h4>
            <form method="POST" action="" style="display:grid; gap:10px; max-width:520px; margin-bottom:1.5rem;">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="action" value="analytics_save_config">
                <label style="display:flex; align-items:center; gap:8px;">
                    <input type="checkbox" name="enabled" value="1" <?php echo !empty($cfg['enabled']) ? 'checked' : ''; ?>>
                    <span>Cookielose Erfassung im Frontend aktivieren</span>
                </label>
                <label style="display:flex; align-items:center; gap:8px;">
                    <input type="checkbox" name="ignore_bots" value="1" <?php echo !empty($cfg['ignore_bots']) ? 'checked' : ''; ?>>
                    <span>Bekannte Bots &amp; Crawler herausfiltern</span>
                </label>
                <label style="display:flex; align-items:center; gap:8px;">
                    <input type="checkbox" name="ignore_admins" value="1" <?php echo !empty($cfg['ignore_admins']) ? 'checked' : ''; ?>>
                    <span>Angemeldete Administratoren nicht mitzählen</span>
                </label>
                <label style="display:flex; align-items:center; gap:8px;">
                    <input type="checkbox" name="track_404" value="1" <?php echo !empty($cfg['track_404']) ? 'checked' : ''; ?>>
                    <span>Unbekannte Seiten-/Blog-Slugs (404) protokollieren</span>
                </label>
                <label style="display:flex; align-items:center; gap:8px;">
                    <span>Aufbewahrungsdauer (Tage, 7–365):</span>
                    <input type="number" name="retention_days" min="7" max="365" value="<?php echo (int)($cfg['retention_days'] ?? 90); ?>" style="width:90px; padding:4px 8px;">
                </label>
                <div>
                    <button type="submit" class="btn btn-primary" style="padding:7px 16px;">Einstellungen speichern</button>
                </div>
            </form>

            <form method="POST" action="" onsubmit="return confirm('Alle erfassten Analytics-Daten wirklich zurücksetzen?');">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="action" value="analytics_reset_data">
                <button type="submit" class="btn btn-outline" style="padding:6px 14px; color:#dc2626; border-color:rgba(220,38,38,0.4);">Statistikdaten zurücksetzen</button>
            </form>
        </div>
    <?php endif; ?>
</div>
