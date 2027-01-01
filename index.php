<?php
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/whatsapp.php';

$settings = [];
foreach ($pdo->query('SELECT setting_key, setting_value FROM settings')->fetchAll() as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
$rooms = $pdo->query("SELECT id,room_number,floor_label,monthly_price,description,facilities FROM rooms WHERE status='available' ORDER BY room_number")->fetchAll();
$success = $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = 'Sesi formulir berakhir. Muat ulang halaman dan coba lagi.';
    } else {
        $name = trim((string)($_POST['applicant_name'] ?? ''));
        $email = trim((string)($_POST['email'] ?? ''));
        $phone = trim((string)($_POST['phone'] ?? ''));
        $roomId = filter_var($_POST['room_id'] ?? '', FILTER_VALIDATE_INT);
        $moveIn = trim((string)($_POST['planned_move_in'] ?? ''));
        $message = trim((string)($_POST['message'] ?? ''));
        if ($name === '' || mb_strlen($name)>120 || !filter_var($email,FILTER_VALIDATE_EMAIL) || mb_strlen($email)>160 || $phone==='' || mb_strlen($phone)>25) {
            $error = 'Mohon isi nama, email, dan nomor WhatsApp dengan benar.';
        } elseif ($roomId && !in_array((string)$roomId, array_map('strval',array_column($rooms,'id')), true)) {
            $error = 'Kamar yang dipilih tidak tersedia.';
        } else {
            $dateValue = $moveIn !== '' ? $moveIn : null;
            if ($dateValue !== null) {
                $date = DateTime::createFromFormat('!Y-m-d',$dateValue);
                if (!$date || $date->format('Y-m-d') !== $dateValue) $error = 'Tanggal rencana masuk tidak valid.';
            }
            if ($error === '') {
                $q=$pdo->prepare('INSERT INTO rental_applications(applicant_name,email,phone,room_id,planned_move_in,message) VALUES(?,?,?,?,?,?)');
                $q->execute([$name,$email,$phone,$roomId ?: null,$dateValue,$message ?: null]);
                $ownerPhoneQuery=$pdo->prepare("SELECT setting_value FROM settings WHERE setting_key='contact_phone'");
                $ownerPhoneQuery->execute();
                $ownerPhone=(string)($ownerPhoneQuery->fetchColumn()?:'');
                if($ownerPhone!==''){
                    $roomLabel='Belum dipilih';
                    if($roomId){$roomQuery=$pdo->prepare('SELECT room_number FROM rooms WHERE id=?');$roomQuery->execute([$roomId]);$roomLabel=(string)($roomQuery->fetchColumn()?:$roomLabel);}
                    kostkuWhatsAppSend($pdo,$ownerPhone,'owner_new_application',[$name,$phone,$roomLabel,$dateValue?:'Belum ditentukan'],'new_application');
                }
                $success='Pengajuan berhasil dikirim. Pemilik kost akan menghubungi Anda.';
                $_POST=[];
            }
        }
    }
}
$houseName=$settings['boarding_house_name'] ?? 'KostKu';
$description=$settings['description'] ?? 'Hunian nyaman khusus putri.';
$address=$settings['address'] ?? 'Alamat dapat ditambahkan oleh pemilik.';
?>
<!doctype html><html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="description" content="<?=e($description)?>"><meta name="theme-color" content="#10152b">
<title><?=e($houseName)?> — Kost Khusus Putri</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Manrope:wght@500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/style.css"></head><body>
<header class="header"><a class="brand" href="#"><b>K</b><span><?=e($houseName)?><small>YOUR COMFORT SPACE</small></span></a><nav><a href="#tentang">Tentang</a><a href="#kamar">Pilihan Kamar</a><a href="login.php">Login</a><a class="nav-button" href="#ajukan">Ajukan Sewa ↗</a></nav></header>
<main>
<section class="hero"><div class="hero-copy"><span class="eyebrow">✦ HUNIAN NYAMAN KHUSUS PUTRI</span><h1>Temukan tempat<br>pulang yang <em>nyaman.</em></h1><p><?=e($description)?></p><div class="actions"><a class="button" href="#kamar">Jelajahi Kamar ↗</a><a class="quiet-link" href="#tentang">Kenali KostKu ↓</a></div><div class="hero-note"><span>✳</span><div><b>Satu tempat, rasa nyaman.</b><small>Sistem sewa bulanan yang praktis dan transparan.</small></div></div></div>
<div class="hero-art"><div class="art-orbit"></div><div class="art-card"><div class="art-top">● ● ● <span>YOUR SPACE</span></div><div class="room-art"><div class="sun"></div><div class="picture"></div><div class="bed"><i></i></div><div class="plant">♧</div></div><div class="art-caption"><b>Feel at home.</b><span>✳</span></div></div><div class="float-tag">✦ PRIVATE & COMFORTABLE</div></div></section>
<div class="strip"><span>DIRANCANG UNTUK KENYAMANAN</span><b>✳ Khusus Putri</b><b>✳ Sewa Bulanan</b><b>✳ Pembayaran Fleksibel</b></div>
<section class="section" id="tentang"><span class="kicker">01 — TENTANG KOSTKU</span><div class="about"><h2>Bukan sekadar kamar.<br><em>Ini ruang untuk bertumbuh.</em></h2><div><p>KostKu adalah hunian khusus putri yang mengutamakan kenyamanan dan pengelolaan tertata. Temukan informasi kamar, ajukan sewa, dan dapatkan informasi langsung dari pemilik.</p><div class="address">⌖ <span><small>LOKASI HUNIAN</small><?=e($address)?></span></div></div></div></section>
<section class="section rooms" id="kamar"><span class="kicker">02 — PILIHAN KAMAR</span><div class="section-head"><h2>Temukan kamar<br><em>yang cocok untukmu.</em></h2><p>Informasi ketersediaan dan harga sewa bulanan ditampilkan secara transparan.</p></div>
<?php if (!$rooms): ?><div class="empty"><span>✳</span><h3>Informasi kamar segera hadir</h3><p>Silakan hubungi pemilik untuk mengetahui ketersediaan kamar.</p></div><?php else: ?><div class="room-grid"><?php foreach($rooms as $room): ?><article class="room-card"><div class="room-photo"><span class="available">● Tersedia</span><span class="room-no">ROOM <?=e($room['room_number'])?></span><div>⌂</div></div><div class="room-body"><h3>Kamar <?=e($room['room_number'])?></h3><small><?=e($room['floor_label'] ?: 'Hunian')?></small><p><?=e($room['description'] ?: 'Kamar nyaman untuk istirahat dan aktivitas sehari-hari.')?></p><?php if($room['facilities']):?><p class="facilities"><?=e($room['facilities'])?></p><?php endif;?><div class="price"><span><small>MULAI DARI</small><b>Rp <?=number_format((float)$room['monthly_price'],0,',','.')?><small> / bulan</small></b></span><a href="#ajukan">↗</a></div></div></article><?php endforeach;?></div><?php endif;?></section>
<section class="section application" id="ajukan"><div class="application-copy"><span class="kicker">03 — LANGKAH SELANJUTNYA</span><h2>Mulai cerita<br>barumu di <em>KostKu.</em></h2><p>Isi formulir pengajuan. Pemilik akan menghubungi kamu untuk konfirmasi ketersediaan dan proses sewa.</p><div class="step"><b>01</b><span><strong>Kirim pengajuan</strong><small>Lengkapi data dan kamar pilihan.</small></span></div><div class="step"><b>02</b><span><strong>Konfirmasi pemilik</strong><small>Diskusikan jadwal dan detail sewa.</small></span></div><div class="step"><b>03</b><span><strong>Mulai menghuni</strong><small>Selesaikan administrasi dan tempati kamar.</small></span></div></div>
<form class="form" method="post" action="#ajukan"><span class="kicker">FORMULIR PENYEWAAN</span><h3>Ajukan kamar pilihanmu</h3><p>Kolom bertanda * wajib diisi.</p><?php if($success):?><div class="alert success"><?=e($success)?></div><?php endif;?><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?>
<input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
<label>Nama lengkap *<input required maxlength="120" name="applicant_name" placeholder="Nama sesuai identitas" value="<?=e($_POST['applicant_name']??'')?>"></label>
<div class="form-row"><label>Email *<input required type="email" maxlength="160" name="email" placeholder="nama@email.com" value="<?=e($_POST['email']??'')?>"></label><label>Nomor WhatsApp *<input required maxlength="25" name="phone" placeholder="08xxxxxxxxxx" value="<?=e($_POST['phone']??'')?>"></label></div>
<div class="form-row"><label>Pilihan kamar<select name="room_id"><option value="">Belum menentukan</option><?php foreach($rooms as $room):?><option value="<?=$room['id']?>">Kamar <?=e($room['room_number'])?> — Rp <?=number_format((float)$room['monthly_price'],0,',','.')?>/bulan</option><?php endforeach;?></select></label><label>Rencana masuk<input type="date" name="planned_move_in" value="<?=e($_POST['planned_move_in']??'')?>"></label></div>
<label>Pesan tambahan<textarea name="message" rows="3" maxlength="1000" placeholder="Pertanyaan atau kebutuhanmu..."><?=e($_POST['message']??'')?></textarea></label><button class="button submit" type="submit">Kirim Pengajuan ↗</button><small class="privacy">Data hanya digunakan untuk menindaklanjuti pengajuan sewa KostKu.</small></form></section>
</main><footer><a class="brand" href="#"><b>K</b><span><?=e($houseName)?><small>YOUR COMFORT SPACE</small></span></a><span>© <?=date('Y')?> KostKu. Hunian nyaman khusus putri.</span><a href="#">Kembali ke atas ↑</a></footer><script src="assets/js/app.js"></script></body></html>
