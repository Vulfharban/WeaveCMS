            <!-- ──────────────── FORMULAR / EDITOR DRAWER ──────────────── -->
            <style>
                .page-editor-sticky-bar {
                    position: sticky;
                    top: 192px;
                    z-index: 480;
                    background: rgba(251, 249, 246, 0.96);
                    backdrop-filter: blur(14px);
                    -webkit-backdrop-filter: blur(14px);
                    border: 1px solid var(--border-color);
                    border-radius: 14px;
                    padding: 8px 14px;
                    margin-bottom: 1.5rem;
                    box-shadow: 0 4px 18px rgba(0, 0, 0, 0.06);
                    display: flex;
                    align-items: center;
                    justify-content: space-between;
                    gap: 12px;
                    flex-wrap: wrap;
                    transition: box-shadow 0.2s ease, top 0.2s ease;
                }
                [data-theme="dark"] .page-editor-sticky-bar {
                    background: rgba(26, 32, 44, 0.96);
                    border-color: rgba(255, 255, 255, 0.12);
                    box-shadow: 0 6px 22px rgba(0, 0, 0, 0.35);
                }
                .sticky-lang-pill {
                    transition: all 0.15s ease;
                }
                .sticky-lang-pill:hover {
                    transform: translateY(-1px);
                }
                .sticky-status-dot {
                    transition: background-color 0.2s ease;
                }
            </style>

            <div id="page-editor-box" style="display:none; scroll-margin-top: 150px; background:rgba(255,255,255,0.02); border:1px solid var(--primary); border-radius:16px; padding:2rem; margin-bottom:2.5rem; animation: fadeInTab 0.25s ease;">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem; border-bottom:1px solid var(--border-color); padding-bottom:0.75rem;">
                    <h3 id="page-editor-title" style="color:var(--primary); margin:0; display:flex; align-items:center; gap:8px;">
                        <span class="material-icons">edit_note</span> <?php echo __a('admin.pages.new_page'); ?>
                    </h3>
                    <button type="button" class="btn btn-secondary" onclick="closePageEditor()" style="padding:4px 10px; font-size:0.8rem;">
                        <span class="material-icons" style="font-size:16px;">close</span> <?php echo __a('admin.pages.drawer_close'); ?>
                    </button>
                </div>

                <form method="POST" action="" id="page-form">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                    <input type="hidden" name="action" id="page_form_action" value="add_page">
                    <input type="hidden" name="target_tab" value="tab-pages">
                    <input type="hidden" name="id" id="page_id" value="">

                    <!-- ──────────────── SCHWEBENDE / STICKY TOOLBAR ──────────────── -->
                    <div id="page-editor-sticky-bar" class="page-editor-sticky-bar">
                        <!-- 1. Seitenwechsler Dropdown -->
                        <div style="display:flex; align-items:center; gap:8px; flex-shrink:0;">
                            <span class="material-icons" style="font-size:18px; color:var(--primary);">menu_book</span>
                            <label for="sticky_page_selector" style="font-size:0.8rem; font-weight:700; color:var(--text-secondary); margin:0; text-transform:uppercase; letter-spacing:0.5px;"><?php echo __a('admin.pages.page_switcher'); ?></label>
                            <select id="sticky_page_selector" onchange="onStickyPageSelect(this.value)" class="form-control" style="font-size:0.85rem; padding:4px 8px; width:auto; max-width:210px; font-weight:600; cursor:pointer; height:auto; border-radius:8px;">
                                <option value=""><?php echo __a('admin.pages.new_page_option'); ?></option>
                                <?php foreach ($pages as $p): ?>
                                    <option value="<?php echo htmlspecialchars($p['id'] ?? ''); ?>">
                                        <?php echo htmlspecialchars($p['title'] ?? 'Unbenannt'); ?> (<?php echo htmlspecialchars($p['slug'] ?? ''); ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- 2. Schwebende Sprach-Pills mit Statusanzeige -->
                        <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap; flex:1; justify-content:center; min-width:220px;">
                            <span style="font-size:0.8rem; font-weight:700; color:var(--text-secondary); display:inline-flex; align-items:center; gap:4px; margin-right:4px;">
                                <span class="material-icons" style="font-size:15px;">translate</span> <?php echo __a('admin.pages.sticky_lang'); ?>
                            </span>
                            <button type="button" class="btn btn-primary sticky-lang-pill" id="sticky-lang-btn-<?php echo $primary_lang; ?>" onclick="switchPageLangTab('<?php echo $primary_lang; ?>')" style="padding:4px 10px; font-size:0.82rem; display:inline-flex; align-items:center; gap:6px; border-radius:20px;">
                                <span><?php echo $supported_langs[$primary_lang]['flag']; ?></span>
                                <span><?php echo strtoupper($primary_lang); ?></span>
                                <span class="sticky-status-dot" id="sticky-dot-<?php echo $primary_lang; ?>" title="<?php echo htmlspecialchars(__a('admin.pages.status_dot_ok')); ?>" style="width:7px; height:7px; border-radius:50%; background:#10b981; display:inline-block;"></span>
                            </button>
                            <?php if (count($active_langs) > 1): ?>
                                <?php foreach ($active_langs as $al): if ($al === $primary_lang) continue; ?>
                                    <button type="button" class="btn btn-outline sticky-lang-pill" id="sticky-lang-btn-<?php echo $al; ?>" onclick="switchPageLangTab('<?php echo $al; ?>')" style="padding:4px 10px; font-size:0.82rem; display:inline-flex; align-items:center; gap:6px; border-radius:20px;">
                                        <span><?php echo $supported_langs[$al]['flag']; ?></span>
                                        <span><?php echo strtoupper($al); ?></span>
                                        <span class="sticky-status-dot" id="sticky-dot-<?php echo $al; ?>" title="<?php echo htmlspecialchars(__a('admin.pages.status_dot_empty')); ?>" style="width:7px; height:7px; border-radius:50%; background:#94a3b8; display:inline-block;"></span>
                                    </button>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>

                        <!-- 3. Schnell-Aktionen (Vorschau, Schnell-Speichern & Schließen) -->
                        <div style="display:flex; align-items:center; gap:8px; flex-shrink:0;">
                            <button type="button" class="btn btn-secondary" onclick="openPageLivePreview()" style="padding:5px 12px; font-size:0.84rem; display:inline-flex; align-items:center; gap:6px; border-radius:8px;" title="<?php echo htmlspecialchars(__a('admin.pages.preview_title')); ?>">
                                <span class="material-icons" style="font-size:16px;">devices</span> <?php echo __a('admin.pages.btn_live_preview'); ?>
                            </button>
                            <button type="button" class="btn btn-primary" onclick="submitPageFormQuick()" style="padding:5px 12px; font-size:0.84rem; display:inline-flex; align-items:center; gap:6px; border-radius:8px;" title="<?php echo htmlspecialchars(__a('admin.pages.sticky_quick_save_title')); ?>">
                                <span class="material-icons" style="font-size:16px;">save</span> <?php echo __a('admin.pages.quick_save'); ?>
                            </button>
                            <button type="button" class="btn btn-secondary" onclick="closePageEditor()" style="padding:5px 10px; font-size:0.84rem; display:inline-flex; align-items:center; border-radius:8px;" title="<?php echo htmlspecialchars(__a('admin.pages.drawer_close')); ?>">
                                <span class="material-icons" style="font-size:16px;">close</span>
                            </button>
                        </div>
                    </div>

                    <!-- Gemeinsame Einstellungen: Status, Seitentyp, Hauptmenü-Einbindung, Basis-Slug, Icon -->
                    <div class="grid-5" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; background:rgba(255,255,255,0.02); padding:1rem; border-radius:10px; border:1px solid var(--border-color);">
                        <div class="form-group">
                            <label for="page_slug" style="font-weight:700; color:var(--text-primary); margin-bottom:0.4rem; display:block;">
                                <?php echo __a('admin.pages.field_slug'); ?>
                                <span style="font-size:0.8rem; font-weight:normal; color:var(--text-secondary);">(z. B. aktion)</span>
                            </label>
                            <input type="text" id="page_slug" name="slug" class="form-control" placeholder="aktion" required pattern="[a-z0-9_-]+">
                        </div>
                        <div class="form-group">
                            <label for="page_type" style="font-weight:700; color:var(--text-primary); margin-bottom:0.4rem; display:block;"><?php echo __a('admin.pages.field_type'); ?></label>
                            <select id="page_type" name="page_type" class="form-control" onchange="togglePageTypeMode(this.value)">
                                <option value="content"><?php echo __a('admin.pages.type_content'); ?></option>
                                <option value="modular"><?php echo __a('admin.pages.type_modular'); ?></option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="page_status" style="font-weight:700; color:var(--text-primary); margin-bottom:0.4rem; display:block;"><?php echo __a('admin.pages.field_status'); ?></label>
                            <select id="page_status" name="status" class="form-control" onchange="togglePageScheduledBox(this.value)">
                                <option value="published"><?php echo __a('admin.pages.status_published'); ?></option>
                                <option value="draft"><?php echo __a('admin.pages.status_draft'); ?></option>
                                <option value="scheduled"><?php echo __a('admin.pages.status_scheduled'); ?></option>
                            </select>
                            <div id="page_scheduled_box" style="display:none; margin-top:8px;">
                                <label for="page_publish_at" style="font-size:0.78rem; font-weight:700; color:var(--text-secondary); display:block; margin-bottom:2px;"><?php echo __a('admin.pages.field_publish_at'); ?></label>
                                <input type="datetime-local" id="page_publish_at" name="publish_at" class="form-control" style="font-size:0.85rem; padding:4px 8px;">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="page_icon" style="font-weight:700; color:var(--text-primary); margin-bottom:0.4rem; display:block;">
                                <?php echo __a('admin.pages.field_icon'); ?>
                            </label>
                            <div style="display:flex; align-items:center; gap:6px;">
                                <input type="text" id="page_icon" name="icon" class="form-control" placeholder="article" oninput="updatePageIconPreview(this.value)">
                                <span id="page_icon_preview" class="material-icons" style="font-size:22px; color:var(--primary); min-width:28px; text-align:center;">article</span>
                            </div>
                        </div>
                        <div class="form-group" style="display:flex; flex-direction:column; justify-content:center;">
                            <label style="font-weight:700; color:var(--text-primary); margin-bottom:0.4rem; display:block;"><?php echo __a('admin.pages.field_in_nav'); ?></label>
                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:0.95rem; margin-top:6px;">
                                <input type="checkbox" id="page_in_nav" name="in_nav" value="1">
                                <span><?php echo __a('admin.pages.in_nav_checkbox'); ?></span>
                            </label>
                        </div>
                    </div>

                    <!-- Modulare Sektionen-Auswahl (Landingpage-Stack) -->
                    <div id="modular-sections-box" style="display:none; background:rgba(46,98,72,0.06); border:1px solid rgba(46,98,72,0.3); border-radius:14px; padding:1.5rem; margin-bottom:1.5rem;">
                        <h4 style="color:var(--primary); margin:0 0 0.4rem 0; font-size:1.1rem; display:flex; align-items:center; gap:8px;">
                            <span class="material-icons">view_quilt</span> <?php echo __a('admin.pages.modular_heading'); ?>
                        </h4>
                        <p style="color:var(--text-secondary); font-size:0.88rem; margin:0 0 1.25rem 0; line-height:1.5;">
                            <?php echo __a('admin.pages.modular_desc'); ?>
                        </p>
                        <div id="modular-sections-container" style="display:grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap:12px;">
                            <?php 
                            $avail_sections = SectionManager::ensureSections($data);
                            $sec_type_icons = [
                                'hero' => 'flag', 'gallery' => 'photo_library', 'courses' => 'event',
                                'past_courses' => 'photo_camera', 'blog' => 'newspaper', 'about' => 'badge',
                                'custom_text' => 'article', 'pricing' => 'sell', 'faq' => 'quiz',
                                'team' => 'groups', 'downloads' => 'file_download', 'webtrees' => 'account_tree', 'shop' => 'storefront'
                            ];
                            foreach ($avail_sections as $asec):
                                $aicon = $sec_type_icons[$asec['type']] ?? 'dashboard';
                            ?>
                                <div class="modular-sec-card" id="mod-card-<?php echo htmlspecialchars($asec['id']); ?>" data-sec-id="<?php echo htmlspecialchars($asec['id']); ?>" style="display:flex; align-items:center; justify-content:space-between; gap:10px; padding:10px 14px; background:#ffffff; border:1px solid var(--border-color); border-radius:12px; transition:all 0.2s ease;">
                                    <label style="display:flex; align-items:center; gap:8px; cursor:pointer; flex:1; margin:0; min-width:0;">
                                        <input type="checkbox" name="page_sections[]" value="<?php echo htmlspecialchars($asec['id']); ?>" class="modular-sec-checkbox" onchange="toggleModularSecCard(this)" style="width:17px; height:17px; accent-color:var(--primary); cursor:pointer;">
                                        <span class="material-icons" style="font-size:20px; color:var(--primary);"><?php echo $aicon; ?></span>
                                        <span style="font-weight:600; font-size:0.92rem; color:var(--text-primary); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;"><?php echo htmlspecialchars($asec['title']); ?></span>
                                    </label>
                                    <div class="modular-sec-layout-wrap" id="mod-layout-wrap-<?php echo htmlspecialchars($asec['id']); ?>" style="display:none; align-items:center; gap:6px;">
                                        <span style="font-size:0.75rem; color:var(--text-secondary); font-weight:600;"><?php echo __a('admin.pages.modular_col_layout', 'Breite:'); ?></span>
                                        <select name="page_section_layouts[<?php echo htmlspecialchars($asec['id']); ?>]" id="mod-layout-select-<?php echo htmlspecialchars($asec['id']); ?>" class="form-control modular-sec-layout-select" style="width:auto; padding:3px 8px; font-size:0.8rem; border-radius:6px; cursor:pointer;">
                                            <option value="full"><?php echo __a('admin.pages.layout_full', '█ 100% Vollbreite'); ?></option>
                                            <option value="2"><?php echo __a('admin.pages.layout_half', '▌▌ 50% (2 Spalten)'); ?></option>
                                            <option value="3"><?php echo __a('admin.pages.layout_three', '▌▌▌ 33% (3 Spalten)'); ?></option>
                                            <option value="1-2"><?php echo __a('admin.pages.layout_third', '▍▋ 1/3 Spalte'); ?></option>
                                            <option value="2-1"><?php echo __a('admin.pages.layout_two_thirds', '▋▍ 2/3 Spalte'); ?></option>
                                        </select>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Panel: Hauptsprache -->
                    <div id="page-lang-panel-<?php echo $primary_lang; ?>" class="page-lang-panel">
                        <div class="grid-2" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
                            <div class="form-group">
                                <label for="page_title" style="font-weight:700; color:var(--text-primary); margin-bottom:0.4rem; display:block;">
                                    <?php echo str_replace('{lang}', htmlspecialchars($supported_langs[$primary_lang]['name']), __a('admin.pages.field_title')); ?> *
                                </label>
                                <input type="text" id="page_title" name="title" class="form-control" placeholder="<?php echo htmlspecialchars(__a('admin.pages.placeholder_title')); ?>" required oninput="autoGeneratePageSlug(this.value)">
                            </div>
                            <div class="form-group">
                                <label for="page_nav_label" style="font-weight:700; color:var(--text-primary); margin-bottom:0.4rem; display:block;">
                                    <?php echo __a('admin.pages.field_nav_label'); ?>
                                </label>
                                <input type="text" id="page_nav_label" name="nav_label" class="form-control" placeholder="<?php echo htmlspecialchars(__a('admin.pages.placeholder_nav_label')); ?>">
                            </div>
                        </div>

                        <div class="form-group" style="margin-bottom: 1.25rem;">
                            <label for="page_meta_desc" style="font-weight:700; color:var(--text-primary); margin-bottom:0.4rem; display:block;">
                                <?php echo __a('admin.pages.field_meta_desc'); ?>
                            </label>
                            <input type="text" id="page_meta_desc" name="meta_description" class="form-control" placeholder="<?php echo htmlspecialchars(__a('admin.pages.placeholder_meta_desc')); ?>">
                        </div>

                        <div class="form-group" style="margin-bottom: 1.5rem;">
                            <label for="page_content" style="font-weight:700; color:var(--text-primary); margin-bottom:0.4rem; display:flex; justify-content:space-between; align-items:center;">
                                <span><?php echo __a('admin.pages.field_content'); ?> *</span>
                                <span style="font-size:0.8rem; font-weight:normal; color:var(--text-secondary);"><?php echo __a('admin.pages.content_hint'); ?></span>
                            </label>

                            <!-- Design- & Layout-Toolbar für Einzelseiten (in Slot für alle Sprach-Panels) -->
                            <div class="page-toolbar-slot">
                                <div id="page-editor-design-toolbar" class="page-editor-design-toolbar" style="background:rgba(255,255,255,0.03); border:1px solid var(--border-color); border-radius:10px; padding:10px 14px; margin-bottom:0.75rem; display:flex; align-items:center; flex-wrap:wrap; gap:10px;">
                                <span style="font-size:0.85rem; font-weight:700; color:var(--primary); display:inline-flex; align-items:center; gap:5px;">
                                    <span class="material-icons" style="font-size:18px;">auto_awesome</span> <?php echo __a('admin.pages.toolbar_template'); ?>
                                </span>

                                <!-- Überschriften-Stile -->
                                <select onchange="insertPageSnippet(this, 'heading')" class="form-control" style="width:auto; padding:5px 10px; font-size:0.83rem; border-radius:8px; cursor:pointer;" title="<?php echo htmlspecialchars(__a('admin.pages.toolbar_heading_title')); ?>">
                                    <option value=""><?php echo __a('admin.pages.toolbar_heading_style'); ?></option>
                                    <option value="left_bar"><?php echo __a('admin.pages.heading_left_bar'); ?></option>
                                    <option value="underline"><?php echo __a('admin.pages.heading_underline'); ?></option>
                                    <option value="eyebrow"><?php echo __a('admin.pages.heading_eyebrow'); ?></option>
                                    <option value="gradient"><?php echo __a('admin.pages.heading_gradient'); ?></option>
                                    <option value="icon"><?php echo __a('admin.pages.heading_icon'); ?></option>
                                    <option value="display"><?php echo __a('admin.pages.heading_display'); ?></option>
                                </select>

                                <!-- Einfärbbare Div-Boxen -->
                                <select onchange="insertPageSnippet(this, 'box')" class="form-control" style="width:auto; padding:5px 10px; font-size:0.83rem; border-radius:8px; cursor:pointer;" title="<?php echo htmlspecialchars(__a('admin.pages.toolbar_box_title')); ?>">
                                    <option value=""><?php echo __a('admin.pages.toolbar_box_style'); ?></option>
                                    <option value="soft_primary"><?php echo __a('admin.pages.box_soft_primary'); ?></option>
                                    <option value="soft_success"><?php echo __a('admin.pages.box_soft_success'); ?></option>
                                    <option value="soft_amber"><?php echo __a('admin.pages.box_soft_amber'); ?></option>
                                    <option value="soft_purple"><?php echo __a('admin.pages.box_soft_purple'); ?></option>
                                    <option value="gradient"><?php echo __a('admin.pages.box_gradient'); ?></option>
                                    <option value="dark"><?php echo __a('admin.pages.box_dark'); ?></option>
                                    <option value="tintable"><?php echo __a('admin.pages.box_tintable'); ?></option>
                                </select>

                                <!-- Farbwähler für Box-Hintergrund -->
                                <label title="<?php echo htmlspecialchars(__a('admin.pages.toolbar_color_title')); ?>" style="display:inline-flex; align-items:center; gap:4px; font-size:0.8rem; color:var(--text-secondary); cursor:pointer;">
                                    <input type="color" id="picker_box_color" value="#e0f2fe" style="width:26px; height:26px; border:none; border-radius:6px; cursor:pointer; padding:0; background:none;">
                                    <span><?php echo __a('admin.pages.toolbar_color_label'); ?></span>
                                </label>

                                <!-- Optische Trenner -->
                                <select onchange="insertPageSnippet(this, 'divider')" class="form-control" style="width:auto; padding:5px 10px; font-size:0.83rem; border-radius:8px; cursor:pointer;" title="<?php echo htmlspecialchars(__a('admin.pages.toolbar_divider_title')); ?>">
                                    <option value=""><?php echo __a('admin.pages.toolbar_divider_style'); ?></option>
                                    <option value="gradient"><?php echo __a('admin.pages.divider_gradient'); ?></option>
                                    <option value="icon_leaf"><?php echo __a('admin.pages.divider_icon_leaf'); ?></option>
                                    <option value="icon_star"><?php echo __a('admin.pages.divider_icon_star'); ?></option>
                                    <option value="glow"><?php echo __a('admin.pages.divider_glow'); ?></option>
                                    <option value="dots"><?php echo __a('admin.pages.divider_dots'); ?></option>
                                    <option value="dashed"><?php echo __a('admin.pages.divider_dashed'); ?></option>
                                    <option value="wave"><?php echo __a('admin.pages.divider_wave'); ?></option>
                                </select>

                                <!-- Spalten-Layouts (Grid-Shortcodes) als Icon-Leiste -->
                                <?php
                                // Spaltenpositionen im 36x24-Icon: [x, Breite]; 'text' = Zeilen-Symbol statt Fläche
                                $grid_icon_layouts = [
                                    '2'        => ['label' => 'admin.pages.grid_2_equal', 'cols' => [[0, 17], [19, 17]]],
                                    '3'        => ['label' => 'admin.pages.grid_3_equal', 'cols' => [[0, 11], [12.5, 11], [25, 11]]],
                                    '1-2'      => ['label' => 'admin.pages.grid_1_2',     'cols' => [[0, 11], [13, 23]]],
                                    '2-1'      => ['label' => 'admin.pages.grid_2_1',     'cols' => [[0, 23], [25, 11]]],
                                    'img-text' => ['label' => 'admin.pages.grid_img_text', 'cols' => [[0, 17], [19, 17, 'text']]],
                                ];
                                ?>
                                <span class="page-grid-picker" role="group" aria-label="<?php echo htmlspecialchars(__a('admin.pages.toolbar_grid_style')); ?>" style="display:inline-flex; align-items:center; gap:4px;">
                                    <span style="font-size:0.8rem; color:var(--text-secondary); font-weight:600;"><?php echo __a('admin.pages.toolbar_grid_label'); ?></span>
                                    <?php foreach ($grid_icon_layouts as $g_val => $g_def): $g_label = __a($g_def['label']); ?>
                                        <button type="button" value="<?php echo $g_val; ?>" onclick="insertPageSnippet(this, 'grid')" class="btn btn-secondary page-grid-btn" title="<?php echo htmlspecialchars($g_label); ?>" aria-label="<?php echo htmlspecialchars($g_label); ?>" style="padding:3px 5px; line-height:0; border-radius:8px;">
                                            <svg width="36" height="24" viewBox="0 0 36 24" aria-hidden="true" focusable="false">
                                                <?php foreach ($g_def['cols'] as $g_col): ?>
                                                    <?php if (!empty($g_col[2])): ?>
                                                        <rect x="<?php echo $g_col[0]; ?>" y="4" width="<?php echo $g_col[1]; ?>" height="3" rx="1.5" fill="currentColor" opacity="0.55"/>
                                                        <rect x="<?php echo $g_col[0]; ?>" y="10" width="<?php echo $g_col[1]; ?>" height="3" rx="1.5" fill="currentColor" opacity="0.55"/>
                                                        <rect x="<?php echo $g_col[0]; ?>" y="16" width="<?php echo $g_col[1] * 0.6; ?>" height="3" rx="1.5" fill="currentColor" opacity="0.55"/>
                                                    <?php else: ?>
                                                        <rect x="<?php echo $g_col[0]; ?>" y="2" width="<?php echo $g_col[1]; ?>" height="20" rx="3" fill="currentColor" opacity="0.75"/>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            </svg>
                                        </button>
                                    <?php endforeach; ?>
                                </span>

                                <!-- Block-Vorlagen (Presets aus zentraler Registry) -->
                                <select onchange="insertPageSnippet(this, 'preset')" class="form-control" style="width:auto; padding:5px 10px; font-size:0.83rem; border-radius:8px; cursor:pointer;" title="<?php echo htmlspecialchars(__a('admin.pages.toolbar_preset_style')); ?>">
                                    <option value=""><?php echo __a('admin.pages.toolbar_preset_style'); ?></option>
                                    <option value="hero"><?php echo __a('admin.pages.preset_hero'); ?></option>
                                    <option value="testimonial"><?php echo __a('admin.pages.preset_testimonial'); ?></option>
                                    <option value="cta"><?php echo __a('admin.pages.preset_cta'); ?></option>
                                    <option value="features"><?php echo __a('admin.pages.preset_features'); ?></option>
                                </select>
                            </div>
                            </div>

                            <textarea id="page_content" name="content" class="form-control" rows="12" placeholder="<?php echo htmlspecialchars(__a('admin.pages.placeholder_content')); ?>" required style="font-family: monospace; font-size:0.95rem; line-height:1.6;"></textarea>
                        </div>
                    </div>

                    <!-- Panels für weitere aktive Sprachen -->
                    <?php foreach ($active_langs as $al): if ($al === $primary_lang) continue; ?>
                        <div id="page-lang-panel-<?php echo $al; ?>" class="page-lang-panel" style="display:none;">
                            <div style="background:rgba(59, 130, 246, 0.08); border:1px solid #3b82f6; border-radius:10px; padding:10px 14px; margin-bottom:1.25rem; font-size:0.88rem; color:#93c5fd; display:flex; align-items:center; gap:8px;">
                                <span class="material-icons" style="font-size:18px; color:#60a5fa;">translate</span>
                                <span><?php echo str_replace(['{lang}', '{primary}'], ['<strong>' . $supported_langs[$al]['flag'] . ' ' . htmlspecialchars($supported_langs[$al]['name']) . '</strong>', htmlspecialchars($supported_langs[$primary_lang]['name'])], __a('admin.pages.trans_info')); ?></span>
                            </div>

                            <div class="grid-2" style="display:grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1rem; margin-bottom: 1.25rem;">
                                <div class="form-group">
                                    <label for="trans_<?php echo $al; ?>_title" style="font-weight:700; color:var(--text-primary); margin-bottom:0.4rem; display:block;">
                                        <?php echo str_replace('{lang}', htmlspecialchars($supported_langs[$al]['name']), __a('admin.pages.field_title')); ?>
                                    </label>
                                    <input type="text" id="trans_<?php echo $al; ?>_title" name="trans_<?php echo $al; ?>_title" class="form-control" placeholder="<?php echo htmlspecialchars(str_replace('{lang}', $supported_langs[$al]['name'], __a('admin.pages.placeholder_trans_title'))); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="trans_<?php echo $al; ?>_nav_label" style="font-weight:700; color:var(--text-primary); margin-bottom:0.4rem; display:block;">
                                        <?php echo __a('admin.pages.field_nav_label'); ?>
                                    </label>
                                    <input type="text" id="trans_<?php echo $al; ?>_nav_label" name="trans_<?php echo $al; ?>_nav_label" class="form-control" placeholder="<?php echo htmlspecialchars(str_replace('{lang}', $supported_langs[$al]['name'], __a('admin.pages.placeholder_trans_nav_label'))); ?>">
                                </div>
                            </div>

                            <div class="form-group" style="margin-bottom: 1.25rem;">
                                <label for="trans_<?php echo $al; ?>_meta_desc" style="font-weight:700; color:var(--text-primary); margin-bottom:0.4rem; display:block;">
                                    <?php echo __a('admin.pages.field_meta_desc'); ?>
                                </label>
                                <input type="text" id="trans_<?php echo $al; ?>_meta_desc" name="trans_<?php echo $al; ?>_meta_description" class="form-control" placeholder="<?php echo htmlspecialchars(str_replace('{lang}', $supported_langs[$al]['name'], __a('admin.pages.placeholder_trans_meta_desc'))); ?>">
                            </div>

                            <div class="form-group" style="margin-bottom: 1.5rem;">
                                <label for="trans_<?php echo $al; ?>_content" style="font-weight:700; color:var(--text-primary); margin-bottom:0.4rem; display:flex; justify-content:space-between; align-items:center;">
                                    <span><?php echo __a('admin.pages.field_content'); ?> (<?php echo htmlspecialchars($supported_langs[$al]['name']); ?>)</span>
                                </label>
                                <div class="page-toolbar-slot"></div>
                                <textarea id="trans_<?php echo $al; ?>_content" name="trans_<?php echo $al; ?>_content" class="form-control" rows="12" placeholder="<?php echo htmlspecialchars(__a('admin.pages.placeholder_trans_content')); ?>" style="font-family: monospace; font-size:0.95rem; line-height:1.6;"></textarea>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <!-- Schlagwörter / Tags (Phase 28.1) -->
                    <div class="form-group" style="margin-bottom: 1.25rem;">
                        <label for="page_tags" style="font-weight:700; color:var(--text-primary); margin-bottom:0.4rem; display:flex; justify-content:space-between; align-items:center;">
                            <span><span class="material-icons" style="font-size:16px; vertical-align:middle; color:var(--primary);">local_offer</span> <?php echo __a('admin.pages.field_tags', 'Schlagwörter (Tags)'); ?></span>
                            <span style="font-size:0.8rem; font-weight:normal; color:var(--text-secondary);"><?php echo __a('admin.pages.tags_hint', 'Kommagetrennt, z. B. Natur, Handwerk, Deko'); ?></span>
                        </label>
                        <input type="text" id="page_tags" name="tags" class="form-control" placeholder="<?php echo htmlspecialchars(__a('admin.pages.placeholder_tags', 'Handwerk, Natur, Deko')); ?>" list="all_tags_datalist">
                        <?php 
                        $existing_tags = TaxonomyManager::getAllTags($data);
                        if (!empty($existing_tags)): 
                        ?>
                            <datalist id="all_tags_datalist">
                                <?php foreach ($existing_tags as $etag): ?>
                                    <option value="<?php echo htmlspecialchars($etag['name']); ?>">
                                <?php endforeach; ?>
                            </datalist>
                            <div style="margin-top:6px; display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                                <span style="font-size:0.75rem; color:var(--text-secondary);"><?php echo __a('admin.pages.existing_tags', 'Bestehende Tags:'); ?></span>
                                <?php foreach (array_slice($existing_tags, 0, 10) as $etag): ?>
                                    <button type="button" class="btn btn-secondary" onclick="appendTagToField('page_tags', <?php echo json_encode($etag['name']); ?>)" style="padding:2px 8px; font-size:0.75rem; border-radius:999px; line-height:1.2;">
                                        + <?php echo htmlspecialchars($etag['name']); ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Zusatzfelder / Custom Fields (Phase 28.2) -->
                    <div id="page_custom_fields_container">
                        <?php echo CustomFieldManager::renderAdminFields('pages', [], $data); ?>
                    </div>

                    <div class="form-group" style="margin-bottom: 1.25rem; background:rgba(255,255,255,0.02); border:1px solid var(--border-color); padding:0.75rem 1rem; border-radius:10px;">
                        <label for="page_revision_note" style="font-weight:600; font-size:0.85rem; color:var(--text-secondary); display:block; margin-bottom:0.25rem;">
                            <span class="material-icons" style="font-size:15px; vertical-align:middle;">history_edu</span> <?php echo __a('admin.pages.field_revision_note'); ?>
                        </label>
                        <input type="text" id="page_revision_note" name="revision_note" class="form-control" placeholder="<?php echo htmlspecialchars(__a('admin.pages.placeholder_revision')); ?>" style="font-size:0.85rem;">
                    </div>

                    <div style="display:flex; justify-content:flex-end; gap:12px;">
                        <button type="button" class="btn btn-secondary" onclick="openPageLivePreview()" style="display:inline-flex; align-items:center; gap:6px;">
                            <span class="material-icons" style="font-size:18px;">devices</span> <?php echo __a('admin.pages.btn_live_preview'); ?>
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="closePageEditor()"><?php echo __a('admin.pages.btn_cancel'); ?></button>
                        <button type="submit" class="btn btn-primary" id="page-submit-btn">
                            <span class="material-icons" style="font-size:18px;">save</span> <?php echo __a('admin.pages.btn_save'); ?>
                        </button>
                    </div>
                </form>
            </div>
