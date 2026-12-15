<?php
require_once 'session_config.php';
require_once './koneksi.php';

// Proteksi: Hanya admin yang sudah login yang bisa download data
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

// Ambil semua data pesan dari database
$stmt = $pdo->query("SELECT * FROM pesan_kontak ORDER BY tanggal DESC");
$semua_pesan = $stmt->fetchAll(PDO::FETCH_ASSOC);

// KODE INTI: Memaksa browser mendownload file sebagai Excel
$filename = "Laporan_Pesan_Masuk_" . date('Y-m-d') . ".xls";
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");
?>
<!-- Membuat struktur tabel HTML biasa yang otomatis diconvert oleh Excel -->
<table border="1">
    <thead>
        <tr style="background-color: #1e293b; color: white; font-weight: bold;">
            <th>NO</th>
            <th>NAMA KLIEN</th>
            <th>EMAIL</th>
            <th>TELEPON</th>
            <th>ALAMAT</th>
            <th>ISI PESAN</th>
            <th>TANGGAL MASUK</th>
        </tr>
    </thead>
    <tbody>
        <?php 
        $no = 1;
        if (count($semua_pesan) === 0): 
        ?>
            <tr>
                <td colspan="7" style="text-align: center;">Belum ada data pesan masuk.</td>
            </tr>
        <?php else: ?>
            <?php foreach ($semua_pesan as $row): ?>
                <tr>
                    <td style="text-align: center;"><?= $no++; ?></td>
                    <td><?= htmlspecialchars($row['nama']) ?></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <!-- Tanda kutip satu (') di depan nomor telepon agar Excel tidak memotong angka 0 di depan -->
                    <td style="vnd.ms-excel.numberformat:@">'<?= htmlspecialchars($row['telepon']) ?></td>
                    <td><?= htmlspecialchars($row['alamat']) ?></td>
                    <td><?= nl2br(htmlspecialchars($row['pesan'])) ?></td>
                    <td><?= $row['tanggal'] ?></td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>
