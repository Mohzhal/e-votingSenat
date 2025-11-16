<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

require "../config.php";
require "../vendor/phpqrcode/qrlib.php";

// Folder QR
$qrFolder = "../uploads/qr/";
if (!file_exists($qrFolder)) {
    mkdir($qrFolder, 0777, true);
}


$generated = false;
$updated = 0;
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $q = mysqli_query($conn, "SELECT id, username, nim, qr_token FROM users");
    
    // UBAH SESUAI DENGAN URL SERVER ANDA
    $base_url = "http://localhost/evoting/mahasiswa/login_qr.php"; 
    
    while($row = mysqli_fetch_assoc($q)) {
        // jika token kosong → buat baru
        if (empty($row['qr_token'])) {
            $token = bin2hex(random_bytes(16));
            
            $stmt = $conn->prepare("UPDATE users SET qr_token=? WHERE id=?");
            $stmt->bind_param("si", $token, $row['id']);
            
            if (!$stmt->execute()) {
                $errors[] = "GAGAL update token untuk ID ".$row['id']." : ".$stmt->error;
                continue;
            }
            
            $stmt->close();
            $updated++;
        } else {
            $token = $row['qr_token'];
        }
        
        // Buat URL QR
        $url = $base_url . "?token=" . urlencode($token);
        
        // Buat file QR
        $filename = $qrFolder . $row['nim'] . ".png";
        QRcode::png($url, $filename, QR_ECLEVEL_L, 4);
    }
    
    $generated = true;
}

// Get user count
$user_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users"))['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate QR Code - E-Voting</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f0f2f5;
            overflow-x: hidden;
        }

        /* SIDEBAR */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 260px;
            height: 100vh;
            background: linear-gradient(180deg, #1a365d 0%, #2c5282 100%);
            padding: 30px 0;
            box-shadow: 4px 0 10px rgba(0,0,0,0.1);
            z-index: 1000;
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 0 25px 30px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            margin-bottom: 30px;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 12px;
            color: white;
            text-decoration: none;
        }

        .logo-icon {
            width: 45px;
            height: 45px;
            background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            box-shadow: 0 4px 15px rgba(251, 191, 36, 0.3);
        }

        .logo-text h2 {
            font-size: 20px;
            font-weight: 700;
            color: white;
        }

        .logo-text p {
            font-size: 11px;
            color: rgba(255,255,255,0.7);
        }

        .menu-section {
            padding: 0 15px;
        }

        .menu-title {
            color: rgba(255,255,255,0.5);
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            padding: 0 15px;
            margin-bottom: 10px;
        }

        .menu-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            border-radius: 10px;
            margin-bottom: 5px;
            transition: all 0.3s ease;
            font-size: 14px;
        }

        .menu-item:hover {
            background: rgba(255,255,255,0.1);
            color: white;
        }

        .menu-item.active {
            background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
            color: #1a365d;
            font-weight: 600;
        }

        .menu-icon {
            font-size: 20px;
            width: 24px;
        }

        .logout-item {
            position: absolute;
            bottom: 30px;
            left: 15px;
            right: 15px;
        }

        /* MAIN CONTENT */
        .main-content {
            margin-left: 260px;
            padding: 30px;
            min-height: 100vh;
        }

        .page-header {
            background: white;
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .page-header h1 {
            color: #1a365d;
            font-size: 28px;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .breadcrumb {
            color: #64748b;
            font-size: 14px;
            margin-top: 8px;
        }

        .breadcrumb a {
            color: #3b82f6;
            text-decoration: none;
        }

        .alert {
            padding: 20px 25px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 15px;
            font-weight: 500;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            animation: slideIn 0.5s ease;
        }

        .alert-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }

        .alert-error {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
        }

        @keyframes slideIn {
            from {
                transform: translateY(-20px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }

        .card {
            background: white;
            border-radius: 15px;
            padding: 35px;
            margin-bottom: 25px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .card-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f1f5f9;
        }

        .card-header h2 {
            color: #1a365d;
            font-size: 20px;
            font-weight: 700;
        }

        .card-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            box-shadow: 0 4px 15px rgba(251, 191, 36, 0.3);
        }

        .info-box {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            padding: 20px 25px;
            border-radius: 12px;
            margin-bottom: 30px;
            display: flex;
            align-items: start;
            gap: 15px;
        }

        .info-icon {
            width: 50px;
            height: 50px;
            background: rgba(255,255,255,0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            flex-shrink: 0;
        }

        .info-content p {
            line-height: 1.7;
            font-size: 14px;
            margin: 5px 0;
        }

        .warning-box {
            background: #fff7ed;
            border: 2px solid #fb923c;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 25px;
            display: flex;
            align-items: start;
            gap: 15px;
        }

        .warning-icon {
            font-size: 28px;
            flex-shrink: 0;
        }

        .warning-content {
            color: #7c2d12;
            line-height: 1.6;
        }

        .warning-content strong {
            display: block;
            font-size: 16px;
            margin-bottom: 8px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-box {
            background: #f8fafc;
            padding: 20px;
            border-radius: 12px;
            border: 2px solid #e2e8f0;
        }

        .stat-label {
            color: #64748b;
            font-size: 13px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 8px;
        }

        .stat-value {
            color: #1a365d;
            font-size: 32px;
            font-weight: 700;
        }

        .btn-generate {
            background: linear-gradient(135deg, #1e40af 0%, #1e3a8a 100%);
            color: white;
            padding: 16px 40px;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(30, 64, 175, 0.3);
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-generate:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(30, 64, 175, 0.4);
        }

        .result-box {
            background: #f8fafc;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 25px;
            margin-top: 25px;
        }

        .result-item {
            display: flex;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #e2e8f0;
        }

        .result-item:last-child {
            border-bottom: none;
        }

        .result-label {
            color: #64748b;
            font-weight: 500;
        }

        .result-value {
            color: #1a365d;
            font-weight: 700;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <!-- SIDEBAR -->
    <div class="sidebar">
        <div class="sidebar-header">
            <a href="index.php" class="logo">
                <div class="logo-icon">🎓</div>
                <div class="logo-text">
                    <h2>E-Voting</h2>
                    <p>Admin Panel</p>
                </div>
            </a>
        </div>

        <div class="menu-section">
            <div class="menu-title">Menu Utama</div>
            <a href="index.php" class="menu-item">
                <span class="menu-icon">📊</span>
                <span>Dashboard</span>
            </a>
            <a href="users.php" class="menu-item">
                <span class="menu-icon">👥</span>
                <span>Data Mahasiswa</span>
            </a>
            <a href="candidates.php" class="menu-item">
                <span class="menu-icon">🏆</span>
                <span>Data Calon Ketua</span>
            </a>
            <a href="settings.php" class="menu-item">
                <span class="menu-icon">⚙️</span>
                <span>Pengaturan</span>
            </a>
        </div>

        <div class="menu-section" style="margin-top: 30px;">
            <div class="menu-title">QR Code</div>
            <a href="qr_generate.php" class="menu-item active">
                <span class="menu-icon">📱</span>
                <span>Generate QR Code</span>
            </a>
        </div>

        <div class="menu-section" style="margin-top: 30px;">
            <div class="menu-title">Laporan</div>
            <a href="export_excel.php" class="menu-item">
                <span class="menu-icon">📊</span>
                <span>Export Excel</span>
            </a>
            <a href="export_pdf.php" class="menu-item">
                <span class="menu-icon">📄</span>
                <span>Export PDF</span>
            </a>
        </div>

        <div class="logout-item">
            <a href="logout.php" class="menu-item">
                <span class="menu-icon">🚪</span>
                <span>Logout</span>
            </a>
        </div>
    </div>

    <!-- MAIN CONTENT -->
    <div class="main-content">
        <div class="page-header">
            <h1>📱 Generate QR Code Login</h1>
            <div class="breadcrumb">
                <a href="index.php">Dashboard</a> / Generate QR Code
            </div>
        </div>

        <?php if($generated && empty($errors)): ?>
            <div class="alert alert-success">
                <span style="font-size: 24px;">✓</span>
                <div>
                    <strong>QR Code Berhasil Dibuat!</strong>
                    <p style="margin-top: 5px; opacity: 0.9;">Semua QR code telah berhasil di-generate dan tersimpan.</p>
                </div>
            </div>
        <?php endif; ?>

        <?php if(!empty($errors)): ?>
            <div class="alert alert-error">
                <span style="font-size: 24px;">⚠️</span>
                <div>
                    <strong>Terjadi Error!</strong>
                    <ul style="margin-top: 10px; padding-left: 20px;">
                        <?php foreach($errors as $error): ?>
                            <li><?= $error ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        <?php endif; ?>

        <div class="info-box">
            <div class="info-icon">💡</div>
            <div class="info-content">
                <strong style="font-size: 16px;">Tentang Fitur Generate QR Code</strong>
                <p>Fitur ini akan membuat QR Code unik untuk setiap mahasiswa yang dapat digunakan untuk login otomatis ke sistem voting.</p>
                <p><strong>⚠️ PENTING:</strong> Pastikan URL di file qr_generate.php sudah sesuai dengan domain/server Anda!</p>
            </div>
        </div>

        <div class="warning-box">
            <div class="warning-icon">🔧</div>
            <div class="warning-content">
                <strong>Konfigurasi URL</strong>
                <p>Sebelum generate, pastikan variabel <code>$base_url</code> di file <code>qr_generate.php</code> sudah disesuaikan dengan URL server Anda.</p>
                <p style="margin-top: 8px;">Contoh: <code>http://localhost/evoting/mahasiswa/login_qr.php</code></p>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <div class="card-icon">📊</div>
                <div>
                    <h2>Statistik Data</h2>
                    <p style="color: #64748b; font-size: 13px; margin-top: 5px;">Ringkasan data mahasiswa terdaftar</p>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-box">
                    <div class="stat-label">Total Mahasiswa</div>
                    <div class="stat-value"><?= $user_count ?></div>
                </div>
                <div class="stat-box">
                    <div class="stat-label">QR Code Akan Dibuat</div>
                    <div class="stat-value"><?= $user_count ?></div>
                </div>
                <div class="stat-box">
                    <div class="stat-label">Status</div>
                    <div class="stat-value" style="font-size: 20px;">
                        <?= $generated ? '✅ Selesai' : '⏳ Siap' ?>
                    </div>
                </div>
            </div>

            <form method="POST">
                <button type="submit" class="btn-generate">
                    <span style="font-size: 20px;">📱</span>
                    <span>GENERATE QR CODE UNTUK SEMUA MAHASISWA</span>
                </button>
            </form>

            <?php if($generated): ?>
                <div class="result-box">
                    <h3 style="color: #1a365d; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <span>📋</span>
                        <span>Hasil Generate</span>
                    </h3>
                    <div class="result-item">
                        <span class="result-label">Token Baru Dibuat</span>
                        <span class="result-value"><?= $updated ?> mahasiswa</span>
                    </div>
                    <div class="result-item">
                        <span class="result-label">Total QR Code</span>
                        <span class="result-value"><?= $user_count ?> file</span>
                    </div>
                    <div class="result-item">
                        <span class="result-label">Lokasi File</span>
                        <span class="result-value">../uploads/qr/</span>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="card">
            <div class="card-header">
                <div class="card-icon">📖</div>
                <div>
                    <h2>Cara Penggunaan</h2>
                    <p style="color: #64748b; font-size: 13px; margin-top: 5px;">Langkah-langkah menggunakan QR Code</p>
                </div>
            </div>
            
            <div style="line-height: 2; color: #1e293b;">
                <p><strong style="color: #1a365d;">1️⃣ Klik tombol "Generate QR Code"</strong></p>
                <p style="padding-left: 30px; color: #64748b;">Sistem akan membuat QR Code unik untuk setiap mahasiswa</p>
                
                <p style="margin-top: 15px;"><strong style="color: #1a365d;">2️⃣ Download QR Code</strong></p>
                <p style="padding-left: 30px; color: #64748b;">File tersimpan di folder uploads/qr/ dengan nama NIM.png</p>
                
                <p style="margin-top: 15px;"><strong style="color: #1a365d;">3️⃣ Distribusikan ke Mahasiswa</strong></p>
                <p style="padding-left: 30px; color: #64748b;">Berikan QR Code kepada masing-masing mahasiswa melalui menu Data Mahasiswa</p>
                
                <p style="margin-top: 15px;"><strong style="color: #1a365d;">4️⃣ Mahasiswa Scan QR</strong></p>
                <p style="padding-left: 30px; color: #64748b;">Mahasiswa scan QR Code untuk login otomatis dan melakukan voting</p>
            </div>
        </div>
    </div>
</body>
</html>