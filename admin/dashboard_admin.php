<?php
require_once __DIR__.'/../db_safe.php';
require_once '../koneksi.php';
require_once '../auth.php';

require_admin();

// Mengambil data admin
$nama_admin = current_user_name();

// Menghitung total barang
$query_barang = gr_db_result($conn, 
    "SELECT COUNT(*) AS total FROM barang"
);
$total_barang = $query_barang->fetch_assoc()['total'];

// Menghitung total customer
$query_customer = gr_db_result($conn, 
    "SELECT COUNT(*) AS total
     FROM users
     WHERE role = 'customer'"
);
$total_customer = $query_customer->fetch_assoc()['total'];

// Menghitung total penyewaan
$query_penyewaan = gr_db_result($conn, 
    "SELECT COUNT(*) AS total FROM penyewaan"
);
$total_penyewaan = $query_penyewaan->fetch_assoc()['total'];

// Menghitung penyewaan menunggu pembayaran
$query_pending = gr_db_result($conn, 
    "SELECT COUNT(*) AS total
     FROM penyewaan
     WHERE status = 'menunggu_pembayaran'"
);
$total_pending = $query_pending->fetch_assoc()['total'];

// Menghitung total pendapatan dari pembayaran berhasil
$query_pendapatan = gr_db_result($conn, 
    "SELECT COALESCE(SUM(jumlah_bayar), 0) AS total
     FROM pembayaran
     WHERE status_pembayaran = 'berhasil'"
);
$total_pendapatan = $query_pendapatan->fetch_assoc()['total'];

// Mengambil 5 penyewaan terbaru
$query_terbaru = gr_db_result($conn, 
    "SELECT
        p.kode_sewa,
        u.nama,
        p.mulai_sewa,
        p.selesai_sewa,
        p.total_harga,
        p.status
     FROM penyewaan p
     JOIN users u ON p.user_id = u.id
     ORDER BY p.created_at DESC
     LIMIT 5"
);

function rupiah($angka)
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function status_badge($status)
{
    $daftar_status = [
        'menunggu_pembayaran' => 'warning',
        'diproses' => 'info',
        'sedang_disewa' => 'primary',
        'selesai' => 'success',
        'dibatalkan' => 'danger',
        'expired' => 'secondary'
    ];

    $warna = $daftar_status[$status] ?? 'secondary';

    return '<span class="badge text-bg-' . $warna . '">'
        . htmlspecialchars(ucwords(str_replace('_', ' ', $status)))
        . '</span>';
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Dashboard Admin - GameRent</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #0b1120;
            color: #fff;
        }

        .sidebar {
            width: 250px;
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background: #111a2e;
            padding: 25px 18px;
            border-right: 1px solid #26344d;
            z-index: 1000;
        }

        .brand {
            font-size: 25px;
            font-weight: 800;
            color: #22c55e;
            margin-bottom: 35px;
        }

        .menu-label {
            color: #64748b;
            font-size: 11px;
            font-weight: 600;
            margin: 20px 10px 12px;
            letter-spacing: 1px;
        }

        .sidebar a {
            display: block;
            text-decoration: none;
            color: #94a3b8;
            padding: 12px 14px;
            border-radius: 8px;
            font-size: 13px;
            margin-bottom: 7px;
        }

        .sidebar a:hover,
        .sidebar a.active {
            background: #173b2a;
            color: #22c55e;
        }

        .main-content {
            margin-left: 250px;
            padding: 30px;
        }

        .topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 35px;
            gap: 15px;
        }

        .topbar h4 {
            font-size: 22px;
            font-weight: 700;
        }

        .admin-info {
            color: #cbd5e1;
            font-size: 13px;
        }

        .admin-info span {
            color: #22c55e;
            font-weight: 600;
        }

        .welcome {
            background: linear-gradient(120deg, #14532d, #166534);
            padding: 28px;
            border-radius: 15px;
            margin-bottom: 30px;
        }

        .welcome h3 {
            font-weight: 700;
            margin-bottom: 8px;
        }

        .welcome p {
            color: #dcfce7;
            font-size: 13px;
            margin: 0;
        }

        .stat-card {
            background: #151f33;
            border: 1px solid #26344d;
            padding: 23px;
            border-radius: 13px;
            height: 100%;
        }

        .stat-card .label {
            color: #94a3b8;
            font-size: 12px;
            margin-bottom: 13px;
        }

        .stat-card h3 {
            font-size: 26px;
            font-weight: 700;
            margin: 0;
        }

        .stat-icon {
            font-size: 27px;
            margin-bottom: 12px;
        }

        .table-container {
            background: #151f33;
            border: 1px solid #26344d;
            border-radius: 13px;
            padding: 22px;
            margin-top: 30px;
        }

        .table-container h5 {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 20px;
        }

        .table {
            --bs-table-bg: transparent;
            --bs-table-color: #cbd5e1;
            --bs-table-border-color: #26344d;
            font-size: 12px;
            vertical-align: middle;
        }

        .table th {
            color: #94a3b8;
            font-weight: 500;
        }

        .table td {
            padding: 14px 8px;
        }

        .logout {
            color: #f87171 !important;
            margin-top: 30px;
        }

        .logout:hover {
            background: #451a1a !important;
        }

        @media (max-width: 992px) {
            .sidebar {
                width: 200px;
            }

            .main-content {
                margin-left: 200px;
                padding: 20px;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                position: static;
                width: 100%;
                height: auto;
            }

            .main-content {
                margin-left: 0;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }
        }
    </style>
<link rel="stylesheet" href="../assets/css/admin-dark.css?v=1">
</head>

<body class="gr-admin">

<!-- SIDEBAR -->
<?php require __DIR__."/sidebar_admin.php"; ?>


<!-- MAIN CONTENT -->
<main class="main-content">

    <div class="topbar">

        <div>
            <h4>Dashboard Admin</h4>
            <small class="text-secondary">
                Ringkasan aktivitas GameRent
            </small>
        </div>

        <div class="admin-info">
            Administrator:
            <span>
                <?= htmlspecialchars($nama_admin ?? 'Admin') ?>
            </span>
        </div>

    </div>


    <!-- WELCOME -->
    <section class="welcome">

        <h3>
            Selamat datang, <?= htmlspecialchars($nama_admin ?? 'Admin') ?>!
        </h3>

        <p>
            Kelola penyewaan perangkat gaming GameRent
            melalui dashboard administrator.
        </p>

    </section>


    <!-- STATISTIK -->
    <div class="row g-4 gr-stats">

        <div class="col-sm-6 col-xl-4">
            <div class="stat-card">
                <div class="stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2 2 7v10l10 5 10-5V7z M2 7l10 5 10-5 M12 12v10 M7 4.5l10 5"/></svg></div>
                <div class="label">Total Barang</div>
                <h3><?= number_format($total_barang) ?></h3>
            </div>
        </div>

        <div class="col-sm-6 col-xl-4">
            <div class="stat-card">
                <div class="stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 21v-2a6 6 0 0 0-12 0v2 M9 3a4 4 0 1 0 .01 8A4 4 0 0 0 9 3 M16 4a4 4 0 0 1 0 7 M17 14q5 1 5 7"/></svg></div>
                <div class="label">Total Customer</div>
                <h3><?= number_format($total_customer) ?></h3>
            </div>
        </div>

        <div class="col-sm-6 col-xl-4">
            <div class="stat-card">
                <div class="stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 4h5v3h6V4h5v18H4z M9 4V2h6v2 M8 12h8 M8 16h5"/></svg></div>
                <div class="label">Total Penyewaan</div>
                <h3><?= number_format($total_penyewaan) ?></h3>
            </div>
        </div>

        <div class="col-sm-6 col-xl-4">
            <div class="stat-card">
                <div class="stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 2a10 10 0 1 0 .01 20A10 10 0 0 0 12 2 M12 6v6l4 2"/></svg></div>
                <div class="label">Menunggu Pembayaran</div>
                <h3><?= number_format($total_pending) ?></h3>
            </div>
        </div>

        <div class="col-sm-6 col-xl-8">
            <div class="stat-card">
                <div class="stat-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18v15H3V6q0-3 3-3h12v3 M21 11h-6v5h6"/></svg></div>
                <div class="label">Total Pembayaran Berhasil</div>
                <h3><?= rupiah($total_pendapatan) ?></h3>
            </div>
        </div>

    </div>


    <!-- PENYEWAAN TERBARU -->
    <section class="table-container">

        <h5>Penyewaan terbaru</h5>

        <div class="table-responsive">

            <table class="table table-hover">

                <thead>
                    <tr>
                        <th>Kode Sewa</th>
                        <th>Customer</th>
                        <th>Mulai Sewa</th>
                        <th>Selesai Sewa</th>
                        <th>Total Harga</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($query_terbaru && $query_terbaru->num_rows > 0): ?>

                        <?php while ($row = $query_terbaru->fetch_assoc()): ?>

                            <tr>
                                <td>
                                    <?= htmlspecialchars($row['kode_sewa']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['nama']) ?>
                                </td>

                                <td>
                                    <?= date('d-m-Y H:i', strtotime($row['mulai_sewa'])) ?>
                                </td>

                                <td>
                                    <?= date('d-m-Y H:i', strtotime($row['selesai_sewa'])) ?>
                                </td>

                                <td>
                                    <?= rupiah($row['total_harga']) ?>
                                </td>

                                <td>
                                    <?= status_badge($row['status']) ?>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6" class="text-center py-4">
                                Belum ada data penyewaan.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</main>

</body>
</html>
