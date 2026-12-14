<?php
/**
 * ============================================================================
 * WeaveCMS – QuickActionManager (Phase 26)
 * ============================================================================
 * Benutzerdefinierte Dashboard-Schnellzugriffe & Quick-Actions (Custom Action-Hub):
 * - Strukturierter System-Aktionskatalog aller CMS-Funktionen
 * - Vordefinierte Workflow-Profile (Presets) für Redakteur, Admin, Allrounder & Minimalist
 * - Benutzerbezogene Persistenz und rollenbasierte Filterung (RBAC)
 * - Interaktives Konfigurations-Modal mit Live-Suche, Sortierung und 1-Klick-Presets
 * - Modernes responsives Kachel-Grid mit dynamischen Badges
 * ============================================================================
 */

require_once __DIR__ . '/UserManager.php';

require_once __DIR__ . '/quickactions/QuickActionCatalogTrait.php';

class QuickActionManager {
    use QuickActionCatalogTrait;

    /**
     * Prüft, ob eine optionale Bedingung (z. B. Plugin aktiv) erfüllt ist.
     * @param string $condition
     * @return bool
     */
    protected static function checkCondition(string $condition): bool {
        $root = dirname(__DIR__, 2);
        switch ($condition) {
            case 'plugin_forum':
                return file_exists($root . '/plugins/weave-forum/plugin.php');
            case 'plugin_shop':
                return file_exists($root . '/plugins/shop/plugin.php');
            case 'plugin_inventory':
                return file_exists($root . '/plugins/inventory/plugin.php');
            case 'plugin_fleamarket':
                return file_exists($root . '/plugins/weave-fleamarket/plugin.php');
            default:
                return true;
        }
    }

    /**
     * Ermittelt die aktiven und berechtigten Schnellzugriffe für den aktuellen Benutzer.
     * @param array $curUser
     * @param array $data
     * @return array
     */
    public static function getUserQuickActions(array $curUser, array $data): array {
        $catalog = self::getCatalog();
        $userRole = $curUser['role'] ?? UserManager::ROLE_ADMIN;
        $userId = $curUser['id'] ?? 'usr_superadmin';

        // 1. Gespeicherte IDs ermitteln (Benutzerkonto -> Globale Settings -> Standard-Preset)
        $actionIds = [];
        if (!empty($curUser['quickactions']) && is_array($curUser['quickactions'])) {
            $actionIds = $curUser['quickactions'];
        } elseif (!empty($data['settings']['dashboard_quickactions'][$userId]) && is_array($data['settings']['dashboard_quickactions'][$userId])) {
            $actionIds = $data['settings']['dashboard_quickactions'][$userId];
        } elseif (!empty($data['settings']['dashboard_quickactions_default']) && is_array($data['settings']['dashboard_quickactions_default'])) {
            $actionIds = $data['settings']['dashboard_quickactions_default'];
        } else {
            $actionIds = self::getDefaultActionIds($userRole);
        }

        // 2. Aktionen validieren und RBAC-Prüfung anwenden
        $resolved = [];
        foreach ($actionIds as $id) {
            if (!isset($catalog[$id])) {
                continue;
            }
            $act = $catalog[$id];

            // Rollenprüfung (min_role)
            if (!self::hasRoleAccess($userRole, $act['min_role'])) {
                continue;
            }

            // Tab-Zugriffsprüfung
            if (!empty($act['target']) && strpos($act['target'], 'tab-') === 0) {
                if (!UserManager::canAccessTab($act['target'], $userRole)) {
                    continue;
                }
            }

            // Bedingungsprüfung (z. B. installierte Plugins)
            if (!empty($act['condition']) && !self::checkCondition($act['condition'])) {
                continue;
            }

            // Dynamische Badges ermitteln
            $act['badge'] = null;
            if (!empty($act['badge_key'])) {
                if ($act['badge_key'] === 'inbox_unread') {
                    $unread = class_exists('ContactInbox') ? ContactInbox::countNew() : 0;
                    if ($unread > 0) {
                        $act['badge'] = [
                            'text'  => (string)$unread,
                            'color' => '#d97706',
                            'title' => (function_exists('__a') ? __a('admin.qa.unread_badge', '{count} ungelesene Nachricht(en)', null, ['count' => $unread]) : "{$unread} ungelesene Nachricht(en)")
                        ];
                    }
                }
            }

            $resolved[] = $act;
        }

        return $resolved;
    }

    /**
     * Prüft, ob eine Benutzerrolle die erforderliche Mindestrolle erfüllt.
     * Hierarchie: admin > moderator > editor
     * @param string $curRole
     * @param string $minRole
     * @return bool
     */
    public static function hasRoleAccess(string $curRole, string $minRole): bool {
        if ($curRole === UserManager::ROLE_ADMIN) {
            return true;
        }
        if ($curRole === UserManager::ROLE_MODERATOR) {
            return ($minRole === UserManager::ROLE_MODERATOR || $minRole === UserManager::ROLE_EDITOR);
        }
        if ($curRole === UserManager::ROLE_EDITOR) {
            return ($minRole === UserManager::ROLE_EDITOR);
        }
        return false;
    }

    /**
     * Speichert die ausgewählten Schnellzugriffe für den Benutzer.
     * @param string $userId
     * @param array $actionIds
     * @param string $dataFile
     * @param array &$data
     * @return bool
     */
    public static function saveUserQuickActions(string $userId, array $actionIds, string $dataFile, array &$data): bool {
        $catalog = self::getCatalog();
        $validIds = [];

        foreach ($actionIds as $id) {
            $cleanId = trim((string)$id);
            if (isset($catalog[$cleanId]) && !in_array($cleanId, $validIds, true)) {
                $validIds[] = $cleanId;
            }
        }

        if (empty($validIds)) {
            $validIds = self::getDefaultActionIds(UserManager::ROLE_ADMIN);
        }

        // Im Benutzerdatensatz speichern
        if (!empty($data['users']) && is_array($data['users'])) {
            foreach ($data['users'] as &$u) {
                if (($u['id'] ?? '') === $userId) {
                    $u['quickactions'] = $validIds;
                    break;
                }
            }
        }

        // Im Settings-Array speichern
        if (!isset($data['settings'])) {
            $data['settings'] = [];
        }
        if (!isset($data['settings']['dashboard_quickactions']) || !is_array($data['settings']['dashboard_quickactions'])) {
            $data['settings']['dashboard_quickactions'] = [];
        }
        $data['settings']['dashboard_quickactions'][$userId] = $validIds;

        // Falls Superadmin/Admin, auch als globaler Standard
        $curUser = UserManager::getCurrentUser($data);
        if (($curUser['role'] ?? '') === UserManager::ROLE_ADMIN) {
            $data['settings']['dashboard_quickactions_default'] = $validIds;
        }

        return (bool)save_data($dataFile, $data);
    }

    /**
     * Setzt die Schnellzugriffe für einen Benutzer auf den Rollen-Standard zurück.
     * @param string $userId
     * @param string $role
     * @param string $dataFile
     * @param array &$data
     * @return bool
     */
    public static function resetUserQuickActions(string $userId, string $role, string $dataFile, array &$data): bool {
        $defaultIds = self::getDefaultActionIds($role);
        return self::saveUserQuickActions($userId, $defaultIds, $dataFile, $data);
    }

    /**
     * Rendert das Kachel-Widget für das Dashboard.
     * @param array $curUser
     * @param array $data
     * @return void
     */
    public static function renderDashboardWidget(array $curUser, array $data): void {
        $actions = self::getUserQuickActions($curUser, $data);

        require __DIR__ . '/quickactions/widget_view.php';
    }

    /**
     * Rendert das interaktive Konfigurations-Modal.
     * @param array $curUser
     * @param array $data
     * @param string $csrfToken
     * @return void
     */
    public static function renderConfigModal(array $curUser, array $data, string $csrfToken): void {
        $catalog = self::getCatalog();
        $categories = self::getCategories();
        $presets = self::getPresets();
        $currentActions = self::getUserQuickActions($curUser, $data);
        $currentIds = array_column($currentActions, 'id');
        $userRole = $curUser['role'] ?? UserManager::ROLE_ADMIN;

        $defaultIds = self::getDefaultActionIds($userRole);
        require __DIR__ . '/quickactions/modal_view.php';
    }
}
