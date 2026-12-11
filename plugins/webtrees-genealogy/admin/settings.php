<?php
/**
 * WeaveCMS – Webtrees Stammbaum-Integration (Admin Einstellungsansicht)
 *
 * @var array $config Aktuelle Plugin-Konfiguration
 * @var string $csrf_token CSRF-Token
 */
$config = $config ?? [];
$ta = static function (string $key, string $fallback): string {
    return function_exists('__a') ? (string)__a($key, $fallback) : $fallback;
};

$webtrees_path = $config['webtrees_path'] ?? $config['webtrees_url'] ?? '/webtrees';
$tree_id = $config['tree_id'] ?? 'tree1';
$embed_mode = $config['embed_mode'] ?? 'interactive_iframe';
$chart_type = $config['chart_type'] ?? 'individual';
$default_person = $config['default_person'] ?? 'I1';
$iframe_height = $config['iframe_height'] ?? '750';
$embed_token = $config['embed_token'] ?? '';
$token_param = $config['token_param'] ?? 'token';
$require_login = !empty($config['require_login']);
$privacy_gate = !empty($config['privacy_gate']);
$show_name_search_btn = array_key_exists('show_name_search_btn', $config) ? !empty($config['show_name_search_btn']) : true;
$section_enabled = !empty($config['section_enabled']);
$section_title = $config['section_title'] ?? 'Familienstammbaum & Ahnenforschung';
$section_subtitle = $config['section_subtitle'] ?? 'Entdecke unsere Familiengeschichte, Vorfahren und historische Dokumente interaktiv aus Webtrees.';

// Lokale Server-Dateiprüfung + Webtrees-Signaturerkennung
$docRoot = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
$testFsPath = $docRoot . '/' . ltrim($webtrees_path, '/');
$pathExists = (!empty($docRoot) && (is_dir($testFsPath) || file_exists($testFsPath)));
$wtDir = is_dir($testFsPath) ? rtrim($testFsPath, '/') : dirname($testFsPath);
$hasIndex = is_file($wtDir . '/index.php');
$hasApp = is_dir($wtDir . '/app');
$hasConfigIni = is_file($wtDir . '/data/config.ini.php');
$isWebtreesDetected = $pathExists && ($hasApp || $hasConfigIni || $hasIndex);

$liveTestUrl = rtrim($webtrees_path, '/') . '/tree/' . rawurlencode($tree_id);
if ($default_person !== '') {
    $liveTestUrl .= '/individual/' . rawurlencode($default_person);
}
?>
<div class="webtrees-settings-panel" style="padding: 1.5rem; background: rgba(0,0,0,0.02); border: 1px solid var(--border-color); border-radius: 14px; margin-top: 1rem;">
    <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap: 12px; margin-bottom: 1.5rem;">
        <div style="display:flex; align-items:center; gap: 12px;">
            <div style="width: 48px; height: 48px; border-radius: 12px; background: rgba(46,98,72,0.12); color: var(--primary); display:flex; align-items:center; justify-content:center;">
                <span class="material-icons" style="font-size: 28px;">account_tree</span>
            </div>
            <div>
                <h3 style="margin:0; font-size: 1.3rem;">🌳 <?php echo htmlspecialchars($ta('admin.webtrees.title', 'Webtrees Stammbaum-Integration (Same-Server)')); ?></h3>
                <p style="margin:2px 0 0 0; color: var(--text-secondary); font-size: 0.9rem;">
                    <?php echo htmlspecialchars($ta('admin.webtrees.subtitle', 'Bindet deine lokale Webtrees-Installation auf demselben Webserver sicher und datenschutzkonform ein. Externe Server-URLs sind nicht gestattet.')); ?>
                </p>
            </div>
        </div>

        <div>
            <?php if ($pathExists && $hasApp): ?>
                <span style="display:inline-flex; align-items:center; gap:5px; background:rgba(21,128,61,0.12); color:#15803d; padding:6px 12px; border-radius:999px; font-size:0.82rem; font-weight:700;">
                    <span class="material-icons" style="font-size:16px;">verified</span> <?php echo htmlspecialchars($ta('admin.webtrees.status_verified', 'Webtrees-Installation erkannt')); ?>
                </span>
            <?php elseif ($pathExists): ?>
                <span style="display:inline-flex; align-items:center; gap:5px; background:rgba(217,119,6,0.14); color:#b45309; padding:6px 12px; border-radius:999px; font-size:0.82rem; font-weight:700;">
                    <span class="material-icons" style="font-size:16px;">warning</span> <?php echo htmlspecialchars($ta('admin.webtrees.status_partial', 'Ordner gefunden, Webtrees-Struktur prüfen')); ?>
                </span>
            <?php else: ?>
                <span style="display:inline-flex; align-items:center; gap:5px; background:rgba(220,38,38,0.1); color:#dc2626; padding:6px 12px; border-radius:999px; font-size:0.82rem; font-weight:700;">
                    <span class="material-icons" style="font-size:16px;">error_outline</span> <?php echo htmlspecialchars($ta('admin.webtrees.status_missing', 'Pfad auf Server nicht gefunden')); ?>
                </span>
            <?php endif; ?>
        </div>
    </div>

    <form method="POST" action="?tab=tab-plugins&amp;plugin_settings=webtrees-genealogy#tab-plugins">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
        <input type="hidden" name="action" value="save_plugin_settings">
        <input type="hidden" name="plugin_slug" value="webtrees-genealogy">
        <input type="hidden" name="plugin_settings" value="webtrees-genealogy">
        <input type="hidden" name="target_tab" value="tab-plugins">

        <!-- 1. Serverpfad & Baum-ID -->
        <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem; margin-bottom: 1.5rem;">
            <div class="form-group" style="margin-bottom:0;">
                <label style="font-weight: 600; font-size: 0.9rem; display:block; margin-bottom: 6px;">
                    <?php echo htmlspecialchars($ta('admin.webtrees.path_label', 'Lokaler Server-Pfad zur Webtrees-Startseite')); ?> <span style="color:#ef4444;">*</span>
                </label>
                <input type="text" id="webtrees_path_input" name="webtrees_path" class="form-control"
                       placeholder="/webtrees"
                       value="<?php echo htmlspecialchars($webtrees_path); ?>"
                       required>
                <div style="font-size:0.8rem; margin-top:6px; color:var(--text-secondary);">
                    <?php echo htmlspecialchars($ta('admin.webtrees.path_hint', 'Pfad im Webroot dieses Servers (z. B. /webtrees). Keine externe Domain.')); ?>
                    <?php if ($isWebtreesDetected): ?>
                        &bull; <span style="color:#15803d; font-weight:600;">index.php: <?php echo $hasIndex ? 'OK' : '—'; ?>, app/: <?php echo $hasApp ? 'OK' : '—'; ?>, config.ini.php: <?php echo $hasConfigIni ? 'OK' : '—'; ?></span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-group" style="margin-bottom:0;">
                <label style="font-weight: 600; font-size: 0.9rem; display:block; margin-bottom: 6px;">
                    <?php echo htmlspecialchars($ta('admin.webtrees.tree_id_label', 'Stammbaum-Kürzel / GEDCOM ID')); ?> <span style="color:#ef4444;">*</span>
                </label>
                <input type="text" id="wt_tree_id_input" name="tree_id" class="form-control" placeholder="tree1" value="<?php echo htmlspecialchars($tree_id); ?>" required>
                <div style="font-size:0.8rem; color:var(--text-secondary); margin-top:4px;">
                    <?php echo htmlspecialchars($ta('admin.webtrees.tree_id_hint', 'Interner Baumname in Webtrees (z. B. aus ?ged=baum1 oder /tree/baum1).')); ?>
                </div>
            </div>
        </div>

        <!-- 2. Modus, Diagrammtyp, Startperson -->
        <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem; margin-bottom: 1.5rem;">
            <div class="form-group" style="margin-bottom:0;">
                <label style="font-weight: 600; font-size: 0.9rem; display:block; margin-bottom: 6px;"><?php echo htmlspecialchars($ta('admin.webtrees.embed_mode_label', 'Einbettungs-Modus')); ?></label>
                <select id="wt_embed_mode_input" name="embed_mode" class="form-control" style="background:var(--card-bg, #fff);">
                    <option value="interactive_iframe" <?php echo $embed_mode === 'interactive_iframe' ? 'selected' : ''; ?>>
                        🖥️ <?php echo htmlspecialchars($ta('admin.webtrees.mode_iframe', 'Interaktiver Stammbaum-Viewer (iFrame)')); ?>
                    </option>
                    <option value="family_preview" <?php echo $embed_mode === 'family_preview' ? 'selected' : ''; ?>>
                        📜 <?php echo htmlspecialchars($ta('admin.webtrees.mode_preview', 'Chronik-Vorschaukarte mit Direktlink')); ?>
                    </option>
                </select>
            </div>

            <div class="form-group" style="margin-bottom:0;">
                <label style="font-weight: 600; font-size: 0.9rem; display:block; margin-bottom: 6px;"><?php echo htmlspecialchars($ta('admin.webtrees.chart_type_label', 'Startansicht / Diagrammtyp')); ?></label>
                <select id="wt_chart_type_input" name="chart_type" class="form-control" style="background:var(--card-bg, #fff);">
                    <option value="individual" <?php echo $chart_type === 'individual' ? 'selected' : ''; ?>><?php echo htmlspecialchars($ta('admin.webtrees.chart_individual', 'Personenblatt (Standard)')); ?></option>
                    <option value="pedigree" <?php echo $chart_type === 'pedigree' ? 'selected' : ''; ?>><?php echo htmlspecialchars($ta('admin.webtrees.chart_pedigree', 'Ahnentafel (Vorfahren)')); ?></option>
                    <option value="hourglass" <?php echo $chart_type === 'hourglass' ? 'selected' : ''; ?>><?php echo htmlspecialchars($ta('admin.webtrees.chart_hourglass', 'Sanduhr-Diagramm')); ?></option>
                    <option value="descendants" <?php echo $chart_type === 'descendants' ? 'selected' : ''; ?>><?php echo htmlspecialchars($ta('admin.webtrees.chart_descendants', 'Nachfahren-Diagramm')); ?></option>
                    <option value="family_book" <?php echo $chart_type === 'family_book' ? 'selected' : ''; ?>><?php echo htmlspecialchars($ta('admin.webtrees.chart_family_book', 'Familienbuch')); ?></option>
                    <option value="individual_list" <?php echo $chart_type === 'individual_list' ? 'selected' : ''; ?>><?php echo htmlspecialchars($ta('admin.webtrees.chart_individual_list', 'Namensregister (Liste)')); ?></option>
                </select>
            </div>

            <div class="form-group" style="margin-bottom:0;">
                <label style="font-weight: 600; font-size: 0.9rem; display:block; margin-bottom: 6px;"><?php echo htmlspecialchars($ta('admin.webtrees.person_label', 'Startperson / GEDCOM-ID (optional)')); ?></label>
                <input type="text" id="wt_person_input" name="default_person" class="form-control" placeholder="I1" value="<?php echo htmlspecialchars($default_person); ?>">
            </div>
        </div>

        <!-- 3. Höhe & Token -->
        <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem; margin-bottom: 1.5rem;">
            <div class="form-group" style="margin-bottom:0;">
                <label style="font-weight: 600; font-size: 0.9rem; display:block; margin-bottom: 6px;"><?php echo htmlspecialchars($ta('admin.webtrees.height_label', 'Höhe des interaktiven Viewers (Pixel)')); ?></label>
                <input type="number" id="wt_height_input" name="iframe_height" class="form-control" min="400" max="1400" step="50" value="<?php echo htmlspecialchars((string)$iframe_height); ?>">
                <div style="font-size:0.8rem; color:var(--text-secondary); margin-top:4px;"><?php echo htmlspecialchars($ta('admin.webtrees.height_hint', 'Empfohlen: 650 bis 850 Pixel.')); ?></div>
            </div>

            <div class="form-group" style="margin-bottom:0;">
                <label style="font-weight: 600; font-size: 0.9rem; display:block; margin-bottom: 6px;"><?php echo htmlspecialchars($ta('admin.webtrees.token_label', 'Zugangs-Token / Gast-Code (optional)')); ?></label>
                <input type="text" name="embed_token" class="form-control" placeholder="<?php echo htmlspecialchars($ta('admin.webtrees.token_ph', 'Optionaler Token')); ?>" value="<?php echo htmlspecialchars($embed_token); ?>">
            </div>

            <div class="form-group" style="margin-bottom:0;">
                <label style="font-weight: 600; font-size: 0.9rem; display:block; margin-bottom: 6px;"><?php echo htmlspecialchars($ta('admin.webtrees.token_param_label', 'URL-Parametername für Token')); ?></label>
                <input type="text" name="token_param" class="form-control" placeholder="token" value="<?php echo htmlspecialchars($token_param); ?>">
            </div>
        </div>

        <!-- 4. Datenschutz & Zugriffssteuerung -->
        <div style="background: rgba(59,130,246,0.05); border: 1px solid rgba(59,130,246,0.2); border-radius: 12px; padding: 1.15rem 1.25rem; margin-bottom: 1.5rem;">
            <div style="font-weight: 700; font-size: 0.95rem; margin-bottom: 0.85rem; display:flex; align-items:center; gap:6px; color:var(--text-primary);">
                <span class="material-icons" style="font-size:18px; color:#2563eb;">shield</span>
                <?php echo htmlspecialchars($ta('admin.webtrees.privacy_section_title', 'Datenschutz & Anzeige-Optionen')); ?>
            </div>
            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 0.75rem;">
                <label style="display:flex; align-items:center; gap: 8px; cursor:pointer; font-size:0.9rem;">
                    <input type="hidden" name="require_login" value="0">
                    <input type="checkbox" name="require_login" value="1" <?php echo $require_login ? 'checked' : ''; ?> style="width: 17px; height: 17px; accent-color: var(--primary);">
                    <span><?php echo htmlspecialchars($ta('admin.webtrees.opt_require_login', 'Nur für angemeldete Benutzer sichtbar')); ?></span>
                </label>
                <label style="display:flex; align-items:center; gap: 8px; cursor:pointer; font-size:0.9rem;">
                    <input type="hidden" name="privacy_gate" value="0">
                    <input type="checkbox" name="privacy_gate" value="1" <?php echo $privacy_gate ? 'checked' : ''; ?> style="width: 17px; height: 17px; accent-color: var(--primary);">
                    <span><?php echo htmlspecialchars($ta('admin.webtrees.opt_privacy_gate', 'DSGVO 2-Klick-Vorschaltkarte für iFrame')); ?></span>
                </label>
                <label style="display:flex; align-items:center; gap: 8px; cursor:pointer; font-size:0.9rem;">
                    <input type="hidden" name="show_name_search_btn" value="0">
                    <input type="checkbox" name="show_name_search_btn" value="1" <?php echo $show_name_search_btn ? 'checked' : ''; ?> style="width: 17px; height: 17px; accent-color: var(--primary);">
                    <span><?php echo htmlspecialchars($ta('admin.webtrees.opt_name_search', 'Namensregister-Button anzeigen')); ?></span>
                </label>
            </div>
        </div>

        <!-- 5. Sektions-Steuerung für die Startseite -->
        <div style="background: rgba(46,98,72,0.05); border: 1px solid rgba(46,98,72,0.2); border-radius: 12px; padding: 1.25rem; margin-bottom: 1.5rem;">
            <label style="display:flex; align-items:center; gap: 10px; cursor:pointer; font-weight: 600; font-size: 0.95rem; margin-bottom: 1rem;">
                <input type="hidden" name="section_enabled" value="0">
                <input type="checkbox" name="section_enabled" value="1" <?php echo $section_enabled ? 'checked' : ''; ?> style="width: 18px; height: 18px; accent-color: var(--primary);">
                <span>🌿 <?php echo htmlspecialchars($ta('admin.webtrees.section_enable', 'Eigenständige Stammbaum-Sektion auf der Startseite aktivieren')); ?></span>
            </label>

            <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem;">
                <div class="form-group" style="margin-bottom:0;">
                    <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;"><?php echo htmlspecialchars($ta('admin.webtrees.section_title_label', 'Sektions-Überschrift')); ?></label>
                    <input type="text" name="section_title" class="form-control" value="<?php echo htmlspecialchars($section_title); ?>">
                </div>
                <div class="form-group" style="margin-bottom:0;">
                    <label style="font-size:0.85rem; font-weight:600; display:block; margin-bottom:4px;"><?php echo htmlspecialchars($ta('admin.webtrees.section_subtitle_label', 'Sektions-Untertitel / Teaser')); ?></label>
                    <input type="text" name="section_subtitle" class="form-control" value="<?php echo htmlspecialchars($section_subtitle); ?>">
                </div>
            </div>
        </div>

        <!-- 6. Interaktiver Shortcode-Generator -->
        <div style="background: rgba(0,0,0,0.03); border: 1px dashed var(--border-color); border-radius: 10px; padding: 1rem; margin-bottom: 1.5rem; font-size: 0.88rem; color: var(--text-secondary);">
            <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px; margin-bottom:6px;">
                <strong style="color:var(--text-primary);"><span class="material-icons" style="font-size:16px; vertical-align:text-bottom;">code</span> <?php echo htmlspecialchars($ta('admin.webtrees.shortcode_title', 'Shortcode-Generator (für Seiten & Blog)')); ?></strong>
                <button type="button" id="wt_copy_shortcode_btn" class="btn btn-outline" style="padding:3px 10px; font-size:0.78rem;">
                    📋 <?php echo htmlspecialchars($ta('admin.webtrees.copy_btn', 'Shortcode kopieren')); ?>
                </button>
            </div>
            <code id="wt_shortcode_preview" style="display:block; background:rgba(0,0,0,0.06); padding:8px 10px; border-radius:6px; font-weight:600; color:var(--primary); word-break:break-all;">[webtrees tree="<?php echo htmlspecialchars($tree_id); ?>" person="<?php echo htmlspecialchars($default_person); ?>" mode="<?php echo htmlspecialchars($embed_mode); ?>" chart="<?php echo htmlspecialchars($chart_type); ?>" height="<?php echo htmlspecialchars((string)$iframe_height); ?>"]</code>
        </div>

        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:12px;">
            <button type="submit" class="btn btn-primary" style="display:inline-flex; align-items:center; gap:8px; padding: 10px 22px;">
                <span class="material-icons">save</span> <?php echo htmlspecialchars($ta('admin.webtrees.save', 'Webtrees-Einstellungen speichern')); ?>
            </button>

            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                <?php if (!empty($webtrees_path)): ?>
                    <button type="button" id="wt_toggle_preview_btn" class="btn btn-outline" style="display:inline-flex; align-items:center; gap:6px; font-size:0.9rem;">
                        <span class="material-icons" style="font-size:18px;">visibility</span> <?php echo htmlspecialchars($ta('admin.webtrees.preview_btn', 'Live-Vorschau testen')); ?>
                    </button>
                    <a href="<?php echo htmlspecialchars($liveTestUrl); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline" style="display:inline-flex; align-items:center; gap:6px; font-size:0.9rem;">
                        <span class="material-icons" style="font-size:18px;">open_in_new</span> <?php echo htmlspecialchars($ta('admin.webtrees.open_server_btn', 'Webtrees auf Server aufrufen')); ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <?php if (!empty($webtrees_path)): ?>
        <div id="wt_admin_preview_box" style="display:none; margin-top:1.5rem; border:1px solid var(--border-color); border-radius:12px; overflow:hidden; background:#fff;">
            <div style="padding:0.65rem 1rem; background:rgba(0,0,0,0.03); border-bottom:1px solid var(--border-color); font-size:0.85rem; font-weight:700; display:flex; justify-content:space-between; align-items:center;">
                <span><?php echo htmlspecialchars($ta('admin.webtrees.preview_heading', 'Backend-Vorschau')); ?>: <code><?php echo htmlspecialchars($liveTestUrl); ?></code></span>
            </div>
            <iframe id="wt_admin_preview_iframe" data-src="<?php echo htmlspecialchars($liveTestUrl); ?>" style="width:100%; height:480px; border:none; display:block;"></iframe>
        </div>
    <?php endif; ?>
</div>

<script>
(function() {
    const pathEl = document.getElementById('webtrees_path_input');
    const treeEl = document.getElementById('wt_tree_id_input');
    const modeEl = document.getElementById('wt_embed_mode_input');
    const chartEl = document.getElementById('wt_chart_type_input');
    const personEl = document.getElementById('wt_person_input');
    const heightEl = document.getElementById('wt_height_input');
    const outEl = document.getElementById('wt_shortcode_preview');
    const copyBtn = document.getElementById('wt_copy_shortcode_btn');
    const previewBtn = document.getElementById('wt_toggle_preview_btn');
    const previewBox = document.getElementById('wt_admin_preview_box');
    const previewFrame = document.getElementById('wt_admin_preview_iframe');

    if (pathEl) {
        pathEl.addEventListener('input', function() {
            if (/^https?:\/\//i.test(this.value)) {
                alert(<?php echo json_encode($ta('admin.webtrees.external_url_alert', 'Externe URLs sind nicht erlaubt. Die Webtrees-Installation muss auf demselben Server liegen.')); ?>);
                this.value = '/' + this.value.replace(/^https?:\/\/[^\/]+/i, '').replace(/^\/+/, '');
            }
        });
    }

    function updateShortcode() {
        if (!outEl) return;
        const attrs = [];
        if (treeEl && treeEl.value.trim()) attrs.push('tree="' + treeEl.value.trim().replace(/"/g, '') + '"');
        if (personEl && personEl.value.trim()) attrs.push('person="' + personEl.value.trim().replace(/"/g, '') + '"');
        if (modeEl && modeEl.value) attrs.push('mode="' + modeEl.value + '"');
        if (chartEl && chartEl.value) attrs.push('chart="' + chartEl.value + '"');
        if (heightEl && heightEl.value) attrs.push('height="' + heightEl.value + '"');
        outEl.textContent = '[webtrees ' + attrs.join(' ') + ']';
    }

    [treeEl, modeEl, chartEl, personEl, heightEl].forEach(function(el) {
        if (el) el.addEventListener('input', updateShortcode);
        if (el) el.addEventListener('change', updateShortcode);
    });

    if (copyBtn && outEl) {
        copyBtn.addEventListener('click', function() {
            if (navigator.clipboard) {
                navigator.clipboard.writeText(outEl.textContent).then(function() {
                    const orig = copyBtn.textContent;
                    copyBtn.textContent = '✓ ' + <?php echo json_encode($ta('admin.webtrees.copied', 'Kopiert!')); ?>;
                    setTimeout(function() { copyBtn.textContent = orig; }, 1500);
                });
            }
        });
    }

    if (previewBtn && previewBox && previewFrame) {
        previewBtn.addEventListener('click', function() {
            const open = previewBox.style.display === 'none';
            previewBox.style.display = open ? 'block' : 'none';
            if (open && !previewFrame.src) {
                previewFrame.src = previewFrame.getAttribute('data-src') || '';
            }
        });
    }
})();
</script>
