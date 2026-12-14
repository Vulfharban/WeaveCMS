<?php
/**
 * WeaveCMS – Admin Tab: Darstellung & Design (Themes, Farben, Maße, Logo, Galerie-Layout)
 * 
 * @var array $data Gesamtdatenstruktur
 * @var string $csrf_token CSRF-Schutztoken
 */
?>
        <!-- ──────────────── SECTION 5: DARSTELLUNG & DESIGN ──────────────── -->
        <div id="tab-settings" class="admin-section card" style="padding: 2.5rem;">
            <h2 style="color: var(--primary); margin-bottom: 1.5rem;">🎨 Darstellung &amp; Design</h2>
            
            <form method="POST" action="" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="action" value="update_settings">
                <input type="hidden" name="target_tab" value="tab-settings">

                <?php require __DIR__ . '/partials/settings_gallery_logo.php'; ?>

                <?php require __DIR__ . '/partials/settings_design_theme.php'; ?>

                <?php require __DIR__ . '/partials/settings_navigation.php'; ?>

                <button type="submit" class="btn btn-primary">
                    <span class="material-icons" style="font-size:18px; vertical-align:middle;">save</span> Darstellung &amp; Design speichern
                </button>
            </form>

            <?php require __DIR__ . '/partials/settings_custom_fields.php'; ?>
        </div>
