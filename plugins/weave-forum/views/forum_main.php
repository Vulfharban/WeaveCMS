<?php
/**
 * Frontend: Kunena-inspirierter Master Forum Container & Router
 */
if (!defined('WEAVE_VERSION') && !defined('DEFAULT_ADMIN_PASSWORD')) {
    exit;
}

require_once dirname(__DIR__) . '/ForumManager.php';
if (file_exists(dirname(__DIR__, 2) . '/weave-forum-users/ForumUserManager.php')) {
    require_once dirname(__DIR__, 2) . '/weave-forum-users/ForumUserManager.php';
}
if (file_exists(dirname(__DIR__, 2) . '/weave-forum-users/ForumMessageManager.php')) {
    require_once dirname(__DIR__, 2) . '/weave-forum-users/ForumMessageManager.php';
}

$currentUser = class_exists('ForumUserManager') ? ForumUserManager::getCurrentUser() : null;
if (class_exists('ForumUserManager')) {
    ForumUserManager::touchOnlineActivity($currentUser);
}
$view = trim($_GET['view'] ?? 'index');
$cfg = class_exists('PluginManager') ? PluginManager::getPluginConfig('weave-forum', $data ?? []) : [];
$t = static fn(string $key, string $default, array $params = []): string => function_exists('__')
    ? __($key, $default, null, $params)
    : str_replace(array_map(static fn($k) => '{' . $k . '}', array_keys($params)), array_values($params), $default);
$forumTitle = $cfg['forum_title'] ?? 'Community-Diskussionsforum';
$forumTheme = in_array($cfg['theme_preset'] ?? 'cms', ['cms', 'forest', 'ocean', 'amber', 'midnight'], true) ? $cfg['theme_preset'] : 'cms';
$forumLayout = in_array($cfg['layout_style'] ?? 'classic', ['classic', 'compact', 'cards'], true) ? $cfg['layout_style'] : 'classic';
$optFlag = static fn(string $k): bool => !is_array($cfg) || !array_key_exists($k, $cfg) || !empty($cfg[$k]);
$showBreadcrumb = $optFlag('show_breadcrumb');
$showRecentTab = $optFlag('show_recent_tab');
$showSearchTab = $optFlag('show_search_tab');
$showHelpTab = $optFlag('show_help_tab');
$allowPm = $optFlag('allow_private_messages');
$allowPolls = $optFlag('allow_polls');
$GLOBALS['weave_forum_allow_polls'] = $allowPolls;
?>

<div class="weave-forum-container" data-forum-theme="<?= htmlspecialchars($forumTheme) ?>" data-forum-layout="<?= htmlspecialchars($forumLayout) ?>">
    <!-- Global Announcement Banner -->
    <?php if (!empty($cfg['announcement_enabled']) && !empty($cfg['announcement_text'])): ?>
        <?php
        $annType = $cfg['announcement_type'] ?? 'info';
        $annClass = ($annType === 'warning') ? 'warning' : (($annType === 'success') ? 'success' : 'info');
        $annIcon = ($annType === 'warning') ? 'campaign' : (($annType === 'success') ? 'verified' : 'info');
        ?>
        <div id="forum_announcement_bar" class="kunena-announcement <?= $annClass ?>">
            <div style="display: flex; align-items: center; gap: 10px;">
                <span class="material-icons" style="font-size: 20px;"><?= $annIcon ?></span>
                <div>
                    <strong><?= htmlspecialchars($t('forum.notice_prefix', 'Foren-Hinweis:')) ?></strong> <?= nl2br(htmlspecialchars($cfg['announcement_text'])) ?>
                </div>
            </div>
            <button type="button" data-forum-action="dismiss-announcement" style="background:none; border:none; cursor:pointer; opacity:0.7; padding:4px;">
                <span class="material-icons" style="font-size: 18px;">close</span>
            </button>
        </div>
        <script<?= class_exists('SecurityManager') ? SecurityManager::cspNonceAttr() : '' ?>>
            if (sessionStorage.getItem('forum_announcement_dismissed') === '1') {
                const ab = document.getElementById('forum_announcement_bar');
                if (ab) ab.style.display = 'none';
            }
        </script>
    <?php endif; ?>

    <!-- ───────────────────────────────────────────────────────────── -->
    <!-- Kunena Navigation Bar (Screenshot 3 top)                      -->
    <!-- ───────────────────────────────────────────────────────────── -->
    <div class="kunena-navbar">
        <div class="kunena-navbar-top">
            <!-- Left: Brand / Title & Menu Links -->
            <div class="kunena-navbar-brand-group">
                <a href="?page=forum" class="kunena-navbar-brand">
                    <span class="material-icons">forum</span>
                    <span><?= htmlspecialchars($forumTitle) ?></span>
                </a>

                <!-- Kunena Nav Tabs -->
                <nav class="kunena-nav-tabs">
                    <a href="?page=forum&view=index" class="kunena-nav-link <?= in_array($view, ['index', 'board'], true) ? 'active' : '' ?>">
                        <span class="material-icons">home</span> <?= htmlspecialchars(function_exists('__') ? __('forum.nav_label', 'Forenübersicht') : 'Forenübersicht') ?>
                    </a>
                    <?php if ($showRecentTab): ?>
                        <a href="?page=forum&view=recent" class="kunena-nav-link <?= $view === 'recent' ? 'active' : '' ?>">
                            <span class="material-icons">access_time</span> <?= htmlspecialchars(function_exists('__') ? __('forum.recent_title', 'Aktuelle Themen') : 'Aktuelle Themen') ?>
                        </a>
                    <?php endif; ?>
                    <?php if ($showSearchTab): ?>
                        <a href="?page=forum&view=search" class="kunena-nav-link <?= $view === 'search' ? 'active' : '' ?>">
                            <span class="material-icons">search</span> <?= htmlspecialchars(function_exists('__') ? __('forum.search_placeholder', 'Suche') : 'Suche') ?>
                        </a>
                    <?php endif; ?>
                    <?php if ($showHelpTab): ?>
                        <a href="?page=forum&view=help" class="kunena-nav-link <?= $view === 'help' ? 'active' : '' ?>">
                            <span class="material-icons">help_outline</span> <?= htmlspecialchars(function_exists('__') ? __('forum.help_title', 'Hilfe & FAQ') : 'Hilfe & FAQ') ?>
                        </a>
                    <?php endif; ?>
                    <?php if ($allowPm && $currentUser && class_exists('ForumMessageManager')): ?>
                        <?php $unreadPmCount = ForumMessageManager::getUnreadCount((string)$currentUser['id']); ?>
                        <a href="?page=forum&view=messages" class="kunena-nav-link <?= $view === 'messages' ? 'active' : '' ?>">
                            <span class="material-icons">mail</span> <?= htmlspecialchars(function_exists('__') ? __('forum_users.pm_title', 'Nachrichten') : 'Nachrichten') ?>
                            <?php if ($unreadPmCount > 0): ?>
                                <span class="kunena-cat-badge" style="background:#fee2e2; color:#dc2626; border:1px solid #fca5a5; font-size:10px; padding:1px 6px; margin-left:2px;">
                                    <?= (int)$unreadPmCount ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    <?php endif; ?>
                    <?php if ($currentUser && class_exists('ForumUserManager') && ForumUserManager::userCan('moderate', $currentUser)): ?>
                        <?php $openReports = ForumManager::getReports('open'); ?>
                        <a href="?page=forum&view=moderation" class="kunena-nav-link <?= $view === 'moderation' ? 'active' : '' ?>" style="color: #d97706;">
                            <span class="material-icons" style="font-size: 16px;">shield</span> <?= htmlspecialchars($t('forum.nav_moderation', 'Moderation')) ?>
                            <?php if (!empty($openReports)): ?>
                                <span class="kunena-cat-badge" style="background:#fee2e2; color:#dc2626; border:1px solid #fca5a5; font-size:10px; padding:1px 6px; margin-left:2px;">
                                    <?= count($openReports) ?>
                                </span>
                            <?php endif; ?>
                        </a>
                    <?php endif; ?>
                </nav>
            </div>

            <!-- Right: User Login Widget / Avatar -->
            <div class="kunena-navbar-auth">
                <?php if ($currentUser): ?>
                    <?php 
                    $roleColor = class_exists('ForumUserManager') ? ForumUserManager::getRoleColor($currentUser['role'] ?? 'forum_user') : '#2563eb';
                    $roleLabel = class_exists('ForumUserManager') ? ForumUserManager::getRoleLabel($currentUser['role'] ?? 'forum_user') : $t('forum.role_member', 'Mitglied');
                    ?>
                    <a href="?page=forum&view=profile" class="kunena-user-badge">
                        <div class="kunena-avatar-mini">
                            <?= strtoupper(mb_substr(class_exists('ForumUserManager') ? ForumUserManager::getDisplayName($currentUser) : ($currentUser['username'] ?? 'U'), 0, 1)) ?>
                        </div>
                        <span style="color: <?= $roleColor ?>;"><?= htmlspecialchars(class_exists('ForumUserManager') ? ForumUserManager::getDisplayName($currentUser) : $currentUser['username']) ?></span>
                        <span style="color: #64748b; font-size: 11px;">(<?= htmlspecialchars($roleLabel) ?>)</span>
                    </a>
                    <a href="?forum_auth=logout" class="kunena-collapse-btn" title="<?= htmlspecialchars($t('forum.logout', 'Abmelden')) ?>" style="text-decoration:none;">
                        <span class="material-icons" style="font-size: 16px;">logout</span>
                    </a>
                <?php else: ?>
                    <a href="?page=forum&view=login" class="kunena-btn-secondary"><?= htmlspecialchars($t('forum.login', 'Anmelden')) ?></a>
                    <a href="?page=forum&view=register" class="kunena-btn-primary"><?= htmlspecialchars($t('forum.register', 'Registrieren')) ?></a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Breadcrumb Row -->
        <?php if ($showBreadcrumb): ?>
        <div class="kunena-breadcrumb">
            <a href="?page=forum">
                <span class="material-icons" style="font-size: 15px;">home</span> <?= htmlspecialchars($t('forum.nav_label', 'Forum')) ?>
            </a>
            <?php if ($view === 'board' && !empty($_GET['id'])): ?>
                <?php $b = ForumManager::getBoard($_GET['id']); ?>
                <span class="kunena-breadcrumb-sep">›</span>
                <span class="kunena-breadcrumb-current"><?= htmlspecialchars($b['title'] ?? $t('forum.nav_label', 'Forum')) ?></span>
            <?php elseif ($view === 'topic' && !empty($_GET['id'])): ?>
                <?php 
                $tObj = ForumManager::getTopic($_GET['id']); 
                $b = $tObj ? ForumManager::getBoard($tObj['board_id']) : null;
                ?>
                <?php if ($b): ?>
                    <span class="kunena-breadcrumb-sep">›</span>
                    <a href="?page=forum&view=board&id=<?= urlencode($b['id']) ?>"><?= htmlspecialchars($b['title']) ?></a>
                <?php endif; ?>
                <span class="kunena-breadcrumb-sep">›</span>
                <span class="kunena-breadcrumb-current"><?= htmlspecialchars($tObj['title'] ?? $t('forum.topic_singular', 'Thema')) ?></span>
            <?php elseif ($view === 'recent'): ?>
                <span class="kunena-breadcrumb-sep">›</span>
                <span class="kunena-breadcrumb-current"><?= htmlspecialchars($t('forum.recent_title', 'Aktuelle Themen')) ?></span>
            <?php elseif ($view === 'help'): ?>
                <span class="kunena-breadcrumb-sep">›</span>
                <span class="kunena-breadcrumb-current"><?= htmlspecialchars($t('forum.help_title', 'Hilfe & FAQ')) ?></span>
            <?php elseif ($view === 'new_topic'): ?>
                <span class="kunena-breadcrumb-sep">›</span>
                <span class="kunena-breadcrumb-current"><?= htmlspecialchars($t('forum.new_topic_btn', 'Neues Thema')) ?></span>
            <?php elseif ($view === 'search'): ?>
                <span class="kunena-breadcrumb-sep">›</span>
                <span class="kunena-breadcrumb-current"><?= htmlspecialchars($t('forum.search_placeholder', 'Suche')) ?></span>
            <?php elseif ($view === 'login'): ?>
                <span class="kunena-breadcrumb-sep">›</span>
                <span class="kunena-breadcrumb-current"><?= htmlspecialchars($t('forum.breadcrumb_login', 'Anmeldung')) ?></span>
            <?php elseif ($view === 'register'): ?>
                <span class="kunena-breadcrumb-sep">›</span>
                <span class="kunena-breadcrumb-current"><?= htmlspecialchars($t('forum.breadcrumb_register', 'Registrierung')) ?></span>
            <?php elseif ($view === 'profile'): ?>
                <span class="kunena-breadcrumb-sep">›</span>
                <span class="kunena-breadcrumb-current"><?= htmlspecialchars($t('forum.breadcrumb_my_profile', 'Mein Profil')) ?></span>
            <?php elseif ($view === 'user'): ?>
                <span class="kunena-breadcrumb-sep">›</span>
                <span class="kunena-breadcrumb-current"><?= htmlspecialchars($t('forum.breadcrumb_member_profile', 'Mitgliederprofil')) ?></span>
            <?php elseif ($view === 'messages'): ?>
                <span class="kunena-breadcrumb-sep">›</span>
                <span class="kunena-breadcrumb-current"><?= htmlspecialchars($t('forum.breadcrumb_messages', 'Private Nachrichten')) ?></span>
            <?php elseif ($view === 'moderation'): ?>
                <span class="kunena-breadcrumb-sep">›</span>
                <span class="kunena-breadcrumb-current"><?= htmlspecialchars($t('forum.breadcrumb_moderation', 'Moderationszentrale')) ?></span>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </div>

    <!-- Active View Content -->
    <div class="forum-content">
        <?php
        if ($view === 'board') {
            require __DIR__ . '/forum_board.php';
        } elseif ($view === 'topic') {
            require __DIR__ . '/forum_topic.php';
        } elseif ($view === 'recent') {
            require __DIR__ . '/forum_recent.php';
        } elseif ($view === 'help') {
            require __DIR__ . '/forum_help.php';
        } elseif ($view === 'new_topic') {
            require __DIR__ . '/forum_new_topic.php';
        } elseif ($view === 'search') {
            require __DIR__ . '/forum_search.php';
        } elseif ($view === 'login') {
            $userView = dirname(__DIR__, 2) . '/weave-forum-users/views/login.php';
            if (file_exists($userView)) require $userView;
        } elseif ($view === 'register') {
            $userView = dirname(__DIR__, 2) . '/weave-forum-users/views/register.php';
            if (file_exists($userView)) require $userView;
        } elseif ($view === 'profile') {
            $userView = dirname(__DIR__, 2) . '/weave-forum-users/views/profile.php';
            if (file_exists($userView)) require $userView;
        } elseif ($view === 'user') {
            $userView = dirname(__DIR__, 2) . '/weave-forum-users/views/user_profile.php';
            if (file_exists($userView)) require $userView;
        } elseif ($view === 'messages') {
            $userView = dirname(__DIR__, 2) . '/weave-forum-users/views/messages.php';
            if (file_exists($userView)) require $userView;
        } elseif ($view === 'moderation') {
            require __DIR__ . '/forum_moderation.php';
        } else {
            require __DIR__ . '/forum_index.php';
        }
        ?>
    </div>
</div>

<!-- ───────────────────────────────────────────────────────────── -->
<!-- Kunena Classic Stylesheet (Screenshots 1, 2, 3)                -->
<!-- Vollständig eigenständiges CSS – keine Tailwind-Abhängigkeit! -->
<!-- ───────────────────────────────────────────────────────────── -->
<style>
.weave-forum-container {
    width: 100%;
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: inherit;
    color: var(--text-primary, #1e293b);
}

/* Farb-Themes (im Admin konfigurierbar) */
.weave-forum-container[data-forum-theme="forest"] {
    --primary: #2e6248;
    --accent: #4d7c0f;
    --forum-surface: #ffffff;
    --forum-header-bg: linear-gradient(to right, #f0fdf4, #dcfce7);
    --forum-border: #bbf7d0;
}
.weave-forum-container[data-forum-theme="ocean"] {
    --primary: #1d4ed8;
    --accent: #0284c7;
    --forum-surface: #ffffff;
    --forum-header-bg: linear-gradient(to right, #eff6ff, #dbeafe);
    --forum-border: #bfdbfe;
}
.weave-forum-container[data-forum-theme="amber"] {
    --primary: #b45309;
    --accent: #d97706;
    --forum-surface: #fffdf7;
    --forum-header-bg: linear-gradient(to right, #fffbeb, #fef3c7);
    --forum-border: #fde68a;
}
.weave-forum-container[data-forum-theme="midnight"] {
    --primary: #38bdf8;
    --accent: #818cf8;
    --text-primary: #f1f5f9;
    --text-secondary: #94a3b8;
    --bg-card: #1e293b;
    --border-color: rgba(148, 163, 184, 0.25);
    --forum-surface: #0f172a;
    --forum-header-bg: linear-gradient(to right, #1e293b, #0f172a);
    --forum-border: rgba(56, 189, 248, 0.28);
    color: #f1f5f9;
}
.weave-forum-container[data-forum-theme="midnight"] .kunena-navbar,
.weave-forum-container[data-forum-theme="midnight"] .kunena-category-card,
.weave-forum-container[data-forum-theme="midnight"] .kunena-board-row,
.weave-forum-container[data-forum-theme="midnight"] .kunena-topic-row,
.weave-forum-container[data-forum-theme="midnight"] .kunena-post-card {
    background: #1e293b;
    border-color: rgba(148, 163, 184, 0.22);
    color: #e2e8f0;
}
.weave-forum-container[data-forum-theme="midnight"] .kunena-nav-link {
    color: #cbd5e1;
}
.weave-forum-container[data-forum-theme="midnight"] .kunena-breadcrumb {
    background: #0f172a;
    border-top-color: rgba(148, 163, 184, 0.2);
}
.weave-forum-container[data-forum-theme]:not([data-forum-theme="cms"]) .kunena-navbar {
    background: var(--forum-surface, #ffffff);
    border-color: var(--forum-border, #cbd5e1);
}
.weave-forum-container[data-forum-theme]:not([data-forum-theme="cms"]) .kunena-navbar-top {
    background: var(--forum-header-bg);
    border-bottom-color: var(--forum-border, #e2e8f0);
}
.weave-forum-container[data-forum-theme]:not([data-forum-theme="cms"]) .kunena-nav-link.active,
.weave-forum-container[data-forum-theme]:not([data-forum-theme="cms"]) .kunena-btn-primary {
    background: var(--primary);
    border-color: var(--primary);
    color: #ffffff;
}
.weave-forum-container[data-forum-theme="midnight"] .kunena-btn-primary {
    color: #0f172a;
}

/* Darstellungs-Stile */
.weave-forum-container[data-forum-layout="compact"] .kunena-navbar-top {
    padding: 8px 14px;
}
.weave-forum-container[data-forum-layout="compact"] .kunena-nav-link {
    padding: 5px 10px;
    font-size: 12px;
}
.weave-forum-container[data-forum-layout="cards"] .kunena-navbar,
.weave-forum-container[data-forum-layout="cards"] .kunena-category-card {
    border-radius: 18px;
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.06);
}

.weave-forum-container *,
.weave-forum-container *::before,
.weave-forum-container *::after {
    box-sizing: border-box;
}

/* Announcement */
.kunena-announcement {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 12px 18px;
    margin-bottom: 20px;
    border-radius: 12px;
    border: 1px solid #bfdbfe;
    background: #eff6ff;
    color: #1e40af;
    font-size: 13px;
}
.kunena-announcement.warning {
    border-color: #fde68a;
    background: #fffbeb;
    color: #92400e;
}
.kunena-announcement.success {
    border-color: #bbf7d0;
    background: #f0fdf4;
    color: #166534;
}

/* Navbar */
.kunena-navbar {
    display: flex;
    flex-direction: column;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 14px;
    margin-bottom: 24px;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.03);
    overflow: hidden;
}

.kunena-navbar-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
    padding: 12px 20px;
    background: linear-gradient(to right, #f8fafc, #f1f5f9);
    border-bottom: 1px solid #e2e8f0;
}

.kunena-navbar-brand-group {
    display: flex;
    align-items: center;
    gap: 20px;
    flex-wrap: wrap;
}

.kunena-navbar-brand {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 1.15rem;
    font-weight: 800;
    color: var(--text-primary, #0f172a);
    text-decoration: none;
}
.kunena-navbar-brand:hover {
    color: var(--primary, #2e6248);
}
.kunena-navbar-brand .material-icons {
    color: var(--primary, #2e6248);
    font-size: 22px;
}

.kunena-nav-tabs {
    display: flex;
    align-items: center;
    gap: 4px;
    flex-wrap: wrap;
}

.kunena-nav-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 14px;
    border-radius: 8px;
    font-size: 12.5px;
    font-weight: 600;
    color: #475569;
    text-decoration: none;
    transition: all 0.15s ease;
}
.kunena-nav-link .material-icons {
    font-size: 16px;
}
.kunena-nav-link:hover {
    color: var(--primary, #2e6248);
    background: rgba(46, 98, 72, 0.08);
}
.kunena-nav-link.active {
    background: var(--primary, #2e6248);
    color: #ffffff;
    font-weight: 700;
}
.kunena-nav-link.active .material-icons {
    color: #ffffff;
}

.kunena-navbar-auth {
    display: flex;
    align-items: center;
    gap: 8px;
}

.kunena-user-badge {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 5px 12px;
    border-radius: 20px;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    text-decoration: none;
    color: #1e293b;
    font-size: 12px;
    font-weight: 600;
}

.kunena-avatar-mini {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: var(--primary, #2e6248);
    color: #ffffff;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    flex-shrink: 0;
}

.kunena-btn-primary {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    background: var(--primary, #2e6248);
    color: #ffffff;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    border: none;
    transition: all 0.15s ease;
}
.kunena-btn-primary:hover {
    opacity: 0.92;
    transform: translateY(-1px);
}

.kunena-btn-secondary {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 14px;
    background: #ffffff;
    color: #334155;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.15s ease;
}
.kunena-btn-secondary:hover {
    border-color: var(--primary, #2e6248);
    color: var(--primary, #2e6248);
}

.kunena-breadcrumb {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 9px 20px;
    background: #ffffff;
    font-size: 12px;
    color: #64748b;
    border-bottom: 1px solid #f1f5f9;
    overflow-x: auto;
}
.kunena-breadcrumb a {
    color: #64748b;
    text-decoration: none;
    display: flex;
    align-items: center;
    gap: 4px;
}
.kunena-breadcrumb a:hover {
    color: var(--primary, #2e6248);
    text-decoration: underline;
}
.kunena-breadcrumb-sep {
    color: #cbd5e1;
    font-size: 12px;
}
.kunena-breadcrumb-current {
    font-weight: 700;
    color: #0f172a;
}

/* Category Cards */
.kunena-cat-card {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-left: 6px solid var(--primary, #2e6248);
    border-radius: 14px;
    margin-bottom: 28px;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.04);
    overflow: hidden;
}

.kunena-cat-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 14px 22px;
    background: linear-gradient(to right, #f8fafc, #f1f5f9);
    border-bottom: 1px solid #e2e8f0;
}

.kunena-cat-title-group {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.kunena-cat-icon {
    font-size: 22px;
    color: var(--primary, #2e6248);
}

.kunena-cat-title {
    font-size: 1.15rem;
    font-weight: 800;
    color: #0f172a;
    margin: 0;
    letter-spacing: -0.01em;
}

.kunena-cat-badge {
    background: rgba(46, 98, 72, 0.12);
    color: var(--primary, #2e6248);
    font-size: 11.5px;
    font-weight: 700;
    padding: 3px 10px;
    border-radius: 12px;
}

.kunena-collapse-btn {
    width: 28px;
    height: 28px;
    border-radius: 6px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #475569;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.15s ease;
}
.kunena-collapse-btn:hover {
    background: #f1f5f9;
    color: #0f172a;
    border-color: #94a3b8;
}

/* Subhead Bar */
.kunena-subhead {
    display: grid;
    grid-template-columns: minmax(340px, 1fr) 150px 320px;
    padding: 10px 22px;
    background: #eef2f6;
    border-bottom: 1px solid #e2e8f0;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.06em;
    color: #475569;
}
.kunena-subhead-stats {
    text-align: center;
}
.kunena-subhead-last {
    padding-left: 10px;
}

/* Board Rows */
.kunena-board-row {
    display: grid;
    grid-template-columns: minmax(340px, 1fr) 150px 320px;
    padding: 16px 22px;
    border-bottom: 1px solid #f1f5f9;
    align-items: center;
    background: #ffffff;
    transition: background 0.15s ease;
}
.kunena-board-row:last-child {
    border-bottom: none;
}
.kunena-board-row:hover {
    background: #f8fafc;
}

.kunena-board-main {
    display: flex;
    align-items: flex-start;
    gap: 16px;
}

.kunena-board-icon {
    width: 44px;
    height: 44px;
    border-radius: 12px;
    background: rgba(46, 98, 72, 0.1);
    color: var(--primary, #2e6248);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    font-size: 22px;
}

.kunena-board-info {
    min-width: 0;
    flex: 1;
}

.kunena-board-title-line {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.kunena-board-title {
    font-size: 1.02rem;
    font-weight: 700;
    color: #0f172a;
    text-decoration: none;
    transition: color 0.15s ease;
}
.kunena-board-title:hover {
    color: var(--primary, #2e6248);
    text-decoration: underline;
}

.kunena-lock-icon {
    font-size: 16px;
    color: #eab308;
}

.kunena-board-desc {
    font-size: 12.5px;
    color: #64748b;
    margin: 4px 0 0 0;
    line-height: 1.45;
}

.kunena-board-stats {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 16px;
    text-align: center;
    border-left: 1px solid #f1f5f9;
    border-right: 1px solid #f1f5f9;
    padding: 0 10px;
}

.kunena-stat-item {
    display: flex;
    flex-direction: column;
    align-items: center;
}
.kunena-stat-num {
    font-size: 14px;
    font-weight: 800;
    color: #1e293b;
    line-height: 1.1;
}
.kunena-stat-lbl {
    font-size: 11px;
    color: #64748b;
    font-weight: 500;
}

.kunena-board-lastpost {
    display: flex;
    align-items: center;
    gap: 12px;
    padding-left: 12px;
    font-size: 12px;
}

.kunena-lastpost-info {
    min-width: 0;
    flex: 1;
    line-height: 1.35;
}
.kunena-lastpost-title {
    font-weight: 700;
    color: #1e293b;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    max-width: 250px;
}
.kunena-lastpost-title a {
    color: #1e293b;
    text-decoration: none;
}
.kunena-lastpost-title a:hover {
    color: var(--primary, #2e6248);
    text-decoration: underline;
}
.kunena-lastpost-meta {
    font-size: 11px;
    color: #64748b;
    margin-top: 2px;
}
.kunena-no-post {
    color: #94a3b8;
    font-size: 12px;
    font-style: italic;
    display: flex;
    align-items: center;
    gap: 6px;
}

/* Widgets */
.kunena-widget-card {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-left: 6px solid #64748b;
    border-radius: 14px;
    margin-bottom: 24px;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.03);
    overflow: hidden;
}
.kunena-widget-card.stats {
    border-left-color: #2563eb;
}

.kunena-widget-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 22px;
    background: linear-gradient(to right, #f8fafc, #f1f5f9);
    border-bottom: 1px solid #e2e8f0;
    font-weight: 700;
    font-size: 13.5px;
    color: #0f172a;
}
.kunena-widget-header-title {
    display: flex;
    align-items: center;
    gap: 8px;
}

.kunena-widget-body {
    padding: 18px 22px;
    font-size: 12.5px;
    color: #334155;
}

.kunena-legend-row {
    display: flex;
    align-items: center;
    gap: 16px;
    flex-wrap: wrap;
    margin-top: 14px;
    padding-top: 12px;
    border-top: 1px solid #f1f5f9;
    font-size: 11.5px;
}
.kunena-legend-item {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-weight: 700;
}
.kunena-legend-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    display: inline-block;
}

.kunena-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 20px;
}
.kunena-stats-col {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.kunena-stats-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding-bottom: 6px;
    border-bottom: 1px solid #f1f5f9;
    font-size: 12.5px;
}
.kunena-stats-row:last-child {
    border-bottom: none;
}
.kunena-stats-label {
    color: #64748b;
}
.kunena-stats-val {
    font-weight: 800;
    color: #0f172a;
}

/* Pagination & Filter */
.kunena-page-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 5px 12px;
    border-radius: 8px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    color: #1e293b;
    text-decoration: none;
    font-size: 12px;
    min-width: 30px;
    height: 30px;
    transition: all 0.15s ease;
}
.kunena-page-btn:hover:not(.disabled) {
    border-color: var(--primary, #2e6248);
    color: var(--primary, #2e6248);
    background: rgba(46, 98, 72, 0.05);
}
.kunena-page-btn.active {
    background: var(--primary, #2e6248);
    color: #ffffff;
    border-color: var(--primary, #2e6248);
    font-weight: 700;
}
.kunena-page-btn.disabled {
    opacity: 0.5;
    pointer-events: none;
}

/* --- Post Topic View (Kunena Style) --- */
.kunena-post-card {
    display: flex;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 12px;
    margin-bottom: 20px;
    overflow: hidden;
    box-shadow: 0 3px 10px rgba(0, 0, 0, 0.03);
}
.kunena-post-author {
    width: 220px;
    min-width: 200px;
    background: #f8fafc;
    border-right: 1px solid #e2e8f0;
    padding: 20px 16px;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    gap: 10px;
}
.kunena-post-body {
    flex: 1;
    padding: 20px 24px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.kunena-post-topbar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-bottom: 10px;
    margin-bottom: 16px;
    border-bottom: 1px solid #f1f5f9;
    font-size: 12px;
    color: #64748b;
}
.kunena-post-actions {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding-top: 14px;
    margin-top: 16px;
    border-top: 1px solid #f1f5f9;
    font-size: 12px;
}

/* Responsive */
@media (max-width: 860px) {
    .kunena-post-card {
        flex-direction: column;
    }
    .kunena-post-author {
        width: 100%;
        border-right: none;
        border-bottom: 1px solid #e2e8f0;
        flex-direction: row;
        text-align: left;
    }
    .kunena-subhead {
        display: none;
    }
    .kunena-board-row {
        grid-template-columns: 1fr;
        gap: 12px;
        padding: 14px 16px;
    }
    .kunena-board-stats {
        border-left: none;
        border-right: none;
        justify-content: flex-start;
        padding: 0;
        gap: 20px;
    }
    .kunena-board-lastpost {
        padding-left: 0;
        border-top: 1px dashed #f1f5f9;
        padding-top: 10px;
    }
}

/* Blockquotes & Zitate */
.forum-quote,
.forum-post-content blockquote {
    margin: 14px 0;
    padding: 12px 18px;
    background: #f8fafc;
    border-left: 4px solid var(--primary, #2e6248);
    border-radius: 0 10px 10px 0;
    font-size: 13.5px;
    color: #334155;
    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
}
.forum-quote .quote-author {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 700;
    color: var(--primary, #2e6248);
    margin-bottom: 6px;
    padding-bottom: 4px;
    border-bottom: 1px solid #e2e8f0;
}
.forum-quote .quote-body {
    font-style: italic;
    line-height: 1.6;
}

/* GitHub-inspirierte Aufzählungen & nummerierte Listen */
.forum-post-content ul.forum-list {
    margin: 10px 0 14px 0;
    padding: 0;
    list-style: none;
}
.forum-post-content ul.forum-list li {
    position: relative;
    margin: 8px 0;
    padding: 3px 0 3px 14px;
    border-left: 3px solid #cbd5e1;
    color: #334155;
    line-height: 1.6;
    transition: border-color 0.15s ease;
}
.forum-post-content ul.forum-list li:hover {
    border-left-color: var(--primary, #2e6248);
}
.forum-post-content ol.forum-list-ordered {
    margin: 10px 0 14px 0;
    padding: 0 0 0 24px;
    list-style: decimal;
    border-left: 3px solid #cbd5e1;
}
.forum-post-content ol.forum-list-ordered li {
    margin: 6px 0;
    padding: 2px 0 2px 6px;
    color: #334155;
    line-height: 1.6;
}
.forum-post-content ol.forum-list-ordered li::marker {
    color: var(--primary, #2e6248);
    font-weight: 700;
}

/* Inline Code */
.forum-post-content code:not(pre code) {
    background: #f1f5f9;
    color: #0f172a;
    padding: 2px 6px;
    border-radius: 4px;
    font-size: 0.9em;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    border: 1px solid #e2e8f0;
}

/* Fenced Code Blocks */
.forum-code-wrapper {
    margin: 16px 0;
    border-radius: 10px;
    overflow: hidden;
    background: #0f172a;
    border: 1px solid #1e293b;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
}
.forum-code-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 8px 16px;
    background: #1e293b;
    border-bottom: 1px solid #334155;
    font-size: 11px;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-weight: 700;
    color: #94a3b8;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}
.forum-code-copy {
    background: transparent;
    border: 1px solid #475569;
    border-radius: 4px;
    color: #cbd5e1;
    font-size: 11px;
    padding: 2px 8px;
    cursor: pointer;
    transition: all 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}
.forum-code-copy:hover {
    background: rgba(255, 255, 255, 0.1);
    color: #ffffff;
    border-color: #94a3b8;
}
.forum-code-block {
    margin: 0;
    padding: 16px;
    overflow-x: auto;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    font-size: 13px;
    line-height: 1.6;
    color: #f8fafc;
    background: #0f172a;
}
.forum-code-block code {
    background: transparent !important;
    padding: 0 !important;
    border: none !important;
    color: inherit;
    font-family: inherit;
}
</style>

<script<?= class_exists('SecurityManager') ? SecurityManager::cspNonceAttr() : '' ?>>
function copyForumCode(btn) {
    const wrapper = btn.closest('.forum-code-wrapper');
    if (!wrapper) return;
    const codeEl = wrapper.querySelector('pre code') || wrapper.querySelector('pre');
    if (!codeEl) return;
    navigator.clipboard.writeText(codeEl.innerText).then(() => {
        const orig = btn.innerHTML;
        btn.innerHTML = '<span class="material-icons" style="font-size:13px; vertical-align:middle;">check</span> Kopiert! ✓';
        setTimeout(() => { btn.innerHTML = orig; }, 2000);
    });
}

function encodeBase64UrlUtf8(str) {
    const bytes = new TextEncoder().encode(str == null ? '' : String(str));
    let bin = '';
    const chunkSize = 0x8000;
    for (let i = 0; i < bytes.length; i += chunkSize) {
        bin += String.fromCharCode.apply(null, bytes.subarray(i, i + chunkSize));
    }
    return btoa(bin).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
}

document.addEventListener('submit', function(e) {
    const form = e.target;
    if (!form || form.nodeName !== 'FORM') return;
    const spec = form.getAttribute('data-waf-encode');
    if (!spec) return;

    const fields = spec.split(',').map(s => s.trim()).filter(Boolean);
    if (!fields.length) return;

    try {
        fields.forEach(function(field) {
            const el = form.querySelector('[name="' + field + '"]');
            if (!el) return;
            const hiddenName = field + '_b64';
            let hidden = form.querySelector('input[type="hidden"][name="' + hiddenName + '"]');
            if (!hidden) {
                hidden = document.createElement('input');
                hidden.type = 'hidden';
                hidden.name = hiddenName;
                hidden.setAttribute('data-waf-generated', '1');
                form.appendChild(hidden);
            }
            hidden.value = encodeBase64UrlUtf8(el.value);
            el.dataset.wafOrigName = field;
            el.removeAttribute('name');
        });

        let flag = form.querySelector('input[type="hidden"][name="waf_encoded"]');
        if (!flag) {
            flag = document.createElement('input');
            flag.type = 'hidden';
            flag.name = 'waf_encoded';
            flag.value = '1';
            flag.setAttribute('data-waf-generated', '1');
            form.appendChild(flag);
        }
    } catch (err) {
        // Fallback: Felder im Klartext belassen, falls TextEncoder/btoa unerwartet fehlschlägt
        form.querySelectorAll('[data-waf-orig-name]').forEach(function(el) {
            el.setAttribute('name', el.dataset.wafOrigName);
            delete el.dataset.wafOrigName;
        });
        form.querySelectorAll('input[data-waf-generated="1"]').forEach(function(el) {
            el.remove();
        });
    }
});

window.addEventListener('pageshow', function() {
    document.querySelectorAll('form[data-waf-encode]').forEach(function(form) {
        form.querySelectorAll('[data-waf-orig-name]').forEach(function(el) {
            if (!el.getAttribute('name')) {
                el.setAttribute('name', el.dataset.wafOrigName);
            }
            delete el.dataset.wafOrigName;
        });
        form.querySelectorAll('input[data-waf-generated="1"]').forEach(function(el) {
            el.remove();
        });
    });
});

document.addEventListener('submit', function(e) {
    const form = e.target && e.target.closest ? e.target.closest('form[data-forum-confirm]') : null;
    if (!form) return;
    const msg = form.getAttribute('data-forum-confirm') || '';
    if (msg && !window.confirm(msg)) {
        e.preventDefault();
    }
});

document.addEventListener('click', function(e) {
    const el = e.target && e.target.closest ? e.target.closest('[data-forum-action]') : null;
    if (!el) return;
    const act = el.getAttribute('data-forum-action');
    switch (act) {
        case 'dismiss-announcement': {
            const bar = document.getElementById('forum_announcement_bar');
            if (bar) bar.style.display = 'none';
            sessionStorage.setItem('forum_announcement_dismissed', '1');
            break;
        }
        case 'toggle-category':
            if (typeof toggleKunenaCategory === 'function') {
                toggleKunenaCategory(el.getAttribute('data-target') || '', el);
            }
            break;
        case 'show-modal': {
            e.preventDefault();
            e.stopPropagation();
            const dlg = document.getElementById(el.getAttribute('data-target') || '');
            if (dlg && typeof dlg.showModal === 'function') dlg.showModal();
            break;
        }
        case 'close-dialog': {
            const dlg = el.closest('dialog');
            if (dlg && typeof dlg.close === 'function') dlg.close();
            break;
        }
        case 'open-legal-privacy': {
            const dlg = el.closest('dialog');
            if (dlg && typeof dlg.close === 'function') dlg.close();
            const t = document.getElementById('menu-toggle-impressum');
            if (t) t.checked = true;
            if (typeof switchLegalTab === 'function') switchLegalTab('datenschutz');
            break;
        }
        case 'quote-post':
            if (typeof insertQuoteFromButton === 'function') insertQuoteFromButton(el);
            break;
        case 'edit-post':
            if (typeof openEditPostFromButton === 'function') openEditPostFromButton(el);
            break;
        case 'report-post':
            if (typeof openReportModal === 'function') openReportModal(el.getAttribute('data-post-id') || '');
            break;
        case 'cancel-reply':
            if (typeof cancelReply === 'function') cancelReply();
            break;
        case 'cancel-inline-edit':
            if (typeof cancelInlineEdit === 'function') cancelInlineEdit();
            break;
        case 'switch-editor-tab':
            if (typeof switchEditorTab === 'function') {
                switchEditorTab(
                    el.getAttribute('data-mode') || 'write',
                    el.getAttribute('data-editor') || '',
                    el.getAttribute('data-preview') || '',
                    el.getAttribute('data-btn-write') || '',
                    el.getAttribute('data-btn-preview') || ''
                );
            }
            break;
        case 'md-insert': {
            const ta = el.getAttribute('data-textarea') || '';
            const prefix = (el.getAttribute('data-prefix') || '').replace(/\\n/g, '\n');
            const suffix = (el.getAttribute('data-suffix') || '').replace(/\\n/g, '\n');
            const ph = el.getAttribute('data-placeholder') || '';
            if (ta && typeof insertForumMarkdown === 'function') {
                insertForumMarkdown(ta, prefix, suffix, ph);
            } else if (typeof insertTopicMarkdown === 'function') {
                insertTopicMarkdown(prefix, suffix, ph);
            }
            break;
        }
        case 'md-list': {
            const ta = el.getAttribute('data-textarea') || '';
            const lt = el.getAttribute('data-list-type') || 'ul';
            if (ta && typeof insertForumList === 'function') {
                insertForumList(ta, lt);
            } else if (typeof insertTopicList === 'function') {
                insertTopicList(lt);
            }
            break;
        }
    }
});
</script>
