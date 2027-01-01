<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_once __DIR__.'/../includes/whatsapp.php';
require_role('tenant');
$msg='';$err='';
function kostkuSetting(PDO $pdo,string $key): string {
    $q=$pdo->prepare('SELECT setting_value FROM settings WHERE setting_key=?');
    $q->execute([$key]);
    return (string)($q->fetchColumn()?:'');
}
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verify_csrf($_POST['csrf_token']??null)) {
        $err='Sesi tidak valid.';
    } else {
        $id=(int)($_POST['id']??0);
        $method=$_POST['method']??'';
        if(!in_array($method,['cash','bank_transfer'],true)) {
            $err='Metode pembayaran tidak valid.';
        } else {
            $proofPath=null;
            if($method==='bank_transfer'){
                if(!isset($_FILES['proof'])||$_FILES['proof']['error']!==UPLOAD_ERR_OK){
                    $err='Unggah bukti transfer terlebih dahulu.';
                } elseif($_FILES['proof']['size']>2*1024*1024){
                    $err='Ukuran bukti transfer maksimal 2 MB.';
                } else {
                    $tmp=$_FILES['proof']['tmp_name'];
                    $finfo=new finfo(FILEINFO_MIME_TYPE);
                    $mime=$finfo->file($tmp);
                    $allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
                    $imageInfo=@getimagesize($tmp);
                    if(!isset($allowed[$mime])||$imageInfo===false){
                        $err='Format bukti harus JPG, PNG, atau WEBP yang valid.';
                    } else {
                        $uploadDir=__DIR__.'/../uploads/payment-proofs';
                        if(!is_dir($uploadDir)&&!mkdir($uploadDir,0755,true)&&!is_dir($uploadDir)){
                            $err='Folder upload tidak dapat dibuat.';
                        } else {
                            $filename=bin2hex(random_bytes(20)).'.'.$allowed[$mime];
                            if(!move_uploaded_file($tmp,$uploadDir.'/'.$filename)){
                                $err='Bukti transfer gagal disimpan.';
                            } else {
                                $proofPath='uploads/payment-proofs/'.$filename;
                            }
                        }
                    }
                }
            }
            if($err===''){
                if($method==='bank_transfer'){
                    $q=$pdo->prepare("UPDATE payments p JOIN rentals r ON r.id=p.rental_id SET p.payment_method='bank_transfer',p.proof_image=?,p.payment_status='pending' WHERE p.id=? AND r.tenant_id=? AND p.payment_status IN ('unpaid','rejected')");
                    $q->execute([$proofPath,$id,$_SESSION['user_id']]);
                } else {
                    $q=$pdo->prepare("UPDATE payments p JOIN rentals r ON r.id=p.rental_id SET p.payment_method='cash',p.proof_image=NULL,p.payment_status='pending' WHERE p.id=? AND r.tenant_id=? AND p.payment_status IN ('unpaid','rejected')");
                    $q->execute([$id,$_SESSION['user_id']]);
                }
                if(!$q->rowCount()){
                    if($proofPath!==null){@unlink(__DIR__.'/../'.$proofPath);}
                    $err='Tagihan tidak ditemukan atau sedang diproses.';
                } else {
                    $info=$pdo->prepare('SELECT u.name,u.phone,rm.room_number,p.amount FROM payments p JOIN rentals r ON r.id=p.rental_id JOIN users u ON u.id=r.tenant_id JOIN rooms rm ON rm.id=r.room_id WHERE p.id=? AND u.id=?');
                    $info->execute([$id,$_SESSION['user_id']]);
                    $paymentInfo=$info->fetch();
                    $ownerQ=$pdo->prepare("SELECT setting_value FROM settings WHERE setting_key='contact_phone'");$ownerQ->execute();$ownerPhone=(string)($ownerQ->fetchColumn()?:'');
                    if($ownerPhone!=='' && $paymentInfo){kostkuWhatsAppSend($pdo,$ownerPhone,'owner_new_payment',[$paymentInfo['name'],$paymentInfo['room_number'],number_format((float)$paymentInfo['amount'],0,',','.'),$method==='bank_transfer'?'Transfer bank':'Tunai'],'payment_submitted');}
                    $msg='Konfirmasi pembayaran berhasil dikirim. Pemilik akan memeriksanya.';
                }
            }
        }
    }
}
$q=$pdo->prepare("SELECT p.* FROM payments p JOIN rentals r ON r.id=p.rental_id WHERE r.tenant_id=? ORDER BY p.billing_month DESC");
$q->execute([$_SESSION['user_id']]);
$rows=$q->fetchAll();
$bankName=kostkuSetting($pdo,'bank_name');
$bankNumber=kostkuSetting($pdo,'bank_account_number');
$bankHolder=kostkuSetting($pdo,'bank_account_holder');
$contact=kostkuSetting($pdo,'contact_phone');
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Pembayaran Saya — KostKu</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/panel.css"></head><body class="panel-page"><main class="tenant-wrap">
<header class="dash-top"><div><span class="kicker">AREA PENYEWA</span><h1>Pembayaran <em>saya.</em></h1><p>Setiap tagihan mencakup masa sewa selama 6 bulan.</p></div><a class="side-logout" href="index.php">← Dashboard</a></header>
<?php if($msg):?><div class="alert success"><?=e($msg)?></div><?php endif;?><?php if($err):?><div class="alert error"><?=e($err)?></div><?php endif;?>
<?php foreach($rows as $p):?><section class="panel-card table-card"><div class="table-heading"><div><span class="kicker">PERIODE <?=e(date('d M Y',strtotime($p['billing_month'])))?> – <?=e(date('d M Y',strtotime($p['billing_end']?:$p['billing_month'])))?></span><h2>Rp <?=number_format((float)$p['amount'],0,',','.')?></h2><p class="empty-note">Tagihan untuk 6 bulan masa sewa.</p></div><span class="status-tag"><?=e($p['payment_status'])?></span></div>
<?php if(in_array($p['payment_status'],['unpaid','rejected'],true)):?>
<form method="post" enctype="multipart/form-data" class="panel-form"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="id" value="<?=$p['id']?>"><label>Metode pembayaran<select name="method" required onchange="this.form.querySelector('[data-transfer]').hidden=this.value!=='bank_transfer'"><option value="cash">Tunai — bayar langsung kepada pemilik</option><option value="bank_transfer">Transfer bank</option></select></label>
<div data-transfer hidden class="panel-card" style="padding:16px"><strong>Tujuan transfer</strong><p class="empty-note"><?=e($bankName?:'Rekening belum diatur pemilik')?><br><?=e($bankNumber?:'Nomor rekening belum tersedia')?><br><?=e($bankHolder?:'Nama pemilik rekening belum tersedia')?></p><?php if($contact):?><p class="empty-note">Kontak kost: <?=e($contact)?></p><?php endif;?><label>Unggah bukti transfer (JPG/PNG/WEBP, maks. 2 MB)<input type="file" name="proof" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"></label></div>
<button class="button submit">Kirim konfirmasi pembayaran</button></form>
<?php else:?><p class="empty-note">Metode: <?=e($p['payment_method']==='bank_transfer'?'Transfer bank':'Tunai')?>. Status: <?=e($p['payment_status'])?>.</p><?php if($p['proof_image']):?><a class="side-logout" href="../<?=e($p['proof_image'])?>" target="_blank" rel="noopener">Lihat bukti transfer ↗</a><?php endif;?><?php endif;?></section><?php endforeach;?>
<?php if(!$rows):?><section class="panel-card"><p class="empty-note">Belum ada tagihan. Tagihan akan muncul otomatis ketika periode sewa enam bulan dimulai.</p></section><?php endif;?>
</main></body></html>