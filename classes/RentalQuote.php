<?php
require_once __DIR__.'/Database.php';

final class RentalQuote
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    private function dateInput($value): DateTimeImmutable
    {
        $format = 'Y-m-d\TH:i';
        $date = is_string($value) && strlen($value) === 16 && strpos($value, chr(0)) === false
            ? DateTimeImmutable::createFromFormat('!'.$format, $value) : false;
        if (!$date || $date->format($format) !== $value) {
            throw new DomainException('Periksa tanggal dan jam penyewaan.');
        }
        return $date;
    }

    // Penguncian hanya digunakan dalam transaksi penyimpanan pesanan.
    public function calculate(array $form, bool $lock = false): array
    {
        $id = filter_var($form['barang_id'] ?? null, FILTER_VALIDATE_INT);
        $qty = filter_var($form['jumlah'] ?? null, FILTER_VALIDATE_INT);
        $unit = $form['jenis_durasi'] ?? '';
        if ($id < 1 || $qty < 1 || !in_array($unit, ['jam','hari'], true)) {
            throw new DomainException('Periksa produk, jumlah unit dan jenis durasi.');
        }
        $start = $this->dateInput($form['mulai_sewa'] ?? null);
        $end = $this->dateInput($form['selesai_sewa'] ?? null);
        $now = time();
        if ($start->getTimestamp() < $now - $now%60) {
            throw new DomainException('Jadwal mulai sudah lewat. Pilih waktu baru.');
        }
        if ($end <= $start || $end->getTimestamp() <= time()) {
            throw new DomainException('Waktu selesai harus setelah waktu mulai.');
        }
        $from = $start->format('Y-m-d H:i:s');
        $to = $end->format('Y-m-d H:i:s');
        $product = $this->db->result(
            "SELECT nama_barang, harga_per_jam, harga_per_hari, stok FROM barang WHERE id=? AND status='tersedia'".
            ($lock ? ' FOR UPDATE' : ''), 'i', $id
        )->fetch_assoc();
        if (!$product) throw new DomainException('Barang tidak tersedia.');
        $remaining = max(0, (int)$product['stok'] - $this->peak($id, $from, $to));
        if ($remaining < $qty) {
            throw new DomainException("Tersedia $remaining unit untuk jadwal ini. Kurangi jumlah atau ubah jadwal.");
        }
        $rate = (float)$product['harga_per_'.$unit];
        $duration = (int)ceil(($end->getTimestamp()-$start->getTimestamp()) / ($unit === 'jam' ? 3600 : 86400));
        $total = round($qty*$rate*$duration, 2);
        if ($rate <= 0 || $total > 9999999999.99) throw new DomainException('Total biaya tidak valid. Periksa durasi dan harga.');
        return compact('id','qty','unit','from','to','duration','rate','total','remaining') + ['name'=>$product['nama_barang']];
    }

    private function peak(int $id, string $from, string $to): int
    {
        // Interval [mulai, selesai). Barang yang belum kembali saat lewat jadwal tetap ditahan.
        $rows = $this->db->result(
            "SELECT p.mulai_sewa, p.selesai_sewa, d.jumlah,
                    (p.status='sedang_disewa' AND p.selesai_sewa<=NOW()) AS terlambat
             FROM detail_penyewaan d JOIN penyewaan p ON p.id=d.penyewaan_id
             WHERE d.barang_id=? AND p.mulai_sewa < ?
               AND (p.selesai_sewa > ? OR p.status='sedang_disewa')
               AND (p.status IN ('diproses','sedang_disewa') OR
                  (p.status='menunggu_pembayaran' AND (p.batas_pembayaran>NOW() OR EXISTS (
                    SELECT 1 FROM pembayaran b WHERE b.penyewaan_id=p.id AND
                      (b.status_pembayaran='berhasil' OR (b.status_pembayaran='pending'
                      AND (b.bukti_pembayaran IS NOT NULL OR b.metode_pembayaran='iPaymu Sandbox')))
                  ))))", 'iss', $id, $to, $from
        );
        $events = [];
        foreach ($rows as $row) {
            $a = max($from, $row['mulai_sewa']);
            $b = $row['terlambat'] ? $to : min($to, $row['selesai_sewa']);
            if ($a >= $b) continue;
            $events[$a] = ($events[$a] ?? 0) + (int)$row['jumlah'];
            $events[$b] = ($events[$b] ?? 0) - (int)$row['jumlah'];
        }
        ksort($events, SORT_STRING);
        $used = $peak = 0;
        foreach ($events as $change) {
            $used += $change;
            $peak = max($peak, $used);
        }
        return $peak;
    }
}
