<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role('tenant');
$msg='';$err='';

if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verify_csrf($_POST['csrf_token']??null)) {
        $err='Sesi tidak valid.';
    } else {
        $id=(int)($_POST['id']??0);
        $method=$_POST['method']??'';
        if(!in_array($method,['cash','bank_transfer'],true)) {
            $err='Metode pembayaran tidak valid.';
        } else {
            $q=$pdo->prepare("UPDATE payments p JOIN rentals r ON r.id=p.rental_id SET p.payment_method=?,p.payment_status='pending' WHERE p.id=? AND r.tenant_id=? AND p.payment_status IN ('unpaid','rejected')");
            $q->execute([$method,$id,$_SESSION['user_id']]);
            $msg=$q->rowCount()?'Metode pembayaran dikirim. Silakan ikuti instruksi pemilik.':'Tagihan tidak ditemukan atau sedang diproses.';
        }
    }
}
$q=$pdo->prepare("SELECT p.* FROM payments p JOIN rentals r ON r.id=p.rental_id WHERE r.tenant_id=? ORDER BY p.billing_month DESC");
$q->execute([$_SESSION['user_id']]);
$rows=$q->fetchAll();
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Pembayaran Saya — KostKu</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/panel.css"></head><body class="panel-page"><main class="tenant-wrap">
<header class="dash-top"><div><span class="kicker">AREA PENYEWA</span><h1>Pembayaran <em>saya.</em></h1><p>Setiap tagihan mencakup masa sewa selama 6 bulan.</p></div><a class="side-logout" href="index.php">← Dashboard</a></header>
<?php if($msg):?><div class="alert success"><?=e($msg)?></div><?php endif;?><?php if($err):?><div class="alert error"><?=e($err)?></div><?php endif;?>
<?php foreach($rows as $p):?><section class="panel-card table-card"><div class="table-heading"><div><span class="kicker">PERIODE <?=e(date('d M Y',strtotime($p['billing_month'])))?> – <?=e(date('d M Y',strtotime($p['billing_end']?:$p['billing_month'])))?></span><h2>Rp <?=number_format((float)$p['amount'],0,',','.')?></h2><p class="empty-note">Tagihan untuk 6 bulan masa sewa.</p></div><span class="status-tag"><?=e($p['payment_status'])?></span></div>
<?php if(in_array($p['payment_status'],['unpaid','rejected'],true)):?><form method="post" class="panel-form"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="id" value="<?=$p['id']?>"><label>Metode pembayaran<select name="method" required><option value="cash">Tunai — bayar langsung kepada pemilik</option><option value="bank_transfer">Transfer bank — konfirmasi kepada pemilik</option></select></label><button class="button submit">Kirim pilihan pembayaran</button></form><?php else:?><p class="empty-note">Metode: <?=e($p['payment_method']==='bank_transfer'?'Transfer bank':'Tunai')?>. Status: <?=e($p['payment_status'])?>.</p><?php endif;?></section><?php endforeach;?>
<?php if(!$rows):?><section class="panel-card"><p class="empty-note">Belum ada tagihan. Tagihan akan muncul otomatis ketika periode sewa enam bulan dimulai.</p></section><?php endif;?>
</main></body></html>
