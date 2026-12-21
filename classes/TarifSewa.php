<?php
// Setiap jenis tarif menentukan harga dan panjang satu periode tagihan.
abstract class TarifSewa
{
    abstract protected function hargaSatuan(array $produk): float;
    abstract protected function detikPerPeriode(): int;

    final public function hitung(array $produk, int $jumlah, int $detik): array
    {
        if ($jumlah < 1 || $detik < 1) {
            throw new DomainException('Jumlah dan durasi harus positif.');
        }
        $rate = $this->hargaSatuan($produk);
        $duration = (int) ceil($detik / $this->detikPerPeriode());
        $total = round($jumlah * $rate * $duration, 2);
        if ($rate <= 0 || !is_finite($total) || $total > 9999999999.99) {
            throw new DomainException('Total biaya tidak valid. Periksa durasi dan harga.');
        }
        return compact('rate', 'duration', 'total');
    }
}

final class TarifPerJam extends TarifSewa
{
    protected function hargaSatuan(array $produk): float
    {
        return (float) ($produk['harga_per_jam'] ?? 0);
    }

    protected function detikPerPeriode(): int
    {
        return 3600;
    }
}

final class TarifPerHari extends TarifSewa
{
    protected function hargaSatuan(array $produk): float
    {
        return (float) ($produk['harga_per_hari'] ?? 0);
    }

    protected function detikPerPeriode(): int
    {
        return 86400;
    }
}
