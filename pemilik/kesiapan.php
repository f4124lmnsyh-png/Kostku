<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('owner');

$checks = [];
$add = static function(string $title, bool $ok, string $detail, string $level = 'warning') use (&$checks): void {
    $checks[] = ['title' => $title, 'ok' => $ok, 'detail' => $detail, 'level' => $level];
};
$required = [
    'users' => ['id','name','email','phone','password_hash','role','status'],
    'rooms' => ['id','room_number','monthly_price','status'],
    'rental_applications' => ['id','applicant_name','email','phone','room_id','status'],
    'rentals' => ['id','tenant_id','room_id','start_date','end_date','monthly_price','status'],
    'payments' => ['id','rental_id','billing_month','billing_end','amount','payment_method','payment_status'],
    'notifications' => ['id','user_id','title','message','is_read'],
    'settings' => ['setting_key','setting_value'],
];
try {
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    $schemaOk = true; $missing = [];
    $columnQuery = $pdo->prepare('SELECT COLUMN_NAME FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=?');
    foreach ($required as $table => $columns) {
        if (!in_array($table, $tables, true)) { $schemaOk = false; $missing[] = $table . ' (tabel)'; continue; }
        $columnQuery->execute([$table]);
        $actual = $columnQuery->fetchAll(PDO::FETCH_COLUMN);
        foreach ($columns as $column) if (!in_array($column, $actual, true)) { $schemaOk = false; $missing[] = $table . '.' . $column; }
    }
    $add('Struktur database', $schemaOk, $schemaOk ? 'Tabel dan kolom inti KostKu tersedia.' : 'Belum tersedia: ' . implode(', ', $missing), $schemaOk ? 'success' : 'danger');
} catch (Throwable $e) {
    $add('Struktur database', false, 'Struktur database tidak dapat diperiksa. Periksa koneksi dan hak akses database.', 'danger');
}
try {
    $owners = (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role='owner' AND status='active'")->fetchColumn();
    $add('Akun pemilik aktif', $owners > 0, $owners > 0 ? $owners . ' akun pemilik aktif terdaftar.' : 'Belum ada akun pemilik aktif.', $owners > 0 ? 'success' : 'danger');
} catch (Throwable $e) { $add('Akun pemilik aktif', false, 'Tidak dapat membaca data akun.', 'danger'); }
try {
    $duplicates = (int)$pdo->query("SELECT COUNT(*) FROM (SELECT room_id FROM rentals WHERE status='active' GROUP BY room_id HAVING COUNT(*) > 1) x")->fetchColumn();
    $add('Kontrak aktif per kamar', $duplicates === 0, $duplicates === 0 ? 'Tidak ditemukan kamar dengan lebih dari satu kontrak aktif.' : $duplicates . ' kamar memiliki lebih dari satu kontrak aktif.', $duplicates === 0 ? 'success' : 'danger');
    $occupiedMismatch = (int)$pdo->query("SELECT COUNT(*) FROM rooms rm WHERE rm.status='occupied' AND NOT EXISTS (SELECT 1 FROM rentals r WHERE r.room_id=rm.id AND r.status='active')")->fetchColumn();
    $activeMismatch = (int)$pdo->query("SELECT COUNT(*) FROM rooms rm WHERE rm.status='available' AND EXISTS (SELECT 1 FROM rentals r WHERE r.room_id=rm.id AND r.status='active')")->fetchColumn();
    $consistent = ($occupiedMismatch + $activeMismatch) === 0;
    $add('Status kamar dan kontrak', $consistent, $consistent ? 'Status kamar selaras dengan keberadaan kontrak aktif.' : 'Perlu ditinjau: ' . $occupiedMismatch . ' kamar berstatus terisi tanpa kontrak aktif dan ' . $activeMismatch . ' kamar tersedia dengan kontrak aktif.', $consistent ? 'success' : 'warning');
} catch (Throwable $e) { $add('Konsistensi kamar dan kontrak', false, 'Data kontrak tidak dapat diperiksa.', 'danger'); }
try {
    $missingEnd = (int)$pdo->query("SELECT COUNT(*) FROM payments WHERE billing_end IS NULL")->fetchColumn();
    $add('Periode tagihan enam bulanan', $missingEnd === 0, $missingEnd === 0 ? 'Semua tagihan memiliki tanggal akhir periode.' : $missingEnd . ' tagihan belum memiliki tanggal akhir periode; tinjau data lama atau jalankan migrasi billing_end.', $missingEnd === 0 ? 'success' : 'warning');
    $badAmounts = (int)$pdo->query("SELECT COUNT(*) FROM payments p JOIN rentals r ON r.id=p.rental_id WHERE ABS(p.amount-(r.monthly_price*6)) > 0.01")->fetchColumn();
    $add('Nominal tagihan', $badAmounts === 0, $badAmounts === 0 ? 'Nominal seluruh tagihan sesuai harga bulanan × 6.' : $badAmounts . ' tagihan berbeda dari harga bulanan saat ini × 6. Periksa riwayat perubahan harga dan tagihan.', $badAmounts === 0 ? 'success' : 'warning');
} catch (Throwable $e) { $add('Data tagihan', false, 'Data tagihan tidak dapat diperiksa.', 'danger'); }
$uploadDir = __DIR__ . '/../uploads/payment-proofs';
$uploadReady = is_dir($uploadDir) && is_writable($uploadDir);
$add('Folder bukti pembayaran', $uploadReady, $uploadReady ? 'Folder tersedia dan dapat ditulisi oleh PHP.' : 'Folder belum tersedia atau tidak dapat ditulisi. Periksa izin folder uploads/payment-proofs.', $uploadReady ? 'success' : 'warning');
$backupDir = getenv('KOSTKU_BACKUP_DIR') ?: dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'kostku-backups';
$backupReady = is_dir($backupDir) ? is_writable($backupDir) : is_writable(dirname($backupDir));
$add('Lokasi backup database', $backupReady, $backupReady ? 'Lokasi backup tersedia atau dapat dibuat oleh PHP: ' . $backupDir : 'Lokasi backup tidak dapat ditulisi atau dibuat. Periksa KOSTKU_BACKUP_DIR dan izin folder.', $backupReady ? 'success' : 'warning');
$passed = count(array_filter($checks, static fn($c) => $c['ok']));
$total = count($checks);
?>
<!doctype html><html lang="id"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Kesiapan Sistem — KostKu</title>
<link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/panel.css">
<style>
.readiness-list{display:grid;gap:12px;margin-top:18px}.readiness-item{display:grid;grid-template-columns:32px minmax(0,1fr);gap:12px;align-items:start;padding:16px;border:1px solid var(--panel-line);border-radius:14px;background:#ffffff05}.readiness-icon{width:30px;height:30px;display:grid;place-items:center;border-radius:10px;font-weight:800}.readiness-icon.success{background:#10b98120;color:#6ee7b7}.readiness-icon.warning{background:#f59e0b20;color:#fbbf24}.readiness-icon.danger{background:#ef444420;color:#fca5a5}.readiness-item h3{margin:1px 0 5px;font-size:14px}.readiness-item p{margin:0;color:var(--panel-muted);font-size:12px;line-height:1.7;overflow-wrap:anywhere}.readiness-score{display:flex;align-items:center;justify-content:space-between;gap:15px;flex-wrap:wrap}.readiness-score strong{font:800 32px Manrope,sans-serif;color:var(--panel-cyan)}
</style></head><body class="panel-page"><main class="tenant-wrap">
<header class="dash-top"><div><span class="kicker">PEMERIKSAAN INTERNAL</span><h1>Kesiapan <em>sistem.</em></h1><p>Pemeriksaan baca-saja untuk membantu pemilik meninjau kondisi instalasi KostKu.</p></div><a class="side-logout" href="index.php">← Dashboard</a></header>
<section class="panel-card"><div class="readiness-score"><div><span class="kicker">HASIL PEMERIKSAAN</span><h2 style="margin:7px 0">Pemeriksaan otomatis</h2><p class="empty-note">Pemeriksaan ini tidak mengubah data atau menjalankan tagihan.</p></div><strong><?= $passed ?>/<?= $total ?></strong></div>
<div class="readiness-list"><?php foreach ($checks as $check): ?><article class="readiness-item"><span class="readiness-icon <?=e($check['ok'] ? 'success' : $check['level'])?>"><?= $check['ok'] ? '✓' : '!' ?></span><div><h3><?=e($check['title'])?></h3><p><?=e($check['detail'])?></p></div></article><?php endforeach; ?></div></section>
<section class="panel-card" style="margin-top:16px"><span class="kicker">PEMERIKSAAN MANUAL</span><h2>Hal yang perlu dikonfirmasi</h2><ul class="empty-note">
<li>Jalankan Apache dan MySQL melalui XAMPP, lalu buka halaman publik dan login pemilik/penyewa.</li>
<li>Pastikan tugas Windows Task Scheduler menjalankan scripts/generate-bills.php setiap hari.</li>
<li>Simulasikan pengajuan sewa, persetujuan pemilik, tagihan enam bulanan, pembayaran tunai/transfer, dan verifikasi.</li>
<li>Buat backup, unduh file, lalu uji pemulihan hanya pada database uji setelah backup aman tersedia.</li>
<li>Uji tampilan pada ponsel dan desktop, termasuk navigasi, tabel, dan formulir.</li></ul>
<p class="footnote">Status di halaman ini berasal dari database dan izin folder saat halaman dibuka. Halaman ini tidak dapat memastikan Apache, jadwal Windows, atau perilaku browser berjalan dengan benar.</p>
<a class="button" href="../README.md" target="_blank" rel="noopener">Buka panduan proyek ↗</a></section></main></body></html>