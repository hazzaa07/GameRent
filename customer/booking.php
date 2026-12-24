<?php
require_once '../koneksi.php';
require_once '../auth.php';

require_customer();

// Memastikan ID barang tersedia
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header("Location: dashboard_cs.php");
    exit;
}

$id_barang = (int) $_GET['id'];

// Mengambil informasi barang
$stmt = $conn->prepare("
    SELECT barang.*, kategori.nama_kategori
    FROM barang
    JOIN kategori ON barang.kategori_id = kategori.id
    WHERE barang.id = ?
    AND barang.status = 'tersedia'
    LIMIT 1
");

$stmt->bind_param("i", $id_barang);
$stmt->execute();

$result = $stmt->get_result();
$barang = $result->fetch_assoc();

$stmt->close();

// Jika barang tidak ditemukan
if (!$barang) {
    echo "Barang tidak ditemukan atau sedang tidak tersedia.";
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Sewa Barang - GameRent</title>

    <style>
        * { box-sizing: border-box; }

        :root {
            --green: #16a34a;
            --green-dark: #15803d;
            --green-soft: #ecfdf3;
            --ink: #172033;
            --muted: #64748b;
            --line: #e5eaf1;
            --page: #ffffff;
            --panel: #ffffff;
        }

        body {
            margin: 0;
            padding: 36px 22px;
            font-family: Inter, -apple-system, BlinkMacSystemFont, "Segoe UI", Arial, sans-serif;
            background: var(--page);
            color: var(--ink);
            line-height: 1.6;
        }

        .container {
            width: 100%;
            max-width: 980px;
            margin: 0 auto;
        }

        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--green-dark);
            font-size: 14px;
            font-weight: 600;
            text-decoration: none;
            margin-bottom: 18px;
        }

        .back-link:hover { color: #166534; }

        .page-heading { margin-bottom: 22px; }
        .page-heading h1 {
            margin: 0 0 6px;
            font-size: clamp(24px, 3vw, 30px);
            letter-spacing: -0.7px;
            font-weight: 750;
        }
        .page-heading p { margin: 0; color: var(--muted); font-size: 14px; }

        .card {
            background: var(--panel);
            padding: clamp(20px, 4vw, 32px);
            border: 1px solid var(--line);
            border-radius: 18px;
            margin-top: 20px;
            box-shadow: 0 8px 28px rgba(15, 23, 42, .055);
        }

        .barang-info {
            display: flex;
            gap: 28px;
            align-items: center;
            flex-wrap: wrap;
        }

        .barang-info img {
            width: min(100%, 260px);
            height: 190px;
            object-fit: contain;
            object-position: center;
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 12px;
            padding: 12px;
        }

        .barang-detail { flex: 1; min-width: 230px; }
        .barang-detail h2 {
            margin: 0 0 12px;
            font-size: 22px;
            letter-spacing: -.4px;
        }
        .barang-detail p {
            margin: 7px 0;
            color: var(--muted);
            font-size: 14px;
        }
        .harga { color: var(--green-dark); font-weight: 700; }

        hr {
            border: 0;
            border-top: 1px solid var(--line);
            margin: 28px 0;
        }

        .form-title { margin: 0 0 4px; font-size: 18px; }
        .form-subtitle { margin: 0 0 18px; color: var(--muted); font-size: 13px; }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0 18px;
        }

        .form-group { margin-top: 16px; }
        .form-group.full-width { grid-column: 1 / -1; }

        label {
            display: block;
            margin-bottom: 8px;
            color: #334155;
            font-size: 13px;
            font-weight: 650;
        }

        input, select, textarea {
            width: 100%;
            min-height: 46px;
            padding: 11px 13px;
            border: 1px solid #d8e0ea;
            border-radius: 9px;
            background: #fff;
            color: var(--ink);
            font: inherit;
            font-size: 14px;
            outline: none;
            transition: border-color .2s, box-shadow .2s;
        }

        textarea { min-height: 100px; resize: vertical; }
        input:focus, select:focus, textarea:focus {
            border-color: #4ade80;
            box-shadow: 0 0 0 3px rgba(34, 197, 94, .12);
        }

        button {
            margin-top: 24px;
            width: 100%;
            min-height: 48px;
            padding: 13px 18px;
            border: none;
            border-radius: 9px;
            background: var(--green);
            color: #fff;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: background .2s, transform .2s;
        }

        button:hover { background: var(--green-dark); }
        button:active { transform: translateY(1px); }

        @media (max-width: 640px) {
            body { padding: 22px 14px; }
            .form-grid { grid-template-columns: 1fr; }
            .form-group.full-width { grid-column: auto; }
            .barang-info { gap: 18px; }
            .barang-info img { width: 100%; height: 190px; }
        }
    </style>
<link rel="stylesheet" href="../assets/css/fixed-sidebar.css?v=5"><style>@media(max-width:640px){.form-grid{grid-template-columns:minmax(0,1fr)!important}.form-group,.form-group input,.form-group select,.form-group textarea{box-sizing:border-box;min-width:0;max-width:100%}}</style><style>
#ringkasan{margin-top:20px;padding:16px 18px;border-radius:14px;background:#102920;color:#c6e4d6;border:1px solid #34604d;line-height:1.55;overflow-wrap:anywhere}
#biaya{font-size:1.2rem;color:#79efb3}
#ringkasan.invalid #biaya{color:#ffcf8e}
#pesan-sewa button:disabled{opacity:.6;cursor:wait}
</style><style>
body #pesan-sewa .form-group label {color:#e5f7ed!important;font-size:14px!important;font-weight:600}
body #pesan-sewa .form-group {min-width:0}
body #pesan-sewa :is(input,select,textarea){color-scheme:dark;max-width:100%;box-sizing:border-box}
body #pesan-sewa :is(input,select,textarea):focus-visible{outline:2px solid #73e7ab;outline-offset:2px}
body #pesan-sewa #ringkasan{overflow-wrap:anywhere}
@media(max-width:640px){body #pesan-sewa :is(input,select,textarea){font-size:16px!important;width:100%}}
</style></head>

<body class="gr-customer-shell"><?php require __DIR__.'/sidebar.php'; ?>

<div class="container">

    <a href="dashboard_cs.php" class="back-link">
        ← Kembali ke Dashboard
    </a>

    <header class="page-heading">
        <h1>Form Penyewaan</h1>
        <p>Lengkapi detail penyewaan perangkat gaming pilihanmu.</p>
    </header>

    <div class="card">

        <div class="barang-info">

            <?php if (!empty($barang['gambar'])): ?>

                <img
                    src="../uploads/barang/<?= htmlspecialchars($barang['gambar']) ?>"
                    alt="<?= htmlspecialchars($barang['nama_barang']) ?>"
                >

            <?php else: ?>

                <img
                    src="https://placehold.co/300x300?text=GameRent"
                    alt="Foto barang"
                >

            <?php endif; ?>

            <div class="barang-detail">
                <h2>
                    <?= htmlspecialchars($barang['nama_barang']) ?>
                </h2>

                <p>
                    Kategori:
                    <?= htmlspecialchars($barang['nama_kategori']) ?>
                </p>

                <p>
                    <?= htmlspecialchars($barang['deskripsi'] ?? '') ?>
                </p>

                <p>
                    Harga per jam:
                    <span class="harga">
                        Rp <?= number_format($barang['harga_per_jam'], 0, ',', '.') ?>
                    </span>
                </p>

                <p>
                    Harga per hari:
                    <span class="harga">
                        Rp <?= number_format($barang['harga_per_hari'], 0, ',', '.') ?>
                    </span>
                </p>

                <p>
                    Total stok:
                    <?= (int) $barang['stok'] ?> unit
                </p>
            </div>

        </div>

        <hr>

        <h3 class="form-title">Detail Penyewaan</h3>
        <p class="form-subtitle">Gunakan waktu WIB. Durasi dibulatkan ke atas per jam atau per 24 jam.</p>

        <form id="pesan-sewa" action="proses_booking.php" method="POST"><input type="hidden" name="csrf" value="<?= FormToken::create('booking') ?>">
            <div class="form-grid">

            <input
                type="hidden"
                name="barang_id"
                value="<?= (int) $barang['id'] ?>"
            >

            <div class="form-group">
                <label for="jumlah">Jumlah Barang</label>

                <input
                    type="number"
                    id="jumlah" name="jumlah"
                    min="1"
                    max="<?= (int) $barang['stok'] ?>"
                    value="1"
                    required
                >
            </div>

            <div class="form-group">
                <label for="jenis_durasi">Jenis Durasi Penyewaan</label>

                <select id="jenis_durasi" name="jenis_durasi" required>
                    <option value="jam">Per Jam</option>
                    <option value="hari">Per Hari</option>
                </select>
            </div>

            <div class="form-group">
                <label for="mulai_sewa">Mulai Penyewaan</label>

                <input
                    type="datetime-local"
                    id="mulai_sewa" name="mulai_sewa"
                    min="<?= date('Y-m-d\TH:i') ?>"
                    required
                >
            </div>

            <div class="form-group">
                <label for="selesai_sewa">Selesai Penyewaan</label>

                <input
                    type="datetime-local"
                    id="selesai_sewa" name="selesai_sewa"
                    min="<?= date('Y-m-d\TH:i') ?>"
                    required
                >
            </div>

            <div class="form-group full-width">
                <label for="catatan">Catatan tambahan (opsional)</label>

                <textarea
                    id="catatan" name="catatan"
                    rows="3" maxlength="1000"
                    placeholder="Contoh: Saya akan mengambil konsol pukul 10.00 WIB"
                ></textarea>
            </div>

            </div>

            <input type="hidden" name="estimasi" value="">
            <aside id="ringkasan" role="status" aria-live="polite">
              <strong id="biaya">Estimasi biaya</strong>
              <div id="rincian">Isi jadwal untuk melihat stok dan biaya sewa.</div>
            </aside>
            <button type="submit">
                Lanjutkan Penyewaan
            </button>

        </form>

    </div>

</div>

<script>
(() => {
 const form = document.querySelector('#pesan-sewa'), fields = form.elements;
 const panel = document.querySelector('#ringkasan'), price = document.querySelector('#biaya');
 const summary = document.querySelector('#rincian'), submit = form.querySelector('button[type=submit]');
 const rupiah = value => 'Rp ' + Number(value).toLocaleString('id-ID');
 let revision = 0, timer;
 function show(title, detail, invalid=false) {
   panel.classList.toggle('invalid', invalid);
   price.textContent = title;
   summary.textContent = detail;
 }
 function refresh() {
   const current = ++revision;
   clearTimeout(timer);
   fields.estimasi.value = '';
   submit.disabled = false;
   fields.selesai_sewa.setCustomValidity('');
   if (!fields.mulai_sewa.value || !fields.selesai_sewa.value || !fields.jumlah.validity.valid) {
     show('Estimasi biaya','Lengkapi jumlah dan jadwal untuk melihat stok dan biaya.');
     return;
   }
   show('Memeriksa jadwal…','Stok akan diperiksa lagi saat pesanan disimpan.');
   submit.disabled = true;
   timer = setTimeout(async () => {
     const controller = new AbortController();
     const limit = setTimeout(()=>controller.abort(),6000);
     try {
       const data = new FormData(form);
       data.delete('catatan');
       const response = await fetch('estimasi.php',{method:'POST',body:data,signal:controller.signal});
       if (current !== revision) return;
       if (response.redirected || response.status===403) {
          show('Form kedaluwarsa','Muat ulang halaman dan masuk kembali.',true);
          return;
       }
       if (!response.ok) throw new Error();
       const q = await response.json();
       if (current !== revision) return;
       if (q.error) {
         show('Periksa pesanan',q.error,true);
         return;
       }
       fields.estimasi.value = String(q.total);
       show('Total ' + rupiah(q.total), q.qty+' unit × '+q.duration+' '+q.unit+' × '+rupiah(q.rate)+' · Tersedia '+q.remaining+' unit pada jadwal ini.');
       submit.disabled = false;
     } catch (error) {
       if (current===revision) {
         show('Estimasi belum tersedia','Stok dan biaya akan diperiksa saat pesanan dikirim.',true);
         submit.disabled = false;
       }
     } finally { clearTimeout(limit); }
   },300);
 }
 form.addEventListener('input',event=>{ if(event.target.name!=='catatan') refresh(); });
 form.addEventListener('submit',()=>{submit.disabled=true;});
 window.addEventListener('pageshow',refresh);
 form.addEventListener('change',event=>{ if(event.target.name!=='catatan') refresh(); });
})();
</script></body>
</html>
