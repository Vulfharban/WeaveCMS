                <!-- ==========================================================
                     MENÜ- & TRIGGER-PLATZIERUNG: KONTAKT & IMPRESSUM
                     ========================================================== -->
                <h3 style="font-size: 1.25rem; margin-top: 2.5rem; margin-bottom: 0.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem; display:flex; align-items:center; gap:8px;">
                    <span class="material-icons" style="color:var(--primary);">tune</span> Menü-Platzierung (Kontakt &amp; Impressum)
                </h3>
                <p style="color: var(--text-secondary); font-size: 0.92rem; margin-bottom: 1.5rem; line-height:1.5;">
                    Bestimme hier, wo die Trigger für das Kontaktformular und das Impressum/Datenschutz-Slide-in auf deiner Website angezeigt werden sollen.
                </p>

                <?php 
                    $cur_contact_placement = $data['settings']['contact_placement'] ?? 'both';
                    $cur_impressum_placement = $data['settings']['impressum_placement'] ?? 'both';
                ?>

                <div class="grid-2" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
                    <!-- Kontakt Trigger -->
                    <div style="background:rgba(0,0,0,0.02); border:1px solid var(--border-color); border-radius:12px; padding:1.25rem;">
                        <span style="font-weight:700; font-size:0.98rem; color:var(--text-primary); display:flex; align-items:center; gap:8px; margin-bottom:8px;">
                            <span class="material-icons" style="font-size:18px; color:var(--primary);">mail</span> Kontakt-Button anzeigen in:
                        </span>
                        <div style="display:flex; flex-direction:column; gap:8px;">
                            <label style="display:flex; align-items:center; gap:8px; font-size:0.9rem; cursor:pointer;">
                                <input type="radio" name="contact_placement" value="header" <?php echo ($cur_contact_placement === 'header') ? 'checked' : ''; ?>>
                                <span>Nur im Header (Navigation oben)</span>
                            </label>
                            <label style="display:flex; align-items:center; gap:8px; font-size:0.9rem; cursor:pointer;">
                                <input type="radio" name="contact_placement" value="footer" <?php echo ($cur_contact_placement === 'footer') ? 'checked' : ''; ?>>
                                <span>Nur im Footer (Seitenende unten)</span>
                            </label>
                            <label style="display:flex; align-items:center; gap:8px; font-size:0.9rem; cursor:pointer;">
                                <input type="radio" name="contact_placement" value="both" <?php echo ($cur_contact_placement === 'both') ? 'checked' : ''; ?>>
                                <span><b>Header &amp; Footer (Beides)</b> <small style="color:var(--text-secondary);">(Standard)</small></span>
                            </label>
                        </div>
                    </div>

                    <!-- Impressum Trigger -->
                    <div style="background:rgba(0,0,0,0.02); border:1px solid var(--border-color); border-radius:12px; padding:1.25rem;">
                        <span style="font-weight:700; font-size:0.98rem; color:var(--text-primary); display:flex; align-items:center; gap:8px; margin-bottom:8px;">
                            <span class="material-icons" style="font-size:18px; color:var(--primary);">policy</span> Impressum &amp; Datenschutz anzeigen in:
                        </span>
                        <div style="display:flex; flex-direction:column; gap:8px;">
                            <label style="display:flex; align-items:center; gap:8px; font-size:0.9rem; cursor:pointer;">
                                <input type="radio" name="impressum_placement" value="header" <?php echo ($cur_impressum_placement === 'header') ? 'checked' : ''; ?>>
                                <span>Nur im Header (Navigation oben)</span>
                            </label>
                            <label style="display:flex; align-items:center; gap:8px; font-size:0.9rem; cursor:pointer;">
                                <input type="radio" name="impressum_placement" value="footer" <?php echo ($cur_impressum_placement === 'footer') ? 'checked' : ''; ?>>
                                <span>Nur im Footer (Seitenende unten)</span>
                            </label>
                            <label style="display:flex; align-items:center; gap:8px; font-size:0.9rem; cursor:pointer;">
                                <input type="radio" name="impressum_placement" value="both" <?php echo ($cur_impressum_placement === 'both') ? 'checked' : ''; ?>>
                                <span><b>Header &amp; Footer (Beides)</b> <small style="color:var(--text-secondary);">(Standard)</small></span>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- ==========================================================
                     WEBSITE-ARCHITEKTUR & SEITEN-STRUKTUR (PHASE 18)
                     ========================================================== -->
                <h3 style="font-size: 1.25rem; margin-top: 2.5rem; margin-bottom: 0.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem; display:flex; align-items:center; gap:8px;">
                    <span class="material-icons" style="color:var(--primary);">account_tree</span> Website-Architektur &amp; Seiten-Struktur
                </h3>
                <p style="color: var(--text-secondary); font-size: 0.92rem; margin-bottom: 1.5rem; line-height:1.5;">
                    Bestimme hier, wie deine Website strukturiert ist. Du kannst jederzeit nahtlos zwischen modernem One-Pager und einer klassischen Multi-Page Website wechseln:
                </p>

                <?php 
                    $cur_arch = SectionManager::getSiteArchitecture($data);
                ?>

                <div class="layout-options-grid" style="margin-bottom: 2rem;">
                    <!-- Option 1: One-Pager (Default) -->
                    <label class="layout-card <?php echo ($cur_arch === 'onepage') ? 'selected' : ''; ?>" onclick="selectLayoutCard(this)">
                        <input type="radio" name="site_architecture" value="onepage" <?php echo ($cur_arch === 'onepage') ? 'checked' : ''; ?>>
                        <div style="display:flex; justify-content:space-between; align-items:center;">
                            <span class="layout-badge">⭐ Standard (One-Pager)</span>
                        </div>
                        <h4 style="margin:0; font-size:1.15rem; color:var(--text-primary);">One-Pager</h4>
                        <p style="color:var(--text-secondary); font-size:0.88rem; margin:0; line-height:1.4;">
                            Alle aktiven Inhaltsbereiche (Galerie, Workshops, Blog, Downloads etc.) liegen fortlaufend auf der Startseite. Die Menüpunkte springen sanft per Anker (#sektion) dorthin.
                        </p>
                    </label>

                    <!-- Option 2: Multi-Page -->
                    <label class="layout-card <?php echo ($cur_arch === 'multipage') ? 'selected' : ''; ?>" onclick="selectLayoutCard(this)">
                        <input type="radio" name="site_architecture" value="multipage" <?php echo ($cur_arch === 'multipage') ? 'checked' : ''; ?>>
                        <div>
                            <span class="layout-badge" style="background:rgba(59, 130, 246, 0.15); color:#2563eb;">Klassisch</span>
                        </div>
                        <h4 style="margin:0; font-size:1.15rem; color:var(--text-primary);">Klassische Multi-Page Website</h4>
                        <p style="color:var(--text-secondary); font-size:0.88rem; margin:0; line-height:1.4;">
                            Startseite als kompakte Begrüßung / Teaser. Hauptbereiche (Galerie, Workshops, Blog, Downloads, Shop, Stammbaum) erhalten eigene URLs (/?page=galerie etc.) und werden als eigenständige Unterseiten aufgerufen.
                        </p>
                    </label>

                    <!-- Option 3: Hybrid -->
                    <label class="layout-card <?php echo ($cur_arch === 'hybrid') ? 'selected' : ''; ?>" onclick="selectLayoutCard(this)">
                        <input type="radio" name="site_architecture" value="hybrid" <?php echo ($cur_arch === 'hybrid') ? 'checked' : ''; ?>>
                        <div>
                            <span class="layout-badge" style="background:rgba(217, 119, 6, 0.15); color:var(--accent);">Flexibel</span>
                        </div>
                        <h4 style="margin:0; font-size:1.15rem; color:var(--text-primary);">Individuell / Hybrid</h4>
                        <p style="color:var(--text-secondary); font-size:0.88rem; margin:0; line-height:1.4;">
                            Volle Freiheit: Im Sektionen-Manager kann für jede Sektion einzeln festgelegt werden, ob sie auf der Startseite, als Einzelseite oder auf beiden erscheinen soll.
                        </p>
                    </label>
                </div>

                <!-- ==========================================================
                     MENÜ-STIL, NAVIGATION & POSITION (PHASE 19)
                     ========================================================== -->
                <h3 style="font-size: 1.25rem; margin-top: 2.5rem; margin-bottom: 0.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem; display:flex; align-items:center; gap:8px;">
                    <span class="material-icons" style="color:var(--primary);">menu_open</span> Menü-Aufbau &amp; Navigations-Stil
                </h3>
                <p style="color: var(--text-secondary); font-size: 0.92rem; margin-bottom: 1.5rem; line-height:1.5;">
                    Wähle hier die Gestaltungsart und Position deiner Website-Navigation. Bei der vertikalen Sidebar-Navigation klappt das Menü auf Mobilgeräten (&lt;= 992px) automatisch als kompakte Kopfzeile mit Slide-in-Drawer ein.
                </p>

                <?php 
                    $cur_menu_style = ThemeManager::getActiveMenuStyle($data);
                    $cur_sidebar_pos = ThemeManager::getSidebarPosition($data);
                    $available_menu_types = ThemeManager::getMenuTypes($data);
                ?>

                <div class="layout-options-grid" style="margin-bottom: 1.5rem;">
                    <?php foreach ($available_menu_types as $mKey => $mInfo): ?>
                        <label class="layout-card <?php echo ($cur_menu_style === $mKey) ? 'selected' : ''; ?>" onclick="selectMenuStyleCard(this, '<?php echo htmlspecialchars($mKey); ?>')">
                            <input type="radio" name="menu_style" value="<?php echo htmlspecialchars($mKey); ?>" <?php echo ($cur_menu_style === $mKey) ? 'checked' : ''; ?>>
                            <div>
                                <span class="layout-badge" <?php if (!empty($mInfo['badge']) && $mInfo['badge'] === 'Standard') echo 'style="background:rgba(46,98,72,0.15); color:var(--primary);"'; ?>>
                                    <?php echo htmlspecialchars($mInfo['badge'] ?? 'Layout'); ?>
                                </span>
                            </div>
                            <h4 style="margin:0; font-size:1.15rem; color:var(--text-primary); display:flex; align-items:center; gap:8px;">
                                <span class="material-icons" style="color:var(--primary); font-size:22px;"><?php echo htmlspecialchars($mInfo['icon'] ?? 'menu'); ?></span>
                                <span><?php echo htmlspecialchars($mInfo['title']); ?></span>
                            </h4>
                            <p style="color:var(--text-secondary); font-size:0.88rem; margin:0; line-height:1.4;">
                                <?php echo htmlspecialchars($mInfo['description']); ?>
                            </p>
                        </label>
                    <?php endforeach; ?>
                </div>

                <!-- Zusätzliche Sidebar-Optionen (erscheinen wenn vertikale Sidebar gewählt ist) -->
                <div id="sidebar-position-options" style="background:rgba(46,98,72,0.04); border:1px solid rgba(46,98,72,0.22); border-radius:12px; padding:1.25rem; margin-bottom:2rem; <?php echo ($cur_menu_style === 'vertical_sidebar') ? 'display:block;' : 'display:none;'; ?>">
                    <span style="font-weight:700; font-size:0.98rem; color:var(--text-primary); display:flex; align-items:center; gap:8px; margin-bottom:8px;">
                        <span class="material-icons" style="font-size:18px; color:var(--primary);">vertical_split</span> Ausrichtung der vertikalen Sidebar:
                    </span>
                    <p style="font-size:0.86rem; color:var(--text-secondary); margin-bottom:1rem; line-height:1.4;">
                        Lege fest, an welchem Bildschirmrand die feste Seitenleiste auf Desktop-Displays andocken soll:
                    </p>
                    <div style="display:flex; gap:1.5rem; flex-wrap:wrap;">
                        <label style="display:inline-flex; align-items:center; gap:8px; cursor:pointer; font-size:0.95rem; font-weight:600;">
                            <input type="radio" name="sidebar_position" value="left" <?php echo ($cur_sidebar_pos === 'left') ? 'checked' : ''; ?>>
                            <span>Links fixiert (Standard)</span>
                        </label>
                        <label style="display:inline-flex; align-items:center; gap:8px; cursor:pointer; font-size:0.95rem; font-weight:600;">
                            <input type="radio" name="sidebar_position" value="right" <?php echo ($cur_sidebar_pos === 'right') ? 'checked' : ''; ?>>
                            <span>Rechts fixiert</span>
                        </label>
                    </div>
                </div>

                <!-- ==========================================================
                     BESUCHER-BARRIEREFREIHEITSLEISTE (PHASE 16)
                     ========================================================== -->
                <h3 style="font-size: 1.25rem; margin-top: 2.5rem; margin-bottom: 0.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem; display:flex; align-items:center; gap:8px;">
                    <span class="material-icons" style="color:var(--primary);">accessibility_new</span> Besucher-Barrierefreiheit &amp; Ansicht
                </h3>
                <p style="color: var(--text-secondary); font-size: 0.92rem; margin-bottom: 1.5rem; line-height:1.5;">
                    Ermögliche deinen Website-Besuchern maximalen Lesekomfort durch dezente Bedienelemente direkt in der Navigation.
                </p>

                <?php 
                    $cur_a11y_bar = !empty($data['settings']['accessibility_bar_enabled']);
                ?>
                <div style="background:rgba(0,0,0,0.02); border:1px solid var(--border-color); border-radius:12px; padding:1.25rem; margin-bottom:2rem;">
                    <label style="display:inline-flex; align-items:flex-start; gap:12px; cursor:pointer;">
                        <input type="checkbox" name="accessibility_bar_enabled" value="1" <?php echo $cur_a11y_bar ? 'checked' : ''; ?> style="width:20px; height:20px; margin-top:2px; accent-color:var(--primary);">
                        <div>
                            <span style="font-weight:700; font-size:1rem; color:var(--text-primary); display:block;">
                                Besucher-Barrierefreiheit &amp; Ansicht im Menü anzeigen
                            </span>
                            <span style="font-size:0.86rem; color:var(--text-secondary); line-height:1.45; display:block; margin-top:4px;">
                                Bindet dezent in die Navigation (neben der Sprachauswahl) Bedienelemente für Live Hell-/Dunkelmodus (🌙/☀️ mit Tooltip) und stufenlosen Schriftgrößen-Zoom (A- / A+) ein. Einstellungen der Besucher werden automatisch im Browser gespeichert.
                            </span>
                        </div>
                    </label>
                </div>

                <!-- ==========================================================
                     MEHRSPRACHIGKEIT (i18n) & SPRACHENAUSWAHL (PHASE 8)
                     ========================================================== -->
                <div style="background: rgba(0,0,0,0.02); border: 1px solid var(--border-color); border-radius: 14px; padding: 1.5rem; margin-top: 2rem; margin-bottom: 2rem;">
                    <h3 style="font-size: 1.2rem; margin: 0 0 0.5rem 0; display:flex; align-items:center; gap:8px;">
                        <span class="material-icons" style="color:var(--primary);">language</span> <?php echo __a('admin.settings.i18n_title', 'Mehrsprachigkeit &amp; Sprachenauswahl (West-/Südeuropa &amp; Skandinavien)'); ?>
                    </h3>
                    <p style="color: var(--text-secondary); font-size: 0.92rem; margin-bottom: 1.5rem; line-height:1.5;">
                        <?php echo __a('admin.settings.i18n_desc', 'Aktiviere hier zusätzliche Sprachen für deine Website. Sobald mehr als eine Sprache aktiv ist, erscheint im Frontend automatisch ein dezenter Sprachumschalter im Header und im Mobilmenü.'); ?>
                    </p>

                    <?php 
                        $all_supported_languages = LanguageManager::getSupportedLanguages();
                        $cur_primary_lang = LanguageManager::getPrimaryLanguage($data);
                        $cur_active_langs = LanguageManager::getActiveLanguages($data);
                    ?>

                    <!-- 1. Hauptsprache -->
                    <div class="form-group" style="margin-bottom: 1.5rem; max-width: 480px;">
                        <label style="font-weight: 700; color: var(--text-primary); margin-bottom: 0.4rem; display:block;">
                            <?php echo __a('admin.settings.primary_lang_label', 'Primäre Hauptsprache (Standard)'); ?>
                        </label>
                        <select name="primary_language" class="form-control" style="padding: 10px 12px; font-size: 0.95rem;">
                            <?php foreach ($all_supported_languages as $code => $info): ?>
                                <option value="<?php echo htmlspecialchars($code); ?>" <?php echo ($code === $cur_primary_lang) ? 'selected' : ''; ?>>
                                    <?php echo $info['flag'] . ' ' . htmlspecialchars($info['name']) . ' (' . htmlspecialchars($info['native']) . ') [' . strtoupper($code) . ']'; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small style="color: var(--text-secondary); display:block; margin-top: 5px; font-size: 0.82rem;">
                            <?php echo __a('admin.settings.primary_lang_hint', 'Die Hauptsprache dient als Basis-Inhalt und automatischer Fallback für unvollständige Übersetzungen.'); ?>
                        </small>
                    </div>

                    <!-- 2. Aktivierte Sprachen (Katalog) -->
                    <div style="margin-bottom: 0;">
                        <label style="font-weight: 700; color: var(--text-primary); margin-bottom: 0.75rem; display:block;">
                            <?php echo __a('admin.settings.active_langs_label', 'Aktivierte Sprachen für Besucher'); ?>
                        </label>
                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); gap: 10px;">
                            <?php foreach ($all_supported_languages as $code => $info): ?>
                                <?php 
                                    $is_active = in_array($code, $cur_active_langs, true);
                                    $is_primary = ($code === $cur_primary_lang);
                                ?>
                                <label style="display:flex; align-items:center; gap: 10px; padding: 10px 12px; border-radius: 10px; border: 1px solid var(--border-color); background: rgba(255,255,255,0.02); cursor: pointer;">
                                    <input type="checkbox" name="active_languages[]" value="<?php echo htmlspecialchars($code); ?>" <?php echo ($is_active || $is_primary) ? 'checked' : ''; ?> <?php if ($is_primary) echo 'disabled title="Die Hauptsprache ist stets aktiv"'; ?>>
                                    <span style="font-size: 1.3rem;"><?php echo $info['flag']; ?></span>
                                    <div>
                                        <div style="font-weight: 600; font-size: 0.9rem; color: var(--text-primary);">
                                            <?php echo htmlspecialchars($info['native']); ?>
                                            <small style="color:var(--text-secondary); font-weight:normal;">(<?php echo strtoupper($code); ?>)</small>
                                        </div>
                                        <small style="font-size: 0.75rem; color: var(--text-secondary);"><?php echo htmlspecialchars($info['region']); ?></small>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

