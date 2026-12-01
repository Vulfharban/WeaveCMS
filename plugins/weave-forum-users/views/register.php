<?php
/**
 * Frontend: Forum Register View (mit E-Mail-Token-Verifizierung, Forum-Richtlinien & DSGVO-Zustimmung)
 */
if (!defined('WEAVE_VERSION') && !defined('DEFAULT_ADMIN_PASSWORD')) {
    exit;
}

$currentUser = ForumUserManager::getCurrentUser();
if ($currentUser) {
    $dispName = ForumUserManager::getDisplayName($currentUser);
    echo '<div style="max-width:480px; margin:32px auto; padding:20px; border-radius:12px; background:#eff6ff; border:1px solid #bfdbfe; color:#1e40af; text-align:center;">'
       . 'Du bist bereits als <strong>' . htmlspecialchars($dispName) . '</strong> angemeldet.'
       . '</div>';
    return;
}

$error = $_SESSION['forum_auth_error'] ?? '';
unset($_SESSION['forum_auth_error']);

$forumGuidelines = ForumUserManager::getForumGuidelines();
$siteData = $GLOBALS['data'] ?? ($data ?? []);
$privacyPolicyRaw = !empty($siteData['settings']['privacy_policy_text'])
    ? $siteData['settings']['privacy_policy_text']
    : (!empty($siteData['texts']['privacy_policy_text'])
        ? $siteData['texts']['privacy_policy_text']
        : (function_exists('get_default_privacy_policy_text') ? get_default_privacy_policy_text($siteData) : ''));
$privacyPolicyHtml = '';
if (trim($privacyPolicyRaw) !== '') {
    $privacyPolicyHtml = class_exists('MarkdownParser')
        ? MarkdownParser::parse($privacyPolicyRaw)
        : nl2br(htmlspecialchars($privacyPolicyRaw));
} else {
    $privacyPolicyHtml = '<p>Informationen zur Verarbeitung Ihrer personenbezogenen Daten (Benutzername, E-Mail-Adresse, Beiträge) gemäß Art. 6 Abs. 1 lit. a DSGVO finden Sie in unserer Datenschutzerklärung im Impressum-/Datenschutz-Bereich dieser Website.</p>';
}
$fuserCfg = class_exists('PluginManager') ? PluginManager::getPluginConfig('weave-forum-users', $siteData) : [];
$regMode = $fuserCfg['registration_mode'] ?? 'email_verify';

if ($regMode === 'closed') {
    ?>
    <div style="max-width: 500px; margin: 36px auto; background: #ffffff; border: 1px solid #cbd5e1; border-top: 5px solid #f59e0b; border-radius: 14px; padding: 30px; text-align: center; box-shadow: 0 8px 24px rgba(0, 0, 0, 0.05);">
        <div style="width: 52px; height: 52px; margin: 0 auto 12px auto; border-radius: 50%; background: #fef3c7; color: #d97706; display: flex; align-items: center; justify-content: center;">
            <span class="material-icons" style="font-size: 26px;">lock</span>
        </div>
        <h2 style="margin: 0 0 8px 0; font-size: 1.35rem; font-weight: 800; color: #0f172a;">Registrierung derzeit deaktiviert</h2>
        <p style="margin: 0 0 20px 0; font-size: 13.5px; color: #64748b; line-height: 1.55;">
            Die Neuregistrierung von Forum-Konten ist momentan geschlossen. Wenn du bereits ein Konto besitzt, kannst du dich hier anmelden.
        </p>
        <a href="?page=forum&view=login" class="kunena-btn-primary" style="display:inline-flex; align-items:center; gap:6px; padding: 10px 22px; text-decoration:none;">
            <span class="material-icons" style="font-size: 18px;">login</span> Zum Login
        </a>
    </div>
    <?php
    return;
}
?>

<div style="max-width: 500px; margin: 36px auto; background: #ffffff; border: 1px solid #cbd5e1; border-top: 5px solid var(--primary, #2e6248); border-radius: 14px; padding: 30px; box-shadow: 0 8px 24px rgba(0, 0, 0, 0.05);">
    <div style="text-align: center; margin-bottom: 22px;">
        <div style="width: 52px; height: 52px; margin: 0 auto 12px auto; border-radius: 50%; background: rgba(46, 98, 72, 0.1); color: var(--primary, #2e6248); display: flex; align-items: center; justify-content: center;">
            <span class="material-icons" style="font-size: 26px;">person_add</span>
        </div>
        <h2 style="margin: 0 0 6px 0; font-size: 1.4rem; font-weight: 800; color: #0f172a;"><?= htmlspecialchars(function_exists('__') ? __('forum_users.register_title', 'Forum-Konto erstellen') : 'Forum-Konto erstellen') ?></h2>
        <p style="margin: 0; font-size: 13px; color: #64748b;">Erstelle dein kostenloses Profil für unsere Community.</p>
    </div>

    <?php if ($regMode === 'direct_open'): ?>
        <div style="margin-bottom: 18px; padding: 11px 14px; border-radius: 10px; background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; font-size: 12.5px; line-height: 1.45; display: flex; align-items: flex-start; gap: 9px;">
            <span class="material-icons" style="font-size: 18px; color: #16a34a; margin-top: 1px; flex-shrink: 0;">bolt</span>
            <span>Dein Konto wird nach dem Absenden <strong>sofort freigeschaltet</strong> und du kannst direkt im Forum schreiben.</span>
        </div>
    <?php else: ?>
        <div style="margin-bottom: 18px; padding: 11px 14px; border-radius: 10px; background: #f8fafc; border: 1px solid #e2e8f0; color: #475569; font-size: 12.5px; line-height: 1.45; display: flex; align-items: flex-start; gap: 9px;">
            <span class="material-icons" style="font-size: 18px; color: var(--primary, #2e6248); margin-top: 1px; flex-shrink: 0;">mark_email_unread</span>
            <span>
                Nach der Registrierung erhältst du eine <strong>Bestätigungs-E-Mail mit einem Aktivierungslink</strong>.
                <?php if ($regMode === 'approval'): ?>
                    Nach der E-Mail-Bestätigung wird dein Konto zusätzlich durch einen Administrator freigeschaltet.
                <?php else: ?>
                    Erst nach Klick auf diesen Link wird dein Konto zur Anmeldung freigeschaltet.
                <?php endif; ?>
            </span>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div style="margin-bottom: 18px; padding: 12px 14px; border-radius: 10px; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; font-size: 13px; display: flex; align-items: center; gap: 8px;">
            <span class="material-icons" style="font-size: 18px; flex-shrink: 0;">error_outline</span>
            <span><?= htmlspecialchars($error) ?></span>
        </div>
    <?php endif; ?>

    <form method="post" action="?forum_auth=register" style="display: flex; flex-direction: column; gap: 15px;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
        
        <div>
            <label style="display: block; font-size: 12.5px; font-weight: 700; color: #1e293b; margin-bottom: 5px;">Gewünschter Benutzername:</label>
            <input type="text" name="username" required autofocus autocomplete="username" placeholder="z. B. Holzwurm99" pattern="^[a-zA-Z0-9_\-\.]+$" title="Buchstaben, Zahlen, Punkte, Bindestriche"
                   style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; outline: none; box-sizing: border-box;">
            <span style="display:block; font-size: 11px; color: #64748b; margin-top: 4px;">Mindestens 3 Zeichen. Nur Buchstaben, Zahlen, Punkte und Bindestriche.</span>
        </div>

        <div>
            <label style="display: block; font-size: 12.5px; font-weight: 700; color: #1e293b; margin-bottom: 5px;">E-Mail-Adresse (für Bestätigungs-Link):</label>
            <input type="email" name="email" required autocomplete="email" placeholder="max@beispiel.de"
                   style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; outline: none; box-sizing: border-box;">
        </div>

        <div>
            <label style="display: block; font-size: 12.5px; font-weight: 700; color: #1e293b; margin-bottom: 5px;">Passwort:</label>
            <input type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="Mindestens 8 Zeichen"
                   style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; outline: none; box-sizing: border-box;">
        </div>

        <div>
            <label style="display: block; font-size: 12.5px; font-weight: 700; color: #1e293b; margin-bottom: 5px;">Passwort wiederholen:</label>
            <input type="password" name="password_confirm" required minlength="8" autocomplete="new-password" placeholder="Passwort bestätigen"
                   style="width: 100%; padding: 10px 14px; border: 1px solid #cbd5e1; border-radius: 8px; font-size: 14px; outline: none; box-sizing: border-box;">
        </div>

        <!-- Pflicht-Zustimmungen: Forum-Richtlinien & Datenschutz/DSGVO -->
        <div style="padding: 14px; border-radius: 10px; background: #f8fafc; border: 1px solid #cbd5e1; display: flex; flex-direction: column; gap: 12px; margin-top: 2px;">
            <label style="display: flex; align-items: flex-start; gap: 10px; font-size: 12.5px; line-height: 1.45; color: #1e293b; cursor: pointer;">
                <input type="checkbox" name="accept_forum_rules" value="1" required style="margin-top: 3px; width: 16px; height: 16px; accent-color: var(--primary, #2e6248); flex-shrink: 0;">
                <span>
                    Ich habe die <a href="#forum-guidelines" data-open-modal="forumGuidelinesModal" style="color: var(--primary, #2e6248); font-weight: 700; text-decoration: underline;">Forum-Richtlinien (Netiquette)</a> gelesen und erkenne diese verbindlich an. *
                </span>
            </label>

            <label style="display: flex; align-items: flex-start; gap: 10px; font-size: 12.5px; line-height: 1.45; color: #1e293b; cursor: pointer;">
                <input type="checkbox" name="accept_privacy_dsgvo" value="1" required style="margin-top: 3px; width: 16px; height: 16px; accent-color: var(--primary, #2e6248); flex-shrink: 0;">
                <span>
                    Ich habe die <a href="#datenschutz" data-open-modal="forumPrivacyModal" style="color: var(--primary, #2e6248); font-weight: 700; text-decoration: underline;">Datenschutzrichtlinien</a> zur Kenntnis genommen und stimme der Speicherung und Verarbeitung meiner personenbezogenen Daten (Benutzername, E-Mail-Adresse, Beiträge) gemäß <strong>DSGVO (Art. 6 Abs. 1 lit. a)</strong> für die Nutzung des Forums zu. *
                </span>
            </label>
        </div>

        <button type="submit" class="kunena-btn-primary" style="width: 100%; justify-content: center; padding: 11px; font-size: 14px; cursor: pointer; margin-top: 4px;">
            <?php if ($regMode === 'direct_open'): ?>
                <span class="material-icons" style="font-size: 18px;">person_add</span> Konto jetzt erstellen
            <?php else: ?>
                <span class="material-icons" style="font-size: 18px;">mark_email_read</span> Registrieren &amp; Bestätigungs-E-Mail anfordern
            <?php endif; ?>
        </button>

        <div style="text-align: center; margin-top: 8px; font-size: 13px; color: #64748b;">
            Bereits registriert? <a href="?page=forum&view=login" style="color: var(--primary, #2e6248); font-weight: 700; text-decoration: none;">Hier anmelden</a>
        </div>
    </form>
</div>

<!-- Modal für Forum-Richtlinien -->
<dialog id="forumGuidelinesModal" style="border: none; border-radius: 16px; padding: 0; width: 92%; max-width: 560px; background: #ffffff; color: #0f172a; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25);">
    <div style="display: flex; align-items: center; justify-content: space-between; padding: 18px 22px; background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
        <h3 style="margin: 0; font-size: 1.1rem; font-weight: 800; display: flex; align-items: center; gap: 8px;">
            <span class="material-icons" style="color: var(--primary, #2e6248);">gavel</span>
            <span>Forum-Richtlinien &amp; Netiquette</span>
        </h3>
        <button type="button" data-close-modal style="background: transparent; border: none; cursor: pointer; color: #64748b; display: flex;">
            <span class="material-icons">close</span>
        </button>
    </div>
    <div style="padding: 22px; font-size: 13.5px; line-height: 1.65; color: #334155; max-height: 60vh; overflow-y: auto; white-space: pre-line;"><?= htmlspecialchars($forumGuidelines) ?></div>
    <div style="padding: 14px 22px; background: #f8fafc; border-top: 1px solid #e2e8f0; text-align: right;">
        <button type="button" class="kunena-btn-primary" data-close-modal style="cursor: pointer;">Verstanden &amp; Schließen</button>
    </div>
</dialog>

<!-- Modal für Datenschutzrichtlinien (DSGVO) -->
<dialog id="forumPrivacyModal" style="border: none; border-radius: 16px; padding: 0; width: 92%; max-width: 640px; background: #ffffff; color: #0f172a; box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25);">
    <div style="display: flex; align-items: center; justify-content: space-between; padding: 18px 22px; background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
        <h3 style="margin: 0; font-size: 1.1rem; font-weight: 800; display: flex; align-items: center; gap: 8px;">
            <span class="material-icons" style="color: var(--primary, #2e6248);">shield</span>
            <span>Datenschutzrichtlinien (DSGVO)</span>
        </h3>
        <button type="button" data-close-modal style="background: transparent; border: none; cursor: pointer; color: #64748b; display: flex;">
            <span class="material-icons">close</span>
        </button>
    </div>
    <div style="padding: 22px; font-size: 13.5px; line-height: 1.65; color: #334155; max-height: 60vh; overflow-y: auto;"><?= $privacyPolicyHtml ?></div>
    <div style="padding: 14px 22px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; align-items: center; justify-content: space-between; gap: 10px; flex-wrap: wrap;">
        <button type="button" id="openLegalPrivacyBtn" class="kunena-btn-secondary" style="cursor: pointer;">
            <span class="material-icons" style="font-size: 16px;">open_in_new</span> Impressum &amp; Datenschutz öffnen
        </button>
        <button type="button" class="kunena-btn-primary" data-close-modal style="cursor: pointer;">Verstanden &amp; Schließen</button>
    </div>
</dialog>

<?php
$cspNonce = class_exists('SecurityManager') && method_exists('SecurityManager', 'getCspNonce')
    ? SecurityManager::getCspNonce()
    : '';
$nonceAttr = $cspNonce !== '' ? ' nonce="' . htmlspecialchars($cspNonce, ENT_QUOTES, 'UTF-8') . '"' : '';
?>
<script<?= $nonceAttr ?>>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-open-modal]').forEach(function (trigger) {
        trigger.addEventListener('click', function (event) {
            event.preventDefault();
            event.stopPropagation();
            var modalId = this.getAttribute('data-open-modal');
            var dialog = document.getElementById(modalId);
            if (dialog && typeof dialog.showModal === 'function') {
                dialog.showModal();
            }
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var dialog = this.closest('dialog');
            if (dialog) {
                dialog.close();
            }
        });
    });

    var legalBtn = document.getElementById('openLegalPrivacyBtn');
    if (legalBtn) {
        legalBtn.addEventListener('click', function () {
            var dialog = this.closest('dialog');
            if (dialog) {
                dialog.close();
            }
            var toggle = document.getElementById('menu-toggle-impressum');
            if (toggle) {
                toggle.checked = true;
            }
            if (typeof switchLegalTab === 'function') {
                switchLegalTab('datenschutz');
            }
        });
    }
});
</script>