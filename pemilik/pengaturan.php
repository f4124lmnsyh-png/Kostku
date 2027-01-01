<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role('owner');
$msg='';$err='';
$keys=['bank_name','bank_account_number','bank_account_holder','contact_phone'];
$values=[];
foreach($keys as $key){$q=$pdo->prepare('SELECT setting_value FROM settings WHERE setting_key=?');$q->execute([$key]);$values[$key]=(string)($q->fetchColumn()?:'');}
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verify_csrf($_POST['csrf_token']??null)){$err='Sesi tidak valid. Muat ulang halaman.';}
    else{
        $values['bank_name']=trim((string)($_POST['bank_name']??''));
        $values['bank_account_number']=trim((string)($_POST['bank_account_number']??''));
        $values['bank_account_holder']=trim((string)($_POST['bank_account_holder']??''));
        $values['contact_phone']=trim((string)($_POST['contact_phone']??''));
        if(strlen($values['bank_name'])>100||strlen($values['bank_account_number'])>50||strlen($values['bank_account_holder'])>120||strlen($values['contact_phone'])>25){$err='Ada isian yang melebihi batas karakter.';}
        else{
            $save=$pdo->prepare('INSERT INTO settings(setting_key,setting_value) VALUES(?,?) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value)');
            foreach($keys as $key){$save->execute([$key,$values[$key]]);}
            $msg='Pengaturan rekening dan kontak berhasil disimpan.';
        }
    }
}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Pengaturan Kost — KostKu</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/panel.css"></head><body class="panel-page"><main class="tenant-wrap">
<header class="dash-top"><div><span class="kicker">PREFERENSI KOST</span><h1>Pengaturan <em>rekening.</em></h1><p>Atur informasi tujuan transfer yang akan dilihat penyewa.</p></div><a class="side-logout" href="index.php">← Dashboard</a></header>
<?php if($msg):?><div class="alert success"><?=e($msg)?></div><?php endif;?><?php if($err):?><div class="alert error"><?=e($err)?></div><?php endif;?>
<section class="panel-card"><span class="kicker">INFORMASI PEMBAYARAN</span><h2>Rekening bank</h2><form method="post" class="panel-form"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><label>Nama bank<input name="bank_name" maxlength="100" value="<?=e($values['bank_name'])?>" placeholder="Contoh: BCA, BRI, Mandiri"></label><label>Nomor rekening<input name="bank_account_number" maxlength="50" value="<?=e($values['bank_account_number'])?>" placeholder="Masukkan nomor rekening"></label><label>Nama pemilik rekening<input name="bank_account_holder" maxlength="120" value="<?=e($values['bank_account_holder'])?>" placeholder="Nama sesuai rekening"></label><label>Nomor WhatsApp / kontak kost<input name="contact_phone" maxlength="25" value="<?=e($values['contact_phone'])?>" placeholder="08xxxxxxxxxx"></label><button class="button submit">Simpan pengaturan</button></form></section>
</main></body></html>