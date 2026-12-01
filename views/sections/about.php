<?php
/**
 * ============================================================================
 * WeaveCMS Sektions-View: Über mich & Atelier
 * ============================================================================
 *
 * @var array $data
 */
$about_img = trim((string)($data['texts']['about_image'] ?? ''));
$about_align = $data['texts']['about_image_align'] ?? 'flow_left';
$about_size = $data['texts']['about_image_size'] ?? 'medium';
$size_px = ['small' => 220, 'medium' => 320, 'large' => 420][$about_size] ?? 320;
?>
<!-- About Section -->
<section id="about">
    <style>
        .about-text-body::after { content: ""; display: table; clear: both; }
        .about-media-figure { margin: 0 0 1.5rem 0; max-width: 100%; }
        .about-media-figure img { width: 100%; height: auto; display: block; border-radius: 16px; box-shadow: 0 10px 30px rgba(0,0,0,0.12); object-fit: cover; }
        .about-media-figure.align-top_center { margin: 0 auto 1.75rem auto; float: none; }
        @media (min-width: 769px) {
            .about-media-figure.align-flow_left { float: left; margin: 0.25rem 2rem 1.25rem 0; }
            .about-media-figure.align-flow_right { float: right; margin: 0.25rem 0 1.25rem 2rem; }
        }
    </style>
    <div style="display: grid; grid-template-columns: 1fr; gap: 3rem; align-items: center;">
        <div>
            <h2 style="color: var(--primary);"><?php echo htmlspecialchars($data['texts']['about_title'] ?? ''); ?></h2>
            <div class="about-text-body" style="font-size: 1.1rem; color: var(--text-secondary); max-width: 900px; line-height: 1.7;">
                <?php if ($about_img !== ''):
                    $about_thumb = class_exists('MediaManager') ? MediaManager::getThumbUrl($about_img, 'medium') : $about_img;
                    $about_src = (strpos($about_thumb, 'http://') === 0 || strpos($about_thumb, 'https://') === 0)
                        ? $about_thumb
                        : ((strpos($about_thumb, '/') === 0) ? '.' . $about_thumb : './' . ltrim($about_thumb, './'));
                    $about_focus = class_exists('MediaManager') ? MediaManager::getFocusStyle($about_img) : '';
                ?>
                    <figure class="about-media-figure align-<?php echo htmlspecialchars($about_align); ?>" style="width: <?php echo (int)$size_px; ?>px;">
                        <img src="<?php echo htmlspecialchars($about_src); ?>" alt="<?php echo htmlspecialchars($data['texts']['about_title'] ?? 'Über mich'); ?>" loading="lazy" style="<?php echo htmlspecialchars($about_focus); ?>">
                    </figure>
                <?php endif; ?>
                <?php 
                    $about_raw = $data['texts']['about_text'] ?? '';
                    $about_html = MarkdownParser::parse($about_raw);
                    if (class_exists('PluginManager')) {
                        $about_html = PluginManager::applyFilters('content_shortcodes', $about_html, $data);
                    }
                    echo $about_html;
                ?>
            </div>
        </div>
    </div>
</section>
