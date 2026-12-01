<?php
/**
 * ============================================================================
 * WeaveCMS Sektions-View: Galerie
 * ============================================================================
 *
 * @var array $data
 * @var array $categories
 * @var array $visible_gallery
 */
require_once dirname(__DIR__, 2) . '/libs/php/GalleryHelper.php';
?>
<!-- Gallery Section -->
<section id="gallery">
    <?php $cur_lang = $cur_lang ?? LanguageManager::detectLanguage($data); ?>
    <h2 style="margin-bottom: 1rem; text-align: center;"><?php echo htmlspecialchars($data['texts']['gallery_title'] ?? 'Galerie & Handarbeit'); ?></h2>
    <?php if (!empty($data['texts']['gallery_subtitle'])): ?>
        <p style="text-align: center; color: var(--text-secondary); max-width: 650px; margin: 0 auto 3rem auto;">
            <?php echo htmlspecialchars($data['texts']['gallery_subtitle']); ?>
        </p>
    <?php endif; ?>

    <?php if (empty($visible_gallery)): ?>
        <p style="text-align: center; color: var(--text-secondary);"><?php echo htmlspecialchars(__('gallery.no_items', 'Noch keine Werkstücke in der Galerie.')); ?></p>
    <?php else: ?>
        <!-- Category Filter Buttons -->
        <div class="filter-container">
            <button class="filter-btn active" data-action="filter-gallery" data-category="all"><?php echo htmlspecialchars(__('btn.filter_all', 'Alle')); ?></button>
            <?php foreach ($categories as $cat): ?>
                <button class="filter-btn" data-action="filter-gallery" data-category="<?php echo htmlspecialchars($cat, ENT_QUOTES, 'UTF-8'); ?>"><?php echo htmlspecialchars(LanguageManager::t('category.' . $cat, $cat, $cur_lang ?? null)); ?></button>
            <?php endforeach; ?>
        </div>

        <?php
            GalleryHelper::renderGrid($visible_gallery, $data, [
                'cur_lang' => $cur_lang,
                'show_categories' => true,
                'lightbox_mode' => 'index'
            ]);
        ?>
    <?php endif; ?>
</section>
