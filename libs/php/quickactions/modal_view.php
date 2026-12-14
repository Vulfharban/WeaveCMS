<?php
/** @var array $catalog @var array $categories @var array $presets @var array $currentIds @var array $defaultIds @var string $csrfToken */
?>
<div id="modal-quickactions-config" style="display:none; position:fixed; inset:0; background:rgba(15,23,42,0.65); z-index:4000; align-items:center; justify-content:center; backdrop-filter:blur(6px); -webkit-backdrop-filter:blur(6px); padding:1rem;" onclick="if(event.target===this) closeQuickActionsModal();">
            <div style="background:var(--bg-card); border:1px solid var(--border-color); border-radius:24px; max-width:880px; width:100%; max-height:92vh; display:flex; flex-direction:column; box-shadow:0 25px 50px -12px rgba(0,0,0,0.3); overflow:hidden;">
                
                <!-- Modal-Kopfzeile -->
                <div style="padding:1.5rem 1.75rem; border-bottom:1px solid var(--border-color); display:flex; justify-content:space-between; align-items:center; background:rgba(0,0,0,0.015);">
                    <div style="display:flex; align-items:center; gap:12px;">
                        <div style="width:40px; height:40px; border-radius:12px; background:rgba(46,98,72,0.1); color:var(--primary); display:flex; align-items:center; justify-content:center;">
                            <span class="material-icons" style="font-size:24px;">tune</span>
                        </div>
                        <div>
                            <h3 style="margin:0; font-size:1.25rem; font-weight:800; color:var(--text-primary);">
                                <?php echo __a('admin.quickactions.modal_title', 'Schnellzugriffe & Workflows anpassen'); ?>
                            </h3>
                            <span style="font-size:0.83rem; color:var(--text-secondary);">
                                <?php echo __a('admin.quickactions.modal_subtitle', 'Wähle deine persönlichen Favoriten aus dem Gesamtkatalog und bestimme die Reihenfolge.'); ?>
                            </span>
                        </div>
                    </div>
                    <button type="button" class="btn btn-outline" onclick="closeQuickActionsModal()" style="width:36px; height:36px; padding:0; border-radius:50%; display:flex; align-items:center; justify-content:center;">
                        <span class="material-icons" style="font-size:20px;">close</span>
                    </button>
                </div>

                <!-- Modal-Body (Zweigeteilt: Katalog & Auswahlliste) -->
                <div style="display:grid; grid-template-columns: 1.25fr 1fr; flex:1; min-height:0; overflow:hidden;">
                    
                    <!-- Linke Spalte: Gesamtkatalog mit Filter & Presets -->
                    <div style="padding:1.5rem; overflow-y:auto; border-right:1px solid var(--border-color); display:flex; flex-direction:column; gap:16px;">
                        
                        <!-- 1. Workflow-Presets -->
                        <div>
                            <span style="font-size:0.75rem; font-weight:800; text-transform:uppercase; letter-spacing:0.5px; color:var(--text-secondary); display:block; margin-bottom:8px;">
                                <?php echo __a('admin.quickactions.presets_title', '⚡ Schnell-Profile (Presets)'); ?>
                            </span>
                            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap:8px;">
                                <?php foreach ($presets as $pKey => $preset): ?>
                                    <button type="button" class="preset-btn" onclick="applyQuickActionPreset('<?php echo htmlspecialchars($pKey); ?>')" style="padding:8px 10px; border:1px solid var(--border-color); border-radius:10px; background:rgba(255,255,255,0.7); text-align:left; cursor:pointer; transition:all 0.15s ease;">
                                        <div style="display:flex; align-items:center; gap:6px; font-weight:700; font-size:0.82rem; color:var(--text-primary); margin-bottom:2px;">
                                            <span class="material-icons" style="font-size:15px; color:var(--primary);"><?php echo htmlspecialchars($preset['icon']); ?></span>
                                            <?php echo htmlspecialchars($preset['name']); ?>
                                        </div>
                                        <span style="font-size:0.7rem; color:var(--text-secondary); display:block; line-height:1.2; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;">
                                            <?php echo htmlspecialchars($preset['description']); ?>
                                        </span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- 2. Suchleiste & Kategorie-Pills -->
                        <div>
                            <div style="position:relative; margin-bottom:10px;">
                                <input type="text" id="quickactions-search-input" oninput="filterQuickActionsCatalog()" placeholder="<?php echo htmlspecialchars(__a('admin.quickactions.search_placeholder', 'Aktion suchen (z. B. Blog, Backup, Galerie)...')); ?>" style="width:100%; padding:9px 12px 9px 38px; border:1px solid var(--border-color); border-radius:12px; font-size:0.88rem; outline:none; background:var(--bg-card); box-sizing:border-box;">
                                <span class="material-icons" style="position:absolute; left:12px; top:50%; transform:translateY(-50%); font-size:18px; color:var(--text-secondary);">search</span>
                            </div>

                            <div style="display:flex; gap:6px; overflow-x:auto; padding-bottom:4px;" class="category-pills">
                                <button type="button" class="cat-pill active" onclick="setQuickActionCategoryFilter('all', this)"><?php echo __a('admin.quickactions.cat_all', 'Alle'); ?></button>
                                <?php foreach ($categories as $cat): ?>
                                    <button type="button" class="cat-pill" onclick="setQuickActionCategoryFilter('<?php echo htmlspecialchars($cat['id']); ?>', this)">
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- 3. Aktionskatalog-Liste -->
                        <div id="quickactions-catalog-items" style="display:flex; flex-direction:column; gap:8px;">
                            <?php foreach ($catalog as $act): ?>
                                <?php
                                $hasAccess = self::hasRoleAccess($userRole, $act['min_role']);
                                if (!empty($act['condition']) && !self::checkCondition($act['condition'])) {
                                    continue;
                                }
                                ?>
                                <label class="catalog-item-row <?php if (!$hasAccess) echo 'disabled-role'; ?>" data-id="<?php echo htmlspecialchars($act['id']); ?>" data-cat="<?php echo htmlspecialchars($act['category']); ?>" data-title="<?php echo strtolower(htmlspecialchars($act['title'])); ?>" data-desc="<?php echo strtolower(htmlspecialchars($act['description'])); ?>">
                                    <input type="checkbox" value="<?php echo htmlspecialchars($act['id']); ?>" <?php if (!$hasAccess): ?>disabled<?php else: ?>onchange="onQuickActionToggle(this)"<?php endif; ?> class="quickaction-checkbox">
                                    <div class="cat-icon-badge" style="background:<?php echo htmlspecialchars($act['color']); ?>15; color:<?php echo htmlspecialchars($act['color']); ?>;">
                                        <span class="material-icons" style="font-size:18px;"><?php echo htmlspecialchars($act['icon']); ?></span>
                                    </div>
                                    <div style="flex:1; min-width:0;">
                                        <div style="font-weight:700; font-size:0.86rem; color:var(--text-primary); display:flex; align-items:center; gap:6px;">
                                            <?php echo htmlspecialchars($act['title']); ?>
                                            <?php if (!$hasAccess): ?>
                                                <span style="font-size:0.68rem; background:rgba(239,68,68,0.1); color:#dc2626; padding:1px 6px; border-radius:4px; font-weight:700;"><?php echo __a('admin.quickactions.admin_only', 'Nur Admin'); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div style="font-size:0.75rem; color:var(--text-secondary); white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                            <?php echo htmlspecialchars($act['description']); ?>
                                        </div>
                                    </div>
                                </label>
                            <?php endforeach; ?>
                        </div>

                    </div>

                    <!-- Rechte Spalte: Aktuell ausgewählte Favoriten & Sortierung -->
                    <div style="padding:1.5rem; overflow-y:auto; display:flex; flex-direction:column; background:rgba(0,0,0,0.01);">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                            <div>
                                <span style="font-size:0.75rem; font-weight:800; text-transform:uppercase; letter-spacing:0.5px; color:var(--text-secondary); display:block;">
                                    <?php echo __a('admin.quickactions.selected_title', '📌 Ausgewählte Schnellzugriffe ({count})', null, ['count' => '<span id="qa-selected-counter">0</span>']); ?>
                                </span>
                                <span style="font-size:0.75rem; color:var(--text-secondary);">
                                    <?php echo __a('admin.quickactions.selected_hint', 'Reihenfolge mit den Pfeilen flexibel anpassen'); ?>
                                </span>
                            </div>
                            <button type="button" class="btn btn-outline" onclick="resetQuickActionsToDefault()" style="padding:4px 8px; font-size:0.75rem; display:inline-flex; align-items:center; gap:4px;" title="<?php echo htmlspecialchars(__a('admin.btn.reset', 'Zurücksetzen')); ?>">
                                <span class="material-icons" style="font-size:14px;">restart_alt</span> <?php echo __a('admin.btn.reset', 'Reset'); ?>
                            </button>
                        </div>

                        <!-- Drag/Drop / Pfeil-Liste der ausgewählten Aktionen -->
                        <div id="quickactions-selected-list" style="display:flex; flex-direction:column; gap:8px; flex:1; min-height:160px;">
                            <!-- Wird dynamisch per JS befüllt -->
                        </div>
                    </div>
                </div>

                <!-- Modal-Fußzeile mit Speichern-Formular -->
                <form id="form-quickactions-save" method="POST" action="" style="margin:0;">
                    <input type="hidden" name="action" value="save_quickactions">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    <input type="hidden" name="target_tab" value="tab-dashboard">
                    <input type="hidden" name="action_ids_json" id="qa-action-ids-input" value="">

                    <div style="padding:1.25rem 1.75rem; border-top:1px solid var(--border-color); display:flex; justify-content:space-between; align-items:center; background:rgba(0,0,0,0.02);">
                        <span style="font-size:0.8rem; color:var(--text-secondary);">
                            <?php echo __a('admin.quickactions.footer_tip', 'Tipp: Die Auswahl wird benutzerspezifisch in deinem Profil gespeichert.'); ?>
                        </span>
                        <div style="display:flex; gap:10px;">
                            <button type="button" class="btn btn-outline" onclick="closeQuickActionsModal()"><?php echo __a('admin.btn.cancel', 'Abbrechen'); ?></button>
                            <button type="submit" class="btn btn-primary" style="display:inline-flex; align-items:center; gap:6px; padding:8px 20px;">
                                <span class="material-icons" style="font-size:18px;">save</span> <?php echo __a('admin.quickactions.save_btn', 'Favoriten speichern'); ?>
                            </button>
                        </div>
                    </div>
                </form>

            </div>
        </div>

        <style>
        .preset-btn:hover {
            border-color: var(--primary) !important;
            background: rgba(46,98,72,0.06) !important;
        }
        .cat-pill {
            padding: 5px 12px;
            border-radius: 14px;
            font-size: 0.78rem;
            border: 1px solid var(--border-color);
            background: rgba(255,255,255,0.7);
            color: var(--text-secondary);
            cursor: pointer;
            white-space: nowrap;
            transition: all 0.15s ease;
        }
        .cat-pill.active, .cat-pill:hover {
            background: var(--primary);
            color: #fff;
            border-color: var(--primary);
        }
        .catalog-item-row {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            background: rgba(255,255,255,0.8);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .catalog-item-row:hover {
            border-color: var(--primary);
            background: #fff;
        }
        .catalog-item-row.disabled-role {
            opacity: 0.55;
            cursor: not-allowed;
            background: rgba(0,0,0,0.02);
        }
        .cat-icon-badge {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .selected-item-row {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            background: #fff;
            border: 1px solid var(--border-color);
            border-radius: 12px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.03);
            transition: transform 0.15s ease;
        }
        .selected-item-row:hover {
            border-color: var(--primary);
        }
        .selected-order-btn {
            background: none;
            border: none;
            padding: 2px;
            color: var(--text-secondary);
            cursor: pointer;
            border-radius: 4px;
            display: flex;
            align-items: center;
        }
        .selected-order-btn:hover {
            color: var(--primary);
            background: rgba(46,98,72,0.1);
        }
        </style>

        <script>
        // Globaler Katalog & Initialdaten
        const QA_CATALOG = <?php echo json_encode($catalog); ?>;
        const QA_PRESETS = <?php echo json_encode($presets); ?>;
        const QA_DEFAULT_IDS = <?php echo json_encode($defaultIds); ?>;
        let QA_CURRENT_SELECTED = <?php echo json_encode($currentIds); ?>;

        function openQuickActionsModal() {
            syncQuickActionsModalUI();
            const modal = document.getElementById('modal-quickactions-config');
            if (modal) {
                modal.style.display = 'flex';
                document.getElementById('quickactions-search-input').focus();
            }
        }

        function closeQuickActionsModal() {
            const modal = document.getElementById('modal-quickactions-config');
            if (modal) modal.style.display = 'none';
        }

        function syncQuickActionsModalUI() {
            // Checkboxen synchronisieren
            document.querySelectorAll('.quickaction-checkbox').forEach(cb => {
                cb.checked = QA_CURRENT_SELECTED.includes(cb.value);
            });

            // Auswahlliste rechts neu zeichnen
            renderSelectedQuickActionsList();

            // Hidden JSON Input aktualisieren
            const input = document.getElementById('qa-action-ids-input');
            if (input) {
                input.value = JSON.stringify(QA_CURRENT_SELECTED);
            }

            // Counter aktualisieren
            const counter = document.getElementById('qa-selected-counter');
            if (counter) {
                counter.textContent = QA_CURRENT_SELECTED.length;
            }
        }

        function onQuickActionToggle(cb) {
            const id = cb.value;
            if (cb.checked) {
                if (!QA_CURRENT_SELECTED.includes(id)) {
                    QA_CURRENT_SELECTED.push(id);
                }
            } else {
                QA_CURRENT_SELECTED = QA_CURRENT_SELECTED.filter(item => item !== id);
            }
            syncQuickActionsModalUI();
        }

        function renderSelectedQuickActionsList() {
            const listEl = document.getElementById('quickactions-selected-list');
            if (!listEl) return;
            listEl.innerHTML = '';

            if (QA_CURRENT_SELECTED.length === 0) {
                listEl.innerHTML = '<div style="text-align:center; padding:2rem 1rem; color:var(--text-secondary); font-size:0.85rem; border:2px dashed var(--border-color); border-radius:12px;">Keine Schnellzugriffe ausgewählt.<br>Wähle links Aktionen oder ein Preset aus.</div>';
                return;
            }

            QA_CURRENT_SELECTED.forEach((id, idx) => {
                const act = QA_CATALOG[id];
                if (!act) return;

                const row = document.createElement('div');
                row.className = 'selected-item-row';
                row.innerHTML = `
                    <div class="cat-icon-badge" style="background:${act.color}15; color:${act.color};">
                        <span class="material-icons" style="font-size:18px;">${act.icon}</span>
                    </div>
                    <div style="flex:1; min-width:0;">
                        <strong style="font-size:0.86rem; color:var(--text-primary); display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                            ${act.title}
                        </strong>
                        <span style="font-size:0.73rem; color:var(--text-secondary); display:block; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                            ${act.description}
                        </span>
                    </div>
                    <div style="display:flex; align-items:center; gap:2px;">
                        <button type="button" class="selected-order-btn" title="Nach oben" onclick="moveQuickAction(${idx}, -1)" ${idx === 0 ? 'disabled style="opacity:0.25; cursor:default;"' : ''}>
                            <span class="material-icons" style="font-size:18px;">arrow_upward</span>
                        </button>
                        <button type="button" class="selected-order-btn" title="Nach unten" onclick="moveQuickAction(${idx}, 1)" ${idx === QA_CURRENT_SELECTED.length - 1 ? 'disabled style="opacity:0.25; cursor:default;"' : ''}>
                            <span class="material-icons" style="font-size:18px;">arrow_downward</span>
                        </button>
                        <button type="button" class="selected-order-btn" title="Entfernen" onclick="removeQuickAction('${id}')" style="color:#ef4444; margin-left:4px;">
                            <span class="material-icons" style="font-size:18px;">close</span>
                        </button>
                    </div>
                `;
                listEl.appendChild(row);
            });
        }

        function moveQuickAction(idx, direction) {
            const newIdx = idx + direction;
            if (newIdx < 0 || newIdx >= QA_CURRENT_SELECTED.length) return;
            const temp = QA_CURRENT_SELECTED[idx];
            QA_CURRENT_SELECTED[idx] = QA_CURRENT_SELECTED[newIdx];
            QA_CURRENT_SELECTED[newIdx] = temp;
            syncQuickActionsModalUI();
        }

        function removeQuickAction(id) {
            QA_CURRENT_SELECTED = QA_CURRENT_SELECTED.filter(item => item !== id);
            syncQuickActionsModalUI();
        }

        function applyQuickActionPreset(presetKey) {
            const preset = QA_PRESETS[presetKey];
            if (!preset || !preset.actions) return;
            QA_CURRENT_SELECTED = [...preset.actions];
            syncQuickActionsModalUI();
        }

        function resetQuickActionsToDefault() {
            QA_CURRENT_SELECTED = [...QA_DEFAULT_IDS];
            syncQuickActionsModalUI();
        }

        function filterQuickActionsCatalog() {
            const term = (document.getElementById('quickactions-search-input').value || '').toLowerCase().trim();
            const activeCatPill = document.querySelector('.cat-pill.active');
            const activeCat = activeCatPill ? activeCatPill.getAttribute('data-cat') || 'all' : 'all';

            document.querySelectorAll('.catalog-item-row').forEach(row => {
                const cat = row.getAttribute('data-cat');
                const title = row.getAttribute('data-title') || '';
                const desc = row.getAttribute('data-desc') || '';

                const matchesSearch = term === '' || title.includes(term) || desc.includes(term);
                const matchesCat = activeCat === 'all' || cat === activeCat;

                row.style.display = (matchesSearch && matchesCat) ? 'flex' : 'none';
            });
        }

        function setQuickActionCategoryFilter(catId, btn) {
            document.querySelectorAll('.cat-pill').forEach(b => b.classList.remove('active'));
            if (btn) btn.classList.add('active');
            btn.setAttribute('data-cat', catId);
            filterQuickActionsCatalog();
        }

        function handleQuickActionClick(targetTab, triggerJs) {
            if (typeof switchTab === 'function') {
                switchTab(targetTab);
            }
            if (triggerJs) {
                setTimeout(() => {
                    if (triggerJs === 'focusMediaUpload') {
                        const fileInput = document.getElementById('media-upload-input');
                        if (fileInput) fileInput.click();
                    }
                }, 150);
            }
        }
        </script>
