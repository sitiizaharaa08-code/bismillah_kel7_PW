<?php
session_start();
require_once "config/database.php";
require_once __DIR__ . '/config/auth.php';

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

$stmt = $pdo->prepare(
    "SELECT id_property, judul, harga, tipe_transaksi, status, created_at
     FROM properties
     WHERE id_user = :u
     ORDER BY created_at DESC"
);
$stmt->execute([':u' => $_SESSION['id_user']]);
$list = $stmt->fetchAll();

$flash = isset($_GET['sukses']) ? "Properti berhasil ditambahkan." : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - Sora Home</title>
    <link rel="stylesheet" href="./assets/style.css">
</head>
<body>
<?php include __DIR__ . '/includes/navbar.php'; ?>

<section class="section">
    <div class="container">
        <div class="dash-head">
            <h2>Properti Saya</h2>
            <div>
                <a href="tambah-properti.php" class="btn btn-primary">+ Tambah Properti</a>
                <a href="logout.php" class="btn btn-outline">Keluar</a>
            </div>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-ok"><?= htmlspecialchars($flash) ?></div>
        <?php endif; ?>

        <?php if (!$list): ?>
            <p style="color:var(--muted);padding:40px 0;">Kamu belum memasang properti apa pun.</p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="data-table">
                    <tr>
                        <th>Judul</th><th>Tipe</th><th>Harga</th><th>Status</th><th></th>
                    </tr>
                    <?php foreach ($list as $r): ?>
                        <tr>
                            <td><?= htmlspecialchars($r['judul']) ?></td>
                            <td><?= htmlspecialchars($r['tipe_transaksi']) ?></td>
                            <td>Rp <?= number_format((float)$r['harga'], 0, ',', '.') ?></td>
                            <td><span class="property-badge"><?= htmlspecialchars($r['status']) ?></span></td>
                            <td><a href="detail.php?id=<?= (int)$r['id_property'] ?>">Lihat</a></td>
                        </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include "includes/footer.php"; ?>
</body>
</html>