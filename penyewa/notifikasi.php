<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role('tenant');
$userId=(int)$_SESSION['user_id'];
$msg='';
if($_SERVER['REQUEST_METHOD']==='POST'){
    if(!verify_csrf($_POST['csrf_token']??null)){
        $msg='Sesi tidak valid. Muat ulang halaman.';
    } else {
        $action=(string)($_POST['action']??'');
        if($action==='read_one'){
            $q=$pdo->prepare('UPDATE notifications SET is_read=1 WHERE id=? AND user_id=?');
            $q->execute([(int)($_POST['id']??0),$userId]);
        } elseif($action==='read_all'){
            $q=$pdo->prepare('UPDATE notifications SET is_read=1 WHERE user_id=? AND is_read=0');
            $q->execute([$userId]);
        }
        header('Location: notifikasi.php'); exit;
    }
}
$q=$pdo->prepare('SELECT * FROM notifications WHERE user_id=? ORDER BY created_at DESC LIMIT 100');
$q->execute([$userId]);$items=$q->fetchAll(PDO::FETCH_ASSOC);
$unread=(int)$pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0')->execute([$userId]);
$countQ=$pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0');$countQ->execute([$userId]);$unread=(int)$countQ->fetchColumn();
$back='index.php';
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Notifikasi — KostKu</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/panel.css"></head><body class="panel-page"><main class="tenant-wrap">
<header class="dash-top"><div><span class="kicker">PUSAT INFORMASI</span><h1>Notifikasi <em>KostKu.</em></h1><p>Informasi tagihan, pembayaran, dan aktivitas akun kamu.</p></div><a class="side-logout" href="<?=$back?>">← Dashboard</a></header>
<div class="table-heading"><span class="soft-tag"><?=$unread?> belum dibaca</span><?php if($unread):?><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="read_all"><button class="side-logout" type="submit">Tandai semua dibaca</button></form><?php endif;?></div>
<?php if($msg):?><div class="alert error"><?=e($msg)?></div><?php endif;?>
<?php foreach($items as $item):?><article class="panel-card table-card" style="margin:12px 0;opacity:<?=$item['is_read']?'0.72':'1'?>"><div class="table-heading"><div><span class="kicker"><?=e(date('d M Y · H:i',strtotime($item['created_at'])))?></span><h2><?=e($item['title'])?></h2></div><?php if(!$item['is_read']):?><span class="status-tag">Baru</span><?php endif;?></div><p class="empty-note"><?=e($item['message'])?></p><div style="display:flex;gap:10px;flex-wrap:wrap"><?php if($item['link']):?><a class="side-logout" href="../<?=e($item['link'])?>">Buka detail ↗</a><?php endif;?><?php if(!$item['is_read']):?><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="read_one"><input type="hidden" name="id" value="<?=$item['id']?>"><button class="side-logout" type="submit">Tandai dibaca</button></form><?php endif;?></div></article><?php endforeach;?>
<?php if(!$items):?><section class="panel-card"><p class="empty-note">Belum ada notifikasi. Informasi baru akan muncul di halaman ini.</p></section><?php endif;?>
</main></body></html>