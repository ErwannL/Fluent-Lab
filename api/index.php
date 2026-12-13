<?php
declare(strict_types=1);
require __DIR__ . '/_lib.php';

/*
 * API du site Fluent Lab. Une seule adresse : api/index.php?a=<action>
 *
 *   GET  content            contenu publié (public, lu par le site)
 *   GET  me                 état : installation à faire ? connectée ?
 *   POST setup              création du mot de passe (code de config.php)
 *   POST login / logout
 *   POST content            publier un nouveau contenu          (admin)
 *   GET  versions           anciennes versions                   (admin)
 *   GET  version&id=        contenu d'une ancienne version       (admin)
 *   POST password           changer le mot de passe              (admin)
 *   POST upload             envoyer une photo                    (admin)
 */

try {
    switch ($_GET['a'] ?? '') {

    case 'content':
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            $c = db()->query('SELECT content FROM versions ORDER BY id DESC LIMIT 1')->fetchColumn();
            if ($c === false) fail('Aucun contenu.', 404);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-cache');
            header('X-Content-Type-Options: nosniff');
            echo $c;
            exit;
        }
        only('POST');
        require_admin();
        $in = input();
        $c = $in['content'] ?? null;
        if (!is_array($c) || !isset($c['hero'], $c['prices'], $c['site'])) fail('Contenu invalide.');
        $json = json_encode($c, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
        if (strlen($json) > 1_000_000) fail('Contenu trop volumineux.');
        $note = mb_substr(trim((string)($in['note'] ?? 'Mise à jour depuis l\'admin')), 0, 120);
        send_json(['id' => save_version($json, $note)]);

    case 'me':
        session();
        send_json([
            'setup' => setting('password') === null,
            'logged' => !empty($_SESSION['admin']),
            'csrf' => !empty($_SESSION['admin']) ? $_SESSION['csrf'] : null,
        ]);

    case 'setup':
        only('POST');
        if (setting('password') !== null) fail('L\'admin est déjà installé.', 409);
        $code = (string)cfg('setup_code');
        if ($code === '' || $code === 'change-moi') fail('Installation bloquée : choisis d\'abord un code d\'installation dans le fichier config.php du serveur.', 403);
        throttle();
        $in = input();
        if (!hash_equals($code, (string)($in['code'] ?? ''))) { failed_attempt(); fail('Code d\'installation incorrect.', 403); }
        $pw = (string)($in['password'] ?? '');
        good_password($pw);
        set_setting('password', password_hash($pw, PASSWORD_DEFAULT));
        send_json(['csrf' => login()]);

    case 'login':
        only('POST');
        throttle();
        $hash = setting('password');
        if ($hash === null) fail('L\'admin n\'est pas encore installé.', 409);
        if (!password_verify((string)(input()['password'] ?? ''), $hash)) { failed_attempt(); fail('Mot de passe incorrect.', 401); }
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) set_setting('password', password_hash((string)input()['password'], PASSWORD_DEFAULT));
        send_json(['csrf' => login()]);

    case 'logout':
        only('POST');
        session();
        $_SESSION = [];
        session_destroy();
        send_json(['ok' => true]);

    case 'versions':
        require_admin();
        send_json(db()->query('SELECT id, note, created_at FROM versions ORDER BY id DESC LIMIT 40')->fetchAll(PDO::FETCH_ASSOC));

    case 'version':
        require_admin();
        $st = db()->prepare('SELECT content FROM versions WHERE id = ?');
        $st->execute([(int)($_GET['id'] ?? 0)]);
        $c = $st->fetchColumn();
        if ($c === false) fail('Version introuvable.', 404);
        send_json($c);

    case 'password':
        only('POST');
        require_admin();
        throttle();
        $in = input();
        if (!password_verify((string)($in['current'] ?? ''), (string)setting('password'))) { failed_attempt(); fail('Le mot de passe actuel est incorrect.', 403); }
        $pw = (string)($in['password'] ?? '');
        good_password($pw);
        set_setting('password', password_hash($pw, PASSWORD_DEFAULT));
        send_json(['ok' => true]);

    case 'upload':
        only('POST');
        require_admin();
        $f = $_FILES['photo'] ?? null;
        if (!$f || ($f['error'] ?? 1) !== UPLOAD_ERR_OK) fail('La photo n\'est pas arrivée. Essaie avec une image plus légère.');
        if ($f['size'] > (cfg('upload_max_mb') ?? 6) * 1024 * 1024) fail('Photo trop lourde.');
        $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset($types[$mime]) || !@getimagesize($f['tmp_name'])) fail('Ce fichier n\'est pas une photo (JPEG, PNG ou WebP).');
        $dir = ROOT . '/uploads';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $name = 'photo-' . date('Ymd') . '-' . bin2hex(random_bytes(6)) . '.' . $types[$mime];
        if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) fail('Impossible d\'enregistrer la photo sur le serveur.', 500);
        send_json(['path' => "uploads/$name"]);

    default:
        fail('Action inconnue.', 404);
    }
} catch (Throwable $e) {
    error_log('[fluent-lab] ' . $e);
    fail('Erreur du serveur. Réessaie dans un instant.', 500);
}
