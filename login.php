<?php
require_once __DIR__ . '/includes/bootstrap.php';
if (!empty($_SESSION['user_id'])) {
    header('Location: ' . ($_SESSION['user_role'] === 'owner' ? 'pemilik/' : 'penyewa/'));
    exit;
}
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Sesi berakhir. Silakan muat ulang halaman.';
    } else {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            $error = 'Masukkan email dan kata sandi yang valid.';
        } else {
            $stmt = $pdo->prepare("SELECT id,name,email,password_hash,role,status FROM users WHERE email=? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();
            if ($user && $user['status'] === 'active' && password_verify($password, $user['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['user_id'] = (int)$user['id'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                header('Location: ' . ($user['role'] === 'owner' ? 'pemilik/' : 'penyewa/'));
                exit;
            }
            $error = 'Email atau kata sandi salah, atau akun tidak aktif.';
        }
    }
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Masuk — KostKu</title><link rel="stylesheet" href="assets/css/style.css"><link rel="stylesheet" href="assets/css/panel.css"></head><body class="panel-page"><main class="auth-wrap"><a class="panel-brand" href="index.php"><b>K</b><span>KostKu<small>YOUR COMFORT SPACE</small></span></a><section class="panel-card auth-card"><span class="kicker">AREA PENGGUNA</span><h1>Selamat datang<br><em>kembali.</em></h1><p>Masuk untuk mengakses informasi dan layanan KostKu.</p><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?><form method="post" class="panel-form"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><label>Email<input type="email" name="email" required maxlength="160" autocomplete="username" placeholder="nama@email.com"></label><label>Kata sandi<input type="password" name="password" required autocomplete="current-password" placeholder="Masukkan kata sandi"></label><button class="button submit" type="submit">Masuk ke akun ↗</button></form><a class="back-link" href="index.php">← Kembali ke halaman KostKu</a></section></main></body></html>
