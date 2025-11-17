<?php
// Enable error reporting untuk debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Debug path
echo "<!-- Debug: Current dir: " . __DIR__ . " -->";
echo "<!-- Debug: Session user_id: " . (isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'not set') . " -->";

// Cek path config.php
$config_path = dirname(__DIR__) . '/config.php';
if (!file_exists($config_path)) {
    die("
    <!DOCTYPE html>
    <html>
    <head>
        <title>Error - Config Not Found</title>
        <style>
            body { font-family: Arial; padding: 50px; text-align: center; background: #f5f5f5; }
            .error { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 500px; margin: 0 auto; }
        </style>
    </head>
    <body>
        <div class='error'>
            <h2>Config File Not Found</h2>
            <p>Path: $config_path</p>
            <p>Current dir: " . __DIR__ . "</p>
            <a href='vote.php'>Kembali ke Voting</a>
        </div>
    </body>
    </html>
    ");
}

require $config_path;

// Cek apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// Cek apakah voting masih buka
$set_query = mysqli_query($conn, "SELECT v FROM settings WHERE k='voting_open'");
if ($set_query && mysqli_num_rows($set_query) > 0) {
    $set = mysqli_fetch_assoc($set_query);
    if ($set['v'] == "0") {
        die("
        <!DOCTYPE html>
        <html lang='id'>
        <head>
            <meta charset='UTF-8'>
            <title>Voting Ditutup</title>
            <style>
                body { font-family: Arial; text-align: center; padding: 50px; background: #f5f5f5; }
                .message { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 500px; margin: 0 auto; }
                .icon { font-size: 4rem; color: #dc3545; }
                h2 { color: #dc3545; }
                a { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; }
            </style>
        </head>
        <body>
            <div class='message'>
                <div class='icon'>🔒</div>
                <h2>Voting Sudah Ditutup</h2>
                <p>Maaf, periode voting telah berakhir.</p>
                <a href='vote.php'>Kembali</a>
            </div>
        </body>
        </html>
        ");
    }
} else {
    die("Error: Tidak bisa mengambil setting voting");
}

// Validasi method request
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("
    <!DOCTYPE html>
    <html lang='id'>
    <head>
        <meta charset='UTF-8'>
        <title>Method Tidak Valid</title>
        <style>
            body { font-family: Arial; text-align: center; padding: 50px; background: #f5f5f5; }
            .error { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 500px; margin: 0 auto; }
            a { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; }
        </style>
    </head>
    <body>
        <div class='error'>
            <h2>Method Tidak Valid</h2>
            <p>Hanya method POST yang diizinkan.</p>
            <a href='vote.php'>Kembali ke Voting</a>
        </div>
    </body>
    </html>
    ");
}

// Validasi kandidat dipilih
if (!isset($_POST['candidate_id']) || empty($_POST['candidate_id'])) {
    die("
    <!DOCTYPE html>
    <html lang='id'>
    <head>
        <meta charset='UTF-8'>
        <title>Kandidat Harus Dipilih</title>
        <style>
            body { font-family: Arial; text-align: center; padding: 50px; background: #f5f5f5; }
            .error { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 500px; margin: 0 auto; }
            a { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; }
        </style>
    </head>
    <body>
        <div class='error'>
            <h2>Kandidat Harus Dipilih</h2>
            <p>Silakan pilih salah satu kandidat terlebih dahulu.</p>
            <a href='vote.php'>Kembali ke Voting</a>
        </div>
    </body>
    </html>
    ");
}

$candidate_id = intval($_POST['candidate_id']);

// Cek apakah user sudah pernah voting
$cek_vote = mysqli_query($conn, "SELECT * FROM votes WHERE user_id='$user_id'");
if (mysqli_num_rows($cek_vote) > 0) {
    die("
    <!DOCTYPE html>
    <html lang='id'>
    <head>
        <meta charset='UTF-8'>
        <title>Sudah Voting</title>
        <style>
            body { font-family: Arial; text-align: center; padding: 50px; background: #f5f5f5; }
            .error { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 500px; margin: 0 auto; }
            a { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; }
        </style>
    </head>
    <body>
        <div class='error'>
            <h2>Anda Sudah Melakukan Voting</h2>
            <p>Setiap pemilih hanya dapat memberikan suara satu kali.</p>
            <a href='vote.php'>Kembali</a>
        </div>
    </body>
    </html>
    ");
}

// Validasi file foto
if (!isset($_FILES['foto_voting']) || $_FILES['foto_voting']['error'] === UPLOAD_ERR_NO_FILE) {
    die("
    <!DOCTYPE html>
    <html lang='id'>
    <head>
        <meta charset='UTF-8'>
        <title>Foto Wajib</title>
        <style>
            body { font-family: Arial; text-align: center; padding: 50px; background: #f5f5f5; }
            .error { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 500px; margin: 0 auto; }
            a { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; }
        </style>
    </head>
    <body>
        <div class='error'>
            <h2>Foto Wajib Diupload</h2>
            <p>Silakan upload foto selfie untuk verifikasi.</p>
            <a href='vote.php'>Kembali ke Voting</a>
        </div>
    </body>
    </html>
    ");
}

$file = $_FILES['foto_voting'];

// Konfigurasi upload
$upload_dir = dirname(__DIR__) . "/uploads/voters/";
$allowed_ext = ['jpg', 'jpeg', 'png'];
$max_size = 2 * 1024 * 1024; // 2MB

// Buat folder jika belum ada
if (!file_exists($upload_dir)) {
    if (!mkdir($upload_dir, 0777, true)) {
        die("
        <!DOCTYPE html>
        <html lang='id'>
        <head>
            <meta charset='UTF-8'>
            <title>Error Folder</title>
            <style>
                body { font-family: Arial; text-align: center; padding: 50px; background: #f5f5f5; }
                .error { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 500px; margin: 0 auto; }
            </style>
        </head>
        <body>
            <div class='error'>
                <h2>Gagal Membuat Folder Upload</h2>
                <p>Path: $upload_dir</p>
                <p>Hubungi administrator.</p>
            </div>
        </body>
        </html>
        ");
    }
}

// Cek error upload
if ($file['error'] !== UPLOAD_ERR_OK) {
    $error_msg = "Error upload tidak diketahui";
    switch ($file['error']) {
        case UPLOAD_ERR_INI_SIZE:
            $error_msg = 'File terlalu besar (server limit)';
            break;
        case UPLOAD_ERR_FORM_SIZE:
            $error_msg = 'File terlalu besar (form limit)';
            break;
        case UPLOAD_ERR_PARTIAL:
            $error_msg = 'File hanya terupload sebagian';
            break;
        case UPLOAD_ERR_NO_FILE:
            $error_msg = 'Tidak ada file yang diupload';
            break;
        case UPLOAD_ERR_NO_TMP_DIR:
            $error_msg = 'Folder temporary tidak ada';
            break;
        case UPLOAD_ERR_CANT_WRITE:
            $error_msg = 'Gagal menulis file ke disk';
            break;
        case UPLOAD_ERR_EXTENSION:
            $error_msg = 'Upload dihentikan oleh ekstensi PHP';
            break;
    }
    
    die("
    <!DOCTYPE html>
    <html lang='id'>
    <head>
        <meta charset='UTF-8'>
        <title>Error Upload</title>
        <style>
            body { font-family: Arial; text-align: center; padding: 50px; background: #f5f5f5; }
            .error { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 500px; margin: 0 auto; }
            a { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; }
        </style>
    </head>
    <body>
        <div class='error'>
            <h2>Error Upload File</h2>
            <p>$error_msg (Code: {$file['error']})</p>
            <a href='vote.php'>Kembali ke Voting</a>
        </div>
    </body>
    </html>
    ");
}

// Cek ukuran file
if ($file['size'] > $max_size) {
    die("
    <!DOCTYPE html>
    <html lang='id'>
    <head>
        <meta charset='UTF-8'>
        <title>File Terlalu Besar</title>
        <style>
            body { font-family: Arial; text-align: center; padding: 50px; background: #f5f5f5; }
            .error { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 500px; margin: 0 auto; }
            a { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; }
        </style>
    </head>
    <body>
        <div class='error'>
            <h2>File Terlalu Besar</h2>
            <p>Ukuran foto maksimal 2MB. Ukuran file Anda: " . round($file['size'] / 1024 / 1024, 2) . " MB</p>
            <a href='vote.php'>Kembali ke Voting</a>
        </div>
    </body>
    </html>
    ");
}

// Cek ekstensi file
$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($ext, $allowed_ext)) {
    die("
    <!DOCTYPE html>
    <html lang='id'>
    <head>
        <meta charset='UTF-8'>
        <title>Format File Salah</title>
        <style>
            body { font-family: Arial; text-align: center; padding: 50px; background: #f5f5f5; }
            .error { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 500px; margin: 0 auto; }
            a { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; }
        </style>
    </head>
    <body>
        <div class='error'>
            <h2>Format File Tidak Valid</h2>
            <p>Format foto harus JPG, JPEG, atau PNG. Format Anda: .$ext</p>
            <a href='vote.php'>Kembali ke Voting</a>
        </div>
    </body>
    </html>
    ");
}

// Generate nama file unik
$filename = "vote_" . $user_id . "_" . time() . "." . $ext;
$target_path = $upload_dir . $filename;

// Pindahkan file
if (!move_uploaded_file($file['tmp_name'], $target_path)) {
    die("
    <!DOCTYPE html>
    <html lang='id'>
    <head>
        <meta charset='UTF-8'>
        <title>Gagal Upload</title>
        <style>
            body { font-family: Arial; text-align: center; padding: 50px; background: #f5f5f5; }
            .error { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 500px; margin: 0 auto; }
            a { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; }
        </style>
    </head>
    <body>
        <div class='error'>
            <h2>Gagal Menyimpan Foto</h2>
            <p>Terjadi kesalahan saat menyimpan foto.</p>
            <a href='vote.php'>Kembali ke Voting</a>
        </div>
    </body>
    </html>
    ");
}

// Ambil informasi tambahan
$ip_address = $_SERVER['REMOTE_ADDR'];
$user_agent = $_SERVER['HTTP_USER_AGENT'];

// Cek apakah kandidat valid
$candidate_check = mysqli_query($conn, "SELECT id, name FROM candidates WHERE id = '$candidate_id'");
if (mysqli_num_rows($candidate_check) === 0) {
    @unlink($target_path);
    die("
    <!DOCTYPE html>
    <html lang='id'>
    <head>
        <meta charset='UTF-8'>
        <title>Kandidat Tidak Valid</title>
        <style>
            body { font-family: Arial; text-align: center; padding: 50px; background: #f5f5f5; }
            .error { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 500px; margin: 0 auto; }
            a { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; }
        </style>
    </head>
    <body>
        <div class='error'>
            <h2>Kandidat Tidak Valid</h2>
            <p>Kandidat yang Anda pilih tidak ditemukan.</p>
            <a href='vote.php'>Kembali ke Voting</a>
        </div>
    </body>
    </html>
    ");
}

$candidate_data = mysqli_fetch_assoc($candidate_check);

// Simpan vote ke database
$sql = "INSERT INTO votes (user_id, candidate_id, ip_address, foto_voting, user_agent, voted_at) 
        VALUES ('$user_id', '$candidate_id', '$ip_address', '$filename', '$user_agent', NOW())";

if (mysqli_query($conn, $sql)) {
    // Success - tampilkan halaman sukses
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Voting Berhasil</title>
        <style>
            * {
                margin: 0;
                padding: 0;
                box-sizing: border-box;
                font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            }

            body {
                background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
                min-height: 100vh;
                display: flex;
                justify-content: center;
                align-items: center;
                padding: 20px;
            }

            .success-container {
                background: white;
                padding: 50px 40px;
                border-radius: 25px;
                text-align: center;
                box-shadow: 0 20px 60px rgba(0,0,0,0.3);
                max-width: 600px;
                width: 100%;
                border: 4px solid #ffd700;
            }

            .check-circle {
                width: 80px;
                height: 80px;
                border-radius: 50%;
                background: #28a745;
                display: flex;
                align-items: center;
                justify-content: center;
                margin: 0 auto 20px;
            }

            .check-mark {
                color: white;
                font-size: 3rem;
            }

            h2 {
                color: #28a745;
                font-size: 2.5rem;
                margin-bottom: 15px;
            }

            .message {
                color: #6c757d;
                font-size: 1.1rem;
                line-height: 1.6;
                margin-bottom: 25px;
            }

            .candidate-info {
                background: #f8f9fa;
                padding: 20px;
                border-radius: 15px;
                margin: 20px 0;
                border: 2px solid #e9ecef;
            }

            .button-group {
                display: flex;
                gap: 15px;
                justify-content: center;
                margin-top: 30px;
                flex-wrap: wrap;
            }

            .btn {
                padding: 15px 35px;
                text-decoration: none;
                border-radius: 12px;
                font-size: 1.1rem;
                font-weight: 600;
                transition: all 0.3s ease;
                display: inline-flex;
                align-items: center;
                gap: 10px;
            }

            .btn-primary {
                background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
                color: white;
            }

            .btn-secondary {
                background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
                color: #1e3c72;
            }

            .btn:hover {
                transform: translateY(-3px);
                box-shadow: 0 8px 20px rgba(0,0,0,0.2);
            }

            @media (max-width: 768px) {
                .success-container {
                    padding: 30px 20px;
                }
                
                .button-group {
                    flex-direction: column;
                }
                
                .btn {
                    width: 100%;
                    justify-content: center;
                }
            }
        </style>
    </head>
    <body>
        <div class="success-container">
            <div class="check-circle">
                <div class="check-mark">✓</div>
            </div>
            
            <h2>Voting Berhasil!</h2>
            
            <p class="message">
                Terima kasih telah menggunakan hak pilih Anda. Suara Anda telah tercatat dalam sistem.
            </p>

            <div class="candidate-info">
                <h3>Kandidat Pilihan Anda:</h3>
                <p><strong><?= htmlspecialchars($candidate_data['name']) ?></strong></p>
            </div>

            <div class="button-group">
                <a href="logout.php" class="btn btn-primary">
                    🔐 Logout
                </a>
                <a href="../index.php" class="btn btn-secondary">
                    🏠 Halaman Utama
                </a>
            </div>
        </div>
    </body>
    </html>
    <?php
} else {
    // Hapus file jika gagal simpan ke database
    @unlink($target_path);
    
    die("
    <!DOCTYPE html>
    <html lang='id'>
    <head>
        <meta charset='UTF-8'>
        <title>Gagal Menyimpan</title>
        <style>
            body { font-family: Arial; text-align: center; padding: 50px; background: #f5f5f5; }
            .error { background: white; padding: 40px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); max-width: 500px; margin: 0 auto; }
            a { display: inline-block; margin-top: 20px; padding: 10px 20px; background: #007bff; color: white; text-decoration: none; border-radius: 5px; }
        </style>
    </head>
    <body>
        <div class='error'>
            <h2>Gagal Menyimpan Voting</h2>
            <p>Terjadi kesalahan database: " . htmlspecialchars(mysqli_error($conn)) . "</p>
            <a href='vote.php'>Kembali ke Voting</a>
        </div>
    </body>
    </html>
    ");
}
?>