<?php
/**
 * Frontend: Moderne Moderations- & Administrationszentrale (für Moderatoren & Administratoren)
 */
if (!defined('WEAVE_VERSION') && !defined('DEFAULT_ADMIN_PASSWORD')) {
    exit;
}

$currentUser = class_exists('ForumUserManager') ? ForumUserManager::getCurrentUser() : null;
$isMod = class_exists('ForumUserManager') ? ForumUserManager::userCan('moderate', $currentUser) : false;
$isForumAdmin = class_exists('ForumUserManager') ? ForumUserManager::userCan('admin', $currentUser) : false;

$t = static fn(string $key, string $default, array $params = []): string => function_exists('__')
    ? __($key, $default, null, $params)
    : str_replace(array_map(static fn($k) => '{' . $k . '}', array_keys($params)), array_values($params), $default);

if (!$isMod) {
    echo '<div style="background:#fee2e2; border:1px solid #f87171; color:#991b1b; padding:2rem; border-radius:12px; text-align:center; font-weight:600;">'
        . htmlspecialchars($t('forum.mod.access_denied', 'Zugriff verweigert: Diese Moderationsseite steht nur Administratoren und Moderatoren zur Verfügung.'))
        . '</div>';
    return;
}

$reports = ForumManager::getReports('open');
$allTopics = ForumManager::getRecentTopics(80);
$pinnedTopics = array_filter($allTopics, static fn($tp) => !empty($tp['is_pinned']));
$lockedTopics = array_filter($allTopics, static fn($tp) => !empty($tp['is_locked']));
$auditLogs = ForumManager::getAuditLogs(60);
$allUsers = class_exists('ForumUserManager') ? ForumUserManager::getAllUsers() : [];

$modTab = trim((string)($_GET['mod_tab'] ?? 'reports'));
if (!in_array($modTab, ['reports', 'topics', 'audit', 'users'], true)) {
    $modTab = 'reports';
}
$modMsg = trim((string)($_GET['mod_msg'] ?? ''));

$userSearch = trim((string)($_GET['mod_q'] ?? ''));
$userRoleFilter = trim((string)($_GET['mod_role'] ?? ''));
$filteredUsers = array_filter($allUsers, static function ($u) use ($userSearch, $userRoleFilter) {
    if ($userRoleFilter !== '' && ($u['role'] ?? '') !== $userRoleFilter) {
        return false;
    }
    if ($userSearch !== '') {
        $q = mb_strtolower($userSearch);
        return str_contains(mb_strtolower((string)($u['username'] ?? '')), $q)
            || str_contains(mb_strtolower((string)($u['alias'] ?? '')), $q)
            || str_contains(mb_strtolower((string)($u['email'] ?? '')), $q);
    }
    return true;
});
?>

<div class="kunena-moderation-wrapper">
    <!-- Kopfzeile -->
    <div class="kunena-mod-hero">
        <div class="kunena-mod-hero-left">
            <div class="kunena-mod-icon-box">
                <span class="material-icons">shield</span>
            </div>
            <div>
                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                    <h2 style="margin:0; font-size:1.3rem; font-weight:800; color:var(--text-primary, #0f172a);">
                        <?= htmlspecialchars($t('forum.mod.heading', 'Foren-Moderationszentrale')) ?>
                    </h2>
                    <span class="kunena-mod-pill">
                        <?= htmlspecialchars(class_exists('ForumUserManager') ? ForumUserManager::getDisplayName($currentUser, 'Moderator') : ($currentUser['username'] ?? 'Moderator')) ?>
                        (<?= htmlspecialchars(class_exists('ForumUserManager') ? ForumUserManager::getRoleLabel($currentUser['role'] ?? 'forum_moderator') : $t('forum.role_moderator', 'Moderator')) ?>)
                    </span>
                </div>
                <p style="margin:4px 0 0 0; font-size:12.5px; color:var(--text-secondary, #64748b);">
                    <?= htmlspecialchars($t('forum.mod.intro', 'Zentrale Übersicht für Beitragsmeldungen, gesperrte/angepinnte Themen, Audit-Log und Benutzerverwaltung.')) ?>
                </p>
            </div>
        </div>
        <?php if (!empty($_SESSION['admin_logged_in'])): ?>
            <a href="admin/?tab=tab-plugins&plugin_settings=weave-forum#tab-plugins" class="kunena-btn-secondary" style="font-size:11.5px; padding:6px 12px;" target="_blank">
                <span class="material-icons" style="font-size:15px;">settings</span>
                <?= htmlspecialchars($t('forum.mod.backend_btn', 'CMS Backend-Verwaltung')) ?>
            </a>
        <?php endif; ?>
    </div>

    <?php if ($modMsg !== ''): ?>
        <?php
        $flashMap = [
            'report_resolved' => $t('forum.mod.msg_report_resolved', 'Meldung wurde bearbeitet und geschlossen.'),
            'report_deleted'  => $t('forum.mod.msg_report_deleted', 'Gemeldeter Beitrag wurde gelöscht und die Meldung abgeschlossen.'),
            'user_updated'    => $t('forum.mod.msg_user_updated', 'Benutzerkonto wurde aktualisiert.'),
        ];
        $flashText = $flashMap[$modMsg] ?? '';
        ?>
        <?php if ($flashText !== ''): ?>
            <div style="margin-bottom:16px; padding:10px 14px; border-radius:10px; border:1px solid #86efac; background:rgba(16,185,129,0.12); color:#047857; font-size:13px; font-weight:600; display:flex; align-items:center; gap:8px;">
                <span class="material-icons" style="font-size:18px;">check_circle</span>
                <span><?= htmlspecialchars($flashText) ?></span>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- KPI-Karten -->
    <div class="kunena-mod-kpis">
        <a href="?page=forum&view=moderation&mod_tab=reports" class="kunena-mod-kpi <?= $modTab === 'reports' ? 'active' : '' ?>">
            <span class="material-icons" style="color:<?= !empty($reports) ? '#dc2626' : '#10b981' ?>;">flag</span>
            <div>
                <div class="kunena-mod-kpi-val" style="color:<?= !empty($reports) ? '#dc2626' : 'var(--text-primary, #0f172a)' ?>;"><?= count($reports) ?></div>
                <div class="kunena-mod-kpi-lbl"><?= htmlspecialchars($t('forum.mod.kpi_reports', 'Offene Meldungen')) ?></div>
            </div>
        </a>
        <a href="?page=forum&view=moderation&mod_tab=topics" class="kunena-mod-kpi <?= $modTab === 'topics' ? 'active' : '' ?>">
            <span class="material-icons" style="color:#f59e0b;">push_pin</span>
            <div>
                <div class="kunena-mod-kpi-val"><?= count($pinnedTopics) ?> / <?= count($lockedTopics) ?></div>
                <div class="kunena-mod-kpi-lbl"><?= htmlspecialchars($t('forum.mod.kpi_topics', 'Angepinnt / Gesperrt')) ?></div>
            </div>
        </a>
        <a href="?page=forum&view=moderation&mod_tab=audit" class="kunena-mod-kpi <?= $modTab === 'audit' ? 'active' : '' ?>">
            <span class="material-icons" style="color:#2563eb;">history</span>
            <div>
                <div class="kunena-mod-kpi-val"><?= count($auditLogs) ?></div>
                <div class="kunena-mod-kpi-lbl"><?= htmlspecialchars($t('forum.mod.kpi_audit', 'Audit-Einträge')) ?></div>
            </div>
        </a>
        <a href="?page=forum&view=moderation&mod_tab=users" class="kunena-mod-kpi <?= $modTab === 'users' ? 'active' : '' ?>">
            <span class="material-icons" style="color:var(--primary, #2e6248);">group</span>
            <div>
                <div class="kunena-mod-kpi-val"><?= count($allUsers) ?></div>
                <div class="kunena-mod-kpi-lbl"><?= htmlspecialchars($t('forum.mod.kpi_users', 'Mitglieder')) ?></div>
            </div>
        </a>
    </div>

    <!-- Klar getrennte Bereichs-Tabs -->
    <div class="kunena-mod-tabs">
        <a href="?page=forum&view=moderation&mod_tab=reports" class="kunena-mod-tab <?= $modTab === 'reports' ? 'active' : '' ?>">
            <span class="material-icons">report</span>
            <span><?= htmlspecialchars($t('forum.mod.tab_reports', 'Meldungen')) ?></span>
            <?php if (!empty($reports)): ?>
                <span class="kunena-mod-badge-red"><?= count($reports) ?></span>
            <?php endif; ?>
        </a>
        <a href="?page=forum&view=moderation&mod_tab=topics" class="kunena-mod-tab <?= $modTab === 'topics' ? 'active' : '' ?>">
            <span class="material-icons">topic</span>
            <span><?= htmlspecialchars($t('forum.mod.tab_topics', 'Themen-Status')) ?></span>
        </a>
        <a href="?page=forum&view=moderation&mod_tab=audit" class="kunena-mod-tab <?= $modTab === 'audit' ? 'active' : '' ?>">
            <span class="material-icons">history</span>
            <span><?= htmlspecialchars($t('forum.mod.tab_audit', 'Moderations-Protokoll')) ?></span>
        </a>
        <a href="?page=forum&view=moderation&mod_tab=users" class="kunena-mod-tab <?= $modTab === 'users' ? 'active' : '' ?>">
            <span class="material-icons">manage_accounts</span>
            <span><?= htmlspecialchars($t('forum.mod.tab_users', 'Benutzerverwaltung')) ?></span>
        </a>
    </div>

    <!-- BEREICH 1: OFFENE MELDUNGEN -->
    <?php if ($modTab === 'reports'): ?>
        <div class="kunena-mod-panel">
            <h3 class="kunena-mod-panel-title">
                <span class="material-icons" style="color:<?= !empty($reports) ? '#dc2626' : '#10b981' ?>;"><?= !empty($reports) ? 'report' : 'check_circle' ?></span>
                <?= htmlspecialchars($t('forum.mod.open_reports', 'Offene Beitragsmeldungen ({count})', ['count' => (string)count($reports)])) ?>
            </h3>

            <?php if (empty($reports)): ?>
                <div style="padding:2.5rem; text-align:center; color:var(--text-secondary, #64748b); font-size:13px;">
                    <span class="material-icons" style="font-size:38px; color:#10b981; display:block; margin-bottom:8px;">task_alt</span>
                    <?= htmlspecialchars($t('forum.mod.no_reports', 'Aktuell liegen keine gemeldeten Beiträge vor. Alles sauber!')) ?>
                </div>
            <?php else: ?>
                <div style="display:flex; flex-direction:column; gap:14px;">
                    <?php foreach ($reports as $r): ?>
                        <?php $reportedPost = ForumManager::getPost($r['post_id']); ?>
                        <div class="kunena-mod-report-card">
                            <div style="display:flex; justify-content:space-between; align-items:flex-start; flex-wrap:wrap; gap:10px; margin-bottom:10px;">
                                <div>
                                    <span class="kunena-badge" style="background:#dc2626; color:#ffffff;"><?= htmlspecialchars($t('forum.mod.badge_report', 'Meldung')) ?></span>
                                    <span style="font-size:12px; color:var(--text-secondary, #64748b); margin-left:6px;">
                                        <?= htmlspecialchars($t('forum.mod.reported_by_at', 'Gemeldet von {user} am {date}', ['user' => (string)$r['reporter_name'], 'date' => (string)$r['created_at']])) ?>
                                    </span>
                                </div>
                                <div style="display:flex; gap:6px; flex-wrap:wrap;">
                                    <?php if ($reportedPost): ?>
                                        <a href="?page=forum&view=topic&id=<?= urlencode($reportedPost['topic_id']) ?>#post-<?= urlencode($reportedPost['id']) ?>"
                                           class="kunena-btn-secondary" style="font-size:11.5px; padding:5px 10px;">
                                            <span class="material-icons" style="font-size:14px;">visibility</span> <?= htmlspecialchars($t('forum.mod.go_to_post', 'Zum Beitrag')) ?>
                                        </a>
                                    <?php endif; ?>
                                    <form method="post" action="?forum_action=resolve_report" style="display:inline;">
                                        <input type="hidden" name="report_id" value="<?= htmlspecialchars($r['id']) ?>">
                                        <input type="hidden" name="resolution" value="dismissed">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                                        <button type="submit" class="kunena-btn-secondary" style="font-size:11.5px; padding:5px 10px;">
                                            <?= htmlspecialchars($t('forum.mod.dismiss_btn', 'Verwerfen')) ?>
                                        </button>
                                    </form>
                                    <form method="post" action="?forum_action=mod_delete_reported_post" style="display:inline;" data-forum-confirm="<?= htmlspecialchars($t('forum.mod.confirm_delete_post', 'Beitrag unwiderruflich löschen?')) ?>">
                                        <input type="hidden" name="report_id" value="<?= htmlspecialchars($r['id']) ?>">
                                        <input type="hidden" name="post_id" value="<?= htmlspecialchars($r['post_id']) ?>">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                                        <button type="submit" class="kunena-btn-primary" style="background:#dc2626; border-color:#dc2626; color:#fff; font-size:11.5px; padding:5px 10px;">
                                            <?= htmlspecialchars($t('forum.mod.delete_post_btn', 'Beitrag löschen')) ?>
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <?php if (!empty($r['reason'])): ?>
                                <div style="font-size:12.5px; margin-bottom:8px; color:#b91c1c;">
                                    <strong><?= htmlspecialchars($t('forum.mod.reason_label', 'Meldegrund:')) ?></strong> <?= htmlspecialchars($r['reason']) ?>
                                </div>
                            <?php endif; ?>
                            <?php if ($reportedPost): ?>
                                <div style="font-size:12.5px; padding:10px 14px; background:var(--bg-card, #ffffff); border:1px solid var(--border-color, #e2e8f0); border-radius:8px; color:var(--text-primary, #1e293b); max-height:140px; overflow-y:auto;">
                                    <strong><?= htmlspecialchars($t('forum.mod.content_author', 'Inhalt (Autor: {author}):', ['author' => (string)$reportedPost['author_name']])) ?></strong><br>
                                    <?= nl2br(htmlspecialchars(mb_substr($reportedPost['content'], 0, 500))) ?>
                                </div>
                            <?php else: ?>
                                <div style="font-size:12px; color:var(--text-secondary, #64748b); font-style:italic;"><?= htmlspecialchars($t('forum.mod.post_missing', 'Der gemeldete Beitrag existiert nicht mehr.')) ?></div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

    <!-- BEREICH 2: ANGEPINNTE & GESCHLOSSENE THEMEN -->
    <?php elseif ($modTab === 'topics'): ?>
        <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap:18px;">
            <div class="kunena-mod-panel">
                <h3 class="kunena-mod-panel-title">
                    <span class="material-icons" style="color:#f59e0b;">push_pin</span>
                    <?= htmlspecialchars($t('forum.mod.pinned_topics', 'Angepinnte Themen ({count})', ['count' => (string)count($pinnedTopics)])) ?>
                </h3>
                <?php if (empty($pinnedTopics)): ?>
                    <p style="color:var(--text-secondary, #64748b); font-style:italic; font-size:13px; margin:0;"><?= htmlspecialchars($t('forum.mod.no_pinned', 'Keine Themen aktuell angepinnt.')) ?></p>
                <?php else: ?>
                    <ul style="margin:0; padding-left:18px; line-height:1.8; font-size:13px;">
                        <?php foreach ($pinnedTopics as $pt): ?>
                            <li>
                                <a href="?page=forum&view=topic&id=<?= urlencode($pt['id']) ?>" style="font-weight:700; color:var(--primary, #2e6248); text-decoration:none;">
                                    <?= htmlspecialchars($pt['title']) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>

            <div class="kunena-mod-panel">
                <h3 class="kunena-mod-panel-title">
                    <span class="material-icons" style="color:#64748b;">lock</span>
                    <?= htmlspecialchars($t('forum.mod.locked_topics', 'Geschlossene Themen ({count})', ['count' => (string)count($lockedTopics)])) ?>
                </h3>
                <?php if (empty($lockedTopics)): ?>
                    <p style="color:var(--text-secondary, #64748b); font-style:italic; font-size:13px; margin:0;"><?= htmlspecialchars($t('forum.mod.no_locked', 'Keine Themen aktuell gesperrt.')) ?></p>
                <?php else: ?>
                    <ul style="margin:0; padding-left:18px; line-height:1.8; font-size:13px;">
                        <?php foreach ($lockedTopics as $lt): ?>
                            <li>
                                <a href="?page=forum&view=topic&id=<?= urlencode($lt['id']) ?>" style="font-weight:700; color:var(--primary, #2e6248); text-decoration:none;">
                                    <?= htmlspecialchars($lt['title']) ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <div class="kunena-mod-panel" style="margin-top:18px;">
            <h3 class="kunena-mod-panel-title">
                <span class="material-icons" style="color:#2563eb;">info</span>
                <?= htmlspecialchars($t('forum.mod.how_title', 'Direkt-Moderation in Themen & Beiträgen')) ?>
            </h3>
            <p style="margin:0; font-size:13px; color:var(--text-secondary, #64748b); line-height:1.6;">
                <?= htmlspecialchars($t('forum.mod.how_topic_desc', 'Öffne ein beliebiges Thema. Direkt unter dem Titel stehen Anpinnen, Schließen, Verschieben und Löschen bereit; an jedem einzelnen Beitrag findest du Bearbeiten, Löschen und Melden.')) ?>
            </p>
        </div>

    <!-- BEREICH 3: AUDIT-LOG (MODERATIONS-PROTOKOLL) -->
    <?php elseif ($modTab === 'audit'): ?>
        <div class="kunena-mod-panel">
            <h3 class="kunena-mod-panel-title">
                <span class="material-icons" style="color:#2563eb;">history</span>
                <?= htmlspecialchars($t('forum.mod.audit_heading', 'Moderations-Protokoll (Audit Trail)')) ?>
            </h3>
            <?php if (empty($auditLogs)): ?>
                <p style="color:var(--text-secondary, #64748b); font-style:italic; font-size:13px; margin:0;"><?= htmlspecialchars($t('forum.mod.no_audit', 'Keine Moderations-Ereignisse protokolliert.')) ?></p>
            <?php else: ?>
                <div style="overflow-x:auto;">
                    <table class="kunena-mod-table">
                        <thead>
                            <tr>
                                <th><?= htmlspecialchars($t('forum.mod.col_time', 'Zeitpunkt')) ?></th>
                                <th><?= htmlspecialchars($t('forum.mod.col_mod', 'Moderator')) ?></th>
                                <th><?= htmlspecialchars($t('forum.mod.col_action', 'Aktion')) ?></th>
                                <th><?= htmlspecialchars($t('forum.mod.col_target', 'Ziel')) ?></th>
                                <th><?= htmlspecialchars($t('forum.mod.col_reason', 'Begründung / Detail')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($auditLogs as $al): ?>
                                <tr>
                                    <td style="white-space:nowrap; color:var(--text-secondary, #64748b);"><?= htmlspecialchars((string)($al['timestamp'] ?? '')) ?></td>
                                    <td><strong><?= htmlspecialchars((string)($al['moderator_name'] ?? '')) ?></strong></td>
                                    <td><span class="kunena-mod-pill"><?= htmlspecialchars((string)($al['action'] ?? '')) ?></span></td>
                                    <td><code><?= htmlspecialchars((string)($al['target_type'] ?? '') . ':' . (string)($al['target_id'] ?? '')) ?></code></td>
                                    <td><?= htmlspecialchars((string)($al['reason'] ?? '')) ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    <!-- BEREICH 4: BENUTZERVERWALTUNG -->
    <?php else: ?>
        <div class="kunena-mod-panel">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px; margin-bottom:14px;">
                <h3 class="kunena-mod-panel-title" style="margin:0;">
                    <span class="material-icons" style="color:var(--primary, #2e6248);">manage_accounts</span>
                    <?= htmlspecialchars($t('forum.mod.users_heading', 'Benutzerverwaltung ({count})', ['count' => (string)count($filteredUsers)])) ?>
                </h3>
                <form method="get" style="display:flex; gap:8px; flex-wrap:wrap; align-items:center;">
                    <input type="hidden" name="page" value="forum">
                    <input type="hidden" name="view" value="moderation">
                    <input type="hidden" name="mod_tab" value="users">
                    <input type="text" name="mod_q" value="<?= htmlspecialchars($userSearch) ?>" placeholder="<?= htmlspecialchars($t('forum.mod.search_users_ph', 'Name oder E-Mail suchen...')) ?>" class="kunena-mod-input">
                    <select name="mod_role" class="kunena-mod-input">
                        <option value=""><?= htmlspecialchars($t('forum.mod.all_roles', 'Alle Rollen')) ?></option>
                        <option value="forum_user" <?= $userRoleFilter === 'forum_user' ? 'selected' : '' ?>><?= htmlspecialchars($t('forum.role_member', 'Mitglied')) ?></option>
                        <option value="forum_moderator" <?= $userRoleFilter === 'forum_moderator' ? 'selected' : '' ?>><?= htmlspecialchars($t('forum.role_moderator', 'Moderator')) ?></option>
                        <option value="forum_admin" <?= $userRoleFilter === 'forum_admin' ? 'selected' : '' ?>><?= htmlspecialchars($t('forum.role_admin', 'Administrator')) ?></option>
                    </select>
                    <button type="submit" class="kunena-btn-secondary" style="padding:6px 12px; font-size:12px;"><?= htmlspecialchars($t('forum.mod.filter_btn', 'Filtern')) ?></button>
                </form>
            </div>

            <?php if (empty($filteredUsers)): ?>
                <p style="color:var(--text-secondary, #64748b); font-style:italic; font-size:13px; margin:0;"><?= htmlspecialchars($t('forum.mod.no_users', 'Keine passenden Benutzer gefunden.')) ?></p>
            <?php else: ?>
                <div style="overflow-x:auto;">
                    <table class="kunena-mod-table">
                        <thead>
                            <tr>
                                <th><?= htmlspecialchars($t('forum.mod.col_user', 'Benutzer')) ?></th>
                                <th><?= htmlspecialchars($t('forum.mod.col_role', 'Rolle')) ?></th>
                                <th><?= htmlspecialchars($t('forum.mod.col_status', 'Status')) ?></th>
                                <th><?= htmlspecialchars($t('forum.mod.col_actions', 'Moderation & Verwaltung')) ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($filteredUsers as $u):
                                $uid = (string)($u['id'] ?? '');
                                $isSelf = ($uid === ($currentUser['id'] ?? ''));
                                $uRole = (string)($u['role'] ?? 'forum_user');
                                $uStatus = (string)($u['status'] ?? 'active');
                                $uRoleLabel = class_exists('ForumUserManager') ? ForumUserManager::getRoleLabel($uRole) : $uRole;
                                $isTargetAdmin = ($uRole === 'forum_admin');
                            ?>
                                <tr>
                                    <td>
                                        <strong><?= htmlspecialchars((string)($u['username'] ?? '')) ?></strong>
                                        <?php if (!empty($u['alias'])): ?>
                                            <span style="font-size:11px; color:var(--text-secondary, #64748b);">(<?= htmlspecialchars((string)$u['alias']) ?>)</span>
                                        <?php endif; ?>
                                        <div style="font-size:11.5px; color:var(--text-secondary, #64748b);"><?= htmlspecialchars((string)($u['email'] ?? '')) ?></div>
                                        <?php if (!empty($u['ban_reason'])): ?>
                                            <div style="font-size:11px; color:#b91c1c; margin-top:2px;">⚠ <?= htmlspecialchars((string)$u['ban_reason']) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="kunena-mod-pill"><?= htmlspecialchars($uRoleLabel) ?></span></td>
                                    <td>
                                        <?php if ($uStatus === 'active'): ?>
                                            <span class="kunena-mod-status ok"><?= htmlspecialchars($t('forum.mod.status_active', 'Aktiv')) ?></span>
                                        <?php elseif ($uStatus === 'banned'): ?>
                                            <span class="kunena-mod-status banned"><?= htmlspecialchars($t('forum.mod.status_banned', 'Gesperrt')) ?></span>
                                        <?php else: ?>
                                            <span class="kunena-mod-status warn"><?= htmlspecialchars($uStatus) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($isSelf): ?>
                                            <span style="font-size:11.5px; color:var(--text-secondary, #64748b);"><?= htmlspecialchars($t('forum.mod.self_label', '(Eigenes Konto)')) ?></span>
                                        <?php elseif ($isTargetAdmin && !$isForumAdmin): ?>
                                            <span style="font-size:11.5px; color:var(--text-secondary, #64748b);"><?= htmlspecialchars($t('forum.mod.admin_protected', 'Nur durch Admin bearbeitbar')) ?></span>
                                        <?php else: ?>
                                            <div style="display:flex; gap:6px; flex-wrap:wrap; align-items:center;">
                                                <!-- Verwarnung -->
                                                <form method="post" action="?forum_action=mod_user_action" style="display:inline-flex; gap:4px; align-items:center;">
                                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                                                    <input type="hidden" name="user_id" value="<?= htmlspecialchars($uid) ?>">
                                                    <input type="hidden" name="sub_action" value="warn">
                                                    <input type="text" name="reason" placeholder="<?= htmlspecialchars($t('forum.mod.warn_reason_ph', 'Verwarnung / Grund')) ?>" class="kunena-mod-input" style="width:140px; padding:4px 7px; font-size:11.5px;" required>
                                                    <button type="submit" class="kunena-btn-secondary" style="font-size:11px; padding:4px 8px;"><?= htmlspecialchars($t('forum.mod.btn_warn', 'Verwarnen')) ?></button>
                                                </form>

                                                <!-- Sperren / Entsperren -->
                                                <?php if ($uStatus !== 'banned'): ?>
                                                    <form method="post" action="?forum_action=mod_user_action" style="display:inline;" data-forum-confirm="<?= htmlspecialchars($t('forum.mod.confirm_ban', 'Benutzer wirklich sperren?')) ?>">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                                                        <input type="hidden" name="user_id" value="<?= htmlspecialchars($uid) ?>">
                                                        <input type="hidden" name="sub_action" value="ban">
                                                        <input type="hidden" name="reason" value="<?= htmlspecialchars($t('forum.mod.default_ban_reason', 'Durch Moderation gesperrt')) ?>">
                                                        <button type="submit" class="kunena-btn-secondary" style="font-size:11px; padding:4px 8px; color:#dc2626; border-color:rgba(220,38,38,0.35);"><?= htmlspecialchars($t('forum.mod.btn_ban', 'Sperren')) ?></button>
                                                    </form>
                                                <?php else: ?>
                                                    <form method="post" action="?forum_action=mod_user_action" style="display:inline;">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                                                        <input type="hidden" name="user_id" value="<?= htmlspecialchars($uid) ?>">
                                                        <input type="hidden" name="sub_action" value="unban">
                                                        <button type="submit" class="kunena-btn-secondary" style="font-size:11px; padding:4px 8px; color:#059669; border-color:rgba(5,150,105,0.35);"><?= htmlspecialchars($t('forum.mod.btn_unban', 'Entsperren')) ?></button>
                                                    </form>
                                                <?php endif; ?>

                                                <!-- Rolle & DSGVO (nur Forum-Admin) -->
                                                <?php if ($isForumAdmin): ?>
                                                    <form method="post" action="?forum_action=mod_user_action" style="display:inline-flex; gap:4px; align-items:center;">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                                                        <input type="hidden" name="user_id" value="<?= htmlspecialchars($uid) ?>">
                                                        <input type="hidden" name="sub_action" value="set_role">
                                                        <select name="role" class="kunena-mod-input" style="padding:4px 6px; font-size:11.5px;">
                                                            <option value="forum_user" <?= $uRole === 'forum_user' ? 'selected' : '' ?>><?= htmlspecialchars($t('forum.role_member', 'Mitglied')) ?></option>
                                                            <option value="forum_moderator" <?= $uRole === 'forum_moderator' ? 'selected' : '' ?>><?= htmlspecialchars($t('forum.role_moderator', 'Moderator')) ?></option>
                                                            <option value="forum_admin" <?= $uRole === 'forum_admin' ? 'selected' : '' ?>><?= htmlspecialchars($t('forum.role_admin', 'Administrator')) ?></option>
                                                        </select>
                                                        <button type="submit" class="kunena-btn-secondary" style="font-size:11px; padding:4px 8px;"><?= htmlspecialchars($t('forum.mod.btn_save_role', 'Rolle')) ?></button>
                                                    </form>
                                                    <form method="post" action="?forum_action=mod_user_action" style="display:inline;" data-forum-confirm="<?= htmlspecialchars($t('forum.mod.confirm_anonymize', 'Konto DSGVO-konform anonymisieren und sperren?')) ?>">
                                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                                                        <input type="hidden" name="user_id" value="<?= htmlspecialchars($uid) ?>">
                                                        <input type="hidden" name="sub_action" value="anonymize">
                                                        <button type="submit" class="kunena-btn-secondary" style="font-size:11px; padding:4px 8px; color:#b91c1c;"><?= htmlspecialchars($t('forum.mod.btn_anonymize', 'DSGVO')) ?></button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<style>
.kunena-mod-hero {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 14px;
    padding: 16px 20px;
    border-radius: 14px;
    border: 1px solid var(--border-color, #cbd5e1);
    background: var(--bg-card, #ffffff);
    margin-bottom: 16px;
}
.kunena-mod-hero-left { display: flex; align-items: center; gap: 14px; }
.kunena-mod-icon-box {
    width: 44px; height: 44px; border-radius: 12px;
    background: rgba(217, 119, 6, 0.14); color: #d97706;
    display: flex; align-items: center; justify-content: center;
}
.kunena-mod-pill {
    display: inline-block; padding: 2px 9px; border-radius: 999px;
    font-size: 11px; font-weight: 700;
    background: rgba(100, 116, 139, 0.14); color: var(--text-primary, #1e293b);
}
.kunena-mod-kpis {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(155px, 1fr));
    gap: 12px; margin-bottom: 16px;
}
.kunena-mod-kpi {
    display: flex; align-items: center; gap: 12px; padding: 12px 14px;
    border-radius: 12px; border: 1px solid var(--border-color, #e2e8f0);
    background: var(--bg-card, #ffffff); text-decoration: none;
    color: var(--text-primary, #0f172a); transition: border-color 0.15s ease;
}
.kunena-mod-kpi.active, .kunena-mod-kpi:hover { border-color: var(--primary, #2e6248); }
.kunena-mod-kpi-val { font-size: 1.25rem; font-weight: 800; line-height: 1.1; }
.kunena-mod-kpi-lbl { font-size: 11.5px; color: var(--text-secondary, #64748b); }
.kunena-mod-tabs {
    display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px;
    border-bottom: 1px solid var(--border-color, #e2e8f0); padding-bottom: 10px;
}
.kunena-mod-tab {
    display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px;
    border-radius: 9px; font-size: 12.5px; font-weight: 700; text-decoration: none;
    border: 1px solid var(--border-color, #e2e8f0);
    background: var(--bg-card, #ffffff); color: var(--text-secondary, #475569);
}
.kunena-mod-tab .material-icons { font-size: 16px; }
.kunena-mod-tab.active {
    background: var(--primary, #2e6248); border-color: var(--primary, #2e6248); color: #ffffff;
}
.kunena-mod-badge-red {
    background: #dc2626; color: #ffffff; border-radius: 999px;
    padding: 1px 7px; font-size: 10.5px; font-weight: 800;
}
.kunena-mod-panel {
    padding: 18px 20px; border-radius: 14px;
    border: 1px solid var(--border-color, #cbd5e1);
    background: var(--bg-card, #ffffff);
}
.kunena-mod-panel-title {
    margin: 0 0 14px 0; font-size: 1.05rem; font-weight: 800;
    display: flex; align-items: center; gap: 8px;
    color: var(--text-primary, #0f172a);
}
.kunena-mod-report-card {
    border: 1px solid rgba(220, 38, 38, 0.35); border-radius: 10px;
    padding: 14px 16px; background: rgba(220, 38, 38, 0.04);
}
.kunena-mod-table { width: 100%; border-collapse: collapse; font-size: 12.5px; }
.kunena-mod-table th, .kunena-mod-table td {
    padding: 9px 10px; text-align: left;
    border-bottom: 1px solid var(--border-color, #e2e8f0);
    vertical-align: middle;
}
.kunena-mod-table th {
    font-size: 11px; text-transform: uppercase; letter-spacing: 0.4px;
    color: var(--text-secondary, #64748b);
}
.kunena-mod-status {
    display: inline-block; padding: 2px 8px; border-radius: 999px;
    font-size: 11px; font-weight: 700;
}
.kunena-mod-status.ok { background: rgba(16, 185, 129, 0.14); color: #059669; }
.kunena-mod-status.banned { background: rgba(220, 38, 38, 0.14); color: #dc2626; }
.kunena-mod-status.warn { background: rgba(245, 158, 11, 0.16); color: #b45309; }
.kunena-mod-input {
    padding: 6px 10px; border-radius: 7px; font-size: 12.5px;
    border: 1px solid var(--border-color, #cbd5e1);
    background: var(--bg-card, #ffffff); color: var(--text-primary, #0f172a);
}
</style>
