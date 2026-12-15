<?php
require_once 'session_config.php';
require_once './koneksi.php';

// Proteksi halaman edit
if (!isset($_SESSION['admin_logged_in'])) {
    header("Location: login.php");
    exit;
}

// Cek apakah ada ID pesan yang mau diedit
if (!isset($_GET['id'])) {
    header("Location: dashboard.php");
    exit;
}

$id = intval($_GET['id']);

// Proses Simpan Perubahan Data (CRUD: Update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama = htmlspecialchars(trim($_POST['nama']));
    $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
    $alamat = htmlspecialchars(trim($_POST['alamat']));
    $telepon = htmlspecialchars(trim($_POST['telepon']));
    $pesan = htmlspecialchars(trim($_POST['pesan']));

    if (empty($nama) || empty($email) || empty($alamat) || empty($telepon) || empty($pesan)) {
        $error = "Semua data wajib diisi!";
    } else {
        try {
            $sql = "UPDATE pesan_kontak SET nama = :nama, email = :email, alamat = :alamat, telepon = :telepon, pesan = :pesan WHERE id = :id";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':nama' => $nama,
                ':email' => $email,
                ':alamat' => $alamat,
                ':telepon' => $telepon,
                ':pesan' => $pesan,
                ':id' => $id
            ]);
            
            echo "<script>alert('Data berhasil diperbarui!'); window.location.href='dashboard.php';</script>";
            exit;
        } catch (PDOException $e) {
            $error = "Gagal memperbarui data: " . $e->getMessage();
        }
    }
}

// Ambil data pesan lama untuk ditampilkan di form edit
$stmt = $pdo->prepare("SELECT * FROM pesan_kontak WHERE id = :id");
$stmt->execute([':id' => $id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    echo "<script>alert('Data tidak ditemukan!'); window.location.href='dashboard.php';</script>";
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Pesan</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', sans-serif; }
        body { background-color: #f8f9fa; display: flex; min-height: 100vh; }
        .sidebar { width: 240px; background: #1e293b; color: white; padding: 25px 20px; flex-shrink: 0; }
        .sidebar h4 { text-align: center; font-size: 20px; font-weight: 700; margin-bottom: 30px; color: #f8fafc; }
        .sidebar hr { border: 0; border-top: 1px solid #334155; margin-bottom: 20px; }
        .nav-link { display: block; padding: 12px 15px; color: #94a3b8; text-decoration: none; font-weight: 500; border-radius: 8px; margin-bottom: 8px; }
        .nav-link.active { background: #334155; color: #f8fafc; }
        .main-content { flex-grow: 1; padding: 40px; }
        .header { margin-bottom: 30px; }
        .header h2 { font-size: 28px; font-weight: 700; color: #1e293b; }
        .form-container { background: white; padding: 30px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.02); border: 1px solid #e2e8f0; max-width: 600px; }
        .alert { background: #fee2e2; color: #dc2626; padding: 12px; border-radius: 8px; font-size: 14px; margin-bottom: 20px; border: 1px solid #fca5a5; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; color: #4b5563; font-size: 14px; font-weight: 600; }
        input, textarea { width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 15px; outline: none; }
        input:focus, textarea:focus { border-color: #2563eb; }
        .btn-box { display: flex; gap: 10px; margin-top: 20px; }
        .btn-save { padding: 12px 24px; background: #2563eb; color: white; border: none; border-radius: 8px; font-size: 15px; font-weight: 600; cursor: pointer; }
        .btn-save:hover { background: #1d4ed8; }
        .btn-cancel { padding: 12px 24px; background: #e2e8f0; color: #4b5563; text-decoration: none; border-radius: 8px; font-size: 15px; font-weight: 600; text-align: center; }
        .btn-cancel:hover { background: #cbd5e1; }
    </style>
</head>
<body>

<div class="sidebar">
    <h4>ADMIN PANEL</h4>
    <hr>
    <a class="nav-link active" href="dashboard.php">Dashboard</a>
</div>

<div class="main-content">
    <div class="header">
        <h2>Edit Data Pesan</h2>
    </div>

    <div class="form-container">
        <?php if (isset($error)): ?>
            <div class="alert"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Nama</label>
                <input type="text" name="nama" value="<?= htmlspecialchars($data['nama']) ?>" required>
            </div>
            <div class="form-group">
                <label>Email</label>
                <input type="text" name="email" value="<?= htmlspecialchars($data['email']) ?>" required>
            </div>
            <div class="form-group">
                <label>Telepon</label>
                <input type="number" name="telepon" value="<?= htmlspecialchars($data['telepon']) ?>" required>
            </div>
            <div class="form-group">
                <label>Alamat</label>
                <input type="text" name="alamat" value="<?= htmlspecialchars($data['alamat']) ?>" required>
            </div>
            <div class="form-group">
                <label>Pesan</label>
                <textarea name="pesan" rows="6" required><?= htmlspecialchars($data['pesan']) ?></textarea>
            </div>
            <div class="btn-box">
                <button type="submit" class="btn-save">Simpan Perubahan</button>
                <a href="dashboard.php" class="btn-cancel">Batal</a>
            </div>
        </form>
    </div>
</div>

</body>
</html>
