
<?php
// Session sudah dimulai oleh halaman utama.
// File navbar hanya membaca data session.

$namaPengguna = $_SESSION['user']['nama'] ?? null;
?>

<nav class="navbar">
    <div class="container nav-content">

        <a href="index.php" class="brand">
            <span class="brand-icon">S</span>
            <span>SORA <strong>HOME</strong></span>
        </a>

        <div class="nav-links">
            <a href="index.php">Beranda</a>
            <a href="properti.php">Properti</a>
            <a href="index.php#tentang">Tentang Kami</a>
        </div>

        <div class="nav-actions">

            <?php if ($namaPengguna): ?>

                <span class="welcome">
                    Halo, <?= htmlspecialchars($namaPengguna) ?>
                </span>

                <a href="dashboard.php" class="btn btn-primary">
                    Dashboard
                </a>

            <?php else: ?>

                <a href="login.php" class="btn btn-outline">
                    Masuk
                </a>

                <a href="register.php" class="btn btn-primary">
                    Daftar
                </a>

            <?php endif; ?>

        </div>

    </div>
</nav>
