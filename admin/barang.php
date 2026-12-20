<?php
require_once __DIR__.'/../db_safe.php';
require_once '../koneksi.php';
require_once '../auth.php';

require_admin();

// Token keamanan form
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$pesan = '';
$error = '';

$edit_id = 0;
$kategori_id = '';
$nama_barang = '';
$deskripsi = '';
$harga_per_jam = '';
$harga_per_hari = '';
$stok = '';
$status_barang = 'tersedia';
$gambar_lama = '';

// Fungsi membersihkan output
function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Fungsi format rupiah
function rupiah(int|float|string $angka): string
{
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

// Fungsi upload gambar
function upload_gambar(?array $file): array
{
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return [null, null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return [null, 'Terjadi kesalahan saat mengunggah gambar.'];
    }

    // Maksimal ukuran gambar 3 MB
    if ($file['size'] > 3 * 1024 * 1024) {
        return [null, 'Ukuran gambar maksimal 3 MB.'];
    }

    // Memeriksa tipe file berdasarkan MIME
   $finfo = new finfo(FILEINFO_MIME_TYPE);
$mime = $finfo->file($file['tmp_name']);
unset($finfo);

    $format_diizinkan = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($format_diizinkan[$mime])) {
        return [null, 'Format gambar harus JPG, PNG, atau WEBP.'];
    }

    $ekstensi = $format_diizinkan[$mime];

    // Nama file dibuat secara acak
    $nama_file = bin2hex(random_bytes(16)) . '.' . $ekstensi;

    $folder_upload = __DIR__ . '/../uploads/barang/';

    if (!is_dir($folder_upload)) {
        return [null, 'Folder uploads/barang belum tersedia.'];
    }

    if (!move_uploaded_file(
        $file['tmp_name'],
        $folder_upload . $nama_file
    )) {
        return [null, 'Gagal menyimpan gambar ke folder upload.'];
    }

    return [$nama_file, null];
}

// Fungsi menghapus gambar lama
function hapus_gambar(?string $nama_file): void
{
    if (empty($nama_file)) {
        return;
    }

    $folder_upload = __DIR__ . '/../uploads/barang/';
    $path = $folder_upload . basename($nama_file);

    if (is_file($path)) {
        unlink($path);
    }
}

// Memproses form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $token = $_POST['csrf_token'] ?? '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {

        $error = 'Permintaan tidak valid. Silakan muat ulang halaman.';

    } else {

        $aksi = $_POST['aksi'] ?? '';

        // TAMBAH BARANG
        if ($aksi === 'tambah') {

            $kategori_id = (int)($_POST['kategori_id'] ?? 0);
            $nama_barang = trim($_POST['nama_barang'] ?? '');
            $deskripsi = trim($_POST['deskripsi'] ?? '');
            $harga_per_jam = $_POST['harga_per_jam'] ?? '';
            $harga_per_hari = $_POST['harga_per_hari'] ?? '';
            $stok = $_POST['stok'] ?? '';
            $status_barang = $_POST['status'] ?? 'tersedia';

            if (
                $kategori_id <= 0 ||
                $nama_barang === '' ||
                !is_numeric($harga_per_jam) ||
                !is_numeric($harga_per_hari) ||
                !ctype_digit((string)$stok) ||
                (float)$harga_per_jam < 0 ||
                (float)$harga_per_hari < 0 ||
                !in_array($status_barang, ['tersedia', 'nonaktif'], true)
            ) {
                $error = 'Periksa kembali data barang. Pastikan semua data wajib benar.';

            } else {

                // Memastikan kategori tersedia
                $cek_kategori = $conn->prepare(
                    "SELECT id FROM kategori WHERE id = ?"
                );

                $cek_kategori->bind_param("i", $kategori_id);
                $cek_kategori->execute();

                $kategori_valid = $cek_kategori->get_result()->num_rows > 0;
                $cek_kategori->close();

                if (!$kategori_valid) {
                    $error = 'Kategori yang dipilih tidak ditemukan.';

                } else {

                    [$gambar_baru, $error_upload] =
                        upload_gambar($_FILES['gambar'] ?? null);

                    if ($error_upload !== null) {

                        $error = $error_upload;

                    } else {

                        $stmt = $conn->prepare(
                            "INSERT INTO barang
                            (kategori_id, nama_barang, deskripsi,
                             harga_per_jam, harga_per_hari,
                             stok, gambar, status)
                            VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                        );

                        $harga_jam = (float)$harga_per_jam;
                        $harga_hari = (float)$harga_per_hari;
                        $jumlah_stok = (int)$stok;

                        $stmt->bind_param(
                            "issddiss",
                            $kategori_id,
                            $nama_barang,
                            $deskripsi,
                            $harga_jam,
                            $harga_hari,
                            $jumlah_stok,
                            $gambar_baru,
                            $status_barang
                        );

                        if ($stmt->execute()) {

                            header("Location: barang.php?status=tambah");
                            exit;

                        } else {

                            if ($gambar_baru !== null) {
                                hapus_gambar($gambar_baru);
                            }

                            $error = 'Gagal menambahkan barang. Periksa data.';
                        }

                        $stmt->close();
                    }
                }
            }
        }

        // EDIT BARANG
        elseif ($aksi === 'edit') {

            $id = (int)($_POST['id'] ?? 0);
            $kategori_id = (int)($_POST['kategori_id'] ?? 0);
            $nama_barang = trim($_POST['nama_barang'] ?? '');
            $deskripsi = trim($_POST['deskripsi'] ?? '');
            $harga_per_jam = $_POST['harga_per_jam'] ?? '';
            $harga_per_hari = $_POST['harga_per_hari'] ?? '';
            $stok = $_POST['stok'] ?? '';
            $status_barang = $_POST['status'] ?? 'tersedia';

            if (
                $id <= 0 ||
                $kategori_id <= 0 ||
                $nama_barang === '' ||
                !is_numeric($harga_per_jam) ||
                !is_numeric($harga_per_hari) ||
                !ctype_digit((string)$stok) ||
                (float)$harga_per_jam < 0 ||
                (float)$harga_per_hari < 0 ||
                !in_array($status_barang, ['tersedia', 'nonaktif'], true)
            ) {
                $error = 'Data barang tidak valid.';

            } else {

                // Mengambil gambar lama
                $stmt_lama = $conn->prepare(
                    "SELECT gambar FROM barang WHERE id = ?"
                );

                $stmt_lama->bind_param("i", $id);
                $stmt_lama->execute();

                $data_lama = $stmt_lama->get_result()->fetch_assoc();
                $stmt_lama->close();

                if (!$data_lama) {

                    $error = 'Barang tidak ditemukan.';

                } else {

                    $gambar_lama = $data_lama['gambar'];

                    // Memeriksa kategori
                    $cek_kategori = $conn->prepare(
                        "SELECT id FROM kategori WHERE id = ?"
                    );

                    $cek_kategori->bind_param("i", $kategori_id);
                    $cek_kategori->execute();

                    $kategori_valid = $cek_kategori->get_result()->num_rows > 0;
                    $cek_kategori->close();

                    if (!$kategori_valid) {

                        $error = 'Kategori tidak ditemukan.';

                    } else {

                        [$gambar_baru, $error_upload] =
                            upload_gambar($_FILES['gambar'] ?? null);

                        if ($error_upload !== null) {

                            $error = $error_upload;

                        } else {

                            // Jika tidak upload foto baru, gunakan foto lama
                            $gambar_final = $gambar_baru ?? $gambar_lama;

                            $stmt = $conn->prepare(
                                "UPDATE barang SET
                                    kategori_id = ?,
                                    nama_barang = ?,
                                    deskripsi = ?,
                                    harga_per_jam = ?,
                                    harga_per_hari = ?,
                                    stok = ?,
                                    gambar = ?,
                                    status = ?
                                 WHERE id = ?"
                            );

                            $harga_jam = (float)$harga_per_jam;
                            $harga_hari = (float)$harga_per_hari;
                            $jumlah_stok = (int)$stok;

                            $stmt->bind_param(
                                "issddissi",
                                $kategori_id,
                                $nama_barang,
                                $deskripsi,
                                $harga_jam,
                                $harga_hari,
                                $jumlah_stok,
                                $gambar_final,
                                $status_barang,
                                $id
                            );

                            if ($stmt->execute()) {

                                // Hapus foto lama setelah foto baru berhasil disimpan
                                if ($gambar_baru !== null) {
                                    hapus_gambar($gambar_lama);
                                }

                                header("Location: barang.php?status=edit");
                                exit;

                            } else {

                                if ($gambar_baru !== null) {
                                    hapus_gambar($gambar_baru);
                                }

                                $error = 'Gagal memperbarui barang. Periksa data.';
                            }

                            $stmt->close();
                        }
                    }
                }
            }
        }

        // HAPUS BARANG
        elseif ($aksi === 'hapus') {

            $id = (int)($_POST['id'] ?? 0);

            if ($id <= 0) {

                $error = 'ID barang tidak valid.';

            } else {

                $stmt = $conn->prepare(
                    "SELECT gambar FROM barang WHERE id = ?"
                );

                $stmt->bind_param("i", $id);
                $stmt->execute();

                $data = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$data) {

                    $error = 'Barang tidak ditemukan.';

                } else {

                    $stmt = $conn->prepare(
                        "DELETE FROM barang WHERE id = ?"
                    );

                    $stmt->bind_param("i", $id);

                    if ($stmt->execute()) {

                        hapus_gambar($data['gambar']);

                        header("Location: barang.php?status=hapus");
                        exit;

                    } else {

                        if ($stmt->errno === 1451) {
                            $error = 'Barang tidak dapat dihapus karena sudah digunakan dalam data penyewaan atau pengembalian.';
                        } else {
                            $error = 'Gagal menghapus barang.';
                        }
                    }

                    $stmt->close();
                }
            }
        }
    }
}

// Pesan berhasil
if (isset($_GET['status'])) {

    if ($_GET['status'] === 'tambah') {
        $pesan = 'Barang berhasil ditambahkan.';

    } elseif ($_GET['status'] === 'edit') {
        $pesan = 'Barang berhasil diperbarui.';

    } elseif ($_GET['status'] === 'hapus') {
        $pesan = 'Barang berhasil dihapus.';
    }
}

// Mengambil data untuk form edit
if (isset($_GET['edit'])) {

    $edit_id = (int)$_GET['edit'];

    $stmt = $conn->prepare(
        "SELECT * FROM barang WHERE id = ?"
    );

    $stmt->bind_param("i", $edit_id);
    $stmt->execute();

    $data_edit = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($data_edit) {

        $kategori_id = $data_edit['kategori_id'];
        $nama_barang = $data_edit['nama_barang'];
        $deskripsi = $data_edit['deskripsi'];
        $harga_per_jam = $data_edit['harga_per_jam'];
        $harga_per_hari = $data_edit['harga_per_hari'];
        $stok = $data_edit['stok'];
        $status_barang = $data_edit['status'];
        $gambar_lama = $data_edit['gambar'];

    } else {

        $edit_id = 0;
    }
}

// Mengambil kategori
$query_kategori = gr_db_result($conn, 
    "SELECT id, nama_kategori FROM kategori ORDER BY nama_kategori ASC"
);

// Mengambil seluruh barang
$query_barang = gr_db_result($conn, 
    "SELECT
        b.*,
        k.nama_kategori
     FROM barang b
     JOIN kategori k ON b.kategori_id = k.id
     ORDER BY b.id DESC"
);

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Manajemen Barang - GameRent</title>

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
            overflow-y: auto;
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

        .logout {
            color: #f87171 !important;
            margin-top: 30px;
        }

        .main-content {
            margin-left: 250px;
            padding: 30px;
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
        }

        .admin-name {
            color: #cbd5e1;
            font-size: 13px;
        }

        .admin-name span {
            color: #22c55e;
            font-weight: 600;
        }

        .content-card {
            background: #151f33;
            border: 1px solid #26344d;
            border-radius: 13px;
            padding: 25px;
            margin-bottom: 25px;
        }

        .content-card h5 {
            font-size: 16px;
            font-weight: 700;
            margin-bottom: 20px;
        }

        .form-label {
            color: #cbd5e1;
            font-size: 13px;
        }

        .form-control,
        .form-select {
            background: #0b1120;
            border: 1px solid #334155;
            color: white;
        }

        .form-control:focus,
        .form-select:focus {
            background: #0b1120;
            color: white;
            border-color: #22c55e;
            box-shadow: none;
        }

        .form-control::placeholder {
            color: #64748b;
        }

        .form-select option {
            background: #151f33;
            color: white;
        }

        .btn-save {
            background: #22c55e;
            color: #07111f;
            border: none;
            font-weight: 600;
            padding: 10px 20px;
        }

        .btn-save:hover {
            background: #16a34a;
            color: white;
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
            padding: 13px 8px;
        }

        .product-img {
            width: 65px;
            height: 55px;
            object-fit: cover;
            border-radius: 7px;
            background: #202d43;
        }

        .no-image {
            width: 65px;
            height: 55px;
            display: flex;
            justify-content: center;
            align-items: center;
            background: #202d43;
            border-radius: 7px;
            font-size: 22px;
        }

        .btn-edit {
            background: #1d4ed8;
            color: white;
            border: none;
            padding: 6px 11px;
            border-radius: 5px;
            font-size: 11px;
            text-decoration: none;
        }

        .btn-delete {
            background: #dc2626;
            color: white;
            border: none;
            padding: 6px 11px;
            border-radius: 5px;
            font-size: 11px;
        }

        .preview-image {
            width: 130px;
            height: 100px;
            object-fit: cover;
            border-radius: 8px;
            margin-top: 10px;
        }

        .stock-badge {
            background: #173b2a;
            color: #22c55e;
            padding: 5px 9px;
            border-radius: 5px;
        }

        @media (max-width: 768px) {

            .sidebar {
                position: static;
                width: 100%;
                height: auto;
            }

            .main-content {
                margin-left: 0;
                padding: 20px;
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
            <h4>Manajemen Barang</h4>
            <small class="text-secondary">
                Kelola perangkat gaming GameRent
            </small>
        </div>

        <div class="admin-name">
            Administrator:
            <span><?= e(current_user_name() ?? 'Admin') ?></span>
        </div>

    </div>


    <?php if ($pesan !== ''): ?>
        <div class="alert alert-success">
            <?= e($pesan) ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="alert alert-danger">
            <?= e($error) ?>
        </div>
    <?php endif; ?>


    <!-- FORM BARANG -->
    <section class="content-card">

        <h5>
            <?= $edit_id > 0 ? '✏️ Edit Barang' : '➕ Tambah Barang Baru' ?>
        </h5>

        <form method="POST" action="barang.php<?= $edit_id > 0 ? '?edit=' . $edit_id : '' ?>" enctype="multipart/form-data">

            <input type="hidden" name="csrf_token"
                value="<?= e($_SESSION['csrf_token']) ?>">

            <input type="hidden" name="aksi"
                value="<?= $edit_id > 0 ? 'edit' : 'tambah' ?>">

            <?php if ($edit_id > 0): ?>
                <input type="hidden" name="id"
                    value="<?= $edit_id ?>">
            <?php endif; ?>


            <div class="row g-3">

                <div class="col-md-6">

                    <label class="form-label">
                        Kategori Barang *
                    </label>

                    <select name="kategori_id" class="form-select" required>

                        <option value="">-- Pilih Kategori --</option>

                        <?php while ($kategori = $query_kategori->fetch_assoc()): ?>

                            <option
                                value="<?= (int)$kategori['id'] ?>"
                                <?= (string)$kategori_id === (string)$kategori['id'] ? 'selected' : '' ?>
                            >
                                <?= e($kategori['nama_kategori']) ?>
                            </option>

                        <?php endwhile; ?>

                    </select>

                </div>


                <div class="col-md-6">

                    <label class="form-label">
                        Nama Barang *
                    </label>

                    <input
                        type="text"
                        name="nama_barang"
                        class="form-control"
                        placeholder="Contoh: PlayStation 5"
                        maxlength="150"
                        value="<?= e($nama_barang) ?>"
                        required
                    >

                </div>


                <div class="col-12">

                    <label class="form-label">
                        Deskripsi Barang
                    </label>

                    <textarea
                        name="deskripsi"
                        class="form-control"
                        rows="3"
                        placeholder="Masukkan deskripsi barang"
                    ><?= e($deskripsi) ?></textarea>

                </div>


                <div class="col-md-4">

                    <label class="form-label">
                        Harga Sewa Per Jam *
                    </label>

                    <input
                        type="number"
                        name="harga_per_jam"
                        class="form-control"
                        min="0"
                        step="0.01"
                        value="<?= e($harga_per_jam) ?>"
                        required
                    >

                </div>


                <div class="col-md-4">

                    <label class="form-label">
                        Harga Sewa Per Hari *
                    </label>

                    <input
                        type="number"
                        name="harga_per_hari"
                        class="form-control"
                        min="0"
                        step="0.01"
                        value="<?= e($harga_per_hari) ?>"
                        required
                    >

                </div>


                <div class="col-md-4">

                    <label class="form-label">
                        Stok Barang *
                    </label>

                    <input
                        type="number"
                        name="stok"
                        class="form-control"
                        min="0"
                        step="1"
                        value="<?= e($stok) ?>"
                        required
                    >

                </div>


                <div class="col-md-6">

                    <label class="form-label">
                        Status Barang *
                    </label>

                    <select name="status" class="form-select" required>

                        <option value="tersedia"
                            <?= $status_barang === 'tersedia' ? 'selected' : '' ?>>
                            Tersedia
                        </option>

                        <option value="nonaktif"
                            <?= $status_barang === 'nonaktif' ? 'selected' : '' ?>>
                            Nonaktif
                        </option>

                    </select>

                </div>


                <div class="col-md-6">

                    <label class="form-label">
                        Foto Barang
                    </label>

                    <input
                        type="file"
                        name="gambar"
                        class="form-control"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                    >

                    <small class="text-secondary">
                        Format JPG, PNG, atau WEBP. Maksimal 3 MB.
                    </small>

                    <?php if ($edit_id > 0 && !empty($gambar_lama)): ?>

                        <div>
                            <small class="text-secondary d-block mt-2">
                                Foto saat ini:
                            </small>

                            <img
                                src="../uploads/barang/<?= e($gambar_lama) ?>"
                                class="preview-image"
                                alt="Foto barang saat ini"
                            >
                        </div>

                    <?php endif; ?>

                </div>

            </div>


            <div class="mt-4">

                <button type="submit" class="btn btn-save">

                    <?= $edit_id > 0 ? 'Simpan Perubahan' : 'Tambah Barang' ?>

                </button>

                <?php if ($edit_id > 0): ?>

                    <a href="barang.php" class="btn btn-secondary ms-2">
                        Batal
                    </a>

                <?php endif; ?>

            </div>

        </form>

    </section>


    <!-- TABEL BARANG -->
    <section class="content-card">

        <h5>📦 Daftar Barang GameRent</h5>

        <div class="table-responsive">

            <table class="table table-hover">

                <thead>

                    <tr>
                        <th>No.</th>
                        <th>Foto</th>
                        <th>Nama Barang</th>
                        <th>Kategori</th>
                        <th>Harga/Jam</th>
                        <th>Harga/Hari</th>
                        <th>Stok</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>

                </thead>

                <tbody>

                    <?php if ($query_barang && $query_barang->num_rows > 0): ?>

                        <?php $no = 1; ?>

                        <?php while ($barang = $query_barang->fetch_assoc()): ?>

                            <tr>

                                <td><?= $no++ ?></td>

                                <td>

                                    <?php if (!empty($barang['gambar'])): ?>

                                        <img
                                            src="../uploads/barang/<?= e($barang['gambar']) ?>"
                                            class="product-img"
                                            alt="<?= e($barang['nama_barang']) ?>"
                                        >

                                    <?php else: ?>

                                        <div class="no-image">
                                            🎮
                                        </div>

                                    <?php endif; ?>

                                </td>

                                <td>
                                    <?= e($barang['nama_barang']) ?>
                                </td>

                                <td>
                                    <?= e($barang['nama_kategori']) ?>
                                </td>

                                <td>
                                    <?= rupiah($barang['harga_per_jam']) ?>
                                </td>

                                <td>
                                    <?= rupiah($barang['harga_per_hari']) ?>
                                </td>

                                <td>
                                    <span class="stock-badge">
                                        <?= number_format($barang['stok']) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= e(ucfirst($barang['status'])) ?>
                                </td>

                                <td>

                                    <div class="d-flex gap-2">

                                        <a
                                            href="barang.php?edit=<?= (int)$barang['id'] ?>"
                                            class="btn-edit"
                                        >
                                            Edit
                                        </a>
                                        <a href="produk_v6.php#produk-<?=(int)$barang['id']?>" class="btn-edit">Detail spesifikasi</a>

                                        <form
                                            method="POST"
                                            action="barang.php"
                                            onsubmit="return confirm('Yakin ingin menghapus barang ini?')"
                                        >

                                            <input
                                                type="hidden"
                                                name="csrf_token"
                                                value="<?= e($_SESSION['csrf_token']) ?>"
                                            >

                                            <input
                                                type="hidden"
                                                name="aksi"
                                                value="hapus"
                                            >

                                            <input
                                                type="hidden"
                                                name="id"
                                                value="<?= (int)$barang['id'] ?>"
                                            >

                                            <button
                                                type="submit"
                                                class="btn-delete"
                                            >
                                                Hapus
                                            </button>

                                        </form>

                                    </div>

                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="9" class="text-center py-4">
                                Belum ada data barang.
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
