<?php
/**
 * Membuat tagihan sewa enam bulanan secara idempoten.
 * Jalankan melalui Task Scheduler Windows setiap hari:
 * C:\\xampp\\php\\php.exe C:\\xampp\\htdocs\\kostku\\scripts\\generate-bills.php
 */
require_once __DIR__ . '/../includes/bootstrap.php';
require_once __DIR__ . '/../includes/whatsapp.php';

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

$today = new DateTimeImmutable('today');
$rentals = $pdo->query(
    "SELECT r.id, r.start_date, r.end_date, r.monthly_price, u.name AS tenant_name, u.phone AS tenant_phone, rm.room_number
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
        $amount = (float)$rental['monthly_price'] * 6;

        $insert->execute([
            (int)$rental['id'],
            $periodStart->format('Y-m-d'),
            $periodEnd->format('Y-m-d'),
            number_format($amount, 2, '.', '')
        ]);
        $wasCreated=$insert->rowCount();
        $created += $wasCreated;
        if($wasCreated){
            kostkuWhatsAppSend($pdo,$rental['tenant_phone'],'tenant_bill_created',[
                $rental['tenant_name'],
                $rental['room_number'],
                $periodStart->format('d/m/Y').' - '.$periodEnd->format('d/m/Y'),
                number_format($amount,0,',','.')
            ],'six_month_bill_created');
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
