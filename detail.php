
<?php
require_once __DIR__ . '/config/database.php';

// ==========================================
// 1. MENGAMBIL ID PROPERTI
// ==========================================

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id < 1) {
    http_response_code(404);
    die("Properti tidak ditemukan.");
}


// ==========================================
// 2. MENGAMBIL DATA PROPERTI
// ==========================================

$sql = "
    SELECT
        p.*,
        c.nama_kategori,
        u.nama AS nama_pemilik,
        u.email AS email_pemilik,
        u.no_hp AS no_hp_pemilik

    FROM properties p

    LEFT JOIN categories c
        ON p.id_category = c.id_category

    LEFT JOIN users u
        ON p.id_user = u.id_user

    WHERE p.id_property = :id
    AND p.status = 'active'

    LIMIT 1
";

$stmt = $pdo->prepare($sql);
$stmt->execute(['id' => $id]);

$properti = $stmt->fetch(PDO::FETCH_ASSOC);


// ==========================================
// 3. MEMERIKSA DATA PROPERTI
// ==========================================

if (!$properti) {
    http_response_code(404);
    die("Maaf, properti tidak ditemukan atau belum tersedia.");
}


// ==========================================
// 4. MENGAMBIL GALERI FOTO
// ==========================================

$stmtFoto = $pdo->prepare("
    SELECT nama_file
    FROM property_images
    WHERE id_property = :id
    ORDER BY urutan_foto ASC, id_image ASC
");

$stmtFoto->execute(['id' => $id]);

$fotoProperti = $stmtFoto->fetchAll(PDO::FETCH_ASSOC);


// Jika galeri kosong, gunakan foto dari tabel properties
if (empty($fotoProperti) && !empty($properti['foto'])) {
    $fotoProperti[] = [
        'nama_file' => $properti['foto']
    ];
}


// ==========================================
// 5. FUNGSI FORMAT RUPIAH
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
// 7. MENYIAPKAN NOMOR WHATSAPP
// ==========================================

// Pakai nomor WhatsApp yang diisi di properti; jika kosong, pakai nomor HP pemilik
$nomorKontak = !empty($properti['no_whatsapp'])
    ? $properti['no_whatsapp']
    : ($properti['no_hp_pemilik'] ?? '');

$nomorWA = preg_replace('/\D/', '', (string) $nomorKontak);

// Mengubah nomor 08 menjadi 628
if (str_starts_with($nomorWA, '0')) {
    $nomorWA = '62' . substr($nomorWA, 1);
}

// Menyiapkan pesan WhatsApp
$pesanWA = "Halo, saya tertarik dengan properti: "
    . $properti['judul']
    . ". Apakah properti ini masih tersedia?";

$linkWA = '';

if (
    !empty($nomorWA) &&
    strlen($nomorWA) >= 10 &&
    strlen($nomorWA) <= 15
) {
    $linkWA = 'https://wa.me/'
        . $nomorWA
        . '?text='
        . rawurlencode($pesanWA);
}


// ==========================================
// 8. MENYIAPKAN INFORMASI TRANSAKSI
// ==========================================

$jenisTransaksi = (
    $properti['tipe_transaksi'] === 'jual'
) ? 'Dijual' : 'Disewakan';


// ==========================================
// 9. JUDUL HALAMAN
// ==========================================

$judulHalaman = $properti['judul'] . ' | Sora Home';

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title><?= e($judulHalaman) ?></title>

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
            line-height: 1.6;
        }

        /* HEADER */

        header {
            background: white;
            padding: 20px 7%;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 2px 12px rgba(0,0,0,0.05);
        }

        .logo {
            font-size: 25px;
            font-weight: bold;
            color: #2563a6;
            text-decoration: none;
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
            max-width: 1200px;
            margin: 40px auto;
        }

        /* BREADCRUMB */

        .breadcrumb {
            margin-bottom: 25px;
            color: #718096;
            font-size: 14px;
        }

        .breadcrumb a {
            color: #2563a6;
            text-decoration: none;
        }

        /* TITLE */

        .property-heading {
            margin-bottom: 25px;
        }

        .property-heading h1 {
            font-size: 30px;
            margin: 12px 0 5px;
        }

        .location {
            color: #718096;
        }

        .category-label {
            display: inline-block;
            background: #e8f2ff;
            color: #2563a6;
            padding: 6px 13px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        /* GALLERY */

        .gallery {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 15px;
            margin-bottom: 35px;
        }

        .main-photo {
            height: 430px;
            overflow: hidden;
            border-radius: 14px;
            background: #e5edf5;
        }

        .main-photo img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            cursor: pointer;
        }

        .side-gallery {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
        }

        .side-gallery img {
            width: 100%;
            height: 209px;
            object-fit: cover;
            border-radius: 12px;
            cursor: pointer;
        }

        .no-photo {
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

        .no-photo span {
            font-size: 55px;
        }

        /* MAIN LAYOUT */

        .detail-layout {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            align-items: start;
        }

        .detail-section,
        .contact-card {
            background: white;
            padding: 25px;
            border-radius: 14px;
            margin-bottom: 22px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.04);
        }

        .detail-section h2 {
            font-size: 21px;
            margin-bottom: 18px;
        }

        /* PRICE */

        .price-card {
            background: #eaf3ff;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 22px;
        }

        .price-card small {
            color: #64748b;
        }

        .price {
            color: #2563a6;
            font-size: 27px;
            font-weight: bold;
            margin-top: 5px;
        }

        .transaction {
            color: #16845b;
            font-weight: bold;
            font-size: 13px;
        }

        /* SPECIFICATIONS */

        .specification-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 18px;
        }

        .specification-item {
            padding: 15px;
            background: #f5f8fc;
            border-radius: 10px;
        }

        .specification-item span {
            display: block;
            color: #718096;
            font-size: 13px;
        }

        .specification-item strong {
            font-size: 17px;
        }

        /* DESCRIPTION */

        .description {
            color: #526174;
            white-space: pre-line;
        }

        /* ADDRESS */

        .address {
            color: #526174;
            white-space: pre-line;
        }

        /* CONTACT */

        .contact-card h2 {
            margin-bottom: 18px;
        }

        .owner-name {
            font-size: 19px;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .owner-info {
            color: #718096;
            font-size: 14px;
            margin-bottom: 8px;
            overflow-wrap: anywhere;
        }

        .contact-button {
            display: block;
            text-align: center;
            text-decoration: none;
            background: #16a34a;
            color: white;
            padding: 14px;
            border-radius: 9px;
            margin-top: 20px;
            font-weight: bold;
            transition: 0.3s;
        }

        .contact-button:hover {
            background: #15803d;
        }

        .contact-disabled {
            display: block;
            text-align: center;
            padding: 13px;
            margin-top: 20px;
            border-radius: 9px;
            background: #e5e7eb;
            color: #64748b;
            font-size: 13px;
        }

        /* BACK BUTTON */

        .back-button {
            display: inline-block;
            color: #2563a6;
            text-decoration: none;
            font-weight: bold;
            margin-top: 15px;
        }

        .back-button:hover {
            text-decoration: underline;
        }

        /* LIGHTBOX */

        .lightbox {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.9);
            z-index: 999;
            align-items: center;
            justify-content: center;
            padding: 25px;
        }

        .lightbox.active {
            display: flex;
        }

        .lightbox img {
            max-width: 90%;
            max-height: 85vh;
            object-fit: contain;
        }

        .close-lightbox {
            position: absolute;
            top: 20px;
            right: 30px;
            color: white;
            font-size: 35px;
            cursor: pointer;
            background: none;
            border: none;
        }

        /* FOOTER */

        footer {
            background: #1e3550;
            color: white;
            text-align: center;
            padding: 25px;
            margin-top: 60px;
        }

        /* RESPONSIVE */

        @media (max-width: 850px) {

            .detail-layout {
                grid-template-columns: 1fr;
            }

            .gallery {
                grid-template-columns: 1fr;
            }

            .main-photo {
                height: 350px;
            }

            .side-gallery img {
                height: 160px;
            }

        }

        @media (max-width: 600px) {

            header {
                flex-direction: column;
                gap: 15px;
            }

            nav {
                gap: 15px;
                flex-wrap: wrap;
                justify-content: center;
            }

            .container {
                width: 92%;
                margin-top: 25px;
            }

            .property-heading h1 {
                font-size: 24px;
            }

            .main-photo {
                height: 260px;
            }

            .side-gallery img {
                height: 120px;
            }

            .detail-section,
            .contact-card {
                padding: 18px;
            }

            .price {
                font-size: 23px;
            }

        }

    </style>

</head>

<body>


<!-- ======================================
     HEADER
====================================== -->

<header>

    <a href="index.php" class="logo">
        SORA HOME.
    </a>

    <nav>

        <a href="index.php">Beranda</a>

        <a href="properti.php">Properti</a>

        <a href="properti.php">Katalog</a>

    </nav>

</header>


<!-- ======================================
     MAIN CONTENT
====================================== -->

<main class="container">


    <!-- BREADCRUMB -->

    <div class="breadcrumb">

        <a href="index.php">Beranda</a>

        &nbsp; / &nbsp;

        <a href="properti.php">Properti</a>

        &nbsp; / &nbsp;

        Detail Properti

    </div>


    <!-- JUDUL PROPERTI -->

    <section class="property-heading">

        <span class="category-label">

            <?= e($properti['nama_kategori'] ?? 'Properti') ?>

        </span>

        <h1>
            <?= e($properti['judul']) ?>
        </h1>

        <p class="location">
            📍 <?= e($properti['lokasi']) ?>
        </p>

    </section>


    <!-- ======================================
         GALERI FOTO
    ====================================== -->

    <section class="gallery">


        <!-- FOTO UTAMA -->

        <div class="main-photo">

            <?php if (!empty($fotoProperti)): ?>

                <img
                    src="uploads/<?= e(basename($fotoProperti[0]['nama_file'])) ?>"
                    alt="<?= e($properti['judul']) ?>"
                    class="clickable-photo"
                    onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';"
                >

                <div class="no-photo" style="display:none;">
                    <span>🏡</span>
                    Foto tidak ditemukan
                </div>

            <?php else: ?>

                <div class="no-photo">
                    <span>🏡</span>
                    Foto belum tersedia
                </div>

            <?php endif; ?>

        </div>


        <!-- FOTO TAMBAHAN -->

        <div class="side-gallery">

            <?php foreach (array_slice($fotoProperti, 1, 4) as $foto): ?>

                <img
                    src="uploads/<?= e(basename($foto['nama_file'])) ?>"
                    alt="Foto tambahan properti"
                    class="clickable-photo"
                    loading="lazy"
                    onerror="this.style.display='none';"
                >

            <?php endforeach; ?>

        </div>


    </section>


    <!-- ======================================
         INFORMASI PROPERTI
    ====================================== -->

    <section class="detail-layout">


        <!-- KOLOM KIRI -->

        <div>


            <!-- HARGA -->

            <div class="price-card">

                <small>Harga Properti</small>

                <div class="price">

                    <?= rupiah($properti['harga']) ?>

                    <?= $properti['tipe_transaksi'] === 'sewa'
                        ? ' / periode'
                        : '' ?>

                </div>

                <div class="transaction">

                    <?= e($jenisTransaksi) ?>

                </div>

            </div>


            <!-- SPESIFIKASI -->

            <div class="detail-section">

                <h2>Spesifikasi Properti</h2>

                <div class="specification-grid">


                    <?php if ($properti['luas_tanah'] !== null): ?>

                        <div class="specification-item">

                            <span>Luas Tanah</span>

                            <strong>
                                <?= e($properti['luas_tanah']) ?> m²
                            </strong>

                        </div>

                    <?php endif; ?>


                    <?php if ($properti['luas_bangunan'] !== null): ?>

                        <div class="specification-item">

                            <span>Luas Bangunan</span>

                            <strong>
                                <?= e($properti['luas_bangunan']) ?> m²
                            </strong>

                        </div>

                    <?php endif; ?>


                    <?php if ($properti['kamar_tidur'] !== null): ?>

                        <div class="specification-item">

                            <span>Kamar Tidur</span>

                            <strong>
                                <?= e($properti['kamar_tidur']) ?> kamar
                            </strong>

                        </div>

                    <?php endif; ?>


                    <?php if ($properti['kamar_mandi'] !== null): ?>

                        <div class="specification-item">

                            <span>Kamar Mandi</span>

                            <strong>
                                <?= e($properti['kamar_mandi']) ?> kamar
                            </strong>

                        </div>

                    <?php endif; ?>


                </div>

            </div>


            <!-- DESKRIPSI -->

            <div class="detail-section">

                <h2>Deskripsi Properti</h2>

                <p class="description">

                    <?= e(
                        $properti['deskripsi'] ?: 'Belum ada deskripsi properti.'
                    ) ?>

                </p>

            </div>


            <!-- ALAMAT -->

            <div class="detail-section">

                <h2>Lokasi dan Alamat</h2>

                <p class="address">

                    📍 <?= e($properti['alamat']) ?>

                </p>

            </div>


        </div>


        <!-- KOLOM KANAN -->

        <aside>


            <!-- INFORMASI PEMILIK -->

            <div class="contact-card">

                <h2>Informasi Pemilik</h2>

                <p class="owner-name">

                    <?= e($properti['nama_pemilik'] ?? 'Pemilik Properti') ?>

                </p>

                <p class="owner-info">

                    ✉️ <?= e($properti['email_pemilik']) ?>

                </p>

                <?php if (!empty($nomorKontak)): ?>

                    <p class="owner-info">

                        📞 <?= e($nomorKontak) ?>

                    </p>

                <?php endif; ?>


                <?php if ($linkWA !== ''): ?>

                    <a
                        href="<?= e($linkWA) ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="contact-button"
                    >

                        Hubungi via WhatsApp

                    </a>

                <?php else: ?>

                    <div class="contact-disabled">

                        Nomor WhatsApp belum tersedia.

                    </div>

                <?php endif; ?>


            </div>


        </aside>


    </section>


    <!-- TOMBOL KEMBALI -->

    <a href="properti.php" class="back-button">

        ← Kembali ke Katalog Properti

    </a>


</main>


<!-- ======================================
     LIGHTBOX FOTO
====================================== -->

<div class="lightbox" id="lightbox">

    <button
        class="close-lightbox"
        id="closeLightbox"
        aria-label="Tutup foto"
    >
        &times;
    </button>

    <img src="" alt="Foto properti" id="lightboxImage">

</div>


<!-- ======================================
     FOOTER
====================================== -->

<footer>

    <p>
        &copy; <?= date('Y') ?> Sora Home.
        Semua Hak Dilindungi.
    </p>

    <p>
        Temukan Hunian Impianmu Bersama Kami.
    </p>

</footer>


<!-- ======================================
     JAVASCRIPT LIGHTBOX
====================================== -->

<script>

    const fotoKlik = document.querySelectorAll('.clickable-photo');

    const lightbox = document.getElementById('lightbox');

    const lightboxImage = document.getElementById('lightboxImage');

    const closeLightbox = document.getElementById('closeLightbox');


    // Membuka foto dalam ukuran besar

    fotoKlik.forEach(function(foto) {

        foto.addEventListener('click', function() {

            lightboxImage.src = this.src;

            lightbox.classList.add('active');

        });

    });


    // Menutup lightbox

    closeLightbox.addEventListener('click', function() {

        lightbox.classList.remove('active');

    });


    // Menutup dengan mengeklik area luar foto

    lightbox.addEventListener('click', function(event) {

        if (event.target === lightbox) {

            lightbox.classList.remove('active');

        }

    });


    // Menutup dengan tombol Escape

    document.addEventListener('keydown', function(event) {

        if (event.key === 'Escape') {

            lightbox.classList.remove('active');

        }

    });

</script>


</body>

</html>
