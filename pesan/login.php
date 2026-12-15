<?php
require_once 'session_config.php';
require_once './koneksi.php';

if (isset($_SESSION['admin_logged_in'])) {
    header("Location: dashboard.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    try {
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = :username");
        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $passwordIsValid = $user && (
            password_verify($password, $user['password']) ||
            hash_equals((string) $user['password'], $password)
        );

        if ($passwordIsValid) {
            // Regenerating the session ID here (keeping the old session's data)
            // prevents session fixation: if an attacker somehow got the visitor
            // to use a known session ID before login, that ID becomes useless
            // the moment login succeeds, since a brand new one is issued.
            session_regenerate_id(true);

            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_username'] = $user['username'];
            header("Location: dashboard.php");
            exit;
        } elseif (!$user) {
            $error = "Username tidak ditemukan!";
        } else {
            $error = "Username atau password salah!";
        }
    } catch (PDOException $e) {
        error_log('login.php DB error: ' . $e->getMessage());
        $error = "Tabel admin belum ada atau koneksi database gagal.";
    }
}

if (isset($_GET['timeout'])) {
    $error = "Your session expired due to inactivity. Please log in again.";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin Dashboard</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        body { background: #f4f7f6; height: 100vh; display: flex; align-items: center; justify-content: center; }
        .card { background: white; padding: 40px; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.05); width: 100%; max-width: 400px; }
        h3 { text-align: center; margin-bottom: 25px; color: #2563eb; font-size: 24px; font-weight: 700; }
        .alert { background: #fee2e2; color: #dc2626; padding: 12px; border-radius: 8px; text-align: center; font-size: 14px; margin-bottom: 20px; border: 1px solid #fca5a5; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; color: #4b5563; font-size: 14px; font-weight: 500; }
        input { width: 100%; padding: 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 15px; outline: none; transition: 0.2s; }
        input:focus { border-color: #2563eb; box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
        button { width: 100%; padding: 12px; background: #2563eb; color: white; border: none; border-radius: 8px; font-size: 16px; font-weight: 600; cursor: pointer; transition: 0.2s; margin-top: 10px; }
        button:hover { background: #1d4ed8; }
    </style>
</head>
<body>
<div class="card">
    <h3>Admin Sign In</h3>
    <?php if (isset($error)): ?>
        <div class="alert"><?= $error ?></div>
    <?php endif; ?>
    <form method="POST">
        <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" required autocomplete="off">
        </div>
        <div class="form-group">
            <label>Password</label>
            <input type="password" name="password" required>
        </div>
        <button type="submit">Login</button>
    </form>
</div>
</body>
</html>
