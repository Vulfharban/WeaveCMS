<?php
/**
 * WeaveCMS – Admin Tab: Kurse & Workshops
 * 
 * @var array $data Gesamtdatenstruktur
 * @var string $csrf_token CSRF-Schutztoken
 * @var string $site_url Basis-URL für Einladungslinks
 */
?>
        <!-- ──────────────── SECTION 3: WORKSHOPS/COURSES ──────────────── -->
        <div id="tab-courses" class="admin-section">
            <?php 
                $section_id = 'courses';
                $current_tab = 'tab-courses';
                include __DIR__ . '/partials/section_nav_bar.php';
            ?>
<?php
$active_langs = LanguageManager::getActiveLanguages($data);
$primary_lang = LanguageManager::getPrimaryLanguage($data);
$all_languages = LanguageManager::getSupportedLanguages();
$default_safety_notice = "1. Eigenverantwortung & Risikoaufklärung\nDie Teilnahme an Kursen und Workshops erfolgt auf eigene Gefahr und Verantwortung. Je nach Kursangebot kann der Umgang mit Werkzeugen, Geräten oder Materialien mit einem erhöhten Verletzungs- oder Verschmutzungsrisiko verbunden sein.\n\n2. Sicherheitsanweisungen\nDie Teilnehmer verpflichten sich, den Sicherheits- und Handhabungshinweisen der Kursleitung Folge zu leisten und bereitgestellte oder eigene Werkzeuge, Geräte und Materialien umsichtig und bestimmungsgemäß zu verwenden. Bei Unsicherheiten ist die Kursleitung vorab zu fragen.\n\n3. Haftungsbeschränkung des Veranstalters\nUnbeschränkte Haftung: Der Veranstalter sowie die Kursleitung haften uneingeschränkt für Schäden aus der Verletzung des Lebens, des Körpers oder der Gesundheit, die auf einer vorsätzlichen oder fahrlässigen Pflichtverletzung beruhen, sowie für sonstige Schäden, die auf einer vorsätzlichen oder grob fahrlässigen Pflichtverletzung beruhen.\nBeschränkte Haftung: Für sonstige Schäden (insbesondere Sach- und Vermögensschäden), die auf einer einfach fahrlässigen Verletzung wesentlicher Vertragspflichten (Kardinalpflichten) beruhen, ist die Haftung auf den vertragstypischen, vorhersehbaren Schaden begrenzt. Im Übrigen ist eine Haftung für einfache Fahrlässigkeit ausgeschlossen.\nPersönliche Gegenstände: Für den Verlust oder die Beschädigung von mitgebrachten Gegenständen, Kleidung oder eigenen Materialien/Werkzeugen der Teilnehmer wird – außer bei Vorsatz oder grober Fahrlässigkeit des Veranstalters – keine Haftung übernommen. Das Tragen geeigneter Kleidung wird empfohlen.\n\n4. Gesundheitliche Voraussetzungen & Minderjährige\nDie Teilnehmer versichern, dass keine gesundheitlichen Bedenken gegen die Teilnahme bestehen. Bei minderjährigen Teilnehmern ist die schriftliche Einverständniserklärung eines Erziehungsberechtigten erforderlich.";
$cur_safety_notice = array_key_exists('course_safety_notice', $data['texts'] ?? []) ? (string)$data['texts']['course_safety_notice'] : $default_safety_notice;
$cur_safety_ack = !isset($data['settings']['course_safety_require_ack']) || !empty($data['settings']['course_safety_require_ack']);
?>
            <!-- Workshop Safety & Liability Notice -->
            <div class="card" style="padding: 2rem 2.5rem; margin-bottom: 2rem;">
                <h3 style="color: var(--primary); margin: 0 0 0.5rem 0; display:flex; align-items:center; gap:8px;">
                    <span class="material-icons">health_and_safety</span> Sicherheitshinweis &amp; Haftung bei Kursen / Workshops
                </h3>
                <p style="color: var(--text-secondary); font-size: 0.9rem; margin-bottom: 1.25rem; line-height: 1.5;">
                    Dieser allgemeine Hinweis wird im Kursbereich angezeigt. Leer lassen, um den Hinweis komplett auszublenden.
                </p>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                    <input type="hidden" name="action" value="update_course_safety">
                    <input type="hidden" name="target_tab" value="tab-courses">
                    <div class="form-group">
                        <label>Hinweistext für Kursteilnehmer</label>
                        <textarea name="course_safety_notice" class="form-control" rows="10" placeholder="Optionaler Sicherheits- und Haftungshinweis..."><?php echo htmlspecialchars($cur_safety_notice); ?></textarea>
                    </div>
                    <div class="form-group" style="margin-bottom: 1.25rem;">
                        <label style="display:inline-flex; align-items:center; gap:8px; cursor:pointer; font-size:0.92rem;">
                            <input type="checkbox" name="course_safety_require_ack" value="1" <?php echo $cur_safety_ack ? 'checked' : ''; ?> style="width:17px; height:17px; accent-color:var(--primary);">
                            Bestätigungs-Checkbox bei Kursanfragen / Reservierungen im Kontaktformular verpflichtend anzeigen
                        </label>
                    </div>
                    <button type="submit" class="btn btn-outline" style="display:inline-flex; align-items:center; gap:6px;">
                        <span class="material-icons" style="font-size:18px;">save</span> Sicherheitshinweis speichern
                    </button>
                </form>
            </div>

            <!-- Add new Course -->
            <div class="card" style="padding: 2.5rem; margin-bottom: 2.5rem;">
                <h2 style="color: var(--primary); margin-bottom: 1.5rem;"><?php echo __a('admin.courses.add_heading', 'Neuen Flechtkurs anlegen'); ?></h2>
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                    <input type="hidden" name="action" value="add_course">

                    <?php if (count($active_langs) > 1): ?>
                        <!-- Sprach-Tabs Neuer Kurs -->
                        <div style="margin-bottom: 1.25rem;">
                            <label style="font-weight:700; color:var(--text-primary); font-size:0.9rem; margin-bottom:0.5rem; display:block;"><?php echo __a('admin.courses.lang_content', 'Inhalte auf'); ?>:</label>
                            <div style="display:flex; gap:6px; border-bottom:1px solid var(--border-color); padding-bottom:4px;">
                                <?php foreach ($active_langs as $idx => $al): 
                                    $is_prim = ($al === $primary_lang);
                                    $lang_info = $all_languages[$al] ?? ['name' => strtoupper($al), 'flag' => '🌐'];
                                ?>
                                    <button type="button" 
                                            class="add_course-lang-tab-btn btn <?php echo $is_prim ? 'btn-primary' : 'btn-secondary'; ?>" 
                                            id="add_course-btn-tab-<?php echo $al; ?>"
                                            onclick="switchCourseLangTab('add_course', '<?php echo $al; ?>')"
                                            style="padding: 5px 12px; font-size: 0.85rem; display:flex; align-items:center; gap:6px;">
                                        <span><?php echo $lang_info['flag']; ?></span>
                                        <span><?php echo htmlspecialchars($lang_info['name']); ?><?php echo $is_prim ? ' ' . __a('admin.courses.primary_lang_suffix', '(Hauptsprache)') : ''; ?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Tab-Inhalt: Hauptsprache Neuer Kurs -->
                    <div id="add_course-lang-content-<?php echo $primary_lang; ?>" class="add_course-lang-content">
                        <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem;">
                            <div class="form-group">
                                <label><?php echo __a('admin.courses.field_title', 'Kurstitel:'); ?> * <span style="font-size:0.8rem; font-weight:normal; color:var(--text-secondary);">(<?php echo $all_languages[$primary_lang]['name'] ?? 'Hauptsprache'; ?>)</span></label>
                                <input type="text" name="title" class="form-control" placeholder="<?php echo htmlspecialchars(__a('admin.courses.placeholder_title', 'z. B. Weidenflechten für Einsteiger')); ?>" required>
                            </div>
                            <div class="form-group">
                                <label><?php echo __a('admin.courses.field_date', 'Datum:'); ?> *</label>
                                <input type="hidden" name="date_mode" id="add_course_date_mode" value="single">
                                <input type="hidden" name="start_date" id="add_course_start_date" value="">
                                <input type="hidden" name="end_date" id="add_course_end_date" value="">
                                <input type="hidden" name="display_month" id="add_course_display_month" value="">
                                <div style="display:flex; gap:6px; align-items:center;">
                                    <input type="text" name="date_string" id="add_course_date_string" class="form-control" placeholder="<?php echo htmlspecialchars(__a('admin.courses.placeholder_date', 'z. B. Samstag, 15. November 2026')); ?>" required style="margin-bottom:0; flex:1;">
                                    <button type="button" class="btn btn-outline" onclick="openCourseDateTimePicker('add_course')" title="Kalender öffnen" style="padding:8px 11px; flex-shrink:0; display:inline-flex; align-items:center; gap:4px;">
                                        <span class="material-icons" style="font-size:18px;">calendar_month</span>
                                    </button>
                                </div>
                            </div>
                            <div class="form-group">
                                <label><?php echo __a('admin.courses.field_time', 'Uhrzeit:'); ?> *</label>
                                <input type="hidden" name="time_start" id="add_course_time_start" value="10:00">
                                <input type="hidden" name="time_end" id="add_course_time_end" value="16:00">
                                <div style="display:flex; gap:6px; align-items:center;">
                                    <input type="text" name="time" id="add_course_time" class="form-control" placeholder="<?php echo htmlspecialchars(__a('admin.courses.placeholder_time', 'z. B. 10:00 – 16:00 Uhr')); ?>" value="10:00 – 16:00 Uhr" required style="margin-bottom:0; flex:1;">
                                    <button type="button" class="btn btn-outline" onclick="openCourseDateTimePicker('add_course', 'time')" title="Uhrzeit wählen" style="padding:8px 11px; flex-shrink:0; display:inline-flex; align-items:center; gap:4px;">
                                        <span class="material-icons" style="font-size:18px;">schedule</span>
                                    </button>
                                </div>
                            </div>
                            <div class="form-group">
                                <label><?php echo __a('admin.courses.field_location', 'Ort / Treffpunkt:'); ?> *</label>
                                <input type="text" name="location" class="form-control" placeholder="<?php echo htmlspecialchars(__a('admin.courses.placeholder_location', 'z. B. Flechtwerkstatt')); ?>" value="Atelier-Werkstatt, Musterstraße 12, 12345 Musterstadt" required>
                            </div>
                        </div>

                        <div class="form-group" style="margin-top: 1rem;">
                            <label><?php echo __a('admin.courses.field_desc', 'Beschreibung:'); ?> <span style="font-size:0.8rem; font-weight:normal; color:var(--text-secondary);">(<?php echo $all_languages[$primary_lang]['name'] ?? 'Hauptsprache'; ?>)</span></label>
                            <textarea name="description" class="form-control" rows="3" placeholder="<?php echo htmlspecialchars(__a('admin.courses.placeholder_desc', 'Kurze Übersicht was geflochten wird, Material etc.')); ?>"></textarea>
                        </div>
                    </div>

                    <?php foreach ($active_langs as $al): ?>
                        <?php if ($al === $primary_lang) continue; 
                            $lang_info = $all_languages[$al] ?? ['name' => strtoupper($al), 'flag' => '🌐'];
                        ?>
                        <div id="add_course-lang-content-<?php echo $al; ?>" class="add_course-lang-content" style="display:none;">
                            <div style="background: rgba(59, 130, 246, 0.05); border: 1px solid rgba(59, 130, 246, 0.2); border-radius: 8px; padding: 0.6rem 0.9rem; margin-bottom: 1rem; font-size: 0.85rem; color: var(--text-secondary);">
                                ℹ️ <?php echo __a('admin.courses.trans_info', 'Übersetzungen für aktivierte Sprachen:'); ?> <strong><?php echo $lang_info['flag'] . ' ' . htmlspecialchars($lang_info['name']); ?></strong>.
                            </div>
                            <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem;">
                                <div class="form-group">
                                    <label><?php echo __a('admin.courses.field_title_trans', 'Kurstitel ({lang}):', null, ['lang' => htmlspecialchars($lang_info['name'])]); ?></label>
                                    <input type="text" name="trans_<?php echo $al; ?>_title" class="form-control" placeholder="<?php echo htmlspecialchars(__a('admin.courses.field_title_trans', 'Kurstitel ({lang}):', null, ['lang' => htmlspecialchars($lang_info['name'])])); ?>">
                                </div>
                                <div class="form-group">
                                    <label><?php echo __a('admin.courses.field_date_trans', 'Datum ({lang}):', null, ['lang' => htmlspecialchars($lang_info['name'])]); ?></label>
                                    <input type="text" name="trans_<?php echo $al; ?>_date_string" class="form-control" placeholder="<?php echo htmlspecialchars(__a('admin.courses.field_date_trans', 'Datum ({lang}):', null, ['lang' => htmlspecialchars($lang_info['name'])])); ?>">
                                </div>
                                <div class="form-group">
                                    <label><?php echo __a('admin.courses.field_time_trans', 'Uhrzeit ({lang}):', null, ['lang' => htmlspecialchars($lang_info['name'])]); ?></label>
                                    <input type="text" name="trans_<?php echo $al; ?>_time" class="form-control" placeholder="<?php echo htmlspecialchars(__a('admin.courses.field_time_trans', 'Uhrzeit ({lang}):', null, ['lang' => htmlspecialchars($lang_info['name'])])); ?>">
                                </div>
                                <div class="form-group">
                                    <label><?php echo __a('admin.courses.field_location_trans', 'Ort ({lang}):', null, ['lang' => htmlspecialchars($lang_info['name'])]); ?></label>
                                    <input type="text" name="trans_<?php echo $al; ?>_location" class="form-control" placeholder="<?php echo htmlspecialchars(__a('admin.courses.field_location_trans', 'Ort ({lang}):', null, ['lang' => htmlspecialchars($lang_info['name'])])); ?>">
                                </div>
                            </div>

                            <div class="form-group" style="margin-top: 1rem;">
                                <label><?php echo __a('admin.courses.field_desc_trans', 'Beschreibung ({lang}):', null, ['lang' => htmlspecialchars($lang_info['name'])]); ?></label>
                                <textarea name="trans_<?php echo $al; ?>_description" class="form-control" rows="3" placeholder="<?php echo htmlspecialchars(__a('admin.courses.field_desc_trans', 'Beschreibung ({lang}):', null, ['lang' => htmlspecialchars($lang_info['name'])])); ?>"></textarea>
                            </div>
                        </div>
                    <?php endforeach; ?>

                    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1.5rem; margin-top: 1.5rem; margin-bottom: 1.5rem; background:rgba(0,0,0,0.02); border:1px solid var(--border-color); border-radius:12px; padding:1rem;">
                        <div class="form-group">
                            <label><?php echo __a('admin.courses.field_price', 'Preis (z. B. 85 €):'); ?></label>
                            <input type="text" name="price" class="form-control" placeholder="<?php echo htmlspecialchars(__a('admin.courses.placeholder_price', 'z. B. 85 € inkl. Material')); ?>" value="85 €">
                        </div>
                        <div class="form-group">
                            <label><?php echo __a('admin.courses.field_max', 'Max. Plätze:'); ?></label>
                            <input type="number" name="max_participants" class="form-control" value="8" min="1">
                        </div>
                        <div class="form-group">
                            <label><?php echo __a('admin.courses.field_booked', 'Bereits gebucht:'); ?></label>
                            <input type="number" name="current_participants" class="form-control" value="0" min="0">
                        </div>
                        <div class="form-group" style="display:flex; align-items:center; height:100%; padding-top:1.5rem;">
                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                                <input type="checkbox" name="available" checked style="width:18px; height:18px;">
                                <?php echo __a('admin.courses.active_checkbox', 'Kurs öffentlich auf der Website anzeigen'); ?>
                            </label>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom:1.25rem; padding:0.9rem 1rem; border:1px dashed var(--border-color); border-radius:12px; background:rgba(255,255,255,0.015);">
                        <label style="display:block; margin-bottom:0.5rem;">Optionales Kursbild (aus Mediathek)</label>
                        <input type="hidden" name="course_image" id="add-course-image-input" value="">
                        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                            <img id="add-course-image-preview" src="" alt="" style="display:none; width:64px; height:50px; object-fit:cover; border-radius:8px; border:1px solid var(--border-color); flex-shrink:0;">
                            <span id="add-course-image-label" style="font-size:0.85rem; color:var(--text-secondary);">Kein Bild gewählt</span>
                            <button type="button" class="btn btn-outline" style="padding:5px 12px; font-size:0.82rem; display:inline-flex; align-items:center; gap:5px;" onclick="openCourseMediaPicker('add-course-image')">
                                <span class="material-icons" style="font-size:16px;">perm_media</span> Aus Mediathek wählen
                            </button>
                            <button type="button" id="add-course-image-clear" class="btn btn-outline" style="display:none; padding:5px 10px; font-size:0.82rem; color:#ef4444; border-color:rgba(239,68,68,0.35);" onclick="clearCourseMedia('add-course-image')">
                                Entfernen
                            </button>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <span class="material-icons" style="font-size:18px; vertical-align:middle;">event_note</span> <?php echo __a('admin.courses.btn_create', 'Kurs anlegen'); ?>
                    </button>
                </form>
            </div>

            <!-- List, Edit & Delete Courses -->
            <div class="card" style="padding: 2.5rem;">
                <h2 style="color: var(--primary); margin-bottom: 1.5rem;"><?php echo __a('admin.courses.manage_heading', 'Bestehende Flechtkurse verwalten'); ?></h2>
                <?php if (empty($data['courses'])): ?>
                    <p style="color: var(--text-secondary);"><?php echo __a('admin.courses.empty', 'Noch keine Kurse eingetragen.'); ?></p>
                <?php else: ?>
                    <div style="display:flex; flex-direction:column; gap:1.75rem;">
                        <?php foreach ($data['courses'] as $idx => $c): ?>
                            <?php 
                                $cid = (int)$c['id'];
                                $course_link = $site_url . '?course=' . $c['id'];
                                $wa_raw = __a('admin.courses.whatsapp_share', 'Hallo! Schau dir diesen Flechtkurs an: {title} am {date}: {url}', null, ['title' => $c['title'], 'date' => $c['date_string'], 'url' => $course_link]);
                                $wa_text = urlencode($wa_raw);
                                $spots_left = max(0, (int)$c['max_participants'] - (int)$c['current_participants']);
                                $is_active = !empty($c['available']);
                                $is_bookable = $is_active && ($spots_left > 0);
                                $accent_color = $is_bookable ? '#10b981' : ($is_active ? '#f59e0b' : '#64748b');
                                $status_label = $is_bookable ? 'Buchbar' : ($is_active ? 'Ausgebucht' : 'Inaktiv');
                                $status_bg = $is_bookable ? 'rgba(16,185,129,0.14)' : ($is_active ? 'rgba(245,158,11,0.14)' : 'rgba(100,116,139,0.18)');
                                $card_bg = ($idx % 2 === 0) ? 'rgba(255,255,255,0.025)' : 'rgba(217,119,6,0.035)';
                                $c_img = trim($c['image'] ?? '');
                                $c_img_thumb = ($c_img !== '' && class_exists('MediaManager')) ? MediaManager::getThumbUrl($c_img, 'thumb') : $c_img;
                                $c_img_preview = $c_img_thumb !== '' ? ((strpos($c_img_thumb, 'http://') === 0 || strpos($c_img_thumb, 'https://') === 0) ? $c_img_thumb : '../' . ltrim($c_img_thumb, './')) : '';
                                $picker_prefix = 'edit-course-image-' . $cid;
                            ?>
                            <div style="background:<?php echo $card_bg; ?>; border:1px solid rgba(255,255,255,0.14); border-left:5px solid <?php echo $accent_color; ?>; padding:1.5rem; border-radius:16px; box-shadow:0 6px 20px rgba(0,0,0,0.12);">
                                <form method="POST" action="" style="margin-bottom:0;">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                    <input type="hidden" name="action" value="edit_course">
                                    <input type="hidden" name="id" value="<?php echo $c['id']; ?>">

                                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.25rem; padding-bottom:0.9rem; border-bottom:1px solid var(--border-color); flex-wrap:wrap; gap:10px;">
                                        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                                            <span style="background:var(--primary); color:#fff; font-weight:800; font-size:0.8rem; padding:3px 10px; border-radius:999px;">#<?php echo $idx + 1; ?></span>
                                            <strong style="color:var(--text-primary); font-size:1.1rem;"><?php echo htmlspecialchars($c['title']); ?></strong>
                                            <span style="font-size:0.84rem; color:var(--text-secondary);">· <?php echo htmlspecialchars($c['date_string']); ?></span>
                                            <?php if (count($active_langs) > 1): ?>
                                                <?php foreach ($active_langs as $al): ?>
                                                    <?php if ($al === $primary_lang) continue; ?>
                                                    <?php if (!empty($c['translations'][$al]['title']) || !empty($c['translations'][$al]['description'])): 
                                                        $li = $all_languages[$al] ?? ['flag' => '🌐'];
                                                    ?>
                                                        <span title="Übersetzung für <?php echo strtoupper($al); ?> gepflegt" style="font-size:0.75rem; background:rgba(16,185,129,0.12); color:var(--primary); border:1px solid rgba(16,185,129,0.25); padding:1px 6px; border-radius:4px; display:inline-flex; align-items:center; gap:2px;">
                                                            <?php echo $li['flag']; ?> <?php echo strtoupper($al); ?>
                                                        </span>
                                                    <?php endif; ?>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                        <span style="background:<?php echo $status_bg; ?>; color:<?php echo $accent_color; ?>; font-weight:700; font-size:0.78rem; padding:4px 10px; border-radius:999px; border:1px solid <?php echo $accent_color; ?>44;">
                                            <?php echo $status_label; ?> (<?php echo $spots_left; ?>/<?php echo (int)$c['max_participants']; ?> frei)
                                        </span>
                                    </div>

                                    <?php if (count($active_langs) > 1): ?>
                                        <!-- Sprach-Tabs für existierenden Kurs -->
                                        <div style="margin-bottom: 1rem;">
                                            <div style="display:flex; gap:6px; border-bottom:1px solid var(--border-color); padding-bottom:4px;">
                                                <?php foreach ($active_langs as $idx => $al): 
                                                    $is_prim = ($al === $primary_lang);
                                                    $lang_info = $all_languages[$al] ?? ['name' => strtoupper($al), 'flag' => '🌐'];
                                                ?>
                                                    <button type="button" 
                                                            class="edit_course_<?php echo $cid; ?>-lang-tab-btn btn <?php echo $is_prim ? 'btn-primary' : 'btn-secondary'; ?>" 
                                                            id="edit_course_<?php echo $cid; ?>-btn-tab-<?php echo $al; ?>"
                                                            onclick="switchCourseLangTab('edit_course_<?php echo $cid; ?>', '<?php echo $al; ?>')"
                                                            style="padding: 4px 10px; font-size: 0.8rem; display:flex; align-items:center; gap:5px;">
                                                        <span><?php echo $lang_info['flag']; ?></span>
                                                        <span><?php echo htmlspecialchars($lang_info['name']); ?><?php echo $is_prim ? ' ' . __a('admin.courses.primary_lang_suffix', '(Hauptsprache)') : ''; ?></span>
                                                    </button>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Tab-Inhalt: Hauptsprache existierender Kurs -->
                                    <div id="edit_course_<?php echo $cid; ?>-lang-content-<?php echo $primary_lang; ?>" class="edit_course_<?php echo $cid; ?>-lang-content">
                                        <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem; margin-bottom:1rem;">
                                            <div class="form-group">
                                                <label><?php echo __a('admin.courses.field_title', 'Kurstitel:'); ?> * <span style="font-size:0.8rem; font-weight:normal; color:var(--text-secondary);">(<?php echo $all_languages[$primary_lang]['name'] ?? 'Hauptsprache'; ?>)</span></label>
                                                <input type="text" name="title" class="form-control" value="<?php echo htmlspecialchars($c['title']); ?>" required>
                                            </div>
                                            <?php $dt_prefix = 'edit_course_' . $cid; ?>
                                            <div class="form-group">
                                                <label><?php echo __a('admin.courses.field_date', 'Datum:'); ?> *</label>
                                                <input type="hidden" name="date_mode" id="<?php echo $dt_prefix; ?>_date_mode" value="<?php echo htmlspecialchars($c['date_mode'] ?? 'single'); ?>">
                                                <input type="hidden" name="start_date" id="<?php echo $dt_prefix; ?>_start_date" value="<?php echo htmlspecialchars($c['start_date'] ?? ''); ?>">
                                                <input type="hidden" name="end_date" id="<?php echo $dt_prefix; ?>_end_date" value="<?php echo htmlspecialchars($c['end_date'] ?? ''); ?>">
                                                <input type="hidden" name="display_month" id="<?php echo $dt_prefix; ?>_display_month" value="<?php echo htmlspecialchars($c['display_month'] ?? ''); ?>">
                                                <div style="display:flex; gap:6px; align-items:center;">
                                                    <input type="text" name="date_string" id="<?php echo $dt_prefix; ?>_date_string" class="form-control" value="<?php echo htmlspecialchars($c['date_string']); ?>" required style="margin-bottom:0; flex:1;">
                                                    <button type="button" class="btn btn-outline" onclick="openCourseDateTimePicker('<?php echo $dt_prefix; ?>')" title="Kalender öffnen" style="padding:8px 11px; flex-shrink:0; display:inline-flex; align-items:center; gap:4px;">
                                                        <span class="material-icons" style="font-size:18px;">calendar_month</span>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label><?php echo __a('admin.courses.field_time', 'Uhrzeit:'); ?> *</label>
                                                <input type="hidden" name="time_start" id="<?php echo $dt_prefix; ?>_time_start" value="<?php echo htmlspecialchars($c['time_start'] ?? ''); ?>">
                                                <input type="hidden" name="time_end" id="<?php echo $dt_prefix; ?>_time_end" value="<?php echo htmlspecialchars($c['time_end'] ?? ''); ?>">
                                                <div style="display:flex; gap:6px; align-items:center;">
                                                    <input type="text" name="time" id="<?php echo $dt_prefix; ?>_time" class="form-control" value="<?php echo htmlspecialchars($c['time'] ?? '10:00 – 16:00 Uhr'); ?>" required style="margin-bottom:0; flex:1;">
                                                    <button type="button" class="btn btn-outline" onclick="openCourseDateTimePicker('<?php echo $dt_prefix; ?>', 'time')" title="Uhrzeit wählen" style="padding:8px 11px; flex-shrink:0; display:inline-flex; align-items:center; gap:4px;">
                                                        <span class="material-icons" style="font-size:18px;">schedule</span>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="form-group">
                                                <label><?php echo __a('admin.courses.field_location', 'Ort / Treffpunkt:'); ?> *</label>
                                                <input type="text" name="location" class="form-control" value="<?php echo htmlspecialchars($c['location'] ?? 'Atelier-Werkstatt, Musterstraße 12, 12345 Musterstadt'); ?>" required>
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <label><?php echo __a('admin.courses.field_desc', 'Beschreibung:'); ?> <span style="font-size:0.8rem; font-weight:normal; color:var(--text-secondary);">(<?php echo $all_languages[$primary_lang]['name'] ?? 'Hauptsprache'; ?>)</span></label>
                                            <textarea name="description" class="form-control" rows="2"><?php echo htmlspecialchars($c['description']); ?></textarea>
                                        </div>
                                    </div>

                                    <?php foreach ($active_langs as $al): ?>
                                        <?php if ($al === $primary_lang) continue; 
                                            $lang_info = $all_languages[$al] ?? ['name' => strtoupper($al), 'flag' => '🌐'];
                                            $tr_c = $c['translations'][$al] ?? [];
                                        ?>
                                        <div id="edit_course_<?php echo $cid; ?>-lang-content-<?php echo $al; ?>" class="edit_course_<?php echo $cid; ?>-lang-content" style="display:none;">
                                            <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.25rem; margin-bottom:1rem;">
                                                <div class="form-group">
                                                    <label><?php echo __a('admin.courses.field_title_trans', 'Kurstitel ({lang}):', null, ['lang' => htmlspecialchars($lang_info['name'])]); ?></label>
                                                    <input type="text" name="trans_<?php echo $al; ?>_title" class="form-control" value="<?php echo htmlspecialchars($tr_c['title'] ?? ''); ?>" placeholder="<?php echo htmlspecialchars(__a('admin.courses.field_title_trans', 'Kurstitel ({lang}):', null, ['lang' => htmlspecialchars($lang_info['name'])])); ?>">
                                                </div>
                                                <div class="form-group">
                                                    <label><?php echo __a('admin.courses.field_date_trans', 'Datum ({lang}):', null, ['lang' => htmlspecialchars($lang_info['name'])]); ?></label>
                                                    <input type="text" name="trans_<?php echo $al; ?>_date_string" class="form-control" value="<?php echo htmlspecialchars($tr_c['date_string'] ?? ''); ?>" placeholder="<?php echo htmlspecialchars(__a('admin.courses.field_date_trans', 'Datum ({lang}):', null, ['lang' => htmlspecialchars($lang_info['name'])])); ?>">
                                                </div>
                                                <div class="form-group">
                                                    <label><?php echo __a('admin.courses.field_time_trans', 'Uhrzeit ({lang}):', null, ['lang' => htmlspecialchars($lang_info['name'])]); ?></label>
                                                    <input type="text" name="trans_<?php echo $al; ?>_time" class="form-control" value="<?php echo htmlspecialchars($tr_c['time'] ?? ''); ?>" placeholder="<?php echo htmlspecialchars(__a('admin.courses.field_time_trans', 'Uhrzeit ({lang}):', null, ['lang' => htmlspecialchars($lang_info['name'])])); ?>">
                                                </div>
                                                <div class="form-group">
                                                    <label><?php echo __a('admin.courses.field_location_trans', 'Ort ({lang}):', null, ['lang' => htmlspecialchars($lang_info['name'])]); ?></label>
                                                    <input type="text" name="trans_<?php echo $al; ?>_location" class="form-control" value="<?php echo htmlspecialchars($tr_c['location'] ?? ''); ?>" placeholder="<?php echo htmlspecialchars(__a('admin.courses.field_location_trans', 'Ort ({lang}):', null, ['lang' => htmlspecialchars($lang_info['name'])])); ?>">
                                                </div>
                                            </div>

                                            <div class="form-group">
                                                <label><?php echo __a('admin.courses.field_desc_trans', 'Beschreibung ({lang}):', null, ['lang' => htmlspecialchars($lang_info['name'])]); ?></label>
                                                <textarea name="trans_<?php echo $al; ?>_description" class="form-control" rows="2" placeholder="<?php echo htmlspecialchars(__a('admin.courses.field_desc_trans', 'Beschreibung ({lang}):', null, ['lang' => htmlspecialchars($lang_info['name'])])); ?>"><?php echo htmlspecialchars($tr_c['description'] ?? ''); ?></textarea>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>

                                    <div class="grid" style="grid-template-columns: repeat(auto-fit, minmax(130px, 1fr)); gap: 1.25rem; margin-top:1rem; margin-bottom:1rem;">
                                        <div class="form-group">
                                            <label><?php echo __a('admin.courses.field_price', 'Preis (z. B. 85 €):'); ?></label>
                                            <input type="text" name="price" class="form-control" value="<?php echo htmlspecialchars($c['price']); ?>">
                                        </div>
                                        <div class="form-group">
                                            <label><?php echo __a('admin.courses.field_max', 'Max. Plätze:'); ?></label>
                                            <input type="number" name="max_participants" class="form-control" value="<?php echo (int)$c['max_participants']; ?>" min="1">
                                        </div>
                                        <div class="form-group">
                                            <label><?php echo __a('admin.courses.field_booked', 'Bereits gebucht:'); ?></label>
                                            <input type="number" name="current_participants" class="form-control" value="<?php echo (int)$c['current_participants']; ?>" min="0">
                                        </div>
                                        <div class="form-group" style="display:flex; align-items:center; height:100%; padding-top:1.5rem;">
                                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                                                <input type="checkbox" name="available" <?php echo $c['available'] ? 'checked' : ''; ?> style="width:16px; height:16px;">
                                                <?php echo __a('admin.courses.active_checkbox', 'Kurs öffentlich auf der Website anzeigen'); ?>
                                            </label>
                                        </div>
                                    </div>

                                    <div class="form-group" style="margin-bottom:1rem; padding:0.85rem 1rem; border:1px dashed var(--border-color); border-radius:12px; background:rgba(255,255,255,0.015);">
                                        <label style="display:block; margin-bottom:0.45rem;">Optionales Kursbild (aus Mediathek)</label>
                                        <input type="hidden" name="course_image" id="<?php echo $picker_prefix; ?>-input" value="<?php echo htmlspecialchars($c_img); ?>">
                                        <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                                            <img id="<?php echo $picker_prefix; ?>-preview" src="<?php echo htmlspecialchars($c_img_preview); ?>" alt="" style="<?php echo $c_img !== '' ? 'display:block;' : 'display:none;'; ?> width:64px; height:50px; object-fit:cover; border-radius:8px; border:1px solid var(--border-color); flex-shrink:0;">
                                            <span id="<?php echo $picker_prefix; ?>-label" style="font-size:0.84rem; color:var(--text-secondary);"><?php echo $c_img !== '' ? htmlspecialchars(basename($c_img)) : 'Kein Bild gewählt'; ?></span>
                                            <button type="button" class="btn btn-outline" style="padding:5px 12px; font-size:0.82rem; display:inline-flex; align-items:center; gap:5px;" onclick="openCourseMediaPicker('<?php echo $picker_prefix; ?>')">
                                                <span class="material-icons" style="font-size:16px;">perm_media</span> Aus Mediathek wählen
                                            </button>
                                            <button type="button" id="<?php echo $picker_prefix; ?>-clear" class="btn btn-outline" style="<?php echo $c_img !== '' ? 'display:inline-flex;' : 'display:none;'; ?> padding:5px 10px; font-size:0.82rem; color:#ef4444; border-color:rgba(239,68,68,0.35);" onclick="clearCourseMedia('<?php echo $picker_prefix; ?>')">
                                                Entfernen
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Einladungslink Box -->
                                    <div class="invite-box">
                                        <div style="display:flex; align-items:center; gap:6px; font-weight:600; font-size:0.85rem; color:var(--primary);">
                                            <span class="material-icons" style="font-size:18px;">link</span> <?php echo __a('admin.courses.invite_label', 'Einladungslink teilen:'); ?>
                                        </div>
                                        <input type="text" readonly class="invite-link-input" id="link-<?php echo $c['id']; ?>" value="<?php echo htmlspecialchars($course_link); ?>">
                                        <div style="display:flex; gap:6px;">
                                            <button type="button" class="btn btn-outline" style="padding:4px 10px; font-size:0.8rem;" onclick="copyLink('<?php echo htmlspecialchars($course_link); ?>')">
                                                <span class="material-icons" style="font-size:14px; vertical-align:middle;">content_copy</span> <?php echo __a('admin.courses.btn_copy', 'Kopieren'); ?>
                                            </button>
                                            <a href="https://api.whatsapp.com/send?text=<?php echo $wa_text; ?>" target="_blank" class="btn btn-primary" style="padding:4px 10px; font-size:0.8rem; background:#25D366; border-color:#25D366; color:#fff;" title="<?php echo htmlspecialchars(__a('admin.courses.btn_whatsapp', 'WhatsApp')); ?>">
                                                <span class="material-icons" style="font-size:14px; vertical-align:middle;">share</span> <?php echo __a('admin.courses.btn_whatsapp', 'WhatsApp'); ?>
                                            </a>
                                        </div>
                                    </div>

                                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:1rem; margin-top:1.5rem; border-top:1px solid var(--border-color); padding-top:1rem;">
                                        <span style="font-size:0.85rem; color:var(--text-secondary);">
                                             <?php echo __a('admin.courses.available_seats', '{free} von {max} Plätzen frei', null, ['free' => '<strong>' . max(0, $c['max_participants'] - $c['current_participants']) . '</strong>', 'max' => $c['max_participants']]); ?>
                                        </span>
                                        <div style="display:flex; gap:10px;">
                                            <button type="submit" class="btn btn-outline" style="padding:6px 12px; font-size:0.85rem;">
                                                <span class="material-icons" style="font-size:14px; vertical-align:middle;">save</span> <?php echo __a('admin.courses.btn_save', 'Speichern'); ?>
                                            </button>
                                            <button type="button" class="btn btn-danger" style="padding:6px 12px; font-size:0.85rem;" onclick="deleteCourse(<?php echo $c['id']; ?>)">
                                                <span class="material-icons" style="font-size:14px; vertical-align:middle;">delete</span> <?php echo __a('admin.courses.btn_delete', 'Löschen'); ?>
                                            </button>
                                        </div>
                                    </div>
                                </form>

                                <!-- Hidden Delete form for course -->
                                <form id="delete-form-<?php echo $c['id']; ?>" method="POST" action="" style="display:none;">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
                                    <input type="hidden" name="action" value="delete_course">
                                    <input type="hidden" name="id" value="<?php echo $c['id']; ?>">
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>


        <!-- MODAL: MEDIATHEK-AUSWAHL FÜR KURSBILD -->
        <div id="modal-course-media-picker" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.75); z-index:3400; align-items:center; justify-content:center; backdrop-filter:blur(5px);" onclick="if(event.target===this) closeCourseMediaPicker();">
            <div style="background:var(--bg-card, #1e293b); border:1px solid var(--border-color); border-radius:16px; max-width:900px; width:calc(100% - 2rem); max-height:86vh; display:flex; flex-direction:column; overflow:hidden;">
                <div style="padding:1rem 1.5rem; border-bottom:1px solid var(--border-color); display:flex; justify-content:space-between; align-items:center;">
                    <h3 style="margin:0; color:var(--primary); display:flex; align-items:center; gap:8px;">
                        <span class="material-icons">perm_media</span> Kursbild aus Mediathek auswählen
                    </h3>
                    <button type="button" class="btn btn-outline" onclick="closeCourseMediaPicker()" style="padding:4px 10px;">
                        <span class="material-icons" style="font-size:16px;">close</span>
                    </button>
                </div>
                <div style="padding:1rem 1.5rem; border-bottom:1px solid var(--border-color); display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
                    <input type="text" id="course-picker-search-input" class="form-control" placeholder="Bilder in Mediathek suchen..." style="flex:1; min-width:200px; margin:0;" oninput="renderCourseMediaPicker(this.value)">
                    <button type="button" class="btn btn-primary" onclick="document.getElementById('course-picker-upload-input').click()" style="display:inline-flex; align-items:center; gap:6px;">
                        <span class="material-icons" style="font-size:18px;">cloud_upload</span> Neu hochladen
                    </button>
                    <input type="file" id="course-picker-upload-input" multiple accept="image/*" style="display:none;" onchange="uploadFromCoursePicker(this.files)">
                </div>
                <div id="course-picker-grid" style="flex:1; min-height:0; padding:1.25rem 1.5rem 2.25rem 1.5rem; overflow-y:auto; display:grid; grid-template-columns:repeat(auto-fill, minmax(150px, 1fr)); grid-auto-rows:max-content; align-content:start; gap:12px;"></div>
            </div>
        </div>

        <script>
        let COURSE_PICKER_PREFIX = null;
        let COURSE_PICKER_MEDIA_ITEMS = [];
        function escapeCourseHtml(str) {
            return (str || '').replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
        }
        function openCourseMediaPicker(prefix) {
            COURSE_PICKER_PREFIX = prefix;
            const modal = document.getElementById('modal-course-media-picker');
            if (modal) {
                if (modal.parentElement !== document.body) {
                    document.body.appendChild(modal);
                }
                modal.style.zIndex = '9999';
                modal.style.display = 'flex';
            }
            fetch('index.php?action=get_media&filter=images&sort=date_desc')
                .then(r => r.json())
                .then(res => {
                    if (res.success) {
                        COURSE_PICKER_MEDIA_ITEMS = res.items || [];
                        renderCourseMediaPicker(document.getElementById('course-picker-search-input').value);
                    }
                });
        }
        function closeCourseMediaPicker() {
            document.getElementById('modal-course-media-picker').style.display = 'none';
        }
        function renderCourseMediaPicker(searchVal) {
            const grid = document.getElementById('course-picker-grid');
            const q = (searchVal || '').trim().toLowerCase();
            const imgs = (COURSE_PICKER_MEDIA_ITEMS || []).filter(m => (m.type === 'image' || m.type === 'vector') && (!q || m.filename.toLowerCase().includes(q) || (m.alt && m.alt.toLowerCase().includes(q))));
            grid.innerHTML = '';
            if (!imgs.length) {
                grid.innerHTML = '<div style="grid-column:1/-1; text-align:center; padding:2rem; color:var(--text-secondary);">Keine Bilder in der Mediathek gefunden.</div>';
                return;
            }
            imgs.forEach(m => {
                const thumbRel = (m.variants && (m.variants.thumb_webp || m.variants.thumb)) ? (m.variants.thumb_webp || m.variants.thumb) : m.rel_url;
                const hoverRel = (m.variants && (m.variants.medium_webp || m.variants.medium)) ? (m.variants.medium_webp || m.variants.medium) : thumbRel;
                const card = document.createElement('div');
                card.style.cssText = 'border:1px solid var(--border-color); border-radius:10px; overflow:hidden; cursor:pointer; background:rgba(255,255,255,0.02);';
                card.onmouseenter = (e) => { if (typeof showMediaHoverPreview === 'function') showMediaHoverPreview(e, '../' + hoverRel, m.filename, '../' + thumbRel); };
                card.onmousemove = (e) => { if (typeof moveMediaHoverPreview === 'function') moveMediaHoverPreview(e); };
                card.onmouseleave = () => { if (typeof hideMediaHoverPreview === 'function') hideMediaHoverPreview(); };
                card.onclick = () => {
                    if (typeof hideMediaHoverPreview === 'function') hideMediaHoverPreview();
                    selectCourseMediaItem(m.web_url, thumbRel, m.filename);
                    closeCourseMediaPicker();
                };
                card.innerHTML = `
                    <div style="height:110px; background:#0f172a; overflow:hidden;">
                        <img src="../${thumbRel}" loading="lazy" decoding="async" style="width:100%; height:100%; object-fit:cover;">
                    </div>
                    <div style="padding:6px 8px; font-size:0.75rem; font-weight:600; word-break:break-all; color:var(--text-primary);">${escapeCourseHtml(m.filename)}</div>
                `;
                grid.appendChild(card);
            });
        }
        function selectCourseMediaItem(webUrl, relUrl, filename) {
            if (!COURSE_PICKER_PREFIX) return;
            const inp = document.getElementById(COURSE_PICKER_PREFIX + '-input');
            const prev = document.getElementById(COURSE_PICKER_PREFIX + '-preview');
            const lbl = document.getElementById(COURSE_PICKER_PREFIX + '-label');
            const clr = document.getElementById(COURSE_PICKER_PREFIX + '-clear');
            if (inp) inp.value = webUrl;
            if (prev) { prev.src = '../' + relUrl; prev.style.display = 'block'; }
            if (lbl) lbl.textContent = filename;
            if (clr) clr.style.display = 'inline-flex';
            if (COURSE_PICKER_PREFIX === 'design-logo-image') {
                ['light', 'dark'].forEach(mode => {
                    const imgEl = document.getElementById('preview-logo-img-' + mode);
                    if (imgEl) imgEl.src = '../' + relUrl;
                });
            }
        }
        function clearCourseMedia(prefix) {
            const inp = document.getElementById(prefix + '-input');
            const prev = document.getElementById(prefix + '-preview');
            const lbl = document.getElementById(prefix + '-label');
            const clr = document.getElementById(prefix + '-clear');
            if (inp) inp.value = '';
            if (prev) { prev.src = ''; prev.style.display = 'none'; }
            if (lbl) lbl.textContent = 'Kein Bild gewählt';
            if (clr) clr.style.display = 'none';
        }
        async function uploadFromCoursePicker(files) {
            if (!files || !files.length) return;
            const prepared = (typeof resizeImageBeforeUpload === 'function') ? await resizeImageBeforeUpload(files[0]) : files[0];
            const fd = new FormData();
            fd.append('action', 'upload_media');
            fd.append('csrf_token', <?php echo json_encode($csrf_token); ?>);
            fd.append('files[]', prepared);
            fetch('index.php', { method: 'POST', body: fd })
                .then(r => r.json())
                .then(res => {
                    if (res.success && res.uploaded && res.uploaded.length) {
                        const first = res.uploaded[0];
                        selectCourseMediaItem(first.web_url, first.rel_url, first.filename);
                        closeCourseMediaPicker();
                    } else {
                        alert('Upload-Fehler: ' + (res.errors ? res.errors.join('\n') : (res.message || 'Fehler')));
                    }
                })
                .catch(err => alert('Upload fehlgeschlagen: ' + err));
        }
        function switchCourseLangTab(context, lang) {
            document.querySelectorAll('.' + context + '-lang-content').forEach(el => el.style.display = 'none');
            const target = document.getElementById(context + '-lang-content-' + lang);
            if (target) target.style.display = 'block';

            document.querySelectorAll('.' + context + '-lang-tab-btn').forEach(btn => {
                btn.classList.remove('btn-primary');
                btn.classList.add('btn-secondary');
            });
            const activeBtn = document.getElementById(context + '-btn-tab-' + lang);
            if (activeBtn) {
                activeBtn.classList.remove('btn-secondary');
                activeBtn.classList.add('btn-primary');
            }
        }

        // ─── Kurs-Kalender & Uhrzeit-Picker ───
        let CDT_PREFIX = null;
        let CDT_MODE = 'single';
        let CDT_VIEW_YEAR = new Date().getFullYear();
        let CDT_VIEW_MONTH = new Date().getMonth();
        let CDT_START = '';
        let CDT_END = '';
        let CDT_ORIG_DATE_STRING = '';
        const CDT_MONTHS = ['Januar','Februar','März','April','Mai','Juni','Juli','August','September','Oktober','November','Dezember'];
        const CDT_DAYS = ['Sonntag','Montag','Dienstag','Mittwoch','Donnerstag','Freitag','Samstag'];

        function cdtPad(n) { return String(n).padStart(2, '0'); }
        function cdtIso(y, m, d) { return `${y}-${cdtPad(m + 1)}-${cdtPad(d)}`; }
        function cdtParseIso(s) {
            const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec((s || '').trim());
            if (!m) return null;
            return new Date(Number(m[1]), Number(m[2]) - 1, Number(m[3]));
        }
        function cdtTryParseGermanDate(str) {
            const m = /(\d{1,2})\.\s*([A-Za-zäöüÄÖÜ]+)\s+(\d{4})/.exec(str || '');
            if (!m) return '';
            const mIdx = CDT_MONTHS.findIndex(name => name.toLowerCase() === m[2].toLowerCase());
            if (mIdx < 0) return '';
            return cdtIso(Number(m[3]), mIdx, Number(m[1]));
        }

        function openCourseDateTimePicker(prefix, focusSection) {
            CDT_PREFIX = prefix;
            const modal = document.getElementById('modal-course-datetime-picker');
            if (!modal) return;
            const modeEl = document.getElementById(prefix + '_date_mode');
            const startEl = document.getElementById(prefix + '_start_date');
            const endEl = document.getElementById(prefix + '_end_date');
            const monEl = document.getElementById(prefix + '_display_month');
            const dateStrEl = document.getElementById(prefix + '_date_string');
            const tsEl = document.getElementById(prefix + '_time_start');
            const teEl = document.getElementById(prefix + '_time_end');
            const timeStrEl = document.getElementById(prefix + '_time');

            CDT_MODE = (modeEl && modeEl.value) ? modeEl.value : 'single';
            CDT_ORIG_DATE_STRING = (dateStrEl && dateStrEl.value) ? dateStrEl.value : '';
            CDT_START = (startEl && startEl.value) ? startEl.value : cdtTryParseGermanDate(CDT_ORIG_DATE_STRING);
            CDT_END = (endEl && endEl.value) ? endEl.value : '';

            const ref = cdtParseIso(CDT_START) || (monEl && /^\d{4}-\d{2}$/.test(monEl.value) ? new Date(Number(monEl.value.slice(0, 4)), Number(monEl.value.slice(5, 7)) - 1, 1) : new Date());
            CDT_VIEW_YEAR = ref.getFullYear();
            CDT_VIEW_MONTH = ref.getMonth();

            let ts = (tsEl && tsEl.value) ? tsEl.value : '';
            let te = (teEl && teEl.value) ? teEl.value : '';
            if ((!ts || !te) && timeStrEl && timeStrEl.value) {
                const tm = timeStrEl.value.match(/(\d{1,2}:\d{2})\s*[–\-]\s*(\d{1,2}:\d{2})/);
                if (tm) {
                    ts = tm[1].padStart(5, '0');
                    te = tm[2].padStart(5, '0');
                }
            }
            document.getElementById('cdt-time-start').value = ts || '10:00';
            document.getElementById('cdt-time-end').value = te || '16:00';

            cdtPopulateMonthYear();
            setCourseDateMode(CDT_MODE);
            modal.style.display = 'flex';
            if (focusSection === 'time') {
                setTimeout(() => document.getElementById('cdt-time-start').focus(), 40);
            }
        }

        function closeCourseDateTimePicker() {
            const modal = document.getElementById('modal-course-datetime-picker');
            if (modal) modal.style.display = 'none';
        }

        function cdtPopulateMonthYear() {
            const mSel = document.getElementById('cdt-month-select');
            const ySel = document.getElementById('cdt-year-select');
            if (mSel && !mSel.options.length) {
                CDT_MONTHS.forEach((name, idx) => {
                    const opt = document.createElement('option');
                    opt.value = String(idx);
                    opt.textContent = name;
                    mSel.appendChild(opt);
                });
            }
            if (ySel && !ySel.options.length) {
                const baseY = new Date().getFullYear();
                for (let y = baseY - 1; y <= baseY + 6; y++) {
                    const opt = document.createElement('option');
                    opt.value = String(y);
                    opt.textContent = String(y);
                    ySel.appendChild(opt);
                }
            }
            if (mSel) mSel.value = String(CDT_VIEW_MONTH);
            if (ySel) ySel.value = String(CDT_VIEW_YEAR);
        }

        function setCourseDateMode(mode) {
            CDT_MODE = mode;
            ['single', 'range', 'month'].forEach(m => {
                const b = document.getElementById('cdt-mode-' + m);
                if (b) {
                    b.classList.toggle('btn-primary', m === mode);
                    b.classList.toggle('btn-outline', m !== mode);
                }
            });
            const calWrap = document.getElementById('cdt-calendar-grid-wrap');
            const monHint = document.getElementById('cdt-month-only-hint');
            if (calWrap) calWrap.style.display = (mode === 'month') ? 'none' : 'block';
            if (monHint) monHint.style.display = (mode === 'month') ? 'block' : 'none';
            if (mode === 'single' && CDT_START) CDT_END = '';
            renderCourseCalendar();
        }

        function cdtShiftMonth(delta) {
            CDT_VIEW_MONTH += delta;
            if (CDT_VIEW_MONTH < 0) { CDT_VIEW_MONTH = 11; CDT_VIEW_YEAR--; }
            if (CDT_VIEW_MONTH > 11) { CDT_VIEW_MONTH = 0; CDT_VIEW_YEAR++; }
            cdtPopulateMonthYear();
            renderCourseCalendar();
        }

        function cdtSelectMonthYear() {
            const mSel = document.getElementById('cdt-month-select');
            const ySel = document.getElementById('cdt-year-select');
            if (mSel) CDT_VIEW_MONTH = Number(mSel.value);
            if (ySel) CDT_VIEW_YEAR = Number(ySel.value);
            renderCourseCalendar();
        }

        function cdtSetTimePreset(startVal, endVal) {
            document.getElementById('cdt-time-start').value = startVal;
            document.getElementById('cdt-time-end').value = endVal;
            cdtUpdatePreview();
        }

        function renderCourseCalendar() {
            const grid = document.getElementById('cdt-days-grid');
            if (!grid) return;
            grid.innerHTML = '';
            const first = new Date(CDT_VIEW_YEAR, CDT_VIEW_MONTH, 1);
            const startOffset = (first.getDay() + 6) % 7;
            const daysInMonth = new Date(CDT_VIEW_YEAR, CDT_VIEW_MONTH + 1, 0).getDate();

            for (let i = 0; i < startOffset; i++) {
                const empty = document.createElement('div');
                grid.appendChild(empty);
            }
            for (let d = 1; d <= daysInMonth; d++) {
                const iso = cdtIso(CDT_VIEW_YEAR, CDT_VIEW_MONTH, d);
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.textContent = String(d);
                const isStart = CDT_START === iso;
                const isEnd = CDT_END === iso;
                const inRange = (CDT_MODE === 'range' && CDT_START && CDT_END && iso > CDT_START && iso < CDT_END);
                btn.style.cssText = 'padding:7px 4px; border-radius:8px; border:1px solid var(--border-color); cursor:pointer; font-size:0.86rem; font-weight:600; transition:all 0.12s;';
                if (isStart || isEnd) {
                    btn.style.background = 'var(--primary)';
                    btn.style.color = '#ffffff';
                    btn.style.borderColor = 'var(--primary)';
                } else if (inRange) {
                    btn.style.background = 'rgba(46,98,72,0.18)';
                    btn.style.color = 'var(--text-primary)';
                } else {
                    btn.style.background = 'transparent';
                    btn.style.color = 'var(--text-primary)';
                }
                btn.onclick = () => {
                    if (CDT_MODE === 'single') {
                        CDT_START = iso;
                        CDT_END = '';
                    } else {
                        if (!CDT_START || (CDT_START && CDT_END)) {
                            CDT_START = iso;
                            CDT_END = '';
                        } else if (iso < CDT_START) {
                            CDT_END = CDT_START;
                            CDT_START = iso;
                        } else if (iso === CDT_START) {
                            CDT_END = '';
                        } else {
                            CDT_END = iso;
                        }
                    }
                    renderCourseCalendar();
                };
                grid.appendChild(btn);
            }
            cdtUpdatePreview();
        }

        function cdtFormatDateLabel() {
            if (CDT_MODE === 'month') {
                return `${CDT_MONTHS[CDT_VIEW_MONTH]} ${CDT_VIEW_YEAR}`;
            }
            const s = cdtParseIso(CDT_START);
            if (!s) return '';
            if (CDT_MODE === 'single' || !CDT_END || CDT_END === CDT_START) {
                return `${CDT_DAYS[s.getDay()]}, ${s.getDate()}. ${CDT_MONTHS[s.getMonth()]} ${s.getFullYear()}`;
            }
            const e = cdtParseIso(CDT_END);
            if (!e) return '';
            if (s.getFullYear() === e.getFullYear() && s.getMonth() === e.getMonth()) {
                return `${s.getDate()}. – ${e.getDate()}. ${CDT_MONTHS[s.getMonth()]} ${s.getFullYear()}`;
            }
            if (s.getFullYear() === e.getFullYear()) {
                return `${s.getDate()}. ${CDT_MONTHS[s.getMonth()]} – ${e.getDate()}. ${CDT_MONTHS[e.getMonth()]} ${s.getFullYear()}`;
            }
            return `${s.getDate()}. ${CDT_MONTHS[s.getMonth()]} ${s.getFullYear()} – ${e.getDate()}. ${CDT_MONTHS[e.getMonth()]} ${e.getFullYear()}`;
        }

        function cdtUpdatePreview() {
            const prev = document.getElementById('cdt-preview-text');
            if (!prev) return;
            const dLabel = cdtFormatDateLabel() || 'Noch kein Datum gewählt';
            const ts = document.getElementById('cdt-time-start')?.value || '10:00';
            const te = document.getElementById('cdt-time-end')?.value || '16:00';
            const tLabel = `${ts} – ${te} Uhr`;
            prev.textContent = `${dLabel} · ${tLabel}`;
        }

        function applyCourseDateTimePicker() {
            if (!CDT_PREFIX) return;
            const dLabel = cdtFormatDateLabel() || CDT_ORIG_DATE_STRING;
            if (!dLabel) {
                alert('Bitte wähle zuerst ein Datum im Kalender aus.');
                return;
            }
            const ts = document.getElementById('cdt-time-start').value || '10:00';
            const te = document.getElementById('cdt-time-end').value || '16:00';
            const tLabel = `${ts} – ${te} Uhr`;

            const setVal = (suffix, val) => {
                const el = document.getElementById(CDT_PREFIX + suffix);
                if (el) el.value = val;
            };
            setVal('_date_mode', CDT_MODE);
            setVal('_start_date', CDT_MODE === 'month' ? '' : CDT_START);
            setVal('_end_date', CDT_MODE === 'range' ? CDT_END : '');
            setVal('_display_month', CDT_MODE === 'month' ? `${CDT_VIEW_YEAR}-${cdtPad(CDT_VIEW_MONTH + 1)}` : '');
            setVal('_date_string', dLabel);
            setVal('_time_start', ts);
            setVal('_time_end', te);
            setVal('_time', tLabel);
            closeCourseDateTimePicker();
        }

        // ─── Inline-Bild in Textfelder (Über mich, Freitext, Seiten, Blog) einfügen ───
        let INLINE_IMG_TARGET_ID = '';
        function openInlineImageInserter(targetId) {
            INLINE_IMG_TARGET_ID = targetId || '';
            const modal = document.getElementById('modal-inline-image-inserter');
            if (!modal) return;
            clearCourseMedia('inline-md-image');
            const altEl = document.getElementById('inline-md-image-alt');
            if (altEl) altEl.value = '';
            modal.style.display = 'flex';
        }
        function closeInlineImageInserter() {
            const modal = document.getElementById('modal-inline-image-inserter');
            if (modal) modal.style.display = 'none';
        }
        function insertInlineImageShortcode() {
            const src = (document.getElementById('inline-md-image-input')?.value || '').trim();
            if (!src) {
                alert('Bitte wähle zuerst ein Bild aus der Mediathek aus.');
                return;
            }
            const align = document.getElementById('inline-md-image-align')?.value || 'left';
            const size = document.getElementById('inline-md-image-size')?.value || 'medium';
            const alt = (document.getElementById('inline-md-image-alt')?.value || '').replace(/"/g, "'").trim();
            const tag = `[img src="${src}" align="${align}" size="${size}" alt="${alt}"]`;

            const ta = INLINE_IMG_TARGET_ID ? document.getElementById(INLINE_IMG_TARGET_ID) : document.activeElement;
            if (ta && typeof ta.value === 'string') {
                const start = ta.selectionStart ?? ta.value.length;
                const end = ta.selectionEnd ?? ta.value.length;
                ta.value = ta.value.slice(0, start) + tag + '\n' + ta.value.slice(end);
                ta.focus();
                ta.selectionStart = ta.selectionEnd = start + tag.length + 1;
            }
            closeInlineImageInserter();
        }
        </script>

        <!-- MODAL: INLINE-BILD AUS MEDIATHEK IN TEXT EINFÜGEN -->
        <div id="modal-inline-image-inserter" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.72); z-index:3360; align-items:center; justify-content:center; padding:1rem; backdrop-filter:blur(5px);" onclick="if(event.target===this) closeInlineImageInserter();">
            <div style="background:var(--bg-card, #1e293b); border:1px solid var(--border-color); border-radius:16px; max-width:480px; width:100%; overflow:hidden; box-shadow:0 24px 60px rgba(0,0,0,0.4);">
                <div style="padding:1rem 1.25rem; border-bottom:1px solid var(--border-color); display:flex; justify-content:space-between; align-items:center;">
                    <h3 style="margin:0; font-size:1.05rem; color:var(--primary); display:flex; align-items:center; gap:8px;">
                        <span class="material-icons">add_photo_alternate</span> Bild an Cursor-Position einfügen
                    </h3>
                    <button type="button" class="btn btn-outline" onclick="closeInlineImageInserter()" style="padding:4px 8px;">
                        <span class="material-icons" style="font-size:16px;">close</span>
                    </button>
                </div>
                <div style="padding:1.25rem; display:flex; flex-direction:column; gap:1rem;">
                    <div style="padding:0.85rem; border:1px dashed var(--border-color); border-radius:10px;">
                        <input type="hidden" id="inline-md-image-input" value="">
                        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                            <img id="inline-md-image-preview" src="" alt="" style="display:none; width:56px; height:44px; object-fit:cover; border-radius:6px; border:1px solid var(--border-color);">
                            <span id="inline-md-image-label" style="font-size:0.84rem; color:var(--text-secondary);">Kein Bild gewählt</span>
                            <button type="button" class="btn btn-outline" style="padding:5px 10px; font-size:0.82rem; display:inline-flex; align-items:center; gap:5px;" onclick="openCourseMediaPicker('inline-md-image')">
                                <span class="material-icons" style="font-size:16px;">perm_media</span> Aus Mediathek wählen
                            </button>
                            <button type="button" id="inline-md-image-clear" class="btn btn-outline" style="display:none; padding:4px 8px; font-size:0.78rem; color:#ef4444;" onclick="clearCourseMedia('inline-md-image')">
                                Entfernen
                            </button>
                        </div>
                    </div>
                    <div class="grid" style="grid-template-columns:1fr 1fr; gap:0.85rem;">
                        <div>
                            <label style="font-size:0.82rem; font-weight:700; display:block; margin-bottom:4px;">Ausrichtung:</label>
                            <select id="inline-md-image-align" class="form-control" style="margin:0;">
                                <option value="left">Links (Flow-Text)</option>
                                <option value="right">Rechts (Flow-Text)</option>
                                <option value="center">Zentriert</option>
                                <option value="full">Volle Breite</option>
                            </select>
                        </div>
                        <div>
                            <label style="font-size:0.82rem; font-weight:700; display:block; margin-bottom:4px;">Größe:</label>
                            <select id="inline-md-image-size" class="form-control" style="margin:0;">
                                <option value="small">Klein (220 px)</option>
                                <option value="medium" selected>Mittel (320 px)</option>
                                <option value="large">Groß (420 px)</option>
                            </select>
                        </div>
                    </div>
                    <div>
                        <label style="font-size:0.82rem; font-weight:700; display:block; margin-bottom:4px;">Bildbeschreibung / Alt-Text (optional):</label>
                        <input type="text" id="inline-md-image-alt" class="form-control" placeholder="z. B. Weidenkorb beim Flechten" style="margin:0;">
                    </div>
                </div>
                <div style="padding:0.9rem 1.25rem; border-top:1px solid var(--border-color); display:flex; justify-content:flex-end; gap:8px;">
                    <button type="button" class="btn btn-outline" onclick="closeInlineImageInserter()">Abbrechen</button>
                    <button type="button" class="btn btn-primary" onclick="insertInlineImageShortcode()">
                        <span class="material-icons" style="font-size:17px;">check</span> Einfügen
                    </button>
                </div>
            </div>
        </div>

        <!-- MODAL: KURS KALENDER & UHRZEITAUSWAHL -->
        <div id="modal-course-datetime-picker" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.72); z-index:3450; align-items:center; justify-content:center; backdrop-filter:blur(5px);" onclick="if(event.target===this) closeCourseDateTimePicker();">
            <div style="background:var(--bg-card, #1e293b); border:1px solid var(--border-color); border-radius:16px; max-width:460px; width:calc(100% - 2rem); overflow:hidden; box-shadow:0 24px 60px rgba(0,0,0,0.35);">
                <div style="padding:1rem 1.25rem; border-bottom:1px solid var(--border-color); display:flex; justify-content:space-between; align-items:center;">
                    <h3 style="margin:0; font-size:1.05rem; color:var(--primary); display:flex; align-items:center; gap:8px;">
                        <span class="material-icons">calendar_month</span> Termin &amp; Uhrzeit wählen
                    </h3>
                    <button type="button" class="btn btn-outline" onclick="closeCourseDateTimePicker()" style="padding:4px 8px;">
                        <span class="material-icons" style="font-size:16px;">close</span>
                    </button>
                </div>
                <div style="padding:1.25rem;">
                    <div style="display:flex; gap:6px; margin-bottom:1rem; flex-wrap:wrap;">
                        <button type="button" id="cdt-mode-single" class="btn btn-primary" onclick="setCourseDateMode('single')" style="flex:1; padding:6px 10px; font-size:0.82rem;">Einzelner Tag</button>
                        <button type="button" id="cdt-mode-range" class="btn btn-outline" onclick="setCourseDateMode('range')" style="flex:1; padding:6px 10px; font-size:0.82rem;">Tag A bis Tag B</button>
                        <button type="button" id="cdt-mode-month" class="btn btn-outline" onclick="setCourseDateMode('month')" style="flex:1; padding:6px 10px; font-size:0.82rem;">Nur Monat</button>
                    </div>

                    <div style="display:flex; align-items:center; justify-content:space-between; gap:8px; margin-bottom:0.85rem;">
                        <button type="button" class="btn btn-outline" onclick="cdtShiftMonth(-1)" style="padding:5px 9px;"><span class="material-icons" style="font-size:17px;">chevron_left</span></button>
                        <div style="display:flex; gap:6px; flex:1; justify-content:center;">
                            <select id="cdt-month-select" class="form-control" onchange="cdtSelectMonthYear()" style="margin:0; padding:6px 8px; font-size:0.88rem; width:auto;"></select>
                            <select id="cdt-year-select" class="form-control" onchange="cdtSelectMonthYear()" style="margin:0; padding:6px 8px; font-size:0.88rem; width:auto;"></select>
                        </div>
                        <button type="button" class="btn btn-outline" onclick="cdtShiftMonth(1)" style="padding:5px 9px;"><span class="material-icons" style="font-size:17px;">chevron_right</span></button>
                    </div>

                    <div id="cdt-calendar-grid-wrap">
                        <div style="display:grid; grid-template-columns:repeat(7,1fr); gap:4px; text-align:center; font-size:0.74rem; font-weight:700; color:var(--text-secondary); margin-bottom:4px;">
                            <div>Mo</div><div>Di</div><div>Mi</div><div>Do</div><div>Fr</div><div>Sa</div><div>So</div>
                        </div>
                        <div id="cdt-days-grid" style="display:grid; grid-template-columns:repeat(7,1fr); gap:4px;"></div>
                    </div>

                    <div id="cdt-month-only-hint" style="display:none; padding:1rem; border-radius:10px; background:rgba(46,98,72,0.08); border:1px dashed var(--primary); text-align:center; font-size:0.88rem; color:var(--text-primary);">
                        Im Kurs wird nur der ausgewählte Monat angezeigt (z. B. <strong>März 2027</strong>).
                    </div>

                    <div style="margin-top:1.1rem; padding-top:1rem; border-top:1px solid var(--border-color);">
                        <label style="display:block; font-size:0.82rem; font-weight:700; margin-bottom:6px; color:var(--text-secondary);">Uhrzeit (Von – Bis):</label>
                        <div style="display:flex; align-items:center; gap:8px; margin-bottom:8px;">
                            <input type="time" id="cdt-time-start" class="form-control" value="10:00" onchange="cdtUpdatePreview()" style="margin:0; flex:1;">
                            <span style="color:var(--text-secondary); font-weight:700;">–</span>
                            <input type="time" id="cdt-time-end" class="form-control" value="16:00" onchange="cdtUpdatePreview()" style="margin:0; flex:1;">
                        </div>
                        <div style="display:flex; gap:6px; flex-wrap:wrap;">
                            <button type="button" class="btn btn-outline" onclick="cdtSetTimePreset('10:00','16:00')" style="padding:3px 8px; font-size:0.75rem;">10:00–16:00</button>
                            <button type="button" class="btn btn-outline" onclick="cdtSetTimePreset('14:00','18:00')" style="padding:3px 8px; font-size:0.75rem;">14:00–18:00</button>
                            <button type="button" class="btn btn-outline" onclick="cdtSetTimePreset('09:00','17:00')" style="padding:3px 8px; font-size:0.75rem;">09:00–17:00</button>
                        </div>
                    </div>

                    <div id="cdt-preview-text" style="margin-top:0.9rem; padding:8px 10px; border-radius:8px; background:rgba(255,255,255,0.04); border:1px solid var(--border-color); font-size:0.84rem; font-weight:600; color:var(--primary); text-align:center;"></div>
                </div>
                <div style="padding:0.9rem 1.25rem; border-top:1px solid var(--border-color); display:flex; justify-content:flex-end; gap:8px;">
                    <button type="button" class="btn btn-outline" onclick="closeCourseDateTimePicker()">Abbrechen</button>
                    <button type="button" class="btn btn-primary" onclick="applyCourseDateTimePicker()">
                        <span class="material-icons" style="font-size:17px;">check</span> Übernehmen
                    </button>
                </div>
            </div>
        </div>
