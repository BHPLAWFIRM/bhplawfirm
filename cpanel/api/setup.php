<?php
/**
 * BHP Lawyer Desk - pengaturan database lewat browser.
 * Membuat api/config.php secara otomatis setelah koneksi berhasil diuji.
 * Terkunci otomatis begitu koneksi database sudah berjalan.
 */
declare(strict_types=1);
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');

$cfgFile = __DIR__ . '/config.php';
$h = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');

function tryConnect(array $c): ?string {
    if (!extension_loaded('pdo_mysql')) return 'Ekstensi PHP pdo_mysql belum aktif. Aktifkan di cPanel > Select PHP Version > Extensions.';
    try {
        $pdo = new PDO('mysql:host=' . $c['db_host'] . ';port=' . (int)$c['db_port'] . ';dbname=' . $c['db_name'] . ';charset=utf8mb4',
            $c['db_user'], $c['db_pass'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5]);
        $pdo->query('SELECT 1');
        return null;
    } catch (Throwable $e) {
        $code = (int)(($e instanceof PDOException && isset($e->errorInfo[1])) ? $e->errorInfo[1] : 0);
        if (!$code && preg_match('/\[(\d{4})\]/', $e->getMessage(), $m)) $code = (int)$m[1];
        $why = [
            1045 => 'Nama pengguna atau kata sandi database salah.',
            1044 => 'Pengguna tidak punya akses ke database ini. Periksa nama database, lalu di MySQL Databases > Add User To Database centang ALL PRIVILEGES.',
            1049 => 'Database tidak ditemukan. Periksa nama database.',
            2002 => 'Server database tidak ditemukan.',
        ];
        return 'Koneksi gagal' . ($code ? ' (kode ' . $code . ')' : '') . ': ' . ($why[$code] ?? 'periksa kembali isian.');
    }
}

// Terkunci bila config.php sudah ada dan koneksinya berhasil.
$locked = false;
if (is_file($cfgFile)) {
    $cur = @include $cfgFile;
    if (is_array($cur) && tryConnect($cur + ['db_port' => 3306]) === null) $locked = true;
}

$msg = ''; $ok = false;
$v = ['db_name' => '', 'db_user' => '', 'db_port' => '3306'];
if (!$locked && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $v['db_name'] = trim((string)($_POST['db_name'] ?? ''));
    $v['db_user'] = trim((string)($_POST['db_user'] ?? ''));
    $v['db_port'] = trim((string)($_POST['db_port'] ?? '3306'));
    $pass = (string)($_POST['db_pass'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $v['db_name']) || !preg_match('/^[A-Za-z0-9_.\-]{1,80}$/', $v['db_user']) || !ctype_digit($v['db_port'])) {
        $msg = 'Nama database dan nama pengguna hanya boleh berisi huruf, angka, dan garis bawah.';
    } else {
        // Hanya server database lokal hosting ini (localhost) yang diizinkan.
        $cfg = ['db_host' => 'localhost', 'db_port' => (int)$v['db_port'], 'db_name' => $v['db_name'], 'db_user' => $v['db_user'], 'db_pass' => $pass, 'table_prefix' => 'bhp_'];
        $err = tryConnect($cfg);
        if ($err) {
            $msg = $err;
        } else {
            $php = "<?php\n// Dibuat otomatis oleh api/setup.php pada " . date('Y-m-d H:i') . "\nreturn " . var_export($cfg, true) . ";\n";
            if (@file_put_contents($cfgFile, $php, LOCK_EX) === false) {
                $msg = 'Koneksi berhasil, tetapi config.php tidak bisa ditulis. Periksa izin folder api (755) lewat File Manager.';
            } else {
                @chmod($cfgFile, 0640);
                $ok = true; $locked = true;
            }
        }
    }
}
?><!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Pengaturan database - BHP Lawyer Desk</title>
<style>
body{margin:0;background:#f4f6fb;font:15px/1.55 system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#1b2550}
.box{max-width:480px;margin:6vh auto;background:#fff;border:1px solid #e3e7f1;border-radius:12px;padding:28px 26px;box-shadow:0 6px 24px rgba(27,37,80,.06)}
h1{font-size:20px;margin:0 0 6px}p{margin:0 0 16px;color:#4b5578}label{display:block;font-weight:600;font-size:13.5px;margin:14px 0 6px}
input{width:100%;box-sizing:border-box;padding:10px 12px;border:1px solid #cfd6e6;border-radius:8px;font:inherit}input:focus{outline:2px solid #3b4fd8;border-color:transparent}
.hint{font-size:12.5px;color:#6b7490;margin-top:4px}button,.btn{display:inline-block;margin-top:20px;background:#3b4fd8;color:#fff;border:0;border-radius:8px;padding:11px 18px;font:600 15px system-ui;cursor:pointer;text-decoration:none}
.err{background:#fdecec;color:#a11d1d;border-radius:8px;padding:10px 12px;margin-bottom:6px}.ok{background:#e8f6ee;color:#16683a;border-radius:8px;padding:10px 12px}
@media (max-width:520px){.box{margin:0;border-radius:0;min-height:100vh}}
</style></head><body><div class="box">
<?php if ($ok): ?>
  <h1>Database terhubung</h1>
  <div class="ok">Koneksi berhasil dan <b>api/config.php</b> sudah dibuat. Halaman ini sekarang terkunci.</div>
  <p style="margin-top:14px">Demi keamanan, hapus file <b>api/setup.php</b> lewat File Manager.</p>
  <a class="btn" href="../">Buka BHP Lawyer Desk</a>
<?php elseif ($locked): ?>
  <h1>Pengaturan sudah selesai</h1>
  <p>Database sudah terhubung, jadi halaman ini dikunci. Untuk mengubah pengaturan, edit <b>api/config.php</b> lewat File Manager. File <b>api/setup.php</b> boleh dihapus.</p>
  <a class="btn" href="../">Buka BHP Lawyer Desk</a>
<?php else: ?>
  <h1>Pengaturan database</h1>
  <p>Isi data dari cPanel &gt; <b>MySQL® Databases</b>. Koneksi diuji dulu sebelum disimpan.</p>
  <?php if ($msg): ?><div class="err"><?= $h($msg) ?></div><?php endif; ?>
  <form method="post" autocomplete="off">
    <label for="n">Nama database</label><input id="n" name="db_name" required value="<?= $h($v['db_name']) ?>" placeholder="mis. akuncpanel_bhpdesk">
    <div class="hint">Salin dari bagian Current Databases, lengkap dengan awalannya.</div>
    <label for="u">Nama pengguna database</label><input id="u" name="db_user" required value="<?= $h($v['db_user']) ?>" placeholder="mis. akuncpanel_bhpapp">
    <div class="hint">Salin dari bagian Current Users, lengkap dengan awalannya.</div>
    <label for="p">Kata sandi pengguna database</label><input id="p" name="db_pass" type="password" required>
    <div class="hint">Bukan kata sandi login cPanel. Bila lupa, buat baru lewat Current Users &gt; Change Password.</div>
    <input type="hidden" name="db_port" value="<?= $h($v['db_port']) ?>">
    <button type="submit">Uji koneksi dan simpan</button>
  </form>
<?php endif; ?>
</div></body></html>
