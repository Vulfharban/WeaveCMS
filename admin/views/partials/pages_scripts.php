        <script>
        const PAGE_ACTIVE_LANGS = <?php echo json_encode($active_langs); ?>;
        const PAGE_PRIMARY_LANG = <?php echo json_encode($primary_lang); ?>;
        const PAGE_GRID_I18N = <?php echo json_encode([
            'col'   => __a('admin.pages.grid_placeholder_col'),
            'image' => __a('admin.pages.grid_placeholder_image'),
            'text'  => __a('admin.pages.grid_placeholder_text'),
            'nested' => __a('admin.pages.grid_nested_warning'),
        ], JSON_UNESCAPED_UNICODE); ?>;
        const PAGE_HEADING_I18N = <?php echo json_encode([
            'left_bar'  => __a('admin.pages.heading_text_left_bar'),
            'underline' => __a('admin.pages.heading_text_underline'),
            'eyebrow'   => __a('admin.pages.heading_text_eyebrow'),
            'eyebrow_title' => __a('admin.pages.heading_text_eyebrow_title'),
            'gradient'  => __a('admin.pages.heading_text_gradient'),
            'icon'      => __a('admin.pages.heading_text_icon'),
            'display'   => __a('admin.pages.heading_text_display'),
        ], JSON_UNESCAPED_UNICODE); ?>;
        const PAGE_BOX_I18N = <?php echo json_encode([
            'title' => __a('admin.pages.box_default_title'),
            'text'  => __a('admin.pages.box_default_text'),
        ], JSON_UNESCAPED_UNICODE); ?>;
        <?php
        // Zentrale Preset-Registry: fertige Shortcode-Blöcke mit übersetzten Platzhaltertexten
        $tr = function ($key) { return __a('admin.pages.' . $key); };
        $block_presets = [
            'hero' => "\n[box style=\"gradient\"]\n## " . $tr('preset_hero_title') . "\n" . $tr('preset_hero_text') . "\n\n[" . $tr('preset_button') . "](#)\n[/box]\n",
            'testimonial' => "\n[box style=\"soft_primary\"]\n" . $tr('preset_testimonial_quote') . "\n\n**" . $tr('preset_testimonial_author') . "**\n[/box]\n",
            'cta' => "\n[box style=\"dark\"]\n### " . $tr('preset_cta_title') . "\n" . $tr('preset_cta_text') . "\n\n[" . $tr('preset_button') . "](#)\n[/box]\n",
            'features' => "\n[grid layout=\"3\"]\n" . implode('', array_map(function ($n) use ($tr) {
                return "[col]\n### " . str_replace('{n}', $n, $tr('preset_feature_title')) . "\n" . $tr('preset_feature_text') . "\n[/col]\n";
            }, [1, 2, 3])) . "[/grid]\n",
        ];
        ?>
        const PAGE_BLOCK_PRESETS = <?php echo json_encode($block_presets, JSON_UNESCAPED_UNICODE); ?>;
        const ALL_PAGES_DATA = <?php echo json_encode(array_values($pages)); ?>;
        let CURRENT_ACTIVE_PAGE_LANG = PAGE_PRIMARY_LANG;

        function switchPageLangTab(lang) {
            CURRENT_ACTIVE_PAGE_LANG = lang;
            document.querySelectorAll('.page-lang-panel').forEach(el => el.style.display = 'none');
            const targetPanel = document.getElementById('page-lang-panel-' + lang);
            if (targetPanel) {
                targetPanel.style.display = 'block';

                // Design-Toolbar in den Slot des aktiven Panels verschieben
                const toolbar = document.getElementById('page-editor-design-toolbar');
                if (toolbar) {
                    const slot = targetPanel.querySelector('.page-toolbar-slot');
                    if (slot && !slot.contains(toolbar)) {
                        slot.appendChild(toolbar);
                    }
                }
            }

            // Sticky-Pills synchronisieren
            document.querySelectorAll('.sticky-lang-pill').forEach(btn => {
                btn.classList.remove('btn-primary');
                btn.classList.add('btn-outline');
            });
            const activeStickyBtn = document.getElementById('sticky-lang-btn-' + lang);
            if (activeStickyBtn) {
                activeStickyBtn.classList.remove('btn-outline');
                activeStickyBtn.classList.add('btn-primary');
            }

            // Fallback für Standard-Buttons (falls vorhanden)
            document.querySelectorAll('.page-lang-tab-btn').forEach(btn => {
                btn.classList.remove('btn-primary');
                btn.classList.add('btn-outline');
            });
            const activeBtn = document.getElementById('btn-page-lang-' + lang);
            if (activeBtn) {
                activeBtn.classList.remove('btn-outline');
                activeBtn.classList.add('btn-primary');
            }
        }

        function updateStickyTranslationDots() {
            const primTitle = (document.getElementById('page_title') ? document.getElementById('page_title').value.trim() : '');
            const primContent = (document.getElementById('page_content') ? document.getElementById('page_content').value.trim() : '');
            const primDot = document.getElementById('sticky-dot-' + PAGE_PRIMARY_LANG);
            if (primDot) {
                if (primTitle || primContent) {
                    primDot.style.background = '#10b981';
                    primDot.title = <?php echo json_encode(__a('admin.pages.status_dot_ok')); ?>;
                } else {
                    primDot.style.background = '#f59e0b';
                    primDot.title = <?php echo json_encode(__a('admin.pages.status_dot_empty')); ?>;
                }
            }

            PAGE_ACTIVE_LANGS.forEach(lang => {
                if (lang === PAGE_PRIMARY_LANG) return;
                const tTitle = document.getElementById('trans_' + lang + '_title');
                const tContent = document.getElementById('trans_' + lang + '_content');
                const tNav = document.getElementById('trans_' + lang + '_nav_label');
                const hasText = (tTitle && tTitle.value.trim().length > 0) || 
                                (tContent && tContent.value.trim().length > 0) || 
                                (tNav && tNav.value.trim().length > 0);
                const dot = document.getElementById('sticky-dot-' + lang);
                if (dot) {
                    if (hasText) {
                        dot.style.background = '#10b981';
                        dot.title = <?php echo json_encode(__a('admin.pages.status_dot_ok')); ?>;
                    } else {
                        dot.style.background = '#94a3b8';
                        dot.title = <?php echo json_encode(__a('admin.pages.status_dot_empty')); ?>;
                    }
                }
            });
        }

        function onStickyPageSelect(pageId) {
            if (!pageId) {
                openPageEditor();
                return;
            }
            const page = ALL_PAGES_DATA.find(p => String(p.id) === String(pageId));
            if (page) {
                editPage(page, CURRENT_ACTIVE_PAGE_LANG);
            }
        }

        function submitPageFormQuick() {
            const form = document.getElementById('page-form');
            if (form) {
                if (typeof form.reportValidity === 'function' && !form.reportValidity()) {
                    return;
                }
                form.submit();
            }
        }

        function toggleModularSecCard(cb) {
            const card = cb.closest('.modular-sec-card');
            if (!card) return;
            const wrap = card.querySelector('.modular-sec-layout-wrap');
            if (wrap) {
                wrap.style.display = cb.checked ? 'flex' : 'none';
            }
            if (cb.checked) {
                card.style.borderColor = 'var(--primary)';
                card.style.background = 'rgba(46,98,72,0.04)';
            } else {
                card.style.borderColor = 'var(--border-color)';
                card.style.background = '#ffffff';
            }
        }

        function togglePageTypeMode(type) {
            const modBox = document.getElementById('modular-sections-box');
            if (modBox) {
                modBox.style.display = (type === 'modular') ? 'block' : 'none';
            }
        }

        function togglePageScheduledBox(status) {
            const box = document.getElementById('page_scheduled_box');
            if (box) {
                box.style.display = (status === 'scheduled') ? 'block' : 'none';
            }
        }

        function openPageEditor() {
            document.getElementById('page-editor-box').style.display = 'block';
            document.getElementById('page-editor-title').innerHTML = '<span class="material-icons">add_circle</span> ' + <?php echo json_encode(__a('admin.pages.new_page')); ?>;
            document.getElementById('page_form_action').value = 'add_page';
            document.getElementById('page_id').value = '';
            document.getElementById('page_title').value = '';
            document.getElementById('page_slug').value = '';
            document.getElementById('page_type').value = 'content';
            document.getElementById('page_icon').value = 'article';
            updatePageIconPreview('article');
            document.getElementById('page_nav_label').value = '';
            document.getElementById('page_status').value = 'published';
            if (document.getElementById('page_publish_at')) document.getElementById('page_publish_at').value = '';
            if (document.getElementById('page_revision_note')) document.getElementById('page_revision_note').value = '';
            togglePageScheduledBox('published');
            document.getElementById('page_in_nav').checked = false;
            document.getElementById('page_meta_desc').value = '';
            document.getElementById('page_content').value = '';

            document.querySelectorAll('.modular-sec-checkbox').forEach(cb => {
                cb.checked = false;
                toggleModularSecCard(cb);
            });
            document.querySelectorAll('.modular-sec-layout-select').forEach(sel => {
                sel.value = 'full';
            });
            togglePageTypeMode('content');

            PAGE_ACTIVE_LANGS.forEach(lang => {
                if (lang === PAGE_PRIMARY_LANG) return;
                const tTitle = document.getElementById('trans_' + lang + '_title');
                const tNav = document.getElementById('trans_' + lang + '_nav_label');
                const tMeta = document.getElementById('trans_' + lang + '_meta_desc');
                const tContent = document.getElementById('trans_' + lang + '_content');
                if (tTitle) tTitle.value = '';
                if (tNav) tNav.value = '';
                if (tMeta) tMeta.value = '';
                if (tContent) tContent.value = '';
            });

            const pTags = document.getElementById('page_tags');
            if (pTags) pTags.value = '';
            const cfCont = document.getElementById('page_custom_fields_container');
            if (cfCont) {
                cfCont.querySelectorAll('input, textarea, select').forEach(el => {
                    if (el.type === 'checkbox' || el.type === 'radio') {
                        el.checked = false;
                    } else {
                        el.value = '';
                    }
                });
            }

            const sel = document.getElementById('sticky_page_selector');
            if (sel) sel.value = '';

            switchPageLangTab(PAGE_PRIMARY_LANG);
            updateStickyTranslationDots();
            document.getElementById('page-submit-btn').innerHTML = '<span class="material-icons" style="font-size:18px;">save</span> ' + <?php echo json_encode(__a('admin.pages.btn_create')); ?>;
            document.getElementById('page_title').focus();
        }

        function closePageEditor() {
            document.getElementById('page-editor-box').style.display = 'none';
        }

        function updatePageIconPreview(val) {
            const prev = document.getElementById('page_icon_preview');
            if (prev) {
                prev.textContent = val && val.trim() ? val.trim() : 'article';
            }
        }

        function appendTagToField(fieldId, tag) {
            const input = document.getElementById(fieldId);
            if (!input) return;
            let parts = input.value.split(',').map(s => s.trim()).filter(s => s.length > 0);
            if (!parts.includes(tag)) {
                parts.push(tag);
                input.value = parts.join(', ');
            }
            input.focus();
        }

        function editPage(pageData, targetLang = null) {
            document.getElementById('page-editor-box').style.display = 'block';
            document.getElementById('page-editor-title').innerHTML = '<span class="material-icons">edit</span> ' + <?php echo json_encode(__a('admin.pages.edit_page')); ?>;
            document.getElementById('page_form_action').value = 'edit_page';
            document.getElementById('page_id').value = pageData.id || '';
            document.getElementById('page_title').value = pageData.title || '';
            document.getElementById('page_slug').value = pageData.slug || '';
            const pType = pageData.page_type || 'content';
            document.getElementById('page_type').value = pType;
            document.getElementById('page_icon').value = pageData.icon || 'article';
            updatePageIconPreview(pageData.icon || 'article');
            document.getElementById('page_nav_label').value = pageData.nav_label || '';
            const pStatus = pageData.status || 'published';
            document.getElementById('page_status').value = pStatus;
            if (document.getElementById('page_publish_at')) document.getElementById('page_publish_at').value = pageData.publish_at || '';
            if (document.getElementById('page_revision_note')) document.getElementById('page_revision_note').value = '';
            togglePageScheduledBox(pStatus);
            document.getElementById('page_in_nav').checked = !!pageData.in_nav;
            document.getElementById('page_meta_desc').value = pageData.meta_description || '';
            document.getElementById('page_content').value = pageData.content || '';

            const pTags = document.getElementById('page_tags');
            if (pTags) {
                pTags.value = Array.isArray(pageData.tags) ? pageData.tags.join(', ') : (pageData.tags || '');
            }

            const cfCont = document.getElementById('page_custom_fields_container');
            if (cfCont) {
                const cfValues = pageData.custom_fields || {};
                cfCont.querySelectorAll('input, textarea, select').forEach(el => {
                    const m = el.name && el.name.match(/^custom_fields\[([^\]]+)\]$/);
                    if (m) {
                        const k = m[1];
                        const val = cfValues[k] !== undefined ? cfValues[k] : '';
                        if (el.type === 'checkbox') {
                            el.checked = !!val && val !== '0';
                        } else {
                            el.value = val;
                        }
                    }
                });
            }

            const chosenSecs = Array.isArray(pageData.page_sections) ? pageData.page_sections : [];
            const secLayouts = pageData.page_section_layouts || {};
            document.querySelectorAll('.modular-sec-checkbox').forEach(cb => {
                cb.checked = chosenSecs.includes(cb.value);
                toggleModularSecCard(cb);
                const sel = document.getElementById('mod-layout-select-' + cb.value);
                if (sel) {
                    sel.value = secLayouts[cb.value] || 'full';
                }
            });
            togglePageTypeMode(pType);

            const trans = pageData.translations || {};
            PAGE_ACTIVE_LANGS.forEach(lang => {
                if (lang === PAGE_PRIMARY_LANG) return;
                const langTrans = trans[lang] || {};
                const tTitle = document.getElementById('trans_' + lang + '_title');
                const tNav = document.getElementById('trans_' + lang + '_nav_label');
                const tMeta = document.getElementById('trans_' + lang + '_meta_desc');
                const tContent = document.getElementById('trans_' + lang + '_content');
                if (tTitle) tTitle.value = langTrans.title || '';
                if (tNav) tNav.value = langTrans.nav_label || '';
                if (tMeta) tMeta.value = langTrans.meta_description || '';
                if (tContent) tContent.value = langTrans.content || '';
            });

            const sel = document.getElementById('sticky_page_selector');
            if (sel) sel.value = pageData.id || '';

            const switchLang = targetLang && PAGE_ACTIVE_LANGS.includes(targetLang) ? targetLang : PAGE_PRIMARY_LANG;
            switchPageLangTab(switchLang);
            updateStickyTranslationDots();
            document.getElementById('page-submit-btn').innerHTML = '<span class="material-icons" style="font-size:18px;">save</span> ' + <?php echo json_encode(__a('admin.pages.btn_save')); ?>;
            document.getElementById('page-editor-box').scrollIntoView({ behavior: 'smooth' });
        }

        // Live-Aktualisierung der Statuspunkte bei Eingabe
        document.addEventListener('DOMContentLoaded', function() {
            const watchFields = ['page_title', 'page_content', 'page_nav_label'];
            PAGE_ACTIVE_LANGS.forEach(function(lang) {
                if (lang === PAGE_PRIMARY_LANG) return;
                watchFields.push('trans_' + lang + '_title', 'trans_' + lang + '_content', 'trans_' + lang + '_nav_label');
            });
            watchFields.forEach(function(id) {
                const el = document.getElementById(id);
                if (el) {
                    el.addEventListener('input', updateStickyTranslationDots);
                }
            });
        });

        function autoGeneratePageSlug(title) {
            const slugInput = document.getElementById('page_slug');
            if (document.getElementById('page_form_action').value === 'add_page') {
                const map = {'ä': 'ae', 'ö': 'oe', 'ü': 'ue', 'ß': 'ss'};
                let s = title.toLowerCase();
                for (let k in map) { s = s.split(k).join(map[k]); }
                s = s.replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
                slugInput.value = s;
            }
        }

        // Prüft, ob der Cursor innerhalb eines [grid]...[/grid]-Blocks liegt (Verschachtelung nicht unterstützt)
        function isCursorInsideGrid(target) {
            if (!target) return false;
            const beforeCursor = target.value.substring(0, target.selectionStart || target.value.length);
            const opened = (beforeCursor.match(/\[grid[\s\]]/gi) || []).length;
            const closed = (beforeCursor.match(/\[\/grid\]/gi) || []).length;
            return opened > closed;
        }

        function insertPageSnippet(selectElem, type) {
            const val = selectElem.value;
            if (!val) return;

            let target = document.activeElement;
            if (!target || target.tagName !== 'TEXTAREA') {
                const activeLangPanel = document.querySelector('.page-lang-panel:not([style*="display: none"])');
                target = activeLangPanel ? activeLangPanel.querySelector('textarea') : document.getElementById('page_content');
            }
            if (!target) {
                target = document.getElementById('page_content');
            }

            let snippet = '';
            const colorPicker = document.getElementById('picker_box_color');
            const chosenColor = colorPicker ? colorPicker.value : '#e0f2fe';

            if (type === 'heading') {
                const h = PAGE_HEADING_I18N;
                switch(val) {
                    case 'left_bar':
                        snippet = '\n<h3 class="heading-left-bar">' + h.left_bar + '</h3>\n';
                        break;
                    case 'underline':
                        snippet = '\n<h3 class="heading-underline">' + h.underline + '</h3>\n';
                        break;
                    case 'eyebrow':
                        snippet = '\n<div class="heading-eyebrow">' + h.eyebrow + '</div>\n<h2 class="heading-title">' + h.eyebrow_title + '</h2>\n';
                        break;
                    case 'gradient':
                        snippet = '\n<h2 class="heading-gradient">' + h.gradient + '</h2>\n';
                        break;
                    case 'icon':
                        snippet = '\n<h3 class="heading-icon"><span class="heading-icon-badge">✨</span> ' + h.icon + '</h3>\n';
                        break;
                    case 'display':
                        snippet = '\n<h1 class="heading-display">' + h.display + '</h1>\n';
                        break;
                }
            } else if (type === 'box') {
                // Shortcode-Variante: [box style="..."] bzw. [box color="#hex"]
                const b = PAGE_BOX_I18N;
                const attr = (val === 'tintable') ? 'color="' + chosenColor + '"' : 'style="' + val + '"';
                snippet = '\n[box ' + attr + ']\n### ' + b.title + '\n' + b.text + '\n[/box]\n';
            } else if (type === 'preset') {
                const preset = PAGE_BLOCK_PRESETS[val];
                if (preset) {
                    if (preset.indexOf('[grid') !== -1 && isCursorInsideGrid(target)) {
                        alert(PAGE_GRID_I18N.nested);
                        if (selectElem && selectElem.tagName === 'SELECT') {
                            selectElem.selectedIndex = 0;
                        }
                        return;
                    }
                    snippet = preset;
                }
            } else if (type === 'divider') {
                switch(val) {
                    case 'gradient':
                        snippet = '\n<div class="divider-gradient"></div>\n';
                        break;
                    case 'icon_leaf':
                        snippet = '\n<div class="divider-icon"><span>🌿</span></div>\n';
                        break;
                    case 'icon_star':
                        snippet = '\n<div class="divider-icon"><span>⭐</span></div>\n';
                        break;
                    case 'glow':
                        snippet = '\n<div class="divider-glow"></div>\n';
                        break;
                    case 'dots':
                        snippet = '\n<div class="divider-dots"></div>\n';
                        break;
                    case 'dashed':
                        snippet = '\n<div class="divider-dashed"></div>\n';
                        break;
                    case 'wave':
                        snippet = '\n<div class="divider-wave"></div>\n';
                        break;
                }
            } else if (type === 'grid') {
                const t = PAGE_GRID_I18N;

                // Verschachtelungsschutz: Cursor liegt bereits innerhalb eines [grid]...[/grid]?
                if (isCursorInsideGrid(target)) {
                    alert(t.nested);
                    if (selectElem && selectElem.tagName === 'SELECT') {
                        selectElem.selectedIndex = 0;
                    }
                    return;
                }
                const col = (n) => '[col]\n' + t.col.replace('{n}', n) + '\n[/col]\n';
                if (val === 'img-text') {
                    snippet = '\n[grid layout="img-text"]\n[col]\n' + t.image + '\n[/col]\n[col]\n' + t.text + '\n[/col]\n[/grid]\n';
                } else if (val === '3') {
                    snippet = '\n[grid layout="3"]\n' + col(1) + col(2) + col(3) + '[/grid]\n';
                } else if (['2', '1-2', '2-1'].includes(val)) {
                    snippet = '\n[grid layout="' + val + '"]\n' + col(1) + col(2) + '[/grid]\n';
                }
            }

            if (snippet && target) {
                const start = target.selectionStart || target.value.length;
                const end = target.selectionEnd || target.value.length;
                const text = target.value;
                target.value = text.substring(0, start) + snippet + text.substring(end);
                target.focus();
                const newPos = start + snippet.length;
                target.setSelectionRange(newPos, newPos);
            }

            if (selectElem && selectElem.tagName === 'SELECT') {
                selectElem.selectedIndex = 0;
            }
        }

        // ======================================================================
        // RESPONSIVE BREAKPOINT-VORSCHAU (PHASE 27.3)
        // ======================================================================
        function setPreviewBreakpoint(width) {
            const iframe = document.getElementById('page-preview-iframe');
            if (iframe) {
                iframe.style.width = width;
            }
            ['desktop', 'tablet', 'mobile'].forEach(bp => {
                const btn = document.getElementById('bp-btn-' + bp);
                if (btn) {
                    btn.classList.remove('btn-primary');
                    btn.classList.add('btn-secondary');
                }
            });
            if (width === '1200px') {
                const b = document.getElementById('bp-btn-desktop');
                if (b) { b.classList.add('btn-primary'); b.classList.remove('btn-secondary'); }
            } else if (width === '768px') {
                const b = document.getElementById('bp-btn-tablet');
                if (b) { b.classList.add('btn-primary'); b.classList.remove('btn-secondary'); }
            } else if (width === '375px') {
                const b = document.getElementById('bp-btn-mobile');
                if (b) { b.classList.add('btn-primary'); b.classList.remove('btn-secondary'); }
            }
        }

        function openPageLivePreview() {
            const modal = document.getElementById('page-preview-modal');
            const iframe = document.getElementById('page-preview-iframe');
            const loading = document.getElementById('page-preview-loading');
            if (!modal || !iframe) return;

            // Aktuellen Textarea-Inhalt ermitteln (je nach aktiver Sprache)
            let currentContent = '';
            let currentTitle = '';
            if (CURRENT_ACTIVE_PAGE_LANG === PAGE_PRIMARY_LANG) {
                currentContent = document.getElementById('page_content') ? document.getElementById('page_content').value : '';
                currentTitle = document.getElementById('page_title') ? document.getElementById('page_title').value : '';
            } else {
                const tContent = document.getElementById('trans_' + CURRENT_ACTIVE_PAGE_LANG + '_content');
                const tTitle = document.getElementById('trans_' + CURRENT_ACTIVE_PAGE_LANG + '_title');
                currentContent = (tContent && tContent.value.trim().length > 0) ? tContent.value : (document.getElementById('page_content') ? document.getElementById('page_content').value : '');
                currentTitle = (tTitle && tTitle.value.trim().length > 0) ? tTitle.value : (document.getElementById('page_title') ? document.getElementById('page_title').value : '');
            }

            modal.style.display = 'flex';
            if (loading) loading.style.display = 'flex';
            setPreviewBreakpoint('1200px');

            const formData = new URLSearchParams();
            formData.append('action', 'preview_page_content');
            formData.append('csrf_token', <?php echo json_encode($csrf_token); ?>);
            formData.append('content', currentContent);
            formData.append('title', currentTitle);

            const pType = document.getElementById('page_type') ? document.getElementById('page_type').value : 'content';
            formData.append('page_type', pType);
            if (pType === 'modular') {
                document.querySelectorAll('.modular-sec-checkbox:checked').forEach(cb => {
                    formData.append('page_sections[]', cb.value);
                    const sel = document.getElementById('mod-layout-select-' + cb.value);
                    if (sel) {
                        formData.append('page_section_layouts[' + cb.value + ']', sel.value);
                    }
                });
            }

            fetch('index.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: formData
            })
            .then(res => res.text())
            .then(html => {
                if (loading) loading.style.display = 'none';
                iframe.srcdoc = html;
            })
            .catch(err => {
                if (loading) loading.style.display = 'none';
                iframe.srcdoc = '<p style="color:red; font-family:sans-serif; padding:1.5rem;">' + <?php echo json_encode(__a('admin.pages.preview_error')); ?> + '</p>';
            });
        }

        function closePageLivePreview() {
            const modal = document.getElementById('page-preview-modal');
            const iframe = document.getElementById('page-preview-iframe');
            if (modal) modal.style.display = 'none';
            if (iframe) iframe.srcdoc = '';
        }
        </script>
