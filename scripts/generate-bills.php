<?php
/**
 * Membuat tagihan sewa enam bulanan secara idempoten.
 * Jalankan melalui Task Scheduler Windows setiap hari:
 * C:\\xampp\\php\\php.exe C:\\xampp\\htdocs\\kostku\\scripts\\generate-bills.php
 */
require_once __DIR__ . '/../includes/bootstrap.php';

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Akses hanya melalui Command Prompt.\n");
}

function kostkuAddMonthsClamped(DateTimeImmutable $date, int $months): DateTimeImmutable
{
    $day = (int)$date->format('d');
    $targetMonth = $date->modify('first day of this month')->modify(($months >= 0 ? '+' : '') . $months . ' months');
    $lastDay = (int)$targetMonth->format('t');
    return $targetMonth->setDate(
        (int)$targetMonth->format('Y'),
        (int)$targetMonth->format('m'),
        min($day, $lastDay)
    );
}

// Tutup kontrak yang tanggal akhirnya telah lewat dan bebaskan kamar.
$expiredRooms = $pdo->prepare(
    "SELECT DISTINCT room_id FROM rentals WHERE status='active' AND end_date IS NOT NULL AND end_date < CURDATE()"
);
$expiredRooms->execute();
$roomIds = $expiredRooms->fetchAll(PDO::FETCH_COLUMN);
$pdo->beginTransaction();
try {
    $pdo->exec("UPDATE rentals SET status='ended' WHERE status='active' AND end_date IS NOT NULL AND end_date < CURDATE()");
    $releaseRoom = $pdo->prepare(
        "UPDATE rooms SET status='available' WHERE id=? AND status='occupied'
         AND NOT EXISTS (SELECT 1 FROM rentals WHERE room_id=? AND status='active')"
    );
    foreach ($roomIds as $roomId) {
        $releaseRoom->execute([(int)$roomId,(int)$roomId]);
    }
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $e;
}

$today = new DateTimeImmutable('today');
$rentals = $pdo->query(
    "SELECT r.id, r.tenant_id, r.start_date, r.end_date, r.monthly_price, rm.room_number
     FROM rentals r JOIN users u ON u.id=r.tenant_id JOIN rooms rm ON rm.id=r.room_id
     WHERE r.status = 'active' AND r.start_date <= CURDATE()
     ORDER BY r.id"
)->fetchAll(PDO::FETCH_ASSOC);

$insert = $pdo->prepare(
    "INSERT IGNORE INTO payments
     (rental_id, billing_month, billing_end, amount, payment_method, payment_status)
     VALUES (?, ?, ?, ?, 'cash', 'unpaid')"
);

$created = 0;
$checked = 0;

foreach ($rentals as $rental) {
    $start = new DateTimeImmutable($rental['start_date']);
    $contractEnd = !empty($rental['end_date']) ? new DateTimeImmutable($rental['end_date']) : null;
    $periodIndex = 0;

    while (true) {
        $periodStart = kostkuAddMonthsClamped($start, $periodIndex * 6);
        if ($periodStart > $today || ($contractEnd && $periodStart > $contractEnd)) {
            break;
        }

        $nextPeriodStart = kostkuAddMonthsClamped($start, ($periodIndex + 1) * 6);
        $periodEnd = $nextPeriodStart->modify('-1 day');
        if ($contractEnd && $periodEnd > $contractEnd) {
            break; // Tagihan hanya dibuat untuk periode enam bulan yang seluruhnya tercakup kontrak.
        }
        $amount = (float)$rental['monthly_price'] * 6;

        $insert->execute([
            (int)$rental['id'],
            $periodStart->format('Y-m-d'),
            $periodEnd->format('Y-m-d'),
            number_format($amount, 2, '.', '')
        ]);
        $created += $insert->rowCount();
        if ($insert->rowCount() > 0) {
            create_notification(
                $pdo,
                (int)$rental['tenant_id'],
                'Tagihan sewa baru tersedia',
                'Tagihan enam bulan untuk kamar ' . $rental['room_number'] . ' sebesar Rp ' . number_format($amount, 0, ',', '.') . ' sudah diterbitkan.',
                'penyewa/pembayaran.php'
            );
        }
        $checked++;
        $periodIndex++;

        // Pengaman jika ada data kontrak dengan tanggal yang tidak wajar.
        if ($periodIndex > 600) {
            throw new RuntimeException('Periode kontrak terlalu panjang untuk diproses.');
        }
    }
}

echo "Pemeriksaan selesai. Periode diperiksa: {$checked}. Tagihan baru dibuat: {$created}.\n";
