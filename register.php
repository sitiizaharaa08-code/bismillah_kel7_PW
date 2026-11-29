
<?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

if (sudahLogin()) {
    header('Location: properti.php');
    exit;
}

$pesan = '';
$jenisPesan = '';

$nama = '';
$email = '';
$no_hp = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!csrfValid()) {
        $pesan = 'Permintaan tidak valid. Silakan muat ulang halaman.';
        $jenisPesan = 'error';
    } else {
        $nama = trim($_POST['nama'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $no_hp = trim($_POST['no_hp'] ?? '');
        $password = $_POST['password'] ?? '';
        $konfirmasi = $_POST['konfirmasi_password'] ?? '';

        if ($nama === '' || $email === '' || $no_hp === ''
            || $password === '' || $konfirmasi === '') {

            $pesan = 'Semua kolom wajib diisi.';
            $jenisPesan = 'error';

        } elseif (mb_strlen($nama) > 100) {
            $pesan = 'Nama maksimal 100 karakter.';
            $jenisPesan = 'error';

        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)
            || strlen($email) > 100) {

            $pesan = 'Format email tidak valid.';
            $jenisPesan = 'error';

        } elseif (strlen($no_hp) > 20) {
            $pesan = 'Nomor HP maksimal 20 karakter.';
            $jenisPesan = 'error';

        } elseif (strlen($password) < 8) {
            $pesan = 'Password minimal 8 karakter.';
            $jenisPesan = 'error';

        } elseif ($password !== $konfirmasi) {
            $pesan = 'Konfirmasi password tidak cocok.';
            $jenisPesan = 'error';

        } else {
            // Periksa apakah email sudah digunakan
            $cek = $pdo->prepare(
                "SELECT id_user FROM users WHERE email = :email LIMIT 1"
            );

            $cek->execute(['email' => $email]);

            if ($cek->fetch()) {
                $pesan = 'Email sudah terdaftar. Gunakan email lain.';
                $jenisPesan = 'error';

            } else {
                try {
                    // Hash password sebelum disimpan
                    $passwordHash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    $sql = "INSERT INTO users
                            (nama, email, password, no_hp)
                            VALUES
                            (:nama, :email, :password, :no_hp)";

                    $stmt = $pdo->prepare($sql);

                    $stmt->execute([
                        'nama' => $nama,
                        'email' => $email,
                        'password' => $passwordHash,
                        'no_hp' => $no_hp
                    ]);

                    $pesan = 'Registrasi berhasil! Silakan login.';
                    $jenisPesan = 'success';

                    $nama = '';
                    $email = '';
                    $no_hp = '';

                } catch (PDOException $e) {
                    $pesan = 'Registrasi gagal. Silakan coba kembali.';
                    $jenisPesan = 'error';
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - Sora Home</title>
    <link rel="stylesheet" href="./assets/style.css">
</head>
<body>

<?php include __DIR__ . '/includes/navbar.php'; ?>

<section class="auth-section">
    <div class="form-card narrow">

        <h2 class="auth-title">Buat Akun Baru</h2>
        <p class="auth-subtitle">
            Bergabunglah dan temukan properti impianmu.
        </p>

        <?php if ($pesan !== ''): ?>
            <div class="alert <?= $jenisPesan === 'success' ? 'alert-ok' : 'alert-error' ?>">
                <?= h($pesan) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <input type="hidden" name="csrf_token"
                   value="<?= h($_SESSION['csrf_token']) ?>">

            <label>Nama Lengkap</label>
            <input type="text" name="nama"
                   value="<?= h($nama) ?>"
                   maxlength="100" required>

            <label>Email</label>
            <input type="email" name="email"
                   value="<?= h($email) ?>"
                   maxlength="100" required>

            <label>Nomor HP</label>
            <input type="tel" name="no_hp"
                   value="<?= h($no_hp) ?>"
                   maxlength="20" required>

            <label>Password</label>
            <input type="password" name="password"
                   minlength="8" required>

            <label>Konfirmasi Password</label>
            <input type="password" name="konfirmasi_password"
                   minlength="8" required>

            <button type="submit" class="btn btn-primary full">
                Daftar Sekarang
            </button>

        </form>

        <p class="form-note auth-center">
            Sudah punya akun?
            <a href="login.php">Login di sini</a>
        </p>

        <p class="form-note auth-center">
            <a href="properti.php">← Kembali ke halaman properti</a>
        </p>

    </div>
</section>

</body>
</html>