
<?php
// ==========================================
// 1. MEMULAI SESSION
// ==========================================

session_start();

// ==========================================
// 2. KONEKSI DATABASE
// ==========================================

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';   // token CSRF untuk logout

// ==========================================
// 3. MEMERIKSA STATUS LOGIN
// ==========================================

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// Mengambil data pengguna yang sedang login
$user = $_SESSION['user'];

$id_user = (int) $user['id_user'];
$nama_user = $user['nama'] ?? 'Pengguna';
$email_user = $user['email'] ?? '';

// Pesan sukses setelah menambah properti
$flash = isset($_GET['sukses']) ? 'Properti berhasil ditambahkan dan sudah tampil di katalog.' : '';

// Hanya pengguna biasa yang boleh masuk dashboard ini
if (($user['role'] ?? '') !== 'user') {
    header("Location: index.php");
    exit;
}

// ==========================================
// 4. MENGHITUNG SELURUH PROPERTI
// ==========================================

$stmtTotal = $pdo->prepare("
    SELECT COUNT(*)
    FROM properties
    WHERE id_user = :id_user
");

$stmtTotal->execute([
    'id_user' => $id_user
]);

$totalProperti = (int) $stmtTotal->fetchColumn();

// ==========================================
// 5. MENGHITUNG PROPERTI AKTIF
// ==========================================

$stmtAktif = $pdo->prepare("
    SELECT COUNT(*)
    FROM properties
    WHERE id_user = :id_user
    AND status = 'active'
");

$stmtAktif->execute([
    'id_user' => $id_user
]);

$totalAktif = (int) $stmtAktif->fetchColumn();

// ==========================================
// 6. MENGHITUNG PROPERTI MENUNGGU PERSETUJUAN
// ==========================================

$stmtPending = $pdo->prepare("
    SELECT COUNT(*)
    FROM properties
    WHERE id_user = :id_user
    AND status = 'pending'
");

$stmtPending->execute([
    'id_user' => $id_user
]);

$totalPending = (int) $stmtPending->fetchColumn();

// ==========================================
// 7. MENGHITUNG PROPERTI DITOLAK
// ==========================================

$stmtRejected = $pdo->prepare("
    SELECT COUNT(*)
    FROM properties
    WHERE id_user = :id_user
    AND status = 'rejected'
");

$stmtRejected->execute([
    'id_user' => $id_user
]);

$totalRejected = (int) $stmtRejected->fetchColumn();

// ==========================================
// 8. MENGHITUNG PROPERTI FAVORIT
// ==========================================

$stmtFavorit = $pdo->prepare("
    SELECT COUNT(*)
    FROM favorites
    WHERE id_user = :id_user
");

$stmtFavorit->execute([
    'id_user' => $id_user
]);

$totalFavorit = (int) $stmtFavorit->fetchColumn();

// ==========================================
// 9. MENGAMBIL 5 PROPERTI TERBARU MILIK USER
// ==========================================

$stmtProperti = $pdo->prepare("
    SELECT
        p.id_property,
        p.judul,
        p.harga,
        p.lokasi,
        p.tipe_transaksi,
        p.status,
        p.created_at,
        c.nama_kategori,

        (
            SELECT pi.nama_file
            FROM property_images pi
            WHERE pi.id_property = p.id_property
            ORDER BY pi.urutan_foto ASC, pi.id_image ASC
            LIMIT 1
        ) AS foto

    FROM properties p

    LEFT JOIN categories c
        ON p.id_category = c.id_category

    WHERE p.id_user = :id_user

    ORDER BY p.created_at DESC

    LIMIT 5
");

$stmtProperti->execute([
    'id_user' => $id_user
]);

$propertiTerbaru = $stmtProperti->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// 10. FUNGSI KEAMANAN OUTPUT
// ==========================================

function e($value) {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// ==========================================
// 11. FUNGSI FORMAT RUPIAH
// ==========================================

function rupiah($angka) {
    return 'Rp ' . number_format(
        (float) $angka,
        0,
        ',',
        '.'
    );
}

// ==========================================
// 12. FUNGSI STATUS PROPERTI
// ==========================================

function statusLabel($status) {

    switch ($status) {

        case 'active':
            return 'Aktif';

        case 'pending':
            return 'Menunggu';

        case 'rejected':
            return 'Ditolak';

        case 'archived':
            return 'Diarsipkan';

        default:
            return 'Tidak diketahui';
    }
}

?>
<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Dashboard Pengguna | Sora Home</title>

    <style>

        /* ==================================
           1. GLOBAL
        ================================== */

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f4f7fc;
            color: #243247;
        }

        a {
            text-decoration: none;
        }

        /* ==================================
           2. LAYOUT UTAMA
        ================================== */

        .dashboard {
            display: flex;
            min-height: 100vh;
        }

        /* ==================================
           3. SIDEBAR
        ================================== */

        .sidebar {
            width: 255px;
            background: #ffffff;
            padding: 28px 18px;
            border-right: 1px solid #e8edf5;
            display: flex;
            flex-direction: column;
            flex-shrink: 0;
        }

        .logo {
            font-size: 25px;
            font-weight: bold;
            color: #2563a6;
            padding: 0 12px;
            margin-bottom: 45px;
        }

        .menu-title {
            font-size: 11px;
            color: #94a3b8;
            font-weight: bold;
            padding: 0 12px;
            margin-bottom: 15px;
            letter-spacing: 1px;
        }

        .menu {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .menu a {
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 13px 14px;
            border-radius: 9px;
            color: #64748b;
            font-size: 14px;
            font-weight: 600;
            transition: 0.3s;
        }

        .menu a:hover,
        .menu a.active {
            background: #eaf3ff;
            color: #2563a6;
        }

        .menu-icon {
            font-size: 19px;
            width: 23px;
            text-align: center;
        }

        .sidebar-bottom {
            margin-top: auto;
            padding-top: 30px;
        }

        .logout {
            color: #dc5555 !important;
        }

        .logout:hover {
            background: #fff0f0 !important;
        }

        .logout-form {
            width: 100%;
            margin: 0;
        }

        .menu button {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 13px;
            padding: 13px 14px;
            border: none;
            background: none;
            border-radius: 9px;
            color: #64748b;
            font-family: inherit;
            font-size: 14px;
            font-weight: 600;
            text-align: left;
            cursor: pointer;
            transition: 0.3s;
        }

        /* ==================================
           4. MAIN CONTENT
        ================================== */

        .main-content {
            flex: 1;
            min-width: 0;
            padding: 30px 38px;
        }

        /* ==================================
           5. TOPBAR
        ================================== */

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px;
            margin-bottom: 40px;
        }

        .topbar h2 {
            font-size: 23px;
        }

        .topbar p {
            color: #94a3b8;
            font-size: 13px;
            margin-top: 6px;
        }

        .profile {
            display: flex;
            align-items: center;
            gap: 12px;
            background: white;
            padding: 10px 16px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.03);
        }

        .avatar {
            width: 42px;
            height: 42px;
            background: #e4efff;
            color: #2563a6;
            border-radius: 50%;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 18px;
            font-weight: bold;
        }

        .profile-info strong {
            display: block;
            font-size: 13px;
        }

        .profile-info span {
            font-size: 11px;
            color: #94a3b8;
        }

        /* ==================================
           6. WELCOME BANNER
        ================================== */

        .welcome {
            background: linear-gradient(
                120deg,
                #2563a6,
                #4d91d5
            );

            padding: 32px;
            border-radius: 16px;
            color: white;
            margin-bottom: 30px;
            box-shadow: 0 8px 22px rgba(37,99,166,0.15);
        }

        .welcome h1 {
            font-size: 25px;
            margin-bottom: 12px;
        }

        .welcome p {
            font-size: 14px;
            line-height: 1.7;
            color: #e6f1ff;
        }

        .welcome-button {
            display: inline-block;
            margin-top: 20px;
            background: white;
            color: #2563a6;
            padding: 12px 18px;
            border-radius: 8px;
            font-weight: bold;
            font-size: 13px;
        }

        .welcome-button-2 {
            margin-left: 10px;
            background: transparent;
            color: white;
            border: 1px solid rgba(255,255,255,0.7);
        }

        .welcome-button.welcome-button-2:hover {
            background: rgba(255,255,255,0.15);
        }

        .flash {
            background: #e5f8ef;
            color: #16845b;
            border: 1px solid #bfe9d4;
            padding: 14px 18px;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 22px;
        }

        .welcome-button:hover {
            background: #edf5ff;
        }

        /* ==================================
           7. SECTION TITLE
        ================================== */

        .section-title {
            font-size: 19px;
            margin-bottom: 20px;
        }

        /* ==================================
           8. STATISTIK
        ================================== */

        .stats {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 18px;
            margin-bottom: 35px;
        }

        .stat-card {
            background: white;
            padding: 22px;
            border-radius: 13px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
            border: 1px solid #edf1f7;
        }

        .stat-icon {
            width: 43px;
            height: 43px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            font-size: 21px;
            margin-bottom: 18px;
        }

        .blue {
            background: #e8f2ff;
        }

        .green {
            background: #e5f8ef;
        }

        .orange {
            background: #fff3df;
        }

        .red {
            background: #ffebeb;
        }

        .stat-card h3 {
            font-size: 27px;
            margin-bottom: 7px;
        }

        .stat-card p {
            color: #94a3b8;
            font-size: 12px;
        }

        /* ==================================
           9. FAVORIT INFO
        ================================== */

        .favorite-box {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 15px;
            background: white;
            border: 1px solid #edf1f7;
            border-radius: 12px;
            padding: 19px 22px;
            margin-bottom: 35px;
        }

        .favorite-box p {
            color: #64748b;
            font-size: 13px;
        }

        .favorite-box strong {
            color: #2563a6;
            font-size: 20px;
        }

        .favorite-link {
            color: #2563a6;
            font-weight: bold;
            font-size: 13px;
        }

        /* ==================================
           10. TABEL PROPERTI
        ================================== */

        .property-section {
            background: white;
            border-radius: 14px;
            padding: 24px;
            border: 1px solid #edf1f7;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
        }

        .property-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 22px;
            gap: 12px;
        }

        .property-header h3 {
            font-size: 18px;
        }

        .view-all {
            font-size: 12px;
            color: #2563a6;
            font-weight: bold;
        }

        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 650px;
        }

        th {
            background: #f7f9fc;
            color: #64748b;
            font-size: 12px;
            text-align: left;
            padding: 14px;
        }

        td {
            padding: 15px 14px;
            border-bottom: 1px solid #edf1f7;
            font-size: 12px;
        }

        .property-name {
            font-weight: bold;
            color: #334155;
        }

        .property-category {
            display: block;
            margin-top: 5px;
            font-size: 11px;
            color: #94a3b8;
        }

        .status {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: bold;
        }

        .status-active {
            background: #e5f8ef;
            color: #16845b;
        }

        .status-pending {
            background: #fff3df;
            color: #c27a12;
        }

        .status-rejected {
            background: #ffebeb;
            color: #d64545;
        }

        .status-archived {
            background: #edf0f5;
            color: #64748b;
        }

        .empty {
            text-align: center;
            padding: 45px 15px;
            color: #94a3b8;
        }

        .empty-icon {
            font-size: 40px;
            margin-bottom: 12px;
        }

        /* ==================================
           11. FOOTER
        ================================== */

        .footer {
            margin-top: 35px;
            text-align: center;
            color: #94a3b8;
            font-size: 12px;
        }

        /* ==================================
           12. RESPONSIVE
        ================================== */

        @media (max-width: 1100px) {

            .stats {
                grid-template-columns: repeat(2, 1fr);
            }

            .main-content {
                padding: 25px;
            }

        }

        @media (max-width: 750px) {

            .dashboard {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                padding: 18px;
                border-right: none;
                border-bottom: 1px solid #e8edf5;
            }

            .logo {
                margin-bottom: 20px;
            }

            .menu {
                display: grid;
                grid-template-columns: repeat(2, 1fr);
            }

            .menu-title {
                margin-bottom: 10px;
            }

            .sidebar-bottom {
                margin-top: 15px;
                padding-top: 10px;
            }

            .main-content {
                padding: 22px 16px;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .welcome {
                padding: 25px 20px;
            }

            .welcome h1 {
                font-size: 21px;
            }

        }

        @media (max-width: 450px) {

            .stats {
                grid-template-columns: 1fr 1fr;
                gap: 10px;
            }

            .stat-card {
                padding: 15px;
            }

            .stat-card h3 {
                font-size: 23px;
            }

            .menu a {
                padding: 11px 9px;
                font-size: 12px;
            }

            .favorite-box {
                padding: 15px;
            }

            .property-section {
                padding: 15px;
            }

        }

    </style>

</head>

<body>

<div class="dashboard">

    
<!-- ==================================
     SIDEBAR SORA HOME
================================== -->

<aside class="sidebar">

    <!-- LOGO -->

    <div class="logo">
        SORA HOME.
    </div>


    <!-- MENU UTAMA -->

    <p class="menu-title">
        MENU UTAMA
    </p>

    <nav class="menu">

        <!-- DASHBOARD -->

        <a href="dashboard.php" class="active">

            <span class="menu-icon">📊</span>

            Dashboard

        </a>


        <!-- PROPERTI SAYA -->

        <a href="user/properti-saya.php">

            <span class="menu-icon">🏠</span>

            Properti Saya

        </a>


        <!-- TAMBAH PROPERTI -->

        <a href="tambah-properti.php">

            <span class="menu-icon">➕</span>

            Tambah Properti

        </a>


        <!-- KATALOG PROPERTI -->

        <a href="properti.php">

            <span class="menu-icon">🔎</span>

            Katalog Properti

        </a>


        <!-- BERANDA -->

        <a href="index.php">

            <span class="menu-icon">🌐</span>

            Beranda

        </a>

    </nav>


    <!-- MENU AKUN -->

    <div class="sidebar-bottom">

        <p class="menu-title">
            AKUN
        </p>

        <nav class="menu">

            <!-- KELUAR -->

            <form action="logout.php" method="POST" class="logout-form">
                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                <button type="submit" class="logout">
                    <span class="menu-icon">🚪</span>
                    Keluar
                </button>
            </form>

        </nav>

    </div>

</aside>

    <!-- ==================================
         MAIN CONTENT
    ================================== -->

    <main class="main-content">


        <!-- HEADER -->

        <header class="topbar">

            <div>

                <h2>Dashboard Pengguna</h2>

                <p>
                    Selamat datang di pusat aktivitas Sora Home.
                </p>

            </div>


            <div class="profile">

                <div class="avatar">
                    <?= strtoupper(substr($nama_user, 0, 1)) ?>
                </div>

                <div class="profile-info">

                    <strong><?= e($nama_user) ?></strong>

                    <span>Pengguna Sora Home</span>

                </div>

            </div>

        </header>


        <?php if ($flash): ?>
            <div class="flash"><?= e($flash) ?></div>
        <?php endif; ?>

        <!-- WELCOME -->

        <section class="welcome">

            <h1>
                Halo, <?= e($nama_user) ?>! 👋
            </h1>

            <p>
                Senang melihatmu kembali di Sora Home.
                Kelola properti milikmu dan temukan
                peluang hunian terbaik bersama kami.
            </p>

            <a href="tambah-properti.php" class="welcome-button">
                + Tambah Properti
            </a>

            <a href="properti.php" class="welcome-button welcome-button-2">
                Jelajahi Properti →
            </a>

        </section>


        <!-- STATISTIK -->

        <h3 class="section-title">
            Ringkasan Aktivitas
        </h3>


        <section class="stats">


            <!-- TOTAL PROPERTI -->

            <div class="stat-card">

                <div class="stat-icon blue">
                    🏠
                </div>

                <h3><?= $totalProperti ?></h3>

                <p>Total Properti Saya</p>

            </div>


            <!-- PROPERTI AKTIF -->

            <div class="stat-card">

                <div class="stat-icon green">
                    ✓
                </div>

                <h3><?= $totalAktif ?></h3>

                <p>Properti Aktif</p>

            </div>


            <!-- PENDING -->

            <div class="stat-card">

                <div class="stat-icon orange">
                    ⏳
                </div>

                <h3><?= $totalPending ?></h3>

                <p>Menunggu Persetujuan</p>

            </div>


            <!-- DITOLAK -->

            <div class="stat-card">

                <div class="stat-icon red">
                    !
                </div>

                <h3><?= $totalRejected ?></h3>

                <p>Properti Ditolak</p>

            </div>


        </section>


        <!-- FAVORIT -->

        <section class="favorite-box">

            <div>

                <p>Properti yang kamu simpan</p>

                <strong>
                    ❤️ <?= $totalFavorit ?> Favorit
                </strong>

            </div>

            <span class="favorite-link">
                Koleksi Favorit
            </span>

        </section>


        <!-- PROPERTI TERBARU -->

        <section class="property-section">


            <div class="property-header">

                <h3>Properti Terbaru Saya</h3>

                <a href="properti.php" class="view-all">
                    Lihat Katalog →
                </a>

            </div>


            <?php if (count($propertiTerbaru) > 0): ?>


                <div class="table-wrapper">

                    <table>

                        <thead>

                            <tr>

                                <th>Nama Properti</th>

                                <th>Lokasi</th>

                                <th>Harga</th>

                                <th>Status</th>

                            </tr>

                        </thead>


                        <tbody>

                            <?php foreach ($propertiTerbaru as $p): ?>

                                <tr>

                                    <td>

                                        <span class="property-name">

                                            <?= e($p['judul']) ?>

                                        </span>

                                        <span class="property-category">

                                            <?= e($p['nama_kategori'] ?? 'Properti') ?>

                                        </span>

                                    </td>


                                    <td>
                                        <?= e($p['lokasi']) ?>
                                    </td>


                                    <td>
                                        <?= rupiah($p['harga']) ?>
                                    </td>


                                    <td>

                                        <span class="status status-<?= e($p['status']) ?>">

                                            <?= e(statusLabel($p['status'])) ?>

                                        </span>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>


            <?php else: ?>


                <div class="empty">

                    <div class="empty-icon">
                        🏡
                    </div>

                    <h3>Belum Ada Properti</h3>

                    <p>
                        Kamu belum memiliki properti
                        yang terdaftar di Sora Home.
                    </p>

                    <a href="tambah-properti.php" class="welcome-button" style="background:#2563a6;color:white;">
                        + Tambah Properti Pertama
                    </a>

                </div>


            <?php endif; ?>


        </section>


        <!-- FOOTER -->

        <footer class="footer">

            <p>
                &copy; <?= date('Y') ?> Sora Home.
                Semua Hak Dilindungi.
            </p>

        </footer>


    </main>

</div>

</body>

</html>
