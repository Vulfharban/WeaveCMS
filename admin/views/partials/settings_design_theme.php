                <!-- ==========================================================
                     🎨 SEITEN-LAYOUT & DESIGN-SYSTEM (HYBRID-MODELL)
                     ========================================================== -->
                <h3 style="font-size: 1.25rem; margin-top: 2rem; margin-bottom: 0.5rem; border-bottom: 1px solid var(--border-color); padding-bottom: 0.5rem; display:flex; align-items:center; gap:8px;">
                    <span class="material-icons" style="color:var(--primary);">palette</span> Seiten-Layout &amp; Design-System
                </h3>
                <p style="color: var(--text-secondary); font-size: 0.92rem; margin-bottom: 1.5rem; line-height:1.5;">
                    Passe das optische Erscheinungsbild deiner Website an. Wähle eines der harmonischen Natur-Farbthemen (1-Klick) oder stimme Farben, Seitenbreite, Schriftgrößen und Galerie-Abstände ganz nach deinen Wünschen fein ab.
                </p>

                <?php
                    $cur_theme = $data['settings']['design_theme'] ?? 'nature_classic';
                    $cur_width = $data['settings']['container_width'] ?? '1200px';
                    $cur_primary = $data['settings']['primary_color'] ?? '#2e6248';
                    $cur_accent = $data['settings']['accent_color'] ?? '#b26c39';
                    $cur_bg = $data['settings']['bg_color'] ?? '#fbf9f6';
                    $cur_font_scale = $data['settings']['font_scale'] ?? '100%';
                    $cur_card_radius = $data['settings']['card_radius'] ?? '20px';
                    $cur_gallery_gap = $data['settings']['gallery_gap'] ?? '2rem';
                ?>

                <!-- 1. Kuratierte 1-Klick-Natur-Themes -->
                <label style="font-weight:700; color:var(--text-primary); margin-bottom:0.5rem; display:block;">
                    🌿 1. Natur-Farbthemen (1-Klick Vorlagen)
                </label>
                <p style="color: var(--text-secondary); font-size: 0.88rem; margin-bottom: 1rem; line-height:1.4;">
                    Beim Klick auf ein Farbthema werden die passenden Primär-, Akzent- und Hintergrundfarben automatisch vorausgewählt.
                </p>

                <div class="layout-options-grid" style="grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); margin-bottom: 2rem;">
                    <!-- Theme 1: Weidenglück (Standard) -->
                    <label class="layout-card <?php echo ($cur_theme === 'nature_classic') ? 'selected' : ''; ?>" onclick="selectDesignTheme(this, 'nature_classic')">
                        <input type="radio" name="design_theme" value="nature_classic" <?php echo ($cur_theme === 'nature_classic') ? 'checked' : ''; ?>>
                        <div style="display:flex; gap:6px; margin: 6px 0 12px 0;">
                            <span class="theme-swatch" style="background:#2e6248;" title="Primär: Waldgrün"></span>
                            <span class="theme-swatch" style="background:#b26c39;" title="Akzent: Weidenton"></span>
                            <span class="theme-swatch" style="background:#fbf9f6; border:1px solid rgba(0,0,0,0.15);" title="Hintergrund: Leinenweiß"></span>
                        </div>
                        <h4 style="margin:0; font-size:1.05rem; color:var(--text-primary);">Weidenglück <span class="layout-badge" style="font-size:0.7rem; vertical-align:middle;">Standard</span></h4>
                        <p style="color:var(--text-secondary); font-size:0.82rem; margin:0; line-height:1.35;">
                            Das bewährte Originaldesign: Sanftes Naturleinen, Waldgrün und warmer Weidenton.
                        </p>
                    </label>

                    <!-- Theme 2: Moor & Bernstein -->
                    <label class="layout-card <?php echo ($cur_theme === 'moor_amber') ? 'selected' : ''; ?>" onclick="selectDesignTheme(this, 'moor_amber')">
                        <input type="radio" name="design_theme" value="moor_amber" <?php echo ($cur_theme === 'moor_amber') ? 'checked' : ''; ?>>
                        <div style="display:flex; gap:6px; margin: 6px 0 12px 0;">
                            <span class="theme-swatch" style="background:#4a3f35;" title="Primär: Moosbraun"></span>
                            <span class="theme-swatch" style="background:#d97706;" title="Akzent: Bernstein"></span>
                            <span class="theme-swatch" style="background:#f7f4ee; border:1px solid rgba(0,0,0,0.15);" title="Hintergrund: Sandcreme"></span>
                        </div>
                        <h4 style="margin:0; font-size:1.05rem; color:var(--text-primary);">Moor &amp; Bernstein</h4>
                        <p style="color:var(--text-secondary); font-size:0.82rem; margin:0; line-height:1.35;">
                            Warme Erdtöne: Sanfter Sandstrand, tiefes Moosbraun und sonniges Bernstein.
                        </p>
                    </label>

                    <!-- Theme 3: Nordisch Klar -->
                    <label class="layout-card <?php echo ($cur_theme === 'nordic_sage') ? 'selected' : ''; ?>" onclick="selectDesignTheme(this, 'nordic_sage')">
                        <input type="radio" name="design_theme" value="nordic_sage" <?php echo ($cur_theme === 'nordic_sage') ? 'checked' : ''; ?>>
                        <div style="display:flex; gap:6px; margin: 6px 0 12px 0;">
                            <span class="theme-swatch" style="background:#3a6351;" title="Primär: Salbeigrün"></span>
                            <span class="theme-swatch" style="background:#2c3e50;" title="Akzent: Schieferblau"></span>
                            <span class="theme-swatch" style="background:#f4f6f5; border:1px solid rgba(0,0,0,0.15);" title="Hintergrund: Hellgrau"></span>
                        </div>
                        <h4 style="margin:0; font-size:1.05rem; color:var(--text-primary);">Nordisch Klar</h4>
                        <p style="color:var(--text-secondary); font-size:0.82rem; margin:0; line-height:1.35;">
                            Ruhig und dezent: Skandinavisches Hellgrau, zartes Salbeigrün und Schiefer.
                        </p>
                    </label>

                    <!-- Theme 4: Warmes Atelier -->
                    <label class="layout-card <?php echo ($cur_theme === 'terracotta_atelier') ? 'selected' : ''; ?>" onclick="selectDesignTheme(this, 'terracotta_atelier')">
                        <input type="radio" name="design_theme" value="terracotta_atelier" <?php echo ($cur_theme === 'terracotta_atelier') ? 'checked' : ''; ?>>
                        <div style="display:flex; gap:6px; margin: 6px 0 12px 0;">
                            <span class="theme-swatch" style="background:#a85832;" title="Primär: Terrakotta"></span>
                            <span class="theme-swatch" style="background:#322822;" title="Akzent: Espresso"></span>
                            <span class="theme-swatch" style="background:#faf7f2; border:1px solid rgba(0,0,0,0.15);" title="Hintergrund: Elfenbein"></span>
                        </div>
                        <h4 style="margin:0; font-size:1.05rem; color:var(--text-primary);">Warmes Atelier</h4>
                        <p style="color:var(--text-secondary); font-size:0.82rem; margin:0; line-height:1.35;">
                            Künstlerisch &amp; behaglich: Elfenbein, gebrannte Terrakotta und dunkles Holz.
                        </p>
                    </label>

                    <!-- Theme 5: Custom (Individuell) -->
                    <label class="layout-card <?php echo ($cur_theme === 'custom') ? 'selected' : ''; ?>" id="theme_card_custom" onclick="selectDesignTheme(this, 'custom')">
                        <input type="radio" name="design_theme" value="custom" <?php echo ($cur_theme === 'custom') ? 'checked' : ''; ?>>
                        <div style="display:flex; gap:6px; margin: 6px 0 12px 0;">
                            <span class="theme-swatch custom-swatch-primary" style="background:<?php echo htmlspecialchars($cur_primary); ?>;"></span>
                            <span class="theme-swatch custom-swatch-accent" style="background:<?php echo htmlspecialchars($cur_accent); ?>;"></span>
                            <span class="theme-swatch custom-swatch-bg" style="background:<?php echo htmlspecialchars($cur_bg); ?>; border:1px solid rgba(0,0,0,0.15);"></span>
                        </div>
                        <h4 style="margin:0; font-size:1.05rem; color:var(--text-primary);">Individuell</h4>
                        <p style="color:var(--text-secondary); font-size:0.82rem; margin:0; line-height:1.35;">
                            Freie eigene Farbkomposition über die Farbwähler unten.
                        </p>
                    </label>
                </div>

                <!-- 2. Freie Detailfarben -->
                <div class="form-group" style="background:rgba(0,0,0,0.02); border:1px solid var(--border-color); border-radius:12px; padding:1.25rem; margin-bottom:2rem;">
                    <label style="font-weight:700; color:var(--text-primary); margin-bottom:0.75rem; display:block;">
                        🎨 2. Farb-Feinabstimmung (Farbwähler)
                    </label>
                    <p style="color: var(--text-secondary); font-size: 0.85rem; margin-bottom: 1.25rem;">
                        Hier kannst du die Einzelfarben bei Bedarf punktuell anpassen. Sobald eine Farbe manuell geändert wird, wird das Thema automatisch auf „Individuell“ gesetzt.
                    </p>
                    <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(230px, 1fr)); gap:1.25rem;">
                        <!-- Primary Color -->
                        <div style="background:var(--bg-card); border:1px solid var(--border-color); border-radius:10px; padding:12px;">
                            <label style="font-size:0.88rem; font-weight:700; color:var(--text-primary); display:block; margin-bottom:6px;">
                                Haupt- &amp; Markenfarbe
                            </label>
                            <small style="color:var(--text-secondary); font-size:0.8rem; display:block; margin-bottom:8px;">Buttons, Links, aktive Filter</small>
                            <div style="display:flex; align-items:center; gap:10px;">
                                <input type="color" id="primary_color" name="primary_color" value="<?php echo htmlspecialchars($cur_primary); ?>" oninput="onCustomColorChange('primary', this.value)" style="width:40px; height:40px; border:1px solid var(--border-color); border-radius:8px; cursor:pointer; background:transparent;">
                                <span id="display_primary_color" style="font-family:monospace; font-weight:600; font-size:0.95rem; color:var(--text-primary);"><?php echo htmlspecialchars($cur_primary); ?></span>
                            </div>
                        </div>

                        <!-- Accent Color -->
                        <div style="background:var(--bg-card); border:1px solid var(--border-color); border-radius:10px; padding:12px;">
                            <label style="font-size:0.88rem; font-weight:700; color:var(--text-primary); display:block; margin-bottom:6px;">
                                Akzent- &amp; Highlightfarbe
                            </label>
                            <small style="color:var(--text-secondary); font-size:0.8rem; display:block; margin-bottom:8px;">Kursüberschrift, Badges, Highlights</small>
                            <div style="display:flex; align-items:center; gap:10px;">
                                <input type="color" id="accent_color" name="accent_color" value="<?php echo htmlspecialchars($cur_accent); ?>" oninput="onCustomColorChange('accent', this.value)" style="width:40px; height:40px; border:1px solid var(--border-color); border-radius:8px; cursor:pointer; background:transparent;">
                                <span id="display_accent_color" style="font-family:monospace; font-weight:600; font-size:0.95rem; color:var(--text-primary);"><?php echo htmlspecialchars($cur_accent); ?></span>
                            </div>
                        </div>

                        <!-- Background Color -->
                        <div style="background:var(--bg-card); border:1px solid var(--border-color); border-radius:10px; padding:12px;">
                            <label style="font-size:0.88rem; font-weight:700; color:var(--text-primary); display:block; margin-bottom:6px;">
                                Seiten-Hintergrund
                            </label>
                            <small style="color:var(--text-secondary); font-size:0.8rem; display:block; margin-bottom:8px;">Grundton der gesamten Website</small>
                            <div style="display:flex; align-items:center; gap:10px;">
                                <input type="color" id="bg_color" name="bg_color" value="<?php echo htmlspecialchars($cur_bg); ?>" oninput="onCustomColorChange('bg', this.value)" style="width:40px; height:40px; border:1px solid var(--border-color); border-radius:8px; cursor:pointer; background:transparent;">
                                <span id="display_bg_color" style="font-family:monospace; font-weight:600; font-size:0.95rem; color:var(--text-primary);"><?php echo htmlspecialchars($cur_bg); ?></span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Seitenbreite (Container Max-Width) -->
                <label style="font-weight:700; color:var(--text-primary); margin-top:1.5rem; margin-bottom:0.5rem; display:block;">
                    📐 3. Seitenbreite &amp; Inhaltsrahmen
                </label>
                <p style="color: var(--text-secondary); font-size: 0.88rem; margin-bottom: 1rem; line-height:1.4;">
                    Legt fest, wie weit sich der Inhaltsbereich auf großen Bildschirmen maximal ausdehnen darf.
                </p>
                <div class="layout-options-grid" style="grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); margin-bottom: 2rem;">
                    <!-- 1050px -->
                    <label class="layout-card <?php echo ($cur_width === '1050px') ? 'selected' : ''; ?>" onclick="selectLayoutCard(this)">
                        <input type="radio" name="container_width" value="1050px" <?php echo ($cur_width === '1050px') ? 'checked' : ''; ?>>
                        <div style="font-size:1.6rem; text-align:center; padding:8px 0;">📖</div>
                        <h4 style="margin:0; font-size:1.02rem; text-align:center; color:var(--text-primary);">Kompakt (1050 px)</h4>
                        <p style="color:var(--text-secondary); font-size:0.82rem; margin:0; text-align:center; line-height:1.3;">
                            Fokussierter Lesefluss mit ruhiger, zentrierter Ästhetik.
                        </p>
                    </label>

                    <!-- 1200px (Standard) -->
                    <label class="layout-card <?php echo ($cur_width === '1200px') ? 'selected' : ''; ?>" onclick="selectLayoutCard(this)">
                        <input type="radio" name="container_width" value="1200px" <?php echo ($cur_width === '1200px') ? 'checked' : ''; ?>>
                        <div style="font-size:1.6rem; text-align:center; padding:8px 0;">✨</div>
                        <h4 style="margin:0; font-size:1.02rem; text-align:center; color:var(--text-primary);">Standard (1200 px) <span class="layout-badge" style="font-size:0.7rem; vertical-align:middle;">Aktuell</span></h4>
                        <p style="color:var(--text-secondary); font-size:0.82rem; margin:0; text-align:center; line-height:1.3;">
                            Ausgewogenes Verhältnis zwischen Bildwirkung und Lesbarkeit.
                        </p>
                    </label>

                    <!-- 1400px -->
                    <label class="layout-card <?php echo ($cur_width === '1400px') ? 'selected' : ''; ?>" onclick="selectLayoutCard(this)">
                        <input type="radio" name="container_width" value="1400px" <?php echo ($cur_width === '1400px') ? 'checked' : ''; ?>>
                        <div style="font-size:1.6rem; text-align:center; padding:8px 0;">🖼️</div>
                        <h4 style="margin:0; font-size:1.02rem; text-align:center; color:var(--text-primary);">Großzügig (1400 px)</h4>
                        <p style="color:var(--text-secondary); font-size:0.82rem; margin:0; text-align:center; line-height:1.3;">
                            Weitläufiges Studio-Layout für moderne, hochauflösende Displays.
                        </p>
                    </label>
                </div>

                <!-- 4. Schriftgrößen & Typografie -->
                <label style="font-weight:700; color:var(--text-primary); margin-top:1.5rem; margin-bottom:0.5rem; display:block;">
                    🔤 4. Schriftgrößen-Skalierung
                </label>
                <p style="color: var(--text-secondary); font-size: 0.88rem; margin-bottom: 1rem; line-height:1.4;">
                    Skaliert alle Texte, Überschriften und Zeilenhöhen fließend über das gesamte Layout.
                </p>
                <div class="layout-options-grid" style="grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); margin-bottom: 2rem;">
                    <!-- 95% -->
                    <label class="layout-card <?php echo ($cur_font_scale === '95%') ? 'selected' : ''; ?>" onclick="selectLayoutCard(this)">
                        <input type="radio" name="font_scale" value="95%" <?php echo ($cur_font_scale === '95%') ? 'checked' : ''; ?>>
                        <div style="font-size:1.15rem; font-weight:700; text-align:center; padding:8px 0; color:var(--text-primary);">Aa (95%)</div>
                        <h4 style="margin:0; font-size:1.02rem; text-align:center; color:var(--text-primary);">Kompakt (~15 px)</h4>
                        <p style="color:var(--text-secondary); font-size:0.82rem; margin:0; text-align:center; line-height:1.3;">
                            Etwas dezentere Typografie für zartere Optik.
                        </p>
                    </label>

                    <!-- 100% -->
                    <label class="layout-card <?php echo ($cur_font_scale === '100%') ? 'selected' : ''; ?>" onclick="selectLayoutCard(this)">
                        <input type="radio" name="font_scale" value="100%" <?php echo ($cur_font_scale === '100%') ? 'checked' : ''; ?>>
                        <div style="font-size:1.35rem; font-weight:700; text-align:center; padding:8px 0; color:var(--text-primary);">Aa (100%)</div>
                        <h4 style="margin:0; font-size:1.02rem; text-align:center; color:var(--text-primary);">Standard (16 px) <span class="layout-badge" style="font-size:0.7rem; vertical-align:middle;">Aktuell</span></h4>
                        <p style="color:var(--text-secondary); font-size:0.82rem; margin:0; text-align:center; line-height:1.3;">
                            Perfekt ausbalancierte Lesegröße nach Web-Standards.
                        </p>
                    </label>

                    <!-- 108% -->
                    <label class="layout-card <?php echo ($cur_font_scale === '108%') ? 'selected' : ''; ?>" onclick="selectLayoutCard(this)">
                        <input type="radio" name="font_scale" value="108%" <?php echo ($cur_font_scale === '108%') ? 'checked' : ''; ?>>
                        <div style="font-size:1.55rem; font-weight:700; text-align:center; padding:8px 0; color:var(--text-primary);">Aa (108%)</div>
                        <h4 style="margin:0; font-size:1.02rem; text-align:center; color:var(--text-primary);">Komfortabel (~17.5 px)</h4>
                        <p style="color:var(--text-secondary); font-size:0.82rem; margin:0; text-align:center; line-height:1.3;">
                            Besonders augenschonend und leicht lesbar.
                        </p>
                    </label>
                </div>

                <!-- 5. Galerie-Feinabstimmung (Ecken & Abstände) -->
                <label style="font-weight:700; color:var(--text-primary); margin-top:1.5rem; margin-bottom:0.5rem; display:block;">
                    🖼️ 5. Galerie-Kacheln: Eckenabrundung &amp; Raster-Abstand
                </label>
                <p style="color: var(--text-secondary); font-size: 0.88rem; margin-bottom: 1rem; line-height:1.4;">
                    Stimme die Geometrie der Galerie-Karten und Werkstatt-Kacheln individuell ab.
                </p>

                <div style="display:grid; grid-template-columns:repeat(auto-fit, minmax(320px, 1fr)); gap:1.5rem; margin-bottom:2.5rem;">
                    <!-- Kachel-Ecken (Border-Radius) -->
                    <div style="background:rgba(0,0,0,0.02); border:1px solid var(--border-color); border-radius:12px; padding:1.25rem;">
                        <span style="font-weight:700; font-size:0.95rem; color:var(--text-primary); display:block; margin-bottom:8px;">
                            Eckenabrundung (Border-Radius)
                        </span>
                        <div class="layout-options-grid" style="grid-template-columns: repeat(3, 1fr); gap:10px;">
                            <label class="layout-card <?php echo ($cur_card_radius === '10px') ? 'selected' : ''; ?>" onclick="selectLayoutCard(this)" style="padding:12px 8px; text-align:center;">
                                <input type="radio" name="card_radius" value="10px" <?php echo ($cur_card_radius === '10px') ? 'checked' : ''; ?>>
                                <div style="width:28px; height:28px; border:2px solid var(--primary); border-radius:6px; margin:0 auto 6px auto;"></div>
                                <b style="font-size:0.85rem; display:block;">10 px</b>
                                <small style="font-size:0.75rem; color:var(--text-secondary);">Dezent</small>
                            </label>

                            <label class="layout-card <?php echo ($cur_card_radius === '20px') ? 'selected' : ''; ?>" onclick="selectLayoutCard(this)" style="padding:12px 8px; text-align:center;">
                                <input type="radio" name="card_radius" value="20px" <?php echo ($cur_card_radius === '20px') ? 'checked' : ''; ?>>
                                <div style="width:28px; height:28px; border:2px solid var(--primary); border-radius:12px; margin:0 auto 6px auto;"></div>
                                <b style="font-size:0.85rem; display:block;">20 px</b>
                                <small style="font-size:0.75rem; color:var(--text-secondary);">Organisch</small>
                            </label>

                            <label class="layout-card <?php echo ($cur_card_radius === '28px') ? 'selected' : ''; ?>" onclick="selectLayoutCard(this)" style="padding:12px 8px; text-align:center;">
                                <input type="radio" name="card_radius" value="28px" <?php echo ($cur_card_radius === '28px') ? 'checked' : ''; ?>>
                                <div style="width:28px; height:28px; border:2px solid var(--primary); border-radius:18px; margin:0 auto 6px auto;"></div>
                                <b style="font-size:0.85rem; display:block;">28 px</b>
                                <small style="font-size:0.75rem; color:var(--text-secondary);">Soft</small>
                            </label>
                        </div>
                    </div>

                    <!-- Raster-Abstand (Gap) -->
                    <div style="background:rgba(0,0,0,0.02); border:1px solid var(--border-color); border-radius:12px; padding:1.25rem;">
                        <span style="font-weight:700; font-size:0.95rem; color:var(--text-primary); display:block; margin-bottom:8px;">
                            Raster-Abstand (Kachel-Zwischenraum)
                        </span>
                        <div class="layout-options-grid" style="grid-template-columns: repeat(3, 1fr); gap:10px;">
                            <label class="layout-card <?php echo ($cur_gallery_gap === '1.25rem') ? 'selected' : ''; ?>" onclick="selectLayoutCard(this)" style="padding:12px 8px; text-align:center;">
                                <input type="radio" name="gallery_gap" value="1.25rem" <?php echo ($cur_gallery_gap === '1.25rem') ? 'checked' : ''; ?>>
                                <div style="display:flex; justify-content:center; gap:3px; margin-bottom:6px;">
                                    <div style="width:12px; height:24px; background:var(--primary); border-radius:3px;"></div>
                                    <div style="width:12px; height:24px; background:var(--primary); border-radius:3px;"></div>
                                </div>
                                <b style="font-size:0.85rem; display:block;">20 px</b>
                                <small style="font-size:0.75rem; color:var(--text-secondary);">Kompakt</small>
                            </label>

                            <label class="layout-card <?php echo ($cur_gallery_gap === '2rem') ? 'selected' : ''; ?>" onclick="selectLayoutCard(this)" style="padding:12px 8px; text-align:center;">
                                <input type="radio" name="gallery_gap" value="2rem" <?php echo ($cur_gallery_gap === '2rem') ? 'checked' : ''; ?>>
                                <div style="display:flex; justify-content:center; gap:8px; margin-bottom:6px;">
                                    <div style="width:12px; height:24px; background:var(--primary); border-radius:3px;"></div>
                                    <div style="width:12px; height:24px; background:var(--primary); border-radius:3px;"></div>
                                </div>
                                <b style="font-size:0.85rem; display:block;">32 px</b>
                                <small style="font-size:0.75rem; color:var(--text-secondary);">Standard</small>
                            </label>

                            <label class="layout-card <?php echo ($cur_gallery_gap === '2.75rem') ? 'selected' : ''; ?>" onclick="selectLayoutCard(this)" style="padding:12px 8px; text-align:center;">
                                <input type="radio" name="gallery_gap" value="2.75rem" <?php echo ($cur_gallery_gap === '2.75rem') ? 'checked' : ''; ?>>
                                <div style="display:flex; justify-content:center; gap:14px; margin-bottom:6px;">
                                    <div style="width:12px; height:24px; background:var(--primary); border-radius:3px;"></div>
                                    <div style="width:12px; height:24px; background:var(--primary); border-radius:3px;"></div>
                                </div>
                                <b style="font-size:0.85rem; display:block;">44 px</b>
                                <small style="font-size:0.75rem; color:var(--text-secondary);">Luftig</small>
                            </label>
                        </div>
                    </div>
                </div>
