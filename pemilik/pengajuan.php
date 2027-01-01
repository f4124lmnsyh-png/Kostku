<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role('owner');
$msg = '';
$err = '';
$activationLink = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $err = 'Sesi tidak valid.';
    } else {
        $id = (int)($_POST['id'] ?? 0);
        $action = $_POST['action'] ?? '';

        if ($action === 'status' && in_array($_POST['status'] ?? '', ['contacted','rejected'], true)) {
            $q = $pdo->prepare('UPDATE rental_applications SET status=? WHERE id=? AND status IN ("new","contacted")');
            $q->execute([$_POST['status'], $id]);
            $msg = 'Status pengajuan diperbarui.';
        } elseif ($action === 'activate') {
            $room = (int)($_POST['room_id'] ?? 0);
            $start = trim((string)($_POST['start_date'] ?? date('Y-m-d')));
            $date = DateTime::createFromFormat('!Y-m-d', $start);

            if (!$date || $date->format('Y-m-d') !== $start) {
                $err = 'Tanggal mulai sewa tidak valid.';
            } else {
                $pdo->beginTransaction();
                try {
                    $q = $pdo->prepare("SELECT * FROM rental_applications WHERE id=? AND status IN ('new','contacted') FOR UPDATE");
                    $q->execute([$id]);
                    $a = $q->fetch();

                    $q = $pdo->prepare("SELECT * FROM rooms WHERE id=? AND status='available' FOR UPDATE");
                    $q->execute([$room]);
                    $r = $q->fetch();

                    if (!$a || !$r) {
                        throw new RuntimeException('Pengajuan tidak tersedia atau kamar sudah terisi.');
                    }

                    $q = $pdo->prepare('SELECT id FROM users WHERE email=? LIMIT 1');
                    $q->execute([$a['email']]);
                    if ($q->fetch()) {
                        throw new RuntimeException('Email calon penyewa sudah terdaftar. Periksa akun yang sudah ada.');
                    }

                    // Akun dibuat aktif, tetapi belum bisa digunakan sampai penyewa membuat kata sandinya sendiri.
                    $temporaryHash = password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);
                    $q = $pdo->prepare("INSERT INTO users(name,email,phone,password_hash,role,status) VALUES(?,?,?,?,'tenant','active')");
                    $q->execute([$a['applicant_name'], $a['email'], $a['phone'], $temporaryHash]);
                    $tenant = (int)$pdo->lastInsertId();

                    $q = $pdo->prepare("INSERT INTO rentals(tenant_id,room_id,start_date,monthly_price,status) VALUES(?,?,?,?, 'active')");
                    $q->execute([$tenant, $room, $start, $r['monthly_price']]);

                    $q = $pdo->prepare("UPDATE rooms SET status='occupied' WHERE id=? AND status='available'");
                    $q->execute([$room]);
                    if ($q->rowCount() !== 1) {
                        throw new RuntimeException('Kamar sudah tidak tersedia. Muat ulang halaman.');
                    }

                    $q = $pdo->prepare("UPDATE rental_applications SET status='approved',room_id=? WHERE id=?");
                    $q->execute([$room, $id]);

                    $rawToken = bin2hex(random_bytes(32));
                    $q = $pdo->prepare('INSERT INTO tenant_account_activations(application_id,user_id,token_hash,expires_at) VALUES(?,?,?,DATE_ADD(NOW(), INTERVAL 48 HOUR))');
                    $q->execute([$id, $tenant, hash('sha256', $rawToken)]);

                    $pdo->commit();
                    $activationLink = '../aktivasi-akun.php?token=' . $rawToken;
                    $msg = 'Pengajuan disetujui. Salin tautan aktivasi di bawah dan kirimkan kepada calon penyewa. Tautan berlaku 48 jam dan hanya dapat digunakan sekali.';
                } catch (Throwable $e) {
                    $pdo->rollBack();
                    $err = $e instanceof RuntimeException ? $e->getMessage() : 'Aktivasi gagal. Pastikan migrasi aktivasi akun sudah dijalankan.';
                }
            }
        }
    }
}

$apps = $pdo->query("SELECT a.*,r.room_number FROM rental_applications a LEFT JOIN rooms r ON r.id=a.room_id ORDER BY a.created_at DESC")->fetchAll();
$rooms = $pdo->query("SELECT id,room_number,monthly_price FROM rooms WHERE status='available' ORDER BY room_number")->fetchAll();
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Pengajuan — KostKu</title>
<link rel="stylesheet" href="../assets/css/style.css">
<link rel="stylesheet" href="../assets/css/panel.css">
</head>
<body class="panel-page">
<main class="tenant-wrap">
<header class="dash-top">
<div><span class="kicker">CALON PENYEWA</span><h1>Pengajuan <em>sewa.</em></h1><p>Tindak lanjuti pengajuan dan aktifkan akun penyewa setelah disetujui.</p></div>
<a class="side-logout" href="index.php">← Dashboard</a>
</header>
<?php if ($msg): ?><div class="alert success"><?=e($msg)?></div><?php endif; ?>
<?php if ($err): ?><div class="alert error"><?=e($err)?></div><?php endif; ?>
<?php if ($activationLink): ?>
<section class="panel-card">
<h2>Tautan aktivasi penyewa</h2>
<p>Berikan tautan ini kepada penyewa agar ia dapat membuat kata sandinya sendiri. Demi keamanan, tautan hanya ditampilkan setelah persetujuan dan tidak disimpan dalam bentuk teks.</p>
<div class="activation-link" style="overflow-wrap:anywhere;padding:12px;border:1px solid rgba(167,139,250,.35);border-radius:12px"><?=e($activationLink)?></div>
<button class="button submit" type="button" onclick="navigator.clipboard.writeText(new URL(<?=json_encode($activationLink)?>,window.location.href).href).then(()=>this.textContent='Tautan tersalin').catch(()=>alert('Salin tautan dari teks di atas.'))">Salin tautan aktivasi</button>
</section>
<?php endif; ?>

<?php foreach ($apps as $a): ?>
<section class="panel-card table-card">
<div class="table-heading">
<div><span class="kicker">STATUS: <?=e(strtoupper($a['status']))?></span><h2><?=e($a['applicant_name'])?></h2><p><?=e($a['email'])?> · <?=e($a['phone'])?></p></div>
<span class="soft-tag"><?=e($a['planned_move_in'] ?: 'Tanggal fleksibel')?></span>
</div>
<p><?=e($a['message'] ?? 'Tidak ada pesan tambahan.')?></p>
<?php if (in_array($a['status'], ['new','contacted'], true)): ?>
<form method="post" class="panel-form">
<input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
<input type="hidden" name="id" value="<?=$a['id']?>">
<label>Pilih kamar kosong
<select name="room_id" required>
<option value="">Pilih kamar</option>
<?php foreach ($rooms as $r): ?>
<option value="<?=$r['id']?>" <?=((int)$a['room_id'] === (int)$r['id']) ? 'selected' : ''?>><?=e($r['room_number'])?> — Rp <?=number_format((float)$r['monthly_price'],0,',','.')?>/bulan</option>
<?php endforeach; ?>
</select>
</label>
<label>Tanggal mulai sewa<input type="date" name="start_date" required value="<?=e($a['planned_move_in'] ?: date('Y-m-d'))?>"></label>
<button class="button submit" type="submit" name="action" value="activate" <?=empty($rooms) ? 'disabled' : ''?>>Setujui & buat akun penyewa</button>
</form>
<form method="post" style="margin-top:12px">
<input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
<input type="hidden" name="id" value="<?=$a['id']?>">
<button class="side-logout" name="action" value="status" type="submit" onclick="this.form.insertAdjacentHTML('beforeend','<input type=hidden name=status value=contacted>')">Tandai sudah dihubungi</button>
<button class="side-logout" name="action" value="status" type="submit" onclick="this.form.insertAdjacentHTML('beforeend','<input type=hidden name=status value=rejected>')">Tolak</button>
</form>
<?php endif; ?>
</section>
<?php endforeach; ?>
</main>
</body>
</html>
