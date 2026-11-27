
  <?php
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';

if (sudahLogin()) {
    header('Location: properti.php');
    exit;
}

$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!csrfValid()) {
        $pesan = 'Permintaan tidak valid. Muat ulang halaman.';
    } else {

        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            $pesan = 'Email dan password wajib diisi.';
        } else {

            $stmt = $pdo->prepare("
                SELECT id_user, nama, email, password, no_hp, role
                FROM users
                WHERE email = :email
                LIMIT 1
            ");

            $stmt->execute(['email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user && password_verify($password, $user['password'])) {

                // Mencegah session fixation
                session_regenerate_id(true);

                // Simpan informasi pengguna ke session
                $_SESSION['user'] = [
                    'id_user' => $user['id_user'],
                    'nama' => $user['nama'],
                    'email' => $user['email'],
                    'no_hp' => $user['no_hp'],
                    'role' => $user['role']
                ];

                // Buat token baru setelah login
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location: properti.php');
                exit;

            } else {
                $pesan = 'Email atau password salah.';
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
    <title>Login - Sora Home</title>
    <link rel="stylesheet" href="./assets/style.css">
</head>
<body>

<?php include __DIR__ . '/includes/navbar.php'; ?>

<section class="auth-section">
    <div class="form-card narrow">

        <h2 class="auth-title">Selamat Datang!</h2>
        <p class="auth-subtitle">
            Login untuk melanjutkan ke Sora Home.
        </p>

        <?php if ($pesan !== ''): ?>
            <div class="alert alert-error">
                <?= h($pesan) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <input type="hidden" name="csrf_token"
                   value="<?= h($_SESSION['csrf_token']) ?>">

            <label>Email</label>
            <input type="email" name="email"
                   placeholder="Masukkan email"
                   maxlength="100" required>

            <label>Password</label>
            <input type="password" name="password"
                   placeholder="Masukkan password" required>

            <button type="submit" class="btn btn-primary full">
                Login
            </button>

        </form>

        <p class="form-note auth-center">
            Belum punya akun?
            <a href="register.php">Daftar sekarang</a>
        </p>

        <p class="form-note auth-center">
            <a href="properti.php">← Kembali ke halaman properti</a>
        </p>

    </div>
</section>

</body>
</html>