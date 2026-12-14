<?php
/**
 * WeaveCMS – Webtrees Stammbaum-Integration (Frontend Embed View)
 *
 * @var array $config Plugin-Konfiguration
 * @var array $params Zusätzliche Parameter aus Shortcode oder Sektion
 */
$config = $config ?? [];
$params = $params ?? [];

$tw = static function (string $key, string $fallback): string {
    return function_exists('__') ? (string)__($key, $fallback) : $fallback;
};

$rawPath = $params['path'] ?? $params['url'] ?? ($config['webtrees_path'] ?? ($config['webtrees_url'] ?? ''));
if (preg_match('~^(https?:)?//~i', $rawPath)) {
    $parsed = parse_url($rawPath);
    $rawPath = $parsed['path'] ?? '';
}
$path = !empty($rawPath) ? ('/' . ltrim(preg_replace('/[^a-zA-Z0-9_\-\.\/]/', '', $rawPath), '/')) : '';
$tree = preg_replace('/[^a-zA-Z0-9_\-\.]/', '', (string)($params['tree'] ?? ($config['tree_id'] ?? 'tree1')));
$person = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)($params['person'] ?? ($config['default_person'] ?? '')));
$mode = $params['mode'] ?? ($config['embed_mode'] ?? 'interactive_iframe');
$chart = $params['chart'] ?? ($config['chart_type'] ?? 'individual');
$height = (int)($params['height'] ?? ($config['iframe_height'] ?? 750));
if ($height < 400 || $height > 1400) {
    $height = 750;
}
$token = $params['token'] ?? ($config['embed_token'] ?? '');
$tokenParam = preg_replace('/[^a-zA-Z0-9_\-]/', '', (string)($config['token_param'] ?? 'token')) ?: 'token';
$requireLogin = isset($params['require_login']) ? ($params['require_login'] === '1' || $params['require_login'] === true) : !empty($config['require_login']);
$privacyGate = isset($params['privacy_gate']) ? ($params['privacy_gate'] === '1' || $params['privacy_gate'] === true) : !empty($config['privacy_gate']);
$showNameSearch = array_key_exists('show_name_search_btn', $config) ? !empty($config['show_name_search_btn']) : true;

$title = $params['title'] ?? ($config['section_title'] ?? $tw('webtrees.default_title', 'Familienstammbaum & Ahnenforschung'));
$subtitle = $params['subtitle'] ?? ($config['section_subtitle'] ?? $tw('webtrees.default_subtitle', 'Entdecke unsere Familiengeschichte, Vorfahren und historische Dokumente interaktiv aus Webtrees.'));

// Ziel-URL auf demselben Server je nach Diagrammtyp zusammenbauen
$treeUrl = $path;
$nameListUrl = '';
if (!empty($path) && !empty($tree)) {
    $baseTreeUrl = rtrim($path, '/') . '/tree/' . rawurlencode($tree);
    $nameListUrl = $baseTreeUrl . '/individual-list';
    $personSlug = $person !== '' ? rawurlencode($person) : 'I1';

    switch ($chart) {
        case 'pedigree':
            $treeUrl = $baseTreeUrl . '/pedigree/' . $personSlug;
            break;
        case 'hourglass':
            $treeUrl = $baseTreeUrl . '/hourglass/' . $personSlug;
            break;
        case 'descendants':
            $treeUrl = $baseTreeUrl . '/descendants/' . $personSlug;
            break;
        case 'family_book':
            $treeUrl = $baseTreeUrl . '/family-book/' . $personSlug;
            break;
        case 'individual_list':
            $treeUrl = $nameListUrl;
            break;
        case 'individual':
        default:
            $treeUrl = $person !== '' ? ($baseTreeUrl . '/individual/' . rawurlencode($person)) : $baseTreeUrl;
            break;
    }
    if (!empty($token)) {
        $treeUrl .= (strpos($treeUrl, '?') === false ? '?' : '&') . rawurlencode($tokenParam) . '=' . rawurlencode($token);
    }
}

$isLoggedIn = !empty($_SESSION['admin_logged_in']) || !empty($_SESSION['user_logged_in']) || !empty($_SESSION['weave_user']);
$isSection = !empty($params['is_section']);
?>

<?php if ($isSection): ?>
<section id="webtrees" class="section section-webtrees" style="margin-bottom: 5rem; scroll-margin-top: 100px;">
    <h2 style="margin-bottom: 1rem; text-align: center; color: var(--accent);"><?php echo htmlspecialchars($title); ?></h2>
    <?php if (!empty($subtitle)): ?>
        <p style="text-align: center; color: var(--text-secondary); max-width: 650px; margin: 0 auto 3rem auto;">
            <?php echo htmlspecialchars($subtitle); ?>
        </p>
    <?php endif; ?>
<?php endif; ?>

<div class="webtrees-embed-wrapper" style="margin: 2.5rem 0;">
    <?php if (empty($path)): ?>
        <div style="background: rgba(0,0,0,0.02); border: 2px dashed var(--border-color); border-radius: 16px; padding: 2.5rem 1.5rem; text-align: center; max-width: 650px; margin: 0 auto;">
            <div style="font-size: 3rem; margin-bottom: 0.75rem;">🌳</div>
            <h3 style="font-size: 1.3rem; margin-bottom: 0.5rem; color: var(--text-primary);"><?php echo htmlspecialchars($title); ?></h3>
            <p style="color: var(--text-secondary); font-size: 0.95rem; line-height: 1.5; margin-bottom: 1.5rem;">
                <?php echo htmlspecialchars($tw('webtrees.not_configured', 'Die Webtrees Stammbaum-Integration ist aktiv, jedoch wurde noch kein lokaler Server-Pfad hinterlegt.')); ?>
            </p>
            <?php if (!empty($_SESSION['admin_logged_in'])): ?>
                <a href="admin/?tab=tab-plugins&amp;plugin_settings=webtrees-genealogy#tab-plugins" class="btn btn-primary" style="display:inline-flex; align-items:center; gap:6px;">
                    <span class="material-icons" style="font-size:18px;">tune</span> <?php echo htmlspecialchars($tw('webtrees.configure_now', 'Webtrees jetzt konfigurieren')); ?>
                </a>
            <?php endif; ?>
        </div>

    <?php elseif ($requireLogin && !$isLoggedIn): ?>
        <div style="background: rgba(0,0,0,0.02); border: 1px solid var(--border-color); border-radius: 16px; padding: 2.5rem 1.5rem; text-align: center; max-width: 650px; margin: 0 auto;">
            <div style="width: 64px; height: 64px; border-radius: 50%; background: rgba(46,98,72,0.1); color: var(--primary); display:flex; align-items:center; justify-content:center; margin: 0 auto 1rem;">
                <span class="material-icons" style="font-size: 32px;">lock</span>
            </div>
            <h3 style="font-size: 1.25rem; margin-bottom: 0.5rem; color: var(--text-primary);"><?php echo htmlspecialchars($tw('webtrees.login_required_title', 'Geschützter Familienbereich')); ?></h3>
            <p style="color: var(--text-secondary); font-size: 0.95rem; line-height: 1.5; margin: 0;">
                <?php echo htmlspecialchars($tw('webtrees.login_required_desc', 'Dieser Stammbaum ist aus Datenschutzgründen nur für angemeldete Mitglieder sichtbar.')); ?>
            </p>
        </div>

    <?php elseif ($mode === 'family_preview'): ?>
        <div class="webtrees-card" style="background: var(--card-bg, #fff); border: 1px solid var(--border-color); border-radius: 18px; padding: 2.5rem 2rem; box-shadow: 0 10px 30px rgba(0,0,0,0.04); max-width: 800px; margin: 0 auto; text-align: center;">
            <div style="width: 72px; height: 72px; border-radius: 50%; background: rgba(46,98,72,0.1); color: var(--primary); display:flex; align-items:center; justify-content:center; margin: 0 auto 1.25rem;">
                <span class="material-icons" style="font-size: 38px;">account_tree</span>
            </div>
            <h3 style="font-size: 1.6rem; margin-bottom: 0.5rem; color: var(--text-primary);"><?php echo htmlspecialchars($title); ?></h3>
            <p style="color: var(--text-secondary); font-size: 1.05rem; line-height: 1.6; max-width: 600px; margin: 0 auto 2rem;">
                <?php echo htmlspecialchars($subtitle); ?>
            </p>

            <div style="display:flex; justify-content:center; gap: 1rem; flex-wrap:wrap;">
                <a href="<?php echo htmlspecialchars($treeUrl); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary" style="display:inline-flex; align-items:center; gap:8px; padding: 12px 26px; font-size: 1rem; text-decoration:none;">
                    <span class="material-icons">lan</span> <?php echo htmlspecialchars($tw('webtrees.open_interactive', 'Interaktiven Stammbaum öffnen')); ?>
                </a>
                <?php if ($showNameSearch && !empty($nameListUrl)): ?>
                    <a href="<?php echo htmlspecialchars($nameListUrl); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline" style="display:inline-flex; align-items:center; gap:8px; padding: 12px 22px; font-size: 1rem; text-decoration:none;">
                        <span class="material-icons">people</span> <?php echo htmlspecialchars($tw('webtrees.search_names', 'Namensregister durchsuchen')); ?>
                    </a>
                <?php endif; ?>
            </div>

            <div style="margin-top: 1.5rem; font-size: 0.82rem; color: var(--text-secondary);">
                <span><?php echo htmlspecialchars($tw('webtrees.powered_by', 'Bereitgestellt via Webtrees • Genealogische Datenbank')); ?></span>
            </div>
        </div>

    <?php elseif ($privacyGate): ?>
        <div class="weave-embed-card" data-embed-src="<?php echo htmlspecialchars($treeUrl, ENT_QUOTES, 'UTF-8'); ?>" data-embed-height="<?php echo (int)$height; ?>" style="background: var(--card-bg, #fff); border: 1px dashed var(--border-color); border-radius: 18px; padding: 2.5rem 1.5rem; text-align: center; box-shadow: 0 8px 24px rgba(0,0,0,0.04);">
            <div style="font-size: 0.78rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: var(--primary); margin-bottom: 0.35rem;">Webtrees</div>
            <div style="font-size: 1.25rem; font-weight: 700; color: var(--text-primary); margin-bottom: 0.5rem;"><?php echo htmlspecialchars($title); ?></div>
            <p style="font-size: 0.9rem; color: var(--text-secondary); max-width: 540px; margin: 0 auto 1.25rem;">
                <?php echo htmlspecialchars($tw('webtrees.privacy_hint', 'Aus Datenschutzgründen wird der interaktive Stammbaum erst nach deinem Klick geladen.')); ?>
            </p>
            <div style="display:flex; justify-content:center; gap:10px; flex-wrap:wrap;">
                <button type="button" class="btn btn-primary" data-embed-trigger="1" style="padding: 10px 22px; font-size: 0.92rem;">
                    🌳 <?php echo htmlspecialchars($tw('webtrees.load_tree_btn', 'Stammbaum laden')); ?>
                </button>
                <a href="<?php echo htmlspecialchars($treeUrl); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline" style="padding: 10px 18px; font-size: 0.92rem; text-decoration:none;">
                    <?php echo htmlspecialchars($tw('webtrees.open_tree', 'Stammbaum in neuem Tab öffnen')); ?>
                </a>
            </div>
        </div>

    <?php else: ?>
        <div class="webtrees-iframe-container" style="background: var(--card-bg, #fff); border: 1px solid var(--border-color); border-radius: 18px; overflow: hidden; box-shadow: 0 12px 35px rgba(0,0,0,0.05);">
            <div style="display:flex; align-items:center; justify-content:space-between; padding: 1rem 1.5rem; border-bottom: 1px solid var(--border-color); background: rgba(0,0,0,0.015); flex-wrap:wrap; gap: 10px;">
                <div style="display:flex; align-items:center; gap: 10px;">
                    <span class="material-icons" style="color: var(--primary); font-size: 24px;">account_tree</span>
                    <div>
                        <div style="font-weight: 700; font-size: 1.05rem; color: var(--text-primary);"><?php echo htmlspecialchars($title); ?></div>
                        <div style="font-size: 0.82rem; color: var(--text-secondary);"><?php echo htmlspecialchars($subtitle); ?></div>
                    </div>
                </div>

                <div style="display:flex; align-items:center; gap: 8px; flex-wrap:wrap;">
                    <?php if ($showNameSearch && !empty($nameListUrl)): ?>
                        <a href="<?php echo htmlspecialchars($nameListUrl); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline" style="display:inline-flex; align-items:center; gap:6px; font-size:0.85rem; padding: 6px 14px; text-decoration:none;">
                            <span class="material-icons" style="font-size:16px;">people</span> <?php echo htmlspecialchars($tw('webtrees.search_names', 'Namensregister')); ?>
                        </a>
                    <?php endif; ?>
                    <a href="<?php echo htmlspecialchars($treeUrl); ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline" style="display:inline-flex; align-items:center; gap:6px; font-size:0.85rem; padding: 6px 14px; text-decoration:none;">
                        <span class="material-icons" style="font-size:16px;">open_in_new</span> <?php echo htmlspecialchars($tw('webtrees.open_fullscreen', 'Im Vollbild öffnen')); ?>
                    </a>
                </div>
            </div>

            <div style="position:relative; width: 100%; height: <?php echo (int)$height; ?>px; background: #fff;">
                <iframe
                    src="<?php echo htmlspecialchars($treeUrl); ?>"
                    style="width: 100%; height: 100%; border: none; display: block;"
                    loading="lazy"
                    title="<?php echo htmlspecialchars($title); ?>"
                    sandbox="allow-scripts allow-same-origin allow-forms allow-popups allow-modals">
                </iframe>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php if ($isSection): ?>
</section>
<?php endif; ?>
