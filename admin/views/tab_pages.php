<?php
/**
 * WeaveCMS – Admin Tab: Freie Einzelseiten (Custom Subpages)
 * 
 * Ermöglicht das Anlegen und Verwalten eigenständiger Inhaltsseiten
 * (z. B. Über die Werkstatt, Anfahrt & Parken, Nachhaltigkeit) mit
 * Markdown-Formatierung, eigenem Slug, Menü-Verknüpfung und Mehrsprachigkeit.
 * 
 * @var array $data Gesamtdatenstruktur
 * @var string $csrf_token CSRF-Schutztoken
 */

$pages = $data['pages'] ?? [];
$total_pages = count($pages);
$published_pages = 0;
$in_nav_count = 0;
foreach ($pages as $pg) {
    if (($pg['status'] ?? 'published') === 'published') {
        $published_pages++;
    }
    if (!empty($pg['in_nav'])) {
        $in_nav_count++;
    }
}

$active_langs = LanguageManager::getActiveLanguages($data);
$primary_lang = LanguageManager::getPrimaryLanguage($data);
$supported_langs = LanguageManager::getSupportedLanguages();
?>
        <!-- ──────────────── SECTION PAGES: FREIE EINZELSEITEN ──────────────── -->
        <div id="tab-pages" class="admin-section card" style="padding: 2.5rem;">
            <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:1rem; margin-bottom: 1.5rem;">
                <div>
                    <h2 style="color: var(--primary); margin-bottom: 0.5rem; display:flex; align-items:center; gap:8px;">
                        <span class="material-icons" style="font-size:28px;">article</span> <?php echo __a('admin.pages.title'); ?>
                    </h2>
                    <p style="color: var(--text-secondary); font-size: 0.95rem; margin:0;">
                        <?php echo __a('admin.pages.subtitle'); ?>
                    </p>
                </div>
                <div style="display:flex; align-items:center; gap:12px;">
                    <button type="button" class="btn btn-primary" onclick="openPageEditor()">
                        <span class="material-icons" style="font-size:18px;">add_circle</span> <?php echo __a('admin.pages.btn_new'); ?>
                    </button>
                </div>
            </div>

            <!-- Kennzahlen-Karten -->
            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
                <div style="background: rgba(255,255,255,0.03); border:1px solid var(--border-color); border-radius:12px; padding: 1rem 1.25rem;">
                    <div style="font-size: 0.8rem; color: var(--text-secondary); text-transform:uppercase; letter-spacing:0.5px; font-weight:700;"><?php echo __a('admin.pages.kpi_total'); ?></div>
                    <div style="font-size: 1.8rem; font-weight: 800; color: var(--text-primary); margin-top:4px;"><?php echo $total_pages; ?></div>
                </div>
                <div style="background: rgba(16, 185, 129, 0.05); border:1px solid rgba(16, 185, 129, 0.3); border-radius:12px; padding: 1rem 1.25rem;">
                    <div style="font-size: 0.8rem; color: #10b981; text-transform:uppercase; letter-spacing:0.5px; font-weight:700;"><?php echo __a('admin.pages.kpi_published'); ?></div>
                    <div style="font-size: 1.8rem; font-weight: 800; color: #10b981; margin-top:4px;"><?php echo $published_pages; ?></div>
                </div>
                <div style="background: rgba(59, 130, 246, 0.05); border:1px solid rgba(59, 130, 246, 0.3); border-radius:12px; padding: 1rem 1.25rem;">
                    <div style="font-size: 0.8rem; color: #3b82f6; text-transform:uppercase; letter-spacing:0.5px; font-weight:700;"><?php echo __a('admin.pages.kpi_in_nav'); ?></div>
                    <div style="font-size: 1.8rem; font-weight: 800; color: #3b82f6; margin-top:4px;"><?php echo $in_nav_count; ?></div>
                </div>
            </div>

            <?php require __DIR__ . '/partials/pages_editor.php'; ?>

            <?php require __DIR__ . '/partials/pages_list.php'; ?>
        </div>

        <?php require __DIR__ . '/partials/pages_preview_modal.php'; ?>

        <?php require __DIR__ . '/partials/pages_scripts.php'; ?>
