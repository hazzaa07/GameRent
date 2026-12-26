<?php
require_once __DIR__ . '/../rental_common.php';
require_once __DIR__ . '/../auth.php';
require_customer();
rental_expire();
require_once __DIR__ . "/../payment_common.php";
$nama_customer = current_user_name();
$user_id = current_user_id();require_once __DIR__.'/../denda_common.php';$fines=fineList($user_id);
$stmt = $conn->prepare("SELECT id, kode_sewa, mulai_sewa, selesai_sewa, jenis_durasi, total_harga, total_denda, status, batas_pembayaran FROM penyewaan WHERE user_id = ? AND (status <> 'expired' OR disembunyikan_customer = 0) ORDER BY id DESC");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$stmt = $conn->prepare("SELECT dp.penyewaan_id, dp.jumlah, b.nama_barang, b.gambar FROM detail_penyewaan dp JOIN penyewaan p ON p.id = dp.penyewaan_id LEFT JOIN barang b ON b.id = dp.barang_id WHERE p.user_id = ? AND (p.status <> 'expired' OR p.disembunyikan_customer = 0)");
$stmt->bind_param('i', $user_id);
$stmt->execute();
$detail = [];
foreach ($stmt->get_result()->fetch_all(MYSQLI_ASSOC) as $item) { $detail[$item['penyewaan_id']][] = $item; }
$stmt->close();
function esc(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function uang(mixed $v): string { return 'Rp ' . number_format((float)$v, 0, ',', '.'); }
function tanggal_rental($v) { if (!$v || ($t = strtotime($v)) === false) return '-'; $bulan = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des']; return date('d',$t).' '.$bulan[(int)date('n',$t)-1].' '.date('Y, H:i',$t); }
require_once __DIR__.'/alur_demo.php';
$simRows=grDemoRows($user_id);
foreach($rows as &$itemRow){
 $sim=$simRows[$itemRow['id']]??null;
 if($sim){
  $itemRow['demo']=$sim['state'];
  $itemRow['status']=[0=>'verifikasi_demo',3=>'diproses',1=>'sedang_disewa',2=>'selesai'][$sim['state']];
 }
}
unset($itemRow);
$selesai = count(array_filter($rows, fn($r) => $r['status'] === 'selesai'));
$disewa = count(array_filter($rows, fn($r) => $r['status'] === 'sedang_disewa'));
$aktif = 0; $menunggu = 0;
foreach ($rows as $r) { if (in_array($r['status'], ['diproses','sedang_disewa'], true)) $aktif++; if ($r['status'] === 'menunggu_pembayaran') $menunggu++; }
?>
<!DOCTYPE html><html lang="id"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Penyewaan Saya - GameRent</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
<style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        :root {
            --page: #ffffff;
            --surface: #ffffff;
            --text: #172033;
            --muted: #64748b;
            --line: #e5eaf1;
            --green: #16a34a;
            --green-dark: #15803d;
            --green-soft: #ecfdf3;
        }

        body {
            min-height: 100vh;
            font-family: 'Poppins', sans-serif;
            background: var(--page);
            color: var(--text);
        }

        .sidebar {
            width: 250px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: var(--surface);
            padding: 25px 18px;
            border-right: 1px solid var(--line);
            z-index: 1000;
            box-shadow: 3px 0 18px rgba(15, 23, 42, 0.025);
        }

        .brand {
            font-size: 25px;
            font-weight: 800;
            color: var(--green);
            margin-bottom: 35px;
        }

        .menu-label {
            color: #94a3b8;
            font-size: 11px;
            font-weight: 600;
            margin: 20px 10px 12px;
            letter-spacing: 1px;
        }

        .sidebar a {
            display: block;
            text-decoration: none;
            color: #64748b;
            padding: 12px 14px;
            border-radius: 9px;
            font-size: 13px;
            margin-bottom: 7px;
            transition: background .2s ease, color .2s ease;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: var(--green-soft);
            color: var(--green-dark);
        }

        .logout {
            color: #dc2626 !important;
            margin-top: 30px;
        }

        .logout:hover {
            background: #fef2f2 !important;
        }

        .main-content {
            margin-left: 250px;
            min-height: 100vh;
            padding: 30px;
            width: calc(100% - 250px);
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            gap: 15px;
        }

        .topbar h4 {
            font-size: 22px;
            font-weight: 700;
            color: var(--text);
        }

        .user-info {
            color: var(--muted);
            font-size: 13px;
        }

        .user-info span {
            color: var(--green-dark);
            font-weight: 600;
        }

        .welcome {
            background: linear-gradient(120deg, #f0fdf4, #dcfce7);
            color: #14532d;
            padding: 30px;
            border: 1px solid #bbf7d0;
            border-radius: 15px;
            margin-bottom: 30px;
        }

        .welcome h3 {
            font-size: 25px;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .welcome p {
            color: #3f7252;
            font-size: 13px;
            margin: 0;
        }

        .stat-card {
            background: var(--surface);
            border: 1px solid var(--line);
            padding: 22px;
            border-radius: 13px;
            height: 100%;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.035);
        }

        .stat-icon {
            font-size: 27px;
            margin-bottom: 12px;
        }

        .stat-label {
            color: var(--muted);
            font-size: 12px;
            margin-bottom: 10px;
        }

        .stat-card h3 {
            font-size: 25px;
            font-weight: 700;
            color: var(--text);
            margin: 0;
        }

        .section-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin: 40px 0 20px;
        }

        .section-heading h4 {
            font-size: 19px;
            font-weight: 700;
            color: var(--text);
        }

        .section-heading p {
            color: var(--muted);
            font-size: 12px;
            margin: 5px 0 0;
        }

        .product-card {
            background: var(--surface);
            border: 1px solid var(--line);
            border-radius: 13px;
            overflow: hidden;
            height: 100%;
            transition: transform .25s ease, box-shadow .25s ease, border-color .25s ease;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.035);
        }

        .product-card:hover {
            transform: translateY(-4px);
            border-color: #bbf7d0;
            box-shadow: 0 12px 28px rgba(15, 23, 42, 0.08);
        }

        /* Area gambar landscape 16:9; gambar utuh dan tidak dipaksa membesar. */
        .product-image {
            width: 100%;
            aspect-ratio: 16 / 9;
            height: auto;
            display: flex;
            justify-content: center;
            align-items: center;
            overflow: hidden;
            background: #ffffff;
            padding: 14px;
        }

        .product-image img,
        .product-image .gambar-barang {
            width: 100%;
            height: 100%;
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
            object-position: center;
            display: block;
        }

        .product-placeholder {
            font-size: 46px;
            display: flex;
            justify-content: center;
            align-items: center;
            width: 100%;
            height: 100%;
            color: #94a3b8;
        }

        .product-body {
            padding: 20px;
        }

        .category {
            display: inline-block;
            background: var(--green-soft);
            color: var(--green-dark);
            padding: 5px 10px;
            border-radius: 5px;
            font-size: 10px;
            margin-bottom: 12px;
            font-weight: 600;
        }

        .product-body h5 {
            font-size: 15px;
            font-weight: 700;
            color: var(--text);
            margin-bottom: 10px;
        }

        .product-description {
            font-size: 11px;
            color: var(--muted);
            min-height: 38px;
            line-height: 1.7;
        }

        .price {
            border-top: 1px solid var(--line);
            margin-top: 15px;
            padding-top: 15px;
        }

        .price p {
            font-size: 12px;
            color: var(--muted);
            margin-bottom: 6px;
        }

        .price strong {
            color: var(--green-dark);
        }

        .stock {
            font-size: 11px;
            color: var(--muted);
            margin-top: 12px;
        }

        .btn-sewa {
            display: block;
            width: 100%;
            background: var(--green);
            color: #ffffff;
            text-decoration: none;
            text-align: center;
            padding: 10px;
            border: 0;
            border-radius: 7px;
            font-size: 12px;
            font-weight: 700;
            margin-top: 15px;
            transition: background .2s ease;
        }

        .btn-sewa:hover {
            background: var(--green-dark);
            color: #ffffff;
        }

        .empty-state {
            background: var(--surface);
            border: 1px solid var(--line);
            padding: 40px;
            border-radius: 12px;
            text-align: center;
            color: var(--muted);
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.035);
        }

        @media (max-width: 992px) {
            .main-content {
                padding: 24px;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                position: relative;
                width: 100%;
                height: auto;
                padding: 18px;
                border-right: 0;
                border-bottom: 1px solid var(--line);
            }

            .brand {
                margin-bottom: 18px;
            }

            .menu-label {
                margin-top: 14px;
            }

            .main-content {
                margin-left: 0;
                width: 100%;
                padding: 20px;
            }

            .topbar {
                flex-direction: column;
                align-items: flex-start;
            }

            .product-image {
                aspect-ratio: 16 / 9;
            }
        }

        @media (max-width: 576px) {
            .welcome {
                padding: 22px;
            }

            .welcome h3 {
                font-size: 21px;
            }

            .section-heading {
                margin-top: 30px;
            }
        }
     .rental {border:1px solid var(--line);border-radius:13px;padding:22px;margin-bottom:18px;background:white;} .rental-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;border-bottom:1px solid var(--line);padding-bottom:14px;} .rental-code{font-weight:700;} .status{background:#f1f5f9;color:#475569;border-radius:20px;padding:6px 12px;font-size:12px;} .status.verify{background:#dbeafe;color:#1d4ed8;} .status.wait{background:#fff7ed;color:#9a3412;} .status.active{background:#dcfce7;color:#166534;} .item{display:flex;align-items:center;gap:16px;padding:16px 0;border-bottom:1px solid var(--line);} .thumb{width:120px;aspect-ratio:16/9;object-fit:contain;} .facts{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:16px;margin-top:18px;font-size:13px;} .facts small{display:block;color:var(--muted);margin-bottom:4px;} .total{color:var(--green-dark);font-weight:700;} </style>
     <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
     <link rel="stylesheet" href="../assets/css/customer-modern.css">
    <style>
.main-content .gr-banner{background:#102820}.main-content .stat-card{padding:20px}.gr-stat-icon{color:#15803d;font-size:24px;font-weight:700;margin-bottom:8px}.gr-filter{display:flex;align-items:center;gap:10px;font-size:12px;color:#64748b}.gr-filter select{width:auto}.main-content .rental{padding:24px;border-radius:16px;box-shadow:0 4px 16px #10282008}.main-content .thumb{width:92px;height:82px;border:1px solid #e5eaf1;border-radius:12px;padding:5px}.gr-order-total{display:flex;gap:12px;align-items:center;padding:12px 0;color:#64748b;font-size:13px}.gr-order-total strong{color:#15803d;font-size:18px}.gr-progress{border-top:1px solid #e5eaf1;padding:20px 0 28px}.gr-progress p{font-size:13px;color:#64748b}.gr-steps{display:flex}.gr-step{position:relative;flex:1;text-align:center;min-width:0}.gr-step:not(:first-child):before{content:'';position:absolute;top:19px;right:50%;width:100%;height:4px;background:#e2e8f0}.gr-step.done:before{background:#15803d}.gr-step span{position:relative;z-index:1;display:grid;place-items:center;margin:0 auto 10px;width:42px;height:42px;border-radius:50%;background:#e2e8f0;color:#64748b;font-size:20px;font-weight:700}.gr-step.done span{background:#15803d;color:white}.gr-step small{font-size:13px}.main-content .facts{padding:16px 0;border-top:1px solid #e5eaf1}.gr-fine{display:flex;justify-content:space-between;border-top:1px solid #e5eaf1;margin-top:18px;padding-top:15px;font-size:13px}.gr-rental-item[hidden],#rentalKosong[hidden]{display:none!important}@media(max-width:576px){.section-heading{align-items:flex-start;flex-direction:column;gap:12px}.gr-step small{font-size:11px}.gr-step span{width:34px;height:34px}.gr-step:not(:first-child):before{top:15px}.main-content .rental{padding:15px}}
</style><link rel="stylesheet" href="../assets/css/fixed-sidebar.css?v=5"><style>@media(max-width:640px){.main-content .rental,.main-content .stat-card,.main-content .gr-banner,.main-content .section-heading{overflow-wrap:anywhere;min-width:0}.main-content .rental .item>div{min-width:0;overflow-wrap:anywhere}.main-content .rental{overflow-wrap:anywhere}.main-content .section-heading{flex-direction:column;align-items:stretch;gap:10px;flex-wrap:wrap}.main-content .gr-filter{min-width:0;max-width:100%;flex-wrap:wrap}.gr-filter select{min-width:0;max-width:100%;flex:1 1 155px}}</style></head><body class="gr-customer-shell"><!-- SIDEBAR -->
<?php require __DIR__ . '/sidebar.php'; ?>


<main class="main-content"><div class="topbar"><div><h4>Penyewaan Saya</h4><small class="text-secondary">Pantau riwayat dan status penyewaan kamu.</small></div> <div class="user-info">Customer: <span><?= esc($nama_customer ?? 'Customer') ?></span></div></div>
<?php if(isset($_SESSION['hapus_expired_flash'])): ?><div class="alert alert-info"><?= esc($_SESSION['hapus_expired_flash']) ?></div><?php unset($_SESSION['hapus_expired_flash']); endif; ?>
<section class="gr-banner">
    <small>MANAGE YOUR RENTALS</small>
    <h2>Penyewaan Saya</h2><?php if(grModeDemo()):?><a class="btn btn-outline-success" href="struk_demo.php">Riwayat struk simulasi QR</a><?php endif;?>
    <p>
        Kelola dan pantau perjalanan penyewaanmu dalam satu tempat.
    </p>
</section>
<div class="row g-4 mb-4">
<?php foreach (['Total Penyewaan'=>count($rows),'Sedang Disewa'=>$disewa,'Selesai'=>$selesai] as $label=>$n): ?>
<div class="col-md-4"><div class="stat-card"><div class="gr-stat-icon" aria-hidden="true"><?= ['Total Penyewaan'=>'▤','Sedang Disewa'=>'◇','Selesai'=>'✓'][$label] ?></div><div class="stat-label"><?= esc($label) ?></div><h3><?= $n ?></h3></div></div><?php endforeach; ?></div>
<div class="section-heading"><div><h4>Riwayat Penyewaan</h4><p>Daftar transaksi penyewaan kamu.</p></div><label class="gr-filter">Filter status <select id="rentalFilter" class="form-select form-select-sm"><option value="all">Semua status</option><?php foreach (['verifikasi_demo'=>'Menunggu verifikasi admin','menunggu_pembayaran'=>'Menunggu pembayaran','diproses'=>'Diproses','sedang_disewa'=>'Sedang disewa','selesai'=>'Selesai','expired'=>'Expired','dibatalkan'=>'Dibatalkan'] as $key=>$label): ?><option value="<?= esc($key) ?>"><?= esc($label) ?></option><?php endforeach; ?></select></label></div><div id="rentalKosong" class="empty-state" hidden>Tidak ada penyewaan dengan status ini.</div>
<div class="gr-card" style="display:flex;gap:12px;align-items:end;flex-wrap:wrap;padding:14px;margin:12px 0 20px;border:1px solid #345849;border-radius:14px;background:#13271e">
<label style="flex:1;min-width:130px">Mulai sewa dari <input id="gr-date-from" type="date" style="display:block;width:100%;padding:8px"></label>
<label style="flex:1;min-width:130px">Sampai tanggal <input id="gr-date-to" type="date" style="display:block;width:100%;padding:8px"></label>
<button type="button" class="btn btn-outline-success" id="gr-date-clear">Reset filter</button>
<p id="gr-date-error" hidden role="status" style="flex-basis:100%;color:#ffca9a;margin:0">Tanggal mulai harus sebelum atau sama dengan tanggal akhir.</p></div>
<?php if (!$rows): ?><div class="empty-state">Belum ada penyewaan.<br><a href="katalog.php" class="btn btn-success mt-3">Lihat Katalog</a></div><?php endif; ?>
<?php foreach ($rows as $r): $status = $r['status']; $demo=$r['demo']??null; $pay=latest((int)$r['id']); $verifikasi=$demo===0 || $status==='menunggu_pembayaran' && ($pay['status_pembayaran']??'')==='pending' && !empty($pay['bukti_pembayaran']); ?>
<article class="rental gr-rental-item" data-status="<?= esc($status) ?>" data-date="<?=esc(substr($r['mulai_sewa'],0,10))?>"><div class="rental-head"><span class="rental-code"><?= esc($r['kode_sewa']) ?></span><span class="status <?= $verifikasi ? 'verify' : ($status === 'menunggu_pembayaran' ? 'wait' : (in_array($status,['diproses','sedang_disewa','selesai'],true) ? 'active' : '')) ?>"><?= esc($demo!==null?'Demo · '.GR_STATES[$demo]:($verifikasi?'Menunggu Verifikasi':ucwords(str_replace('_',' ',$status)))) ?></span></div>
<?php foreach ($detail[$r['id']] ?? [] as $item): ?>
<div class="item"><?php if (!empty($item['gambar'])): ?><img class="thumb" src="../uploads/barang/<?= rawurlencode(basename($item['gambar'])) ?>" alt="<?= esc($item['nama_barang']) ?>" onerror="this.style.display='none'"><?php endif; ?><div><strong><?= esc($item['nama_barang'] ?? 'Barang tidak tersedia') ?></strong><div class="text-secondary small"><?= (int)$item['jumlah'] ?> unit · Penyewaan per <?= esc($r['jenis_durasi']) ?></div></div></div><?php endforeach; ?>
<div class="gr-order-total">Total penyewaan <strong><?= uang($r['total_harga']) ?></strong></div>
<?php if (!in_array($status,['expired','dibatalkan'],true)): $stage = ['verifikasi_demo'=>1,'menunggu_pembayaran'=>0,'diproses'=>2,'sedang_disewa'=>3,'selesai'=>4][$status] ?? 0; ?>
<div class="gr-progress"><p><?= $demo!==null?"Simulasi QR · ":"" ?>Progress penyewaan</p><div class="gr-steps"><?php foreach ([$demo!==null?'Bukti terkirim':'Dibayar','Diproses','Disewa','Selesai'] as $i=>$step): ?><div class="gr-step <?= $stage > $i ? 'done' : '' ?>"><span><?= $stage > $i ? '✓' : $i+1 ?></span><small><?= esc($step) ?></small></div><?php endforeach; ?></div></div><?php endif; ?>
<div class="facts"><div><small>Mulai sewa</small><?= esc(tanggal_rental($r['mulai_sewa'])) ?></div><div><small>Selesai sewa</small><?= esc(tanggal_rental($r['selesai_sewa'])) ?></div><div><small>Jenis durasi</small><?= esc(ucfirst($r['jenis_durasi'])) ?></div><div><small>Total pembayaran</small><span class="total"><?= uang($r['total_harga']) ?></span></div><?php if ($status === 'menunggu_pembayaran'): ?><div><small>Batas pembayaran</small><?= esc(tanggal_rental($r['batas_pembayaran'] ?? null)) ?></div><?php endif; ?></div><?php if($demo!==null): ?><div class="mt-3"><a class="btn btn-success" href="struk_demo.php?id=<?=(int)$r['id']?>">Lihat struk simulasi</a> <a class="btn btn-outline-success" href="pesan.php">Hubungi Admin</a></div><?php else: $pay=latest((int)$r["id"]); if($status==="menunggu_pembayaran"): ?><div class="mt-3"><?php if(($pay["status_pembayaran"]??"")==="pending" && !empty($pay["bukti_pembayaran"])): ?>Menunggu verifikasi admin<?php elseif(($pay["metode_pembayaran"]??"")==="iPaymu Sandbox"&&($pay["status_pembayaran"]??"")==="pending"): ?><a class="btn btn-outline-success" href="pembayaran.php?id=<?= (int)$r["id"] ?>">Periksa status iPaymu</a><?php elseif(deadline($r)): ?><a class="btn btn-success" href="pembayaran.php?id=<?= (int)$r["id"] ?>"><?= ($pay["status_pembayaran"]??"")==="gagal"?"Bayar Ulang":"Bayar Sekarang" ?></a><?php else: ?>Batas pembayaran habis<?php endif; ?></div><?php endif; ?><div class="mt-3"><a class="btn btn-outline-success" href="pesan.php">Hubungi Admin</a> <?php if(rental_paid((int)$r['id'])): ?><a class="btn btn-success" href="invoice.php?id=<?= (int)$r['id'] ?>">Cetak Invoice</a><?php endif; ?></div><?php if($status==='menunggu_pembayaran' && !$verifikasi && !(($pay['metode_pembayaran']??'')==='iPaymu Sandbox'&&($pay['status_pembayaran']??'')==='pending') && !rental_paid((int)$r['id'])): ?><div class="mt-3"><?php rental_form('batalkan_penyewaan.php',$r['id'],'Batalkan Pesanan'); ?></div><?php endif; ?><?php if($status==='expired' && !rental_paid((int)$r['id'])): ?>
<p class="mt-3 text-danger small">Pesanan kedaluwarsa karena melewati batas pembayaran.</p>
<form method="post" action="hapus_pesanan.php" class="mt-2" onsubmit="return konfirmasiHapus(this);">
<input type="hidden" name="csrf" value="<?= esc(csrf()) ?>">
<input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
<button type="submit" class="btn btn-danger">Hapus Pesanan</button>
</form><?php endif; ?><?php endif;?><?php if(isset($fines[$r['id']])): fineBadge($fines[$r['id']]); elseif($demo===null && $status==='selesai'): ?><div class="gr-fine"><span>Total denda</span><strong><?= uang($r['total_denda']) ?></strong></div><?php endif; ?></article>
<?php endforeach; ?></main>
<script>
function konfirmasiHapus(form) {
    if (typeof Swal === 'undefined') {
        return confirm('Hapus pesanan ini?');
    }

    Swal.fire({
        title: 'Hapus Pesanan?',
        text: 'Pesanan akan dihapus dari riwayat penyewaan kamu.',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Hapus Pesanan',
        cancelButtonText: 'Batal',
        reverseButtons: true,
        background: '#ffffff',
        color: '#1e293b',
        customClass: {
            popup: 'popup-gamerent'
        }
    }).then((result) => {
        if (result.isConfirmed) {
            HTMLFormElement.prototype.submit.call(form);
        }
    });

    return false;
}
</script>

<style>
@media(max-width:480px){.main-content .gr-steps{display:block!important}.main-content .gr-steps .gr-step::after{content:none!important;display:none!important}.main-content .gr-step{width:100%!important;box-sizing:border-box;min-width:0!important;margin:8px 0}.main-content .gr-step *{position:static!important;transform:none!important}.main-content .gr-step{display:flex;align-items:center;gap:10px}.main-content .gr-step span{margin:0;width:28px;height:28px;font-size:14px}.main-content .gr-step small{font-size:13px}.main-content .gr-steps .gr-step:not(:first-child):before,.main-content .gr-step:before{display:none!important;content:none!important}.main-content .rental .facts{grid-template-columns:minmax(0,1fr)}}
.popup-gamerent {
    border-radius: 20px !important;
    font-family: 'Poppins', sans-serif !important;
}
</style>

<script>
(() => {
 const status=document.getElementById('rentalFilter'), from=document.getElementById('gr-date-from'), to=document.getElementById('gr-date-to'), cards=document.querySelectorAll('.gr-rental-item');
 function update(){
  const invalid=from.value&&to.value&&from.value>to.value;
  document.getElementById('gr-date-error').hidden=!invalid;
  let count=0;
  cards.forEach(card=>{const date=card.dataset.date;card.hidden=!!invalid||(status.value!=='all'&&card.dataset.status!==status.value)||(!!from.value&&date<from.value)||(!!to.value&&date>to.value);if(!card.hidden)count++;});
  document.getElementById('rentalKosong').hidden=count!==0||cards.length===0;
 }
 [status,from,to].forEach(el=>el.addEventListener('change',update));
 document.getElementById('gr-date-clear').addEventListener('click',()=>{status.value='all';from.value=to.value='';update();});
})();
</script></body></html>
