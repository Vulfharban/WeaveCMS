<?php
/**
 * Inhalts-, Seiten-, Blog-, Galerie-, Kurs-, FAQ-, Team-, Download- und Preis-Aktionen für AdminController.
 */
trait AdminContentTrait {

    /**
     * Aktualisiert die Textinhalte aller Frontend-Sektionen (Hauptsprache oder Übersetzungen).
     */
    protected static function handleTexts(string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        $primary_lang = LanguageManager::getPrimaryLanguage($data);
        $active_langs = LanguageManager::getActiveLanguages($data);
        $supported = LanguageManager::getSupportedLanguages();
        $target_lang = trim($_POST['target_lang'] ?? $primary_lang);

        $text_keys = [
            'hero_title', 'hero_subtitle', 'about_title', 'about_text',
            'about_image', 'about_image_align', 'about_image_size',
            'custom_text_title', 'custom_text_body',
            'gallery_title', 'gallery_subtitle', 'courses_title', 'courses_subtitle',
            'past_courses_title', 'past_courses_subtitle', 'blog_title', 'blog_subtitle',
            'faq_title', 'faq_subtitle', 'team_title', 'team_subtitle',
            'downloads_title', 'downloads_subtitle', 'pricing_title', 'pricing_subtitle',
            'contact_intro_text'
        ];

        $has_multi_trans = false;

        // 1. Hauptsprache aktualisieren
        if (!isset($data['texts']) || !is_array($data['texts'])) {
            $data['texts'] = [];
        }
        if ($target_lang === $primary_lang || empty($_POST['target_lang'])) {
            foreach ($text_keys as $k) {
                if (isset($_POST[$k])) {
                    $val = trim((string)$_POST[$k]);
                    if ($k === 'about_image' && strpos($val, '..') !== false) {
                        $val = '';
                    }
                    $data['texts'][$k] = $val;
                }
            }
        }

        // 2. Übersetzungen aller weiteren aktiven Sprachen verarbeiten (trans_{lang}_{key})
        if (!isset($data['texts_i18n']) || !is_array($data['texts_i18n'])) {
            $data['texts_i18n'] = [];
        }

        foreach ($active_langs as $al) {
            if ($al === $primary_lang) {
                continue;
            }
            if (!isset($data['texts_i18n'][$al]) || !is_array($data['texts_i18n'][$al])) {
                $data['texts_i18n'][$al] = [];
            }
            foreach ($text_keys as $k) {
                $trans_key = 'trans_' . $al . '_' . $k;
                if (isset($_POST[$trans_key])) {
                    $has_multi_trans = true;
                    $val = trim((string)$_POST[$trans_key]);
                    if ($val === '') {
                        unset($data['texts_i18n'][$al][$k]);
                    } else {
                        $data['texts_i18n'][$al][$k] = $val;
                    }
                }
            }
            if (empty($data['texts_i18n'][$al])) {
                unset($data['texts_i18n'][$al]);
            }
        }

        // 3. Fallback für ältere POST-Requests mit gezieltem target_lang
        if (!$has_multi_trans && !empty($_POST['target_lang']) && $_POST['target_lang'] !== $primary_lang) {
            $tLang = trim((string)$_POST['target_lang']);
            if (isset($supported[$tLang])) {
                if (!isset($data['texts_i18n'][$tLang]) || !is_array($data['texts_i18n'][$tLang])) {
                    $data['texts_i18n'][$tLang] = [];
                }
                foreach ($text_keys as $k) {
                    if (isset($_POST[$k])) {
                        $val = trim((string)$_POST[$k]);
                        if ($val === '') {
                            unset($data['texts_i18n'][$tLang][$k]);
                        } else {
                            $data['texts_i18n'][$tLang][$k] = $val;
                        }
                    }
                }
            }
        }

        if (save_data($dataFile, $data)) {
            $success_msg = __a('admin.msg.texts_saved', 'Inhaltstexte und Sprachübersetzungen erfolgreich gespeichert!');
        } else {
            $error_msg = __a('admin.msg.texts_save_error', 'Fehler beim Speichern der Texte.');
        }
    }

    /**
     * Aktualisiert Impressum, Kontaktdaten und DSGVO-Datenschutzerklärung.
     */
    protected static function handleImpressum(string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        $data['texts']['contact_name'] = $_POST['contact_name'] ?? '';
        $data['texts']['contact_street'] = $_POST['contact_street'] ?? '';
        $data['texts']['contact_city'] = $_POST['contact_city'] ?? '';
        $data['texts']['contact_phone'] = $_POST['contact_phone'] ?? '';
        $data['texts']['contact_email'] = $_POST['contact_email'] ?? '';
        $data['texts']['contact_instagram'] = $_POST['contact_instagram'] ?? '';
        $data['texts']['impressum_supervisory'] = $_POST['impressum_supervisory'] ?? '';
        $data['texts']['impressum_vat_id'] = $_POST['impressum_vat_id'] ?? '';
        $data['texts']['impressum_disclaimer'] = $_POST['impressum_disclaimer'] ?? '';
        $data['texts']['contact_mail_greeting'] = trim($_POST['contact_mail_greeting'] ?? 'Hallo Maxima,');
        $data['texts']['course_request_template'] = trim($_POST['course_request_template'] ?? '');

        $privacy_text = trim($_POST['privacy_policy_text'] ?? '');
        $data['settings']['privacy_policy_text'] = $privacy_text;
        $data['texts']['privacy_policy_text'] = $privacy_text;

        $cookieMode = trim((string)($_POST['cookie_banner_mode'] ?? 'auto'));
        if (!in_array($cookieMode, CookieConsentManager::VALID_MODES, true)) {
            $cookieMode = 'auto';
        }
        $data['settings']['cookie_banner_mode'] = $cookieMode;
        $data['settings']['cookie_banner_text'] = trim((string)($_POST['cookie_banner_text'] ?? ''));

        if (save_data($dataFile, $data)) {
            $success_msg = __a('admin.msg.impressum_saved', 'Impressum, Kontaktdaten &amp; Datenschutzerklärung erfolgreich gespeichert!');
        } else {
            $error_msg = __a('admin.msg.impressum_save_error', 'Fehler beim Speichern des Impressums.');
        }
    }

    /**
     * Verarbeitet Galerie-Operationen (Hinzufügen, Löschen, Sortieren).
     */
    protected static function handleGalleryAction(string $action, string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        if ($action === 'add_gallery') {
            $title = $_POST['title'] ?? '';
            $description = $_POST['description'] ?? '';
            $category = $_POST['category'] ?? '';
            $selected_media_url = trim($_POST['selected_media_url'] ?? '');
            $image_path = '';
            if (!empty($_FILES['gallery_image']['name'])) {
                $image_path = ImageUploader::upload('gallery_image', $data);
            } elseif ($selected_media_url !== '') {
                $clean_rel = '/' . ltrim(str_replace('\\', '/', $selected_media_url), '/');
                if (strpos($clean_rel, '..') === false && is_file(self::rootPath() . $clean_rel)) {
                    $image_path = $clean_rel;
                }
            }

            if (empty($title)) {
                $error_msg = __a('admin.msg.gallery_title_required', 'Bitte gib einen Titel für das Galerie-Element an.');
            } elseif (empty($image_path)) {
                $error_msg = __a('admin.msg.image_upload_error', 'Fehler beim Upload des Bildes (nur JPG, PNG, WebP und GIF erlaubt).');
            } else {
                $next_id = 1;
                $next_sort = 1;
                foreach ($data['gallery'] as $item) {
                    if ($item['id'] >= $next_id) $next_id = $item['id'] + 1;
                    if (($item['sort_order'] ?? 0) >= $next_sort) $next_sort = ($item['sort_order'] ?? 0) + 1;
                }

                // Mehrsprachige Übersetzungen (title, description) sammeln
                $active_langs = LanguageManager::getActiveLanguages($data);
                $primary_lang = LanguageManager::getPrimaryLanguage($data);
                $translations = [];
                foreach ($active_langs as $al) {
                    if ($al === $primary_lang) continue;
                    $t_title = trim($_POST['trans_' . $al . '_title'] ?? '');
                    $t_desc = trim($_POST['trans_' . $al . '_description'] ?? '');
                    if ($t_title !== '' || $t_desc !== '') {
                        $translations[$al] = [
                            'title' => $t_title,
                            'description' => $t_desc
                        ];
                    }
                }

                $data['gallery'][] = [
                    'id' => $next_id,
                    'title' => $title,
                    'description' => $description,
                    'image' => $image_path,
                    'category' => $category ?: 'Sonstiges',
                    'sort_order' => $next_sort,
                    'translations' => $translations
                ];

                if (save_data($dataFile, $data)) {
                    $success_msg = __a('admin.msg.gallery_added', 'Galerie-Element erfolgreich hinzugefügt!');
                } else {
                    $error_msg = __a('admin.msg.gallery_save_error', 'Fehler beim Speichern der Galerie-Daten.');
                }
            }
        } elseif ($action === 'edit_gallery') {
            $id = (int)($_POST['id'] ?? 0);
            $found_idx = -1;
            foreach ($data['gallery'] as $idx => $item) {
                if ((int)($item['id'] ?? 0) === $id) {
                    $found_idx = $idx;
                    break;
                }
            }
            if ($found_idx === -1) {
                $error_msg = __a('admin.msg.gallery_not_found', 'Galerie-Element nicht gefunden.');
                return;
            }

            $title = trim($_POST['title'] ?? '');
            if (empty($title)) {
                $error_msg = __a('admin.msg.gallery_title_required', 'Bitte gib einen Titel für das Galerie-Element an.');
                return;
            }

            if (!empty($_FILES['gallery_image']['name'])) {
                $image_path = ImageUploader::upload('gallery_image', $data);
                if ($image_path) {
                    $data['gallery'][$found_idx]['image'] = $image_path;
                }
            } elseif (!empty($_POST['selected_media_url'])) {
                $clean_rel = '/' . ltrim(str_replace('\\', '/', trim((string)$_POST['selected_media_url'])), '/');
                if (strpos($clean_rel, '..') === false && is_file(self::rootPath() . $clean_rel)) {
                    $data['gallery'][$found_idx]['image'] = $clean_rel;
                }
            }

            $data['gallery'][$found_idx]['title'] = $title;
            $data['gallery'][$found_idx]['description'] = trim($_POST['description'] ?? '');
            $data['gallery'][$found_idx]['category'] = trim($_POST['category'] ?? 'Sonstiges');

            // Mehrsprachige Übersetzungen sammeln
            $active_langs = LanguageManager::getActiveLanguages($data);
            $primary_lang = LanguageManager::getPrimaryLanguage($data);
            $translations = $data['gallery'][$found_idx]['translations'] ?? [];
            foreach ($active_langs as $al) {
                if ($al === $primary_lang) continue;
                $t_title = trim($_POST['trans_' . $al . '_title'] ?? '');
                $t_desc = trim($_POST['trans_' . $al . '_description'] ?? '');
                if ($t_title !== '' || $t_desc !== '') {
                    $translations[$al] = [
                        'title' => $t_title,
                        'description' => $t_desc
                    ];
                } else {
                    unset($translations[$al]);
                }
            }
            $data['gallery'][$found_idx]['translations'] = $translations;

            if (save_data($dataFile, $data)) {
                $success_msg = __a('admin.msg.gallery_updated', 'Galerie-Element erfolgreich aktualisiert!');
            } else {
                $error_msg = __a('admin.msg.gallery_save_error', 'Fehler beim Speichern der Galerie-Daten.');
            }
        } elseif ($action === 'delete_gallery') {
            $id = (int)($_POST['id'] ?? 0);
            $found = false;
            foreach ($data['gallery'] as $idx => $item) {
                if ($item['id'] === $id) {
                    $upload_cfg = ImageUploader::getConfig($data);
                    $rel_prefix = $upload_cfg['rel'] . '/';
                    if (!empty($item['image']) && strpos($item['image'], $rel_prefix) === 0) {
                        $filepath = self::rootPath() . '/' . ltrim($item['image'], '/\\');
                        if (file_exists($filepath)) {
                            @unlink($filepath);
                        }
                    }
                    unset($data['gallery'][$idx]);
                    $found = true;
                    break;
                }
            }

            if ($found) {
                $data['gallery'] = array_values($data['gallery']);
                usort($data['gallery'], function ($a, $b) {
                    return ((int)($a['sort_order'] ?? 0)) <=> ((int)($b['sort_order'] ?? 0));
                });
                foreach ($data['gallery'] as $pos => &$gItem) {
                    $gItem['sort_order'] = $pos + 1;
                }
                unset($gItem);
                save_data($dataFile, $data);
                $success_msg = __a('admin.msg.gallery_deleted', 'Galerie-Element erfolgreich gelöscht!');
            } else {
                $error_msg = __a('admin.msg.gallery_not_found', 'Galerie-Element nicht gefunden.');
            }
        } elseif ($action === 'reorder_gallery') {
            $orders = $_POST['order'] ?? [];
            $indexed = [];
            foreach (array_values($data['gallery']) as $origIdx => $item) {
                $iid = $item['id'] ?? null;
                $oldSort = (int)($item['sort_order'] ?? ($origIdx + 1));
                $newSort = ($iid !== null && isset($orders[$iid])) ? max(0, (int)$orders[$iid]) : $oldSort;
                // Bei doppelter Zielnummer: nach oben verschobene Elemente landen VOR, nach unten verschobene NACH dem unveränderten Element
                $tieBias = ($newSort < $oldSort) ? -1 : (($newSort > $oldSort) ? 1 : 0);
                $indexed[] = [
                    'item'     => $item,
                    'new_sort' => $newSort,
                    'tie_bias' => $tieBias,
                    'orig_idx' => $origIdx,
                ];
            }

            usort($indexed, function ($a, $b) {
                return ($a['new_sort'] <=> $b['new_sort'])
                    ?: ($a['tie_bias'] <=> $b['tie_bias'])
                    ?: ($a['orig_idx'] <=> $b['orig_idx']);
            });

            // Lückenlose, eindeutige Sortiernummern 1..N vergeben (verhindert doppelte Nummern dauerhaft)
            $normalized = [];
            foreach ($indexed as $pos => $entry) {
                $entry['item']['sort_order'] = $pos + 1;
                $normalized[] = $entry['item'];
            }
            $data['gallery'] = $normalized;

            if (save_data($dataFile, $data)) {
                $success_msg = __a('admin.msg.gallery_order_updated', 'Galerie-Reihenfolge erfolgreich aktualisiert!');
            } else {
                $error_msg = __a('admin.msg.order_save_error', 'Fehler beim Speichern der Reihenfolge.');
            }
        } elseif ($action === 'delete_demo_gallery') {
            $demoFiles = [
                'korb_fahrrad.png', 'korb_kaminholz.png', 'korb_klassik.png',
                'deko_kugeln.png', 'deko_windlicht.png', 'deko_rankhilfe.png',
                'sichtschutz_flechtzaun.png', 'sichtschutz_modern.png', 'sichtschutz_lebendzaun.png',
                'default_wicker1.png', 'default_wicker2.png'
            ];
            $removed = 0;
            if (!empty($data['gallery']) && is_array($data['gallery'])) {
                $kept = [];
                foreach ($data['gallery'] as $item) {
                    $img = (string)($item['image'] ?? '');
                    $base = basename(str_replace('\\', '/', $img));
                    $is_upload = (strpos($img, '/images/uploads/') !== false || strpos($img, 'images/uploads/') !== false);
                    if (!$is_upload && in_array($base, $demoFiles, true)) {
                        $removed++;
                        continue;
                    }
                    $kept[] = $item;
                }
                $data['gallery'] = array_values($kept);
            }
            if (!empty($data['past_courses']) && is_array($data['past_courses'])) {
                $keptPast = [];
                foreach ($data['past_courses'] as $pImg) {
                    $base = basename(str_replace('\\', '/', (string)$pImg));
                    $is_upload = (strpos((string)$pImg, '/images/uploads/') !== false || strpos((string)$pImg, 'images/uploads/') !== false);
                    if (!$is_upload && in_array($base, $demoFiles, true)) {
                        $removed++;
                        continue;
                    }
                    $keptPast[] = $pImg;
                }
                $data['past_courses'] = array_values($keptPast);
            }
            if ($removed > 0) {
                if (save_data($dataFile, $data)) {
                    $success_msg = sprintf('%d Demo-/Testbild(er) erfolgreich entfernt!', $removed);
                } else {
                    $error_msg = __a('admin.msg.gallery_save_error', 'Fehler beim Speichern der Galerie-Daten.');
                }
            } else {
                $success_msg = 'Keine Demo-/Testbilder mehr vorhanden.';
            }
        }
    }

    /**
     * Verarbeitet Flechtkurse (Hinzufügen, Bearbeiten, Löschen).
     */
    protected static function handleCourseAction(string $action, string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        if ($action === 'update_course_safety') {
            $data['texts']['course_safety_notice'] = trim((string)($_POST['course_safety_notice'] ?? ''));
            $data['settings']['course_safety_require_ack'] = !empty($_POST['course_safety_require_ack']);
            if (save_data($dataFile, $data)) {
                $success_msg = __a('admin.msg.course_safety_saved', 'Sicherheitshinweis & Teilnahmebedingungen gespeichert!');
            } else {
                $error_msg = __a('admin.msg.course_save_error', 'Fehler beim Speichern des Kurses.');
            }
            return;
        }
        if ($action === 'add_course') {
            $title = $_POST['title'] ?? '';
            $date_string = $_POST['date_string'] ?? '';
            $time = $_POST['time'] ?? '10:00 - 16:00 Uhr';
            $date_mode = in_array($_POST['date_mode'] ?? 'single', ['single', 'range', 'month'], true) ? $_POST['date_mode'] : 'single';
            $start_date = trim((string)($_POST['start_date'] ?? ''));
            $end_date = trim((string)($_POST['end_date'] ?? ''));
            $display_month = trim((string)($_POST['display_month'] ?? ''));
            $time_start = trim((string)($_POST['time_start'] ?? ''));
            $time_end = trim((string)($_POST['time_end'] ?? ''));
            $location = $_POST['location'] ?? 'Atelier-Werkstatt, Musterstraße 12, 12345 Musterstadt';
            $description = $_POST['description'] ?? '';
            $price = $_POST['price'] ?? '85 €';
            $max_participants = (int)($_POST['max_participants'] ?? 10);
            $current_participants = (int)($_POST['current_participants'] ?? 0);
            $available = isset($_POST['available']);

            if (empty($title) || empty($date_string)) {
                $error_msg = __a('admin.msg.course_fields_required', 'Bitte gib mindestens einen Kurstitel und ein Datum an.');
            } else {
                $next_id = 1;
                foreach ($data['courses'] as $c) {
                    if ($c['id'] >= $next_id) $next_id = $c['id'] + 1;
                }

                $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $title));
                $invite_token = 'kurs-' . $next_id . '-' . trim($slug, '-');

                // Mehrsprachige Übersetzungen (title, description, date_string, time, location) sammeln
                $active_langs = LanguageManager::getActiveLanguages($data);
                $primary_lang = LanguageManager::getPrimaryLanguage($data);
                $translations = [];
                foreach ($active_langs as $al) {
                    if ($al === $primary_lang) continue;
                    $t_title = trim($_POST['trans_' . $al . '_title'] ?? '');
                    $t_desc = trim($_POST['trans_' . $al . '_description'] ?? '');
                    $t_date = trim($_POST['trans_' . $al . '_date_string'] ?? '');
                    $t_time = trim($_POST['trans_' . $al . '_time'] ?? '');
                    $t_loc = trim($_POST['trans_' . $al . '_location'] ?? '');
                    if ($t_title !== '' || $t_desc !== '' || $t_date !== '' || $t_time !== '' || $t_loc !== '') {
                        $translations[$al] = [
                            'title' => $t_title,
                            'description' => $t_desc,
                            'date_string' => $t_date,
                            'time' => $t_time,
                            'location' => $t_loc
                        ];
                    }
                }

                $course_image = trim($_POST['course_image'] ?? '');
                if (strpos($course_image, '..') !== false) {
                    $course_image = '';
                }

                $data['courses'][] = [
                    'id' => $next_id,
                    'title' => $title,
                    'date_string' => $date_string,
                    'date_mode' => $date_mode,
                    'start_date' => $start_date,
                    'end_date' => $end_date,
                    'display_month' => $display_month,
                    'time' => $time,
                    'time_start' => $time_start,
                    'time_end' => $time_end,
                    'location' => $location,
                    'description' => $description,
                    'price' => $price,
                    'max_participants' => $max_participants,
                    'current_participants' => $current_participants,
                    'available' => $available,
                    'invite_token' => $invite_token,
                    'image' => $course_image,
                    'translations' => $translations
                ];

                if (save_data($dataFile, $data)) {
                    $success_msg = __a('admin.msg.course_created', 'Flechtkurs erfolgreich angelegt und Einladungslink generiert!');
                } else {
                    $error_msg = __a('admin.msg.course_save_error', 'Fehler beim Speichern des Kurses.');
                }
            }
        } elseif ($action === 'edit_course') {
            $id = (int)($_POST['id'] ?? 0);
            $found = false;
            foreach ($data['courses'] as &$c) {
                if ($c['id'] === $id) {
                    $c['title'] = $_POST['title'] ?? '';
                    $c['date_string'] = $_POST['date_string'] ?? '';
                    $c['date_mode'] = in_array($_POST['date_mode'] ?? 'single', ['single', 'range', 'month'], true) ? $_POST['date_mode'] : 'single';
                    $c['start_date'] = trim((string)($_POST['start_date'] ?? ''));
                    $c['end_date'] = trim((string)($_POST['end_date'] ?? ''));
                    $c['display_month'] = trim((string)($_POST['display_month'] ?? ''));
                    $c['time'] = $_POST['time'] ?? '10:00 - 16:00 Uhr';
                    $c['time_start'] = trim((string)($_POST['time_start'] ?? ''));
                    $c['time_end'] = trim((string)($_POST['time_end'] ?? ''));
                    $c['location'] = $_POST['location'] ?? 'Atelier-Werkstatt, Musterstraße 12, 12345 Musterstadt';
                    $c['description'] = $_POST['description'] ?? '';
                    $c['price'] = $_POST['price'] ?? '';
                    $c['max_participants'] = (int)($_POST['max_participants'] ?? 10);
                    $c['current_participants'] = (int)($_POST['current_participants'] ?? 0);
                    $c['available'] = isset($_POST['available']);
                    $course_image = trim($_POST['course_image'] ?? '');
                    if (strpos($course_image, '..') === false) {
                        $c['image'] = $course_image;
                    }
                    if (empty($c['invite_token'])) {
                        $slug = strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $c['title']));
                        $c['invite_token'] = 'kurs-' . $id . '-' . trim($slug, '-');
                    }

                    // Mehrsprachige Übersetzungen sammeln
                    $active_langs = LanguageManager::getActiveLanguages($data);
                    $primary_lang = LanguageManager::getPrimaryLanguage($data);
                    $translations = $c['translations'] ?? [];
                    foreach ($active_langs as $al) {
                        if ($al === $primary_lang) continue;
                        $t_title = trim($_POST['trans_' . $al . '_title'] ?? '');
                        $t_desc = trim($_POST['trans_' . $al . '_description'] ?? '');
                        $t_date = trim($_POST['trans_' . $al . '_date_string'] ?? '');
                        $t_time = trim($_POST['trans_' . $al . '_time'] ?? '');
                        $t_loc = trim($_POST['trans_' . $al . '_location'] ?? '');
                        if ($t_title !== '' || $t_desc !== '' || $t_date !== '' || $t_time !== '' || $t_loc !== '') {
                            $translations[$al] = [
                                'title' => $t_title,
                                'description' => $t_desc,
                                'date_string' => $t_date,
                                'time' => $t_time,
                                'location' => $t_loc
                            ];
                        } else {
                            unset($translations[$al]);
                        }
                    }
                    $c['translations'] = $translations;

                    $found = true;
                    break;
                }
            }

            if ($found && save_data($dataFile, $data)) {
                $success_msg = __a('admin.msg.course_updated', 'Flechtkurs erfolgreich aktualisiert!');
            } else {
                $error_msg = __a('admin.msg.course_update_error', 'Fehler beim Aktualisieren des Kurses.');
            }
        } elseif ($action === 'delete_course') {
            $id = (int)($_POST['id'] ?? 0);
            $found = false;
            foreach ($data['courses'] as $idx => $c) {
                if ($c['id'] === $id) {
                    unset($data['courses'][$idx]);
                    $found = true;
                    break;
                }
            }

            if ($found) {
                $data['courses'] = array_values($data['courses']);
                save_data($dataFile, $data);
                $success_msg = __a('admin.msg.course_deleted', 'Flechtkurs erfolgreich gelöscht!');
            } else {
                $error_msg = __a('admin.msg.course_not_found', 'Flechtkurs nicht gefunden.');
            }
        }
    }

    /**
     * Verarbeitet Impressionen vergangener Workshops (Foto-Upload und Löschung).
     */
    protected static function handlePastCourseAction(string $action, string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        $items = GalleryHelper::normalizeItems($data['past_courses'] ?? []);

        if ($action === 'add_past_course_image') {
            $past_media_url = trim($_POST['past_media_url'] ?? '');
            $title = trim((string)($_POST['title'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));
            $image_path = '';
            if ($past_media_url !== '' && strpos($past_media_url, '..') === false && (strpos($past_media_url, '/images/') === 0 || strpos($past_media_url, 'images/') === 0)) {
                $image_path = '/' . ltrim($past_media_url, '/');
            } elseif (!empty($_FILES['past_image']['name'])) {
                $image_path = ImageUploader::upload('past_image', $data);
            }
            if (!empty($image_path)) {
                $nextId = 1;
                $maxOrder = 0;
                foreach ($items as $it) {
                    if ((int)$it['id'] >= $nextId) $nextId = (int)$it['id'] + 1;
                    if ((int)$it['sort_order'] > $maxOrder) $maxOrder = (int)$it['sort_order'];
                }
                $items[] = [
                    'id' => $nextId,
                    'title' => $title,
                    'description' => $description,
                    'image' => $image_path,
                    'category' => '',
                    'sort_order' => $maxOrder + 1,
                    'translations' => []
                ];
                $data['past_courses'] = $items;
                if (save_data($dataFile, $data)) {
                    $success_msg = __a('admin.msg.past_course_img_uploaded', 'Bild vergangener Kurse erfolgreich hinzugefügt!');
                } else {
                    $error_msg = __a('admin.msg.past_course_save_error', 'Fehler beim Speichern der Kursbilder.');
                }
            } else {
                $error_msg = __a('admin.msg.img_upload_error', 'Bitte ein Bild aus der Mediathek wählen oder eine Datei hochladen.');
            }
        } elseif ($action === 'edit_past_course_image') {
            $id = (int)($_POST['id'] ?? 0);
            $title = trim((string)($_POST['title'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));
            $past_media_url = trim($_POST['past_media_url'] ?? '');
            $new_image = '';
            if ($past_media_url !== '' && strpos($past_media_url, '..') === false && (strpos($past_media_url, '/images/') === 0 || strpos($past_media_url, 'images/') === 0)) {
                $new_image = '/' . ltrim($past_media_url, '/');
            } elseif (!empty($_FILES['past_image']['name'])) {
                $new_image = ImageUploader::upload('past_image', $data);
            }
            $found = false;
            foreach ($items as &$it) {
                if ((int)$it['id'] === $id) {
                    $it['title'] = $title;
                    $it['description'] = $description;
                    if ($new_image !== '') {
                        $it['image'] = $new_image;
                    }
                    $found = true;
                    break;
                }
            }
            unset($it);
            if ($found) {
                $data['past_courses'] = $items;
                save_data($dataFile, $data);
                $success_msg = 'Kursimpression erfolgreich aktualisiert!';
            } else {
                $error_msg = __a('admin.msg.img_not_found', 'Bild nicht in der Liste gefunden.');
            }
        } elseif ($action === 'reorder_past_courses') {
            $orders = $_POST['order'] ?? [];
            foreach ($items as &$it) {
                if (isset($orders[$it['id']])) {
                    $it['sort_order'] = (int)$orders[$it['id']];
                }
            }
            unset($it);
            usort($items, fn($a, $b) => ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0));
            $data['past_courses'] = $items;
            save_data($dataFile, $data);
            $success_msg = 'Reihenfolge der Kursimpressionen aktualisiert!';
        } elseif ($action === 'delete_past_course_image') {
            $del_id = (int)($_POST['id'] ?? 0);
            $img_path = trim($_POST['image_path'] ?? '');
            $found = false;
            foreach ($items as $idx => $it) {
                if (($del_id > 0 && (int)$it['id'] === $del_id) || ($img_path !== '' && ltrim((string)$it['image'], '/\\') === ltrim($img_path, '/\\'))) {
                    unset($items[$idx]);
                    $found = true;
                    break;
                }
            }

            if ($found) {
                $data['past_courses'] = array_values($items);
                save_data($dataFile, $data);
                $success_msg = __a('admin.msg.img_deleted', 'Bild erfolgreich gelöscht!');
            } else {
                $error_msg = __a('admin.msg.img_not_found', 'Bild nicht in der Liste gefunden.');
            }
        }
    }

    /**
     * Erstellt einen SEO-freundlichen URL-Slug aus einem Titel.
     */
    public static function slugify(string $text): string {
        $text = mb_strtolower($text, 'UTF-8');
        $text = str_replace(['ä', 'ö', 'ü', 'ß'], ['ae', 'oe', 'ue', 'ss'], $text);
        $text = preg_replace('/[^\p{L}\p{N}]+/u', '-', $text);
        $text = trim($text, '-');
        return !empty($text) ? $text : 'artikel';
    }

    /**
     * Prüft, ob ein URL-Slug bereits in der Artikelliste existiert.
     */
    protected static function slugExists(array $posts, string $slug): bool {
        foreach ($posts as $p) {
            if (($p['slug'] ?? '') === $slug) {
                return true;
            }
        }
        return false;
    }

    /**
     * Verarbeitet Blog-Aktionen (Artikel anlegen, bearbeiten, löschen, Status umschalten).
     */
    protected static function handleBlogAction(string $action, string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        if (!isset($data['blog']) || !is_array($data['blog'])) {
            $data['blog'] = [];
        }

        if ($action === 'add_blog_post') {
            $title = trim($_POST['title'] ?? '');
            if (empty($title)) {
                $error_msg = __a('admin.msg.blog_title_required', 'Bitte gib einen Titel für den Blog-Artikel ein.');
                return;
            }

            $slug = trim($_POST['slug'] ?? '');
            if (empty($slug)) {
                $slug = self::slugify($title);
            } else {
                $slug = self::slugify($slug);
            }

            // Eindeutigen Slug sicherstellen
            $base_slug = $slug;
            $counter = 1;
            while (self::slugExists($data['blog'], $slug)) {
                $slug = $base_slug . '-' . $counter++;
            }

            $image_path = '';
            if (!empty($_FILES['image']['name'])) {
                $upload_cfg = ImageUploader::getConfig($data);
                $uploaded = ImageUploader::uploadSingle($_FILES['image'], $upload_cfg['abs'], 'blog');
                if ($uploaded) {
                    $image_path = $upload_cfg['rel'] . '/' . $uploaded;
                } else {
                    $error_msg = __a('admin.msg.blog_image_upload_error', 'Das Beitragsbild konnte nicht hochgeladen werden.');
                    return;
                }
            } elseif (!empty($_POST['image_url'])) {
                $image_path = trim($_POST['image_url']);
            }

            $date = trim($_POST['date'] ?? date('Y-m-d'));
            $author = trim($_POST['author'] ?? ($data['texts']['contact_name'] ?? 'Redaktion'));
            $teaser = trim($_POST['teaser'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $status = in_array($_POST['status'] ?? '', ['published', 'draft', 'scheduled'], true) ? $_POST['status'] : 'published';
            $publish_at = trim($_POST['publish_at'] ?? '');
            $preview_token = RevisionManager::generatePreviewToken();
            $tags = TaxonomyManager::sanitizeTagList($_POST['tags'] ?? []);

            $cf_err = null;
            $custom_fields = CustomFieldManager::extractAndValidate('blog', $_POST['custom_fields'] ?? [], $data, $cf_err);
            if ($cf_err !== null) {
                $error_msg = $cf_err;
                return;
            }

            $new_post = [
                'id' => time() . '_' . mt_rand(100, 999),
                'title' => $title,
                'slug' => $slug,
                'date' => $date,
                'author' => $author,
                'image' => $image_path,
                'teaser' => $teaser,
                'content' => $content,
                'status' => $status,
                'publish_at' => $publish_at,
                'preview_token' => $preview_token,
                'tags' => $tags,
                'custom_fields' => $custom_fields,
                'created_at' => date('Y-m-d H:i:s')
            ];

            array_unshift($data['blog'], $new_post);

            if (save_data($dataFile, $data)) {
                $userAuthor = $_SESSION['admin_user'] ?? 'Redaktion';
                RevisionManager::createRevision('blog', $new_post['id'], $new_post, $userAuthor, 'Blog-Artikel neu angelegt');
                if ($status === 'published') {
                    WebhookManager::dispatch(WebhookManager::EVENT_POST_PUBLISHED, [
                        'post_id'      => $new_post['id'],
                        'title'        => $title,
                        'slug'         => $slug,
                        'author'       => $author,
                        'published_at' => $date
                    ]);
                }
                $success_msg = __a('admin.msg.blog_created', 'Blog-Artikel „{title}“ erfolgreich erstellt!', null, ['title' => htmlspecialchars($title)]);
            } else {
                $error_msg = __a('admin.msg.blog_save_error', 'Fehler beim Speichern des Artikels.');
            }

        } elseif ($action === 'edit_blog_post') {
            $post_id = $_POST['id'] ?? '';
            $found_idx = -1;
            foreach ($data['blog'] as $idx => $p) {
                if ((string)($p['id'] ?? '') === (string)$post_id) {
                    $found_idx = $idx;
                    break;
                }
            }

            if ($found_idx === -1) {
                $error_msg = __a('admin.msg.blog_not_found', 'Artikel nicht gefunden.');
                return;
            }

            $title = trim($_POST['title'] ?? '');
            if (empty($title)) {
                $error_msg = __a('admin.msg.title_required', 'Bitte gib einen Titel ein.');
                return;
            }

            $slug = trim($_POST['slug'] ?? '');
            if (empty($slug)) {
                $slug = self::slugify($title);
            } else {
                $slug = self::slugify($slug);
            }

            // Prüfen, ob Slug bei einem anderen Artikel existiert
            foreach ($data['blog'] as $idx => $p) {
                if ($idx !== $found_idx && ($p['slug'] ?? '') === $slug) {
                    $slug .= '-' . time();
                    break;
                }
            }

            $image_path = $data['blog'][$found_idx]['image'] ?? '';
            if (!empty($_FILES['image']['name'])) {
                $upload_cfg = ImageUploader::getConfig($data);
                $uploaded = ImageUploader::uploadSingle($_FILES['image'], $upload_cfg['abs'], 'blog');
                if ($uploaded) {
                    $image_path = $upload_cfg['rel'] . '/' . $uploaded;
                }
            } elseif (isset($_POST['remove_image']) && $_POST['remove_image'] === '1') {
                $image_path = '';
            }

            $date = trim($_POST['date'] ?? $data['blog'][$found_idx]['date']);
            $author = trim($_POST['author'] ?? $data['blog'][$found_idx]['author']);
            $teaser = trim($_POST['teaser'] ?? '');
            $content = trim($_POST['content'] ?? '');
            $status = in_array($_POST['status'] ?? '', ['published', 'draft', 'scheduled'], true) ? $_POST['status'] : 'published';
            $publish_at = trim($_POST['publish_at'] ?? '');
            $preview_token = !empty($data['blog'][$found_idx]['preview_token']) ? $data['blog'][$found_idx]['preview_token'] : RevisionManager::generatePreviewToken();
            $tags = TaxonomyManager::sanitizeTagList($_POST['tags'] ?? []);

            $cf_err = null;
            $custom_fields = CustomFieldManager::extractAndValidate('blog', $_POST['custom_fields'] ?? [], $data, $cf_err);
            if ($cf_err !== null) {
                $error_msg = $cf_err;
                return;
            }

            $data['blog'][$found_idx]['title'] = $title;
            $data['blog'][$found_idx]['slug'] = $slug;
            $data['blog'][$found_idx]['date'] = $date;
            $data['blog'][$found_idx]['author'] = $author;
            $data['blog'][$found_idx]['image'] = $image_path;
            $data['blog'][$found_idx]['teaser'] = $teaser;
            $data['blog'][$found_idx]['content'] = $content;
            $data['blog'][$found_idx]['status'] = $status;
            $data['blog'][$found_idx]['publish_at'] = $publish_at;
            $data['blog'][$found_idx]['preview_token'] = $preview_token;
            $data['blog'][$found_idx]['tags'] = $tags;
            $data['blog'][$found_idx]['custom_fields'] = $custom_fields;
            $data['blog'][$found_idx]['updated_at'] = date('Y-m-d H:i:s');

            if (save_data($dataFile, $data)) {
                $userAuthor = $_SESSION['admin_user'] ?? 'Redaktion';
                $revNote = trim($_POST['revision_note'] ?? 'Blog-Artikel aktualisiert');
                RevisionManager::createRevision('blog', $post_id, $data['blog'][$found_idx], $userAuthor, $revNote);
                if ($status === 'published') {
                    WebhookManager::dispatch(WebhookManager::EVENT_POST_PUBLISHED, [
                        'post_id'      => $post_id,
                        'title'        => $title,
                        'slug'         => $slug,
                        'author'       => $author,
                        'published_at' => $date
                    ]);
                }
                $success_msg = __a('admin.msg.blog_updated', 'Blog-Artikel „{title}“ erfolgreich aktualisiert!', null, ['title' => htmlspecialchars($title)]);
            } else {
                $error_msg = __a('admin.msg.changes_save_error', 'Fehler beim Speichern der Änderungen.');
            }

        } elseif ($action === 'delete_blog_post') {
            $post_id = $_POST['id'] ?? '';
            $original_count = count($data['blog']);
            $data['blog'] = array_values(array_filter($data['blog'], function($p) use ($post_id) {
                return (string)($p['id'] ?? '') !== (string)$post_id;
            }));

            if (count($data['blog']) < $original_count) {
                if (save_data($dataFile, $data)) {
                    $success_msg = __a('admin.msg.blog_deleted', 'Blog-Artikel gelöscht.');
                } else {
                    $error_msg = __a('admin.msg.save_error', 'Fehler beim Speichern.');
                }
            } else {
                $error_msg = __a('admin.msg.blog_not_found', 'Artikel nicht gefunden.');
            }

        } elseif ($action === 'toggle_blog_status') {
            $post_id = $_POST['id'] ?? '';
            $found = false;
            foreach ($data['blog'] as &$p) {
                if ((string)($p['id'] ?? '') === (string)$post_id) {
                    $p['status'] = ($p['status'] === 'published') ? 'draft' : 'published';
                    $found = true;
                    break;
                }
            }
            if ($found && save_data($dataFile, $data)) {
                foreach ($data['blog'] as $p) {
                    if ((string)($p['id'] ?? '') === (string)$post_id && ($p['status'] ?? '') === 'published') {
                        WebhookManager::dispatch(WebhookManager::EVENT_POST_PUBLISHED, [
                            'post_id'      => $p['id'],
                            'title'        => $p['title'] ?? '',
                            'slug'         => $p['slug'] ?? '',
                            'author'       => $p['author'] ?? '',
                            'published_at' => $p['date'] ?? date('Y-m-d')
                        ]);
                        break;
                    }
                }
                $success_msg = __a('admin.msg.publish_status_changed', 'Veröffentlichungsstatus geändert.');
            } else {
                $error_msg = __a('admin.msg.blog_not_found_or_error', 'Artikel nicht gefunden oder Fehler beim Speichern.');
            }
        }
    }

    /**
     * Verarbeitet Aktionen für Freie Einzelseiten (Custom Subpages).
     */
    public static function handlePageAction(string $action, string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        if (!isset($data['pages']) || !is_array($data['pages'])) {
            $data['pages'] = [];
        }

        if ($action === 'add_page') {
            $title = trim($_POST['title'] ?? '');
            if (empty($title)) {
                $error_msg = __a('admin.msg.page_title_required', 'Bitte gib einen Seitentitel an.');
                return;
            }
            $slug = trim($_POST['slug'] ?? '');
            $slug = empty($slug) ? self::slugify($title) : self::slugify($slug);

            // Prüfen auf Duplikate
            foreach ($data['pages'] as $pg) {
                if (($pg['slug'] ?? '') === $slug) {
                    $slug .= '-' . time();
                    break;
                }
            }

            $active_langs = LanguageManager::getActiveLanguages($data);
            $primary_lang = LanguageManager::getPrimaryLanguage($data);
            $translations = [];
            foreach ($active_langs as $lang) {
                if ($lang === $primary_lang) continue;
                $t_title = trim($_POST['trans_' . $lang . '_title'] ?? '');
                $t_nav = trim($_POST['trans_' . $lang . '_nav_label'] ?? '');
                $t_meta = trim($_POST['trans_' . $lang . '_meta_description'] ?? '');
                $t_content = trim($_POST['trans_' . $lang . '_content'] ?? '');
                if ($t_title !== '' || $t_nav !== '' || $t_meta !== '' || $t_content !== '') {
                    $translations[$lang] = [
                        'title' => $t_title,
                        'nav_label' => $t_nav,
                        'meta_description' => $t_meta,
                        'content' => $t_content
                    ];
                }
            }

            $page_type = in_array($_POST['page_type'] ?? '', ['content', 'modular'], true) ? $_POST['page_type'] : 'content';
            $page_sections = [];
            $page_section_layouts = [];
            $allowed_layouts = ['full', '2', '3', '1-2', '2-1'];
            if ($page_type === 'modular' && isset($_POST['page_sections']) && is_array($_POST['page_sections'])) {
                $page_sections = array_values(array_filter($_POST['page_sections'], 'is_string'));
                if (isset($_POST['page_section_layouts']) && is_array($_POST['page_section_layouts'])) {
                    foreach ($_POST['page_section_layouts'] as $secId => $lay) {
                        $secId = trim((string)$secId);
                        $lay = trim((string)$lay);
                        if ($secId !== '' && in_array($lay, $allowed_layouts, true)) {
                            $page_section_layouts[$secId] = $lay;
                        }
                    }
                }
            }

            $page_tags = TaxonomyManager::sanitizeTagList($_POST['tags'] ?? []);
            $cf_err = null;
            $custom_fields = CustomFieldManager::extractAndValidate('pages', $_POST['custom_fields'] ?? [], $data, $cf_err);
            if ($cf_err !== null) {
                $error_msg = $cf_err;
                return;
            }

            $newPage = [
                'id' => 'page_' . uniqid(),
                'title' => $title,
                'slug' => $slug,
                'page_type' => $page_type,
                'page_sections' => $page_sections,
                'page_section_layouts' => $page_section_layouts,
                'nav_label' => trim($_POST['nav_label'] ?? ''),
                'icon' => trim($_POST['icon'] ?? ''),
                'status' => in_array($_POST['status'] ?? '', ['published', 'draft', 'scheduled'], true) ? $_POST['status'] : 'published',
                'publish_at' => trim($_POST['publish_at'] ?? ''),
                'preview_token' => RevisionManager::generatePreviewToken(),
                'in_nav' => !empty($_POST['in_nav']),
                'meta_description' => trim($_POST['meta_description'] ?? ''),
                'content' => trim($_POST['content'] ?? ''),
                'tags' => $page_tags,
                'custom_fields' => $custom_fields,
                'translations' => $translations,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s')
            ];

            $data['pages'][] = $newPage;
            if (save_data($dataFile, $data)) {
                $userAuthor = $_SESSION['admin_user'] ?? 'Admin';
                RevisionManager::createRevision('page', $newPage['id'], $newPage, $userAuthor, 'Einzelseite neu angelegt');
                $success_msg = __a('admin.msg.page_created', 'Einzelseite „{title}“ erfolgreich erstellt!', null, ['title' => htmlspecialchars($title)]);
            } else {
                $error_msg = __a('admin.msg.page_save_error', 'Fehler beim Speichern der Einzelseite.');
            }

        } elseif ($action === 'edit_page') {
            $page_id = $_POST['id'] ?? '';
            $found_idx = -1;
            foreach ($data['pages'] as $idx => $pg) {
                if ((string)($pg['id'] ?? '') === (string)$page_id) {
                    $found_idx = $idx;
                    break;
                }
            }
            if ($found_idx === -1) {
                $error_msg = __a('admin.msg.page_not_found', 'Einzelseite nicht gefunden.');
                return;
            }

            $title = trim($_POST['title'] ?? '');
            if (empty($title)) {
                $error_msg = __a('admin.msg.page_title_required', 'Bitte gib einen Seitentitel an.');
                return;
            }

            $slug = trim($_POST['slug'] ?? '');
            $slug = empty($slug) ? self::slugify($title) : self::slugify($slug);

            foreach ($data['pages'] as $idx => $pg) {
                if ($idx !== $found_idx && ($pg['slug'] ?? '') === $slug) {
                    $slug .= '-' . time();
                    break;
                }
            }

            $active_langs = LanguageManager::getActiveLanguages($data);
            $primary_lang = LanguageManager::getPrimaryLanguage($data);
            $translations = $data['pages'][$found_idx]['translations'] ?? [];
            foreach ($active_langs as $lang) {
                if ($lang === $primary_lang) continue;
                $t_title = trim($_POST['trans_' . $lang . '_title'] ?? '');
                $t_nav = trim($_POST['trans_' . $lang . '_nav_label'] ?? '');
                $t_meta = trim($_POST['trans_' . $lang . '_meta_description'] ?? '');
                $t_content = trim($_POST['trans_' . $lang . '_content'] ?? '');
                if ($t_title !== '' || $t_nav !== '' || $t_meta !== '' || $t_content !== '') {
                    $translations[$lang] = [
                        'title' => $t_title,
                        'nav_label' => $t_nav,
                        'meta_description' => $t_meta,
                        'content' => $t_content
                    ];
                } else {
                    unset($translations[$lang]);
                }
            }

            $page_type = in_array($_POST['page_type'] ?? '', ['content', 'modular'], true) ? $_POST['page_type'] : 'content';
            $page_sections = [];
            $page_section_layouts = [];
            $allowed_layouts = ['full', '2', '3', '1-2', '2-1'];
            if ($page_type === 'modular' && isset($_POST['page_sections']) && is_array($_POST['page_sections'])) {
                $page_sections = array_values(array_filter($_POST['page_sections'], 'is_string'));
                if (isset($_POST['page_section_layouts']) && is_array($_POST['page_section_layouts'])) {
                    foreach ($_POST['page_section_layouts'] as $secId => $lay) {
                        $secId = trim((string)$secId);
                        $lay = trim((string)$lay);
                        if ($secId !== '' && in_array($lay, $allowed_layouts, true)) {
                            $page_section_layouts[$secId] = $lay;
                        }
                    }
                }
            }

            $status = in_array($_POST['status'] ?? '', ['published', 'draft', 'scheduled'], true) ? $_POST['status'] : 'published';
            $publish_at = trim($_POST['publish_at'] ?? '');
            $preview_token = !empty($data['pages'][$found_idx]['preview_token']) ? $data['pages'][$found_idx]['preview_token'] : RevisionManager::generatePreviewToken();

            $page_tags = TaxonomyManager::sanitizeTagList($_POST['tags'] ?? []);
            $cf_err = null;
            $custom_fields = CustomFieldManager::extractAndValidate('pages', $_POST['custom_fields'] ?? [], $data, $cf_err);
            if ($cf_err !== null) {
                $error_msg = $cf_err;
                return;
            }

            $data['pages'][$found_idx]['title'] = $title;
            $data['pages'][$found_idx]['slug'] = $slug;
            $data['pages'][$found_idx]['page_type'] = $page_type;
            $data['pages'][$found_idx]['page_sections'] = $page_sections;
            $data['pages'][$found_idx]['page_section_layouts'] = $page_section_layouts;
            $data['pages'][$found_idx]['nav_label'] = trim($_POST['nav_label'] ?? '');
            $data['pages'][$found_idx]['icon'] = trim($_POST['icon'] ?? '');
            $data['pages'][$found_idx]['status'] = $status;
            $data['pages'][$found_idx]['publish_at'] = $publish_at;
            $data['pages'][$found_idx]['preview_token'] = $preview_token;
            $data['pages'][$found_idx]['in_nav'] = !empty($_POST['in_nav']);
            $data['pages'][$found_idx]['meta_description'] = trim($_POST['meta_description'] ?? '');
            $data['pages'][$found_idx]['content'] = trim($_POST['content'] ?? '');
            $data['pages'][$found_idx]['tags'] = $page_tags;
            $data['pages'][$found_idx]['custom_fields'] = $custom_fields;
            $data['pages'][$found_idx]['translations'] = $translations;
            $data['pages'][$found_idx]['updated_at'] = date('Y-m-d H:i:s');

            if (save_data($dataFile, $data)) {
                $userAuthor = $_SESSION['admin_user'] ?? 'Admin';
                $revNote = trim($_POST['revision_note'] ?? 'Einzelseite aktualisiert');
                RevisionManager::createRevision('page', $page_id, $data['pages'][$found_idx], $userAuthor, $revNote);
                $success_msg = __a('admin.msg.page_updated', 'Einzelseite „{title}“ erfolgreich aktualisiert!', null, ['title' => htmlspecialchars($title)]);
            } else {
                $error_msg = __a('admin.msg.page_save_error', 'Fehler beim Speichern der Einzelseite.');
            }

        } elseif ($action === 'delete_page') {
            $page_id = $_POST['id'] ?? '';
            $orig_count = count($data['pages']);
            $data['pages'] = array_values(array_filter($data['pages'], function($pg) use ($page_id) {
                return (string)($pg['id'] ?? '') !== (string)$page_id;
            }));

            if (count($data['pages']) < $orig_count) {
                if (save_data($dataFile, $data)) {
                    $success_msg = __a('admin.msg.page_deleted', 'Einzelseite gelöscht.');
                } else {
                    $error_msg = __a('admin.msg.save_error', 'Fehler beim Speichern.');
                }
            } else {
                $error_msg = __a('admin.msg.page_not_found_short', 'Seite nicht gefunden.');
            }
        }
    }

    /**
     * Verarbeitet Aktionen für Häufige Fragen & Antworten (FAQ Akkordeon).
     */
    public static function handleFaqAction(string $action, string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        if (!isset($data['faqs']) || !is_array($data['faqs'])) {
            $data['faqs'] = [];
        }

        if ($action === 'add_faq') {
            $question = trim($_POST['question'] ?? '');
            $answer = trim($_POST['answer'] ?? '');
            if (empty($question) || empty($answer)) {
                $error_msg = __a('admin.msg.faq_fields_required', 'Bitte gib sowohl eine Frage als auch eine Antwort an.');
                return;
            }

            $active_langs = LanguageManager::getActiveLanguages($data);
            $primary_lang = LanguageManager::getPrimaryLanguage($data);
            $translations = [];
            foreach ($active_langs as $lang) {
                if ($lang === $primary_lang) continue;
                $t_q = trim($_POST['trans_' . $lang . '_question'] ?? '');
                $t_a = trim($_POST['trans_' . $lang . '_answer'] ?? '');
                if ($t_q !== '' || $t_a !== '') {
                    $translations[$lang] = [
                        'question' => $t_q,
                        'answer' => $t_a
                    ];
                }
            }

            $newFaq = [
                'id' => 'faq_' . uniqid(),
                'question' => $question,
                'answer' => $answer,
                'translations' => $translations,
                'created_at' => date('Y-m-d H:i:s')
            ];

            $data['faqs'][] = $newFaq;
            if (save_data($dataFile, $data)) {
                $success_msg = __a('admin.msg.faq_added', 'FAQ-Frage erfolgreich hinzugefügt!');
            } else {
                $error_msg = __a('admin.msg.faq_save_error', 'Fehler beim Speichern der FAQ-Frage.');
            }

        } elseif ($action === 'edit_faq') {
            $faq_id = $_POST['id'] ?? '';
            $active_langs = LanguageManager::getActiveLanguages($data);
            $primary_lang = LanguageManager::getPrimaryLanguage($data);
            $translations = [];
            foreach ($active_langs as $lang) {
                if ($lang === $primary_lang) continue;
                $t_q = trim($_POST['trans_' . $lang . '_question'] ?? '');
                $t_a = trim($_POST['trans_' . $lang . '_answer'] ?? '');
                if ($t_q !== '' || $t_a !== '') {
                    $translations[$lang] = [
                        'question' => $t_q,
                        'answer' => $t_a
                    ];
                }
            }

            $found = false;
            foreach ($data['faqs'] as &$f) {
                if ((string)($f['id'] ?? '') === (string)$faq_id) {
                    $f['question'] = trim($_POST['question'] ?? '');
                    $f['answer'] = trim($_POST['answer'] ?? '');
                    $f['translations'] = $translations;
                    $found = true;
                    break;
                }
            }
            if ($found && save_data($dataFile, $data)) {
                $success_msg = __a('admin.msg.faq_updated', 'FAQ-Frage erfolgreich aktualisiert!');
            } else {
                $error_msg = __a('admin.msg.faq_not_found_or_error', 'FAQ-Frage nicht gefunden oder Fehler beim Speichern.');
            }

        } elseif ($action === 'delete_faq') {
            $faq_id = $_POST['id'] ?? '';
            $orig_count = count($data['faqs']);
            $data['faqs'] = array_values(array_filter($data['faqs'], function($f) use ($faq_id) {
                return (string)($f['id'] ?? '') !== (string)$faq_id;
            }));

            if (count($data['faqs']) < $orig_count) {
                if (save_data($dataFile, $data)) {
                    $success_msg = __a('admin.msg.faq_deleted', 'FAQ-Frage gelöscht.');
                } else {
                    $error_msg = __a('admin.msg.save_error', 'Fehler beim Speichern.');
                }
            } else {
                $error_msg = __a('admin.msg.faq_not_found', 'FAQ-Frage nicht gefunden.');
            }
        }
    }

    /**
     * Verarbeitet Aktionen für Team & Mitarbeiter.
     */
    public static function handleTeamAction(string $action, string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        if (!isset($data['team']) || !is_array($data['team'])) {
            $data['team'] = [];
        }

        if ($action === 'add_team_member') {
            $name = trim($_POST['name'] ?? '');
            $role = trim($_POST['role'] ?? '');
            if (empty($name) || empty($role)) {
                $error_msg = __a('admin.msg.team_fields_required', 'Bitte gib Name und Rolle des Teammitglieds an.');
                return;
            }

            $image_path = '';
            if (!empty($_FILES['image']['name'])) {
                $uploaded = ImageUploader::upload('image');
                if ($uploaded) {
                    $image_path = ltrim($uploaded, '/');
                }
            }

            // Mehrsprachige Übersetzungen (role, bio) sammeln
            $active_langs = LanguageManager::getActiveLanguages($data);
            $primary_lang = LanguageManager::getPrimaryLanguage($data);
            $translations = [];
            foreach ($active_langs as $al) {
                if ($al === $primary_lang) continue;
                $t_role = trim($_POST['trans_' . $al . '_role'] ?? '');
                $t_bio = trim($_POST['trans_' . $al . '_bio'] ?? '');
                if ($t_role !== '' || $t_bio !== '') {
                    $translations[$al] = [
                        'role' => $t_role,
                        'bio' => $t_bio
                    ];
                }
            }

            $newMember = [
                'id' => 'team_' . uniqid(),
                'name' => $name,
                'role' => $role,
                'email' => trim($_POST['email'] ?? ''),
                'bio' => trim($_POST['bio'] ?? ''),
                'image' => $image_path,
                'translations' => $translations,
                'created_at' => date('Y-m-d H:i:s')
            ];

            $data['team'][] = $newMember;
            if (save_data($dataFile, $data)) {
                $success_msg = __a('admin.msg.team_added', 'Teammitglied „{name}“ erfolgreich hinzugefügt!', null, ['name' => htmlspecialchars($name)]);
            } else {
                $error_msg = __a('admin.msg.team_save_error', 'Fehler beim Speichern des Teammitglieds.');
            }

        } elseif ($action === 'edit_team_member') {
            $member_id = $_POST['id'] ?? '';
            $found_idx = -1;
            foreach ($data['team'] as $idx => $m) {
                if ((string)($m['id'] ?? '') === (string)$member_id) {
                    $found_idx = $idx;
                    break;
                }
            }
            if ($found_idx === -1) {
                $error_msg = __a('admin.msg.team_not_found', 'Teammitglied nicht gefunden.');
                return;
            }

            $name = trim($_POST['name'] ?? '');
            $role = trim($_POST['role'] ?? '');
            if (empty($name) || empty($role)) {
                $error_msg = __a('admin.msg.name_role_required', 'Bitte gib Name und Rolle an.');
                return;
            }

            $image_path = $data['team'][$found_idx]['image'] ?? '';
            if (!empty($_FILES['image']['name'])) {
                $uploaded = ImageUploader::upload('image');
                if ($uploaded) {
                    $image_path = ltrim($uploaded, '/');
                }
            } elseif (isset($_POST['remove_image']) && $_POST['remove_image'] === '1') {
                $image_path = '';
            }

            // Mehrsprachige Übersetzungen (role, bio) sammeln
            $active_langs = LanguageManager::getActiveLanguages($data);
            $primary_lang = LanguageManager::getPrimaryLanguage($data);
            $translations = $data['team'][$found_idx]['translations'] ?? [];
            foreach ($active_langs as $al) {
                if ($al === $primary_lang) continue;
                $t_role = trim($_POST['trans_' . $al . '_role'] ?? '');
                $t_bio = trim($_POST['trans_' . $al . '_bio'] ?? '');
                if ($t_role !== '' || $t_bio !== '') {
                    $translations[$al] = [
                        'role' => $t_role,
                        'bio' => $t_bio
                    ];
                } else {
                    unset($translations[$al]);
                }
            }

            $data['team'][$found_idx]['name'] = $name;
            $data['team'][$found_idx]['role'] = $role;
            $data['team'][$found_idx]['email'] = trim($_POST['email'] ?? '');
            $data['team'][$found_idx]['bio'] = trim($_POST['bio'] ?? '');
            $data['team'][$found_idx]['image'] = $image_path;
            $data['team'][$found_idx]['translations'] = $translations;

            if (save_data($dataFile, $data)) {
                $success_msg = __a('admin.msg.team_updated', 'Teammitglied „{name}“ erfolgreich aktualisiert!', null, ['name' => htmlspecialchars($name)]);
            } else {
                $error_msg = __a('admin.msg.save_error', 'Fehler beim Speichern.');
            }

        } elseif ($action === 'delete_team_member') {
            $member_id = $_POST['id'] ?? '';
            $orig_count = count($data['team']);
            $data['team'] = array_values(array_filter($data['team'], function($m) use ($member_id) {
                return (string)($m['id'] ?? '') !== (string)$member_id;
            }));

            if (count($data['team']) < $orig_count) {
                if (save_data($dataFile, $data)) {
                    $success_msg = __a('admin.msg.team_deleted', 'Teammitglied gelöscht.');
                } else {
                    $error_msg = __a('admin.msg.save_error', 'Fehler beim Speichern.');
                }
            } else {
                $error_msg = __a('admin.msg.member_not_found', 'Mitglied nicht gefunden.');
            }
        }
    }

    /**
     * Verarbeitet Aktionen für Downloads & Software (Phase 16).
     */
    public static function handleDownloadAction(string $action, string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        if (!empty($_POST['waf_encoded']) && $_POST['waf_encoded'] === '1') {
            foreach ($_POST as $postKey => $postVal) {
                if (is_string($postKey) && str_ends_with($postKey, '_b64') && is_string($postVal)) {
                    $origKey = substr($postKey, 0, -4);
                    $decoded = base64_decode($postVal, true);
                    if ($decoded !== false) {
                        $_POST[$origKey] = $decoded;
                    }
                }
            }
        }

        if (!isset($data['downloads']) || !is_array($data['downloads'])) {
            $data['downloads'] = [];
        }

        // Hilfsfunktion zum Parsen von Feature-Bulletpoints
        $parseFeatures = function($rawInput): array {
            if (is_array($rawInput)) {
                return array_values(array_filter(array_map('trim', $rawInput)));
            }
            $lines = explode("\n", str_replace("\r", '', (string)$rawInput));
            return array_values(array_filter(array_map('trim', $lines)));
        };

        // Hilfsfunktion zum Parsen von Screenshot-Pfaden
        $parseScreenshots = function($rawInput): array {
            if (is_array($rawInput)) {
                return array_values(array_filter(array_map('trim', $rawInput)));
            }
            $items = preg_split('/[\r\n,]+/', (string)$rawInput);
            return array_values(array_filter(array_map('trim', $items)));
        };

        if ($action === 'add_download') {
            $title = trim($_POST['title'] ?? '');
            if (empty($title)) {
                $error_msg = __a('admin.msg.download_title_required', 'Bitte gib einen Dokumenttitel oder Software-Namen an.');
                return;
            }

            $rawSource = $_POST['file_source'] ?? 'upload';
            $fileSource = in_array($rawSource, ['upload', 'external', 'media'], true) ? $rawSource : 'upload';
            $externalUrl = trim($_POST['external_url'] ?? '');
            $filePath = '';
            $fileSize = trim($_POST['file_size'] ?? '');

            if ($fileSource === 'media') {
                $mediaFile = trim($_POST['media_file'] ?? '');
                if (empty($mediaFile)) {
                    $error_msg = __a('admin.msg.download_pick_media', 'Bitte wähle eine Datei aus der Mediathek aus.');
                    return;
                }
                $mediaFileClean = ltrim(str_replace(['../', '..\\'], '', $mediaFile), '/\\');
                $rootPath = realpath(self::rootPath());
                $fullPath = realpath($rootPath . '/' . $mediaFileClean);
                if (!$fullPath || !file_exists($fullPath) || !is_file($fullPath) || strpos($fullPath, $rootPath) !== 0) {
                    $error_msg = __a('admin.msg.download_media_invalid', 'Die ausgewählte Datei aus der Mediathek existiert nicht oder liegt außerhalb des Webroot.');
                    return;
                }
                $filePath = $mediaFileClean;
                if (empty($fileSize)) {
                    $fileSize = MediaManager::formatBytes((int)filesize($fullPath));
                }
            } elseif ($fileSource === 'external') {
                if (empty($externalUrl) || !filter_var($externalUrl, FILTER_VALIDATE_URL)) {
                    $error_msg = __a('admin.msg.download_url_invalid', 'Bitte gib eine gültige externe Download-URL an (z. B. GitHub Release oder Cloud-Speicher).');
                    return;
                }
            } else {
                $docInfo = ImageUploader::uploadDocument('download_file');
                if (!$docInfo) {
                    $error_msg = __a('admin.msg.download_file_invalid', 'Bitte wähle eine gültige Datei aus (Erlaubt: PDF, ZIP, DOCX, TXT etc.).');
                    return;
                }
                $filePath = $docInfo['path'];
                if (empty($fileSize)) {
                    $fileSize = $docInfo['size'];
                }
            }

            // Mehrsprachige Übersetzungen (title, description, features, changelog) sammeln
            $active_langs = LanguageManager::getActiveLanguages($data);
            $primary_lang = LanguageManager::getPrimaryLanguage($data);
            $translations = [];
            foreach ($active_langs as $al) {
                if ($al === $primary_lang) continue;
                $t_title = trim($_POST['trans_' . $al . '_title'] ?? '');
                $t_desc = trim($_POST['trans_' . $al . '_description'] ?? '');
                $t_feats = $parseFeatures($_POST['trans_' . $al . '_features'] ?? '');
                $t_log = trim($_POST['trans_' . $al . '_changelog'] ?? '');
                if ($t_title !== '' || $t_desc !== '' || !empty($t_feats) || $t_log !== '') {
                    $translations[$al] = [
                        'title' => $t_title,
                        'description' => $t_desc,
                        'features' => $t_feats,
                        'changelog' => $t_log
                    ];
                }
            }

            $newDl = [
                'id' => 'dl_' . uniqid(),
                'title' => $title,
                'description' => trim($_POST['description'] ?? ''),
                'category' => trim($_POST['category'] ?? 'Software'),
                'file_source' => $fileSource,
                'file_path' => $filePath,
                'external_url' => $externalUrl,
                'file_size' => $fileSize,
                'version' => trim($_POST['version'] ?? ''),
                'platform' => trim($_POST['platform'] ?? ''),
                'license' => trim($_POST['license'] ?? ''),
                'features' => $parseFeatures($_POST['features'] ?? ''),
                'screenshots' => $parseScreenshots($_POST['screenshots'] ?? ''),
                'changelog' => trim($_POST['changelog'] ?? ''),
                'show_counter' => !empty($_POST['show_counter']),
                'download_count' => 0,
                'translations' => $translations,
                'created_at' => date('Y-m-d H:i:s')
            ];

            $data['downloads'][] = $newDl;
            if (save_data($dataFile, $data)) {
                $success_msg = __a('admin.msg.download_created', 'Download-Eintrag „{title}“ erfolgreich angelegt!', null, ['title' => htmlspecialchars($title)]);
            } else {
                $error_msg = __a('admin.msg.save_error', 'Fehler beim Speichern.');
            }

        } elseif ($action === 'edit_download') {
            $dl_id = $_POST['id'] ?? '';
            $found_idx = -1;
            foreach ($data['downloads'] as $idx => $d) {
                if ((string)($d['id'] ?? '') === (string)$dl_id) {
                    $found_idx = $idx;
                    break;
                }
            }
            if ($found_idx === -1) {
                $error_msg = __a('admin.msg.download_not_found', 'Download-Eintrag nicht gefunden.');
                return;
            }

            $title = trim($_POST['title'] ?? '');
            if (empty($title)) {
                $error_msg = __a('admin.msg.download_title_required', 'Bitte gib einen Dokumenttitel oder Software-Namen an.');
                return;
            }

            $rawSource = $_POST['file_source'] ?? 'upload';
            $fileSource = in_array($rawSource, ['upload', 'external', 'media'], true) ? $rawSource : 'upload';
            $externalUrl = trim($_POST['external_url'] ?? '');
            $fileSize = trim($_POST['file_size'] ?? ($data['downloads'][$found_idx]['file_size'] ?? ''));

            // Mehrsprachige Übersetzungen sammeln
            $active_langs = LanguageManager::getActiveLanguages($data);
            $primary_lang = LanguageManager::getPrimaryLanguage($data);
            $translations = $data['downloads'][$found_idx]['translations'] ?? [];
            foreach ($active_langs as $al) {
                if ($al === $primary_lang) continue;
                $t_title = trim($_POST['trans_' . $al . '_title'] ?? '');
                $t_desc = trim($_POST['trans_' . $al . '_description'] ?? '');
                $t_feats = $parseFeatures($_POST['trans_' . $al . '_features'] ?? '');
                $t_log = trim($_POST['trans_' . $al . '_changelog'] ?? '');
                if ($t_title !== '' || $t_desc !== '' || !empty($t_feats) || $t_log !== '') {
                    $translations[$al] = [
                        'title' => $t_title,
                        'description' => $t_desc,
                        'features' => $t_feats,
                        'changelog' => $t_log
                    ];
                } else {
                    unset($translations[$al]);
                }
            }

            $data['downloads'][$found_idx]['title'] = $title;
            $data['downloads'][$found_idx]['description'] = trim($_POST['description'] ?? '');
            $data['downloads'][$found_idx]['category'] = trim($_POST['category'] ?? 'Software');
            $data['downloads'][$found_idx]['file_source'] = $fileSource;
            $data['downloads'][$found_idx]['external_url'] = $externalUrl;
            $data['downloads'][$found_idx]['version'] = trim($_POST['version'] ?? '');
            $data['downloads'][$found_idx]['platform'] = trim($_POST['platform'] ?? '');
            $data['downloads'][$found_idx]['license'] = trim($_POST['license'] ?? '');
            $data['downloads'][$found_idx]['features'] = $parseFeatures($_POST['features'] ?? '');
            $data['downloads'][$found_idx]['screenshots'] = $parseScreenshots($_POST['screenshots'] ?? '');
            $data['downloads'][$found_idx]['changelog'] = trim($_POST['changelog'] ?? '');
            $data['downloads'][$found_idx]['show_counter'] = !empty($_POST['show_counter']);
            $data['downloads'][$found_idx]['translations'] = $translations;

            if (!empty($_FILES['download_file']['name'])) {
                $docInfo = ImageUploader::uploadDocument('download_file');
                if ($docInfo) {
                    $data['downloads'][$found_idx]['file_path'] = $docInfo['path'];
                    $data['downloads'][$found_idx]['file_size'] = $docInfo['size'];
                }
            } elseif ($fileSource === 'media' && !empty($_POST['media_file'])) {
                $mediaFileClean = ltrim(str_replace(['../', '..\\'], '', trim($_POST['media_file'])), '/\\');
                $rootPath = realpath(self::rootPath());
                $fullPath = realpath($rootPath . '/' . $mediaFileClean);
                if ($fullPath && file_exists($fullPath) && is_file($fullPath) && strpos($fullPath, $rootPath) === 0) {
                    $data['downloads'][$found_idx]['file_path'] = $mediaFileClean;
                    if (empty($fileSize)) {
                        $fileSize = MediaManager::formatBytes((int)filesize($fullPath));
                    }
                    $data['downloads'][$found_idx]['file_size'] = $fileSize;
                }
            } elseif (!empty($_POST['existing_file']) && $fileSource !== 'external') {
                $data['downloads'][$found_idx]['file_path'] = trim($_POST['existing_file']);
                $data['downloads'][$found_idx]['file_size'] = $fileSize;
            }

            if (save_data($dataFile, $data)) {
                $success_msg = __a('admin.msg.download_updated', 'Download-Eintrag „{title}“ erfolgreich aktualisiert!', null, ['title' => htmlspecialchars($title)]);
            } else {
                $error_msg = __a('admin.msg.save_error', 'Fehler beim Speichern.');
            }

        } elseif ($action === 'reset_download_counter') {
            $dl_id = $_POST['id'] ?? '';
            $found = false;
            foreach ($data['downloads'] as $idx => $d) {
                if ((string)($d['id'] ?? '') === (string)$dl_id) {
                    $data['downloads'][$idx]['download_count'] = 0;
                    $found = true;
                    break;
                }
            }
            if ($found && save_data($dataFile, $data)) {
                $success_msg = __a('admin.msg.download_counter_reset', 'Download-Zähler erfolgreich auf 0 zurückgesetzt.');
            } else {
                $error_msg = __a('admin.msg.entry_not_found', 'Eintrag nicht gefunden.');
            }

        } elseif ($action === 'set_downloads_sort_mode') {
            $mode = ($_POST['downloads_sort_mode'] ?? 'manual') === 'version_desc' ? 'version_desc' : 'manual';
            if (!isset($data['settings']) || !is_array($data['settings'])) {
                $data['settings'] = [];
            }
            $data['settings']['downloads_sort_mode'] = $mode;
            if (save_data($dataFile, $data)) {
                $success_msg = $mode === 'version_desc'
                    ? __a('admin.downloads.msg_sort_version', 'Download-Sortierung auf „Automatisch (Version absteigend)“ umgestellt.')
                    : __a('admin.downloads.msg_sort_manual', 'Download-Sortierung auf „Manuell“ umgestellt.');
            } else {
                $error_msg = __a('admin.msg.save_error', 'Fehler beim Speichern.');
            }

        } elseif ($action === 'move_download') {
            $dl_id = (string)($_POST['id'] ?? '');
            $dir = ($_POST['direction'] ?? '') === 'up' ? -1 : 1;
            $list = array_values($data['downloads']);
            $idx = null;
            foreach ($list as $i => $d) {
                if ((string)($d['id'] ?? '') === $dl_id) {
                    $idx = $i;
                    break;
                }
            }
            if ($idx !== null) {
                $targetIdx = $idx + $dir;
                if ($targetIdx >= 0 && $targetIdx < count($list)) {
                    $tmp = $list[$targetIdx];
                    $list[$targetIdx] = $list[$idx];
                    $list[$idx] = $tmp;
                    $data['downloads'] = $list;
                    if (save_data($dataFile, $data)) {
                        $success_msg = __a('admin.downloads.msg_moved', 'Reihenfolge gespeichert.');
                    } else {
                        $error_msg = __a('admin.msg.save_error', 'Fehler beim Speichern.');
                    }
                }
            } else {
                $error_msg = __a('admin.msg.download_not_found', 'Download-Eintrag nicht gefunden.');
            }

        } elseif ($action === 'delete_download') {
            $dl_id = $_POST['id'] ?? '';
            $orig_count = count($data['downloads']);
            $data['downloads'] = array_values(array_filter($data['downloads'], function($d) use ($dl_id) {
                return (string)($d['id'] ?? '') !== (string)$dl_id;
            }));

            if (count($data['downloads']) < $orig_count) {
                if (save_data($dataFile, $data)) {
                    $success_msg = __a('admin.msg.download_deleted', 'Download-Eintrag gelöscht.');
                } else {
                    $error_msg = __a('admin.msg.save_error', 'Fehler beim Speichern.');
                }
            } else {
                $error_msg = __a('admin.msg.download_not_found', 'Download-Eintrag nicht gefunden.');
            }
        }
    }

    /**
     * Verarbeitet Aktionen für Leistungen & Preise (Pricing Tables).
     */
    /**
     * Sortiert Downloads gemäß gewähltem Modus ('manual' oder 'version_desc').
     */
    public static function sortDownloads(array $downloads, string $mode = 'manual'): array {
        $list = array_values($downloads);
        if ($mode !== 'version_desc') {
            return $list;
        }
        $norm = static function (array $item): string {
            return ltrim(trim((string)($item['version'] ?? '')), "vV \t");
        };
        usort($list, static function (array $a, array $b) use ($norm): int {
            $va = $norm($a);
            $vb = $norm($b);
            if ($va === '' && $vb !== '') return 1;
            if ($vb === '' && $va !== '') return -1;
            if ($va !== '' && $vb !== '') {
                $cmp = version_compare($vb, $va);
                if ($cmp !== 0) {
                    return $cmp;
                }
            }
            return strcmp((string)($b['created_at'] ?? ''), (string)($a['created_at'] ?? ''));
        });
        return $list;
    }

    public static function handlePricingAction(string $action, string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        if (!isset($data['pricing']) || !is_array($data['pricing'])) {
            $data['pricing'] = [];
        }

        if ($action === 'add_pricing_plan') {
            $title = trim($_POST['title'] ?? '');
            $price = trim($_POST['price'] ?? '');
            if (empty($title) || empty($price)) {
                $error_msg = __a('admin.msg.pricing_fields_required', 'Bitte gib Paketname und Preis an.');
                return;
            }

            $feats_raw = trim($_POST['features'] ?? '');
            $features = !empty($feats_raw) ? array_values(array_filter(array_map('trim', explode("\n", $feats_raw)))) : [];

            // Mehrsprachige Übersetzungen sammeln
            $active_langs = LanguageManager::getActiveLanguages($data);
            $primary_lang = LanguageManager::getPrimaryLanguage($data);
            $translations = [];
            foreach ($active_langs as $al) {
                if ($al === $primary_lang) continue;
                $t_title = trim($_POST['trans_' . $al . '_title'] ?? '');
                $t_period = trim($_POST['trans_' . $al . '_period'] ?? '');
                $t_badge = trim($_POST['trans_' . $al . '_badge'] ?? '');
                $t_btn = trim($_POST['trans_' . $al . '_button_text'] ?? '');
                $t_desc = trim($_POST['trans_' . $al . '_description'] ?? '');
                $t_feats_raw = trim($_POST['trans_' . $al . '_features'] ?? '');
                $t_feats = !empty($t_feats_raw) ? array_values(array_filter(array_map('trim', explode("\n", $t_feats_raw)))) : [];

                if ($t_title !== '' || $t_period !== '' || $t_badge !== '' || $t_btn !== '' || $t_desc !== '' || !empty($t_feats)) {
                    $translations[$al] = [
                        'title' => $t_title,
                        'period' => $t_period,
                        'badge' => $t_badge,
                        'button_text' => $t_btn,
                        'description' => $t_desc,
                        'features' => $t_feats
                    ];
                }
            }

            $newPlan = [
                'id' => 'pricing_' . uniqid(),
                'title' => $title,
                'price' => $price,
                'period' => trim($_POST['period'] ?? ''),
                'badge' => trim($_POST['badge'] ?? ''),
                'highlighted' => !empty($_POST['highlighted']),
                'button_text' => trim($_POST['button_text'] ?? 'Jetzt anfragen'),
                'button_link' => trim($_POST['button_link'] ?? '#contact'),
                'description' => trim($_POST['description'] ?? ''),
                'features' => $features,
                'translations' => $translations,
                'created_at' => date('Y-m-d H:i:s')
            ];

            $data['pricing'][] = $newPlan;
            if (save_data($dataFile, $data)) {
                $success_msg = __a('admin.msg.pricing_created', 'Preispaket „{title}“ erfolgreich erstellt!', null, ['title' => htmlspecialchars($title)]);
            } else {
                $error_msg = __a('admin.msg.pricing_save_error', 'Fehler beim Speichern des Preispakets.');
            }

        } elseif ($action === 'edit_pricing_plan') {
            $plan_id = $_POST['id'] ?? '';
            $found_idx = -1;
            foreach ($data['pricing'] as $idx => $p) {
                if ((string)($p['id'] ?? '') === (string)$plan_id) {
                    $found_idx = $idx;
                    break;
                }
            }
            if ($found_idx === -1) {
                $error_msg = __a('admin.msg.pricing_not_found', 'Preispaket nicht gefunden.');
                return;
            }

            $title = trim($_POST['title'] ?? '');
            $price = trim($_POST['price'] ?? '');
            if (empty($title) || empty($price)) {
                $error_msg = __a('admin.msg.pricing_fields_required', 'Bitte gib Paketname und Preis an.');
                return;
            }

            $feats_raw = trim($_POST['features'] ?? '');
            $features = !empty($feats_raw) ? array_values(array_filter(array_map('trim', explode("\n", $feats_raw)))) : [];

            // Mehrsprachige Übersetzungen sammeln
            $active_langs = LanguageManager::getActiveLanguages($data);
            $primary_lang = LanguageManager::getPrimaryLanguage($data);
            $translations = $data['pricing'][$found_idx]['translations'] ?? [];
            foreach ($active_langs as $al) {
                if ($al === $primary_lang) continue;
                $t_title = trim($_POST['trans_' . $al . '_title'] ?? '');
                $t_period = trim($_POST['trans_' . $al . '_period'] ?? '');
                $t_badge = trim($_POST['trans_' . $al . '_badge'] ?? '');
                $t_btn = trim($_POST['trans_' . $al . '_button_text'] ?? '');
                $t_desc = trim($_POST['trans_' . $al . '_description'] ?? '');
                $t_feats_raw = trim($_POST['trans_' . $al . '_features'] ?? '');
                $t_feats = !empty($t_feats_raw) ? array_values(array_filter(array_map('trim', explode("\n", $t_feats_raw)))) : [];

                if ($t_title !== '' || $t_period !== '' || $t_badge !== '' || $t_btn !== '' || $t_desc !== '' || !empty($t_feats)) {
                    $translations[$al] = [
                        'title' => $t_title,
                        'period' => $t_period,
                        'badge' => $t_badge,
                        'button_text' => $t_btn,
                        'description' => $t_desc,
                        'features' => $t_feats
                    ];
                } else {
                    unset($translations[$al]);
                }
            }

            $data['pricing'][$found_idx]['title'] = $title;
            $data['pricing'][$found_idx]['price'] = $price;
            $data['pricing'][$found_idx]['period'] = trim($_POST['period'] ?? '');
            $data['pricing'][$found_idx]['badge'] = trim($_POST['badge'] ?? '');
            $data['pricing'][$found_idx]['highlighted'] = !empty($_POST['highlighted']);
            $data['pricing'][$found_idx]['button_text'] = trim($_POST['button_text'] ?? 'Jetzt anfragen');
            $data['pricing'][$found_idx]['button_link'] = trim($_POST['button_link'] ?? '#contact');
            $data['pricing'][$found_idx]['description'] = trim($_POST['description'] ?? '');
            $data['pricing'][$found_idx]['features'] = $features;
            $data['pricing'][$found_idx]['translations'] = $translations;

            if (save_data($dataFile, $data)) {
                $success_msg = __a('admin.msg.pricing_updated', 'Preispaket „{title}“ erfolgreich aktualisiert!', null, ['title' => htmlspecialchars($title)]);
            } else {
                $error_msg = __a('admin.msg.pricing_save_error', 'Fehler beim Speichern des Preispakets.');
            }

        } elseif ($action === 'delete_pricing_plan') {
            $plan_id = $_POST['id'] ?? '';
            $orig_count = count($data['pricing']);
            $data['pricing'] = array_values(array_filter($data['pricing'], function($p) use ($plan_id) {
                return (string)($p['id'] ?? '') !== (string)$plan_id;
            }));

            if (count($data['pricing']) < $orig_count) {
                if (save_data($dataFile, $data)) {
                    $success_msg = __a('admin.msg.pricing_deleted', 'Preispaket gelöscht.');
                } else {
                    $error_msg = __a('admin.msg.save_error', 'Fehler beim Speichern.');
                }
            } else {
                $error_msg = __a('admin.msg.pricing_not_found', 'Preispaket nicht gefunden.');
            }
        }
    }

}
