<?php
/**
 * System-, Plugin-, Benutzer-, Sektions-, Backup- und API/Webhook-Aktionen für AdminController.
 */
trait AdminSystemTrait {

    /**
     * Verarbeitet Plugin-Aktionen (Aktivieren, Deaktivieren, Konfiguration speichern) - Phase 13.
     */
    protected static function handlePluginAction(string $action, string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        $isSandbox = class_exists('SandboxManager') && SandboxManager::isDemoActive();

        if ($action === 'sync_missing_plugins') {
            if ($isSandbox) {
                $error_msg = __a('admin.msg.sandbox_updates_disabled', '⚠️ Plugin-Synchronisation ist im Sandbox- / Demo-Modus aus Sicherheitsgründen deaktiviert.');
                return;
            }
            if (class_exists('CoreUpdater')) {
                $res = CoreUpdater::syncMissingOfficialPlugins();
                if ($res['success']) {
                    $success_msg = '✓ ' . htmlspecialchars($res['message']);
                } else {
                    $error_msg = htmlspecialchars($res['message']);
                }
            } else {
                $error_msg = __a('admin.msg.core_updater_unavailable', 'CoreUpdater-Klasse nicht verfügbar.');
            }
            return;
        }

        if ($action === 'sync_plugin_schemas') {
            if ($isSandbox) {
                $error_msg = __a('admin.msg.sandbox_updates_disabled', '⚠️ Schema-Synchronisation ist im Sandbox- / Demo-Modus aus Sicherheitsgründen deaktiviert.');
                return;
            }
            if (class_exists('PluginSchemaManager')) {
                $results = PluginSchemaManager::ensureAllPluginSchemas($data, false);
                $okCount = count(array_filter($results, static fn(array $r): bool => !empty($r['success'])));
                $errList = [];
                foreach ($results as $pSlug => $r) {
                    if (empty($r['success']) && !empty($r['errors'])) {
                        $errList[] = $pSlug . ': ' . implode(', ', (array)$r['errors']);
                    }
                }
                if (empty($errList)) {
                    $success_msg = __a('admin.plugins.schema_sync_success', '✓ Alle {count} Plugin-Schemas und Datenbanktabellen erfolgreich geprüft & aktualisiert.', null, ['count' => $okCount]);
                } else {
                    $error_msg = __a('admin.plugins.schema_sync_error', 'Schema-Prüfung mit Hinweisen ({ok} OK): {errors}', null, ['ok' => $okCount, 'errors' => htmlspecialchars(implode(' | ', $errList))]);
                }
            } else {
                $error_msg = 'PluginSchemaManager nicht verfügbar.';
            }
            return;
        }

        $slug = preg_replace('/[^a-z0-9_-]/', '', strtolower($_POST['plugin_slug'] ?? ''));
        if (empty($slug)) {
            $error_msg = __a('admin.msg.invalid_plugin_slug', 'Ungültige Plugin-Kennung.');
            return;
        }

        if ($action === 'update_plugin') {
            if ($isSandbox) {
                $error_msg = __a('admin.msg.sandbox_updates_disabled', '⚠️ Plugin-Updates sind im Sandbox- / Demo-Modus aus Sicherheitsgründen deaktiviert.');
                return;
            }
            if (!class_exists('PluginUpdater')) {
                require_once dirname(__DIR__) . '/PluginUpdater.php';
            }
            $res = PluginUpdater::run($slug, null, $data);
            if ($res['success']) {
                $success_msg = '✓ ' . htmlspecialchars($res['message']);
            } else {
                $error_msg = htmlspecialchars($res['message']);
            }
            return;
        }

        if ($action === 'check_plugin_update') {
            if (class_exists('UpdateManager')) {
                $res = UpdateManager::checkSinglePluginUpdate($slug, null, true);
                if ($res && !empty($res['update_available'])) {
                    $success_msg = __a('admin.msg.plugin_update_avail', '✓ Neues Update für Plugin \'{name}\' verfügbar: v{version}!', null, ['name' => $res['name'], 'version' => $res['latest_version']]);
                } elseif ($res) {
                    $success_msg = __a('admin.msg.plugin_up_to_date', '✓ Plugin \'{name}\' (v{version}) ist auf dem neuesten Stand.', null, ['name' => $res['name'], 'version' => $res['installed_version']]);
                } else {
                    $error_msg = __a('admin.msg.plugin_no_repo', 'Für das Plugin \'{slug}\' ist kein Update-Repository (github_repo) in plugin.json hinterlegt.', null, ['slug' => $slug]);
                }
            } else {
                $error_msg = __a('admin.msg.update_manager_unavailable', 'UpdateManager-Klasse nicht verfügbar.');
            }
            return;
        }

        if ($action === 'toggle_plugin') {
            $targetState = (int)($_POST['target_state'] ?? 0);
            if ($targetState === 1) {
                $res = PluginManager::activatePlugin($slug, $data);
            } else {
                $res = PluginManager::deactivatePlugin($slug, $data);
            }

            if ($res['success']) {
                save_data($dataFile, $data);
                $success_msg = $res['message'];
            } else {
                $error_msg = $res['message'];
            }
        } elseif ($action === 'save_plugin_settings') {
            $res = PluginManager::savePluginConfig($slug, $_POST, $data);
            if ($res['success']) {
                save_data($dataFile, $data);
                $success_msg = $res['message'];
            } else {
                $error_msg = $res['message'];
            }
        }
    }

    /**
     * Verarbeitet Benutzer-Aktionen (Anlegen, Aktualisieren, Löschen) - Phase 10.
     */
    protected static function handleUserAction(string $action, string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        if ($action === 'create_user') {
            $username = trim($_POST['new_username'] ?? '');
            $email = trim($_POST['new_email'] ?? '');
            $password = trim($_POST['new_password'] ?? '');
            $role = trim($_POST['new_role'] ?? UserManager::ROLE_EDITOR);
            $pin = trim($_POST['new_pin'] ?? '');
            $adminLang = trim($_POST['new_admin_lang'] ?? 'de');

            $res = UserManager::createUser($data, $username, $email, $password, $role, $pin, $adminLang);
            if ($res['success']) {
                save_data($dataFile, $data);
                $success_msg = $res['message'];
            } else {
                $error_msg = $res['message'];
            }
        } elseif ($action === 'update_user') {
            $id = trim($_POST['user_id'] ?? '');
            $fields = [
                'email'  => trim($_POST['edit_email'] ?? ''),
                'role'   => trim($_POST['edit_role'] ?? ''),
                'active' => isset($_POST['edit_active']) ? (int)$_POST['edit_active'] : 1
            ];
            if (isset($_POST['edit_admin_lang'])) {
                $fields['admin_lang'] = trim($_POST['edit_admin_lang']);
            }
            if (!empty($_POST['edit_password'])) {
                $fields['new_password'] = trim($_POST['edit_password']);
            }
            if (isset($_POST['edit_pin'])) {
                $fields['new_pin'] = trim($_POST['edit_pin']);
            }
            if (!empty($_POST['edit_reset_2fa'])) {
                $fields['reset_2fa'] = true;
            }

            $res = UserManager::updateUser($data, $id, $fields);
            if ($res['success']) {
                save_data($dataFile, $data);
                $success_msg = $res['message'];
            } else {
                $error_msg = $res['message'];
            }
        } elseif ($action === 'set_user_language') {
            $targetLang = strtolower(trim($_POST['admin_lang'] ?? ''));
            if (in_array($targetLang, ['de', 'en'], true)) {
                $cur = UserManager::getCurrentUser($data);
                $res = UserManager::updateUser($data, $cur['id'], ['admin_lang' => $targetLang]);
                if ($res['success']) {
                    save_data($dataFile, $data);
                    $success_msg = __a('admin.users.lang_saved', 'Bevorzugte Backend-Sprache erfolgreich gespeichert.');
                } else {
                    $error_msg = $res['message'];
                }
            } else {
                $error_msg = __a('admin.msg.invalid_language', 'Ungültige Sprachauswahl.');
            }
        } elseif ($action === 'delete_user') {
            $id = trim($_POST['user_id'] ?? '');
            $res = UserManager::deleteUser($data, $id);
            if ($res['success']) {
                save_data($dataFile, $data);
                $success_msg = $res['message'];
            } else {
                $error_msg = $res['message'];
            }
        }
    }


    /**
     * Verarbeitet Kontaktanfragen im Postfach (Status ändern, löschen).
     */
    protected static function handleInbox(string $action, string &$success_msg, string &$error_msg): void {
        if ($action === 'inbox_set_status') {
            if (ContactInbox::setStatus($_POST['id'] ?? '', $_POST['status'] ?? '')) {
                $success_msg = __a('admin.msg.inquiry_status_updated', 'Status der Anfrage aktualisiert.');
            } else {
                $error_msg = __a('admin.msg.inquiry_status_error', 'Status konnte nicht aktualisiert werden.');
            }
        } elseif ($action === 'inbox_delete') {
            if (ContactInbox::delete($_POST['id'] ?? '')) {
                $success_msg = __a('admin.msg.inquiry_deleted', 'Anfrage gelöscht.');
            } else {
                $error_msg = __a('admin.msg.inquiry_not_found', 'Anfrage nicht gefunden.');
            }
        }
    }

    /**
     * Schließt das Willkommens-Modal nach der Installation.
     */
    protected static function handleDismissWelcome(string $dataFile, array &$data): void {
        $data['settings']['welcome_shown'] = true;
        save_data($dataFile, $data);
        if (isset($_POST['ajax']) && $_POST['ajax'] === '1') {
            header('Content-Type: application/json');
            echo json_encode(['success' => true]);
            exit;
        }
        header('Location: ./');
        exit;
    }

    /**
     * Verarbeitet Sektions-Reihenfolge und Sichtbarkeiten.
     */
    protected static function handleSectionAction(string $action, string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        if ($action === 'sync_sections_pool') {
            $active_ids = isset($_POST['active_ids']) && is_array($_POST['active_ids']) ? $_POST['active_ids'] : [];
            $inactive_ids = isset($_POST['inactive_ids']) && is_array($_POST['inactive_ids']) ? $_POST['inactive_ids'] : [];

            if (SectionManager::syncPoolAndOrder($data, $active_ids, $inactive_ids)) {
                if (save_data($dataFile, $data)) {
                    if (!empty($_POST['is_ajax'])) {
                        header('Content-Type: application/json; charset=utf-8');
                        $active_types = [];
                        foreach ($data['sections'] as $s) {
                            if (!empty($s['visible'])) {
                                $active_types[] = $s['type'] ?? $s['id'];
                            }
                        }
                        echo json_encode([
                            'success' => true,
                            'message' => 'Seiten-Aufbau und Modul-Pool erfolgreich aktualisiert!',
                            'active_types' => $active_types
                        ]);
                        exit;
                    }
                    $success_msg = __a('admin.msg.layout_pool_updated', 'Seiten-Aufbau und Modul-Pool erfolgreich aktualisiert!');
                } else {
                    if (!empty($_POST['is_ajax'])) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => false, 'error' => 'Fehler beim Speichern der Daten.']);
                        exit;
                    }
                    $error_msg = __a('admin.msg.data_save_error', 'Fehler beim Speichern der Daten.');
                }
            } else {
                if (!empty($_POST['is_ajax'])) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['success' => false, 'error' => 'Fehler beim Verarbeiten des Modul-Pools.']);
                    exit;
                }
                $error_msg = __a('admin.msg.pool_process_error', 'Fehler beim Verarbeiten des Modul-Pools.');
            }
            return;
        }

        $sec_id = $_POST['section_id'] ?? '';
        if ($action === 'move_section') {
            $dir = $_POST['direction'] ?? 'up';
            if (SectionManager::moveSection($data, $sec_id, $dir)) {
                if (save_data($dataFile, $data)) {
                    $success_msg = __a('admin.msg.section_order_updated', 'Sektions-Reihenfolge erfolgreich aktualisiert!');
                } else {
                    $error_msg = __a('admin.msg.order_save_error', 'Fehler beim Speichern der Reihenfolge.');
                }
            } else {
                $error_msg = __a('admin.msg.section_move_error', 'Sektion konnte nicht verschoben werden.');
            }
        } elseif ($action === 'toggle_section_visibility') {
            if (SectionManager::setVisibility($data, $sec_id)) {
                if (save_data($dataFile, $data)) {
                    $success_msg = __a('admin.msg.section_visibility_updated', 'Sektions-Sichtbarkeit erfolgreich aktualisiert!');
                } else {
                    $error_msg = __a('admin.msg.visibility_save_error', 'Fehler beim Speichern der Sichtbarkeit.');
                }
            } else {
                $error_msg = __a('admin.msg.section_not_found', 'Sektion nicht gefunden.');
            }
        } elseif ($action === 'update_section') {
            $title = trim($_POST['title'] ?? '');
            $nav_label = trim($_POST['nav_label'] ?? '');
            $in_nav = !empty($_POST['in_nav']);

            // Mehrsprachige Menü- & Titelübersetzungen sammeln
            $active_langs = LanguageManager::getActiveLanguages($data);
            $primary_lang = LanguageManager::getPrimaryLanguage($data);
            $translations = [];

            // Bestehende Übersetzungen dieser Sektion erhalten
            if (!empty($data['sections']) && is_array($data['sections'])) {
                foreach ($data['sections'] as $s) {
                    if ($s['id'] === $sec_id && !empty($s['translations']) && is_array($s['translations'])) {
                        $translations = $s['translations'];
                        break;
                    }
                }
            }

            foreach ($active_langs as $lang) {
                if ($lang === $primary_lang) continue;
                $t_nav = trim($_POST['trans_' . $lang . '_nav_label'] ?? '');
                $t_title = trim($_POST['trans_' . $lang . '_title'] ?? '');
                if ($t_nav !== '' || $t_title !== '') {
                    $translations[$lang] = [
                        'nav_label' => $t_nav,
                        'title' => $t_title
                    ];
                } elseif (isset($_POST['trans_' . $lang . '_nav_label']) || isset($_POST['trans_' . $lang . '_title'])) {
                    unset($translations[$lang]);
                }
            }

            $placement = $_POST['placement'] ?? 'both';
            if (!in_array($placement, ['both', 'home', 'page'], true)) {
                $placement = 'both';
            }

            // Phase 19: Material-Icon
            $icon = trim($_POST['icon'] ?? '');

            if (SectionManager::updateSection($data, $sec_id, [
                'title' => $title,
                'nav_label' => $nav_label,
                'in_nav' => $in_nav,
                'placement' => $placement,
                'icon' => $icon,
                'translations' => $translations
            ])) {
                // Synchronisiere Sektionstitel in data['texts'] falls vorhanden
                $textKey = $sec_id . '_title';
                if (isset($data['texts'][$textKey]) && !empty($title)) {
                    $data['texts'][$textKey] = $title;
                }
                foreach ($translations as $tLang => $tVals) {
                    if (!empty($tVals['title'])) {
                        if (!isset($data['texts_i18n'][$tLang]) || !is_array($data['texts_i18n'][$tLang])) {
                            $data['texts_i18n'][$tLang] = [];
                        }
                        $data['texts_i18n'][$tLang][$textKey] = $tVals['title'];
                    }
                }
                if (save_data($dataFile, $data)) {
                    $success_msg = __a('admin.msg.section_title_updated', 'Sektion & Menü-Titel „{title}“ erfolgreich aktualisiert!', null, ['title' => htmlspecialchars($nav_label ?: $title)]);
                } else {
                    $error_msg = __a('admin.msg.section_save_error', 'Fehler beim Speichern der Sektion.');
                }
            } else {
                $error_msg = __a('admin.msg.section_not_found', 'Sektion nicht gefunden.');
            }
        }
    }

    /**
     * Führt eine 1-Klick-Speicher-Migration durch (JSON <-> MySQL).
     */
    protected static function handleStorageMigration(string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        if (class_exists('SandboxManager') && SandboxManager::isDemoActive()) {
            $error_msg = __a('admin.msg.sandbox_db_disabled', '⚠️ Speicher- und Datenbank-Migrationen sind im Sandbox- / Demo-Modus aus Sicherheitsgründen deaktiviert.');
            return;
        }

        $target_engine = trim($_POST['target_engine'] ?? 'json');
        $migrate_pin = trim($_POST['migrate_pin'] ?? '');

        if ($target_engine === 'json') {
            $res = StorageManager::migrateToJson($migrate_pin, $data);
            if ($res['success']) {
                $data = load_data($dataFile);
                $success_msg = '✓ ' . $res['message'];
            } else {
                $error_msg = $res['message'];
            }
        } elseif ($target_engine === 'mysql') {
            $dbParams = [
                'host' => trim($_POST['db_host'] ?? '127.0.0.1'),
                'port' => (int)($_POST['db_port'] ?? 3306),
                'database' => trim($_POST['db_name'] ?? 'weavecms'),
                'username' => trim($_POST['db_user'] ?? 'root'),
                'password' => (string)($_POST['db_pass'] ?? ''),
                'prefix' => trim($_POST['db_prefix'] ?? 'weave_'),
                'create_db' => !empty($_POST['create_db'])
            ];
            $res = StorageManager::migrateToMysql($migrate_pin, $dbParams, $data);
            if ($res['success']) {
                $data = load_data($dataFile);
                $success_msg = '✓ ' . $res['message'];
            } else {
                $error_msg = $res['message'];
            }
        } else {
            $error_msg = __a('admin.msg.invalid_storage_engine', 'Ungültige Ziel-Engine ausgewählt.');
        }
    }


    /**
     * Führt das 1-Klick-Core-Update aus (Phase 25). Nur für Administratoren (RBAC).
     */
    protected static function handleCoreUpdate(string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        if (class_exists('SandboxManager') && SandboxManager::isDemoActive()) {
            $error_msg = __a('admin.msg.sandbox_updates_disabled', '⚠️ Core-Updates sind im Sandbox- / Demo-Modus aus Sicherheitsgründen deaktiviert.');
            return;
        }

        $info = UpdateManager::checkCoreUpdate(true);
        $res = CoreUpdater::run($info);
        if ($res['success']) {
            $_SESSION['core_update_flash_success'] = '✓ ' . htmlspecialchars($res['message']);
            header('Location: index.php?tab=tab-dashboard');
            exit;
        } else {
            $error_msg = htmlspecialchars($res['message']);
        }
    }

    /**
     * Verarbeitet das Speichern und Zurücksetzen der benutzerdefinierten Dashboard-Schnellzugriffe (Phase 26).
     */
    protected static function handleQuickActions(string $action, string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        $curUser = UserManager::getCurrentUser($data);
        $userId = $curUser['id'] ?? 'usr_superadmin';
        $userRole = $curUser['role'] ?? UserManager::ROLE_ADMIN;

        if ($action === 'reset_quickactions') {
            if (QuickActionManager::resetUserQuickActions($userId, $userRole, $dataFile, $data)) {
                $success_msg = __a('admin.msg.qa_reset_ok', '✓ Schnellzugriffe wurden erfolgreich auf den Rollen-Standard zurückgesetzt!');
            } else {
                $error_msg = __a('admin.msg.qa_reset_error', 'Fehler beim Zurücksetzen der Schnellzugriffe.');
            }
            return;
        }

        $rawJson = $_POST['action_ids_json'] ?? '';
        $actionIds = json_decode((string)$rawJson, true);
        if (!is_array($actionIds)) {
            $actionIds = [];
        }

        if (QuickActionManager::saveUserQuickActions($userId, $actionIds, $dataFile, $data)) {
            $success_msg = __a('admin.msg.qa_saved_ok', '✓ Deine persönlichen Schnellzugriffe & Workflows wurden erfolgreich gespeichert!');
        } else {
            $error_msg = __a('admin.msg.qa_save_error', 'Fehler beim Speichern der Schnellzugriffe.');
        }
    }

    /**
     * Verarbeitet Backup-Erstellung, -Wiederherstellung, -Upload und -Löschung.
     */
    protected static function handleBackupAction(string $action, string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        if (class_exists('SandboxManager') && SandboxManager::isDemoActive()) {
            $error_msg = __a('admin.msg.sandbox_backup_disabled', '⚠️ Sicherungs-, Wiederherstellungs- und Release-Funktionen sind im Sandbox- / Demo-Modus aus Sicherheitsgründen deaktiviert.');
            return;
        }

        if ($action === 'create_backup') {
            $backup_type = $_POST['backup_type'] ?? 'full';
            $res = BackupManager::createBackup($backup_type, $data);
            if ($res['success']) {
                $success_msg = __a('admin.msg.backup_created', '✓ Sicherung "{file}" wurde erfolgreich im geschützten Ordner backups/ erstellt!', null, ['file' => htmlspecialchars($res['filename'])]);
            } else {
                $error_msg = 'Fehler beim Erstellen der Sicherung: ' . htmlspecialchars($res['error']);
            }
        } elseif ($action === 'restore_backup') {
            $file = $_POST['backup_file'] ?? '';
            $pin = trim($_POST['restore_pin'] ?? '');
            $res = BackupManager::restoreExistingBackup($file, $pin, $data);
            if ($res['success']) {
                $data = load_data($dataFile);
                $success_msg = __a('admin.msg.backup_restored', '✓ Sicherung "{file}" wurde erfolgreich wiederhergestellt! (Ein Notfall-Snapshot wurde vorab angelegt).', null, ['file' => htmlspecialchars($file)]);
            } else {
                $error_msg = htmlspecialchars($res['error']);
            }
        } elseif ($action === 'upload_restore') {
            $pin = trim($_POST['restore_pin'] ?? '');
            $res = BackupManager::restoreUploadedBackup($_FILES['backup_upload_file'] ?? null, $pin, $data);
            if ($res['success']) {
                $data = load_data($dataFile);
                $success_msg = __a('admin.msg.backup_upload_restored', '✓ Die hochgeladene Sicherung wurde erfolgreich wiederhergestellt! (Ein Notfall-Snapshot wurde vorab angelegt).');
            } else {
                $error_msg = htmlspecialchars($res['error']);
            }
        } elseif ($action === 'delete_backup') {
            $file = $_POST['backup_file'] ?? '';
            if (BackupManager::deleteBackup($file)) {
                $success_msg = __a('admin.msg.backup_deleted', 'Sicherungsdatei "{file}" wurde erfolgreich gelöscht.', null, ['file' => htmlspecialchars($file)]);
            } else {
                $error_msg = __a('admin.msg.backup_delete_error', 'Fehler beim Löschen der Sicherungsdatei.');
            }
        } elseif ($action === 'build_release_package') {
            $pkgType = ($_POST['package_type'] ?? 'full') === 'update' ? 'update' : 'full';
            $script = self::rootPath() . '/tools/build_release.php';
            if (file_exists($script)) {
                ob_start();
                $_GET['type'] = $pkgType;
                include $script;
                $out = ob_get_clean();
                $success_msg = __a('admin.msg.release_created', '✓ Distributions-Paket ({type}) erfolgreich generiert! Siehe Ordner releases/.', null, ['type' => strtoupper($pkgType)]);
            } else {
                $error_msg = __a('admin.msg.build_script_not_found', 'Build-Skript nicht gefunden.');
            }
        }
    }

    /**
     * Verarbeitet Hinzufügen und Entfernen von Galerie-Kategorien.
     */
    protected static function handleCategoryAction(string $action, string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        if (!isset($data['categories']) || !is_array($data['categories'])) {
            $data['categories'] = ['Korbwaren', 'Gartendeko', 'Sichtschutz', 'Sonstiges'];
        }

        if ($action === 'add_category') {
            $new_cat = trim($_POST['category_name'] ?? '');
            if (empty($new_cat)) {
                $error_msg = __a('admin.msg.category_name_required', 'Bitte gib einen Namen für die Kategorie ein.');
                return;
            }
            $exists = false;
            foreach ($data['categories'] as $c) {
                if (mb_strtolower($c, 'UTF-8') === mb_strtolower($new_cat, 'UTF-8')) {
                    $exists = true;
                    break;
                }
            }
            if (!$exists) {
                $data['categories'][] = $new_cat;
                if (save_data($dataFile, $data)) {
                    $success_msg = __a('admin.msg.category_created', 'Kategorie "{name}" erfolgreich angelegt!', null, ['name' => htmlspecialchars($new_cat)]);
                } else {
                    $error_msg = __a('admin.msg.category_save_error', 'Fehler beim Speichern der Kategorie.');
                }
            } else {
                $error_msg = __a('admin.msg.category_exists', 'Diese Kategorie existiert bereits.');
            }
        } elseif ($action === 'delete_category') {
            $del_cat = trim($_POST['category_name'] ?? '');
            if (!empty($del_cat)) {
                $pos = array_search($del_cat, $data['categories']);
                if ($pos !== false) {
                    array_splice($data['categories'], $pos, 1);
                    if (save_data($dataFile, $data)) {
                        $success_msg = __a('admin.msg.category_deleted', 'Kategorie "{name}" gelöscht. Zugeordnete Galerie-Elemente bleiben erhalten, werden aber im Frontend nicht mehr angezeigt.', null, ['name' => htmlspecialchars($del_cat)]);
                    } else {
                        $error_msg = __a('admin.msg.category_delete_error', 'Fehler beim Löschen der Kategorie.');
                    }
                } else {
                    $error_msg = __a('admin.msg.category_not_found', 'Kategorie nicht gefunden.');
                }
            }
        }
    }


    /**
     * Behandelt API-Token und Webhook-Aktionen (Phase 31).
     */
    protected static function handleApiWebhookAction(string $action, string $dataFile, array &$data, string &$success_msg, string &$error_msg): void {
        $isAjax = (!empty($_POST['ajax']) || (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'));

        if (class_exists('SandboxManager') && SandboxManager::isDemoActive()) {
            $error_msg = '⚠️ API-Tokens und Webhooks sind im Sandbox- / Demo-Modus aus Sicherheitsgründen deaktiviert.';
            if ($isAjax) {
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['success' => false, 'error' => $error_msg]);
                exit;
            }
            return;
        }

        switch ($action) {
            case 'create_api_token':
                $name = trim((string)($_POST['token_name'] ?? ''));
                $permissions = isset($_POST['token_scopes']) && is_array($_POST['token_scopes']) ? $_POST['token_scopes'] : ['*'];
                $res = ApiTokenManager::createToken($name, $permissions);
                if ($res['success']) {
                    $_SESSION['new_api_token_plain'] = $res['plain_token'];
                    $_SESSION['new_api_token_name'] = $res['token']['name'];
                    $success_msg = __a('admin.msg.api_token_created', 'API-Token erfolgreich erstellt!');
                    if ($isAjax) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => true, 'plain_token' => $res['plain_token'], 'token' => $res['token']]);
                        exit;
                    }
                } else {
                    $error_msg = __a('admin.msg.api_token_create_error', 'Fehler beim Erstellen des API-Tokens.');
                    if ($isAjax) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => false, 'error' => $error_msg]);
                        exit;
                    }
                }
                break;

            case 'delete_api_token':
                $id = trim((string)($_POST['token_id'] ?? ''));
                if (ApiTokenManager::deleteToken($id)) {
                    $success_msg = __a('admin.msg.api_token_deleted', 'API-Token erfolgreich gelöscht.');
                    if ($isAjax) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => true]);
                        exit;
                    }
                } else {
                    $error_msg = __a('admin.msg.api_token_not_found', 'API-Token nicht gefunden.');
                    if ($isAjax) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => false, 'error' => $error_msg]);
                        exit;
                    }
                }
                break;

            case 'toggle_api_token':
                $id = trim((string)($_POST['token_id'] ?? ''));
                if (ApiTokenManager::toggleToken($id)) {
                    $success_msg = __a('admin.msg.api_token_status_updated', 'Status des API-Tokens aktualisiert.');
                    if ($isAjax) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => true]);
                        exit;
                    }
                } else {
                    $error_msg = __a('admin.msg.api_token_not_found', 'API-Token nicht gefunden.');
                    if ($isAjax) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => false, 'error' => $error_msg]);
                        exit;
                    }
                }
                break;

            case 'add_webhook':
                $name = trim((string)($_POST['webhook_name'] ?? ''));
                $url = trim((string)($_POST['webhook_url'] ?? ''));
                $secret = trim((string)($_POST['webhook_secret'] ?? ''));
                $events = isset($_POST['webhook_events']) && is_array($_POST['webhook_events']) ? $_POST['webhook_events'] : ['*'];
                $res = WebhookManager::addWebhook($name, $url, $secret, $events);
                if ($res['success']) {
                    $success_msg = __a('admin.msg.webhook_created', 'Webhook erfolgreich angelegt!');
                    if ($isAjax) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => true, 'webhook' => $res['webhook']]);
                        exit;
                    }
                } else {
                    $error_msg = $res['error'] ?? 'Fehler beim Anlegen des Webhooks.';
                    if ($isAjax) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => false, 'error' => $error_msg]);
                        exit;
                    }
                }
                break;

            case 'delete_webhook':
                $id = trim((string)($_POST['webhook_id'] ?? ''));
                if (WebhookManager::deleteWebhook($id)) {
                    $success_msg = __a('admin.msg.webhook_deleted', 'Webhook gelöscht.');
                    if ($isAjax) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => true]);
                        exit;
                    }
                } else {
                    $error_msg = __a('admin.msg.webhook_not_found', 'Webhook nicht gefunden.');
                    if ($isAjax) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => false, 'error' => $error_msg]);
                        exit;
                    }
                }
                break;

            case 'toggle_webhook':
                $id = trim((string)($_POST['webhook_id'] ?? ''));
                if (WebhookManager::toggleWebhook($id)) {
                    $success_msg = __a('admin.msg.webhook_status_changed', 'Webhook-Status geändert.');
                    if ($isAjax) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => true]);
                        exit;
                    }
                } else {
                    $error_msg = __a('admin.msg.webhook_not_found', 'Webhook nicht gefunden.');
                    if ($isAjax) {
                        header('Content-Type: application/json; charset=utf-8');
                        echo json_encode(['success' => false, 'error' => $error_msg]);
                        exit;
                    }
                }
                break;

            case 'test_webhook':
                $id = trim((string)($_POST['webhook_id'] ?? ''));
                $res = WebhookManager::testWebhook($id);
                if ($res['success']) {
                    $success_msg = __a('admin.msg.webhook_ping_sent', 'Test-Ping erfolgreich gesendet! HTTP-Status: {code} ({ms} ms)', null, ['code' => $res['response_code'], 'ms' => $res['duration_ms']]);
                } else {
                    $code = $res['response_code'] ?? 0;
                    $err = $res['error'] ?? 'Verbindung fehlgeschlagen';
                    $error_msg = "Test-Ping fehlgeschlagen: {$err}" . ($code ? " (HTTP {$code})" : '');
                }
                if ($isAjax) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode($res);
                    exit;
                }
                break;

            case 'retry_webhook':
                $deliveryId = trim((string)($_POST['delivery_id'] ?? ''));
                $res = WebhookManager::retryDelivery($deliveryId);
                if ($res['success']) {
                    $success_msg = __a('admin.msg.webhook_retry_sent', 'Webhook-Wiederholung erfolgreich gesendet! HTTP-Status: {code} ({ms} ms)', null, ['code' => $res['response_code'], 'ms' => $res['duration_ms']]);
                } else {
                    $code = $res['response_code'] ?? 0;
                    $err = $res['error'] ?? 'Wiederholung fehlgeschlagen';
                    $error_msg = "Webhook-Wiederholung fehlgeschlagen: {$err}" . ($code ? " (HTTP {$code})" : '');
                }
                if ($isAjax) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode($res);
                    exit;
                }
                break;

            case 'clear_webhook_logs':
                WebhookManager::clearLogs();
                $success_msg = __a('admin.msg.webhook_log_cleared', 'Webhook-Lieferprotokoll geleert.');
                if ($isAjax) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['success' => true]);
                    exit;
                }
                break;
        }
    }
}
