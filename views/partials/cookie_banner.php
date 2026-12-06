<?php
/**
 * ============================================================================
 * WeaveCMS Frontend Partial: Cookie-Hinweis & Einwilligungs-Banner
 * ============================================================================
 *
 * @var array $data
 */

$cookieProfile = CookieConsentManager::getDetectedProfile($data ?? []);
if (empty($cookieProfile['should_render'])) {
    return;
}

$isOptIn = ($cookieProfile['effective_mode'] === 'opt_in');
$nonceAttr = SecurityManager::cspNonceAttr();
?>
<div id="weave-cookie-banner"
     role="dialog"
     aria-live="polite"
     aria-label="<?php echo htmlspecialchars(__('cookie.title', 'Cookie-Hinweis & Datenschutz')); ?>"
     style="display:none; position:fixed; left:1rem; right:1rem; bottom:1rem; z-index:99990; max-width:760px; margin:0 auto; background:var(--card-bg, #ffffff); color:var(--text-primary, #1f2937); border:1px solid var(--border-color, rgba(0,0,0,0.14)); border-radius:var(--card-radius, 16px); box-shadow:0 14px 38px rgba(0,0,0,0.22); padding:1.15rem 1.35rem; font-size:0.92rem; line-height:1.5;">
    <div style="display:flex; flex-direction:column; gap:0.75rem;">
        <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:0.75rem; flex-wrap:wrap;">
            <strong style="font-size:1rem; color:var(--primary, #2e6248); display:inline-flex; align-items:center; gap:6px;">
                <span aria-hidden="true">🍪</span>
                <span><?php echo htmlspecialchars($isOptIn ? __('cookie.heading_optin', 'Cookie- & Einwilligungseinstellungen') : __('cookie.heading_notice', 'Hinweis zu technisch notwendigen Cookies')); ?></span>
            </strong>
            <a href="#datenschutz" id="weave-cookie-privacy-link" style="color:var(--primary, #2e6248); font-size:0.84rem; font-weight:600; text-decoration:underline;">
                <?php echo htmlspecialchars(__('nav.impressum', 'Impressum & Datenschutz')); ?>
            </a>
        </div>

        <p style="margin:0; color:var(--text-secondary, #4b5563);">
            <?php echo htmlspecialchars($cookieProfile['banner_text']); ?>
        </p>

        <?php if ($isOptIn): ?>
            <div id="weave-cookie-details" style="display:none; background:rgba(0,0,0,0.03); border:1px solid var(--border-color, rgba(0,0,0,0.1)); border-radius:10px; padding:0.75rem 0.9rem; font-size:0.84rem;">
                <label style="display:flex; align-items:center; gap:8px; margin-bottom:0.45rem; opacity:0.85;">
                    <input type="checkbox" checked disabled>
                    <span><strong><?php echo htmlspecialchars(__('cookie.cat_essential', 'Technisch notwendig')); ?></strong> (<?php echo htmlspecialchars(implode(', ', array_slice($cookieProfile['essential_reasons'], 0, 4))); ?>)</span>
                </label>
                <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                    <input type="checkbox" id="weave-cookie-opt-external">
                    <span><strong><?php echo htmlspecialchars(__('cookie.cat_external', 'Externe Inhalte & Integrationen')); ?></strong><?php if (!empty($cookieProfile['external_plugins'])): ?> (<?php echo htmlspecialchars(implode(', ', $cookieProfile['external_plugins'])); ?>)<?php endif; ?></span>
                </label>
            </div>
        <?php endif; ?>

        <div style="display:flex; justify-content:flex-end; align-items:center; gap:0.55rem; flex-wrap:wrap;">
            <?php if ($isOptIn): ?>
                <button type="button" id="weave-cookie-toggle-details" class="btn btn-outline" style="padding:0.45rem 0.85rem; font-size:0.84rem;">
                    <?php echo htmlspecialchars(__('cookie.btn_settings', 'Einstellungen')); ?>
                </button>
                <button type="button" id="weave-cookie-btn-essential" class="btn btn-outline" style="padding:0.45rem 0.95rem; font-size:0.84rem;">
                    <?php echo htmlspecialchars(__('cookie.btn_essential', 'Nur notwendige')); ?>
                </button>
                <button type="button" id="weave-cookie-btn-save-custom" class="btn btn-primary" style="display:none; padding:0.45rem 0.95rem; font-size:0.84rem;">
                    <?php echo htmlspecialchars(__('cookie.btn_save', 'Auswahl speichern')); ?>
                </button>
                <button type="button" id="weave-cookie-btn-accept-all" class="btn btn-primary" style="padding:0.45rem 1.05rem; font-size:0.84rem;">
                    <?php echo htmlspecialchars(__('cookie.btn_accept_all', 'Alle akzeptieren')); ?>
                </button>
            <?php else: ?>
                <button type="button" id="weave-cookie-btn-ack" class="btn btn-primary" style="padding:0.45rem 1.1rem; font-size:0.85rem;">
                    <?php echo htmlspecialchars(__('cookie.btn_ack', 'Verstanden')); ?>
                </button>
            <?php endif; ?>
        </div>
    </div>
</div>

<button type="button"
        id="weave-cookie-reopen"
        title="<?php echo htmlspecialchars(__('cookie.reopen_title', 'Cookie-Einstellungen öffnen')); ?>"
        aria-label="<?php echo htmlspecialchars(__('cookie.reopen_title', 'Cookie-Einstellungen öffnen')); ?>"
        style="display:none; position:fixed; left:0.9rem; bottom:0.9rem; z-index:99980; width:36px; height:36px; border-radius:999px; border:1px solid var(--border-color, rgba(0,0,0,0.16)); background:var(--card-bg, #ffffff); color:var(--text-primary, #1f2937); box-shadow:0 4px 12px rgba(0,0,0,0.14); cursor:pointer; font-size:1rem; line-height:1; align-items:center; justify-content:center;">
    🍪
</button>

<script<?php echo $nonceAttr; ?>>
(function () {
    const STORAGE_KEY = 'weave_cookie_consent_v1';
    const EFFECTIVE_MODE = <?php echo json_encode($cookieProfile['effective_mode']); ?>;
    const banner = document.getElementById('weave-cookie-banner');
    const reopenBtn = document.getElementById('weave-cookie-reopen');
    if (!banner) return;

    function readConsent() {
        try {
            const raw = localStorage.getItem(STORAGE_KEY);
            return raw ? JSON.parse(raw) : null;
        } catch (e) {
            return null;
        }
    }

    function writeConsent(consent) {
        const payload = {
            version: 1,
            mode: EFFECTIVE_MODE,
            essential: true,
            external: !!consent.external,
            updated_at: new Date().toISOString()
        };
        try {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(payload));
        } catch (e) {}
        banner.style.display = 'none';
        if (reopenBtn) reopenBtn.style.display = 'inline-flex';
        window.dispatchEvent(new CustomEvent('weave:cookie-consent-updated', { detail: payload }));
    }

    function openBanner() {
        const existing = readConsent();
        const extBox = document.getElementById('weave-cookie-opt-external');
        if (extBox && existing) extBox.checked = !!existing.external;
        banner.style.display = 'block';
        if (reopenBtn) reopenBtn.style.display = 'none';
    }

    window.WeaveCookieConsent = {
        getState: readConsent,
        hasConsent: function (category) {
            if (category === 'essential') return true;
            const c = readConsent();
            return !!(c && c[category]);
        },
        openSettings: openBanner
    };

    const existing = readConsent();
    const needsUpgradeToOptIn = (EFFECTIVE_MODE === 'opt_in' && existing && existing.mode !== 'opt_in' && typeof existing.external !== 'boolean');
    if (!existing || needsUpgradeToOptIn) {
        openBanner();
    } else if (reopenBtn) {
        reopenBtn.style.display = 'inline-flex';
    }

    if (reopenBtn) reopenBtn.addEventListener('click', openBanner);

    const privacyLink = document.getElementById('weave-cookie-privacy-link');
    if (privacyLink) {
        privacyLink.addEventListener('click', function () {
            const toggle = document.getElementById('menu-toggle-impressum');
            if (toggle) toggle.checked = true;
            if (typeof switchLegalTab === 'function') switchLegalTab('datenschutz');
        });
    }

    const ackBtn = document.getElementById('weave-cookie-btn-ack');
    if (ackBtn) ackBtn.addEventListener('click', function () { writeConsent({ external: false }); });

    const essentialBtn = document.getElementById('weave-cookie-btn-essential');
    if (essentialBtn) essentialBtn.addEventListener('click', function () { writeConsent({ external: false }); });

    const acceptAllBtn = document.getElementById('weave-cookie-btn-accept-all');
    if (acceptAllBtn) acceptAllBtn.addEventListener('click', function () { writeConsent({ external: true }); });

    const detailsBtn = document.getElementById('weave-cookie-toggle-details');
    const detailsBox = document.getElementById('weave-cookie-details');
    const saveCustomBtn = document.getElementById('weave-cookie-btn-save-custom');
    if (detailsBtn && detailsBox) {
        detailsBtn.addEventListener('click', function () {
            const open = detailsBox.style.display !== 'none';
            detailsBox.style.display = open ? 'none' : 'block';
            if (saveCustomBtn) saveCustomBtn.style.display = open ? 'none' : 'inline-block';
        });
    }
    if (saveCustomBtn) {
        saveCustomBtn.addEventListener('click', function () {
            const extBox = document.getElementById('weave-cookie-opt-external');
            writeConsent({ external: !!(extBox && extBox.checked) });
        });
    }
})();
</script>
