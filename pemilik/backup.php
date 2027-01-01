<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_once __DIR__.'/../includes/backup.php';
require_role('owner');
$message='';$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!verify_csrf($_POST['csrf_token']??null))$error='Sesi tidak valid. Muat ulang halaman.';
 elseif(($_POST['action']??'')==='create'){
  try{$b=create_kostku_backup($pdo);$message='Backup berhasil dibuat: '.$b['name'];}
  catch(Throwable $e){error_log('[KostKu backup] '.$e->getMessage());$error='Backup gagal dibuat. Periksa izin folder penyimpanan.';}
 }elseif(($_POST['action']??'')==='restore'){
  if(($_POST['confirmation']??'')!=='PULIHKAN')$error='Ketik PULIHKAN sebagai konfirmasi.';
  elseif(!isset($_FILES['backup_file'])||$_FILES['backup_file']['error']!==UPLOAD_ERR_OK)$error='Pilih file backup SQL yang valid.';
  elseif($_FILES['backup_file']['size']>20*1024*1024)$error='Ukuran file maksimal 20 MB.';
  elseif(strtolower(pathinfo($_FILES['backup_file']['name'],PATHINFO_EXTENSION))!=='sql')$error='File harus berekstensi .sql.';
  else{try{$before=create_kostku_backup($pdo);restore_kostku_backup($pdo,$_FILES['backup_file']['tmp_name']);$message='Pemulihan selesai. Backup sebelum pemulihan: '.$before['name'];}
   catch(Throwable $e){error_log('[KostKu restore] '.$e->getMessage());$error='Pemulihan gagal. Simpan file backup dan periksa kondisi database sebelum mencoba kembali.';}}
 }
}
$dir=kostku_backup_dir();$files=[];
if(is_dir($dir))foreach(glob($dir.DIRECTORY_SEPARATOR.'kostku-*.sql')?:[] as $f)$files[]=['name'=>basename($f),'size'=>filesize($f),'date'=>filemtime($f)];
usort($files,fn($a,$b)=>$b['date']<=>$a['date']);
if(isset($_GET['download'])){
 $name=(string)$_GET['download'];
 if(!preg_match('/^kostku-[0-9]{8}-[0-9]{6}-[a-f0-9]{6}\.sql$/',$name)){http_response_code(404);exit('File tidak ditemukan.');}
 $f=$dir.DIRECTORY_SEPARATOR.$name;if(!is_file($f)){http_response_code(404);exit('File tidak ditemukan.');}
 header('Content-Type: application/sql');header('Content-Disposition: attachment; filename="'.$name.'"');header('Content-Length: '.filesize($f));readfile($f);exit;
}
function backup_size(int $n):string{return $n>=1048576?number_format($n/1048576,2).' MB':number_format($n/1024,1).' KB';}
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Backup Database — KostKu</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/panel.css"></head><body class="panel-page"><main class="tenant-wrap">
<header class="dash-top"><div><span class="kicker">KEAMANAN DATA</span><h1>Backup <em>database.</em></h1><p>Simpan salinan data KostKu dan pulihkan saat diperlukan.</p></div><a class="side-logout" href="index.php">← Dashboard</a></header>
<?php if($message):?><div class="alert success"><?=e($message)?></div><?php endif;?><?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?>
<section class="panel-card"><span class="kicker">CADANGKAN DATA</span><h2>Buat backup sekarang</h2><p>Backup mencakup struktur tabel dan seluruh data database. File disimpan di luar folder publik website.</p><form method="post"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="create"><button class="button submit" type="submit">＋ Buat backup database</button></form></section>
<section class="panel-card"><span class="kicker">RIWAYAT BACKUP</span><h2>File cadangan tersimpan</h2><?php if(!$files):?><p class="empty-note">Belum ada file backup.</p><?php else:?><div class="table-scroll"><table><thead><tr><th>Nama file</th><th>Tanggal</th><th>Ukuran</th><th>Aksi</th></tr></thead><tbody><?php foreach($files as $f):?><tr><td><?=e($f['name'])?></td><td><?=e(date('d M Y H:i',$f['date']))?></td><td><?=e(backup_size((int)$f['size']))?></td><td><a class="button" href="backup.php?download=<?=rawurlencode($f['name'])?>">Unduh</a></td></tr><?php endforeach;?></tbody></table></div><?php endif;?></section>
<section class="panel-card"><span class="kicker">PEMULIHAN DATA</span><h2>Pulihkan dari backup</h2><p><strong>Peringatan:</strong> pemulihan mengganti tabel dan data dengan isi file backup. Sistem otomatis membuat backup kondisi database sebelum pemulihan.</p><form method="post" enctype="multipart/form-data" class="panel-form"><input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="restore"><label>File backup (.sql)<input type="file" name="backup_file" accept=".sql" required></label><label>Ketik PULIHKAN untuk konfirmasi<input name="confirmation" required autocomplete="off" placeholder="PULIHKAN"></label><button class="button submit" type="submit" onclick="return confirm('Data database saat ini akan diganti. Lanjutkan?')">Pulihkan database</button></form></section>
<p class="footnote">Simpan salinan backup di perangkat atau media penyimpanan aman lain.</p></main></body></html>