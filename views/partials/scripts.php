<?php
/**
 * ============================================================================
 * WeaveCMS Frontend Partial: Scripts & Lightbox Modal
 * ============================================================================
 *
 * @var array $data
 * @var array $visible_gallery
 */
?>
    <!-- Lightbox Modal -->
    <div id="gallery-lightbox" class="lightbox-modal" data-action="close-lightbox-backdrop" aria-hidden="true">
        <button class="lightbox-close" data-action="close-lightbox" aria-label="Schließen" title="Schließen (Esc)">
            <span class="material-icons">close</span>
        </button>
        <button class="lightbox-nav lightbox-prev" data-action="change-lightbox" data-dir="-1" aria-label="Vorheriges Bild" title="Vorheriges Bild (Pfeil links)">
            <span class="material-icons">chevron_left</span>
        </button>
        <button class="lightbox-nav lightbox-next" data-action="change-lightbox" data-dir="1" aria-label="Nächstes Bild" title="Nächstes Bild (Pfeil rechts)">
            <span class="material-icons">chevron_right</span>
        </button>
        
        <div class="lightbox-content">
            <div class="lightbox-media-box">
                <img id="lightbox-img" src="" alt="">
            </div>
            <div class="lightbox-caption">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:10px; margin-bottom: 0.4rem;">
                    <h3 id="lightbox-title" style="margin:0; font-size:1.3rem; color:#fff;"></h3>
                    <span id="lightbox-category" class="lightbox-badge"></span>
                </div>
                <p id="lightbox-desc" style="margin:0; font-size:0.95rem; color:#d1d5db; line-height:1.5;"></p>
                <div id="lightbox-counter" style="margin-top:0.5rem; font-size:0.8rem; color:#9ca3af; text-align:right;"></div>
            </div>
        </div>
    </div>

    <!-- Dynamische Server-Daten vor dem Hauptskript bereitstellen -->
    <script<?php echo SecurityManager::cspNonceAttr(); ?>>
        window.SERVER_GALLERY_ITEMS = <?php echo json_encode(array_values(array_map(function($item) use ($cur_lang) {
            $raw = $item['image'] ?? '';
            $img_src = (strpos($raw, 'http://') === 0 || strpos($raw, 'https://') === 0)
                ? $raw
                : ((strpos($raw, '/') === 0) ? '.' . $raw : './' . $raw);
            $item_title = (!empty($cur_lang) && !empty($item['translations'][$cur_lang]['title'])) ? $item['translations'][$cur_lang]['title'] : ($item['title'] ?? '');
            $item_desc = (!empty($cur_lang) && !empty($item['translations'][$cur_lang]['description'])) ? $item['translations'][$cur_lang]['description'] : ($item['description'] ?? '');
            $item_cat = LanguageManager::t('category.' . ($item['category'] ?? ''), $item['category'] ?? '', $cur_lang ?? null);
            return [
                'id' => $item['id'],
                'title' => $item_title,
                'category' => $item_cat,
                'description' => $item_desc,
                'image' => $img_src
            ];
        }, $visible_gallery))); ?>;
        
        window.SERVER_SPAM_ICONS = <?php echo json_encode(array_values(CaptchaManager::getActiveIcons($data, $cur_lang))); ?>;
        window.SERVER_SMTP_ENABLED = <?php echo (!empty($data['settings']['smtp']['enabled']) && !empty($data['settings']['smtp']['host'])) ? 'true' : 'false'; ?>;
        window.CONTACT_MAIL_GREETING = <?php echo json_encode($data['texts']['contact_mail_greeting'] ?? 'Hallo Maxima,'); ?>;
        window.COURSE_REQUEST_TEMPLATE = <?php echo json_encode($data['texts']['course_request_template'] ?? "Hallo Maxima,\n\nich interessiere mich für deinen Workshop \"{kurs}\" am {datum} ({uhrzeit}) in {ort} und möchte fragen, ob noch Plätze frei sind.\n\nViele Grüße"); ?>;
    </script>
    
    <!-- Externes Haupt-JavaScript einbinden -->
    <script<?php echo SecurityManager::cspNonceAttr(); ?> src="libs/js/main.js?v=<?php echo file_exists(dirname(__DIR__, 2) . '/libs/js/main.js') ? filemtime(dirname(__DIR__, 2) . '/libs/js/main.js') : time(); ?>"></script>
    <script<?php echo SecurityManager::cspNonceAttr(); ?>>
        if (typeof initGalleryData === 'function') initGalleryData(window.SERVER_GALLERY_ITEMS);
        if (typeof initSpamIcons === 'function') initSpamIcons(window.SERVER_SPAM_ICONS);

        // Umschalten zwischen Impressum und Datenschutzerklärung im Rechts-Slide-In
        function switchLegalTab(tab) {
            const impPanel = document.getElementById('legal-panel-impressum');
            const dsPanel = document.getElementById('legal-panel-datenschutz');
            const impBtn = document.getElementById('legal-tab-btn-impressum');
            const dsBtn = document.getElementById('legal-tab-btn-datenschutz');
            if (!impPanel || !dsPanel) return;

            if (tab === 'datenschutz') {
                impPanel.style.display = 'none';
                dsPanel.style.display = 'block';
                if (impBtn) { impBtn.className = 'btn btn-outline'; }
                if (dsBtn) { dsBtn.className = 'btn btn-primary'; }
            } else {
                impPanel.style.display = 'flex';
                dsPanel.style.display = 'none';
                if (impBtn) { impBtn.className = 'btn btn-primary'; }
                if (dsBtn) { dsBtn.className = 'btn btn-outline'; }
            }
        }

        // Falls Hash #datenschutz in der URL steht, direkt das Datenschutz-Panel aktivieren
        if (window.location.hash === '#datenschutz') {
            const toggle = document.getElementById('menu-toggle-impressum');
            if (toggle) toggle.checked = true;
            switchLegalTab('datenschutz');
        }

        // DSGVO 2-Klick-Loader für [map] und [video] Embed-Karten
        document.addEventListener('click', function(e) {
            const btn = e.target && e.target.closest ? e.target.closest('[data-embed-trigger="1"]') : null;
            if (!btn) return;
            const card = btn.closest('.weave-embed-card');
            if (!card) return;
            const src = card.getAttribute('data-embed-src') || '';
            const height = parseInt(card.getAttribute('data-embed-height') || '360', 10) || 360;
            if (!src || !/^https:\/\//i.test(src)) return;
            const iframe = document.createElement('iframe');
            iframe.src = src;
            iframe.loading = 'lazy';
            iframe.allowFullscreen = true;
            iframe.referrerPolicy = 'no-referrer-when-downgrade';
            iframe.style.cssText = 'width:100%; height:' + height + 'px; border:0; border-radius:12px; display:block; margin:1.25rem 0;';
            card.replaceWith(iframe);
        });
    </script>
    <?php include __DIR__ . '/cookie_banner.php'; ?>
</body>
</html>
