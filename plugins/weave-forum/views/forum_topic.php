<?php
/**
 * Frontend: Forum Topic View (Posts & Replies)
 */
if (!defined('WEAVE_VERSION') && !defined('DEFAULT_ADMIN_PASSWORD')) {
    exit;
}

$topicId = trim($_GET['id'] ?? '');
$topic = ForumManager::getTopic($topicId);
$tr = static fn(string $key, string $default, array $params = []): string => function_exists('__')
    ? __($key, $default, null, $params)
    : str_replace(array_map(static fn($k) => '{' . $k . '}', array_keys($params)), array_values($params), $default);

if (!$topic) {
    echo '<div style="padding:20px; border-radius:12px; background:#fef2f2; border:1px solid #fecaca; color:#991b1b; text-align:center;">' . htmlspecialchars($tr('forum.board.not_found', 'Das gewünschte Forum wurde nicht gefunden.')) . '</div>';
    return;
}

$board = ForumManager::getBoard($topic['board_id']);
$currentUser = class_exists('ForumUserManager') ? ForumUserManager::getCurrentUser() : null;
$canReadBoard = $board ? ForumManager::canUserReadBoard($board, $currentUser) : true;

if (!$canReadBoard) {
    ?>
    <div class="kunena-cat-card" style="text-align: center; padding: 50px 24px; margin: 30px auto; max-width: 680px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); border-radius: 14px; border-left: 6px solid #f59e0b;">
        <div style="width: 64px; height: 64px; margin: 0 auto 16px auto; border-radius: 50%; background: #fef3c7; color: #d97706; display: flex; align-items: center; justify-content: center;">
            <span class="material-icons" style="font-size: 34px;">lock</span>
        </div>
        <h2 style="font-size: 1.4rem; font-weight: 800; color: #0f172a; margin-bottom: 8px;">
            <?= htmlspecialchars($tr('forum.board.reg_required_title', 'Registrierung erforderlich')) ?>
        </h2>
        <p style="font-size: 14px; color: #64748b; line-height: 1.6; max-width: 520px; margin: 0 auto 24px auto;">
            <?= htmlspecialchars($tr('forum.index.protected_content', 'Inhalte geschützt • Anmelden')) ?> (<strong><?= htmlspecialchars($board['title'] ?? $tr('forum.nav_label', 'Forum')) ?></strong>)
        </p>
        <div style="display: flex; justify-content: center; align-items: center; gap: 12px; flex-wrap: wrap;">
            <a href="?page=forum&view=login" class="kunena-btn-primary" style="padding: 10px 22px; font-size: 14px; display:inline-flex; align-items:center; gap:6px;">
                <span class="material-icons" style="font-size: 18px;">login</span> <?= htmlspecialchars($tr('forum.board.login_now', 'Jetzt anmelden')) ?>
            </a>
            <a href="?page=forum&view=register" class="kunena-btn-secondary" style="padding: 10px 22px; font-size: 14px; display:inline-flex; align-items:center; gap:6px;">
                <span class="material-icons" style="font-size: 18px;">person_add</span> <?= htmlspecialchars($tr('forum.board.register_free', 'Kostenlos registrieren')) ?>
            </a>
        </div>
    </div>
    <?php
    return;
}

// Aufrufe nur bei leseberechtigtem Zugriff erhöhen (einmal pro Session)
if (ForumManager::incrementTopicViews($topicId)) {
    $topic['views'] = (int)($topic['views'] ?? 0) + 1;
}
$topicViews = (int)($topic['views'] ?? 0);

$page = max(1, (int)($_GET['p'] ?? 1));
$perPage = 15;
$totalPosts = ForumManager::countPosts($topicId);
$posts = ForumManager::getPosts($topicId, $page, $perPage);
$totalPages = ceil($totalPosts / $perPage);

$currentUser = class_exists('ForumUserManager') ? ForumUserManager::getCurrentUser() : null;
$isMod = class_exists('ForumUserManager') ? ForumUserManager::userCan('moderate', $currentUser) : false;
$canReply = class_exists('ForumUserManager') ? ForumUserManager::userCan('reply', $currentUser, $board) : false;
$isSubscribed = $currentUser ? ForumManager::isSubscribed($currentUser['id'], $topicId) : false;
$allBoards = ForumManager::getBoards();
$topicPollBundle = class_exists('ForumPollManager')
    ? ForumPollManager::getPollsForTopic($topicId)
    : ['topic_polls' => [], 'post_polls' => []];
$globalPollFlash = $_SESSION['forum_poll_flash']['global'] ?? null;
unset($_SESSION['forum_poll_flash']['global']);
?>

<style>
.kunena-topic-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    padding-bottom: 16px;
    margin-bottom: 20px;
    border-bottom: 1px solid #e2e8f0;
}
.kunena-topic-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 9px;
    border-radius: 6px;
    font-size: 11.5px;
    font-weight: 700;
}
.kunena-mod-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    padding: 12px 18px;
    margin-bottom: 20px;
    border-radius: 12px;
    background: #fffbeb;
    border: 1px solid #fde68a;
    font-size: 12.5px;
}
dialog.kunena-dialog {
    border: none;
    border-radius: 14px;
    padding: 0;
    width: 92%;
    max-width: 520px;
    background: #ffffff;
    color: #0f172a;
    box-shadow: 0 20px 50px rgba(15, 23, 42, 0.25);
    margin: auto;
}
dialog.kunena-dialog::backdrop {
    background: rgba(15, 23, 42, 0.55);
    backdrop-filter: blur(3px);
}
.kunena-editor-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
    padding: 8px 12px;
    background: #f8fafc;
    border: 1px solid #cbd5e1;
    border-bottom: none;
    border-radius: 10px 10px 0 0;
}
.kunena-md-tools {
    display: flex;
    align-items: center;
    gap: 4px;
    flex-wrap: wrap;
}
.kunena-md-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 4px;
    padding: 4px 8px;
    border-radius: 6px;
    border: 1px solid transparent;
    background: transparent;
    color: #475569;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.15s ease;
}
.kunena-md-btn:hover {
    background: #ffffff;
    border-color: #cbd5e1;
    color: var(--primary, #2e6248);
}
</style>

<!-- Topic Header -->
<div class="kunena-topic-header">
    <div>
        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:6px;">
            <?php if (!empty($topic['is_pinned'])): ?>
                <span class="kunena-topic-badge" style="background:#fef3c7; color:#b45309; border:1px solid #fde68a;">
                    <span class="material-icons" style="font-size:13px;">push_pin</span> <?= htmlspecialchars($tr('forum.badge.pinned', 'Angepinnt')) ?>
                </span>
            <?php endif; ?>
            <?php if (!empty($topic['is_solved'])): ?>
                <span class="kunena-topic-badge" style="background:#dcfce7; color:#15803d; border:1px solid #bbf7d0;">
                    <span class="material-icons" style="font-size:13px;">check_circle</span> <?= htmlspecialchars($tr('forum.badge.solved', 'Gelöst')) ?>
                </span>
            <?php endif; ?>
            <?php if (!empty($topic['is_locked'])): ?>
                <span class="kunena-topic-badge" style="background:#f1f5f9; color:#475569; border:1px solid #cbd5e1;">
                    <span class="material-icons" style="font-size:13px;">lock</span> <?= htmlspecialchars($tr('forum.badge.closed', 'Geschlossen')) ?>
                </span>
            <?php endif; ?>
            <span style="font-size:12px; color:#64748b;">
                <?= htmlspecialchars($tr('forum.topic.in_board', 'In Forum:')) ?> <a href="?page=forum&view=board&id=<?= urlencode($board['id'] ?? '') ?>" style="color:var(--primary, #2e6248); font-weight:700; text-decoration:none;"><?= htmlspecialchars($board['title'] ?? $tr('forum.nav_label', 'Forum')) ?></a>
            </span>
            <span class="kunena-topic-badge" style="background:#f1f5f9; color:#475569; border:1px solid #e2e8f0;" title="<?= htmlspecialchars($tr('forum.views_label', 'Aufrufe')) ?>">
                <span class="material-icons" style="font-size:13px;">visibility</span> <?= $topicViews ?> <?= htmlspecialchars($topicViews === 1 ? $tr('forum.view_singular', 'Aufruf') : $tr('forum.views_label', 'Aufrufe')) ?>
            </span>
        </div>
        <h2 style="margin:0; font-size:1.5rem; font-weight:800; color:#0f172a;"><?= htmlspecialchars($topic['title']) ?></h2>
    </div>

    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
        <?php 
        $canToggleSolved = $currentUser && (($currentUser['id'] === $topic['author_id']) || $isMod);
        ?>
        <?php if ($canToggleSolved): ?>
            <!-- Gelöst Toggle Button -->
            <form method="post" action="?forum_action=toggle_solved" style="margin:0;">
                <input type="hidden" name="topic_id" value="<?= htmlspecialchars($topic['id']) ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                <button type="submit" class="<?= !empty($topic['is_solved']) ? 'kunena-btn-primary' : 'kunena-btn-secondary' ?>" style="cursor:pointer;">
                    <span class="material-icons" style="font-size:15px;"><?= !empty($topic['is_solved']) ? 'check_circle' : 'task_alt' ?></span>
                    <span><?= !empty($topic['is_solved']) ? htmlspecialchars($tr('forum.badge.solved', 'Gelöst')) . ' ✓' : htmlspecialchars($tr('forum.topic.mark_solved', 'Als gelöst markieren')) ?></span>
                </button>
            </form>
        <?php endif; ?>

        <?php if ($currentUser): ?>
            <!-- Abonnement Toggle -->
            <form method="post" action="?forum_action=toggle_subscription" style="margin:0;">
                <input type="hidden" name="topic_id" value="<?= htmlspecialchars($topic['id']) ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                <button type="submit" class="<?= $isSubscribed ? 'kunena-btn-primary' : 'kunena-btn-secondary' ?>" style="cursor:pointer;">
                    <span class="material-icons" style="font-size:15px;"><?= $isSubscribed ? 'notifications_active' : 'notifications_none' ?></span>
                    <span><?= htmlspecialchars($isSubscribed ? $tr('forum.topic.subscribed', 'Abonniert') : $tr('forum.topic.subscribe', 'Abonnieren')) ?></span>
                </button>
            </form>
        <?php endif; ?>

        <?php if ($canReply && empty($topic['is_locked'])): ?>
            <a href="#reply-box" class="kunena-btn-primary">
                <span class="material-icons" style="font-size:15px;">reply</span> <?= htmlspecialchars($tr('forum.reply_btn', 'Antworten')) ?>
            </a>
        <?php endif; ?>
    </div>
</div>

<!-- Moderation Toolbar (if Moderator / Admin) -->
<?php if ($isMod): ?>
    <div class="kunena-mod-bar">
        <div style="font-weight:700; display:flex; align-items:center; gap:6px; color:#b45309;">
            <span class="material-icons" style="font-size:18px;">shield</span> <?= htmlspecialchars($tr('forum.topic.mod_tools', 'Moderations-Werkzeuge:')) ?>
        </div>
        <div style="display:flex; flex-wrap:wrap; align-items:center; gap:8px;">
            <!-- Pin / Unpin -->
            <form method="post" action="?forum_action=mod_pin_topic" style="margin:0;">
                <input type="hidden" name="topic_id" value="<?= htmlspecialchars($topic['id']) ?>">
                <input type="hidden" name="pinned" value="<?= !empty($topic['is_pinned']) ? '0' : '1' ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                <button type="submit" class="kunena-btn-secondary" style="padding:4px 10px; font-size:11.5px; cursor:pointer;">
                    <?= htmlspecialchars(!empty($topic['is_pinned']) ? $tr('forum.topic.unpin', 'Lösen (Unpin)') : $tr('forum.topic.pin', 'Anpinnen')) ?>
                </button>
            </form>

            <!-- Lock / Unlock -->
            <form method="post" action="?forum_action=mod_lock_topic" style="margin:0;">
                <input type="hidden" name="topic_id" value="<?= htmlspecialchars($topic['id']) ?>">
                <input type="hidden" name="locked" value="<?= !empty($topic['is_locked']) ? '0' : '1' ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                <button type="submit" class="kunena-btn-secondary" style="padding:4px 10px; font-size:11.5px; cursor:pointer;">
                    <?= htmlspecialchars(!empty($topic['is_locked']) ? $tr('forum.topic.unlock', 'Öffnen') : $tr('forum.topic.lock', 'Schließen (Sperren)')) ?>
                </button>
            </form>

            <!-- Move Topic -->
            <button type="button" class="kunena-btn-secondary" style="padding:4px 10px; font-size:11.5px; cursor:pointer;" data-forum-action="show-modal" data-target="modal_move_topic">
                <?= htmlspecialchars($tr('forum.topic.move', 'Verschieben...')) ?>
            </button>

            <!-- Delete Topic -->
            <form method="post" action="?forum_action=mod_delete_topic" style="margin:0;" data-forum-confirm="<?= htmlspecialchars($tr('forum.topic.confirm_delete_topic', 'Möchtest du dieses gesamte Thema wirklich löschen?')) ?>">
                <input type="hidden" name="topic_id" value="<?= htmlspecialchars($topic['id']) ?>">
                <input type="hidden" name="board_id" value="<?= htmlspecialchars($board['id'] ?? '') ?>">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                <button type="submit" class="kunena-btn-secondary" style="padding:4px 10px; font-size:11.5px; color:#dc2626; border-color:#fca5a5; cursor:pointer;"><?= htmlspecialchars($tr('forum.topic.delete_topic', 'Thema löschen')) ?></button>
            </form>
        </div>
    </div>

    <!-- Modal: Move Topic -->
    <dialog id="modal_move_topic" class="kunena-dialog">
        <form method="post" action="?forum_action=mod_move_topic" style="padding:24px; margin:0;">
            <input type="hidden" name="topic_id" value="<?= htmlspecialchars($topic['id']) ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
            
            <h3 style="margin:0 0 14px 0; font-size:1.1rem; font-weight:800;"><?= htmlspecialchars($tr('forum.topic.move_modal_title', 'Thema in ein anderes Forum verschieben')) ?></h3>
            <div style="margin-bottom:18px;">
                <label style="display:block; font-size:13px; font-weight:700; margin-bottom:6px;"><?= htmlspecialchars($tr('forum.topic.move_target_board', 'Zielforum auswählen:')) ?></label>
                <select name="new_board_id" style="width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:13.5px;">
                    <?php foreach ($allBoards as $b): ?>
                        <option value="<?= htmlspecialchars($b['id']) ?>" <?= $b['id'] === $topic['board_id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars($b['title']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div style="display:flex; justify-content:flex-end; gap:10px;">
                <button type="button" class="kunena-btn-secondary" style="cursor:pointer;" data-forum-action="close-dialog"><?= htmlspecialchars($tr('forum.cancel', 'Abbrechen')) ?></button>
                <button type="submit" class="kunena-btn-primary" style="cursor:pointer;"><?= htmlspecialchars($tr('forum.topic.move_btn', 'Verschieben')) ?></button>
            </div>
        </form>
    </dialog>
<?php endif; ?>

<!-- Themen-Umfragen (Phase 35) -->
<?php if (!empty($globalPollFlash['text'])): ?>
    <div style="margin-bottom: 14px; padding: 10px 14px; border-radius: 10px; font-size: 13px; font-weight: 600; background: #fef2f2; color: #991b1b; border: 1px solid #fecaca;">
        <?= htmlspecialchars((string)$globalPollFlash['text']) ?>
    </div>
<?php endif; ?>
<?php if (!empty($topicPollBundle['topic_polls']) && function_exists('weave_forum_render_poll_card')): ?>
    <div class="kunena-topic-polls-wrap" style="margin-bottom: 20px;">
        <?php foreach ($topicPollBundle['topic_polls'] as $tp): ?>
            <?= weave_forum_render_poll_card($tp, $currentUser, $topic, $board) ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Posts List -->
<div style="margin-bottom: 28px;">
    <?php foreach ($posts as $idx => $post): ?>
        <?php 
        $author = class_exists('ForumUserManager') ? (ForumUserManager::getUserById($post['author_id'] ?? '') ?? ForumUserManager::findUser($post['author_name'] ?? '')) : null;
        $authorRole = $author['role'] ?? 'forum_user';
        $authorPriv = class_exists('ForumUserManager') ? ForumUserManager::getPrivacySettings($author) : [
            'show_role' => true, 'show_post_count' => true, 'show_joined_date' => true, 'show_bio' => true, 'show_signature' => true
        ];
        $authorDisplayName = class_exists('ForumUserManager') ? ForumUserManager::getDisplayName($author, $post['author_name'] ?? 'Mitglied') : ($post['author_name'] ?? 'Mitglied');
        $isAuthor = ($currentUser && $currentUser['id'] === ($post['author_id'] ?? ''));
        $canEdit = ($isAuthor || $isMod);
        ?>
        <div id="post-<?= htmlspecialchars($post['id']) ?>" class="kunena-post-card">
            <!-- Left: Author Card -->
            <div class="kunena-post-author">
                <?php if ($currentUser): ?>
                    <?php
                    $effectiveRole = !empty($authorPriv['show_role']) ? $authorRole : 'forum_user';
                    $authorRoleColor = class_exists('ForumUserManager') ? ForumUserManager::getRoleColor($effectiveRole) : '#2563eb';
                    $authorRoleLabel = class_exists('ForumUserManager') ? ForumUserManager::getRoleLabel($effectiveRole) : 'Mitglied';
                    ?>
                    <?php if ($author): ?>
                        <a href="?page=forum&view=user&id=<?= urlencode($author['id']) ?>" style="text-decoration:none; display:inline-block;" title="<?= htmlspecialchars($tr('forum.topic.view_profile', 'Mitgliederprofil ansehen')) ?>">
                            <div class="kunena-avatar-mini" style="width: 48px; height: 48px; font-size: 18px; margin: 0 auto 8px auto;">
                                <?= strtoupper(mb_substr($authorDisplayName, 0, 1)) ?>
                            </div>
                        </a>
                    <?php else: ?>
                        <div class="kunena-avatar-mini" style="width: 48px; height: 48px; font-size: 18px;">
                            <?= strtoupper(mb_substr($authorDisplayName, 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                    <div>
                        <?php if ($author): ?>
                            <a href="?page=forum&view=user&id=<?= urlencode($author['id']) ?>" style="text-decoration:none;" title="<?= htmlspecialchars($tr('forum.topic.view_profile', 'Mitgliederprofil ansehen')) ?>">
                                <strong style="display:block; font-size: 14px; font-weight:700; color: <?= htmlspecialchars($authorRoleColor) ?>">
                                    <?= htmlspecialchars($authorDisplayName) ?>
                                </strong>
                            </a>
                        <?php else: ?>
                            <strong style="display:block; font-size: 14px; font-weight:700; color: <?= htmlspecialchars($authorRoleColor) ?>">
                                <?= htmlspecialchars($authorDisplayName) ?>
                            </strong>
                        <?php endif; ?>

                        <?php if (!empty($authorPriv['show_role'])): ?>
                            <span style="display:inline-block; padding: 2px 8px; margin-top: 4px; border-radius: 6px; font-size: 10px; font-weight: 700; background-color: <?= htmlspecialchars($authorRoleColor) ?>18; color: <?= htmlspecialchars($authorRoleColor) ?>; border: 1px solid <?= htmlspecialchars($authorRoleColor) ?>40;">
                                <?= htmlspecialchars($authorRoleLabel) ?>
                            </span>
                        <?php endif; ?>
                        
                        <?php if ($author && !empty($authorPriv['show_post_count'])): ?>
                            <div style="font-size: 11px; color: #64748b; margin-top: 8px;">
                                <?= (int)($author['post_count'] ?? 0) ?> <?= htmlspecialchars(((int)($author['post_count'] ?? 0)) === 1 ? $tr('forum.post_singular', 'Beitrag') : $tr('forum.post_plural', 'Beiträge')) ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($author && !empty($authorPriv['show_joined_date']) && !empty($author['created_at'])): ?>
                            <div style="font-size: 10.5px; color: #94a3b8; margin-top: 3px;">
                                <?= htmlspecialchars($tr('forum.topic.joined_since', 'Dabei seit {date}', ['date' => substr($author['created_at'], 0, 10)])) ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($author && !empty($authorPriv['show_bio']) && !empty($author['bio'])): ?>
                            <div style="font-size: 11px; color: #475569; margin-top: 8px; padding-top: 6px; border-top: 1px dashed #e2e8f0; line-height: 1.4;">
                                <?= nl2br(htmlspecialchars(mb_substr($author['bio'], 0, 140))) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <!-- Gast-Ansicht: Keine Benutzerdaten anzeigen -->
                    <div class="kunena-avatar-mini" style="width: 44px; height: 44px; font-size: 18px; background: #e2e8f0; color: #64748b;">
                        <span class="material-icons" style="font-size: 22px;">person_outline</span>
                    </div>
                    <div>
                        <span style="display:block; font-size: 12.5px; font-weight:600; color: #64748b;">
                            <?= htmlspecialchars($tr('forum.topic.community_member', 'Community-Mitglied')) ?>
                        </span>
                        <span style="display:block; font-size: 10.5px; color: #94a3b8; margin-top: 4px;">
                            <span class="material-icons" style="font-size: 11px; vertical-align: middle;">lock</span>
                            <?= htmlspecialchars($tr('forum.topic.profile_members_only', 'Profil nur für Mitglieder')) ?>
                        </span>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right: Post Body -->
            <div class="kunena-post-body">
                <div>
                    <!-- Post Header Bar -->
                    <div class="kunena-post-topbar">
                        <span style="display:flex; align-items:center; gap:4px;">
                            <span class="material-icons" style="font-size: 14px;">schedule</span>
                            <?= ForumManager::formatRelativeTime($post['created_at']) ?> <span style="opacity:0.6;">(<?= htmlspecialchars($post['created_at']) ?>)</span>
                        </span>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <a href="#post-<?= htmlspecialchars($post['id']) ?>" style="color:#64748b; text-decoration:none; font-weight:600;">#<?= $idx + 1 ?></a>
                        </div>
                    </div>

                    <!-- Post Content -->
                    <div id="post-content-<?= htmlspecialchars($post['id']) ?>" class="forum-post-content" style="font-size: 14px; line-height: 1.65; margin-bottom: 16px;">
                        <?= ForumManager::renderFormattedContent($post['content']) ?>
                    </div>
                    <?php if (!empty($topicPollBundle['post_polls'][$post['id']]) && function_exists('weave_forum_render_poll_card')): ?>
                        <div class="kunena-post-polls-wrap" style="margin-bottom: 16px;">
                            <?php foreach ($topicPollBundle['post_polls'][$post['id']] as $pp): ?>
                                <?= weave_forum_render_poll_card($pp, $currentUser, $topic, $board) ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                    <?php if ($canEdit): ?>
                        <div id="post-edit-slot-<?= htmlspecialchars($post['id']) ?>" style="display:none; margin-bottom: 20px;"></div>
                    <?php endif; ?>

                    <!-- Bearbeitungs-Zeitstempel direkt unter dem Beitrag -->
                    <?php if (!empty($post['updated_at'])): ?>
                        <?php
                        $editedTs = strtotime($post['updated_at']);
                        $editedFormatted = $editedTs ? date('d.m.Y \u\m H:i', $editedTs) . ' Uhr' : substr($post['updated_at'], 0, 16);
                        $editedByRaw = trim((string)($post['edited_by'] ?? ''));
                        $editedByDisplay = $editedByRaw;
                        if ($editedByRaw !== '' && class_exists('ForumUserManager')) {
                            if ($author && $editedByRaw === ($author['username'] ?? '')) {
                                $editedByDisplay = $authorDisplayName;
                            } elseif ($currentUser && $editedByRaw === ($currentUser['username'] ?? '')) {
                                $editedByDisplay = ForumUserManager::getDisplayName($currentUser, $editedByRaw);
                            } else {
                                $editorUserObj = ForumUserManager::getUserById($editedByRaw) ?? ForumUserManager::findUser($editedByRaw);
                                if ($editorUserObj) {
                                    $editedByDisplay = ForumUserManager::getDisplayName($editorUserObj, $editedByRaw);
                                }
                            }
                        }
                        ?>
                        <div class="kunena-post-edited" style="display:inline-flex; align-items:center; gap:5px; margin-top:2px; margin-bottom:14px; padding:4px 10px; border-radius:6px; background:#f8fafc; border:1px solid #e2e8f0; font-size:11.5px; color:#64748b;">
                            <span class="material-icons" style="font-size:14px; color:var(--primary, #2e6248);">edit_note</span>
                            <span>Zuletzt bearbeitet am <strong><?= htmlspecialchars($editedFormatted) ?></strong><?php if ($editedByDisplay !== '' && $currentUser): ?> von <strong><?= htmlspecialchars($editedByDisplay) ?></strong><?php endif; ?></span>
                        </div>
                    <?php endif; ?>

                    <!-- User Signature (nur für eingeloggte Mitglieder und wenn vom Autor freigegeben) -->
                    <?php if ($currentUser && !empty($author['signature']) && !empty($authorPriv['show_signature'])): ?>
                        <div style="border-top:1px solid #f1f5f9; padding-top:10px; margin-top:16px; font-size: 12px; color:#64748b; font-style:italic;">
                            <?= nl2br(htmlspecialchars($author['signature'])) ?>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Post Actions Bar -->
                <div class="kunena-post-actions">
                    <!-- Kudos / Danke Button -->
                    <?php
                    $likes = ForumManager::getPostLikes($post['id']);
                    $likeCount = count($likes);
                    $hasLiked = $currentUser ? in_array($currentUser['id'], $likes, true) : false;
                    ?>
                    <div>
                        <?php if ($currentUser && !$isAuthor): ?>
                            <form method="post" action="?forum_action=toggle_like" style="margin:0; display:inline;">
                                <input type="hidden" name="post_id" value="<?= htmlspecialchars($post['id']) ?>">
                                <input type="hidden" name="topic_id" value="<?= htmlspecialchars($topic['id']) ?>">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                                <button type="submit" class="<?= $hasLiked ? 'kunena-btn-primary' : 'kunena-btn-secondary' ?>" style="padding:4px 10px; font-size:11.5px; cursor:pointer;" title="<?= htmlspecialchars($tr('forum.topic.like_title', 'Diesen Beitrag als hilfreich markieren')) ?>">
                                    <span class="material-icons" style="font-size:14px;"><?= $hasLiked ? 'favorite' : 'favorite_border' ?></span>
                                    <span><?= htmlspecialchars($hasLiked ? $tr('forum.topic.helpful', 'Hilfreich') : $tr('forum.topic.thanks', 'Danke')) ?></span>
                                    <?php if ($likeCount > 0): ?>
                                        <span style="font-weight:800; margin-left:2px;">(<?= $likeCount ?>)</span>
                                    <?php endif; ?>
                                </button>
                            </form>
                        <?php elseif ($likeCount > 0): ?>
                            <span style="display:inline-flex; align-items:center; gap:4px; font-size:11.5px; color:#64748b; background:#f8fafc; padding:3px 9px; border-radius:6px; border:1px solid #e2e8f0;">
                                <span class="material-icons" style="font-size:13px; color:#f43f5e;">favorite</span> <?= $likeCount ?> <?= htmlspecialchars($likeCount === 1 ? $tr('forum.topic.thanks', 'Danke') : $tr('forum.topic.thanks_plural', 'Dankes')) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">
                        <?php
                        $authorB64 = base64_encode($authorDisplayName);
                        $contentB64 = base64_encode((string)($post['content'] ?? ''));
                        ?>
                        <!-- Zitat-Button -->
                        <?php if ($currentUser): ?>
                            <button type="button" class="kunena-btn-secondary" style="padding:4px 10px; font-size:11.5px; cursor:pointer;"
                                    data-author-b64="<?= $authorB64 ?>"
                                    data-content-b64="<?= $contentB64 ?>"
                                    data-forum-action="quote-post">
                                <span class="material-icons" style="font-size:14px;">format_quote</span> <?= htmlspecialchars($tr('forum.topic.quote_btn', 'Zitieren')) ?>
                            </button>
                        <?php endif; ?>

                        <!-- Edit Button -->
                        <?php if ($canEdit): ?>
                            <button type="button" class="kunena-btn-secondary" style="padding:4px 10px; font-size:11.5px; cursor:pointer;"
                                    data-post-id="<?= htmlspecialchars($post['id']) ?>"
                                    data-content-b64="<?= $contentB64 ?>"
                                    data-forum-action="edit-post">
                                <span class="material-icons" style="font-size:14px;">edit</span> <?= htmlspecialchars($tr('forum.topic.edit_btn', 'Bearbeiten')) ?>
                            </button>
                        <?php endif; ?>

                        <!-- Delete Button (Mod) -->
                        <?php if ($isMod): ?>
                            <form method="post" action="?forum_action=mod_delete_post" style="margin:0; display:inline;" data-forum-confirm="<?= htmlspecialchars($tr('forum.topic.confirm_delete_post', 'Diesen Beitrag wirklich löschen?')) ?>">
                                <input type="hidden" name="post_id" value="<?= htmlspecialchars($post['id']) ?>">
                                <input type="hidden" name="topic_id" value="<?= htmlspecialchars($topic['id']) ?>">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
                                <button type="submit" class="kunena-btn-secondary" style="padding:4px 8px; color:#dc2626; border-color:#fca5a5; cursor:pointer;" title="<?= htmlspecialchars($tr('forum.topic.delete_post_title', 'Beitrag löschen')) ?>">
                                    <span class="material-icons" style="font-size:14px;">delete</span>
                                </button>
                            </form>
                        <?php endif; ?>

                        <!-- Melden Button -->
                        <?php if ($currentUser && !$isAuthor): ?>
                            <button type="button" class="kunena-btn-secondary" style="padding:4px 8px; color:#64748b; cursor:pointer;" title="<?= htmlspecialchars($tr('forum.topic.report_post_title', 'Beitrag melden')) ?>"
                                     data-forum-action="report-post" data-post-id="<?= htmlspecialchars($post['id']) ?>">
                                <span class="material-icons" style="font-size:14px;">flag</span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<!-- Pagination -->
<?php if ($totalPages > 1): ?>
    <div style="display:flex; justify-content:center; gap:6px; margin-bottom:28px;">
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?page=forum&view=topic&id=<?= urlencode($topicId) ?>&p=<?= $i ?>" 
               class="kunena-page-btn <?= $i === $page ? 'active' : '' ?>">
                <?= $i ?>
            </a>
        <?php endfor; ?>
    </div>
<?php endif; ?>

<!-- Quick Reply Box -->
<div id="reply-box" class="kunena-cat-card" style="padding: 24px;">
    <?php if (!empty($topic['is_locked'])): ?>
        <div style="padding: 16px; text-align: center; color: #64748b;">
            <span class="material-icons" style="font-size: 28px; margin-bottom: 4px;">lock</span>
            <p style="margin:0;"><?= htmlspecialchars($tr('forum.topic.locked_notice', 'Dieses Thema ist geschlossen. Weitere Antworten sind nicht möglich.')) ?></p>
        </div>
    <?php elseif ($canReply): ?>
        <?php 
        $replyError = $_SESSION['forum_reply_error'] ?? '';
        unset($_SESSION['forum_reply_error']);
        ?>
        <?php if (!empty($replyError)): ?>
            <div style="margin-bottom: 16px; padding: 12px 16px; border-radius: 10px; background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; display: flex; align-items: center; gap: 8px;">
                <span class="material-icons">error_outline</span>
                <span><?= htmlspecialchars($replyError) ?></span>
            </div>
        <?php endif; ?>
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:14px;">
            <h3 style="margin:0; font-weight:800; font-size:1.1rem; display:flex; align-items:center; gap:8px;">
                <span class="material-icons" style="color:var(--primary, #2e6248);">reply</span> <?= htmlspecialchars($tr('forum.topic.write_reply', 'Antwort verfassen')) ?>
            </h3>
            <div style="display:flex; align-items:center; gap:6px;">
                <button type="button" id="tab_reply_write" class="kunena-btn-primary" style="cursor:pointer;"
                        data-forum-action="switch-editor-tab" data-mode="write" data-editor="reply_textarea" data-preview="reply_preview_box" data-btn-write="tab_reply_write" data-btn-preview="tab_reply_preview">
                    <?= htmlspecialchars($tr('forum.editor.write', 'Schreiben')) ?>
                </button>
                <button type="button" id="tab_reply_preview" class="kunena-btn-secondary" style="cursor:pointer;"
                        data-forum-action="switch-editor-tab" data-mode="preview" data-editor="reply_textarea" data-preview="reply_preview_box" data-btn-write="tab_reply_write" data-btn-preview="tab_reply_preview">
                    <?= htmlspecialchars($tr('forum.editor.preview', 'Vorschau')) ?>
                </button>
            </div>
        </div>
        <form method="post" action="?forum_action=add_post" data-waf-encode="content" style="margin:0;">
            <input type="hidden" name="topic_id" value="<?= htmlspecialchars($topic['id']) ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">

            <div style="margin-bottom: 14px;">
                <div class="kunena-editor-bar">
                    <div class="kunena-md-tools">
                        <button type="button" class="kunena-md-btn" title="<?= htmlspecialchars($tr('forum.editor.heading', 'Überschrift')) ?>" data-forum-action="md-insert" data-textarea="reply_textarea" data-prefix="## " data-suffix="" data-placeholder="<?= htmlspecialchars($tr('forum.editor.heading', 'Überschrift')) ?>">
                            <strong style="font-size: 13.5px; font-weight: 800; line-height: 1; min-width: 14px; text-align: center;">H</strong>
                        </button>
                        <button type="button" class="kunena-md-btn" title="<?= htmlspecialchars($tr('forum.editor.bold', 'Fett')) ?>" data-forum-action="md-insert" data-textarea="reply_textarea" data-prefix="**" data-suffix="**" data-placeholder="<?= htmlspecialchars($tr('forum.editor.bold', 'Fett')) ?>">
                            <span class="material-icons" style="font-size: 16px;">format_bold</span>
                        </button>
                        <button type="button" class="kunena-md-btn" title="<?= htmlspecialchars($tr('forum.editor.italic', 'Kursiv')) ?>" data-forum-action="md-insert" data-textarea="reply_textarea" data-prefix="*" data-suffix="*" data-placeholder="<?= htmlspecialchars($tr('forum.editor.italic', 'Kursiv')) ?>">
                            <span class="material-icons" style="font-size: 16px;">format_italic</span>
                        </button>
                        <button type="button" class="kunena-md-btn" title="<?= htmlspecialchars($tr('forum.editor.list_ul', 'Aufzählung')) ?>" data-forum-action="md-list" data-textarea="reply_textarea" data-list-type="ul">
                            <span class="material-icons" style="font-size: 16px;">format_list_bulleted</span>
                        </button>
                        <button type="button" class="kunena-md-btn" title="<?= htmlspecialchars($tr('forum.editor.list_ol', 'Nummerierte Liste')) ?>" data-forum-action="md-list" data-textarea="reply_textarea" data-list-type="ol">
                            <span class="material-icons" style="font-size: 16px;">format_list_numbered</span>
                        </button>
                        <button type="button" class="kunena-md-btn" title="<?= htmlspecialchars($tr('forum.editor.quote', 'Zitat')) ?>" data-forum-action="md-insert" data-textarea="reply_textarea" data-prefix="> " data-suffix="" data-placeholder="<?= htmlspecialchars($tr('forum.editor.quote', 'Zitat')) ?>">
                            <span class="material-icons" style="font-size: 16px;">format_quote</span> <?= htmlspecialchars($tr('forum.editor.quote', 'Zitat')) ?>
                        </button>
                        <button type="button" class="kunena-md-btn" title="<?= htmlspecialchars($tr('forum.editor.inline_code', 'Inline')) ?>" data-forum-action="md-insert" data-textarea="reply_textarea" data-prefix="`" data-suffix="`" data-placeholder="code">
                            <span class="material-icons" style="font-size: 16px;">code</span> <?= htmlspecialchars($tr('forum.editor.inline_code', 'Inline')) ?>
                        </button>
                        <button type="button" class="kunena-md-btn" title="<?= htmlspecialchars($tr('forum.editor.code_block', 'Code-Block')) ?>" data-forum-action="md-insert" data-textarea="reply_textarea" data-prefix="```php\n" data-suffix="\n```" data-placeholder="// code">
                            <span class="material-icons" style="font-size: 16px;">terminal</span> <?= htmlspecialchars($tr('forum.editor.code_block', 'Code-Block')) ?>
                        </button>
                        <button type="button" class="kunena-md-btn" title="<?= htmlspecialchars($tr('forum.editor.link', 'Link')) ?>" data-forum-action="md-insert" data-textarea="reply_textarea" data-prefix="[" data-suffix="](https://)" data-placeholder="Link">
                            <span class="material-icons" style="font-size: 16px;">link</span> <?= htmlspecialchars($tr('forum.editor.link', 'Link')) ?>
                        </button>
                    </div>
                </div>
                <textarea id="reply_textarea" name="content" rows="6" required 
                          style="width:100%; padding:12px 14px; border:1px solid #cbd5e1; border-radius:0 0 10px 10px; font-size:14px; font-family:inherit; outline:none; box-sizing:border-box;"
                          placeholder="<?= htmlspecialchars($tr('forum.topic.reply_placeholder', 'Schreibe deine Antwort... (Markdown, Überschriften und Zitate unterstützt)')) ?>"></textarea>
                <div id="reply_preview_box" style="display:none; width:100%; min-height:140px; padding:14px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:0 0 10px 10px; box-sizing:border-box;"></div>
            </div>

            <!-- Optionaler Beitrags-Umfrage-Builder (Phase 35) -->
            <?php if (function_exists('weave_forum_render_poll_builder')) { echo weave_forum_render_poll_builder('reply'); } ?>

            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                <span style="font-size:12px; color:#64748b;"><?= htmlspecialchars($tr('forum.topic.reply_tip', 'Tipp: Mit Zitat-Buttons oben kannst du Textstellen direkt zitieren.')) ?></span>
                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                    <button type="button" class="kunena-btn-secondary" style="padding:10px 16px; font-size:13.5px; cursor:pointer;" data-forum-action="cancel-reply">
                        <span class="material-icons" style="font-size:16px;">close</span> <?= htmlspecialchars($tr('forum.cancel', 'Abbrechen')) ?>
                    </button>
                    <button type="submit" class="kunena-btn-primary" style="padding:10px 22px; font-size:13.5px; cursor:pointer;">
                        <span class="material-icons" style="font-size:16px;">send</span> <?= htmlspecialchars($tr('forum.topic.submit_reply', 'Antwort absenden')) ?>
                    </button>
                </div>
            </div>
        </form>
    <?php else: ?>
        <div style="text-align: center; padding: 24px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px;">
            <div style="display:inline-flex; align-items:center; justify-content:center; width:44px; height:44px; border-radius:50%; background:#e0f2fe; color:#0284c7; margin-bottom:10px;">
                <span class="material-icons" style="font-size:24px;">chat</span>
            </div>
            <h4 style="font-weight: 700; font-size: 15px; color: #1e293b; margin: 0 0 6px 0;"><?= htmlspecialchars($tr('forum.topic.guest_cta_title', 'Möchtest du mitdiskutieren?')) ?></h4>
            <p style="font-size: 13px; color: #64748b; margin: 0 0 16px 0; max-width: 480px; margin-left: auto; margin-right: auto; line-height: 1.5;">
                <?= htmlspecialchars($tr('forum.topic.guest_cta_text', 'Dieses Thema ist für alle Besucher frei lesbar. Um eine Antwort zu verfassen und dich mit der Community auszutauschen, melde dich bitte an oder erstelle dir ein kostenloses Konto.')) ?>
            </p>
            <div style="display: flex; justify-content: center; gap: 10px; flex-wrap: wrap;">
                <a href="?page=forum&view=login" class="kunena-btn-primary" style="padding: 8px 18px; font-size: 13px; display: inline-flex; align-items: center; gap: 6px;">
                    <span class="material-icons" style="font-size: 16px;">login</span> <?= htmlspecialchars($tr('forum.board.login_now', 'Jetzt anmelden')) ?>
                </a>
                <a href="?page=forum&view=register" class="kunena-btn-secondary" style="padding: 8px 18px; font-size: 13px; display: inline-flex; align-items: center; gap: 6px;">
                    <span class="material-icons" style="font-size: 16px;">person_add</span> <?= htmlspecialchars($tr('forum.board.register_free', 'Kostenlos registrieren')) ?>
                </a>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Inline Edit Container (wird beim Klick auf "Bearbeiten" direkt in den jeweiligen Beitrag verschoben) -->
<div id="inline_edit_host" style="display:none;">
    <div id="inline_edit_card" style="background:#ffffff; border:2px solid var(--primary, #2e6248); border-radius:12px; padding:16px; box-shadow:0 6px 20px rgba(15,23,42,0.08);">
        <form method="post" action="?forum_action=edit_post" data-waf-encode="content" style="margin:0;">
            <input type="hidden" name="post_id" id="edit_post_id" value="">
            <input type="hidden" name="topic_id" value="<?= htmlspecialchars($topic['id']) ?>">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">

            <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:10px; margin-bottom:10px;">
                <span style="font-size:14px; font-weight:800; color:var(--primary, #2e6248); display:inline-flex; align-items:center; gap:6px;">
                    <span class="material-icons" style="font-size:18px;">edit_note</span> <?= htmlspecialchars($tr('forum.topic.edit_post_title', 'Beitrag bearbeiten')) ?>
                </span>
                <div style="display:flex; align-items:center; gap:6px;">
                    <button type="button" id="tab_edit_write" class="kunena-btn-primary" style="cursor:pointer; padding:4px 11px; font-size:12px;"
                            data-forum-action="switch-editor-tab" data-mode="write" data-editor="edit_post_content" data-preview="edit_post_preview_box" data-btn-write="tab_edit_write" data-btn-preview="tab_edit_preview">
                        <?= htmlspecialchars($tr('forum.editor.write', 'Schreiben')) ?>
                    </button>
                    <button type="button" id="tab_edit_preview" class="kunena-btn-secondary" style="cursor:pointer; padding:4px 11px; font-size:12px;"
                            data-forum-action="switch-editor-tab" data-mode="preview" data-editor="edit_post_content" data-preview="edit_post_preview_box" data-btn-write="tab_edit_write" data-btn-preview="tab_edit_preview">
                        <?= htmlspecialchars($tr('forum.editor.preview', 'Vorschau')) ?>
                    </button>
                </div>
            </div>

            <div style="margin-bottom:14px;">
                <div class="kunena-editor-bar">
                    <div class="kunena-md-tools">
                        <button type="button" class="kunena-md-btn" title="<?= htmlspecialchars($tr('forum.editor.heading', 'Überschrift')) ?>" data-forum-action="md-insert" data-textarea="edit_post_content" data-prefix="## " data-suffix="" data-placeholder="<?= htmlspecialchars($tr('forum.editor.heading', 'Überschrift')) ?>">
                            <strong style="font-size: 13.5px; font-weight: 800; line-height: 1; min-width: 14px; text-align: center;">H</strong>
                        </button>
                        <button type="button" class="kunena-md-btn" title="<?= htmlspecialchars($tr('forum.editor.bold', 'Fett')) ?>" data-forum-action="md-insert" data-textarea="edit_post_content" data-prefix="**" data-suffix="**" data-placeholder="<?= htmlspecialchars($tr('forum.editor.bold', 'Fett')) ?>">
                            <span class="material-icons" style="font-size: 16px;">format_bold</span>
                        </button>
                        <button type="button" class="kunena-md-btn" title="<?= htmlspecialchars($tr('forum.editor.italic', 'Kursiv')) ?>" data-forum-action="md-insert" data-textarea="edit_post_content" data-prefix="*" data-suffix="*" data-placeholder="<?= htmlspecialchars($tr('forum.editor.italic', 'Kursiv')) ?>">
                            <span class="material-icons" style="font-size: 16px;">format_italic</span>
                        </button>
                        <button type="button" class="kunena-md-btn" title="<?= htmlspecialchars($tr('forum.editor.list_ul', 'Aufzählung')) ?>" data-forum-action="md-list" data-textarea="edit_post_content" data-list-type="ul">
                            <span class="material-icons" style="font-size: 16px;">format_list_bulleted</span>
                        </button>
                        <button type="button" class="kunena-md-btn" title="<?= htmlspecialchars($tr('forum.editor.list_ol', 'Nummerierte Liste')) ?>" data-forum-action="md-list" data-textarea="edit_post_content" data-list-type="ol">
                            <span class="material-icons" style="font-size: 16px;">format_list_numbered</span>
                        </button>
                        <button type="button" class="kunena-md-btn" title="<?= htmlspecialchars($tr('forum.editor.quote', 'Zitat')) ?>" data-forum-action="md-insert" data-textarea="edit_post_content" data-prefix="> " data-suffix="" data-placeholder="<?= htmlspecialchars($tr('forum.editor.quote', 'Zitat')) ?>">
                            <span class="material-icons" style="font-size: 16px;">format_quote</span> <?= htmlspecialchars($tr('forum.editor.quote', 'Zitat')) ?>
                        </button>
                        <button type="button" class="kunena-md-btn" title="<?= htmlspecialchars($tr('forum.editor.inline_code', 'Inline')) ?>" data-forum-action="md-insert" data-textarea="edit_post_content" data-prefix="`" data-suffix="`" data-placeholder="code">
                            <span class="material-icons" style="font-size: 16px;">code</span> <?= htmlspecialchars($tr('forum.editor.inline_code', 'Inline')) ?>
                        </button>
                        <button type="button" class="kunena-md-btn" title="<?= htmlspecialchars($tr('forum.editor.code_block', 'Code-Block')) ?>" data-forum-action="md-insert" data-textarea="edit_post_content" data-prefix="```php\n" data-suffix="\n```" data-placeholder="// code">
                            <span class="material-icons" style="font-size: 16px;">terminal</span> <?= htmlspecialchars($tr('forum.editor.code_block', 'Code-Block')) ?>
                        </button>
                        <button type="button" class="kunena-md-btn" title="<?= htmlspecialchars($tr('forum.editor.link', 'Link')) ?>" data-forum-action="md-insert" data-textarea="edit_post_content" data-prefix="[" data-suffix="](https://)" data-placeholder="Link">
                            <span class="material-icons" style="font-size: 16px;">link</span> <?= htmlspecialchars($tr('forum.editor.link', 'Link')) ?>
                        </button>
                    </div>
                </div>
                <textarea name="content" id="edit_post_content" rows="12" required
                          style="width:100%; min-height:220px; padding:12px 14px; border:1px solid #cbd5e1; border-radius:0 0 10px 10px; font-size:14px; line-height:1.55; font-family:inherit; outline:none; box-sizing:border-box; resize:vertical; overflow-x:hidden;"></textarea>
                <div id="edit_post_preview_box" class="forum-post-content"
                     style="display:none; width:100%; min-height:220px; padding:14px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:0 0 10px 10px; box-sizing:border-box; font-size:14px; line-height:1.65;"></div>
            </div>

            <div style="display:flex; justify-content:flex-end; align-items:center; gap:10px; flex-wrap:wrap;">
                <button type="button" class="kunena-btn-secondary" style="cursor:pointer; padding:8px 16px; font-size:13px;" data-forum-action="cancel-inline-edit">
                    <?= htmlspecialchars($tr('forum.cancel', 'Abbrechen')) ?>
                </button>
                <button type="submit" class="kunena-btn-primary" style="cursor:pointer; padding:8px 18px; font-size:13px;">
                    <span class="material-icons" style="font-size:16px;">save</span> <?= htmlspecialchars($tr('forum.save_changes', 'Änderungen speichern')) ?>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Report Post -->
<dialog id="modal_report_post" class="kunena-dialog">
    <form method="post" action="?forum_action=report_post" data-waf-encode="reason" style="padding:24px; margin:0;">
        <input type="hidden" name="post_id" id="report_post_id" value="">
        <input type="hidden" name="topic_id" value="<?= htmlspecialchars($topic['id']) ?>">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">
        
        <h3 style="margin:0 0 8px 0; font-size:1.1rem; font-weight:800; display:flex; align-items:center; gap:6px; color:#dc2626;">
            <span class="material-icons">flag</span> <?= htmlspecialchars($tr('forum.topic.report_modal_title', 'Beitrag der Moderation melden')) ?>
        </h3>
        <p style="font-size:12.5px; color:#64748b; margin:0 0 14px 0;"><?= htmlspecialchars($tr('forum.topic.report_modal_hint', 'Bitte gib einen Grund für die Meldung an (z. B. Beleidigung, Spam, unpassender Inhalt):')) ?></p>
        
        <div style="margin-bottom:16px;">
            <textarea name="reason" rows="3" required style="width:100%; padding:10px 12px; border:1px solid #cbd5e1; border-radius:8px; font-size:13.5px; font-family:inherit; box-sizing:border-box;" placeholder="<?= htmlspecialchars($tr('forum.topic.report_placeholder', 'Begründung für die Moderatoren...')) ?>"></textarea>
        </div>
        <div style="display:flex; justify-content:flex-end; gap:10px;">
            <button type="button" class="kunena-btn-secondary" style="cursor:pointer;" data-forum-action="close-dialog"><?= htmlspecialchars($tr('forum.cancel', 'Abbrechen')) ?></button>
            <button type="submit" class="kunena-btn-primary" style="background:#dc2626; cursor:pointer;"><?= htmlspecialchars($tr('forum.topic.report_submit', 'Meldung absenden')) ?></button>
        </div>
    </form>
</dialog>

<script<?= class_exists('SecurityManager') ? SecurityManager::cspNonceAttr() : '' ?>>
function decodeBase64Utf8(b64) {
    if (!b64) return '';
    try {
        const binStr = atob(b64);
        const bytes = new Uint8Array(binStr.length);
        for (let i = 0; i < binStr.length; i++) {
            bytes[i] = binStr.charCodeAt(i);
        }
        return new TextDecoder('utf-8').decode(bytes);
    } catch (e) {
        try { return decodeURIComponent(escape(atob(b64))); } catch (_) { return ''; }
    }
}

function insertQuoteFromButton(btn) {
    const author = decodeBase64Utf8(btn.getAttribute('data-author-b64') || '');
    const text = decodeBase64Utf8(btn.getAttribute('data-content-b64') || '');
    insertQuote(author, text);
}

function openEditPostFromButton(btn) {
    const postId = btn.getAttribute('data-post-id') || '';
    const content = decodeBase64Utf8(btn.getAttribute('data-content-b64') || '');
    openEditPostModal(postId, content);
}

function insertForumMarkdown(textareaId, prefix, suffix, placeholder) {
    const area = document.getElementById(textareaId);
    if (!area) return;
    if (textareaId === 'reply_textarea' && area.style.display === 'none') {
        switchEditorTab('write', 'reply_textarea', 'reply_preview_box', 'tab_reply_write', 'tab_reply_preview');
    } else if (textareaId === 'edit_post_content' && area.style.display === 'none') {
        switchEditorTab('write', 'edit_post_content', 'edit_post_preview_box', 'tab_edit_write', 'tab_edit_preview');
    }
    const start = area.selectionStart || 0;
    const end = area.selectionEnd || 0;
    const selected = area.value.substring(start, end);
    const insertText = selected.length > 0 ? selected : placeholder;
    const effectivePrefix = (prefix.startsWith('#') && start > 0 && area.value[start - 1] !== '\n') ? ('\n' + prefix) : prefix;
    const replacement = effectivePrefix + insertText + suffix;

    area.value = area.value.substring(0, start) + replacement + area.value.substring(end);
    area.focus();
    area.setSelectionRange(start + effectivePrefix.length, start + effectivePrefix.length + insertText.length);
}

function insertForumList(textareaId, listType) {
    const area = document.getElementById(textareaId);
    if (!area) return;
    if (textareaId === 'reply_textarea' && area.style.display === 'none') {
        switchEditorTab('write', 'reply_textarea', 'reply_preview_box', 'tab_reply_write', 'tab_reply_preview');
    } else if (textareaId === 'edit_post_content' && area.style.display === 'none') {
        switchEditorTab('write', 'edit_post_content', 'edit_post_preview_box', 'tab_edit_write', 'tab_edit_preview');
    }
    const start = area.selectionStart || 0;
    const end = area.selectionEnd || 0;
    const val = area.value;

    if (start !== end) {
        const lineStart = val.lastIndexOf('\n', start - 1) + 1;
        let lineEnd = val.indexOf('\n', end);
        if (lineEnd === -1) lineEnd = val.length;
        const selectedBlock = val.substring(lineStart, lineEnd);
        const lines = selectedBlock.split('\n');
        const ulRe = /^[ \t]*[-*][ \t]+/;
        const olRe = /^[ \t]*\d+\.[ \t]+/;
        const allMatch = lines.filter(l => l.trim() !== '').every(l => listType === 'ol' ? olRe.test(l) : ulRe.test(l));

        let idx = 1;
        const transformed = lines.map(function(line) {
            if (line.trim() === '') return line;
            if (allMatch) {
                return line.replace(listType === 'ol' ? olRe : ulRe, '');
            }
            const clean = line.replace(ulRe, '').replace(olRe, '');
            return listType === 'ol' ? `${idx++}. ${clean}` : `- ${clean}`;
        }).join('\n');

        area.value = val.substring(0, lineStart) + transformed + val.substring(lineEnd);
        area.focus();
        area.setSelectionRange(lineStart, lineStart + transformed.length);
        return;
    }

    const prefix = (start > 0 && val[start - 1] !== '\n') ? '\n' : '';
    const marker = listType === 'ol' ? '1. ' : '- ';
    const placeholder = 'Listenpunkt';
    const insertion = prefix + marker + placeholder;
    area.value = val.substring(0, start) + insertion + val.substring(end);
    area.focus();
    const selStart = start + prefix.length + marker.length;
    area.setSelectionRange(selStart, selStart + placeholder.length);
}

function cancelReply() {
    const area = document.getElementById('reply_textarea');
    const preview = document.getElementById('reply_preview_box');
    if (area) {
        area.value = '';
        if (area.style.display === 'none') {
            switchEditorTab('write', 'reply_textarea', 'reply_preview_box', 'tab_reply_write', 'tab_reply_preview');
        }
    }
    if (preview) {
        preview.innerHTML = '';
    }
}

function insertQuote(author, text) {
    const area = document.getElementById('reply_textarea');
    if (!area) {
        const replyBox = document.getElementById('reply-box');
        if (replyBox) {
            replyBox.scrollIntoView({ behavior: 'smooth' });
        }
        return;
    }
    if (area.style.display === 'none') {
        switchEditorTab('write', 'reply_textarea', 'reply_preview_box', 'tab_reply_write', 'tab_reply_preview');
    }
    const cleanText = text.replace(/\[quote.*?\[\/quote\]/gs, '').trim();
    area.value += `[quote="${author}"]${cleanText}[/quote]\n\n`;
    area.focus();
    area.scrollIntoView({ behavior: 'smooth' });
}

function renderMarkdownPreview(raw, targetEl) {
    if (!raw.trim()) {
        targetEl.innerHTML = '<span style="color:#64748b; font-style:italic;">' + <?= json_encode($tr('forum.editor.no_preview', 'Keine Vorschau verfügbar (noch nichts geschrieben)...')) ?> + '</span>';
        return;
    }

    const codeTokens = [];
    // 1. Fenced Code Blocks: ```lang ... ```
    let s = raw.replace(/```([a-zA-Z0-9_\-\+]*)\r?\n([\s\S]*?)```/g, function(_, lang, code) {
        const cleanLang = (lang || 'CODE').toUpperCase();
        const safeCode = code.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
        const ph = `%%%FORUM_PREVIEW_CODE_${codeTokens.length}%%%`;
        codeTokens.push(
            `<div class="forum-code-wrapper">` +
            `<div class="forum-code-header"><span class="forum-code-lang">${cleanLang}</span></div>` +
            `<pre class="forum-code-block"><code class="language-${cleanLang.toLowerCase()}">${safeCode}</code></pre>` +
            `</div>`
        );
        return ph;
    });

    // 2. Escape HTML
    s = s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');

    // 3. BBCode Quotes: [quote="User"]Text[/quote]
    s = s.replace(/\[quote(?:="([^"]*)")?\]([\s\S]*?)\[\/quote\]/gi, function(_, author, body) {
        const authorHtml = author ? `<div class="quote-author"><span class="material-icons" style="font-size:14px; vertical-align:middle;">format_quote</span> <strong>${author}</strong> schrieb:</div>` : '';
        return `<blockquote class="forum-quote">${authorHtml}<div class="quote-body">${body.replace(/\n/g, '<br>')}</div></blockquote>`;
    });

    // 4. Markdown Quotes: > Zitatzeile
    s = s.replace(/((?:^|\n)&gt;[^\n]*(?:\n&gt;[^\n]*)*)/g, function(match) {
        const lines = match.trim().split('\n');
        let author = '';
        const cleanLines = [];
        lines.forEach(l => {
            const clean = l.replace(/^&gt;\s?/, '');
            const authorMatch = clean.match(/^\*\*([^*]+)\*\*\s+schrieb:?$/i);
            if (!author && authorMatch) {
                author = authorMatch[1];
            } else {
                cleanLines.push(clean);
            }
        });
        const authorHtml = author ? `<div class="quote-author"><span class="material-icons" style="font-size:14px; vertical-align:middle;">format_quote</span> <strong>${author}</strong> schrieb:</div>` : '';
        return `<blockquote class="forum-quote">${authorHtml}<div class="quote-body">${cleanLines.join('<br>')}</div></blockquote>`;
    });

    // 5. Links: [text](url)
    s = s.replace(/\[([^\]]+)\]\((https?:\/\/[^\s\)\"\']+)(?:\s+"([^"]*)")?\)/g, function(_, label, url, title) {
        const titleAttr = title ? ` title="${title}"` : '';
        return `<a href="${url}" target="_blank" rel="noopener noreferrer"${titleAttr} style="color:var(--primary); font-weight:600; text-decoration:underline;">${label}</a>`;
    });

    // 6. Inline Code: `code`
    s = s.replace(/`([^`]+)`/g, '<code style="background:#f1f5f9; color:#0f172a; padding:2px 6px; border-radius:4px; font-size:0.9em; font-family:monospace; border:1px solid #e2e8f0;">$1</code>');

    // 7. Bold & Italic (strikte Einzeilen-Grenze)
    s = s.replace(/\*\*([^\r\n]+?)\*\*/g, '<strong>$1</strong>');
    s = s.replace(/(?<!\*)\*(?!\s)([^\r\n\*]+?)(?<!\s)\*(?!\*)/g, '<em>$1</em>');

    // 7b. Headings: #, ##, ###
    s = s.replace(/^###[ \t]+([^\r\n]+)(?:\r?\n)?/gm, '<h4 class="forum-heading forum-heading-3" style="margin:0.85em 0 0.35em 0; font-size:1.05em; font-weight:700; line-height:1.35;">$1</h4>');
    s = s.replace(/^##[ \t]+([^\r\n]+)(?:\r?\n)?/gm, '<h3 class="forum-heading forum-heading-2" style="margin:1em 0 0.4em 0; font-size:1.2em; font-weight:800; line-height:1.3;">$1</h3>');
    s = s.replace(/^#[ \t]+([^\r\n]+)(?:\r?\n)?/gm, '<h2 class="forum-heading forum-heading-1" style="margin:1.1em 0 0.45em 0; font-size:1.38em; font-weight:800; line-height:1.25; border-bottom:1px solid rgba(148,163,184,0.3); padding-bottom:0.25em;">$1</h2>');

    // 7c. Aufzählungen ("- Punkt", "* Punkt") und nummerierte Listen ("1. Punkt")
    const listTokens = [];
    s = s.replace(/(?:^[ \t]*[-*][ \t]+[^\r\n]+(?:\r?\n|$))+/gm, function(block) {
        const items = block.replace(/\r?\n$/, '').split(/\r?\n/).map(function(line) {
            return '<li>' + line.replace(/^[ \t]*[-*][ \t]+/, '') + '</li>';
        }).join('');
        const ph = `%%%FORUM_PREVIEW_LIST_${listTokens.length}%%%`;
        listTokens.push(`<ul class="forum-list">${items}</ul>`);
        return ph + '\n';
    });
    s = s.replace(/(?:^[ \t]*\d+\.[ \t]+[^\r\n]+(?:\r?\n|$))+/gm, function(block) {
        const items = block.replace(/\r?\n$/, '').split(/\r?\n/).map(function(line) {
            return '<li>' + line.replace(/^[ \t]*\d+\.[ \t]+/, '') + '</li>';
        }).join('');
        const ph = `%%%FORUM_PREVIEW_LIST_${listTokens.length}%%%`;
        listTokens.push(`<ol class="forum-list forum-list-ordered">${items}</ol>`);
        return ph + '\n';
    });
    s = s.replace(/(%%%FORUM_PREVIEW_LIST_\d+%%%)\r?\n/g, '$1');

    // 8. Line breaks
    s = s.replace(/\n/g, '<br>');

    // 9. Restore list & code tokens
    listTokens.forEach((lt, idx) => {
        s = s.replace(`%%%FORUM_PREVIEW_LIST_${idx}%%%`, lt);
    });
    codeTokens.forEach((ct, idx) => {
        s = s.replace(`%%%FORUM_PREVIEW_CODE_${idx}%%%`, ct);
    });

    targetEl.innerHTML = s;
}

function switchEditorTab(mode, editorId, previewId, btnWriteId, btnPreviewId) {
    const editor = document.getElementById(editorId);
    const preview = document.getElementById(previewId);
    const btnWrite = document.getElementById(btnWriteId);
    const btnPreview = document.getElementById(btnPreviewId);
    if (!editor || !preview) return;

    if (mode === 'preview') {
        renderMarkdownPreview(editor.value, preview);
        editor.style.display = 'none';
        preview.style.display = 'block';
        btnWrite.className = 'kunena-btn-secondary';
        btnPreview.className = 'kunena-btn-primary';
    } else {
        editor.style.display = 'block';
        preview.style.display = 'none';
        btnPreview.className = 'kunena-btn-secondary';
        btnWrite.className = 'kunena-btn-primary';
        editor.focus();
    }
}

let activeInlineEditPostId = null;

function cancelInlineEdit() {
    if (!activeInlineEditPostId) return;
    const prevContent = document.getElementById('post-content-' + activeInlineEditPostId);
    const prevSlot = document.getElementById('post-edit-slot-' + activeInlineEditPostId);
    const card = document.getElementById('inline_edit_card');
    const host = document.getElementById('inline_edit_host');

    if (card && host) host.appendChild(card);
    if (prevSlot) prevSlot.style.display = 'none';
    if (prevContent) prevContent.style.display = '';
    activeInlineEditPostId = null;
}

function openEditPostModal(postId, content) {
    if (activeInlineEditPostId && activeInlineEditPostId !== postId) {
        cancelInlineEdit();
    }
    const contentEl = document.getElementById('post-content-' + postId);
    const slotEl = document.getElementById('post-edit-slot-' + postId);
    const card = document.getElementById('inline_edit_card');
    const idInput = document.getElementById('edit_post_id');
    const textarea = document.getElementById('edit_post_content');
    if (!contentEl || !slotEl || !card || !idInput || !textarea) return;

    idInput.value = postId;
    textarea.value = content;
    switchEditorTab('write', 'edit_post_content', 'edit_post_preview_box', 'tab_edit_write', 'tab_edit_preview');

    contentEl.style.display = 'none';
    slotEl.appendChild(card);
    slotEl.style.display = 'block';
    activeInlineEditPostId = postId;

    // Höhe dynamisch an die Textlänge anpassen (mind. 220px, max. 520px)
    textarea.style.height = 'auto';
    const targetH = Math.min(520, Math.max(220, textarea.scrollHeight + 12));
    textarea.style.height = targetH + 'px';

    slotEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    textarea.focus();
}

function openReportModal(postId) {
    document.getElementById('report_post_id').value = postId;
    document.getElementById('modal_report_post').showModal();
}
</script>
