
<?php
require_once __DIR__ . '/config/database.php';

// ==========================================
// 1. MENGAMBIL KATEGORI DARI DATABASE
// ==========================================

$stmtKategori = $pdo->query("
    SELECT id_category, nama_kategori
    FROM categories
    ORDER BY nama_kategori ASC
");

$kategori = $stmtKategori->fetchAll(PDO::FETCH_ASSOC);


// ==========================================
// 2. MENGAMBIL INPUT PENCARIAN DAN FILTER
// ==========================================

$cari = trim($_GET['cari'] ?? '');
$category = $_GET['kategori'] ?? '';
$transaksi = $_GET['transaksi'] ?? '';
$urut = $_GET['urut'] ?? 'terbaru';


// ==========================================
// 3. QUERY UTAMA PROPERTI + FOTO
// ==========================================

$sql = "
    SELECT
        p.*,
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

    WHERE p.status = 'active'
";

$params = [];


// ==========================================
// 4. FILTER PENCARIAN
// ==========================================

if ($cari !== '') {

    $sql .= "
        AND (
            p.judul LIKE :cari1
            OR p.lokasi LIKE :cari2
            OR p.alamat LIKE :cari3
        )
    ";

    $keyword = "%$cari%";

    $params['cari1'] = $keyword;
    $params['cari2'] = $keyword;
    $params['cari3'] = $keyword;
}


// ==========================================
// 5. FILTER KATEGORI
// ==========================================

if ($category !== '' && ctype_digit($category)) {

    $sql .= " AND p.id_category = :kategori";

    $params['kategori'] = (int) $category;
}


// ==========================================
// 6. FILTER TRANSAKSI
// ==========================================

if (in_array($transaksi, ['jual', 'sewa'], true)) {

    $sql .= " AND p.tipe_transaksi = :transaksi";

    $params['transaksi'] = $transaksi;
}


// ==========================================
// 7. PENGURUTAN PROPERTI
// ==========================================

switch ($urut) {

    case 'termurah':
        $sql .= " ORDER BY p.harga ASC";
        break;

    case 'termahal':
        $sql .= " ORDER BY p.harga DESC";
        break;

    default:
        $sql .= " ORDER BY p.created_at DESC";
        break;
}


// ==========================================
// 8. MENJALANKAN QUERY
// ==========================================

$stmt = $pdo->prepare($sql);
$stmt->execute($params);

$properti = $stmt->fetchAll(PDO::FETCH_ASSOC);


// ==========================================
// 9. FUNGSI FORMAT RUPIAH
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
// 10. FUNGSI KEAMANAN OUTPUT
// ==========================================

function e($value) {

    return htmlspecialchars(
        (string) ($value ?? ''),
        ENT_QUOTES,
        'UTF-8'
    );

}
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Katalog Properti | Sora Home</title>

    <style>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, sans-serif;
            background: #f5f8fc;
            color: #243247;
        }

        /* HEADER */

        header {
            background: white;
            padding: 20px 7%;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 2px 12px rgba(0,0,0,0.05);
        }

        .logo {
            font-size: 25px;
            font-weight: bold;
            color: #2563a6;
        }

        nav {
            display: flex;
            gap: 25px;
        }

        nav a {
            text-decoration: none;
            color: #334155;
            font-weight: 600;
        }

        nav a:hover {
            color: #2563a6;
        }

        /* CONTAINER */

        .container {
            width: 86%;
            max-width: 1250px;
            margin: 45px auto;
        }

        .heading {
            margin-bottom: 25px;
        }

        .heading h1 {
            font-size: 32px;
            margin-bottom: 10px;
        }

        .heading p {
            color: #718096;
        }

        /* FILTER */

        .filter-box {
            background: white;
            padding: 22px;
            border-radius: 14px;

            display: grid;

            grid-template-columns:
                2fr 1fr 1fr 1fr auto;

            gap: 12px;

            box-shadow:
                0 4px 18px rgba(0,0,0,0.04);

            margin-bottom: 35px;
        }

        input, select {
            width: 100%;
            padding: 13px;

            border: 1px solid #dce3ed;

            border-radius: 8px;

            outline: none;

            background: white;

            font-size: 14px;
        }

        input:focus,
        select:focus {
            border-color: #2563a6;
        }

        button {
            border: none;

            background: #2563a6;

            color: white;

            padding: 13px 22px;

            border-radius: 8px;

            cursor: pointer;

            font-weight: bold;
        }

        button:hover {
            background: #174b80;
        }

        /* RESULT */

        .result-info {
            margin-bottom: 22px;
            color: #64748b;
        }

        /* PROPERTY GRID */

        .property-grid {
            display: grid;

            grid-template-columns:
                repeat(3, 1fr);

            gap: 25px;
        }

        /* PROPERTY CARD */

        .property-card {
            background: white;

            border-radius: 14px;

            overflow: hidden;

            box-shadow:
                0 5px 20px rgba(0,0,0,0.05);

            transition: 0.3s;
        }

        .property-card:hover {
            transform: translateY(-5px);

            box-shadow:
                0 10px 25px rgba(0,0,0,0.09);
        }

        /* PROPERTY IMAGE */

        .property-image {
            width: 100%;

            height: 220px;

            object-fit: cover;

            display: block;

            transition: 0.4s;
        }

        .property-card:hover .property-image {
            transform: scale(1.04);
        }

        .image-wrapper {
            width: 100%;
            height: 220px;
            overflow: hidden;
            background: #e5edf5;
        }

        .no-image {
            width: 100%;
            height: 220px;

            display: flex;

            align-items: center;
            justify-content: center;

            flex-direction: column;

            gap: 10px;

            background: linear-gradient(
                135deg,
                #dceeff,
                #a9c9e8
            );

            color: #2563a6;

            font-size: 15px;
        }

        .no-image span {
            font-size: 45px;
        }

        /* CONTENT */

        .property-content {
            padding: 20px;
        }

        .category-label {
            display: inline-block;

            background: #e8f2ff;

            color: #2563a6;

            padding: 6px 11px;

            border-radius: 20px;

            font-size: 12px;

            margin-bottom: 12px;
        }

        .property-content h3 {
            font-size: 18px;
            margin-bottom: 10px;
        }

        .location {
            color: #718096;
            font-size: 14px;
            margin-bottom: 15px;
        }

        .price {
            font-size: 20px;

            color: #2563a6;

            font-weight: bold;

            margin-bottom: 15px;
        }

        .property-info {
            display: flex;

            gap: 12px;

            flex-wrap: wrap;

            font-size: 13px;

            color: #64748b;

            margin-bottom: 18px;
        }

        .transaction {
            font-size: 12px;

            font-weight: bold;

            color: #16845b;

            margin-bottom: 12px;
        }

        /* DETAIL BUTTON */

        .detail-link {
            display: block;

            text-align: center;

            background: #2563a6;

            color: white;

            text-decoration: none;

            padding: 12px;

            border-radius: 8px;

            transition: 0.3s;
        }

        .detail-link:hover {
            background: #174b80;
        }

        /* EMPTY */

        .empty {
            background: white;

            text-align: center;

            padding: 60px 20px;

            border-radius: 14px;

            grid-column: 1 / -1;
        }

        .empty h3 {
            margin-bottom: 10px;
        }

        /* FOOTER */

        footer {
            background: #1e3550;

            color: white;

            text-align: center;

            padding: 25px;

            margin-top: 70px;
        }

        /* RESPONSIVE */

        @media (max-width: 950px) {

            .filter-box {
                grid-template-columns: 1fr 1fr;
            }

            .property-grid {
                grid-template-columns:
                    repeat(2, 1fr);
            }

        }

        @media (max-width: 600px) {

            header {
                flex-direction: column;
                gap: 18px;
            }

            nav {
                gap: 15px;
            }

            .container {
                width: 92%;
            }

            .heading h1 {
                font-size: 25px;
            }

            .filter-box {
                grid-template-columns: 1fr;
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

    <nav>

        <a href="index.php">Beranda</a>

        <a href="properti.php">Properti</a>

        <a href="#">Tentang Kami</a>

    </nav>

</header>


<!-- MAIN -->

<main class="container">


    <!-- JUDUL -->

    <section class="heading">

        <h1>
            Temukan Properti Impianmu
        </h1>

        <p>
            Temukan rumah, kost, apartemen,
            dan tanah terbaik bersama Sora Home.
        </p>

    </section>


    <!-- FILTER -->

    <form method="GET"
          action="properti.php"
          class="filter-box">

        <input
            type="text"
            name="cari"
            placeholder="Cari nama atau lokasi properti..."
            value="<?= e($cari) ?>"
        >

        <select name="kategori">

            <option value="">
                Semua Kategori
            </option>

            <?php foreach ($kategori as $k): ?>

                <option
                    value="<?= e($k['id_category']) ?>"
                    <?= (string)$category ===
                        (string)$k['id_category']
                        ? 'selected'
                        : '' ?>
                >

                    <?= e($k['nama_kategori']) ?>

                </option>

            <?php endforeach; ?>

        </select>


        <select name="transaksi">

            <option value="">
                Semua Transaksi
            </option>

            <option
                value="jual"
                <?= $transaksi === 'jual' ? 'selected' : '' ?>
            >
                Dijual
            </option>

            <option
                value="sewa"
                <?= $transaksi === 'sewa' ? 'selected' : '' ?>
            >
                Disewakan
            </option>

        </select>


        <select name="urut">

            <option
                value="terbaru"
                <?= $urut === 'terbaru' ? 'selected' : '' ?>
            >
                Terbaru
            </option>

            <option
                value="termurah"
                <?= $urut === 'termurah' ? 'selected' : '' ?>
            >
                Harga Termurah
            </option>

            <option
                value="termahal"
                <?= $urut === 'termahal' ? 'selected' : '' ?>
            >
                Harga Termahal
            </option>

        </select>


        <button type="submit">
            Cari
        </button>

    </form>


    <!-- JUMLAH HASIL -->

    <div class="result-info">

        Menampilkan

        <strong>
            <?= count($properti) ?>
        </strong>

        properti

    </div>


    <!-- DAFTAR PROPERTI -->

    <section class="property-grid">


        <?php if (count($properti) > 0): ?>


            <?php foreach ($properti as $p): ?>


                <article class="property-card">


                    <!-- FOTO PROPERTI -->

                    <div class="image-wrapper">

                        <?php if (!empty($p['foto'])): ?>

                            <img
                                src="uploads/<?= e(basename($p['foto'])) ?>"
                                alt="<?= e($p['judul']) ?>"
                                class="property-image"
                                loading="lazy"
                                onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                            >

                            <div
                                class="no-image"
                                style="display:none;"
                            >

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


                    <!-- INFORMASI PROPERTI -->

                    <div class="property-content">


                        <span class="category-label">

                            <?= e(
                                $p['nama_kategori'] ?? 'Properti'
                            ) ?>

                        </span>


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


                        <!-- INFORMASI LUAS DAN KAMAR -->

                        <div class="property-info">


                            <?php if (!empty($p['luas_tanah'])): ?>

                                <span>
                                    🌳 <?= e($p['luas_tanah']) ?> m²
                                </span>

                            <?php endif; ?>


                            <?php if (!empty($p['luas_bangunan'])): ?>

                                <span>
                                    🏠 <?= e($p['luas_bangunan']) ?> m²
                                </span>

                            <?php endif; ?>


                            <?php if (!empty($p['kamar_tidur'])): ?>

                                <span>
                                    🛏 <?= e($p['kamar_tidur']) ?> KT
                                </span>

                            <?php endif; ?>


                            <?php if (!empty($p['kamar_mandi'])): ?>

                                <span>
                                    🚿 <?= e($p['kamar_mandi']) ?> KM
                                </span>

                            <?php endif; ?>


                        </div>


                        <!-- TOMBOL DETAIL -->

                        <a
                            href="detail.php?id=<?= (int)$p['id_property'] ?>"
                            class="detail-link"
                        >

                            Lihat Detail →

                        </a>


                    </div>

                </article>


            <?php endforeach; ?>


        <?php else: ?>


            <div class="empty">

                <h3>
                    Properti Belum Ditemukan
                </h3>

                <p>
                    Maaf, belum ada properti
                    yang sesuai dengan pencarianmu.
                </p>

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

    <p>
        Temukan Hunian Impianmu Bersama Kami.
    </p>

</footer>

</body>

</html>
