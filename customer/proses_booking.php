<?php
require_once __DIR__.'/../db_safe.php';

require_once '../koneksi.php';
require_once '../auth.php';

require_customer();

date_default_timezone_set('Asia/Jakarta');
gr_db_stmt($conn, "SET time_zone = ?", "s", "+07:00")->close();

// Fungsi untuk menampilkan pesan error
/** @return never */
function tampilkan_error(string $pesan): void
{
    echo "
    <!DOCTYPE html>
    <html lang='id'>
    <head>
        <meta charset='UTF-8'><meta name='viewport' content='width=device-width,initial-scale=1'>
        <title>Penyewaan Gagal - GameRent</title>
        <style>
*{box-sizing:border-box}html{color-scheme:dark}body{margin:0;padding:24px;min-height:100vh;display:flex;align-items:center;justify-content:center;background:radial-gradient(ellipse at 50% 0%,#193d2c 0%,#0b1411 65%);color:#f1f5f9;font-family:Inter,system-ui,Segoe UI,Arial,sans-serif}.card{width:100%;max-width:540px;padding:clamp(24px,5vw,40px);border:1px solid #294337;border-radius:24px;background:#142820;text-align:center;box-shadow:0 24px 70px #0006}.icon{width:72px;height:72px;margin:0 auto 20px;display:grid;place-items:center;border-radius:50%;background:#204633;color:#6ee7a5;border:1px solid #387a54;font-size:38px;font-weight:700;box-shadow:0 0 30px #22c55e20}h2{margin:0 0 10px;color:#f1f5f9;font-size:24px}.kode{background:#10251d;border:1px dashed #387a54;padding:15px;border-radius:10px;margin:24px 0;color:#6ee7a5;font-weight:750;word-break:break-word}.total{font-size:32px;font-weight:800;color:#6ee7a5}.button{display:block;padding:15px;margin-top:24px;background:#22c55e;color:#082316;border-radius:10px;text-decoration:none;font-weight:750;transition:background .2s,transform .2s}.button:hover{background:#6ee7a5;transform:translateY(-2px)}.button:focus-visible{outline:3px solid #a7f3d0;outline-offset:4px}.info,.card p{color:#a4b8ae;line-height:1.7}.card strong{color:#f1f5f9}.brand{font-weight:800;color:#6ee7a5;font-size:20px;margin-bottom:26px;letter-spacing:-.5px}@media(prefers-reduced-motion:reduce){.button{transition:none}.button:hover{transform:none}}
</style>
    </head>
    <body>
        <div class='card'>
            <div class='error-icon'>!</div><h2>Penyewaan Gagal</h2>
            <p>" . htmlspecialchars($pesan) . "</p>
            <a href='javascript:history.back()'>Kembali ke Form Penyewaan</a>
        </div>
    </body>
    </html>
    ";
    exit;
}

// Pastikan form dikirim menggunakan POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header("Location: dashboard_cs.php");
    exit;
}

FormToken::verify('booking');
require_once __DIR__.'/../classes/RentalQuote.php';
$user_id = current_user_id();
$catatan = $_POST['catatan'] ?? '';
if (!is_string($catatan) || mb_strlen($catatan)>1000) tampilkan_error('Catatan maksimal 1000 karakter.');
$catatan = trim($catatan);
$conn->begin_transaction();
try {
    // Serialize booking dengan perubahan status customer oleh admin.
    $active=gr_db_result($conn,"SELECT id FROM users WHERE id=? AND role='customer' AND status='aktif' FOR UPDATE",'i',(int)current_user_id())->fetch_assoc();
    if(!$active) throw new RuntimeException('Akun tidak aktif. Silakan hubungi admin.');
    $quote = (new RentalQuote(new Database($conn)))->calculate($_POST, true);
    ['id'=>$barang_id, 'qty'=>$jumlah, 'unit'=>$jenis_durasi, 'from'=>$mulai_db,
     'to'=>$selesai_db, 'duration'=>$total_satuan, 'rate'=>$harga_satuan, 'total'=>$total_harga] = $quote;
    $subtotal = $total_harga;
    if (isset($_POST['estimasi']) && $_POST['estimasi'] !== '' &&
        (string)$total_harga !== $_POST['estimasi']) {
        throw new DomainException('Harga berubah. Buka ulang formulir untuk memeriksa total baru.');
    }
    // Membuat kode penyewaan otomatis
    $kode_sewa = 'GR-' . date('YmdHis') . '-'
        . strtoupper(bin2hex(random_bytes(3)));

    // Batas pembayaran 30 menit
    $batas_pembayaran = date(
        'Y-m-d H:i:s',
        min(time() + (30 * 60), strtotime($selesai_db))
    );

    // Menyimpan data penyewaan
    $status = 'menunggu_pembayaran';

    $stmt = $conn->prepare("
        INSERT INTO penyewaan
        (
            kode_sewa,
            user_id,
            mulai_sewa,
            selesai_sewa,
            jenis_durasi,
            total_harga,
            status,
            batas_pembayaran,
            catatan
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "sisssdsss",
        $kode_sewa,
        $user_id,
        $mulai_db,
        $selesai_db,
        $jenis_durasi,
        $total_harga,
        $status,
        $batas_pembayaran,
        $catatan
    );

    $stmt->execute();

    $penyewaan_id = $conn->insert_id;

    $stmt->close();

    // Menyimpan detail barang yang disewa
    $stmt = $conn->prepare("
        INSERT INTO detail_penyewaan
        (
            penyewaan_id,
            barang_id,
            jumlah,
            harga_satuan,
            subtotal
        )
        VALUES (?, ?, ?, ?, ?)
    ");

    $stmt->bind_param(
        "iiidd",
        $penyewaan_id,
        $barang_id,
        $jumlah,
        $harga_satuan,
        $subtotal
    );

    $stmt->execute();

    $stmt->close();

    // Menyimpan seluruh perubahan
    $conn->commit();
    FormToken::renew('booking');


} catch (Throwable $e) {

    // Membatalkan perubahan jika terjadi kesalahan
    $conn->rollback();

    error_log('GameRent booking: '.get_class($e).' kode '.(int)$e->getCode());
    tampilkan_error($e instanceof DomainException ? $e->getMessage() : 'Gagal menyimpan pesanan. Hubungi admin.');
    exit;
}

try {
    require_once __DIR__.'/../email_common.php';
    gr_mail_rental($conn, $penyewaan_id, 'booking');
} catch (Throwable $mailError) {
    error_log('GameRent: notifikasi booking gagal.');
}
?>

<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Penyewaan berhasil dibuat | GameRent</title>
<style>
*{box-sizing:border-box}
html{color-scheme:dark;background:#0a1411}
body{
  margin:0;min-height:100vh;min-height:100svh;display:flex;padding:clamp(16px,4vh,48px) 14px;
  background:radial-gradient(ellipse at 50% 15%,#16392b 0%,transparent 61%),#0a1411;
  color:#f5faf7;font:15px/1.5 system-ui,"Segoe UI",sans-serif;
}
main{margin:auto;width:min(100%,550px);min-width:0}
.logo{display:block;width:155px;max-width:60%;margin:0 auto 22px}
article{background:#12251e;border:1px solid #305043;border-radius:24px;overflow:hidden;box-shadow:0 24px 60px #0004}
header{
  padding:28px 32px;position:relative;isolation:isolate;
  background:linear-gradient(115deg,#142e23,#1b5037);border-bottom:1px solid #315541
}
header::after{
  content:"";position:absolute;inset:0;z-index:-1;
  background:repeating-linear-gradient(120deg,transparent 0 15px,#7effb318 15px 16px);
  mask-image:linear-gradient(105deg,transparent 58%,black);
}
svg{flex:none;fill:none;stroke:currentColor;stroke-width:1.9;stroke-linecap:round;stroke-linejoin:round}
.check{display:grid;place-items:center;width:48px;height:48px;border-radius:50%;background:#70efab;color:#0e3624;box-shadow:0 0 0 6px #6bfca411}
h1{font-size:clamp(21px,4.5vw,27px);letter-spacing:-.6px;line-height:1.22;margin:18px 0 6px}
p,dl,dd{margin:0}
header p{color:#cae5d6;font-size:14px}
.receipt{padding:24px 32px 28px}
dl>div,.total,.deadline{display:flex;justify-content:space-between;align-items:baseline;gap:8px 18px}
dl{display:grid;gap:13px}
dt,.total span{color:#aec8ba;flex:none}
dd{text-align:right;font-weight:600;overflow-wrap:anywhere;min-width:0}
code{font:600 14px/1.5 ui-monospace,Consolas,monospace;color:#86edb7}
.total{margin:21px 0 16px;border-top:1px dashed #3d594c;padding-top:16px;flex-wrap:wrap}
.total strong{color:#78ecaa;font-size:clamp(23px,5vw,29px);letter-spacing:-.7px;line-height:1.25}
.deadline{background:#0c1b16;border-radius:12px;padding:13px 15px;align-items:center;flex-wrap:wrap;color:#dbeae1;font-size:13px}
.deadline span,.pay{display:flex;align-items:center;gap:8px}
.deadline span{color:#f7d18b}
time{font-weight:600;font-variant-numeric:tabular-nums}
a{color:#a8cfb9;text-decoration:none}
.pay{justify-content:center;margin-top:20px;min-height:50px;border-radius:12px;background:#38db81;color:#072315;font-weight:750}
.pay:hover{background:#6beca6}
.back{display:block;text-align:center;padding:14px 0 4px;font-size:14px;font-weight:600}
.back:hover{color:#85f2b6;text-decoration:underline}
a:focus-visible{outline:3px solid #a4ffd4;outline-offset:3px}
@media(max-width:510px){
  header,.receipt{padding:21px 19px}
  article{border-radius:18px}
  body{font-size:14px}
  dl>div:first-child{display:block}
  dl>div:first-child dd{text-align:left;margin-top:3px}
  .deadline{flex-direction:column;align-items:flex-start;gap:4px}
  .deadline time{padding-left:25px}
  .total{margin-top:16px}
  .logo{width:136px;margin-bottom:16px}
}
</style>
</head>
<body>
<main>
<img class="logo" src="../assets/images/gamerent-logo.webp" alt="GameRent">
<article aria-labelledby="judul">
<header>
  <div class="check"><svg aria-hidden="true" width="29" height="29" viewBox="0 0 24 24"><path d="m5 12 4.5 4.5L19 7" style="stroke-width:2.7"/></svg></div>
  <h1 id="judul">Penyewaan berhasil dibuat</h1>
  <p>Pesananmu tersimpan dan menunggu pembayaran.</p>
</header>
<div class="receipt">
  <dl>
    <div><dt>Kode sewa</dt><dd><code><?= htmlspecialchars($kode_sewa, ENT_QUOTES, 'UTF-8') ?></code></dd></div>
    <div><dt>Barang</dt><dd><?= htmlspecialchars($quote['name'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></dd></div>
    <div><dt>Jumlah</dt><dd><?= (int)$jumlah ?> unit</dd></div>
    <div><dt>Durasi</dt><dd><?= (int)$total_satuan ?> <?= $jenis_durasi === 'jam' ? 'jam' : 'hari' ?></dd></div>
  </dl>
  <p class="total"><span>Total pembayaran</span><strong>Rp <?= number_format($total_harga, 0, ',', '.') ?></strong></p>
  <?php
  $deadline = new DateTimeImmutable($batas_pembayaran);
  $bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
  ?>
  <p class="deadline">
    <span><svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>Batas pembayaran</span>
    <time datetime="<?= $deadline->format(DATE_ATOM) ?>"><?= $deadline->format('j').' '.$bulan[(int)$deadline->format('n')-1].' '.$deadline->format('Y, H.i.s') ?> WIB</time>
  </p>
  <a class="pay" href="pembayaran.php?id=<?= (int)$penyewaan_id ?>">Bayar Sekarang <svg width="20" height="20" viewBox="0 0 24 24" aria-hidden="true"><path d="M4 12h15m-6-6 6 6-6 6"/></svg></a>
</div>
</article>
<a class="back" href="penyewaan_saya.php">Lihat Penyewaan Saya</a>
</main>
</body>
</html>
