<?php
require_once __DIR__ . '/auth.php';

// Memeriksa apakah pengguna sudah login
if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') {
        header("Location: admin/dashboard_admin.php");
        exit;
    } else {
        header("Location: customer/dashboard_cs.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GameRent - Rental Gaming Equipment</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Google Fonts -->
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
            color: #ffffff;
        }

        .navbar {
            background: #10251d;
            padding: 18px 0;
        }

        .navbar-brand {
            font-size: 25px;
            font-weight: 800;
            color: #22c55e !important;
        }

        .navbar-nav .nav-link {
            color: #cbd5e1;
            margin: 0 10px;
            font-size: 14px;
        }

        .navbar-nav .nav-link:hover {
            color: #22c55e;
        }

        .btn-login {
            border: 1px solid #22c55e;
            color: #22c55e;
            border-radius: 8px;
            padding: 9px 22px;
        }

        .btn-register {
            background: #22c55e;
            color: #082316;
            border-radius: 8px;
            padding: 10px 22px;
            font-weight: 600;
        }

        .btn-register:hover {
            background: #16a34a;
            color: white;
        }

        .hero {
            min-height: 620px;
            display: flex;
            align-items: center;
            background:
                linear-gradient(90deg, rgba(8,24,17,0.98), rgba(8,24,17,0.65)),
                url('https://images.unsplash.com/photo-1593305841991-05c297ba4575?q=80&w=1600')
                center/cover;
        }

        .hero-content {
            max-width: 650px;
            padding: 80px 0;
        }

        .hero-label {
            color: #22c55e;
            font-size: 14px;
            font-weight: 600;
            letter-spacing: 2px;
            margin-bottom: 20px;
        }

        .hero h1 {
            font-size: 52px;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 25px;
        }

        .hero h1 span {
            color: #22c55e;
        }

        .hero p {
            color: #cbd5e1;
            line-height: 1.8;
            margin-bottom: 30px;
        }

        .btn-main {
            display: inline-block;
            background: #22c55e;
            color: #082316;
            padding: 14px 28px;
            text-decoration: none;
            border-radius: 8px;
            font-weight: 700;
            margin-right: 10px;
        }

        .btn-main:hover {
            background: #16a34a;
            color: white;
        }

        .btn-outline {
            display: inline-block;
            border: 1px solid #94a3b8;
            color: white;
            padding: 14px 28px;
            text-decoration: none;
            border-radius: 8px;
        }

        .btn-outline:hover {
            background: white;
            color: #0b1411;
        }

        .section {
            padding: 80px 0;
        }

        .section-title {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 15px;
        }

        .section-description {
            color: #94a3b8;
            margin-bottom: 45px;
        }

        .feature-card {
            background: #142820;
            border: 1px solid #26344d;
            border-radius: 14px;
            padding: 30px;
            height: 100%;
            transition: 0.3s;
        }

        .feature-card:hover {
            transform: translateY(-7px);
            border-color: #22c55e;
        }

        .feature-icon {
            font-size: 35px;
            margin-bottom: 20px;
        }

        .feature-card h5 {
            font-weight: 600;
            margin-bottom: 12px;
        }

        .feature-card p {
            color: #94a3b8;
            font-size: 14px;
            line-height: 1.8;
        }

        .cta {
            background: #142820;
            border-radius: 18px;
            padding: 55px 25px;
            text-align: center;
        }

        .cta h2 {
            font-weight: 700;
            margin-bottom: 15px;
        }

        .cta p {
            color: #94a3b8;
            margin-bottom: 25px;
        }

        footer {
            background: #08110d;
            padding: 25px 0;
            color: #94a3b8;
            font-size: 13px;
            text-align: center;
        }

        @media (max-width: 768px) {
            .hero h1 {
                font-size: 37px;
            }

            .hero {
                min-height: 550px;
            }

            .navbar-nav {
                padding-top: 15px;
            }
        }
    </style>
</head>

<body>

<!-- NAVBAR -->
<nav class="navbar navbar-expand-lg navbar-dark">
    <div class="container">

        <a class="navbar-brand" href="index.php">
            <img src="assets/images/gamerent-logo.webp?v=4" alt="GameRent — Rental Gaming Equipment" style="display:block;width:100%;max-width:200px;height:auto;object-fit:contain;" />
        </a>

        <button class="navbar-toggler" type="button"
                data-bs-toggle="collapse"
                data-bs-target="#navbarMenu">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="navbarMenu">

            <ul class="navbar-nav mx-auto">
                <li class="nav-item">
                    <a class="nav-link" href="index.php">Beranda</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="#layanan">Layanan</a>
                </li>

                <li class="nav-item">
                    <a class="nav-link" href="#tentang">Tentang Kami</a>
                </li>
            </ul>

            <div class="d-flex gap-2 mt-3 mt-lg-0">
                <a href="login.php" class="btn btn-login">
                    Login
                </a>

                <a href="register.php" class="btn btn-register">
                    Daftar
                </a>
            </div>

        </div>
    </div>
</nav>


<!-- HERO SECTION -->
<section class="hero">
    <div class="container">

        <div class="hero-content">

            <div class="hero-label">
                RENTAL GAMING EQUIPMENT
            </div>

            <h1>
                Nikmati Pengalaman Gaming
                <span>Tanpa Batas.</span>
            </h1>

            <p>
                Sewa berbagai perangkat gaming favoritmu dengan mudah
                dan praktis. Mulai dari PlayStation, controller,
                monitor, hingga perlengkapan gaming lainnya.
                Pilih perangkat dan tentukan durasi penyewaan sesuai kebutuhanmu.
            </p>

            <a href="register.php" class="btn-main">
                Mulai Sewa Sekarang →
            </a>

            <a href="#layanan" class="btn-outline">
                Pelajari Layanan
            </a>

        </div>

    </div>
</section>


<!-- LAYANAN -->
<section class="section" id="layanan">
    <div class="container">

        <div class="text-center">
            <h2 class="section-title">
                Kenapa Memilih GameRent?
            </h2>

            <p class="section-description">
                Solusi praktis untuk memenuhi kebutuhan gaming kamu.
            </p>
        </div>

        <div class="row g-4">

            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">🎮</div>

                    <h5>Perangkat Berkualitas</h5>

                    <p>
                        Tersedia berbagai pilihan perangkat gaming
                        yang siap digunakan untuk kebutuhan bermainmu.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">⏱️</div>

                    <h5>Durasi Fleksibel</h5>

                    <p>
                        Pilih durasi penyewaan berdasarkan jam
                        atau hari sesuai kebutuhan dan anggaranmu.
                    </p>
                </div>
            </div>

            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">💳</div>

                    <h5>Pembayaran Mudah</h5>

                    <p>
                        Nikmati proses pembayaran digital
                        melalui sistem pembayaran yang terintegrasi.
                    </p>
                </div>
            </div>

        </div>
    </div>
</section>


<!-- TENTANG KAMI -->
<section class="section" id="tentang">
    <div class="container">

        <div class="cta">

            <h2>
                Siap Memulai Pengalaman Gaming?
            </h2>

            <p>
                Bergabung dengan GameRent dan temukan perangkat
                gaming yang sesuai dengan kebutuhanmu.
            </p>

            <a href="register.php" class="btn-main">
                Buat Akun Sekarang →
            </a>

        </div>

    </div>
</section>


<!-- FOOTER -->
<footer>
    <div class="container">
        <p class="mb-0">
            &copy; <?php echo date("Y"); ?> GameRent.
            All Rights Reserved.
        </p>
    </div>
</footer>


<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>
