<?php
declare(strict_types=1);

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) { http_response_code(404); exit; }

const ROOT = __DIR__ . '/..';
$GLOBALS['CONFIG'] = require ROOT . '/config.php';

function cfg(string $k) { return $GLOBALS['CONFIG'][$k] ?? null; }

function db(): PDO {
    static $pdo = null;
    if ($pdo) return $pdo;
    $dir = cfg('data_dir') ?: ROOT . '/data';
    if (!is_dir($dir)) mkdir($dir, 0750, true);
    $pdo = new PDO('sqlite:' . $dir . '/site.sqlite', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $pdo->exec('PRAGMA journal_mode = WAL');
    $pdo->exec('CREATE TABLE IF NOT EXISTS settings (k TEXT PRIMARY KEY, v TEXT NOT NULL)');
    $pdo->exec('CREATE TABLE IF NOT EXISTS versions (id INTEGER PRIMARY KEY AUTOINCREMENT, content TEXT NOT NULL, note TEXT NOT NULL DEFAULT "", created_at TEXT NOT NULL)');
    $pdo->exec('CREATE TABLE IF NOT EXISTS attempts (ip TEXT NOT NULL, at INTEGER NOT NULL)');
    if (!$pdo->query('SELECT 1 FROM versions LIMIT 1')->fetchColumn()) {
        // Premier lancement : on part du contenu fourni avec le site.
        $seed = @file_get_contents(ROOT . '/content.json');
        if ($seed !== false && is_array(json_decode($seed, true))) save_version($seed, 'Contenu de départ', $pdo);
    }
    return $pdo;
}

function save_version(string $json, string $note, ?PDO $pdo = null): int {
    $pdo = $pdo ?? db();
    $st = $pdo->prepare('INSERT INTO versions (content, note, created_at) VALUES (?, ?, ?)');
    $st->execute([$json, $note, gmdate('Y-m-d\TH:i:s\Z')]);
    $id = (int)$pdo->lastInsertId();
    $keep = max(5, (int)(cfg('versions_kept') ?? 100));
    $pdo->prepare('DELETE FROM versions WHERE id <= ?')->execute([$id - $keep]);
    return $id;
}

function setting(string $k): ?string {
    $st = db()->prepare('SELECT v FROM settings WHERE k = ?');
    $st->execute([$k]);
    $v = $st->fetchColumn();
    return $v === false ? null : $v;
}
function set_setting(string $k, string $v): void {
    db()->prepare('INSERT INTO settings (k, v) VALUES (?, ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v')->execute([$k, $v]);
}

function send_json($data, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    header('X-Content-Type-Options: nosniff');
    echo is_string($data) ? $data : json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function fail(string $msg, int $code = 400): void { send_json(['error' => $msg], $code); }
function input(): array { $j = json_decode((string)file_get_contents('php://input'), true); return is_array($j) ? $j : []; }
function only(string $method): void { if ($_SERVER['REQUEST_METHOD'] !== $method) fail('Méthode non autorisée.', 405); }

function session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('fl_admin');
    session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'httponly' => true, 'samesite' => 'Strict']);
    session_start();
    // Déconnexion automatique après 8 h d'inactivité.
    if (!empty($_SESSION['admin']) && time() - ($_SESSION['seen'] ?? 0) > 8 * 3600) $_SESSION = [];
    if (!empty($_SESSION['admin'])) $_SESSION['seen'] = time();
}
function login(): string {
    session();
    session_regenerate_id(true);
    $_SESSION['admin'] = true;
    $_SESSION['seen'] = time();
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function require_admin(): void {
    session();
    if (empty($_SESSION['admin'])) fail('Session expirée : reconnecte-toi.', 401);
    if ($_SERVER['REQUEST_METHOD'] !== 'GET' && !hash_equals($_SESSION['csrf'] ?? '', $_SERVER['HTTP_X_CSRF'] ?? '')) fail('Requête refusée.', 403);
}

/* Limite les essais de mot de passe : 8 échecs par quart d'heure et par adresse IP. */
function throttle(): void {
    $pdo = db();
    $pdo->prepare('DELETE FROM attempts WHERE at < ?')->execute([time() - 900]);
    $st = $pdo->prepare('SELECT COUNT(*) FROM attempts WHERE ip = ?');
    $st->execute([$_SERVER['REMOTE_ADDR'] ?? '']);
    if ((int)$st->fetchColumn() >= 8) fail('Trop d\'essais ratés. Réessaie dans un quart d\'heure.', 429);
}
function failed_attempt(): void {
    db()->prepare('INSERT INTO attempts (ip, at) VALUES (?, ?)')->execute([$_SERVER['REMOTE_ADDR'] ?? '', time()]);
    usleep(400000);
}
function good_password(string $pw): void {
    if (mb_strlen($pw) < 12) fail('Le mot de passe doit faire au moins 12 caractères.');
}
