<?php
session_start();
require_once "config/database.php";

if (!isset($_SESSION['id_user'])) {
    header("Location: login.php");
    exit;
}

// Status awal properti baru. Ganti ke 'pending' kalau nanti ada halaman admin untuk menyetujui.
$STATUS_AWAL = 'active';

$MAKS_FOTO   = 5;
$MAKS_UKURAN = 2 * 1024 * 1024; // 2 MB
$IZIN_MIME   = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(16));
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY id_category ASC")->fetchAll();
$idKategoriValid = array_map('intval', array_column($categories, 'id_category'));

$errors = [];
$old = [
    'judul' => '', 'id_category' => '', 'tipe_transaksi' => 'jual', 'harga' => '',
    'lokasi' => '', 'alamat' => '', 'deskripsi' => '',
    'luas_tanah' => '', 'luas_bangunan' => '', 'kamar_tidur' => '', 'kamar_mandi' => '',
];

function angkaOpsional($v) {
    $v = trim((string)$v);
    return $v === '' ? null : max(0, (int)$v);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach ($old as $k => $_) {
        $old[$k] = trim($_POST[$k] ?? '');
    }

    if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) {
        $errors[] = "Sesi formulir tidak valid, muat ulang halaman.";
    }

    // Validasi data teks
    if ($old['judul'] === '' || mb_strlen($old['judul']) > 150) {
        $errors[] = "Judul wajib diisi (maksimal 150 karakter).";
    }
    if (!in_array((int)$old['id_category'], $idKategoriValid, true)) {
        $errors[] = "Pilih kategori properti.";
    }
    if (!in_array($old['tipe_transaksi'], ['jual', 'sewa'], true)) {
        $errors[] = "Pilih tipe transaksi.";
    }
    if (!is_numeric($old['harga']) || (float)$old['harga'] <= 0) {
        $errors[] = "Harga harus berupa angka lebih dari 0.";
    }
    if ($old['lokasi'] === '' || mb_strlen($old['lokasi']) > 150) {
        $errors[] = "Lokasi wajib diisi (maksimal 150 karakter).";
    }
    if ($old['alamat'] === '') {
        $errors[] = "Alamat lengkap wajib diisi.";
    }
    if (mb_strlen($old['deskripsi']) < 20) {
        $errors[] = "Deskripsi minimal 20 karakter.";
    }

    // Validasi foto
    $fotoValid = [];
    $f = $_FILES['foto'] ?? null;

    if ($f && is_array($f['name'])) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        foreach ($f['name'] as $i => $namaAsli) {
            if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($f['error'][$i] !== UPLOAD_ERR_OK) {
                $errors[] = "Foto \"$namaAsli\" gagal diunggah.";
                continue;
            }
            if ($f['size'][$i] > $MAKS_UKURAN) {
                $errors[] = "Foto \"$namaAsli\" lebih dari 2 MB.";
                continue;
            }
            $mime = $finfo->file($f['tmp_name'][$i]);
            if (!isset($IZIN_MIME[$mime])) {
                $errors[] = "Foto \"$namaAsli\" harus berformat JPG, PNG, atau WEBP.";
                continue;
            }
            $fotoValid[] = ['tmp' => $f['tmp_name'][$i], 'ext' => $IZIN_MIME[$mime]];
        }
    }

    if (count($fotoValid) === 0 && !$errors) {
        $errors[] = "Unggah minimal 1 foto properti.";
    }
    if (count($fotoValid) > $MAKS_FOTO) {
        $errors[] = "Maksimal $MAKS_FOTO foto.";
    }

    // Simpan
    if (!$errors) {
        $folder = __DIR__ . "/uploads/";
        if (!is_dir($folder)) {
            mkdir($folder, 0755, true);
        }

        $tersimpan = [];
        try {
            $pdo->beginTransaction();

            $ins = $pdo->prepare(
                "INSERT INTO properties
                 (id_user, id_category, judul, tipe_transaksi, harga, lokasi, alamat, deskripsi,
                  luas_tanah, luas_bangunan, kamar_tidur, kamar_mandi, status)
                 VALUES
                 (:u, :c, :j, :t, :h, :l, :a, :d, :lt, :lb, :kt, :km, :s)"
            );
            $ins->execute([
                ':u'  => $_SESSION['id_user'],
                ':c'  => (int)$old['id_category'],
                ':j'  => $old['judul'],
                ':t'  => $old['tipe_transaksi'],
                ':h'  => $old['harga'],
                ':l'  => $old['lokasi'],
                ':a'  => $old['alamat'],
                ':d'  => $old['deskripsi'],
                ':lt' => angkaOpsional($old['luas_tanah']),
                ':lb' => angkaOpsional($old['luas_bangunan']),
                ':kt' => angkaOpsional($old['kamar_tidur']),
                ':km' => angkaOpsional($old['kamar_mandi']),
                ':s'  => $STATUS_AWAL,
            ]);
            $idBaru = (int)$pdo->lastInsertId();

            $insFoto = $pdo->prepare(
                "INSERT INTO property_images (id_property, nama_file, urutan_foto)
                 VALUES (:p, :n, :u)"
            );

            foreach ($fotoValid as $urutan => $foto) {
                $namaFile = bin2hex(random_bytes(12)) . '.' . $foto['ext'];
                if (!move_uploaded_file($foto['tmp'], $folder . $namaFile)) {
                    throw new RuntimeException("Gagal menyimpan file foto.");
                }
                $tersimpan[] = $folder . $namaFile;
                $insFoto->execute([':p' => $idBaru, ':n' => $namaFile, ':u' => $urutan + 1]);
            }

            $pdo->commit();
            header("Location: dashboard.php?sukses=1");
            exit;

        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            foreach ($tersimpan as $path) {
                @unlink($path);
            }
            error_log($e->getMessage());
            $errors[] = "Terjadi kesalahan saat menyimpan. Coba lagi.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Properti - Sora Home</title>
    <link rel="stylesheet" href="./assets/style.css">
</head>
<body>
<?php include "includes/navbar.php"; ?>

<section class="section">
    <div class="container">
        <div class="form-card">
            <h2>Tambah Properti</h2>

            <?php if ($errors): ?>
                <div class="alert alert-error">
                    <ul>
                        <?php foreach ($errors as $e): ?>
                            <li><?= htmlspecialchars($e) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">

                <label>Judul properti</label>
                <input type="text" name="judul" maxlength="150"
                       value="<?= htmlspecialchars($old['judul']) ?>"
                       placeholder="Contoh: Rumah Minimalis 2 Lantai" required>

                <div class="form-grid">
                    <div>
                        <label>Kategori</label>
                        <select name="id_category" required>
                            <option value="">Pilih kategori</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int)$c['id_category'] ?>"
                                    <?= (int)$old['id_category'] === (int)$c['id_category'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['nama_kategori']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label>Tipe transaksi</label>
                        <select name="tipe_transaksi" required>
                            <option value="jual" <?= $old['tipe_transaksi'] === 'jual' ? 'selected' : '' ?>>Dijual</option>
                            <option value="sewa" <?= $old['tipe_transaksi'] === 'sewa' ? 'selected' : '' ?>>Disewa</option>
                        </select>
                    </div>
                </div>

                <label>Harga (Rp, angka saja)</label>
                <input type="number" name="harga" min="1" step="any"
                       value="<?= htmlspecialchars($old['harga']) ?>"
                       placeholder="850000000" required>

                <div class="form-grid">
                    <div>
                        <label>Lokasi (kecamatan/kota)</label>
                        <input type="text" name="lokasi" maxlength="150"
                               value="<?= htmlspecialchars($old['lokasi']) ?>"
                               placeholder="Medan Selayang" required>
                    </div>
                    <div>
                        <label>Alamat lengkap</label>
                        <input type="text" name="alamat"
                               value="<?= htmlspecialchars($old['alamat']) ?>"
                               placeholder="Jl. Setia Budi No. 12" required>
                    </div>
                </div>

                <label>Deskripsi</label>
                <textarea name="deskripsi" rows="6"
                          placeholder="Ceritakan kondisi, fasilitas, dan keunggulan properti..."
                          required><?= htmlspecialchars($old['deskripsi']) ?></textarea>

                <h3 class="form-sub">Spesifikasi (opsional)</h3>
                <div class="form-grid four">
                    <div>
                        <label>Luas tanah (m²)</label>
                        <input type="number" name="luas_tanah" min="0" value="<?= htmlspecialchars($old['luas_tanah']) ?>">
                    </div>
                    <div>
                        <label>Luas bangunan (m²)</label>
                        <input type="number" name="luas_bangunan" min="0" value="<?= htmlspecialchars($old['luas_bangunan']) ?>">
                    </div>
                    <div>
                        <label>Kamar tidur</label>
                        <input type="number" name="kamar_tidur" min="0" value="<?= htmlspecialchars($old['kamar_tidur']) ?>">
                    </div>
                    <div>
                        <label>Kamar mandi</label>
                        <input type="number" name="kamar_mandi" min="0" value="<?= htmlspecialchars($old['kamar_mandi']) ?>">
                    </div>
                </div>

                <h3 class="form-sub">Foto properti</h3>
                <link href ="
                <input type="file" name="foto[]" id="inputFoto" accept="image/jpeg,image/png,image/webp" multiple required>
                <p class="form-note">1 sampai <?= $MAKS_FOTO ?> foto, JPG/PNG/WEBP, maksimal 2 MB per foto. Foto pertama menjadi foto utama.</p>
                <div id="previewFoto" class="preview-foto"></div>

                <button type="submit" class="btn btn-primary full">Simpan Properti</button>
            </form>
        </div>
    </div>
</section>

<?php include "includes/footer.php"; ?>
<script src="./assets/script.js"></script>
</body>
</html>