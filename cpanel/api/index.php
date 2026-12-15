<?php
/**
 * BHP Lawyer Desk - API server (PHP 7.4+ / 8.x, MySQL 5.7+ / MariaDB 10.3+).
 * Semua data aplikasi disimpan di tabel `<prefix>records`; kata sandi di `<prefix>passwords` (password_hash).
 */
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');

function out(int $code, array $body): void {
    http_response_code($code);
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$cfgFile = __DIR__ . '/config.php';
if (!is_file($cfgFile)) out(500, ['error' => 'Database belum diatur. Buka alamat situs/api/setup.php untuk mengaturnya.']);
$CFG = require $cfgFile;
if (!is_array($CFG)) out(500, ['error' => 'api/config.php tidak valid: file harus diawali <?php dan berisi return [ ... ]; seperti contoh.']);
if (!extension_loaded('pdo_mysql')) out(500, ['error' => 'Ekstensi PHP pdo_mysql belum aktif. Aktifkan di cPanel > Select PHP Version > Extensions (centang pdo_mysql / nd_pdo_mysql).']);
$P = preg_replace('/[^A-Za-z0-9_]/', '', $CFG['table_prefix'] ?? 'bhp_');

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') out(405, ['error' => 'Gunakan POST.']);
if (($_SERVER['HTTP_X_BHP'] ?? '') !== '1') out(403, ['error' => 'Permintaan ditolak.']);

$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_name('BHPSESS');
session_set_cookie_params(['lifetime' => 0, 'path' => '/', 'secure' => $https, 'httponly' => true, 'samesite' => 'Strict']);
session_start();

try {
    $pdo = new PDO(
        'mysql:host=' . $CFG['db_host'] . ';port=' . ($CFG['db_port'] ?? 3306) . ';dbname=' . $CFG['db_name'] . ';charset=utf8mb4',
        $CFG['db_user'], $CFG['db_pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, PDO::ATTR_EMULATE_PREPARES => false]
    );
} catch (Throwable $e) {
    $code = (int)(($e instanceof PDOException && isset($e->errorInfo[1])) ? $e->errorInfo[1] : 0);
    if (!$code && preg_match('/\[(\d{4})\]/', $e->getMessage(), $mm)) $code = (int)$mm[1];
    $why = [
        1045 => 'nama pengguna atau kata sandi database salah (db_user / db_pass). Pastikan memakai nama lengkap dengan awalan akun cPanel, misalnya akuncpanel_bhpapp.',
        1044 => 'pengguna database tidak punya akses ke database ini. Periksa db_name (nama lengkap dengan awalan akun cPanel, misalnya akuncpanel_bhpdesk), lalu di cPanel > MySQL Databases > Add User To Database pilih pengguna dan database tersebut dan centang ALL PRIVILEGES.',
        1049 => 'database tidak ditemukan (db_name). Gunakan nama lengkap dengan awalan akun cPanel, misalnya akuncpanel_bhpdesk.',
        2002 => 'server database tidak ditemukan. Isi db_host dengan localhost.',
        2005 => 'server database tidak ditemukan. Isi db_host dengan localhost.',
        1698 => 'akses ditolak untuk pengguna ini. Gunakan pengguna database yang dibuat di cPanel, bukan root.',
    ];
    error_log('BHP Lawyer Desk DB: ' . $e->getMessage());
    out(500, ['error' => 'Tidak dapat terhubung ke database' . ($code ? ' (kode ' . $code . ')' : '') . ': ' . ($why[$code] ?? 'periksa isi api/config.php.') . ' Perbaiki lewat alamat situs/api/setup.php.']);
}

function migrate(PDO $pdo, string $P): void {
    $o = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    $pdo->exec("CREATE TABLE IF NOT EXISTS `{$P}records` (
        `col` VARCHAR(48) NOT NULL, `id` VARCHAR(120) NOT NULL, `data` LONGTEXT NULL,
        `deleted` TINYINT(1) NOT NULL DEFAULT 0, `ver` BIGINT UNSIGNED NOT NULL, `seq` BIGINT UNSIGNED NOT NULL,
        `updated_by` VARCHAR(120) NULL, `updated_at` DATETIME NOT NULL,
        PRIMARY KEY (`col`, `id`), KEY `ver` (`ver`)) $o");
    $pdo->exec("CREATE TABLE IF NOT EXISTS `{$P}counters` (`name` VARCHAR(32) NOT NULL PRIMARY KEY, `val` BIGINT UNSIGNED NOT NULL) $o");
    $pdo->exec("CREATE TABLE IF NOT EXISTS `{$P}passwords` (`user_id` VARCHAR(120) NOT NULL PRIMARY KEY, `hash` VARCHAR(255) NOT NULL, `updated_at` DATETIME NOT NULL) $o");
    $pdo->exec("CREATE TABLE IF NOT EXISTS `{$P}login_attempts` (`id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, `ip` VARCHAR(64) NOT NULL, `at` INT UNSIGNED NOT NULL, KEY `ip_at` (`ip`, `at`)) $o");
}

function nextVer(PDO $pdo, string $P): int {
    $pdo->exec("INSERT INTO `{$P}counters` (`name`, `val`) VALUES ('ver', LAST_INSERT_ID(1)) ON DUPLICATE KEY UPDATE `val` = LAST_INSERT_ID(`val` + 1)");
    return (int)$pdo->lastInsertId();
}

function writeRec(PDO $pdo, string $P, string $col, string $id, ?string $data, string $by): void {
    $v = nextVer($pdo, $P);
    $st = $pdo->prepare("INSERT INTO `{$P}records` (`col`, `id`, `data`, `deleted`, `ver`, `seq`, `updated_by`, `updated_at`)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ON DUPLICATE KEY UPDATE `data` = VALUES(`data`), `deleted` = VALUES(`deleted`), `ver` = VALUES(`ver`), `updated_by` = VALUES(`updated_by`), `updated_at` = NOW()");
    $st->execute([$col, $id, $data, $data === null ? 1 : 0, $v, $v, $by]);
}

function getRec(PDO $pdo, string $P, string $col, string $id): ?array {
    $st = $pdo->prepare("SELECT `data`, `deleted` FROM `{$P}records` WHERE `col` = ? AND `id` = ?");
    $st->execute([$col, $id]);
    $r = $st->fetch();
    return ($r && !$r['deleted']) ? json_decode($r['data'], true) : null;
}

function allUsers(PDO $pdo, string $P): array {
    $st = $pdo->query("SELECT `id`, `data` FROM `{$P}records` WHERE `col` = 'a.users' AND `deleted` = 0");
    $out = [];
    foreach ($st as $r) { $u = json_decode($r['data'], true); if (is_array($u)) $out[] = $u; }
    return $out;
}

function hasPw(PDO $pdo, string $P, string $uid): bool {
    $st = $pdo->prepare("SELECT 1 FROM `{$P}passwords` WHERE `user_id` = ?");
    $st->execute([$uid]);
    return (bool)$st->fetchColumn();
}

function publicUser(array $u): array {
    unset($u['pwHash']);
    return $u;
}

/** Data pengguna dikirim dengan penanda pwSet (sudah/belum membuat kata sandi). Hash tidak pernah dikirim. */
function withPw(PDO $pdo, string $P, string $json): string {
    $u = json_decode($json, true);
    if (!is_array($u)) return $json;
    unset($u['pwHash'], $u['pwSet']);
    $u['pwSet'] = hasPw($pdo, $P, (string)($u['id'] ?? ''));
    return json_encode($u, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

function seedUsers(PDO $pdo, string $P): void {
    $n = (int)$pdo->query("SELECT COUNT(*) FROM `{$P}records` WHERE `col` = 'a.users'")->fetchColumn();
    if ($n > 0) return;
    $users = [
        ['id' => 'u1', 'category' => 'Managing Partner', 'name' => 'Budihardjo Hardisurjo, B.Sc., S.H., M.H.', 'short' => 'Budihardjo Hardisurjo', 'username' => 'budihardjo', 'role' => 'mp', 'active' => true],
        ['id' => 'u6', 'category' => 'Managing Partner', 'name' => 'Felicia Mei Hardisurjo, BBA., MIE.', 'short' => 'Felicia Mei Hardisurjo', 'username' => 'felicia', 'role' => 'mp', 'active' => true],
        ['id' => 'u7', 'category' => 'Managing Partner', 'name' => 'Jessica Hardisurjo, BCS., MIE.', 'short' => 'Jessica Hardisurjo', 'username' => 'jessica', 'role' => 'mp', 'active' => true],
        ['id' => 'u2', 'category' => 'Managing Associate', 'name' => 'Yudha Sakti, S.H.', 'short' => 'Yudha Sakti', 'username' => 'yudha', 'role' => 'ma', 'active' => true],
        ['id' => 'u3', 'category' => 'Associate', 'name' => 'Tiur Hagabean Siregar, S.H.', 'short' => 'Tiur Hagabean Siregar', 'username' => 'tiur', 'role' => 'associate', 'active' => true],
        ['id' => 'u4', 'category' => 'Associate', 'name' => 'Syahdhan Dwi Rahmatulloh, S.H., CLA., CCD.', 'short' => 'Syahdhan Dwi Rahmatulloh', 'username' => 'syahdhan', 'role' => 'associate', 'active' => true],
    ];
    $pdo->beginTransaction();
    foreach ($users as $u) writeRec($pdo, $P, 'a.users', $u['id'], json_encode($u, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'system');
    $pdo->commit();
}

/** Menandai data pengguna berubah agar perangkat lain menerima status kata sandi terbaru. */
function touchUser(PDO $pdo, string $P, string $uid): void {
    $st = $pdo->prepare("SELECT `data` FROM `{$P}records` WHERE `col` = 'a.users' AND `id` = ? AND `deleted` = 0");
    $st->execute([$uid]);
    $d = $st->fetchColumn();
    if ($d === false) return;
    $u = json_decode($d, true); unset($u['pwSet'], $u['pwHash']);
    $pdo->beginTransaction();
    writeRec($pdo, $P, 'a.users', $uid, json_encode($u, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'system');
    $pdo->commit();
}

function currentUser(PDO $pdo, string $P): ?array {
    $uid = $_SESSION['uid'] ?? null;
    if (!$uid) return null;
    $u = getRec($pdo, $P, 'a.users', (string)$uid);
    if (!$u || empty($u['active'])) { $_SESSION = []; return null; }
    return $u;
}

function clientIp(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0'), 0, 64); }

try {
    migrate($pdo, $P);
    $a = (string)($_GET['a'] ?? '');
    $raw = file_get_contents('php://input');
    if (strlen($raw) > 16 * 1024 * 1024) out(413, ['error' => 'Data terlalu besar.']);
    $in = json_decode($raw ?: '{}', true);
    if (!is_array($in)) $in = [];

    if ($a === 'me') {
        seedUsers($pdo, $P);
        $u = currentUser($pdo, $P);
        out(200, ['user' => $u ? publicUser($u) : null]);
    }

    if ($a === 'login') {
        seedUsers($pdo, $P);
        $ip = clientIp(); $now = time();
        $pdo->prepare("DELETE FROM `{$P}login_attempts` WHERE `at` < ?")->execute([$now - 86400]);
        $st = $pdo->prepare("SELECT COUNT(*) FROM `{$P}login_attempts` WHERE `ip` = ? AND `at` > ?");
        $st->execute([$ip, $now - 900]);
        if ((int)$st->fetchColumn() >= 10) out(429, ['error' => 'Terlalu banyak percobaan masuk. Coba lagi dalam 15 menit.']);
        $fail = function (string $msg) use ($pdo, $P, $ip, $now) {
            $pdo->prepare("INSERT INTO `{$P}login_attempts` (`ip`, `at`) VALUES (?, ?)")->execute([$ip, $now]);
            out(400, ['error' => $msg]);
        };
        $un = strtolower(trim((string)($in['username'] ?? '')));
        $pw = (string)($in['password'] ?? '');
        $u = null;
        foreach (allUsers($pdo, $P) as $x) if (strtolower((string)($x['username'] ?? '')) === $un) { $u = $x; break; }
        if (!$u) $fail('Nama pengguna tidak ditemukan. Hubungi Managing Associate.');
        if (empty($u['active'])) $fail('Akun ini sudah dinonaktifkan. Hubungi Managing Associate.');
        $st = $pdo->prepare("SELECT `hash` FROM `{$P}passwords` WHERE `user_id` = ?");
        $st->execute([$u['id']]);
        $hash = $st->fetchColumn();
        if ($hash === false) {
            if (!array_key_exists('password2', $in) || $in['password2'] === null) out(200, ['setup' => true]);
            if (strlen($pw) < 8) out(400, ['error' => 'Kata sandi minimal 8 karakter.', 'setup' => true]);
            if ($pw !== (string)$in['password2']) out(400, ['error' => 'Kedua kata sandi tidak sama.', 'setup' => true]);
            try {
                $pdo->prepare("INSERT INTO `{$P}passwords` (`user_id`, `hash`, `updated_at`) VALUES (?, ?, NOW())")->execute([$u['id'], password_hash($pw, PASSWORD_DEFAULT)]);
            } catch (Throwable $e) {
                $fail('Kata sandi akun ini baru saja dibuat. Masuk dengan kata sandi tersebut.');
            }
            touchUser($pdo, $P, (string)$u['id']);
        } elseif (!password_verify($pw, (string)$hash)) {
            $fail('Nama pengguna atau kata sandi salah.');
        } elseif (password_needs_rehash((string)$hash, PASSWORD_DEFAULT)) {
            $pdo->prepare("UPDATE `{$P}passwords` SET `hash` = ? WHERE `user_id` = ?")->execute([password_hash($pw, PASSWORD_DEFAULT), $u['id']]);
        }
        session_regenerate_id(true);
        $_SESSION['uid'] = $u['id'];
        out(200, ['ok' => true, 'user' => publicUser($u)]);
    }

    if ($a === 'logout') {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) { $p = session_get_cookie_params(); setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']); }
        session_destroy();
        out(200, ['ok' => true]);
    }

    $me = currentUser($pdo, $P);
    if (!$me) out(401, ['error' => 'Sesi berakhir. Silakan masuk lagi.']);
    session_write_close();

    if ($a === 'chpw') {
        $old = (string)($in['old'] ?? ''); $new = (string)($in['new'] ?? '');
        $st = $pdo->prepare("SELECT `hash` FROM `{$P}passwords` WHERE `user_id` = ?");
        $st->execute([$me['id']]);
        $hash = $st->fetchColumn();
        if ($hash !== false && !password_verify($old, (string)$hash)) out(400, ['error' => 'Kata sandi lama salah.']);
        if (strlen($new) < 8) out(400, ['error' => 'Kata sandi baru minimal 8 karakter.']);
        $pdo->prepare("REPLACE INTO `{$P}passwords` (`user_id`, `hash`, `updated_at`) VALUES (?, ?, NOW())")->execute([$me['id'], password_hash($new, PASSWORD_DEFAULT)]);
        out(200, ['ok' => true]);
    }

    if ($a === 'resetpw') {
        if (($me['role'] ?? '') !== 'ma') out(403, ['error' => 'Hanya Managing Associate yang dapat mengatur ulang kata sandi.']);
        $id = (string)($in['id'] ?? '');
        $pdo->prepare("DELETE FROM `{$P}passwords` WHERE `user_id` = ?")->execute([$id]);
        touchUser($pdo, $P, $id);
        out(200, ['ok' => true]);
    }

    if ($a === 'pull') {
        $since = max(0, (int)($in['since'] ?? 0));
        $cur = (int)($pdo->query("SELECT `val` FROM `{$P}counters` WHERE `name` = 'ver'")->fetchColumn() ?: 0);
        if ($since === 0) {
            $st = $pdo->prepare("SELECT `col`, `id`, `data`, `deleted` FROM `{$P}records` WHERE `deleted` = 0 AND `ver` <= ? ORDER BY `seq`");
            $st->execute([$cur]);
        } else {
            $st = $pdo->prepare("SELECT `col`, `id`, `data`, `deleted` FROM `{$P}records` WHERE `ver` > ? AND `ver` <= ? ORDER BY `ver`");
            $st->execute([$since, $cur]);
        }
        $recs = [];
        foreach ($st as $r) {
            $d = $r['deleted'] ? null : $r['data'];
            if ($d !== null && $r['col'] === 'a.users') $d = withPw($pdo, $P, $d);
            $recs[] = ['c' => $r['col'], 'i' => $r['id'], 'd' => $d, 'x' => (int)$r['deleted']];
        }
        out(200, ['ver' => $cur, 'records' => $recs]);
    }

    if ($a === 'push') {
        $ops = $in['ops'] ?? [];
        if (!is_array($ops) || count($ops) > 5000) out(400, ['error' => 'Format data tidak valid.']);
        $isMa = ($me['role'] ?? '') === 'ma';
        $rejected = []; $todo = [];
        foreach ($ops as $op) {
            $c = (string)($op['c'] ?? ''); $i = (string)($op['i'] ?? ''); $d = $op['d'] ?? null;
            if (!preg_match('/^(_kv|[aod]\.[A-Za-z0-9_]{1,40})$/', $c) || $i === '' || strlen($i) > 120) continue;
            if ($d !== null) {
                if (!is_string($d) || strlen($d) > 4 * 1024 * 1024 || json_decode($d) === null && $d !== 'null') continue;
            }
            if ($c === 'a.users') {
                if (!$isMa) {
                    $st = $pdo->prepare("SELECT `data`, `deleted` FROM `{$P}records` WHERE `col` = ? AND `id` = ?");
                    $st->execute([$c, $i]); $r = $st->fetch();
                    $rejected[] = ['c' => $c, 'i' => $i, 'd' => ($r && !$r['deleted']) ? withPw($pdo, $P, $r['data']) : null, 'x' => ($r && !$r['deleted']) ? 0 : 1];
                    continue;
                }
                if ($d !== null) { $u = json_decode($d, true); unset($u['pwHash'], $u['pwSet']); $d = json_encode($u, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); }
            }
            $todo[] = [$c, $i, $d];
        }
        $pdo->beginTransaction();
        foreach ($todo as [$c, $i, $d]) {
            if ($d === null) {
                $st = $pdo->prepare("SELECT 1 FROM `{$P}records` WHERE `col` = ? AND `id` = ? AND `deleted` = 0");
                $st->execute([$c, $i]);
                if (!$st->fetchColumn()) continue;
            }
            writeRec($pdo, $P, $c, $i, $d, (string)$me['id']);
        }
        $pdo->commit();
        out(200, ['ok' => true, 'rejected' => $rejected]);
    }

    out(404, ['error' => 'Aksi tidak dikenal.']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    error_log('BHP Lawyer Desk API: ' . $e->getMessage());
    out(500, ['error' => 'Terjadi kesalahan di server.']);
}
