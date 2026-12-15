<?php
// 1. Ubah ini karena koneksi.php ada di folder yang sama
require_once 'koneksi.php'; 

// Every response from here on is JSON, since the form now talks to us via
// Fetch instead of a normal page submit. Setting this up front means every
// exit path below (errors included) is guaranteed to send valid JSON back.
header('Content-Type: application/json');

// Small helper so every response follows the same { success, message } shape.
// The front-end JS reads exactly these two keys, so keeping this consistent
// matters more than keeping the code short.
function sendResponse($success, $message) {
    echo json_encode(['success' => $success, 'message' => $message]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    sendResponse(false, 'Use the contact form to submit data.');
}

// htmlspecialchars() here is what neutralizes XSS: it converts characters
// like < and > into their HTML-entity equivalents (&lt; &gt;) so that if
// someone submits "<script>...</script>" as their name, it renders as
// harmless text in the dashboard later instead of executing.
$nama = htmlspecialchars(trim($_POST['nama'] ?? ''));
$email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
$alamat = htmlspecialchars(trim($_POST['alamat'] ?? ''));
$telepon = htmlspecialchars(trim($_POST['telepon'] ?? ''));
$pesan = htmlspecialchars(trim($_POST['pesan'] ?? ''));

// Server-side validation is NOT optional even though the JS already checks
// this. Client-side JS can always be bypassed (disabled, or someone posts
// directly to this URL with a tool like curl), so this is the real gate.
if (empty($nama) || empty($email) || empty($alamat) || empty($telepon) || empty($pesan)) {
    sendResponse(false, 'All fields are required.');
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendResponse(false, 'Please enter a valid email address.');
}

try {
    $sql = "INSERT INTO pesan_kontak (nama, email, alamat, telepon, pesan) VALUES (:nama, :email, :alamat, :telepon, :pesan)";
    $stmt = $pdo->prepare($sql); // prepared statement keeps SQL injection off the table entirely

    $stmt->execute([
        ':nama' => $nama,
        ':email' => $email,
        ':alamat' => $alamat,
        ':telepon' => $telepon,
        ':pesan' => $pesan
    ]);

    sendResponse(true, 'Thanks for reaching out! I will get back to you soon.');
} catch (PDOException $e) {
    // Never echo $e->getMessage() straight to the user in production, it can
    // leak table/column names. Log it instead, keep the response generic.
    error_log('simpan.php DB error: ' . $e->getMessage());
    sendResponse(false, 'Something went wrong on our end. Please try again later.');
}
?>
