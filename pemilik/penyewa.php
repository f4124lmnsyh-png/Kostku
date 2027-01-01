<?php
require_once __DIR__.'/../includes/bootstrap.php';
require_role('owner');

$msg=''; $err='';
function tenantDate(?string $value): string {
    return $value ? date('d M Y', strtotime($value)) : '—';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $err='Sesi tidak valid. Muat ulang halaman.';
    } else {
        $action=(string)($_POST['action'] ?? '');
        $tenantId=(int)($_POST['tenant_id'] ?? 0);

        if ($action==='save_profile') {
            $name=trim((string)($_POST['name'] ?? ''));
            $email=trim((string)($_POST['email'] ?? ''));
            $phone=trim((string)($_POST['phone'] ?? ''));
            if ($tenantId<1 || $name==='' || mb_strlen($name)>120 || !filter_var($email,FILTER_VALIDATE_EMAIL) || mb_strlen($email)>160 || $phone==='' || mb_strlen($phone)>25) {
                $err='Periksa kembali nama, email, dan nomor telepon penyewa.';
            } else {
                try {
                    $q=$pdo->prepare("UPDATE users SET name=?,email=?,phone=? WHERE id=? AND role='tenant'");
                    $q->execute([$name,$email,$phone,$tenantId]);
                    $msg=$q->rowCount() ? 'Data penyewa berhasil diperbarui.' : 'Tidak ada perubahan pada data penyewa.';
                } catch (PDOException $e) {
                    $err='Email tersebut sudah digunakan akun lain atau data tidak dapat disimpan.';
                }
            }
        } elseif ($action==='account_status') {
            $status=(string)($_POST['status'] ?? '');
            if ($tenantId<1 || !in_array($status,['active','inactive'],true)) {
                $err='Permintaan status akun tidak valid.';
            } else {
                $q=$pdo->prepare("UPDATE users SET status=? WHERE id=? AND role='tenant'");
                $q->execute([$status,$tenantId]);
                $msg='Status akun penyewa diperbarui.';
            }
        } elseif ($action==='contract_dates') {
            $rentalId=(int)($_POST['rental_id'] ?? 0);
            $startDate=(string)($_POST['start_date'] ?? '');
            $endDate=trim((string)($_POST['end_date'] ?? ''));
            $startObj=DateTimeImmutable::createFromFormat('!Y-m-d',$startDate);
            $endObj=$endDate!=='' ? DateTimeImmutable::createFromFormat('!Y-m-d',$endDate) : null;
            if ($rentalId<1 || !$startObj || $startObj->format('Y-m-d')!==$startDate || ($endDate!=='' && (!$endObj || $endObj->format('Y-m-d')!==$endDate || $endObj<$startObj))) {
                $err='Tanggal kontrak tidak valid. Tanggal akhir harus sama atau setelah tanggal mulai.';
            } else {
                try {
                    $q=$pdo->prepare("UPDATE rentals SET start_date=?,end_date=? WHERE id=? AND tenant_id=? AND status='active'");
                    $q->execute([$startDate,$endDate!==''?$endDate:null,$rentalId,$tenantId]);
                    $msg=$q->rowCount() ? 'Tanggal kontrak berhasil diperbarui.' : 'Tidak ada perubahan atau kontrak aktif tidak ditemukan.';
                } catch (PDOException $e) {
                    $err='Tanggal kontrak gagal diperbarui.';
                }
            }
        } elseif ($action==='end_rental') {
            $rentalId=(int)($_POST['rental_id'] ?? 0);
            if ($rentalId<1) {
                $err='Data kontrak tidak valid.';
            } else {
                try {
                    $pdo->beginTransaction();
                    $q=$pdo->prepare("SELECT id,tenant_id,room_id FROM rentals WHERE id=? AND tenant_id=? AND status='active' FOR UPDATE");
                    $q->execute([$rentalId,$tenantId]);
                    $rental=$q->fetch(PDO::FETCH_ASSOC);
                    if (!$rental) {
                        throw new RuntimeException('Kontrak aktif tidak ditemukan atau sudah berakhir.');
                    }
                    $q=$pdo->prepare("UPDATE rentals SET status='ended',end_date=CURDATE() WHERE id=? AND status='active'");
                    $q->execute([$rentalId]);
                    $q=$pdo->prepare("UPDATE rooms SET status='available' WHERE id=? AND status='occupied'");
                    $q->execute([(int)$rental['room_id']]);
                    $pdo->commit();
                    $msg='Masa sewa diakhiri. Kamar ditandai tersedia dan riwayat tagihan tetap tersimpan.';
                } catch (Throwable $e) {
                    if ($pdo->inTransaction()) $pdo->rollBack();
                    $err=$e instanceof RuntimeException ? $e->getMessage() : 'Kontrak belum dapat diakhiri. Silakan periksa kembali.';
                }
            }
        }
    }
}

$filter=(string)($_GET['status'] ?? 'active');
if (!in_array($filter,['active','ended','all'],true)) $filter='active';
$search=trim((string)($_GET['q'] ?? ''));
$where=[];
$params=[];
if ($filter==='active') $where[]="r.status='active'";
elseif ($filter==='ended') $where[]="r.status='ended'";
if ($search!=='') {
    $where[]="(u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR rm.room_number LIKE ?)";
    $like='%'.$search.'%';
    array_push($params,$like,$like,$like,$like);
}
$sql="SELECT r.id AS rental_id,r.start_date,r.end_date,r.monthly_price,r.status AS rental_status,
             u.id AS tenant_id,u.name,u.email,u.phone,u.status AS account_status,
             rm.room_number,rm.floor_label
      FROM rentals r
      JOIN users u ON u.id=r.tenant_id
      JOIN rooms rm ON rm.id=r.room_id";
if ($where) $sql.=' WHERE '.implode(' AND ',$where);
$sql.=" ORDER BY CASE WHEN r.status='active' THEN 0 ELSE 1 END,r.start_date DESC,u.name";
$q=$pdo->prepare($sql); $q->execute($params); $tenants=$q->fetchAll(PDO::FETCH_ASSOC);

$edit=null;
if (isset($_GET['edit'])) {
    $q=$pdo->prepare("SELECT id,name,email,phone,status FROM users WHERE id=? AND role='tenant'");
    $q->execute([(int)$_GET['edit']]); $edit=$q->fetch(PDO::FETCH_ASSOC) ?: null;
}
$countActive=(int)$pdo->query("SELECT COUNT(*) FROM rentals WHERE status='active'")->fetchColumn();
$countEnded=(int)$pdo->query("SELECT COUNT(*) FROM rentals WHERE status='ended'")->fetchColumn();
function tenantRupiah($amount): string { return 'Rp '.number_format((float)$amount,0,',','.'); }
?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Manajemen Penyewa — KostKu</title>
<link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/panel.css">
</head>
<body class="panel-page">
<main class="tenant-wrap">
<header class="dash-top">
 <div><span class="kicker">MANAJEMEN PENGHUNI</span><h1>Data <em>penyewa.</em></h1><p>Lihat informasi penghuni, masa sewa, dan kelola status akun maupun kontrak.</p></div>
 <a class="side-logout" href="index.php">← Dashboard</a>
</header>
<?php if($msg):?><div class="alert success"><?=e($msg)?></div><?php endif;?>
<?php if($err):?><div class="alert error"><?=e($err)?></div><?php endif;?>

<section class="stat-grid" style="grid-template-columns:repeat(2,minmax(0,1fr))">
 <article class="stat-card"><span>Kontrak aktif</span><strong><?=number_format($countActive)?></strong><small>Penyewa yang masih menghuni kost</small></article>
 <article class="stat-card"><span>Riwayat kontrak</span><strong><?=number_format($countEnded)?></strong><small>Kontrak yang telah berakhir</small></article>
</section>

<?php if($edit):?>
<section class="panel-card" id="edit">
 <div class="table-heading"><div><span class="kicker">PERBARUI INFORMASI</span><h2>Edit data penyewa</h2></div><a class="side-logout" href="penyewa.php">Tutup</a></div>
 <form method="post" class="panel-form">
  <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>">
  <input type="hidden" name="action" value="save_profile">
  <input type="hidden" name="tenant_id" value="<?=$edit['id']?>">
  <label>Nama lengkap<input name="name" maxlength="120" required value="<?=e($edit['name'])?>"></label>
  <label>Email<input type="email" name="email" maxlength="160" required value="<?=e($edit['email'])?>"></label>
  <label>Nomor telepon<input name="phone" maxlength="25" required value="<?=e($edit['phone'])?>"></label>
  <button class="button submit" type="submit">Simpan perubahan</button>
 </form>
</section>
<?php elseif(isset($_GET['edit'])):?>
<div class="alert error">Data penyewa tidak ditemukan.</div>
<?php endif;?>

<section class="panel-card table-card">
 <div class="table-heading"><div><span class="kicker">DAFTAR PENGHUNI</span><h2>Informasi penyewa</h2></div><span class="soft-tag"><?=count($tenants)?> data</span></div>
 <form method="get" class="panel-form" style="grid-template-columns:minmax(0,1fr) auto auto;align-items:end;margin:0 0 20px">
  <label>Cari nama, email, telepon, atau kamar<input name="q" value="<?=e($search)?>" placeholder="Ketik kata kunci..."></label>
  <label>Status kontrak<select name="status"><option value="active" <?=$filter==='active'?'selected':''?>>Aktif</option><option value="ended" <?=$filter==='ended'?'selected':''?>>Berakhir</option><option value="all" <?=$filter==='all'?'selected':''?>>Semua</option></select></label>
  <button class="side-logout" type="submit">Terapkan</button>
 </form>
 <div class="table-scroll">
 <table><thead><tr><th>Penyewa</th><th>Kamar</th><th>Masa sewa</th><th>Harga/bulan</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
 <?php foreach($tenants as $t):?>
 <tr>
  <td><strong><?=e($t['name'])?></strong><small><?=e($t['email'])?></small><small><?=e($t['phone'])?></small></td>
  <td><?=e($t['room_number'])?><small><?=e($t['floor_label']??'')?></small></td>
  <td><?=tenantDate($t['start_date'])?><small>Sampai: <?=tenantDate($t['end_date'])?></small></td>
  <td><?=tenantRupiah($t['monthly_price'])?></td>
  <td><span class="status-tag"><?=e($t['rental_status']==='active'?'Kontrak aktif':'Berakhir')?></span><small>Akun: <?=e($t['account_status']==='active'?'Aktif':'Nonaktif')?></small></td>
  <td>
   <a class="side-logout" href="?status=<?=e($filter)?>&amp;q=<?=rawurlencode($search)?>&amp;edit=<?=$t['tenant_id']?>">Edit data</a>
   <form method="post" style="display:inline-flex;margin:5px 0" onsubmit="return confirm('Ubah status akun penyewa ini?')">
    <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="account_status"><input type="hidden" name="tenant_id" value="<?=$t['tenant_id']?>">
    <input type="hidden" name="status" value="<?=$t['account_status']==='active'?'inactive':'active'?>">
    <button class="side-logout" type="submit"><?=$t['account_status']==='active'?'Nonaktifkan akun':'Aktifkan akun'?></button>
   </form>
   <?php if($t['rental_status']==='active'):?>
   <details style="margin-top:8px;min-width:190px"><summary style="cursor:pointer;color:#c4b5fd;font-size:11px">Atur masa kontrak</summary>
    <form method="post" class="panel-form" style="gap:8px;margin:8px 0">
     <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="contract_dates"><input type="hidden" name="tenant_id" value="<?=$t['tenant_id']?>"><input type="hidden" name="rental_id" value="<?=$t['rental_id']?>">
     <label style="font-size:11px">Tanggal mulai<input type="date" name="start_date" required value="<?=e($t['start_date'])?>"></label>
     <label style="font-size:11px">Tanggal akhir (kosong = tanpa batas)<input type="date" name="end_date" value="<?=e($t['end_date']??'')?>"></label>
     <button class="side-logout" type="submit">Simpan masa kontrak</button>
    </form>
   </details>
   <form method="post" style="display:inline-flex;margin:5px 0" onsubmit="return confirm('Akhiri kontrak penyewa ini? Kamar akan menjadi tersedia.')">
    <input type="hidden" name="csrf_token" value="<?=e(csrf_token())?>"><input type="hidden" name="action" value="end_rental"><input type="hidden" name="tenant_id" value="<?=$t['tenant_id']?>"><input type="hidden" name="rental_id" value="<?=$t['rental_id']?>">
    <button class="side-logout" type="submit">Akhiri sewa</button>
   </form>
   <?php endif;?>
  </td>
 </tr>
 <?php endforeach;?>
 </tbody></table>
 </div>
 <?php if(!$tenants):?><p class="empty-note">Belum ada data penyewa untuk filter ini.</p><?php endif;?>
 <p class="empty-note">Perubahan tanggal kontrak tidak menghapus riwayat pembayaran. Kosongkan tanggal akhir jika masa sewa belum ditentukan. Mengakhiri kontrak secara langsung akan menandai kamar tersedia.</p>
</section>
</main>
</body></html>
