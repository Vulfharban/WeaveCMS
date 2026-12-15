<?php
/**
 * WeaveCMS – Admin Tab: Impressum, Kontaktdaten & DSGVO-Datenschutzerklärung
 * 
 * @var array $data Gesamtdatenstruktur
 * @var string $csrf_token CSRF-Schutztoken
 */
?>
        <!-- ──────────────── SECTION 2: IMPRESSUM & CONTACT DATA ──────────────── -->
        <div id="tab-impressum" class="admin-section card" style="padding: 2.5rem;">
            <h2 style="color: var(--primary); margin-bottom: 1.5rem;">📋 <?php echo __a('admin.impressum.title', 'Impressum, Rechtliches & Datenschutz verwalten'); ?></h2>
            <p style="color: var(--text-secondary); font-size: 0.95rem; margin-bottom: 2rem;">
                <?php echo __a('admin.impressum.subtitle', 'Hier kannst du alle Adress-, Kontakt-, Impressums- und DSGVO-Datenschutzdaten anpassen. Diese werden automatisch im Ausklappmenü (Kontakt & Impressum/Datenschutz) sowie im Fußbereich der Website angezeigt.'); ?>
            </p>

            <form method="POST" action="">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                <input type="hidden" name="action" value="update_impressum">
                
                <!-- 1. Betreiber & Kontaktdaten -->
                <div style="background: rgba(0,0,0,0.02); border: 1px solid var(--border-color); border-radius: 14px; padding: 1.5rem; margin-bottom: 1.75rem;">
                    <h3 style="font-size: 1.15rem; margin: 0 0 1.25rem 0; color: var(--text-primary); display:flex; align-items:center; gap:8px;">
                        👤 <?php echo __a('admin.impressum.section_contact', 'Betreiber & Kontaktdaten'); ?>
                    </h3>
                    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1.25rem;">
                        <div class="form-group" style="margin-bottom:0;">
                            <label><?php echo __a('admin.impressum.field_name', 'Vollständiger Name / Inhaberin'); ?></label>
                            <input type="text" name="contact_name" class="form-control" value="<?php echo htmlspecialchars($data['texts']['contact_name'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label><?php echo __a('admin.impressum.field_street', 'Straße & Hausnummer'); ?></label>
                            <input type="text" name="contact_street" class="form-control" value="<?php echo htmlspecialchars($data['texts']['contact_street'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label><?php echo __a('admin.impressum.field_city', 'PLZ & Ort'); ?></label>
                            <input type="text" name="contact_city" class="form-control" value="<?php echo htmlspecialchars($data['texts']['contact_city'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label><?php echo __a('admin.impressum.field_phone', 'Telefonnummer'); ?></label>
                            <input type="text" name="contact_phone" class="form-control" value="<?php echo htmlspecialchars($data['texts']['contact_phone'] ?? ''); ?>" placeholder="+49 173 ...">
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label><?php echo __a('admin.impressum.field_email', 'E-Mail-Adresse'); ?></label>
                            <input type="email" name="contact_email" class="form-control" value="<?php echo htmlspecialchars($data['texts']['contact_email'] ?? ''); ?>" required>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label><?php echo __a('admin.impressum.field_instagram', 'Instagram-Account Name'); ?></label>
                            <input type="text" name="contact_instagram" class="form-control" value="<?php echo htmlspecialchars($data['texts']['contact_instagram'] ?? ''); ?>" placeholder="z. B. maxima.musterfrau">
                        </div>
                    </div>
                </div>

                <!-- 2. Rechtliche Angaben (§ 5 TMG) -->
                <div style="background: rgba(0,0,0,0.02); border: 1px solid var(--border-color); border-radius: 14px; padding: 1.5rem; margin-bottom: 1.75rem;">
                    <h3 style="font-size: 1.15rem; margin: 0 0 1.25rem 0; color: var(--text-primary); display:flex; align-items:center; gap:8px;">
                        ⚖️ <?php echo __a('admin.impressum.section_legal', 'Rechtliche Angaben (§ 5 TMG Impressum)'); ?>
                    </h3>
                    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.25rem; margin-bottom: 1.25rem;">
                        <div class="form-group" style="margin-bottom:0;">
                            <label><?php echo __a('admin.impressum.field_supervisory', 'Zuständige Aufsichtsbehörde / Kammer'); ?></label>
                            <input type="text" name="impressum_supervisory" class="form-control" value="<?php echo htmlspecialchars($data['texts']['impressum_supervisory'] ?? 'Handwerkskammer Schwerin'); ?>" placeholder="z. B. Handwerkskammer Schwerin">
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label><?php echo __a('admin.impressum.field_vat_id', 'Umsatzsteuer-ID / Steuerhinweis'); ?></label>
                            <input type="text" name="impressum_vat_id" class="form-control" value="<?php echo htmlspecialchars($data['texts']['impressum_vat_id'] ?? 'Gemäß § 19 UStG wird keine Umsatzsteuer berechnet (Kleinunternehmerregelung).'); ?>" placeholder="z. B. Kleinunternehmer gem. § 19 UStG">
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label><?php echo __a('admin.impressum.field_disclaimer', 'Haftungsausschluss / Rechtliche Hinweise'); ?></label>
                        <textarea name="impressum_disclaimer" class="form-control" rows="4"><?php echo htmlspecialchars($data['texts']['impressum_disclaimer'] ?? 'Trotz sorgfältiger inhaltlicher Kontrolle übernehmen wir keine Haftung für die Inhalte externer Links. Für den Inhalt der verlinkten Seiten sind ausschließlich deren Betreiber verantwortlich.'); ?></textarea>
                    </div>
                </div>

                <!-- ──────────────── DSGVO DATENSCHUTZERKLÄRUNG ──────────────── -->
                <div style="background: rgba(16, 185, 129, 0.03); border: 1px solid rgba(16, 185, 129, 0.2); border-radius: 14px; padding: 1.5rem; margin-bottom: 2rem;">
                    <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:1rem; flex-wrap:wrap; margin-bottom:0.75rem;">
                        <div>
                            <h3 style="font-size: 1.2rem; margin:0; color:var(--text-primary); display:flex; align-items:center; gap:8px;">
                                <span class="material-icons" style="color:var(--primary); font-size:22px;">shield</span>
                                <?php echo __a('admin.impressum.section_privacy', 'Datenschutzerklärung (DSGVO Art. 13)'); ?>
                            </h3>
                            <p style="color: var(--text-secondary); font-size: 0.88rem; margin: 4px 0 0 0;">
                                <?php echo __a('admin.impressum.privacy_subtitle', 'Vollständig abmahnsicherer Text für deine Website. Unterstützt übersichtliche Markdown-Formatierung (z. B. ### Überschrift, **Fett**, - Listenpunkt).'); ?>
                            </p>
                        </div>
                        <button type="button" class="btn btn-outline" style="padding: 6px 12px; font-size: 0.82rem; display:inline-flex; align-items:center; gap:6px;" onclick="loadDefaultPrivacyPolicy();" title="<?php echo htmlspecialchars(__a('admin.impressum.btn_load_default_privacy', 'Standard-DSGVO-Vorlage einfügen')); ?>">
                            <span class="material-icons" style="font-size:16px;">restore</span> <?php echo __a('admin.impressum.btn_load_default_privacy', 'Standard-DSGVO-Vorlage einfügen'); ?>
                        </button>
                    </div>

                    <?php 
                        $cur_privacy = !empty($data['settings']['privacy_policy_text']) 
                            ? $data['settings']['privacy_policy_text'] 
                            : (!empty($data['texts']['privacy_policy_text']) ? $data['texts']['privacy_policy_text'] : get_default_privacy_policy_text($data));
                    ?>
                    <div class="form-group" style="margin-bottom: 0;">
                        <textarea id="privacy_policy_text" name="privacy_policy_text" class="form-control" rows="12" style="font-family: monospace, sans-serif; font-size: 0.88rem; line-height: 1.55; white-space: pre-wrap;"><?php echo htmlspecialchars($cur_privacy); ?></textarea>
                        <small style="color:var(--text-secondary); font-size:0.8rem; margin-top:6px; display:block;">
                            <?php echo __a('admin.impressum.privacy_hint', 'Wird im Slide-In-Menü "Impressum & Datenschutz" dynamisch und sicher formatiert ausgegeben.'); ?>
                        </small>
                    </div>
                </div>

                <!-- ──────────────── COOKIE-HINWEIS & EINWILLIGUNGS-BANNER ──────────────── -->
                <?php
                    $cookieProf = class_exists('CookieConsentManager')
                        ? CookieConsentManager::getDetectedProfile($data)
                        : ['configured_mode' => 'auto', 'effective_mode' => 'notice', 'external_plugins' => [], 'essential_reasons' => []];
                    $curCookieMode = $cookieProf['configured_mode'];
                    $curCookieText = $data['settings']['cookie_banner_text'] ?? '';
                ?>
                <div style="background: rgba(59, 130, 246, 0.04); border: 1px solid rgba(59, 130, 246, 0.22); border-radius: 14px; padding: 1.5rem; margin-bottom: 2rem;">
                    <h3 style="font-size: 1.2rem; margin: 0 0 0.5rem 0; color: var(--text-primary); display:flex; align-items:center; gap:8px;">
                        <span>🍪</span>
                        <span><?php echo __a('admin.impressum.section_cookie', 'Cookie-Hinweis & Einwilligungs-Banner (TTDSG § 25 / DSGVO)'); ?></span>
                    </h3>
                    <p style="color: var(--text-secondary); font-size: 0.88rem; margin: 0 0 1rem 0;">
                        <?php echo __a('admin.impressum.cookie_status_label', 'Erkannte Plugin-Anforderung:'); ?>
                        <?php if (!empty($cookieProf['external_plugins'])): ?>
                            <strong style="color: #b45309;">Opt-In erforderlich</strong> (aktive externe Integrationen: <?php echo htmlspecialchars(implode(', ', $cookieProf['external_plugins'])); ?>)
                        <?php else: ?>
                            <strong style="color: var(--primary);">Nur technisch notwendige Cookies</strong> (<?php echo htmlspecialchars(implode(', ', array_slice($cookieProf['essential_reasons'], 0, 4))); ?>)
                        <?php endif; ?>
                    </p>

                    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.25rem;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label><?php echo __a('admin.impressum.cookie_mode_label', 'Banner-Modus'); ?></label>
                            <select name="cookie_banner_mode" class="form-control">
                                <option value="auto" <?php echo $curCookieMode === 'auto' ? 'selected' : ''; ?>>Automatisch nach aktiven Plugins (Empfohlen)</option>
                                <option value="notice" <?php echo $curCookieMode === 'notice' ? 'selected' : ''; ?>>Immer kompakter Hinweis (Nur technisch notwendig)</option>
                                <option value="opt_in" <?php echo $curCookieMode === 'opt_in' ? 'selected' : ''; ?>>Immer mit Opt-In (Alle akzeptieren / Nur notwendige)</option>
                                <option value="disabled" <?php echo $curCookieMode === 'disabled' ? 'selected' : ''; ?>>Deaktiviert (Kein Banner anzeigen)</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label><?php echo __a('admin.impressum.cookie_text_label', 'Eigener Hinweistext (optional, leer = Standardtext)'); ?></label>
                            <input type="text" name="cookie_banner_text" class="form-control" value="<?php echo htmlspecialchars($curCookieText); ?>" placeholder="Leer lassen für automatischen Text je nach Modus">
                        </div>
                    </div>
                </div>

                <!-- 5. E-Mail-Texte & Vorlagen -->
                <div style="background: rgba(0,0,0,0.02); border: 1px solid var(--border-color); border-radius: 14px; padding: 1.5rem; margin-bottom: 2rem;">
                    <h3 style="font-size: 1.15rem; margin: 0 0 0.5rem 0; color: var(--text-primary); display:flex; align-items:center; gap:8px;">
                        ✉️ <?php echo __a('admin.impressum.section_email', 'E-Mail-Texte & Vorlagen'); ?>
                    </h3>
                    <p style="color: var(--text-secondary); font-size: 0.88rem; margin-bottom: 1.25rem; line-height: 1.4;">
                        <?php echo __a('admin.impressum.email_subtitle', 'Passe hier die vorgefertigten Texte an, die im Kontaktformular und bei Kursanfragen generiert werden.'); ?>
                    </p>

                    <div class="form-group" style="margin-bottom: 1.25rem;">
                        <label><?php echo __a('admin.impressum.field_greeting', 'E-Mail-Anrede / Begrüßung (z. B. "Hallo Maxima,")'); ?></label>
                        <input type="text" name="contact_mail_greeting" class="form-control" value="<?php echo htmlspecialchars($data['texts']['contact_mail_greeting'] ?? 'Hallo Maxima,'); ?>" placeholder="z. B. Hallo Maxima,">
                        <small style="color:var(--text-secondary); font-size:0.8rem; margin-top:4px; display:block;">
                            <?php echo __a('admin.impressum.greeting_hint', 'Wird als persönliche Anrede an den Anfang der generierten Nachricht gesetzt.'); ?>
                        </small>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label><?php echo __a('admin.impressum.field_course_tpl', 'Textvorlage für Kursanfragen (beim Klick auf "Kurs anfragen")'); ?></label>
                        <textarea name="course_request_template" class="form-control" rows="4"><?php echo htmlspecialchars($data['texts']['course_request_template'] ?? "Hallo Maxima,\n\nich interessiere mich für deinen Kurs \"{kurs}\" am {datum} ({uhrzeit}) in {ort} und möchte fragen, ob noch Plätze frei sind.\n\nViele Grüße"); ?></textarea>
                        <small style="color:var(--text-secondary); font-size:0.8rem; margin-top:4px; display:block;">
                            <?php echo __a('admin.impressum.course_tpl_hint', 'Verfügbare Platzhalter: {kurs}, {datum}, {uhrzeit}, {ort}'); ?>
                        </small>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">
                    <span class="material-icons" style="font-size:18px; vertical-align:middle;">save</span> <?php echo __a('admin.impressum.save_btn', 'Impressum, Kontaktdaten & Datenschutzerklärung speichern'); ?>
                </button>
            </form>
        </div>
