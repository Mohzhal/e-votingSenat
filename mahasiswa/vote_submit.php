<?php
session_start();
require "../config.php";

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Validasi input
if (!isset($_POST['candidate_id']) || empty($_POST['candidate_id'])) {
    die("Kandidat harus dipilih.");
}

$candidate_id = intval($_POST['candidate_id']);

// Cek apakah kandidat exists
$candidate_check = mysqli_query($conn, "SELECT id FROM candidates WHERE id = '$candidate_id'");
if (mysqli_num_rows($candidate_check) === 0) {
    die("Kandidat tidak valid.");
}

// Folder upload
$upload_dir = "../uploads/voters/";
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Cek vote double
$cek = mysqli_query($conn, "SELECT * FROM votes WHERE user_id='$user_id'");
if (mysqli_num_rows($cek) > 0) {
    die("Anda sudah melakukan voting.");
}

// Validasi foto
if (!isset($_FILES['foto_voting'])) {
    die("Foto wajib diupload.");
}

$file = $_FILES['foto_voting'];
$allowed_ext = ['jpg','jpeg','png'];
$max_size = 2 * 1024 * 1024;

// Cek error upload
if ($file['error'] !== UPLOAD_ERR_OK) {
    die("Error upload file: " . $file['error']);
}

// Cek ukuran
if ($file['size'] > $max_size) {
    die("Ukuran foto terlalu besar, max 2MB.");
}

// Cek ekstensi
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($ext, $allowed_ext)) {
    die("Format foto harus JPG atau PNG.");
}

// Cek MIME type asli
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime = finfo_file($finfo, $file['tmp_name']);
$valid_mime = ['image/jpeg','image/png'];

if (!in_array($mime, $valid_mime)) {
    die("File bukan gambar asli.");
}

// Generate nama file unik
$filename = "vote_" . $user_id . "_" . time() . "." . $ext;
$path = $upload_dir . $filename;

// Simpan file
if (!move_uploaded_file($file['tmp_name'], $path)) {
    die("Gagal menyimpan foto.");
}

// Ambil IP address
$ip = $_SERVER['REMOTE_ADDR'];
$user_agent = $_SERVER['HTTP_USER_AGENT'];

// Simpan voting ke database (gunakan voted_at yang sudah ada)
$stmt = $conn->prepare("
    INSERT INTO votes (user_id, candidate_id, ip_address, foto_voting, user_agent, voted_at)
    VALUES (?, ?, ?, ?, ?, NOW())
");
$stmt->bind_param("iisss", $user_id, $candidate_id, $ip, $filename, $user_agent);

if ($stmt->execute()) {
    // Success page
    echo "
    <!DOCTYPE html>
    <html lang='id'>
    <head>
        <meta charset='UTF-8'>
        <meta name='viewport' content='width=device-width, initial-scale=1.0'>
        <title>Voting Berhasil</title>
        <style>
            body { 
                font-family: Arial, sans-serif; 
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                display: flex;
                justify-content: center;
                align-items: center;
                min-height: 100vh;
                margin: 0;
                padding: 20px;
            }
            .success-container {
                background: white;
                padding: 40px;
                border-radius: 20px;
                text-align: center;
                box-shadow: 0 15px 35px rgba(0,0,0,0.1);
                max-width: 500px;
            }
            .success-icon {
                font-size: 4rem;
                color: #28a745;
                margin-bottom: 20px;
            }
            h2 { color: #28a745; margin-bottom: 15px; }
            p { color: #6c757d; margin-bottom: 20px; line-height: 1.6; }
            .btn {
                background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
                color: white;
                padding: 12px 30px;
                text-decoration: none;
                border-radius: 10px;
                display: inline-block;
                margin-top: 10px;
            }
        </style>
    </head>
    <body>
        <div class='success-container'>
            <div class='success-icon'>✓</div>
            <h2>Terima Kasih!</h2>
            <p>Suara Anda telah berhasil dicatat. Partisipasi Anda sangat berarti untuk kemajuan organisasi.</p>
            <p><strong>Pilihan Anda telah dikirim dan tidak dapat diubah.</strong></p>
            <a href='logout.php' class='btn'>Keluar</a>
        </div>
    </body>
    </html>";
} else {
    // Hapus file yang sudah diupload jika gagal
    unlink($path);
    die("Gagal menyimpan voting: " . $stmt->error);
}

$stmt->close();
?>