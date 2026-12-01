<?php
/**
 * ============================================================================
 * WeaveCMS Sektions-View: Impressionen vergangener Kurse
 * ============================================================================
 * Nutzt dieselbe Galerie-Engine (GalleryHelper) wie die Hauptgalerie inkl.
 * aktivem Galerie-Layout und Lightbox-Vollbildansicht.
 *
 * @var array $data
 */
require_once dirname(__DIR__, 2) . '/libs/php/GalleryHelper.php';
$past_items = GalleryHelper::normalizeItems($data['past_courses'] ?? []);
?>
<!-- Historical Course Images Section -->
<?php if (!empty($past_items)): ?>
<section id="past_courses">
    <?php $cur_lang = $cur_lang ?? LanguageManager::detectLanguage($data); ?>
    <h3 style="margin-bottom: 1rem; font-size: 1.5rem; text-align: center;"><?php echo htmlspecialchars($data['texts']['past_courses_title'] ?? 'Impressionen vergangener Kurse'); ?></h3>
    <?php if (!empty($data['texts']['past_courses_subtitle'])): ?>
        <p style="text-align: center; color: var(--text-secondary); max-width: 650px; margin: 0 auto 2rem auto; font-size: 0.95rem;">
            <?php echo htmlspecialchars($data['texts']['past_courses_subtitle']); ?>
        </p>
    <?php endif; ?>
    <?php
        GalleryHelper::renderGrid($past_items, $data, [
            'cur_lang' => $cur_lang,
            'show_categories' => false,
            'lightbox_mode' => 'url'
        ]);
    ?>
</section>
<?php endif; ?>
