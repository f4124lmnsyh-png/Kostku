<?php
require_once __DIR__ . '/../includes/bootstrap.php';
require_role('owner');

$month = (int)($_GET['bulan'] ?? date('n'));
$year = (int)($_GET['tahun'] ?? date('Y'));
if ($month < 0 || $month > 12) $month = (int)date('n');
if ($year < 2020 || $year > 2100) $year = (int)date('Y');

$start = $month ? sprintf('%04d-%02d-01', $year, $month) : sprintf('%04d-01-01', $year);
$end = $month ? date('Y-m-d', strtotime($start . ' +1 month')) : sprintf('%04d-01-01', $year + 1);
$rangeLabel = $month ? date('F Y', strtotime($start)) : (string)$year;
$monthNames = [1=>'Januari',2=>'Februari',3=>'Maret',4=>'April',5=>'Mei',6=>'Juni',7=>'Juli',8=>'Agustus',9=>'September',10=>'Oktober',11=>'November',12=>'Desember'];

$income = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_status='paid' AND paid_at >= ? AND paid_at < ?");
$income->execute([$start . ' 00:00:00', $end . ' 00:00:00']);
$totalIncome = (float)$income->fetchColumn();

$outstanding = $pdo->prepare("SELECT COALESCE(SUM(amount),0) FROM payments WHERE payment_status IN ('unpaid','pending','rejected') AND billing_month >= ? AND billing_month < ?");
$outstanding->execute([$start, $end]);
$totalOutstanding = (float)$outstanding->fetchColumn();

$counts = $pdo->prepare("SELECT
 SUM(CASE WHEN payment_status='paid' AND paid_at >= ? AND paid_at < ? THEN 1 ELSE 0 END) paid_count,
 SUM(CASE WHEN payment_status='pending' AND billing_month >= ? AND billing_month < ? THEN 1 ELSE 0 END) pending_count,
 SUM(CASE WHEN payment_status IN ('unpaid','rejected') AND billing_month >= ? AND billing_month < ? THEN 1 ELSE 0 END) unpaid_count
 FROM payments");
$counts->execute([$start . ' 00:00:00', $end . ' 00:00:00', $start, $end, $start, $end]);
$summaryCounts = $counts->fetch() ?: ['paid_count'=>0,'pending_count'=>0,'unpaid_count'=>0];

$detail = $pdo->prepare("SELECT p.*, u.name AS tenant_name, rm.room_number
 FROM payments p
 JOIN rentals r ON r.id=p.rental_id
 JOIN users u ON u.id=r.tenant_id
 JOIN rooms rm ON rm.id=r.room_id
 WHERE (p.payment_status='paid' AND p.paid_at >= ? AND p.paid_at < ?)
    OR (p.payment_status IN ('unpaid','pending','rejected') AND p.billing_month >= ? AND p.billing_month < ?)
 ORDER BY COALESCE(p.paid_at,p.billing_month) DESC, u.name ASC");
$detail->execute([$start . ' 00:00:00', $end . ' 00:00:00', $start, $end]);
$rows = $detail->fetchAll();
function report_rupiah($value): string { return 'Rp ' . number_format((float)$value, 0, ',', '.'); }
function report_date(?string $value): string { return $value ? date('d/m/Y', strtotime($value)) : '—'; }
?>
<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Laporan Keuangan — KostKu</title><link rel="stylesheet" href="../assets/css/style.css"><link rel="stylesheet" href="../assets/css/panel.css">
<style>
.report-wrap{max-width:1200px;margin:0 auto;padding:32px 22px 60px}.report-head{display:flex;justify-content:space-between;gap:18px;align-items:flex-start;margin-bottom:24px}.report-actions{display:flex;gap:9px;flex-wrap:wrap}.filter-form{display:flex;gap:10px;align-items:end;flex-wrap:wrap}.filter-form label{display:grid;gap:6px;color:var(--muted,#9ba7c4);font-size:13px}.filter-form select{min-width:145px;padding:11px 13px;border:1px solid rgba(160,175,220,.2);border-radius:12px;background:#111a31;color:#fff}.report-stats{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin:22px 0}.report-stat{padding:20px;border:1px solid rgba(160,175,220,.15);border-radius:18px;background:rgba(18,27,49,.8)}.report-stat span{display:block;color:#9ba7c4;font-size:13px}.report-stat strong{display:block;margin-top:10px;font-size:clamp(19px,2.2vw,27px)}.report-stat small{display:block;margin-top:7px;color:#9ba7c4}.report-note{color:#9ba7c4;font-size:13px;line-height:1.6}.print-only{display:none}
@media(max-width:760px){.report-head{display:block}.report-actions{margin-top:16px}.report-stats{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media print{body{background:#fff!important;color:#111!important}.report-wrap{max-width:none;padding:0}.report-head p,.report-note,.report-stat span,.report-stat small{color:#444!important}.report-stat,.panel-card{background:#fff!important;border:1px solid #ddd!important;box-shadow:none!important;break-inside:avoid}.report-stat strong,.panel-card h2,.report-wrap h1,.report-wrap h2{color:#111!important}.report-actions,.filter-panel,.screen-only,.sidebar{display:none!important}.print-only{display:block}.table-scroll{overflow:visible!important}table{width:100%;border-collapse:collapse}th,td{color:#111!important;border-bottom:1px solid #ddd!important;padding:9px 7px!important;font-size:11px}thead{display:table-header-group}tr{break-inside:avoid}.status-tag{color:#111!important;border:1px solid #bbb!important}}
</style></head><body class="panel-page">
<main class="report-wrap">
<header class="report-head"><div><span class="kicker">RINGKASAN KEUANGAN</span><h1>Laporan <em>keuangan.</em></h1><p>Rekap penerimaan dan tagihan KostKu · <?=e($month ? $monthNames[$month] . ' ' . $year : $rangeLabel)?></p></div>
<div class="report-actions"><a class="side-logout" href="index.php">← Dashboard</a><button class="button" type="button" onclick="window.print()">Cetak / Simpan PDF ↗</button></div></header>
<section class="panel-card filter-panel"><form class="filter-form" method="get"><label>Bulan<select name="bulan"><option value="0" <?=$month===0?'selected':''?>>Semua bulan</option><?php foreach($monthNames as $n=>$label):?><option value="<?=$n?>" <?=$month===$n?'selected':''?>><?=e($label)?></option><?php endforeach;?></select></label><label>Tahun<select name="tahun"><?php for($y=(int)date('Y')-3;$y<=(int)date('Y')+1;$y++):?><option value="<?=$y?>" <?=$year===$y?'selected':''?>><?=$y?></option><?php endfor;?></select></label><button class="button" type="submit">Terapkan filter</button></form></section>
<section class="report-stats">
<article class="report-stat"><span>Uang masuk terverifikasi</span><strong><?=report_rupiah($totalIncome)?></strong><small>Berdasarkan tanggal pembayaran</small></article>
<article class="report-stat"><span>Tagihan belum lunas</span><strong><?=report_rupiah($totalOutstanding)?></strong><small>Belum dibayar, menunggu, atau ditolak</small></article>
<article class="report-stat"><span>Pembayaran lunas</span><strong><?=number_format((int)$summaryCounts['paid_count'])?></strong><small>Pembayaran terverifikasi</small></article>
<article class="report-stat"><span>Menunggu verifikasi</span><strong><?=number_format((int)$summaryCounts['pending_count'])?></strong><small>Bukti atau pembayaran menunggu</small></article>
</section>
<p class="report-note">Catatan: pemasukan dihitung dari pembayaran berstatus lunas berdasarkan tanggal uang diterima (paid_at). Tagihan belum lunas dihitung berdasarkan awal periode tagihan (billing_month). Tagihan ditolak tetap masuk daftar belum lunas sampai dibayar dan diverifikasi.</p>
<section class="panel-card table-card"><div class="table-heading"><div><span class="kicker">DETAIL TRANSAKSI</span><h2>Rincian <?=e($rangeLabel)?></h2></div><span class="soft-tag"><?=count($rows)?> transaksi</span></div>
<div class="table-scroll"><table><thead><tr><th>Penyewa</th><th>Kamar</th><th>Periode tagihan</th><th>Tanggal lunas</th><th>Metode</th><th>Nominal</th><th>Status</th></tr></thead><tbody>
<?php foreach($rows as $row):?><tr><td><?=e($row['tenant_name'])?></td><td><?=e($row['room_number'])?></td><td><?=e(report_date($row['billing_month']))?> – <?=e(report_date($row['billing_end']))?></td><td><?=e(report_date($row['paid_at']))?></td><td><?=e($row['payment_method']==='bank_transfer'?'Transfer bank':'Tunai')?></td><td><?=report_rupiah($row['amount'])?></td><td><span class="status-tag"><?=e(ucfirst($row['payment_status']))?></span></td></tr><?php endforeach;?>
<?php if(!$rows):?><tr><td colspan="7">Tidak ada transaksi pada periode ini.</td></tr><?php endif;?>
</tbody></table></div></section>
<footer class="report-note" style="margin-top:20px">KostKu · Dokumen laporan dibuat pada <?=e(date('d/m/Y H:i'))?>. <span class="print-only">Laporan keuangan resmi internal KostKu.</span></footer>
</main></body></html>
