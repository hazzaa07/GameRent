<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/koneksi.php';

// Jika pengguna sudah login, arahkan ke dashboard
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard_admin.php");
    } else {
        header("Location: customer/dashboard_cs.php");
    }
    exit;
}

$nama = "";
$no_telepon = "";
$email = "";
$alamat = "";
$error = "";
$success = "";

// Proses pendaftaran
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    FormToken::verify('register');

    foreach (['nama','email','alamat','no_telepon','password','konfirmasi_password'] as $field) {
        if (!is_string($_POST[$field] ?? '')) {
            http_response_code(400);
            exit('Format formulir tidak valid.');
        }
    }
    // Mengambil data dari form
    $nama = trim($_POST['nama'] ?? "");
    $no_telepon = trim($_POST['no_telepon'] ?? "");
    $email = (is_string($_POST['email'] ?? null) ? trim($_POST['email']) : "");
    $alamat = trim($_POST['alamat'] ?? "");
    $password = $_POST['password'] ?? "";
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? "";

    // Validasi data
    if (
        $nama === "" ||
        $no_telepon === "" ||
        $email === "" ||
        $password === "" ||
        $konfirmasi_password === ""
    ) {
        $error = "Nama, email, nomor HP, dan password wajib diisi.";

    } elseif (mb_strlen($nama) > 100 || mb_strlen($alamat) > 1000 || strpos($password, chr(0)) !== false) {
        $error = "Periksa nama (maksimal 100 karakter), alamat (maksimal 1000 karakter), dan password.";
    } elseif (!preg_match('/^[0-9]{10,15}$/', $no_telepon)) {
        $error = "Nomor HP harus terdiri dari 10 sampai 15 angka.";

    } elseif (strlen($email) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid.";

    } elseif (strlen($password) < 8 || strlen($password) > 72) {
        $error = "Password harus sepanjang 8–72 byte.";

    } elseif ($password !== $konfirmasi_password) {
        $error = "Konfirmasi password tidak sama.";

    } else {

        // Memeriksa apakah nomor HP sudah terdaftar
        $stmt = $conn->prepare(
            "SELECT id FROM users WHERE no_telepon = ? LIMIT 1"
        );

        $stmt->bind_param("s", $no_telepon);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $error = "Nomor HP sudah terdaftar. Gunakan nomor lain.";
        }

        $stmt->close();

        // Memeriksa email yang akan digunakan untuk login
        if ($error === "") {

            $stmt = $conn->prepare(
                "SELECT id FROM users WHERE email = ? LIMIT 1"
            );

            $stmt->bind_param("s", $email);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows > 0) {
                $error = "Email sudah digunakan oleh akun lain.";
            }

            $stmt->close();
        }

        // Jika semua validasi berhasil, simpan akun
        if ($error === "") {

            $password_hash = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $role = "customer";

            $stmt = $conn->prepare(
                "INSERT INTO users
                (nama, email, password, no_telepon, alamat, role)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssssss",
                $nama,
                $email,
                $password_hash,
                $no_telepon,
                $alamat,
                $role
            );

            try {
                $tersimpan = $stmt->execute();
            } catch (mysqli_sql_exception $ex) {
                $tersimpan = false;
                if ((int)$ex->getCode() === 1062) {
                    $error = "Email atau nomor HP sudah terdaftar.";
                } else {
                    error_log('GameRent: gagal menyimpan registrasi.');
                }
            }

            if ($tersimpan) {
                require_once __DIR__.'/email_common.php';
                gr_mail_send($email, $nama, 'Selamat datang!', 'Akun GameRent kamu berhasil dibuat.');
                $success = "Pendaftaran berhasil! Silakan login menggunakan email dan password.";
                
                // Kosongkan form setelah berhasil
                $nama = "";
                $no_telepon = "";
                $email = "";
                $alamat = "";

            } else {
                if ($error === "") $error = "Pendaftaran gagal. Silakan coba kembali.";
            }

            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Daftar Akun - GameRent</title>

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
            background: #0b1411;
            color: #fff;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 15px;
        }

        .register-container {
            width: 100%;
            max-width: 520px;
            background: #142820;
            border: 1px solid #26344d;
            border-radius: 18px;
            padding: 35px;
        }

        .brand {
            text-align: center;
            margin-bottom: 25px;
        }

        .brand a {
            color: #22c55e;
            text-decoration: none;
            font-size: 28px;
            font-weight: 800;
        }

        .brand p {
            color: #94a3b8;
            font-size: 13px;
            margin-top: 8px;
        }

        h2 {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .subtitle {
            color: #94a3b8;
            font-size: 13px;
            margin-bottom: 25px;
        }

        .form-label {
            color: #cbd5e1;
            font-size: 13px;
            font-weight: 500;
        }

        .form-control {
            background: #0b1411;
            border: 1px solid #334155;
            color: #fff;
            padding: 12px 14px;
            border-radius: 8px;
        }

        .form-control:focus {
            background: #0b1411;
            color: #fff;
            border-color: #22c55e;
            box-shadow: 0 0 0 0.2rem rgba(34,197,94,.15);
        }

        .form-control::placeholder {
            color: #64748b;
        }

        .form-text {
            color: #94a3b8;
            font-size: 11px;
        }

        .btn-register {
            width: 100%;
            padding: 13px;
            background: #22c55e;
            color: #082316;
            border: none;
            border-radius: 8px;
            font-weight: 700;
            margin-top: 10px;
        }

        .btn-register:hover {
            background: #16a34a;
            color: white;
        }

        .login-link {
            text-align: center;
            color: #94a3b8;
            font-size: 13px;
            margin-top: 22px;
        }

        .login-link a {
            color: #22c55e;
            text-decoration: none;
            font-weight: 600;
        }

        .back-link {
            display: block;
            text-align: center;
            margin-top: 18px;
            color: #94a3b8;
            text-decoration: none;
            font-size: 12px;
        }

        .back-link:hover {
            color: #22c55e;
        }

        @media (max-width: 576px) {
            .register-container {
                padding: 25px 20px;
            }
        }
    </style>
</head>

<body>

<div class="register-container">

    <div class="brand">
        <a href="index.php"><img src="assets/images/gamerent-logo.webp?v=4" alt="GameRent — Rental Gaming Equipment" style="display:block;width:100%;max-width:230px;height:auto;object-fit:contain;margin:0 auto;" /></a>
        <p>Rental Gaming Equipment</p>
    </div>

    <h2>Buat Akun Baru</h2>

    <p class="subtitle">
        Daftar sekarang untuk mulai menyewa perangkat gaming.
    </p>

    <?php if ($error !== ""): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if ($success !== ""): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($success) ?>
            <br>
            <a href="login.php" class="alert-link">
                Login sekarang
            </a>
        </div>
    <?php endif; ?>

    <form method="POST" action=""><input type="hidden" name="csrf" value="<?= FormToken::create('register') ?>">

        <div class="mb-3">
            <label class="form-label">Nama Lengkap *</label>

            <input
                type="text"
                name="nama"
                class="form-control"
                placeholder="Masukkan nama lengkap"
                value="<?= htmlspecialchars($nama) ?>"
                maxlength="100"
                required
            >
        </div>

        <div class="mb-3">
            <label class="form-label">Email *</label>

            <input
                type="email"
                name="email"
                class="form-control"
                placeholder="nama@email.com"
                value="<?= htmlspecialchars($email) ?>"
                maxlength="100"
                autocomplete="email"
                required
            >
            <div class="form-text">Gunakan email aktif untuk login dan notifikasi GameRent.</div>
        </div>

        <div class="mb-3">
            <label class="form-label">Nomor HP *</label>

            <input
                type="tel"
                name="no_telepon"
                class="form-control"
                placeholder="Contoh: 081234567890"
                value="<?= htmlspecialchars($no_telepon) ?>"
                pattern="[0-9]{10,15}"
                maxlength="15"
                required
            >

            <div class="form-text">
                Nomor HP digunakan sebagai kontak penyewaan, bukan untuk login.
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Alamat</label>

            <textarea
                name="alamat"
                class="form-control"
                rows="2"
                placeholder="Masukkan alamat lengkap"
            ><?= htmlspecialchars($alamat) ?></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Password *</label>

            <input
                type="password"
                name="password"
                class="form-control"
                placeholder="Minimal 8 karakter"
                minlength="8"
                required
            >
        </div>

        <div class="mb-3">
            <label class="form-label">Konfirmasi Password *</label>

            <input
                type="password"
                name="konfirmasi_password"
                class="form-control"
                placeholder="Masukkan ulang password"
                minlength="8"
                required
            >
        </div>

        <button type="submit" class="btn-register">
            Daftar Sekarang
        </button>

    </form>

    <div class="login-link">
        Sudah memiliki akun?
        <a href="login.php">Login di sini</a>
    </div>

    <a href="index.php" class="back-link">
        ← Kembali ke halaman utama
    </a>

</div>

</body>
</html>
