
<?php
// Mulai session jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Membuat token keamanan formulir
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Fungsi untuk menampilkan teks dengan aman
function h($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Memeriksa apakah pengguna sudah login
function sudahLogin() {
    return isset($_SESSION['user']['id_user']);
}

// Memastikan pengguna sudah login
function wajibLogin() {
    if (!sudahLogin()) {
        header('Location: login.php');
        exit;
    }
}

// Memeriksa token keamanan formulir
function csrfValid() {
    return isset($_POST['csrf_token'], $_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $_POST['csrf_token']);
}
