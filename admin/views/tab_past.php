<?php
/**
 * WeaveCMS – Admin Tab: Impressionen & Rückblick (Galerie-Modul aus Mediathek)
 * 
 * @var array $data Gesamtdatenstruktur
 * @var string $csrf_token CSRF-Schutztoken
 */
require_once dirname(__DIR__, 2) . '/libs/php/GalleryHelper.php';
$past_items = GalleryHelper::normalizeItems($data['past_courses'] ?? []);
?>
        <!-- ──────────────── SECTION 4: PAST COURSE IMAGES ──────────────── -->
        <div id="tab-past" class="admin-section card" style="padding: 2.5rem;">
            <?php 
                $section_id = 'past_courses';
                $current_tab = 'tab-past';
                include __DIR__ . '/partials/section_nav_bar.php';
            ?>
            <h2 style="color: var(--primary); margin-bottom: 0.5rem;"><?php echo __a('admin.past.title', 'Impressionen &amp; Rückblick verwalten'); ?></h2>
            <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 1.5rem;">
                Nutzt dasselbe Galerie-Layout &amp; die Lightbox wie die Hauptgalerie (Mediathek-Bilder, Titel, Beschreibung und Sortierung).
            </p>
            
            <div style="background: rgba(0,0,0,0.02); border: 1px solid var(--border-color); border-radius: 14px; padding: 1.5rem; margin-bottom: 2rem;">
                <h3 style="font-size: 1.1rem; margin: 0 0 1rem 0; color: var(--text-primary); display:flex; align-items:center; gap:8px;">
                    <span class="material-icons" style="color:var(--primary); font-size:20px;">add_photo_alternate</span> Neues Foto hinzufügen
                </h3>
                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                    <input type="hidden" name="action" value="add_past_course_image">
                    <input type="hidden" name="target_tab" value="tab-past">
                    <input type="hidden" name="past_media_url" id="past-course-image-input" value="">

                    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-bottom: 1rem;">
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Titel / Kursname (optional)</label>
                            <input type="text" name="title" class="form-control" placeholder="z. B. Herbstkurs Weidenkugeln">
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label>Kurzbeschreibung (optional)</label>
                            <input type="text" name="description" class="form-control" placeholder="z. B. Tolle Ergebnisse vom Samstagskurs">
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom:1.25rem; padding:1rem; border:1px dashed var(--border-color); border-radius:12px; background:rgba(255,255,255,0.015);">
                        <label style="display:block; margin-bottom:0.5rem;">Bild aus Mediathek auswählen (Empfohlen)</label>
                        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                            <img id="past-course-image-preview" src="" alt="" style="display:none; width:64px; height:50px; object-fit:cover; border-radius:8px; border:1px solid var(--border-color); flex-shrink:0;">
                            <span id="past-course-image-label" style="font-size:0.85rem; color:var(--text-secondary);">Kein Bild gewählt</span>
                            <button type="button" class="btn btn-outline" style="padding:6px 12px; font-size:0.85rem; display:inline-flex; align-items:center; gap:6px;" onclick="openCourseMediaPicker('past-course-image')">
                                <span class="material-icons" style="font-size:17px;">perm_media</span> Aus Mediathek wählen
                            </button>
                            <button type="button" id="past-course-image-clear" class="btn btn-outline" style="display:none; padding:5px 10px; font-size:0.82rem; color:#ef4444; border-color:rgba(239,68,68,0.35);" onclick="clearCourseMedia('past-course-image')">
                                Entfernen
                            </button>
                        </div>
                    </div>

                    <div class="form-group">
                        <label><?php echo __a('admin.past.upload_label', 'Oder neues Bild direkt hochladen (JPG, PNG, WebP)'); ?></label>
                        <input type="file" name="past_image" class="form-control" accept="image/*">
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <span class="material-icons" style="font-size:18px; vertical-align:middle;">add_photo_alternate</span> <?php echo __a('admin.past.btn_upload', 'Foto hinzufügen'); ?>
                    </button>
                </form>
            </div>

            <h3 style="font-size:1.2rem; border-top:1px solid var(--border-color); padding-top:1.5rem; margin-top:2rem; margin-bottom:1.25rem;"><?php echo __a('admin.past.uploaded_title', 'Hochgeladene Fotos'); ?> (<?php echo count($past_items); ?>)</h3>
            <?php if (empty($past_items)): ?>
                <p style="color: var(--text-secondary);"><?php echo __a('admin.past.empty', 'Noch keine Bilder hochgeladen.'); ?></p>
            <?php else: ?>
                <form method="POST" action="" style="margin-bottom: 1.5rem;">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                    <input type="hidden" name="action" value="reorder_past_courses">
                    <input type="hidden" name="target_tab" value="tab-past">
                    <div style="display:flex; flex-direction:column; gap:0.85rem; margin-bottom: 1.25rem;">
                        <?php foreach ($past_items as $pItem): 
                            $pThumb = class_exists('MediaManager') ? MediaManager::getThumbUrl((string)$pItem['image'], 'thumb') : (string)$pItem['image'];
                            $pSrc = '../' . ltrim($pThumb, './');
                        ?>
                            <div id="past-item-<?php echo (int)$pItem['id']; ?>" style="display:flex; align-items:center; gap:1rem; background:rgba(255,255,255,0.02); padding:0.85rem 1rem; border-radius:12px; border:1px solid var(--border-color); flex-wrap:wrap;">
                                <img src="<?php echo htmlspecialchars($pSrc); ?>" loading="lazy" decoding="async" class="preview-img" alt="" style="width:64px; height:48px; object-fit:cover; border-radius:8px;">
                                <div style="flex:1; min-width:180px;">
                                    <div style="font-weight:700; color:var(--text-primary);">
                                        <?php echo $pItem['title'] !== '' ? htmlspecialchars($pItem['title']) : '<span style="color:var(--text-secondary); font-weight:500;">(Ohne Titel)</span>'; ?>
                                    </div>
                                    <?php if ($pItem['description'] !== ''): ?>
                                        <div style="font-size:0.82rem; color:var(--text-secondary); margin-top:2px;"><?php echo htmlspecialchars($pItem['description']); ?></div>
                                    <?php endif; ?>
                                </div>
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <button type="button" class="btn btn-secondary" onclick="openPastEditor(<?php echo htmlspecialchars(json_encode($pItem), ENT_QUOTES, 'UTF-8'); ?>)" style="padding:6px 12px; font-size:0.82rem;">
                                        <span class="material-icons" style="font-size:16px;">edit</span> Bearbeiten
                                    </button>
                                    <div style="display:flex; align-items:center; gap:6px;">
                                        <label style="margin:0; font-size:0.82rem; color:var(--text-secondary);">Pos:</label>
                                        <input type="number" name="order[<?php echo (int)$pItem['id']; ?>]" value="<?php echo (int)$pItem['sort_order']; ?>" class="form-control" style="width:58px; padding:5px; margin:0;" min="0">
                                    </div>
                                    <button type="button" class="btn btn-danger" onclick="deletePastCourseItem(<?php echo (int)$pItem['id']; ?>)" style="padding:6px 10px; font-size:0.82rem; background:#dc2626;" title="<?php echo htmlspecialchars(__a('admin.past.btn_delete_title', 'Bild löschen')); ?>">
                                        <span class="material-icons" style="font-size:16px;">delete</span>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <button type="submit" class="btn btn-outline" style="width:100%;">
                        <span class="material-icons" style="font-size:18px; vertical-align:middle;">sort</span> Reihenfolge speichern
                    </button>
                </form>

                <form id="delete-past-form" method="POST" action="" style="display:none;">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                    <input type="hidden" name="action" value="delete_past_course_image">
                    <input type="hidden" name="target_tab" value="tab-past">
                    <input type="hidden" name="id" id="delete-past-id" value="">
                </form>
            <?php endif; ?>
        </div>

        <!-- ZENTRIERTES MODAL: KURS-IMPRESSION BEARBEITEN -->
        <div id="past-edit-modal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.72); z-index:3350; align-items:center; justify-content:center; padding:1rem; backdrop-filter:blur(5px);" onclick="if(event.target===this) closePastEditor();">
            <div style="background:var(--bg-card, #1e293b); border:1px solid var(--border-color); border-radius:16px; max-width:540px; width:100%; max-height:90vh; overflow-y:auto; padding:1.75rem; box-shadow:0 24px 60px rgba(0,0,0,0.4);">
                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.25rem; padding-bottom:0.75rem; border-bottom:1px solid var(--border-color);">
                    <h3 style="margin:0; color:var(--primary); display:flex; align-items:center; gap:8px;">
                        <span class="material-icons">edit</span> Kursimpression bearbeiten
                    </h3>
                    <button type="button" class="btn btn-outline" onclick="closePastEditor()" style="padding:4px 8px;">
                        <span class="material-icons" style="font-size:16px;">close</span>
                    </button>
                </div>
                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                    <input type="hidden" name="action" value="edit_past_course_image">
                    <input type="hidden" name="target_tab" value="tab-past">
                    <input type="hidden" name="id" id="edit_past_id" value="">
                    <input type="hidden" name="past_media_url" id="edit-past-image-input" value="">

                    <div class="form-group">
                        <label>Titel (optional)</label>
                        <input type="text" name="title" id="edit_past_title" class="form-control">
                    </div>
                    <div class="form-group">
                        <label>Beschreibung (optional)</label>
                        <textarea name="description" id="edit_past_desc" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="form-group" style="padding:0.85rem 1rem; border:1px dashed var(--border-color); border-radius:12px;">
                        <label style="display:block; margin-bottom:0.5rem;">Bild ändern (Mediathek oder Upload)</label>
                        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:8px;">
                            <img id="edit-past-image-preview" src="" alt="" style="display:none; width:56px; height:44px; object-fit:cover; border-radius:8px; border:1px solid var(--border-color);">
                            <span id="edit-past-image-label" style="font-size:0.82rem; color:var(--text-secondary);">Aktuelles Bild beibehalten</span>
                            <button type="button" class="btn btn-outline" style="padding:5px 10px; font-size:0.8rem; display:inline-flex; align-items:center; gap:5px;" onclick="openCourseMediaPicker('edit-past-image')">
                                <span class="material-icons" style="font-size:16px;">perm_media</span> Aus Mediathek wählen
                            </button>
                            <button type="button" id="edit-past-image-clear" class="btn btn-outline" style="display:none; padding:4px 8px; font-size:0.78rem; color:#ef4444;" onclick="clearCourseMedia('edit-past-image')">
                                Entfernen
                            </button>
                        </div>
                        <input type="file" name="past_image" class="form-control" accept="image/*" style="margin:0;">
                    </div>
                    <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:1.25rem;">
                        <button type="button" class="btn btn-secondary" onclick="closePastEditor()">Abbrechen</button>
                        <button type="submit" class="btn btn-primary">
                            <span class="material-icons" style="font-size:17px;">save</span> Speichern
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <script>
        function openPastEditor(item) {
            const modal = document.getElementById('past-edit-modal');
            if (!modal || !item) return;
            document.getElementById('edit_past_id').value = item.id || '';
            document.getElementById('edit_past_title').value = item.title || '';
            document.getElementById('edit_past_desc').value = item.description || '';
            document.getElementById('edit-past-image-input').value = '';
            const prev = document.getElementById('edit-past-image-preview');
            const lbl = document.getElementById('edit-past-image-label');
            const clr = document.getElementById('edit-past-image-clear');
            if (prev && item.image) {
                prev.src = '../' + String(item.image).replace(/^\/+/, '');
                prev.style.display = 'block';
            }
            if (lbl) lbl.textContent = item.image ? String(item.image).split('/').pop() : 'Aktuelles Bild beibehalten';
            if (clr) clr.style.display = 'none';
            modal.style.display = 'flex';
        }
        function closePastEditor() {
            const modal = document.getElementById('past-edit-modal');
            if (modal) modal.style.display = 'none';
        }
        function deletePastCourseItem(id) {
            if (!confirm(<?php echo json_encode(__a('admin.past.confirm_delete', 'Möchtest du dieses Bild löschen?')); ?>)) return;
            document.getElementById('delete-past-id').value = id;
            document.getElementById('delete-past-form').submit();
        }
        </script>
