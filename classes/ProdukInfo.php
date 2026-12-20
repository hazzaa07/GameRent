<?php
/**
 * Contoh informasi perangkat; data tersimpan selalu diprioritaskan.
 * Tidak mengubah database atau harga.
 */
final class ProdukInfo
{
    public static function contoh(array $produk): array
    {
        $nama = strtolower((string)($produk['nama_barang'] ?? ''));
        $gen = 0;
        if (preg_match('/(?:play\s*station|ps)\s*([345])(?![0-9])/i', $nama, $m)) {
            $gen = (int)$m[1];
        }
        if (strpos($nama, 'dualsense') !== false) $gen = 5;
        if (preg_match('/dual\s*shock\s*([34])/i', $nama, $m)) $gen = (int)$m[1];
        $spec = [];
        $kit = [];
        if (preg_match('/controller|kontroler|kontroller|stik|stick|gamepad|dual\s*shock|dualsense|joystick/i', $nama) && !preg_match('/paket|bundle|konsol/i', $nama)) {
            if ($gen === 3) {
                $spec = ['Kompatibilitas: PlayStation 3 (tipe DualShock 3 atau setara)', 'Kontrol: dua analog, D-pad dan tombol aksi', 'Koneksi: sesuai tipe unit; nirkabel/USB jika didukung', 'Getaran dan baterai: sesuai kondisi unit'];
            } elseif ($gen === 4) {
                $spec = ['Kompatibilitas: PlayStation 4 (tipe DualShock 4 atau setara)', 'Kontrol: dua analog, D-pad dan tombol aksi', 'Touchpad, getaran dan koneksi: sesuai tipe unit'];
            } elseif ($gen === 5) {
                $spec = ['Kompatibilitas: PlayStation 5 (tipe DualSense atau setara)', 'Kontrol: dua analog, D-pad dan tombol aksi', 'Haptic feedback dan pemicu adaptif: jika unit DualSense asli dan game mendukung', 'Koneksi: sesuai tipe unit'];
            } else {
                $spec = ['Kontrol: analog dan tombol sesuai model', 'Kompatibilitas dan koneksi: konfirmasi tipe unit'];
            }
            $kit = ['1 controller sesuai pesanan', 'Kabel pengisian/data jika termasuk paket', 'Konsol tidak termasuk sewa controller terpisah'];
        } elseif (preg_match('/monitor|layar|televisi/i', $nama)) {
            $spec = ['Ukuran layar: sesuai model produk', 'Resolusi dan refresh rate: sesuai model unit', 'Input video: cek ketersediaan HDMI atau port lain', 'Cocok untuk bermain dengan konsol yang kompatibel'];
            if (preg_match('/24\s*(?:inch|inci|in|"|”)/i', $nama)) $spec[0] = 'Ukuran layar: kelas 24 inci, sesuai nama produk';
            $kit = ['1 monitor', 'Kabel daya jika diperlukan', 'Kabel video sesuai paket dan port unit'];
        } elseif (preg_match('/headset|headphone|earphone/i', $nama)) {
            $spec = ['Audio: stereo atau sesuai model', 'Mikrofon: jika unit mendukung', 'Koneksi: kabel atau nirkabel sesuai unit', 'Kompatibilitas: cek port/perangkat sebelum sewa'];
            $kit = ['1 headset', 'Kabel atau adaptor jika termasuk paket'];
        } elseif (preg_match('/keyboard|papan ketik/i', $nama)) {
            $spec = ['Layout: sesuai unit', 'Jenis tombol: sesuai model (mekanikal/membran)', 'Koneksi: USB atau nirkabel sesuai unit', 'Lampu RGB: jika unit mendukung'];
            $kit = ['1 keyboard', 'Kabel atau receiver jika diperlukan dan termasuk paket'];
        } elseif ($gen >= 3 && $gen <= 5) {
            $spec = ['Platform: PlayStation '.$gen, 'Penyimpanan: kapasitas sesuai varian unit', 'Output video: HDMI, sesuai televisi atau monitor', 'Daftar game: lihat Game Library dan konfirmasi ketersediaan'];
            if ($gen === 5) $spec[] = 'Varian Disc/Digital: sesuai unit yang disewa';
            $kit = ['1 konsol PlayStation '.$gen, 'Controller sesuai jumlah yang tercantum dalam paket', 'Kabel daya', 'Kabel HDMI', 'Kabel pengisian controller jika termasuk paket'];
        }
        return ['spesifikasi' => implode("\n", $spec), 'kelengkapan' => implode("\n", $kit)];
    }

    public static function informasi(array $produk, string $kolom): array
    {
        $nilai = trim((string)($produk[$kolom] ?? ''));
        if ($nilai !== '') return ['teks' => $nilai, 'contoh' => false];
        return ['teks' => '', 'contoh' => false];
    }
}
