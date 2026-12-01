<?php
/**
 * ============================================================================
 * WeaveCMS – Gemeinsame Galerie-Komponente (GalleryHelper)
 * ============================================================================
 * Stellt gemeinsame Normalisierungs-, Layout- und Render-Logik für reguläre
 * Galerien (`gallery`) und Kurs-Impressionen (`past_courses`) bereit.
 */
class GalleryHelper {

    /**
     * Normalisiert Galerie-Einträge (unterstützt sowohl Legacy-Strings als auch strukturierte Arrays).
     */
    public static function normalizeItems(array $items): array {
        $normalized = [];
        $usedIds = [];
        $nextId = 1;

        foreach ($items as $item) {
            if (is_array($item) && isset($item['id']) && (int)$item['id'] >= $nextId) {
                $nextId = (int)$item['id'] + 1;
            }
        }

        foreach ($items as $idx => $item) {
            if (is_string($item)) {
                $img = trim($item);
                if ($img === '') continue;
                while (isset($usedIds[$nextId])) $nextId++;
                $id = $nextId++;
                $usedIds[$id] = true;
                $normalized[] = [
                    'id' => $id,
                    'title' => '',
                    'description' => '',
                    'image' => $img,
                    'category' => '',
                    'sort_order' => $idx + 1,
                    'translations' => []
                ];
            } elseif (is_array($item)) {
                $img = trim((string)($item['image'] ?? ''));
                if ($img === '') continue;
                $id = isset($item['id']) ? (int)$item['id'] : 0;
                if ($id <= 0 || isset($usedIds[$id])) {
                    while (isset($usedIds[$nextId])) $nextId++;
                    $id = $nextId++;
                }
                $usedIds[$id] = true;
                $normalized[] = [
                    'id' => $id,
                    'title' => (string)($item['title'] ?? ''),
                    'description' => (string)($item['description'] ?? ''),
                    'image' => $img,
                    'category' => (string)($item['category'] ?? ''),
                    'sort_order' => (int)($item['sort_order'] ?? ($idx + 1)),
                    'translations' => is_array($item['translations'] ?? null) ? $item['translations'] : []
                ];
            }
        }

        usort($normalized, function($a, $b) {
            return ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0);
        });

        return $normalized;
    }

    /**
     * Ermittelt die CSS-Container-Klasse für das aktive Galerie-Layout.
     */
    public static function getLayoutContainerClass(string $layout): string {
        switch ($layout) {
            case 'masonry':
                return 'gallery-container-masonry';
            case 'editorial':
                return 'gallery-container-editorial';
            case 'classic':
                return 'gallery-container-classic';
            case 'ambient_blur':
            default:
                return 'gallery-container-ambient';
        }
    }

    /**
     * Rendert ein Galerie-Grid für beliebige normalisierte Bild-Einträge.
     */
    public static function renderGrid(array $items, array $data, array $options = []): void {
        $cur_lang = $options['cur_lang'] ?? LanguageManager::detectLanguage($data);
        $show_categories = $options['show_categories'] ?? true;
        $lightbox_mode = $options['lightbox_mode'] ?? 'index'; // 'index' oder 'url'
        $gallery_layout = $data['settings']['gallery_layout'] ?? 'ambient_blur';
        $gallery_lightbox = $data['settings']['gallery_lightbox'] ?? true;
        $container_class = self::getLayoutContainerClass($gallery_layout);
        $root_dir = dirname(__DIR__, 2);
        ?>
        <div class="<?php echo $container_class; ?>">
            <?php foreach (array_values($items) as $idx => $item): ?>
                <?php
                    $img_raw = $item['image'] ?? '';
                    $thumb_raw = class_exists('MediaManager') ? MediaManager::getThumbUrl($img_raw, 'medium') : $img_raw;
                    $img_src = (strpos($thumb_raw, 'http://') === 0 || strpos($thumb_raw, 'https://') === 0)
                        ? $thumb_raw
                        : ((strpos($thumb_raw, '/') === 0) ? '.' . $thumb_raw : './' . $thumb_raw);
                    $full_src = (strpos($img_raw, 'http://') === 0 || strpos($img_raw, 'https://') === 0)
                        ? $img_raw
                        : ((strpos($img_raw, '/') === 0) ? '.' . $img_raw : './' . $img_raw);
                    $is_portrait = false;
                    $size_check_file = $root_dir . '/' . ltrim($thumb_raw, '/\\');
                    if (!is_file($size_check_file)) {
                        $size_check_file = $root_dir . '/' . ltrim($img_raw, '/\\');
                    }
                    if (is_file($size_check_file)) {
                        $size = @getimagesize($size_check_file);
                        if ($size && $size[1] > ($size[0] * 1.1)) {
                            $is_portrait = true;
                        }
                    }
                    $item_title = (!empty($cur_lang) && !empty($item['translations'][$cur_lang]['title'])) ? $item['translations'][$cur_lang]['title'] : ($item['title'] ?? '');
                    $item_desc = (!empty($cur_lang) && !empty($item['translations'][$cur_lang]['description'])) ? $item['translations'][$cur_lang]['description'] : ($item['description'] ?? '');
                    $img_alt = trim((string)($item['alt'] ?? $item_title)) !== '' ? ($item['alt'] ?? $item_title) : 'Galeriebild';
                    $focusStyle = class_exists('MediaManager') ? MediaManager::getFocusStyle($img_raw) : '';
                ?>
                <div class="card gallery-card <?php echo $is_portrait ? 'card-portrait' : ''; ?>" data-category="<?php echo htmlspecialchars($item['category'] ?? ''); ?>" data-index="<?php echo $idx; ?>">
                    <div class="gallery-media-wrapper <?php echo $is_portrait ? 'is-portrait' : ''; ?>"
                        <?php if ($gallery_lightbox): ?>
                            <?php if ($lightbox_mode === 'url'): ?>
                                data-action="open-lightbox-url" data-url="<?php echo htmlspecialchars($full_src, ENT_QUOTES, 'UTF-8'); ?>"
                            <?php else: ?>
                                data-action="open-lightbox" data-index="<?php echo $idx; ?>"
                            <?php endif; ?>
                            style="cursor:zoom-in;" title="<?php echo htmlspecialchars(__('gallery.zoom_hint', 'Klicken für Vollbildansicht')); ?>"
                        <?php endif; ?>>
                        <?php if ($gallery_layout === 'ambient_blur'): ?>
                            <img src="<?php echo htmlspecialchars($img_src); ?>" class="gallery-bg-blur" alt="" aria-hidden="true" loading="lazy" decoding="async" style="<?php echo htmlspecialchars($focusStyle); ?>">
                            <img src="<?php echo htmlspecialchars($img_src); ?>" class="gallery-fg-img" alt="<?php echo htmlspecialchars($img_alt); ?>" loading="lazy" style="<?php echo htmlspecialchars($focusStyle); ?>">
                        <?php else: ?>
                            <img src="<?php echo htmlspecialchars($img_src); ?>" class="gallery-fg-img" alt="<?php echo htmlspecialchars($img_alt); ?>" loading="lazy" style="<?php echo htmlspecialchars($focusStyle); ?>">
                        <?php endif; ?>
                        <?php if ($gallery_lightbox): ?>
                            <span class="lightbox-hint"><span class="material-icons" style="font-size:18px;">zoom_in</span></span>
                        <?php endif; ?>
                    </div>
                    <?php if ($item_title !== '' || ($show_categories && !empty($item['category']))): ?>
                        <div style="display:flex; justify-content:space-between; align-items:center; gap:8px;">
                            <?php if ($item_title !== ''): ?>
                                <h3 style="margin:0; font-size:1.3rem;"><?php echo htmlspecialchars($item_title); ?></h3>
                            <?php endif; ?>
                            <?php if ($show_categories && !empty($item['category'])): ?>
                                <span style="font-size:0.75rem; background:rgba(16,185,129,0.1); color:var(--primary); padding:3px 10px; border-radius:12px; font-weight:600;"><?php echo htmlspecialchars(LanguageManager::t('category.' . $item['category'], $item['category'], $cur_lang ?? null)); ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($item_desc !== ''): ?>
                        <p style="color: var(--text-secondary); font-size: 0.95rem; margin:0;"><?php echo htmlspecialchars($item_desc); ?></p>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
    }
}
