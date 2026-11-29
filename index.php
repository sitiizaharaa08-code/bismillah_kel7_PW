<?php
session_start();

// Sesuaikan path ini dengan file koneksi PDO milikmu
require_once __DIR__ . '/config/database.php';

// Mengambil kategori dari database
$categories = $pdo->query(
    "SELECT * FROM categories ORDER BY id_category ASC"
)->fetchAll();
// Mengambil kategori dari database
$categories = $pdo->query(
    "SELECT * FROM categories ORDER BY id_category ASC"
)->fetchAll();

// Mengambil maksimal 6 properti aktif
$sql = "SELECT
            p.id_property,
            p.judul,
            p.harga,
            p.lokasi,
            p.tipe_transaksi,
            c.nama_kategori,
            (
                SELECT pi.nama_file
                FROM property_images pi
                WHERE pi.id_property = p.id_property
                ORDER BY pi.urutan_foto ASC
                LIMIT 1
            ) AS foto
        FROM properties p
        JOIN categories c
            ON p.id_category = c.id_category
        WHERE p.status = 'active'
        ORDER BY p.created_at DESC
        LIMIT 6";

$properties = $pdo->query($sql)->fetchAll();

function rupiah($angka) {
    return "Rp " . number_format(
        (float)$angka,
        0,
        ",",
        "."
    );
}

function fotoProperti($foto) {
    if (!$foto) {
        return null;
    }

    // Batasi nama file agar tidak dapat memasukkan path sembarang
    if (basename($foto) !== $foto) {
        return null;
    }

    $path = __DIR__ . "/uploads/" . $foto;

    if (is_file($path)) {
        return "uploads/" . rawurlencode($foto);
    }

    return null;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sora Home - Temukan Hunian Impianmu</title>
    <link rel="stylesheet" href="./assets/style.css">
    
</head>
<body>

    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <!-- HERO -->
    <section class="hero">
        <div class="container">
            <h1>Temukan Hunian Impianmu Bersama Sora Home</h1>

            <p>
                Cari rumah, kost, apartemen, dan tanah
                dengan lebih mudah.
            </p>

            <form action="properti.php" method="GET"
                  class="search-box">

                <input
                    type="text"
                    name="keyword"
                    placeholder="Cari lokasi atau nama properti..."
                    aria-label="Cari properti"
                >

                <button type="submit" class="btn btn-primary">
                    Cari Properti
                </button>

            </form>
        </div>
    </section>

    <!-- KATEGORI -->
    <section class="section">
        <div class="container">

            <div class="section-heading">
                <h2>Jelajahi Kategori</h2>
                <p>Pilih jenis properti sesuai kebutuhanmu.</p>
            </div>

            <div class="category-grid">

                <?php
                $icons = [
                    "Rumah" => "🏡",
                    "Kost" => "🏢",
                    "Tanah" => "🌳"
                ];
                ?>
                <?php foreach ($categories as $category): ?>
                    
                    <a class="category-card"
                       href="properti.php?kategori=<?= urlencode($category['nama_kategori']) ?>">

                        <div class="category-icon">
                            <?= $icons[$category['nama_kategori']] ?? "🏠" ?>
                        </div>

                        <h3>
                            <?= htmlspecialchars($category['nama_kategori']) ?>
                        </h3>

                    </a>
                <?php endforeach; ?>

            </div>
        </div>
    </section>

    <!-- PROPERTI TERBARU -->
    <section class="section" style="background:#F8FAFD;">
        <div class="container">

            <div class="section-heading">
                <h2>Properti Terbaru</h2>
                <p>Temukan pilihan hunian yang tersedia di Sora Home.</p>
            </div>

            <?php if (count($properties) > 0): ?>

                <div class="property-grid">

                    <?php foreach ($properties as $property): ?>

                        <article class="property-card">

                            <?php $foto = fotoProperti($property['foto']); ?>

                            <div class="property-image">

                                <?php if ($foto): ?>
                                    <img
                                        src="<?= htmlspecialchars($foto) ?>"
                                        alt="<?= htmlspecialchars($property['judul']) ?>"
                                        style="width:100%;height:100%;object-fit:cover;"
                                    >
                                <?php else: ?>
                                    <span>Foto belum tersedia</span>
                                <?php endif; ?>

                            </div>

                            <div class="property-info">

                                <span class="property-badge">
                                    <?= htmlspecialchars($property['tipe_transaksi']) ?>
                                </span>

                                <h3>
                                    <?= htmlspecialchars($property['judul']) ?>
                                </h3>

                                <p class="property-price">
                                    <?= rupiah($property['harga']) ?>
                                </p>

                                <p class="property-location">
                                    📍 <?= htmlspecialchars($property['lokasi']) ?>
                                    <br>
                                    <?= htmlspecialchars($property['nama_kategori']) ?>
                                </p>

                                <a
                                    href="detail.php?id=<?= (int)$property['id_property'] ?>"
                                    class="btn btn-primary"
                                >
                                    Lihat Detail
                                </a>

                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <p style="text-align:center;color:#64748B;">
                    Belum ada properti yang tersedia.
                </p>

            <?php endif; ?>

            <div style="text-align:center;margin-top:35px;">
                <a href="properti.php" class="btn btn-outline">
                    Lihat Semua Properti
                </a>
            </div>

        </div>
    </section>

    <!-- TENTANG -->
    <section class="section about" id="tentang">
        <div class="container">

            <div class="section-heading">
                <h2>Mengapa Memilih Sora Home?</h2>
            </div>

            <p>
                Sora Home hadir untuk membantu masyarakat
                menemukan dan menawarkan properti dengan
                informasi yang lebih terstruktur, mudah
                diakses, dan praktis. Temukan hunian yang
                sesuai dengan kebutuhanmu bersama kami.
            </p>

        </div>
    </section>

    <?php include "includes/footer.php"; ?>

    <script src="./assets/script.js"></script>

</body>
</html>