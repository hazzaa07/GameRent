<?php
require_once __DIR__.'/../db_safe.php';
require_once __DIR__ . '/../koneksi.php';
require_once __DIR__ . '/../auth.php';

require_customer();

// Mengambil nama customer
$nama_customer = current_user_name();
$user_id = current_user_id();

// Mengambil data barang dan kategori
$query_barang = gr_db_result($conn, 
    "SELECT
        barang.id,
        barang.nama_barang,
        barang.deskripsi,
        barang.harga_per_jam,
        barang.harga_per_hari,
        barang.stok,
        barang.gambar,
        kategori.nama_kategori
     FROM barang
     JOIN kategori
        ON barang.kategori_id = kategori.id
     WHERE barang.status = 'tersedia'
     AND barang.stok > 0
     ORDER BY CASE
       WHEN LOWER(kategori.nama_kategori) = 'konsol' AND LOWER(barang.nama_barang) REGEXP '(playstation|ps)[[:space:]]*5' THEN 0
       WHEN LOWER(kategori.nama_kategori) = 'konsol' AND LOWER(barang.nama_barang) REGEXP '(playstation|ps)[[:space:]]*4' THEN 1
       WHEN LOWER(kategori.nama_kategori) = 'konsol' AND LOWER(barang.nama_barang) REGEXP '(playstation|ps)[[:space:]]*3' THEN 2
       WHEN LOWER(kategori.nama_kategori) = 'konsol' THEN 3
       WHEN LOWER(kategori.nama_kategori) = 'controller' THEN 4
       ELSE 5 END, barang.created_at DESC"
);

// Format harga rupiah
/** @param int|float|string $angka */
function rupiah($angka): string
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Katalog Barang - GameRent</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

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
    </style>

    <link rel="stylesheet" href="../assets/css/customer-modern.css">

<link rel="stylesheet" href="../assets/css/fixed-sidebar.css?v=photo3">
<style>
/* Katalog ringkas: satu aturan ukuran, tanpa rasio intrinsik gambar. */
body.gr-customer-shell .gr-product-item {display:flex;align-items:stretch;}
body.gr-customer-shell .gr-product-item[hidden] {display:none!important;}
body.gr-customer-shell .gr-product-item .product-card {width:100%;display:flex!important;flex-direction:column!important;height:100%;overflow:hidden;transform:none!important;}
body.gr-customer-shell .gr-product-item .product-body {flex:1;display:flex!important;flex-direction:column!important;}
body.gr-customer-shell .gr-product-item .product-description {min-height:3.4em;}
body.gr-customer-shell .gr-product-item .price {margin-top:auto!important;}
body.gr-customer-shell .gr-product-item .btn-sewa {margin-top:8px!important;}

</style>
<link rel="stylesheet" href="../assets/css/foto-produk.css?v=4">
</head>

<body class="gr-customer-shell">
<?php require __DIR__ . '/sidebar.php'; ?>


<!-- MAIN CONTENT -->
<main class="main-content">

    <!-- TOPBAR -->
    <div class="topbar">

        <div>
            <h4>Katalog Barang</h4>

            <small class="text-secondary">
                Pilih perangkat gaming yang ingin kamu sewa
            </small>
        </div>

        <div class="user-info">
            Customer:
            <span>
                <?= htmlspecialchars($nama_customer ?? 'Customer') ?>
            </span>
        </div>

    </div>

<!-- BANNER KATALOG BARU -->

<section class="gr-banner">

    <small>EXPLORE YOUR GAME</small>

    <h2>Temukan pengalaman gaming terbaik.</h2>

    <p>
        Sewa konsol dan perangkat gaming favoritmu
        dengan harga terjangkau dan durasi fleksibel.
    </p>
<!-- FILTER KATALOG -->

<div class="gr-filter">

    <div>
        <label>Cari perangkat gaming</label>

        <input type="search"
               id="searchBarang"
               placeholder="Cari PS5, controller, headset...">
    </div>

    <div>
        <label>Kategori barang</label>

        <select id="filterKategori">
            <option value="">Semua Kategori</option>
        </select>
    </div>

    <div>
        <label>Urutkan harga per jam</label>

        <select id="sortHarga">
            <option value="">Urutan Default</option>
            <option value="asc">Harga Termurah</option>
            <option value="desc">Harga Termahal</option>
        </select>
    </div>

</div>

<div class="gr-result" id="hasilBarang"></div>

<div class="gr-empty" id="barangKosong" hidden>
    <h3>Barang tidak ditemukan</h3>
    <p>Coba gunakan kata kunci atau kategori lainnya.</p>
</div>
</section>

<!-- DAFTAR BARANG YANG SUDAH ADA -->

<div class="section-heading">

    <h5>Daftar Barang Tersedia</h5>

    <small>Pilih perangkat gaming favoritmu.</small>

</div>
    <div class="gr-foto-grid">
        <?php if ($query_barang->num_rows === 0): ?>
            <div class="col-12"><div class="empty-state">Belum ada barang tersedia.</div></div>
        <?php else: ?>
            <?php while ($barang = $query_barang->fetch_assoc()): ?>
                 <div class="gr-product-item"
                    data-nama="<?= htmlspecialchars($barang['nama_barang'], ENT_QUOTES, 'UTF-8') ?>"
                    data-kategori="<?= htmlspecialchars($barang['nama_kategori'], ENT_QUOTES, 'UTF-8') ?>"
                    data-harga="<?= (float) $barang['harga_per_jam'] ?>">

        <article class="product-card">
                        <div class="product-image gr-foto">
                            <?php if (!empty($barang['gambar'])): ?>
                                <img src="../uploads/barang/<?= rawurlencode(basename($barang['gambar'])) ?>" alt="<?= htmlspecialchars($barang['nama_barang']) ?>" onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                <div class="product-placeholder" style="display:none">🎮</div>
                            <?php else: ?>
                                <div class="product-placeholder">🎮</div>
                            <?php endif; ?>
                        </div>
                        <div class="product-body">
                            <span class="category"><?= htmlspecialchars($barang['nama_kategori']) ?></span>
                            <h5><?= htmlspecialchars($barang['nama_barang']) ?><?= $barang['nama_kategori']==='Konsol' ? ' • Gaming Package' : '' ?></h5>
                            <p class="product-description"><?= htmlspecialchars($barang['deskripsi'] ?? '') ?></p>
                            <div class="price">
                                <p><strong><?= rupiah($barang['harga_per_jam']) ?></strong> / jam</p>
                                <p><strong><?= rupiah($barang['harga_per_hari']) ?></strong> / hari</p>
                            </div>
                            <p class="stock">Stok: <?= (int) $barang['stok'] ?> unit</p>
                            <a class="btn-sewa" href="explore.php?id=<?= (int) $barang['id'] ?>">Detail &amp; Favorit</a>
                            <a class="btn-sewa" href="detail_produk.php?id=<?= (int) $barang['id'] ?>"><?= ($barang['nama_kategori']==='Konsol' && preg_match('/(?:playstation|ps)\s*[345](?![0-9])/i', $barang['nama_barang'])) ? 'Informasi Produk &amp; Game' : 'Informasi Produk' ?></a>
                            <a class="btn-sewa" href="booking.php?id=<?= (int) $barang['id'] ?>">Sewa Sekarang</a>
                        </div>
                    </article>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>

</main>
<script>
document.addEventListener('DOMContentLoaded', function () {

    const search = document.getElementById('searchBarang');
    const kategori = document.getElementById('filterKategori');
    const sort = document.getElementById('sortHarga');
    const hasil = document.getElementById('hasilBarang');
    const kosong = document.getElementById('barangKosong');

    const barang = Array.from(
        document.querySelectorAll('.gr-product-item')
    );

    if (!barang.length) {
        hasil.textContent = 'Menampilkan 0 produk';
        kosong.hidden = false;
        return;
    }

    const container = barang[0].parentElement;

    // Mengambil kategori dari data produk
    const daftarKategori = [...new Set(
        barang.map(item => item.dataset.kategori)
    )].filter(Boolean);

    daftarKategori.sort().forEach(nama => {
        const option = document.createElement('option');
        option.value = nama;
        option.textContent = nama;
        kategori.appendChild(option);
    });

    function filterBarang() {

        const keyword = search.value.toLowerCase().trim();
        const pilihanKategori = kategori.value;
        const urutan = sort.value;

        let jumlah = 0;

        const daftar = [...barang];

        // Pengurutan harga
        if (urutan === 'asc') {
            daftar.sort((a, b) =>
                Number(a.dataset.harga) -
                Number(b.dataset.harga)
            );
        }

        if (urutan === 'desc') {
            daftar.sort((a, b) =>
                Number(b.dataset.harga) -
                Number(a.dataset.harga)
            );
        }

        // Pencarian dan filter kategori
        daftar.forEach(item => {

            const nama = item.dataset.nama.toLowerCase();
            const kat = item.dataset.kategori;

            const cocokNama = nama.includes(keyword);

            const cocokKategori =
                pilihanKategori === '' ||
                kat === pilihanKategori;

            const tampil = cocokNama && cocokKategori;

            item.hidden = !tampil;

            if (tampil) {
                jumlah++;
            }

            container.appendChild(item);
        });

        hasil.textContent =
            'Menampilkan ' + jumlah +
            ' dari ' + barang.length + ' produk';

        kosong.hidden = jumlah !== 0;
    }

    search.addEventListener('input', filterBarang);
    kategori.addEventListener('change', filterBarang);
    sort.addEventListener('change', filterBarang);

    filterBarang();
});
</script>

</body>
</html>
