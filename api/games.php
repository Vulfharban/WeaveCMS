<?php
/**
 * ============================================================================
 * Weave Games – REST API Endpoint (api/games.php)
 * ============================================================================
 * Zentrale Programmierschnittstelle für:
 * - Spiel-Clients (Desktop Launcher & Games)
 * - Online-Registrierung & Login via REST
 * - Versionsprüfung & Update-Rollout (Check Update, Manifest, Patch-Download)
 * - Live Server-Statusabfragen & Heartbeats
 * ============================================================================
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, Content-Type, X-API-KEY');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/libs/php/PluginManager.php';
require_once dirname(__DIR__) . '/plugins/weave-games/GameUserManager.php';
require_once dirname(__DIR__) . '/plugins/weave-games/GameRolloutManager.php';
require_once dirname(__DIR__) . '/plugins/weave-games/GameServerManager.php';
require_once dirname(__DIR__) . '/plugins/weave-games/GameConfigManager.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';
$rawBody = file_get_contents('php://input');
$jsonBody = json_decode((string)$rawBody, true) ?: [];

switch ($action) {

    // -------------------------------------------------------------------------
    // 1. UPDATE ROLLOUT: Client-Versionsprüfung
    // -------------------------------------------------------------------------
    case 'check_update':
        $game = trim($_GET['game'] ?? ($jsonBody['game'] ?? 'voxel-adventure'));
        $version = trim($_GET['version'] ?? ($jsonBody['version'] ?? '0.0.0'));
        $platform = trim($_GET['platform'] ?? ($jsonBody['platform'] ?? 'windows_x64'));
        $channel = trim($_GET['channel'] ?? ($jsonBody['channel'] ?? 'stable'));

        $res = GameRolloutManager::checkUpdate($game, $version, $platform, $channel);
        echo json_encode(array_merge(['success' => true], $res), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;

    // -------------------------------------------------------------------------
    // 2. MANIFEST: Alle Releases eines Spiels abrufen
    // -------------------------------------------------------------------------
    case 'get_manifest':
        $game = trim($_GET['game'] ?? 'voxel-adventure');
        $gameInfo = GameRolloutManager::getGame($game);
        if (!$gameInfo) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => "Spiel '{$game}' nicht gefunden."], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $releases = GameRolloutManager::getReleases($game);
        echo json_encode([
            'success'   => true,
            'game'      => $gameInfo,
            'releases'  => $releases,
            'timestamp' => date('c')
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;

    // -------------------------------------------------------------------------
    // 3. LOGIN: Spieler-Authentifizierung für Spiel-Clients
    // -------------------------------------------------------------------------
    case 'login':
        $userOrEmail = trim($_POST['username'] ?? ($jsonBody['username'] ?? ''));
        $password = $_POST['password'] ?? ($jsonBody['password'] ?? '');

        if (empty($userOrEmail) || empty($password)) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Benutzername und Passwort sind erforderlich.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $player = GameUserManager::authenticate($userOrEmail, $password);
        if (!$player) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Ungültige Anmeldedaten oder Account gesperrt.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        echo json_encode([
            'success'    => true,
            'message'    => 'Login erfolgreich',
            'player_id'  => $player['id'],
            'username'   => $player['username'],
            'nickname'   => $player['nickname'],
            'role'       => $player['role'],
            'auth_token' => $player['auth_token']
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;

    // -------------------------------------------------------------------------
    // 4. REGISTRIERUNG: Neuer Spieler-Account via Client
    // -------------------------------------------------------------------------
    case 'register':
        $cfg = GameConfigManager::getConfig();
        if (empty($cfg['allow_self_registration'])) {
            http_response_code(403);
            echo json_encode(['success' => false, 'error' => 'Die Online-Registrierung ist derzeit deaktiviert.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        $rawPayload = !empty($jsonBody) ? $jsonBody : $_POST;
        $payload = [
            'username' => $rawPayload['username'] ?? '',
            'email'    => $rawPayload['email'] ?? '',
            'password' => $rawPayload['password'] ?? '',
            'nickname' => $rawPayload['nickname'] ?? '',
            'role'     => GameUserManager::ROLE_PLAYER,
            'is_whitelisted' => false,
        ];
        $error = null;
        $newPlayer = GameUserManager::createPlayer($payload, $error);

        if (!$newPlayer) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => $error ?: 'Registrierung fehlgeschlagen.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        echo json_encode([
            'success'    => true,
            'message'    => 'Account erfolgreich erstellt',
            'player_id'  => $newPlayer['id'],
            'username'   => $newPlayer['username'],
            'nickname'   => $newPlayer['nickname'],
            'auth_token' => $newPlayer['auth_token']
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;

    // -------------------------------------------------------------------------
    // 5. TOKEN-VERIFIKATION: Für Game-Server beim Verbindungsaufbau des Clients
    // -------------------------------------------------------------------------
    case 'verify_token':
        $token = trim($_GET['token'] ?? ($_POST['token'] ?? ($jsonBody['token'] ?? '')));
        $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        if (empty($token) && preg_match('/Bearer\s+(\S+)/i', $authHeader, $m)) {
            $token = $m[1];
        }

        $player = GameUserManager::verifyToken($token);
        if (!$player) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Token ungültig oder abgelaufen.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        echo json_encode([
            'success'    => true,
            'valid'      => true,
            'player_id'  => $player['id'],
            'username'   => $player['username'],
            'nickname'   => $player['nickname'],
            'role'       => $player['role']
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;

    // -------------------------------------------------------------------------
    // 6. SERVER STATUS: Live-Status der Game-Server
    // -------------------------------------------------------------------------
    case 'server_status':
        $serverId = trim($_GET['id'] ?? '');
        if (!empty($serverId)) {
            $srv = GameServerManager::getServerById($serverId);
            if (!$srv) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Server nicht gefunden.'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            $pingRes = GameServerManager::pingServer($srv['host'], (int)$srv['port']);
            $srv['status'] = $pingRes['status'];
            $srv['ping_ms'] = $pingRes['ping_ms'];
            echo json_encode(['success' => true, 'server' => $srv], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
            exit;
        }

        $all = GameServerManager::refreshAllServerStatuses();
        echo json_encode(['success' => true, 'servers' => $all], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;

    // -------------------------------------------------------------------------
    // 7. HIGHSCORES: Bestenliste abrufen & speichern (Browser-Games)
    // -------------------------------------------------------------------------
    case 'get_highscores':
        $game = preg_replace('/[^a-z0-9_-]/i', '', (string)($_GET['game'] ?? 'space-orbit')) ?: 'space-orbit';
        $hsFile = dirname(__DIR__) . '/data/games_highscores.json';
        $allHs = file_exists($hsFile) ? (json_decode((string)file_get_contents($hsFile), true) ?: []) : [];
        $list = is_array($allHs[$game] ?? null) ? $allHs[$game] : [];
        echo json_encode(['success' => true, 'game' => $game, 'highscores' => array_slice($list, 0, 10)], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;

    case 'save_highscore':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'error' => 'POST erforderlich.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $game = preg_replace('/[^a-z0-9_-]/i', '', (string)($jsonBody['game'] ?? $_POST['game'] ?? 'space-orbit')) ?: 'space-orbit';
        $sessionPlayer = GameUserManager::getCurrentPlayer();
        $rawNick = trim(strip_tags((string)($jsonBody['nickname'] ?? $_POST['nickname'] ?? '')));
        if ($rawNick === '' && $sessionPlayer) {
            $rawNick = trim((string)($sessionPlayer['nickname'] ?? $sessionPlayer['username'] ?? ''));
        }
        if ($rawNick === '') {
            $rawNick = 'Pilot';
        }
        $nickname = mb_substr($rawNick, 0, 24, 'UTF-8');
        $score = max(0, min(99_999_999, (int)($jsonBody['score'] ?? $_POST['score'] ?? 0)));
        $level = max(1, min(99, (int)($jsonBody['level'] ?? $_POST['level'] ?? 1)));
        $weapon = mb_substr(trim(strip_tags((string)($jsonBody['weapon'] ?? $_POST['weapon'] ?? 'Puls-Laser'))), 0, 40, 'UTF-8');
        $victory = !empty($jsonBody['victory'] ?? $_POST['victory'] ?? false);
        $entryId = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)($jsonBody['entry_id'] ?? $_POST['entry_id'] ?? ''));

        $hsDir = dirname(__DIR__) . '/data';
        if (!is_dir($hsDir)) {
            @mkdir($hsDir, 0775, true);
        }
        $hsFile = $hsDir . '/games_highscores.json';
        $allHs = file_exists($hsFile) ? (json_decode((string)file_get_contents($hsFile), true) ?: []) : [];
        $list = is_array($allHs[$game] ?? null) ? $allHs[$game] : [];
        $entryData = [
            'entry_id'   => $entryId !== '' ? $entryId : ('hs_' . bin2hex(random_bytes(6))),
            'nickname'   => $nickname,
            'username'   => $sessionPlayer['username'] ?? null,
            'score'      => $score,
            'level'      => $level,
            'weapon'     => $weapon,
            'victory'    => $victory,
            'created_at' => date('c'),
        ];

        $updated = false;
        if ($entryId !== '') {
            foreach ($list as $idx => $existing) {
                if (($existing['entry_id'] ?? '') === $entryId) {
                    $list[$idx] = $entryData;
                    $updated = true;
                    break;
                }
            }
        }
        if (!$updated) {
            $list[] = $entryData;
        }
        usort($list, static function ($a, $b) {
            $cmp = ((int)($b['score'] ?? 0)) <=> ((int)($a['score'] ?? 0));
            return $cmp !== 0 ? $cmp : (((int)($b['level'] ?? 0)) <=> ((int)($a['level'] ?? 0)));
        });
        $allHs[$game] = array_slice($list, 0, 20);
        $written = @file_put_contents($hsFile, json_encode($allHs, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
        if ($written === false) {
            http_response_code(500);
            echo json_encode(['success' => false, 'error' => 'Highscore-Datei konnte nicht geschrieben werden.'], JSON_UNESCAPED_UNICODE);
            exit;
        }

        echo json_encode(['success' => true, 'game' => $game, 'entry_id' => $entryData['entry_id'], 'highscores' => array_slice($allHs[$game], 0, 10)], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;

    default:
        http_response_code(400);
        echo json_encode([
            'success'   => false,
            'error'     => 'Unbekannte API-Aktion',
            'supported' => ['check_update', 'get_manifest', 'login', 'register', 'verify_token', 'server_status', 'get_highscores', 'save_highscore']
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        exit;
}

