
<?php
require_once "config/database.php";

echo "<h1>SORA HOME</h1>";
echo "<p>Koneksi PHP dan MySQL berhasil!</p>";

$stmt = $pdo->query("SELECT * FROM categories");

echo "<h3>Daftar Kategori:</h3>";

while ($row = $stmt->fetch()) {
    echo htmlspecialchars($row["nama_kategori"]) . "<br>";
}
?>
