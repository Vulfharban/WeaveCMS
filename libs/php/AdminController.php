<?php
/**
 * ============================================================================
 * WeaveCMS – Administrations-Controller & POST-Aktions-Dispatcher
 * ============================================================================
 * Kapselt alle Verwaltungsoperationen des Backends:
 * - Design- und Darstellungseinstellungen
 * - Sektionsverwaltung und Sortierung
 * - Postfachverwaltung (Kontaktanfragen)
 * - Speicher-Migration (JSON <-> MySQL)
 * - SEO- und Social-Sharing-Konfiguration
 * - Admin-Sicherheit (Passwort, PIN, Captcha, SMTP)
 * - 1-Klick-Backups und Systemwiederherstellung
 * - Galerie, Kategorien und Sortierung
 * - Kurse, Termine und Impressionen
 *
 * @package WeaveCMS\Admin
 */

require_once __DIR__ . '/ContactInbox.php';
require_once __DIR__ . '/Mailer.php';
require_once __DIR__ . '/BackupManager.php';
require_once __DIR__ . '/SectionManager.php';
require_once __DIR__ . '/storage/StorageManager.php';
require_once __DIR__ . '/RevisionManager.php';
require_once __DIR__ . '/ApiTokenManager.php';
require_once __DIR__ . '/WebhookManager.php';
require_once __DIR__ . '/GalleryHelper.php';

require_once __DIR__ . '/admin/AdminSystemTrait.php';
require_once __DIR__ . '/admin/AdminSettingsTrait.php';
require_once __DIR__ . '/admin/AdminContentTrait.php';

class AdminController {
    use AdminSystemTrait;
    use AdminSettingsTrait;
    use AdminContentTrait;

    /**
     * Ermittelt den absoluten Pfad zur WeaveCMS-Wurzel.
     * @return string
     */
    public static function rootPath(): string {
        return dirname(__DIR__, 2);
    }

    /**
     * Hauptmethode zur Verarbeitung aller eingehenden POST-Aktionen im Admin-Bereich.
     *
     * @param string $dataFile Pfad zur data.json
     * @param array &$data Referenz auf das globale Datenarray
     * @param string $csrfToken Aktives CSRF-Sitzungstoken
     * @return array ['success_msg' => string, 'error_msg' => string, 'active_tab' => string]
     */
    public static function handlePost(string $dataFile, array &$data, string $csrfToken): array {
        $success_msg = '';
        $error_msg = '';
        $active_tab = !empty($_GET['tab']) 
            ? preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)$_GET['tab']) 
            : (!empty($_GET['edit_lang']) ? 'tab-texts' : 'tab-dashboard');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            return [
                'success_msg' => $success_msg,
                'error_msg' => $error_msg,
                'active_tab' => $active_tab
            ];
        }

        // WAF-Schutz: UTF-8-Base64-kodierte Formularfelder global wiederherstellen
        if (!empty($_POST['waf_encoded'])) {
            foreach ($_POST as $k => $v) {
                if (is_string($k) && str_ends_with($k, '_b64') && is_string($v)) {
                    $origKey = substr($k, 0, -4);
                    $decoded = base64_decode($v, true);
                    if ($origKey !== '' && $decoded !== false) {
                        $_POST[$origKey] = $decoded;
                    }
                    unset($_POST[$k]);
                }
            }
            unset($_POST['waf_encoded']);
        }

        $action = $_POST['action'] ?? '';

        // CSRF-Schutz: Token validieren
        if (!isset($_POST['login'])) {
            $submitted_csrf = $_POST['csrf_token'] ?? '';
            if (empty($submitted_csrf) || !hash_equals($csrfToken, $submitted_csrf)) {
                return [
                    'success_msg' => '',
                    'error_msg' => 'Sicherheitswarnung (CSRF): Ungültiges oder abgelaufenes Sicherheits-Token. Die Aktion wurde abgebrochen.',
                    'active_tab' => $active_tab
                ];
            }
        }

        // Automatische Reiter-Ermittlung anhand des Aktionsnamens
        $active_tab = self::determineActiveTab($action);

        // RBAC-Berechtigungsprüfung auf Serverebene (Phase 10.5)
        $cur_user = UserManager::getCurrentUser($data);
        if (!UserManager::canExecuteAction($action, $cur_user['role'])) {
            SecurityManager::logEvent('AUTH_UNAUTHORIZED', "Unbefugter Aufruf von '{$action}' durch '{$cur_user['username']}' (Rolle: {$cur_user['role']})", 'WARNING');
            return [
                'success_msg' => '',
                'error_msg' => 'Fehlende Berechtigung: Deine Benutzerrolle erlaubt diese Aktion nicht.',
                'active_tab' => $active_tab
            ];
        }

        switch ($action) {
            case 'create_user':
            case 'update_user':
            case 'delete_user':
            case 'set_user_language':
                self::handleUserAction($action, $dataFile, $data, $success_msg, $error_msg);
                break;

            case 'toggle_plugin':
            case 'save_plugin_settings':
            case 'sync_missing_plugins':
            case 'sync_plugin_schemas':
            case 'update_plugin':
            case 'check_plugin_update':
                self::handlePluginAction($action, $dataFile, $data, $success_msg, $error_msg);
                break;

            case 'update_display':
                self::handleDisplaySettings($dataFile, $data, $success_msg, $error_msg);
                break;

            case 'update_design':
                self::handleDesignSettings($dataFile, $data, $success_msg, $error_msg);
                break;

            case 'update_settings':
                self::handleSettings($dataFile, $data, $success_msg, $error_msg);
                break;

            case 'inbox_set_status':
            case 'inbox_delete':
                self::handleInbox($action, $success_msg, $error_msg);
                break;

            case 'dismiss_welcome':
                self::handleDismissWelcome($dataFile, $data);
                break;

            case 'move_section':
            case 'toggle_section_visibility':
            case 'update_section':
            case 'sync_sections_pool':
                self::handleSectionAction($action, $dataFile, $data, $success_msg, $error_msg);
                break;

            case 'migrate_storage_engine':
                self::handleStorageMigration($dataFile, $data, $success_msg, $error_msg);
                break;

            case 'update_seo':
                self::handleSeo($dataFile, $data, $success_msg, $error_msg);
                break;

            case 'update_credentials':
                self::handleCredentials($dataFile, $data, $success_msg, $error_msg);
                break;

            case 'update_security':
                self::handleSecurity($dataFile, $data, $success_msg, $error_msg);
                break;

            case 'test_smtp':
                self::handleSmtpTest($data, $success_msg, $error_msg);
                break;

            case 'create_backup':
            case 'restore_backup':
            case 'upload_restore':
            case 'delete_backup':
            case 'build_release_package':
                self::handleBackupAction($action, $dataFile, $data, $success_msg, $error_msg);
                break;

            case 'run_core_update':
                self::handleCoreUpdate($dataFile, $data, $success_msg, $error_msg);
                break;

            case 'save_quickactions':
            case 'reset_quickactions':
                self::handleQuickActions($action, $dataFile, $data, $success_msg, $error_msg);
                break;

            case 'add_category':
            case 'delete_category':
                self::handleCategoryAction($action, $dataFile, $data, $success_msg, $error_msg);
                break;

            case 'update_texts':
                self::handleTexts($dataFile, $data, $success_msg, $error_msg);
                break;

            case 'update_impressum':
                self::handleImpressum($dataFile, $data, $success_msg, $error_msg);
                break;

            case 'add_gallery':
            case 'edit_gallery':
            case 'delete_gallery':
            case 'reorder_gallery':
            case 'delete_demo_gallery':
                self::handleGalleryAction($action, $dataFile, $data, $success_msg, $error_msg);
                break;

            case 'add_course':
            case 'edit_course':
            case 'delete_course':
            case 'update_course_safety':
                self::handleCourseAction($action, $dataFile, $data, $success_msg, $error_msg);
                break;

            case 'add_past_course_image':
            case 'edit_past_course_image':
            case 'reorder_past_courses':
            case 'delete_past_course_image':
                self::handlePastCourseAction($action, $dataFile, $data, $success_msg, $error_msg);
                break;

            case 'add_blog_post':
            case 'edit_blog_post':
            case 'delete_blog_post':
            case 'toggle_blog_status':
                self::handleBlogAction($action, $dataFile, $data, $success_msg, $error_msg);
                break;

            case 'add_page':
            case 'edit_page':
            case 'delete_page':
                self::handlePageAction($action, $dataFile, $data, $success_msg, $error_msg);
                break;

            case 'add_faq':
            case 'edit_faq':
            case 'delete_faq':
                self::handleFaqAction($action, $dataFile, $data, $success_msg, $error_msg);
                break;

            case 'add_team_member':
            case 'edit_team_member':
            case 'delete_team_member':
                self::handleTeamAction($action, $dataFile, $data, $success_msg, $error_msg);
                break;

            case 'add_download':
            case 'edit_download':
            case 'delete_download':
            case 'reset_download_counter':
            case 'set_downloads_sort_mode':
            case 'move_download':
                self::handleDownloadAction($action, $dataFile, $data, $success_msg, $error_msg);
                break;

            case 'add_pricing_plan':
            case 'edit_pricing_plan':
            case 'delete_pricing_plan':
                self::handlePricingAction($action, $dataFile, $data, $success_msg, $error_msg);
                break;

            case 'apply_project_preset':
                self::handleApplyPreset($dataFile, $data, $success_msg, $error_msg);
                break;

            case 'save_custom_fields_def':
                self::handleCustomFieldsDefAction($dataFile, $data, $success_msg, $error_msg);
                break;

            case 'create_api_token':
            case 'delete_api_token':
            case 'toggle_api_token':
            case 'add_webhook':
            case 'delete_webhook':
            case 'toggle_webhook':
            case 'test_webhook':
            case 'retry_webhook':
            case 'clear_webhook_logs':
                self::handleApiWebhookAction($action, $dataFile, $data, $success_msg, $error_msg);
                break;
        }

        return [
            'success_msg' => $success_msg,
            'error_msg' => $error_msg,
            'active_tab' => $active_tab
        ];
    }

    /**
     * Ermittelt den Ziel-Tab basierend auf dem Aktions-Schlüsselwort.
     *
     * @param string $action
     * @return string
     */
    public static function determineActiveTab(string $action): string {
        if (!empty($_POST['target_tab']) && is_string($_POST['target_tab'])) {
            return trim($_POST['target_tab']);
        }
        if ($action === 'apply_project_preset' || $action === 'run_core_update' || $action === 'save_quickactions' || $action === 'reset_quickactions') {
            return 'tab-dashboard';
        }
        if (strpos($action, 'shop') !== false || strpos($action, 'webtrees') !== false || strpos($action, 'inventory') !== false || strpos($action, 'inv_') !== false) {
            return 'tab-plugins';
        }
        if (strpos($action, 'blog') !== false) {
            return 'tab-blog';
        } elseif (strpos($action, 'page') !== false) {
            return 'tab-pages';
        } elseif (strpos($action, 'faq') !== false) {
            return 'tab-faqs';
        } elseif (strpos($action, 'team') !== false) {
            return 'tab-team';
        } elseif (strpos($action, 'download') !== false) {
            return 'tab-downloads';
        } elseif (strpos($action, 'pricing') !== false) {
            return 'tab-pricing';
        } elseif (strpos($action, 'inbox') !== false) {
            return 'tab-inbox';
        } elseif (strpos($action, 'gallery') !== false || strpos($action, 'category') !== false) {
            return 'tab-gallery';
        } elseif (strpos($action, 'past') !== false) {
            return 'tab-past';
        } elseif (strpos($action, 'course') !== false) {
            return 'tab-courses';
        } elseif (strpos($action, 'seo') !== false) {
            return 'tab-seo';
        } elseif (
            strpos($action, 'security') !== false || 
            strpos($action, 'smtp') !== false || 
            strpos($action, 'credentials') !== false || 
            strpos($action, 'backup') !== false || 
            strpos($action, 'restore') !== false || 
            strpos($action, 'migrate') !== false ||
            strpos($action, 'token') !== false ||
            strpos($action, 'webhook') !== false
        ) {
            return 'tab-security';
        } elseif (strpos($action, 'plugin') !== false) {
            return 'tab-plugins';
        } elseif (strpos($action, 'display') !== false) {
            return 'tab-display';
        } elseif (strpos($action, 'design') !== false) {
            return 'tab-design';
        } elseif (strpos($action, 'settings') !== false) {
            return 'tab-display';
        } elseif (strpos($action, 'custom_fields') !== false) {
            return 'tab-settings';
        } elseif (strpos($action, 'contact') !== false || strpos($action, 'impressum') !== false) {
            return 'tab-impressum';
        } elseif (strpos($action, 'user') !== false) {
            return 'tab-users';
        } elseif (strpos($action, 'texts') !== false || strpos($action, 'section') !== false) {
            return 'tab-texts';
        }

        if (!empty($_GET['tab']) && is_string($_GET['tab'])) {
            return trim($_GET['tab']);
        }
        return 'tab-dashboard';
    }

}
