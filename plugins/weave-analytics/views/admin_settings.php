<?php
/**
 * Weave Analytics – Kompakte Plugin-Einstellungen (im Plugin-Karten-Drawer)
 *
 * @var array $data
 * @var string $csrf_token
 */

if (!defined('WEAVE_VERSION') && !class_exists('AnalyticsManager')) {
    exit;
}

$trA = static fn(string $key, string $fallback, array $params = []): string =>
    function_exists('__a') ? __a($key, $fallback, null, $params) : strtr($fallback, array_combine(array_map(fn($k) => '{' . $k . '}', array_keys($params)), array_values($params)) ?: []);

$cfg = AnalyticsManager::getConfig();
$flash = $_SESSION['weave_analytics_admin_msg'] ?? null;
unset($_SESSION['weave_analytics_admin_msg']);
?>
<div class="weave-analytics-settings-wrap" style="padding:1.1rem; border:1px solid var(--border-color); border-radius:12px;">
    <?php if ($flash): ?>
        <div style="padding: 10px 14px; border-radius: 8px; margin-bottom: 1rem; border: 1px solid <?php echo !empty($flash['ok']) ? 'rgba(16,185,129,0.35)' : 'rgba(239,68,68,0.35)'; ?>; background: <?php echo !empty($flash['ok']) ? 'rgba(16,185,129,0.08)' : 'rgba(239,68,68,0.08)'; ?>; color: var(--text-primary); font-size: 0.88rem;">
            <?php echo htmlspecialchars((string)($flash['text'] ?? '')); ?>
        </div>
    <?php endif; ?>

    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; margin-bottom:1rem;">
        <h4 style="margin:0; display:flex; align-items:center; gap:6px;">
            <span class="material-icons" style="font-size:18px; color:var(--primary);">tune</span>
            <?php echo htmlspecialchars($trA('admin.analytics.settings_title', 'Datenschutz & Aufbewahrung')); ?>
        </h4>
        <button type="button" class="btn btn-outline" onclick="switchTab('tab-plugin-weave-analytics')" style="padding:5px 12px; font-size:0.82rem; display:inline-flex; align-items:center; gap:5px;">
            <span class="material-icons" style="font-size:15px;">analytics</span>
            <?php echo htmlspecialchars($trA('admin.analytics.btn_open_reports', 'Zu den Reports')); ?>
        </button>
    </div>

    <form method="POST" action="" style="display:grid; gap:10px; max-width:520px; margin-bottom:1.25rem;">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
        <input type="hidden" name="action" value="analytics_save_config">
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
        <button type="submit" class="btn btn-outline" style="padding:6px 14px; color:#dc2626; border-color:rgba(220,38,38,0.4);"><?php echo htmlspecialchars($trA('admin.analytics.btn_reset', 'Statistikdaten zurücksetzen')); ?></button>
    </form>
</div>
