<?php
/**
 * ============================================================================
 * ARCHITEKTUR- & DESIGN-GOVERNANCE (STRIKTE REGEL):
 * KEIN MENÜ (WEDER IM FRONTEND NOCH IM BACKEND) DARF OHNE VORHERIGE
 * AUSDRÜCKLICHE ZUSTIMMUNG DES BENUTZERS GEÄNDERT, VERSCHOBEN ODER UMPLATZIERT WERDEN!
 * Dies gilt im Backend insbesondere für:
 * - Admin-Header & Abmelde-Menü
 * - Reiter-Navigation (.admin-nav) inklusive aller Reiter, Benennungen und Reihenfolgen
 * ============================================================================
 * 
 * WeaveCMS – Administration Hauptmodul
 * 
 * Orchestriert Authentifizierung (AuthManager), Aktions-Dispatching (AdminController)
 * und das Rendern der modularen Backend-Views.
 *
 * @package WeaveCMS\Admin
 */

require_once '../config.php';

if (!defined('WEAVE_IN_ADMIN')) {
    define('WEAVE_IN_ADMIN', true);
}

// 1. Zentrale Datenbasis (data.json oder SQL) laden
$data_file = '../data.json';
$data = load_data($data_file, [
    'settings' => [
        'upload_dir' => 'images/uploads',
        'admin_password_hash' => '',
        'admin_pin_hash' => ''
    ],
    'texts' => [],
    'gallery' => [],
    'courses' => [],
    'past_courses' => []
]);

// 1.1 Aktive Backend-Sprache initialisieren (DE & EN, strikter Fallback EN)
$admin_lang = LanguageManager::detectAdminLanguage($data);


// Benutzer-Datenmodell initialisieren (Superadmin-Seeding bei Bedarf)
UserManager::ensureInitialized($data);

// Aktive Plugins für Admin-Kontext initialisieren (Phase 13)
PluginManager::loadActivePlugins($data, 'admin');

// 2. Abmeldung (Logout) verarbeiten
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    AuthManager::logout();
    header('Location: ./');
    exit;
}

// 3. Login-Verifikation bei Formularübermittlung
$login_error = '';
if (!empty($_SESSION['login_notice'])) {
    $login_error = $_SESSION['login_notice'];
    unset($_SESSION['login_notice']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $submitted_csrf = $_POST['csrf_token'] ?? '';
    $loginStatus = SecurityManager::getRateLimitStatus('admin_login');
    if (!AuthManager::verifyCsrfToken($submitted_csrf)) {
        $login_error = __a('admin.login.csrf_error', 'Sicherheitswarnung (CSRF): Das Formular-Token ist abgelaufen. Bitte versuche es erneut.');
    } elseif ($loginStatus['limited']) {
        if ($loginStatus['permanent']) {
            http_response_code(403);
            $login_error = __a('admin.login.rate_limited_permanent', 'Zu viele Fehlversuche! Diese IP-Adresse wurde dauerhaft gesperrt. Bitte kontaktiere den Administrator.');
        } else {
            $rem = $loginStatus['remaining'];
            http_response_code(429);
            header('Retry-After: ' . $rem);
            if ($rem >= 3600) {
                $hrs = max(1, (int)ceil($rem / 3600));
                $login_error = __a('admin.login.rate_limited_hours', 'Zu viele Fehlversuche! Der Zugang ist für {hrs} Stunde(n) gesperrt.', null, ['hrs' => $hrs]);
            } else {
                $mins = max(1, (int)ceil($rem / 60));
                $login_error = __a('admin.login.rate_limited_wait', 'Zu viele Fehlversuche! Der Zugang ist für {mins} Minute(n) gesperrt ({rem}s verbleibend).', null, ['mins' => $mins, 'rem' => $rem]);
            }
        }
    } else {
        $username = trim($_POST['username'] ?? 'admin');
        $password = $_POST['password'] ?? '';
        $pin = $_POST['pin'] ?? '';
        $twoFactorCode = trim($_POST["two_factor_code"] ?? "");
        if (AuthManager::login($password, $pin, $data, $username, $twoFactorCode)) {
            save_data($data_file, $data);
            header('Location: ./');
            exit;
        } else {
            $afterStatus = SecurityManager::getRateLimitStatus('admin_login');
            if ($afterStatus['limited']) {
                if ($afterStatus['permanent']) {
                    http_response_code(403);
                    $login_error = __a('admin.login.rate_limited_permanent', 'Zu viele Fehlversuche! Diese IP-Adresse wurde dauerhaft gesperrt. Bitte kontaktiere den Administrator.');
                } else {
                    $rem = $afterStatus['remaining'];
                    http_response_code(429);
                    header('Retry-After: ' . $rem);
                    if ($rem >= 3600) {
                        $hrs = max(1, (int)ceil($rem / 3600));
                        $login_error = __a('admin.login.rate_limited_hours', 'Zu viele Fehlversuche! Der Zugang wurde für {hrs} Stunde(n) gesperrt.', null, ['hrs' => $hrs]);
                    } else {
                        $mins = max(1, (int)ceil($rem / 60));
                        $login_error = __a('admin.login.rate_limited_lock', 'Zu viele Fehlversuche! Der Zugang wurde für {mins} Minute(n) gesperrt.', null, ['mins' => $mins]);
                    }
                }
            } else {
                // Kurze Verzögerung gegen automatisierte Brute-Force-Angriffe
                if (php_sapi_name() !== 'cli') {
                    usleep(800000);
                }
                $attemptsLeft = max(0, SecurityManager::DEFAULT_MAX_ATTEMPTS - $afterStatus['attempts']);
                if (!empty($_SESSION["login_2fa_required"])) {
                    unset($_SESSION["login_2fa_required"]);
                    $login_error = __a("admin.login.2fa_invalid", "Der eingegebene 2FA-Code oder Notfall-Code ist ungültig oder abgelaufen.");
                } else {
                    $login_error = __a("admin.login.failed", "Ungültiges Passwort oder PIN-Code. Bitte versuche es erneut.");
                }
                if ($attemptsLeft > 0) {
                    $login_error .= ' ' . __a('admin.login.attempts_left', '({count} Versuch(e) verbleibend bis zur Sperre)', null, ['count' => $attemptsLeft]);
                }
            }
        }
    }
}

// 4. Authentifizierungs-Check
if (!AuthManager::isLoggedIn($data)) {
    require __DIR__ . '/views/login.php';
    exit;
}

// 4.1 Wenn Sprache im Header umgeschaltet wurde, als Standard für diesen Benutzer persistieren
if (!empty($_GET['admin_lang'])) {
    $paramLang = strtolower(trim($_GET['admin_lang']));
    if (in_array($paramLang, ['de', 'en'], true)) {
        $curUser = UserManager::getCurrentUser($data);
        if (!empty($curUser['id']) && ($curUser['admin_lang'] ?? '') !== $paramLang) {
            UserManager::updateUser($data, $curUser['id'], ['admin_lang' => $paramLang]);
            save_data($data_file, $data);
        }
    }
}

// 5. Download von Backups verarbeiten (nur autorisiert, in Sandbox gesperrt)
if (isset($_GET['action']) && $_GET['action'] === 'download_backup') {
    if (class_exists('SandboxManager') && SandboxManager::isDemoActive()) {
        http_response_code(403);
        die('Backup-Downloads sind im Sandbox-/Demo-Modus aus Sicherheitsgründen deaktiviert.');
    }
    $file = $_GET['file'] ?? '';
    BackupManager::downloadBackup($file);
    exit;
}

// 6. AJAX Action: test_db_migration (Live-Prüfung der MySQL-Verbindung im Adminbereich)
if (isset($_GET['action']) && $_GET['action'] === 'test_db_migration') {
    header('Content-Type: application/json');
    if (class_exists('SandboxManager') && SandboxManager::isDemoActive()) {
        echo json_encode(['success' => false, 'message' => 'Datenbank-Verbindungstests sind im Sandbox-/Demo-Modus deaktiviert.']);
        exit;
    }
    $res = StorageManager::testDbConnection([
        'host' => $_POST['host'] ?? '127.0.0.1',
        'port' => (int)($_POST['port'] ?? 3306),
        'database' => $_POST['database'] ?? '',
        'username' => $_POST['username'] ?? 'root',
        'password' => $_POST['password'] ?? '',
        'create_db' => !empty($_POST['create_db'])
    ]);
    echo json_encode($res);
    exit;
}

// 6.1 AJAX Action: Revisions & Entwurfsmodus (Phase 23)
if (isset($_GET['action']) && $_GET['action'] === 'get_revisions') {
    header('Content-Type: application/json');
    $type = preg_replace('/[^a-zA-Z0-9_\-]/', '', $_GET['item_type'] ?? '');
    $id = preg_replace('/[^a-zA-Z0-9_\-]/', '', $_GET['item_id'] ?? '');
    $revs = RevisionManager::getRevisions($type, $id);
    echo json_encode(['success' => true, 'revisions' => $revs]);
    exit;
}

if (isset($_GET['action']) && $_GET['action'] === 'get_revision_diff') {
    header('Content-Type: application/json');
    $type = preg_replace('/[^a-zA-Z0-9_\-]/', '', $_GET['item_type'] ?? '');
    $id = preg_replace('/[^a-zA-Z0-9_\-]/', '', $_GET['item_id'] ?? '');
    $revId = preg_replace('/[^a-zA-Z0-9_\-]/', '', $_GET['rev_id'] ?? '');

    $rev = RevisionManager::getRevision($type, $id, $revId);
    if (!$rev) {
        echo json_encode(['success' => false, 'error' => __a('admin.revisions.not_found', 'Revision nicht gefunden')]);
        exit;
    }

    $targetKey = ($type === 'page') ? 'pages' : (($type === 'blog') ? 'blog' : '');
    $currentItem = null;
    if ($targetKey && isset($data[$targetKey])) {
        foreach ($data[$targetKey] as $entry) {
            if ((string)($entry['id'] ?? '') === (string)$id) {
                $currentItem = $entry;
                break;
            }
        }
    }

    $oldContent = (string)($rev['data']['content'] ?? ($rev['data']['text'] ?? json_encode($rev['data'], JSON_PRETTY_PRINT)));
    $currentContent = (string)($currentItem['content'] ?? ($currentItem['text'] ?? json_encode($currentItem, JSON_PRETTY_PRINT)));
    $diff = RevisionManager::computeDiff($oldContent, $currentContent);
    $diffHtml = RevisionManager::renderDiffHtml($diff);

    echo json_encode([
        'success' => true,
        'revision' => $rev,
        'diffHtml' => $diffHtml
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'rollback_revision') {
    header('Content-Type: application/json');
    if (class_exists('SandboxManager') && SandboxManager::isDemoActive()) {
        echo json_encode(['success' => false, 'message' => 'Revisions-Wiederherstellung ist im Sandbox-/Demo-Modus deaktiviert.']);
        exit;
    }
    $submitted_csrf = $_POST['csrf_token'] ?? '';
    if (!AuthManager::verifyCsrfToken($submitted_csrf)) {
        echo json_encode(['success' => false, 'message' => __a('admin.msg.csrf_invalid', 'CSRF Token ungültig')]);
        exit;
    }
    $type = preg_replace('/[^a-zA-Z0-9_\-]/', '', $_POST['item_type'] ?? '');
    $id = preg_replace('/[^a-zA-Z0-9_\-]/', '', $_POST['item_id'] ?? '');
    $revId = preg_replace('/[^a-zA-Z0-9_\-]/', '', $_POST['rev_id'] ?? '');
    $author = $_SESSION['admin_user'] ?? 'Admin';

    $res = RevisionManager::rollbackRevision($type, $id, $revId, $data, $author);
    if ($res['success']) {
        save_data($data_file, $data);
    }
    echo json_encode($res);
    exit;
}

// 6.1b AJAX Action: Responsive Breakpoint-Vorschau für Seiten-Editor (Phase 27.3)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'preview_page_content') {
    if (!AuthManager::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        echo '<p style="color:red; font-family:sans-serif; padding:1rem;">' . htmlspecialchars(__a('admin.pages.csrf_error', 'Sicherheitswarnung: CSRF-Token ungültig oder abgelaufen.'), ENT_QUOTES, 'UTF-8') . '</p>';
        exit;
    }
    $raw_content = (string)($_POST['content'] ?? '');
    $title = htmlspecialchars((string)($_POST['title'] ?? 'Vorschau'), ENT_QUOTES, 'UTF-8');
    
    // Markdown & Shortcodes rendern
    $parsed_content = MarkdownParser::parse($raw_content);
    $html_content = PluginManager::applyFilters('content_shortcodes', $parsed_content, $data);

    // CSS-Assets ermitteln
    $styles_ver = file_exists('../libs/css/styles.css') ? filemtime('../libs/css/styles.css') : time();
    $base_ver = file_exists('../libs/css/base.css') ? filemtime('../libs/css/base.css') : time();

    // Design-Variablen
    $bg_color = $data['settings']['bg_color'] ?? '#fcfbf9';
    $primary_color = $data['settings']['primary_color'] ?? '#2c5e3b';
    $accent_color = $data['settings']['accent_color'] ?? '#d97706';
    $container_width = $data['settings']['container_width'] ?? '1200px';
    $font_scale = $data['settings']['font_scale'] ?? '100%';
    $card_radius = $data['settings']['card_radius'] ?? '16px';
    $gallery_gap = $data['settings']['gallery_gap'] ?? '1.5rem';

    header('Content-Type: text/html; charset=utf-8');
    ?>
    <!DOCTYPE html>
    <html lang="<?php echo htmlspecialchars($admin_lang); ?>">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?php echo $title; ?></title>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
        <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
        <link href="../libs/css/styles.css?v=<?php echo $styles_ver; ?>" rel="stylesheet">
        <link href="../libs/css/base.css?v=<?php echo $base_ver; ?>" rel="stylesheet">
        <style>
            :root {
                --bg-dark: <?php echo htmlspecialchars($bg_color, ENT_QUOTES, 'UTF-8'); ?>;
                --primary: <?php echo htmlspecialchars($primary_color, ENT_QUOTES, 'UTF-8'); ?>;
                --accent: <?php echo htmlspecialchars($accent_color, ENT_QUOTES, 'UTF-8'); ?>;
                --container-max-width: <?php echo htmlspecialchars($container_width, ENT_QUOTES, 'UTF-8'); ?>;
                --font-scale: <?php echo htmlspecialchars($font_scale, ENT_QUOTES, 'UTF-8'); ?>;
                --card-radius: <?php echo htmlspecialchars($card_radius, ENT_QUOTES, 'UTF-8'); ?>;
                --gallery-gap: <?php echo htmlspecialchars($gallery_gap, ENT_QUOTES, 'UTF-8'); ?>;
            }
            body {
                background: var(--bg-dark, #fcfbf9);
                color: var(--text-primary, #2d2620);
                font-family: 'Outfit', sans-serif;
                margin: 0;
                padding: 1.5rem;
                box-sizing: border-box;
            }
            .preview-page-card {
                background: #ffffff;
                border-radius: var(--card-radius, 16px);
                border: 1px solid var(--border-color, rgba(62,50,40,0.12));
                padding: 2rem 2.5rem;
                box-shadow: 0 4px 20px rgba(0,0,0,0.05);
                max-width: 100%;
                margin: 0 auto;
                box-sizing: border-box;
            }
            @media (max-width: 768px) {
                body { padding: 0.75rem; }
                .preview-page-card { padding: 1.25rem 1rem; }
            }
        </style>
    </head>
    <body class="weave-frontend preview-mode">
        <div class="preview-page-card">
            <?php if (!empty($title)): ?>
                <header style="margin-bottom: 1.5rem; border-bottom: 1px solid var(--border-color, rgba(62,50,40,0.12)); padding-bottom: 1rem;">
                    <h1 style="font-size: 2rem; line-height: 1.25; margin: 0 0 0.5rem 0; color: var(--text-primary, #2d2620);">
                        <?php echo $title; ?>
                    </h1>
                </header>
            <?php endif; ?>
            <?php if (!empty($html_content)): ?>
                <div class="page-body" style="font-size: 1.05rem; line-height: 1.8; margin-bottom: 2rem;">
                    <?php echo $html_content; ?>
                </div>
            <?php endif; ?>

            <?php
            // Phase 32.3: Modulare Landingpage-Sektionen im Breakpoint-Modal rendern
            $is_modular = (($_POST['page_type'] ?? '') === 'modular');
            if ($is_modular) {
                $preview_sections = isset($_POST['page_sections']) && is_array($_POST['page_sections']) ? $_POST['page_sections'] : [];
                $sec_layouts = isset($_POST['page_section_layouts']) && is_array($_POST['page_section_layouts']) ? $_POST['page_section_layouts'] : [];
                
                if (empty($preview_sections)) {
                    echo '<div style="text-align:center; padding: 3rem 1rem; color: var(--text-secondary); background: rgba(0,0,0,0.02); border-radius:12px;">'
                       . '<p style="margin:0;">Keine Sektionen für diese modulare Landingpage ausgewählt.</p>'
                       . '</div>';
                } else {
                    $i = 0;
                    $count = count($preview_sections);
                    while ($i < $count) {
                        $secId = $preview_sections[$i];
                        $layout = $sec_layouts[$secId] ?? 'full';

                        if ($layout === 'full' || !in_array($layout, ['2', '3', '1-2', '2-1'], true)) {
                            $sec = SectionManager::getSectionById($secId, $data);
                            echo '<div style="margin: 2rem 0; padding: 1.5rem; background: #faf8f5; border: 1px solid var(--border-color); border-radius: var(--card-radius, 16px);">';
                            if ($sec) {
                                $secType = !empty($sec['type']) ? $sec['type'] : $secId;
                                FrontendController::renderSection($secType, ['data' => $data, 'cur_lang' => $admin_lang]);
                            }
                            echo '</div>';
                            $i++;
                        } elseif ($layout === '2') {
                            $colSecs = [$secId];
                            if (($i + 1) < $count && ($sec_layouts[$preview_sections[$i + 1]] ?? 'full') === '2') {
                                $colSecs[] = $preview_sections[$i + 1];
                                $i += 2;
                            } else {
                                $i++;
                            }
                            echo '<div class="weave-grid weave-grid-2" style="margin: 2rem 0;">';
                            foreach ($colSecs as $csId) {
                                $cSec = SectionManager::getSectionById($csId, $data);
                                echo '<div class="weave-col" style="padding: 1.5rem; background: #faf8f5; border: 1px solid var(--border-color); border-radius: var(--card-radius, 16px);">';
                                if ($cSec) {
                                    $cType = !empty($cSec['type']) ? $cSec['type'] : $csId;
                                    FrontendController::renderSection($cType, ['data' => $data, 'cur_lang' => $admin_lang]);
                                }
                                echo '</div>';
                            }
                            echo '</div>';
                        } elseif ($layout === '3') {
                            $colSecs = [$secId];
                            while (count($colSecs) < 3 && ($i + count($colSecs)) < $count && ($sec_layouts[$preview_sections[$i + count($colSecs)]] ?? 'full') === '3') {
                                $colSecs[] = $preview_sections[$i + count($colSecs)];
                            }
                            $i += count($colSecs);
                            echo '<div class="weave-grid weave-grid-3" style="margin: 2rem 0;">';
                            foreach ($colSecs as $csId) {
                                $cSec = SectionManager::getSectionById($csId, $data);
                                echo '<div class="weave-col" style="padding: 1.25rem; background: #faf8f5; border: 1px solid var(--border-color); border-radius: var(--card-radius, 16px);">';
                                if ($cSec) {
                                    $cType = !empty($cSec['type']) ? $cSec['type'] : $csId;
                                    FrontendController::renderSection($cType, ['data' => $data, 'cur_lang' => $admin_lang]);
                                }
                                echo '</div>';
                            }
                            echo '</div>';
                        } elseif ($layout === '1-2' || $layout === '2-1') {
                            $gridClass = ($layout === '1-2') ? 'weave-grid-1-2' : 'weave-grid-2-1';
                            $colSecs = [$secId];
                            $opposite = ($layout === '1-2') ? '2-1' : '1-2';
                            if (($i + 1) < $count && in_array($sec_layouts[$preview_sections[$i + 1]] ?? '', [$opposite, '2', '1-2', '2-1'], true)) {
                                $colSecs[] = $preview_sections[$i + 1];
                                $i += 2;
                            } else {
                                $i++;
                            }
                            echo '<div class="weave-grid ' . $gridClass . '" style="margin: 2rem 0;">';
                            foreach ($colSecs as $csId) {
                                $cSec = SectionManager::getSectionById($csId, $data);
                                echo '<div class="weave-col" style="padding: 1.5rem; background: #faf8f5; border: 1px solid var(--border-color); border-radius: var(--card-radius, 16px);">';
                                if ($cSec) {
                                    $cType = !empty($cSec['type']) ? $cSec['type'] : $csId;
                                    FrontendController::renderSection($cType, ['data' => $data, 'cur_lang' => $admin_lang]);
                                }
                                echo '</div>';
                            }
                            echo '</div>';
                        } else {
                            $i++;
                        }
                    }
                }
            }
            ?>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// 6.2 AJAX Actions: Zentrale Mediathek & Bild-Pipeline (Phase 22)
if (isset($_GET['action']) && $_GET['action'] === 'get_media') {
    header('Content-Type: application/json; charset=utf-8');
    if (!UserManager::canAccessTab('tab-media')) {
        echo json_encode(['success' => false, 'message' => 'Zugriff verweigert']);
        exit;
    }
    $filter = $_GET['filter'] ?? 'all';
    $sort = $_GET['sort'] ?? 'date_desc';
    $search = $_GET['search'] ?? null;
    $items = MediaManager::scanMedia($filter, $search);

    usort($items, function($a, $b) use ($sort) {
        if ($sort === 'date_asc') return $a['mtime'] <=> $b['mtime'];
        if ($sort === 'name_asc') return strcasecmp($a['filename'], $b['filename']);
        if ($sort === 'size_desc') return $b['size_bytes'] <=> $a['size_bytes'];
        return $b['mtime'] <=> $a['mtime'];
    });

    echo json_encode([
        'success' => true,
        'items'   => $items,
        'files'   => $items
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'upload_media') {
    header('Content-Type: application/json; charset=utf-8');
    if (!UserManager::canAccessTab('tab-media')) {
        echo json_encode(['success' => false, 'message' => 'Zugriff verweigert']);
        exit;
    }
    if (!AuthManager::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'message' => __a('admin.msg.csrf_invalid', 'CSRF Token ungültig')]);
        exit;
    }

    $uploaded = [];
    $errors = [];

    if (!empty($_FILES['files']['name']) && is_array($_FILES['files']['name'])) {
        $count = count($_FILES['files']['name']);
        for ($i = 0; $i < $count; $i++) {
            if (empty($_FILES['files']['name'][$i])) continue;
            $f = [
                'name'     => $_FILES['files']['name'][$i],
                'type'     => $_FILES['files']['type'][$i] ?? '',
                'tmp_name' => $_FILES['files']['tmp_name'][$i] ?? '',
                'error'    => $_FILES['files']['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size'     => $_FILES['files']['size'][$i] ?? 0,
            ];
            $res = MediaManager::upload($f);
            if ($res['success']) {
                $uploaded[] = $res['item'];
            } else {
                $errors[] = ($_FILES['files']['name'][$i] ?? 'Datei') . ': ' . ($res['error'] ?? 'Fehler');
            }
        }
    } elseif (!empty($_FILES['file'])) {
        $res = MediaManager::upload($_FILES['file']);
        if ($res['success']) {
            $uploaded[] = $res['item'];
        } else {
            $errors[] = $res['error'] ?? 'Fehler';
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Keine Dateien empfangen']);
        exit;
    }

    $isOk = count($uploaded) > 0;
    echo json_encode([
        'success'  => $isOk,
        'uploaded' => $uploaded,
        'files'    => $uploaded,
        'errors'   => $errors,
        'message'  => $isOk
            ? count($uploaded) . ' Datei(en) erfolgreich verarbeitet.' . (count($errors) > 0 ? ' (' . implode(', ', $errors) . ')' : '')
            : (count($errors) > 0 ? implode(', ', $errors) : 'Upload fehlgeschlagen.')
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_media') {
    header('Content-Type: application/json; charset=utf-8');
    if (!UserManager::canAccessTab('tab-media')) {
        echo json_encode(['success' => false, 'message' => 'Zugriff verweigert']);
        exit;
    }
    if (!AuthManager::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'message' => __a('admin.msg.csrf_invalid', 'CSRF Token ungültig')]);
        exit;
    }
    $filename = basename($_POST['filename'] ?? '');
    $res = MediaManager::delete($filename);
    echo json_encode($res);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_media_meta') {
    header('Content-Type: application/json; charset=utf-8');
    if (class_exists('SandboxManager') && SandboxManager::isDemoActive()) {
        echo json_encode(['success' => false, 'message' => 'Metadaten von Medien sind im Sandbox-/Demo-Modus schreibgeschützt.']);
        exit;
    }
    if (!UserManager::canAccessTab('tab-media')) {
        echo json_encode(['success' => false, 'message' => 'Zugriff verweigert']);
        exit;
    }
    if (!AuthManager::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'message' => __a('admin.msg.csrf_invalid', 'CSRF Token ungültig')]);
        exit;
    }
    $filename = basename($_POST['filename'] ?? '');
    $alt = trim($_POST['alt'] ?? '');
    $title = trim($_POST['title'] ?? '');
    $focus_x = isset($_POST['focus_x']) ? (float)$_POST['focus_x'] : 50.0;
    $focus_y = isset($_POST['focus_y']) ? (float)$_POST['focus_y'] : 50.0;
    $ok = MediaManager::updateMeta($filename, [
        'alt'     => $alt,
        'title'   => $title,
        'focus_x' => $focus_x,
        'focus_y' => $focus_y
    ]);
    echo json_encode(['success' => $ok]);
    exit;
}

// 6.3 AJAX Actions: Zwei-Faktor-Authentifizierung (Phase 29)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'setup_2fa_init') {
    header('Content-Type: application/json; charset=utf-8');
    if (!AuthManager::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'CSRF Token ungültig']);
        exit;
    }
    $curUser = UserManager::getCurrentUser($data);
    $secret = TotpManager::generateSecret();
    $_SESSION['pending_2fa_secret'] = $secret;
    $siteName = $data['texts']['hero_title'] ?? 'WeaveCMS';
    $otpUrl = TotpManager::getOtpAuthUrl($curUser['username'], $secret, $siteName);
    $qrSvg = TotpManager::generateQrSvg($otpUrl, 200);

    echo json_encode([
        'success' => true,
        'secret'  => $secret,
        'otp_url' => $otpUrl,
        'qr_svg'  => $qrSvg
    ]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'setup_2fa_confirm') {
    header('Content-Type: application/json; charset=utf-8');
    if (!AuthManager::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'CSRF Token ungültig']);
        exit;
    }
    $code = trim((string)($_POST['code'] ?? ''));
    $secret = $_SESSION['pending_2fa_secret'] ?? '';

    if (empty($secret) || !TotpManager::verifyCode($secret, $code)) {
        echo json_encode(['success' => false, 'error' => __a('admin.2fa.invalid_code', 'Der Bestätigungscode ist ungültig oder abgelaufen. Bitte prüfe die Uhrzeit deines Smartphones.')]);
        exit;
    }

    $curUser = UserManager::getCurrentUser($data);
    $backupCodes = TotpManager::generateBackupCodes(8);
    $updateRes = UserManager::updateUser($data, $curUser['id'], [
        'two_factor_enabled'      => true,
        'two_factor_secret'       => $secret,
        'two_factor_backup_codes' => $backupCodes
    ]);

    if (!empty($updateRes['success'])) {
        save_data($data_file, $data);
        unset($_SESSION['pending_2fa_secret']);
        SecurityManager::logEvent('AUTH_2FA_ENABLED', "2FA erfolgreich aktiviert für {$curUser['username']}", 'INFO');
        echo json_encode([
            'success'      => true,
            'backup_codes' => $backupCodes,
            'message'      => __a('admin.2fa.enabled_success', 'Zwei-Faktor-Authentifizierung wurde erfolgreich aktiviert!')
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => $updateRes['message'] ?? 'Fehler beim Speichern']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'disable_2fa') {
    header('Content-Type: application/json; charset=utf-8');
    if (!AuthManager::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'CSRF Token ungültig']);
        exit;
    }

    $curUser = UserManager::getCurrentUser($data);
    $pin = trim((string)($_POST['pin'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $authOk = false;
    if (!empty($curUser['password_hash']) && password_verify($password, $curUser['password_hash'])) {
        $authOk = true;
    } elseif (!empty($pin) && AuthManager::verifyAdminPin($pin, $data)) {
        $authOk = true;
    } elseif (!empty($password) && defined('DEFAULT_ADMIN_PASSWORD') && $password === DEFAULT_ADMIN_PASSWORD) {
        $authOk = true;
    }

    if (!$authOk) {
        echo json_encode(['success' => false, 'error' => __a('admin.2fa.disable_failed', 'Authentifizierung fehlgeschlagen: Passwort oder PIN ungültig.')]);
        exit;
    }

    $updateRes = UserManager::updateUser($data, $curUser['id'], [
        'two_factor_enabled'      => false,
        'two_factor_secret'       => null,
        'two_factor_backup_codes' => []
    ]);

    if (!empty($updateRes['success'])) {
        save_data($data_file, $data);
        SecurityManager::logEvent('AUTH_2FA_DISABLED', "2FA deaktiviert für {$curUser['username']}", 'WARNING');
        echo json_encode([
            'success' => true,
            'message' => __a('admin.2fa.disabled_success', 'Zwei-Faktor-Authentifizierung wurde erfolgreich deaktiviert.')
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => $updateRes['message'] ?? 'Fehler beim Speichern']);
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'regenerate_2fa_backup_codes') {
    header('Content-Type: application/json; charset=utf-8');
    if (!AuthManager::verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        echo json_encode(['success' => false, 'error' => 'CSRF Token ungültig']);
        exit;
    }

    $curUser = UserManager::getCurrentUser($data);
    if (empty($curUser['two_factor_enabled'])) {
        echo json_encode(['success' => false, 'error' => '2FA ist nicht aktiv']);
        exit;
    }

    $pin = trim((string)($_POST['pin'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    $authOk = false;
    if (!empty($curUser['password_hash']) && password_verify($password, $curUser['password_hash'])) {
        $authOk = true;
    } elseif (!empty($pin) && AuthManager::verifyAdminPin($pin, $data)) {
        $authOk = true;
    } elseif (!empty($password) && defined('DEFAULT_ADMIN_PASSWORD') && $password === DEFAULT_ADMIN_PASSWORD) {
        $authOk = true;
    }

    if (!$authOk) {
        echo json_encode(['success' => false, 'error' => __a('admin.2fa.disable_failed', 'Authentifizierung fehlgeschlagen: Passwort oder PIN ungültig.')]);
        exit;
    }

    $newCodes = TotpManager::generateBackupCodes(8);
    $updateRes = UserManager::updateUser($data, $curUser['id'], [
        'two_factor_backup_codes' => $newCodes
    ]);

    if (!empty($updateRes['success'])) {
        save_data($data_file, $data);
        SecurityManager::logEvent('AUTH_2FA_BACKUP_REGEN', "Backup-Codes neu generiert für {$curUser['username']}", 'INFO');
        echo json_encode([
            'success'      => true,
            'backup_codes' => $newCodes
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => $updateRes['message'] ?? 'Fehler beim Speichern']);
    }
    exit;
}

// 7. CSRF-Token für Sitzung generieren oder abrufen
$csrf_token = AuthManager::getCsrfToken();

// 8. Eingehende POST-Aktionen über AdminController verarbeiten
$controllerResult = AdminController::handlePost($data_file, $data, $csrf_token);
$success_msg = $controllerResult['success_msg'];
$error_msg = $controllerResult['error_msg'];
$active_tab = $controllerResult['active_tab'];

// Phase 25.2: Migrationen eines zuvor eingespielten Core-Updates (läuft mit dem neuen Code)
$pending_update_msg = CoreUpdater::finishPendingUpdate($data_file, $data);
if (!empty($_SESSION['core_update_flash_success'])) {
    $flash = (string)$_SESSION['core_update_flash_success'];
    unset($_SESSION['core_update_flash_success']);
    $success_msg = $flash . ($pending_update_msg !== '' ? ' ' . $pending_update_msg : '');
} elseif ($pending_update_msg !== '' && $success_msg === '') {
    $success_msg = $pending_update_msg;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if (!empty($_GET['tab'])) {
        $active_tab = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)$_GET['tab']);
    } elseif (!empty($_GET['edit_lang'])) {
        $active_tab = 'tab-texts';
    }
}

// 9. Galerie-Elemente im Arbeitsspeicher nach sort_order aufsteigend sortieren
usort($data['gallery'], function($a, $b) {
    return ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0);
});

// 10. Basis-URL für dynamische Einladungslinks ermitteln (Protokoll + Host + Pfad, inkl. Proxy-Header)
$isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off')
    || (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower(trim(explode(',', (string)$_SERVER['HTTP_X_FORWARDED_PROTO'])[0])) === 'https')
    || (!empty($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_SSL']) === 'on')
    || ((string)($_SERVER['SERVER_PORT'] ?? '') === '443')
    || (!empty($_SERVER['REQUEST_SCHEME']) && strtolower((string)$_SERVER['REQUEST_SCHEME']) === 'https');
$proto = $isHttps ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$base_path = rtrim(dirname(dirname($_SERVER['SCRIPT_NAME'])), '/\\');
$site_url = $proto . '://' . $host . ($base_path !== '' ? $base_path : '') . '/';

// 11. Admin-Header Logo vorbereiten
$admin_logo_motif = $data['settings']['hero_logo_motif'] ?? 'paw_beach';
$admin_logo_color = $data['settings']['hero_logo_color'] ?? '#d97706';
$admin_logo_pos = $data['settings']['logo_position'] ?? 'header_before';
$admin_paw = LogoRenderer::render($admin_logo_motif, $admin_logo_color, '1.2em', 'header-paw-logo');

// 12. Galerie-Kategorien & Zähler für Admin vorbereiten
$admin_categories = $data['categories'] ?? ['Korbwaren', 'Gartendeko', 'Sichtschutz', 'Sonstiges'];
$cat_counts = [];
foreach ($admin_categories as $c) {
    $cat_counts[$c] = 0;
}
foreach ($data['gallery'] as $item) {
    $cat = $item['category'] ?? '';
    if (isset($cat_counts[$cat])) {
        $cat_counts[$cat]++;
    } else {
        $cat_counts[$cat] = ($cat_counts[$cat] ?? 0) + 1;
    }
}

// 13. SEO- & Metadaten für Admin vorbereiten
$cur_seo = $data['seo'] ?? [];
$cur_meta_title = $cur_seo['meta_title'] ?? '';
$cur_meta_desc = $cur_seo['meta_description'] ?? '';
$cur_meta_keywords = $cur_seo['meta_keywords'] ?? '';
$cur_robots = $cur_seo['robots'] ?? 'index, follow';
$cur_canonical = $cur_seo['canonical_url'] ?? '';
$cur_og_image = $cur_seo['og_image'] ?? '';

// 14. Postfach- & Dashboard-Daten vorbereiten
$inbox_entries = ContactInbox::all();
$inbox_new_count = ContactInbox::countNew();
$inbox_total_count = count($inbox_entries);

$dashboard_stats = StatsManager::getDashboardSummary();
$cur_user = UserManager::getCurrentUser($data);
$all_users = UserManager::getUsers($data);
$storage_details = StorageManager::getDriverDetails();

// Phase 12: Update-Prüfung für CMS-Kern und installierte Plugins
$core_update_info = class_exists('UpdateManager') ? UpdateManager::checkCoreUpdate(!empty($_GET['check_updates'])) : ['update_available' => false];
$all_installed_plugins = class_exists('PluginManager') ? PluginManager::getAllPlugins($data) : [];
$plugin_updates = class_exists('UpdateManager') ? UpdateManager::checkPluginUpdates($all_installed_plugins, !empty($_GET['check_updates'])) : [];

if ($_SERVER['REQUEST_METHOD'] !== 'POST' && ($active_tab === 'tab-plugins' || $active_tab === '') && !empty($_GET['plugin_settings'])) {
    $reqKey = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)$_GET['plugin_settings']);
    if ($reqKey !== '' && class_exists('PluginManager')) {
        $matchedSlug = null;
        foreach ($all_installed_plugins as $pSlug => $pMeta) {
            if ($pSlug === $reqKey || (($pMeta['settings_tab'] ?? '') === $reqKey)) {
                $matchedSlug = $pSlug;
                break;
            }
        }
        if ($matchedSlug !== null && !empty($all_installed_plugins[$matchedSlug]['active']) && !PluginManager::hasAction("admin_render_plugin_page_{$matchedSlug}")) {
            $active_tab = 'tab-plugin-' . $matchedSlug;
        }
    }
}

$recent_security_logs = [];
$logPath = dirname(__DIR__) . '/logs/security.log';
if (file_exists($logPath)) {
    $logLines = array_filter(array_map('trim', file($logPath)));
    $lastLines = array_slice($logLines, -5);
    foreach (array_reverse($lastLines) as $line) {
        if (preg_match('~^\[(.*?)\] \[(.*?)\] \[IP: (.*?)\] \[(.*?)\] (.*?)(?: \| UA: .*)?$~', $line, $m)) {
            $recent_security_logs[] = [
                'time'    => date('H:i, d.m.', strtotime($m[1])),
                'level'   => $m[2],
                'ip'      => $m[3],
                'type'    => $m[4],
                'message' => $m[5]
            ];
        }
    }
}

// 15. Modulare Admin-Views rendern (mit rollenbasierten Zugriffsgrenzen)
require __DIR__ . '/views/header.php';
require __DIR__ . '/views/nav.php';

// Dashboard ist die neue Default-Startseite (Phase 10)
require __DIR__ . '/views/tab_dashboard.php';

// Inhalts-Tabs (für alle angemeldeten Rollen)
if (UserManager::canAccessTab('tab-content', $cur_user['role'])) {
    require __DIR__ . '/views/tab_texts.php';
    require __DIR__ . '/views/tab_pages.php';
    require __DIR__ . '/views/tab_blog.php';
    require __DIR__ . '/views/tab_faqs.php';
    require __DIR__ . '/views/tab_team.php';
    require __DIR__ . '/views/tab_downloads.php';
    require __DIR__ . '/views/tab_pricing.php';
    require __DIR__ . '/views/tab_impressum.php';
    require __DIR__ . '/views/tab_gallery.php';
    require __DIR__ . '/views/tab_past.php';
    require __DIR__ . '/views/tab_courses.php';
}

// Mediathek (Phase 22 - für alle redaktionellen Rollen)
if (UserManager::canAccessTab('tab-media', $cur_user['role'])) {
    require __DIR__ . '/views/tab_media.php';
}

// Postfach (für Moderator und Administrator)
if (UserManager::canAccessTab('tab-inbox', $cur_user['role'])) {
    require __DIR__ . '/views/tab_inbox.php';
}

// System, Benutzer, Design & SEO (nur für Administratoren)
if ($cur_user['role'] === UserManager::ROLE_ADMIN) {
    require __DIR__ . '/views/tab_users.php';
    require __DIR__ . '/views/tab_display.php';
    require __DIR__ . '/views/tab_design.php';
    require __DIR__ . '/views/tab_seo.php';
    require __DIR__ . '/views/tab_security.php';
    require __DIR__ . '/views/tab_plugins.php';
    foreach ($all_installed_plugins as $pSlug => $pMeta) {
        if (empty($pMeta['active'])) {
            continue;
        }
        $pSettingsKey = $pMeta['settings_tab'] ?? '';
        $hasPageHook = PluginManager::hasAction("admin_render_plugin_page_{$pSlug}");
        $hasSettingsHook = PluginManager::hasAction("admin_render_plugin_settings_{$pSlug}")
            || (!empty($pSettingsKey) && PluginManager::hasAction("admin_render_plugin_settings_{$pSettingsKey}"));
        if (!$hasPageHook && !$hasSettingsHook) {
            continue;
        }
        ?>
        <div id="tab-plugin-<?php echo htmlspecialchars($pSlug); ?>" class="admin-section card" style="padding: 2.5rem;">
            <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:1rem; margin-bottom:1.75rem; padding-bottom:1rem; border-bottom:1px solid var(--border-color);">
                <div style="display:flex; align-items:center; gap:14px;">
                    <div style="width:46px; height:46px; border-radius:12px; background:rgba(46,98,72,0.12); color:var(--primary); display:flex; align-items:center; justify-content:center; flex-shrink:0;">
                        <span class="material-icons" style="font-size:26px;"><?php echo htmlspecialchars($pMeta['icon'] ?? 'extension'); ?></span>
                    </div>
                    <div>
                        <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                            <h2 style="margin:0; font-size:1.35rem; color:var(--primary);"><?php echo htmlspecialchars($pMeta['name'] ?? $pSlug); ?></h2>
                            <span style="font-size:0.75rem; font-weight:700; background:rgba(0,0,0,0.06); color:var(--text-secondary); padding:2px 8px; border-radius:6px;">
                                v<?php echo htmlspecialchars($pMeta['version'] ?? '1.0.0'); ?>
                            </span>
                        </div>
                        <div style="font-size:0.84rem; color:var(--text-secondary); margin-top:2px;">
                            <?php echo htmlspecialchars($pMeta['description'] ?? ''); ?>
                        </div>
                    </div>
                </div>
                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                    <?php if ($hasPageHook && $hasSettingsHook): ?>
                        <a href="?tab=tab-plugins&amp;plugin_settings=<?php echo urlencode($pSlug); ?>#tab-plugins"
                           class="btn btn-outline"
                           style="display:inline-flex; align-items:center; gap:6px; font-size:0.86rem; padding:7px 14px; text-decoration:none;">
                            <span class="material-icons" style="font-size:16px;">tune</span>
                            <?php echo __a('admin.plugins.btn_settings', 'Einstellungen'); ?>
                        </a>
                    <?php endif; ?>
                    <button type="button" class="btn btn-outline" onclick="switchTab('tab-plugins')" style="display:inline-flex; align-items:center; gap:6px; font-size:0.86rem; padding:7px 14px;">
                        <span class="material-icons" style="font-size:16px;">arrow_back</span>
                        <?php echo __a('admin.plugins.btn_back_to_plugins', 'Zurück zu Plugins'); ?>
                    </button>
                </div>
            </div>
            <?php
            if ($hasPageHook) {
                PluginManager::doAction("admin_render_plugin_page_{$pSlug}", $data, $csrf_token);
            } elseif (PluginManager::hasAction("admin_render_plugin_settings_{$pSlug}")) {
                PluginManager::doAction("admin_render_plugin_settings_{$pSlug}", $data, $csrf_token);
            } elseif (!empty($pSettingsKey) && PluginManager::hasAction("admin_render_plugin_settings_{$pSettingsKey}")) {
                PluginManager::doAction("admin_render_plugin_settings_{$pSettingsKey}", $data, $csrf_token);
            }
            ?>
        </div>
        <?php
    }
}

require __DIR__ . '/views/modals.php';
require __DIR__ . '/views/footer.php';
