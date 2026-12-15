<?php
$host = 'localhost';
$dbname = 'db_portofolio';
$username = 'root';
$password = 'Angga_08'; // Kosongkan jika pakai XAMPP default

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi database gagal: " . $e->getMessage());
}
?>
