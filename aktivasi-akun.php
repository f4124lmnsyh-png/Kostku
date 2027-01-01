<?php
require_once __DIR__.'/includes/bootstrap.php';

$token = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));
$error = '';
$success = false;
$activation = null;

if ($token !== '' && preg_match('/^[a-f0-9]{64}$/', $token)) {
    $q = $pdo->prepare("SELECT a.id,a.user_id,a.expires_at,a.used_at,u.name,u.email
        FROM tenant_account_activations a
        INNER JOIN users u ON u.id=a.user_id
        WHERE a.token_hash=? LIMIT 1");
    $q->execute([hash('sha256', $token)]);
    $activation = $q->fetch();
}
if (!$activation || $activation['used_at'] !== null || strtotime($activation['expires_at']) < time()) {
    $error = 'Tautan aktivasi tidak valid atau sudah kedaluwarsa. Silakan hubungi pemilik KostKu untuk meminta tautan baru.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Sesi formulir berakhir. Muat ulang halaman dan coba lagi.';
    } else {
        $password = (string)($_POST['password'] ?? '');
        $confirm = (string)($_POST['password_confirm'] ?? '');
        if (strlen($password) < 12) {
            $error = 'Kata sandi harus minimal 12 karakter.';
        } elseif ($password !== $confirm) {
            $error = 'Konfirmasi kata sandi tidak sama.';
        } else {
            $pdo->beginTransaction();
            try {
                $q = $pdo->prepare("SELECT id,user_id,expires_at,used_at FROM tenant_account_activations WHERE id=? FOR UPDATE");
                $q->execute([(int)$activation['id']]);
                $locked = $q->fetch();
                if (!$locked || $locked['used_at'] !== null || strtotime($locked['expires_at']) < time()) {
                    throw new RuntimeException('Tautan aktivasi sudah digunakan atau kedaluwarsa.');
                }
                $q = $pdo->prepare("UPDATE users SET password_hash=? WHERE id=? AND role='tenant' AND status='active'");
                $q->execute([password_hash($password, PASSWORD_DEFAULT), (int)$locked['user_id']]);
                if ($q->rowCount() !== 1) {
                    throw new RuntimeException('Akun penyewa tidak ditemukan atau tidak aktif.');
                }
                $q = $pdo->prepare('UPDATE tenant_account_activations SET used_at=NOW() WHERE id=?');
                $q->execute([(int)$locked['id']]);
                $pdo->commit();
                $success = true;
                $activation = null;
            } catch (Throwable $e) {
                $pdo->rollBack();
                $error = $e instanceof RuntimeException ? $e->getMessage() : 'Aktivasi gagal. Silakan coba lagi.';
            }
        }
    }
}
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Aktivasi Akun — KostKu</title>
<link rel="stylesheet" href="assets/css/style.css">
<link rel="stylesheet" href="assets/css/panel.css">
</head>
<body class="panel-page">
<main class="auth-wrap">
<a class="panel-brand" href="index.php"><b>K</b><span>KostKu<small>YOUR COMFORT SPACE</small></span></a>
<section class="panel-card auth-card">
<span class="kicker">AKUN PENYEWA</span>
<h1>Aktifkan <em>akunmu.</em></h1>
<?php if ($success): ?>
<div class="alert success">Kata sandi berhasil dibuat. Akun KostKu kamu siap digunakan.</div>
<a class="button submit" href="login.php">Masuk ke KostKu ↗</a>
<?php elseif ($error): ?>
<div class="alert error"><?=e($error)?></div>
<a class="back-link" href="index.php">← Kembali ke halaman KostKu</a>
<?php else: ?>
<p>Halo <?=e($activation['name'])?>. Buat kata sandi pribadi untuk akun <?=e($activation['email'])?>.</p>
<form method="post" class="panel-form">
<input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
<input type="hidden" name="token" value="<?=e($token)?>">
<label>Kata sandi baru (minimal 12 karakter)
<input type="password" name="password" minlength="12" required autocomplete="new-password">
</label>
<label>Ulangi kata sandi
<input type="password" name="password_confirm" minlength="12" required autocomplete="new-password">
</label>
<button class="button submit" type="submit">Buat kata sandi & aktifkan akun ↗</button>
</form>
<?php endif; ?>
</section>
</main>
</body>
</html>
