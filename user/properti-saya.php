
<?php

// ==========================================
// 1. MEMULAI SESSION
// ==========================================

session_start();

// ==========================================
// 2. KONEKSI DATABASE
// ==========================================

require_once __DIR__ . '/../config/database.php';

// ==========================================
// 3. MEMERIKSA LOGIN
// ==========================================

if (!isset($_SESSION['user'])) {
    header("Location: ../login.php");
    exit;
}

$user = $_SESSION['user'];

$id_user = (int) $user['id_user'];
$nama_user = $user['nama'] ?? 'Pengguna';

if (($user['role'] ?? '') !== 'user') {
    header("Location: ../index.php");
    exit;
}

// ==========================================
// 4. MENGAMBIL PROPERTI MILIK PENGGUNA
// ==========================================

$sql = "
    SELECT
        p.id_property,
        p.judul,
        p.harga,
        p.lokasi,
        p.alamat,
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
";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    'id_user' => $id_user
]);

$properti = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ==========================================
// 5. MENGHITUNG JUMLAH PROPERTI
// ==========================================

$totalProperti = count($properti);

// ==========================================
// 6. FUNGSI KEAMANAN OUTPUT
// ==========================================

function e($value) {
    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );
}

// ==========================================
// 7. FORMAT RUPIAH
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
// 8. LABEL STATUS
// ==========================================

function statusLabel($status) {

    switch ($status) {

        case 'active':
            return 'Aktif';

        case 'pending':
            return 'Menunggu Persetujuan';

        case 'rejected':
            return 'Ditolak';

        case 'archived':
            return 'Diarsipkan';

        default:
            return 'Tidak diketahui';
    }
}

function statusClass($status) {

    switch ($status) {

        case 'active':
            return 'active';

        case 'pending':
            return 'pending';

        case 'rejected':
            return 'rejected';

        case 'archived':
            return 'archived';

        default:
            return 'unknown';
    }
}

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Properti Saya | Sora Home</title>

    <style>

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

        /* HEADER */

        header {
            background: white;
            padding: 20px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 12px rgba(0,0,0,0.04);
        }

        .logo {
            font-size: 25px;
            font-weight: bold;
            color: #2563a6;
        }

        .header-nav {
            display: flex;
            align-items: center;
            gap: 22px;
        }

        .header-nav a {
            color: #475569;
            font-size: 14px;
            font-weight: 600;
        }

        .header-nav a:hover {
            color: #2563a6;
        }

        /* CONTAINER */

        .container {
            width: 86%;
            max-width: 1250px;
            margin: 40px auto;
        }

        /* HEADING */

        .page-heading {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 20px;
            margin-bottom: 30px;
        }

        .page-heading h1 {
            font-size: 28px;
            margin-bottom: 9px;
        }

        .page-heading p {
            color: #94a3b8;
            font-size: 14px;
        }

        /* BUTTON */

        .add-button {
            display: inline-block;
            background: #2563a6;
            color: white;
            padding: 13px 20px;
            border-radius: 9px;
            font-size: 13px;
            font-weight: bold;
            transition: 0.3s;
            white-space: nowrap;
        }

        .add-button:hover {
            background: #174b80;
        }

        /* SUMMARY */

        .summary {
            background: white;
            padding: 22px;
            border-radius: 13px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.03);
            display: flex;
            align-items: center;
            gap: 18px;
        }

        .summary-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: #e8f2ff;
            display: flex;
            justify-content: center;
            align-items: center;
            font-size: 25px;
        }

        .summary h3 {
            font-size: 24px;
            margin-bottom: 5px;
            color: #2563a6;
        }

        .summary p {
            color: #94a3b8;
            font-size: 13px;
        }

        /* PROPERTY GRID */

        .property-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 24px;
        }

        /* PROPERTY CARD */

        .property-card {
            background: white;
            border-radius: 14px;
            overflow: hidden;
            box-shadow: 0 4px 18px rgba(0,0,0,0.04);
            border: 1px solid #edf1f7;
            transition: 0.3s;
        }

        .property-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 9px 25px rgba(0,0,0,0.08);
        }

        .image-wrapper {
            height: 205px;
            background: #e5edf5;
            overflow: hidden;
        }

        .property-image {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .no-image {
            width: 100%;
            height: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-direction: column;
            gap: 10px;
            color: #2563a6;
            background: linear-gradient(
                135deg,
                #dceeff,
                #a9c9e8
            );
        }

        .no-image span {
            font-size: 43px;
        }

        /* CONTENT */

        .card-content {
            padding: 19px;
        }

        .card-top {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 8px;
            margin-bottom: 13px;
        }

        .category {
            background: #e8f2ff;
            color: #2563a6;
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 11px;
        }

        .status {
            padding: 6px 10px;
            border-radius: 20px;
            font-size: 10px;
            font-weight: bold;
        }

        .status.active {
            background: #e5f8ef;
            color: #16845b;
        }

        .status.pending {
            background: #fff3df;
            color: #c27a12;
        }

        .status.rejected {
            background: #ffebeb;
            color: #d64545;
        }

        .status.archived,
        .status.unknown {
            background: #edf0f5;
            color: #64748b;
        }

        .card-content h3 {
            font-size: 17px;
            margin-bottom: 10px;
            line-height: 1.4;
        }

        .location {
            font-size: 13px;
            color: #94a3b8;
            margin-bottom: 13px;
        }

        .transaction {
            font-size: 11px;
            font-weight: bold;
            color: #16845b;
            margin-bottom: 9px;
        }

        .price {
            color: #2563a6;
            font-size: 19px;
            font-weight: bold;
            margin-bottom: 17px;
        }

        /* ACTION */

        .card-actions {
            display: flex;
            gap: 9px;
        }

        .action-button {
            flex: 1;
            text-align: center;
            padding: 11px 8px;
            border-radius: 7px;
            font-size: 12px;
            font-weight: bold;
        }

        .detail-button {
            color: #2563a6;
            background: #eaf3ff;
        }

        .edit-button {
            color: white;
            background: #2563a6;
        }

        .detail-button:hover {
            background: #d9eaff;
        }

        .edit-button:hover {
            background: #174b80;
        }

        /* EMPTY */

        .empty {
            grid-column: 1 / -1;
            background: white;
            padding: 65px 20px;
            text-align: center;
            border-radius: 14px;
        }

        .empty-icon {
            font-size: 55px;
            margin-bottom: 18px;
        }

        .empty h3 {
            margin-bottom: 10px;
        }

        .empty p {
            color: #94a3b8;
            font-size: 14px;
            margin-bottom: 22px;
        }

        /* FOOTER */

        footer {
            background: #1e3550;
            color: white;
            text-align: center;
            padding: 25px;
            margin-top: 65px;
            font-size: 13px;
        }

        /* RESPONSIVE */

        @media (max-width: 1000px) {

            .property-grid {
                grid-template-columns: repeat(2, 1fr);
            }

        }

        @media (max-width: 650px) {

            header {
                flex-direction: column;
                gap: 17px;
            }

            .header-nav {
                gap: 15px;
            }

            .container {
                width: 92%;
            }

            .page-heading {
                flex-direction: column;
                align-items: flex-start;
            }

            .property-grid {
                grid-template-columns: 1fr;
            }

        }

    </style>

</head>

<body>

<!-- HEADER -->

<header>

    <div class="logo">
        SORA HOME.
    </div>

    <nav class="header-nav">

        <a href="../index.php">Beranda</a>

        <a href="../properti.php">Katalog</a>

        <a href="../dashboard.php">Dashboard</a>

    </nav>

</header>


<!-- MAIN -->

<main class="container">

    <!-- HEADING -->

    <section class="page-heading">

        <div>

            <h1>Properti Saya</h1>

            <p>
                Halo, <?= e($nama_user) ?>!
                Kelola semua iklan properti milikmu di sini.
            </p>

        </div>

        <a href="../tambah-properti.php" class="add-button">
            + Tambah Properti
        </a>

    </section>


    <!-- SUMMARY -->

    <section class="summary">

        <div class="summary-icon">
            🏠
        </div>

        <div>

            <h3><?= $totalProperti ?></h3>

            <p>Total properti yang kamu miliki</p>

        </div>

    </section>


    <!-- PROPERTY LIST -->

    <section class="property-grid">


        <?php if ($totalProperti > 0): ?>


            <?php foreach ($properti as $p): ?>


                <article class="property-card">


                    <!-- FOTO -->

                    <div class="image-wrapper">

                        <?php if (!empty($p['foto'])): ?>

                            <img
                                src="../uploads/<?= e(basename($p['foto'])) ?>"
                                alt="<?= e($p['judul']) ?>"
                                class="property-image"
                                loading="lazy"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                            >

                            <div class="no-image" style="display:none;">

                                <span>🏡</span>

                                Foto tidak ditemukan

                            </div>

                        <?php else: ?>

                            <div class="no-image">

                                <span>🏡</span>

                                Foto belum tersedia

                            </div>

                        <?php endif; ?>

                    </div>


                    <!-- INFORMASI -->

                    <div class="card-content">


                        <div class="card-top">

                            <span class="category">

                                <?= e($p['nama_kategori'] ?? 'Properti') ?>

                            </span>

                            <span class="status <?= e(statusClass($p['status'])) ?>">

                                <?= e(statusLabel($p['status'])) ?>

                            </span>

                        </div>


                        <h3>
                            <?= e($p['judul']) ?>
                        </h3>


                        <p class="location">
                            📍 <?= e($p['lokasi']) ?>
                        </p>


                        <p class="transaction">

                            <?= $p['tipe_transaksi'] === 'jual'
                                ? 'DIJUAL'
                                : 'DISEWAKAN' ?>

                        </p>


                        <div class="price">

                            <?= rupiah($p['harga']) ?>

                            <?= $p['tipe_transaksi'] === 'sewa'
                                ? '/ periode'
                                : '' ?>

                        </div>


                        <!-- TOMBOL -->

                        <div class="card-actions">

                            <a
                                href="../detail.php?id=<?= (int)$p['id_property'] ?>"
                                class="action-button detail-button"
                            >
                                Lihat Detail
                            </a>

                            <a
                                href="edit-properti.php?id=<?= (int)$p['id_property'] ?>"
                                class="action-button edit-button"
                            >
                                Edit
                            </a>

                        </div>


                    </div>

                </article>


            <?php endforeach; ?>


        <?php else: ?>


            <div class="empty">

                <div class="empty-icon">
                    🏡
                </div>

                <h3>Belum Ada Properti</h3>

                <p>
                    Kamu belum memiliki iklan properti.
                    Yuk, mulai pasarkan properti pertamamu!
                </p>

                <a href="../tambah-properti.php" class="add-button">
                    + Tambah Properti Pertama
                </a>

            </div>


        <?php endif; ?>


    </section>

</main>


<!-- FOOTER -->

<footer>

    <p>
        &copy; <?= date('Y') ?> Sora Home.
        Semua Hak Dilindungi.
    </p>

</footer>

</body>

</html>
