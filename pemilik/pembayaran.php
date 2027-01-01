<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role('owner');
$msg='';$err='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verify_csrf($_POST['csrf_token']??null)) {
        $err='Sesi tidak valid.';
    } else {
        $id=(int)($_POST['id']??0);
        $status=$_POST['status']??'';
        if(($_POST['action']??'')==='verify' && in_array($status,['paid','rejected'],true)) {
            $q=$pdo->prepare("UPDATE payments SET payment_status=?,paid_at=CASE WHEN ?='paid' THEN NOW() ELSE NULL END WHERE id=? AND payment_status IN ('pending','unpaid','rejected')");
            $q->execute([$status,$status,$id]);
            $changed=$q->rowCount();
            $msg=$changed?'Status pembayaran diperbarui.':'Tagihan tidak ditemukan atau statusnya sudah berubah.';
            if($changed){
                $tenantQ=$pdo->prepare('SELECT r.tenant_id,p.amount,rm.room_number FROM payments p JOIN rentals r ON r.id=p.rental_id JOIN rooms rm ON rm.id=r.room_id WHERE p.id=?');
                $tenantQ->execute([$id]);$tenant=$tenantQ->fetch(PDO::FETCH_ASSOC);
                if($tenant){
                    $title=$status==='paid'?'Pembayaran berhasil diverifikasi':'Pembayaran perlu diperbaiki';
                    $body=$status==='paid'
                        ? 'Pembayaran tagihan kamar '.$tenant['room_number'].' sebesar Rp '.number_format((float)$tenant['amount'],0,',','.').' telah dinyatakan lunas.'
                        : 'Pembayaran untuk kamar '.$tenant['room_number'].' ditolak. Silakan periksa kembali metode atau bukti pembayaran dan kirim ulang.';
                    create_notification($pdo,(int)$tenant['tenant_id'],$title,$body,'penyewa/pembayaran.php');
                }
            }
        }
    }
}
$rows=$pdo->query("SELECT p.*,u.name tenant_name,rm.room_number FROM payments p JOIN rentals r ON r.id=p.rental_id JOIN users u ON u.id=r.tenant_id JOIN rooms rm ON rm.id=r.room_id ORDER BY p.billing_month DESC,u.name")->fetchAll();
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Pembayaran — KostKu</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/panel.css"></head><body class="panel-page"><main class="tenant-wrap">
<header class="dash-top"><div><span class="kicker">KEUANGAN KOST</span><h1>Tagihan & <em>pembayaran.</em></h1><p>Tagihan sewa diterbitkan otomatis setiap 6 bulan (2 kali setahun).</p></div><a class="side-logout" href="index.php">← Dashboard</a></header>
<?php if($msg):?><div class="alert success"><?=e($msg)?></div><?php endif;?><?php if($err):?><div class="alert error"><?=e($err)?></div><?php endif;?>
<section class="panel-card"><h2>Siklus tagihan</h2><p class="empty-note">Setiap tagihan mencakup 6 bulan. Nominal dihitung dari harga sewa bulanan × 6. Penyewa dapat membayar tunai atau transfer bank dan mengunggah bukti transfer.</p><p class="empty-note">Atur rekening tujuan transfer melalui menu Pengaturan rekening.</p></section>
<section class="panel-card table-card"><div class="table-scroll"><table><thead><tr><th>Penyewa</th><th>Kamar</th><th>Periode sewa</th><th>Nominal</th><th>Metode</th><th>Bukti</th><th>Status / aksi</th></tr></thead><tbody>
<?php foreach($rows as $p):?><tr><td><?=e($p['tenant_name'])?></td><td><?=e($p['room_number'])?></td><td><?=e(date('d M Y',strtotime($p['billing_month'])))?> – <?=e(date('d M Y',strtotime($p['billing_end']?:$p['billing_month'])))?></td><td>Rp <?=number_format((float)$p['amount'],0,',','.')?></td><td><?=e($p['payment_method']==='bank_transfer'?'Transfer':'Tunai')?></td><td><?php if($p['proof_image']):?><a class="side-logout" href="../<?=e($p['proof_image'])?>" target="_blank" rel="noopener">Lihat bukti ↗</a><?php else:?>—<?php endif;?></td><td><?=e($p['payment_status'])?><?php if(in_array($p['payment_status'],['pending','unpaid','rejected'],true)):?><form method="post" style="display:flex;gap:5px;margin-top:7px"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="verify"><input type="hidden" name="id" value="<?=$p['id']?>"><button class="side-logout" name="status" value="paid">Lunas</button><button class="side-logout" name="status" value="rejected">Tolak</button></form><?php endif;?></td></tr><?php endforeach;?>
</tbody></table></div><?php if(!$rows):?><p class="empty-note">Belum ada tagihan.</p><?php endif;?></section></main></body></html>