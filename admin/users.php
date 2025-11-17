<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

require "../config.php";
require "../functions.php";

// Include QR Code library
require_once '../vendor/autoload.php';

// ===== DELETE USER =====
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    
    mysqli_begin_transaction($conn);
    
    try {
        $get_nim = mysqli_query($conn, "SELECT nim FROM users WHERE id = $id");
        $user_data = mysqli_fetch_assoc($get_nim);
        
        $delete_votes = mysqli_query($conn, "DELETE FROM votes WHERE user_id = $id");
        $delete_user = mysqli_query($conn, "DELETE FROM users WHERE id = $id");
        
        if ($user_data) {
            $qr_file = "../uploads/qr/" . $user_data['nim'] . ".png";
            if (file_exists($qr_file)) {
                unlink($qr_file);
            }
        }
        
        mysqli_commit($conn);
        header("Location: users.php?deleted=1");
        exit;
        
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $error_msg = "Gagal menghapus mahasiswa: " . $e->getMessage();
    }
}

// ===== GENERATE QR CODE =====
if (isset($_GET['generate_qr'])) {
    $user_id = intval($_GET['generate_qr']);
    
    $stmt = $conn->prepare("SELECT nim, username, qr_token FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        try {
            if (empty($user['qr_token'])) {
                $qr_token = bin2hex(random_bytes(16));
                $update_token = $conn->prepare("UPDATE users SET qr_token = ? WHERE id = ?");
                $update_token->bind_param("si", $qr_token, $user_id);
                $update_token->execute();
            } else {
                $qr_token = $user['qr_token'];
            }
            
            $qr_data = json_encode([
                'nim' => $user['nim'],
                'token' => $qr_token,
                'type' => 'evoting_login'
            ]);
            
            $qr = \Endroid\QrCode\QrCode::create($qr_data)
                ->setSize(400)
                ->setMargin(10);
            
            $writer = new \Endroid\QrCode\Writer\PngWriter();
            $result_qr = $writer->write($qr);
            
            $upload_dir = '../uploads/qr/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            
            $qr_filename = $user['nim'] . '.png';
            $qr_path = $upload_dir . $qr_filename;
            $result_qr->saveToFile($qr_path);
            
            $msg = "QR Code berhasil di-generate untuk <strong>" . htmlspecialchars($user['username']) . "</strong>!";
            
        } catch (Exception $e) {
            $error_msg = "Gagal generate QR Code: " . $e->getMessage();
        }
    } else {
        $error_msg = "User tidak ditemukan!";
    }
}

if (isset($_GET['deleted'])) {
    $msg = "Mahasiswa berhasil dihapus beserta data voting-nya!";
}

// ===== ADD USER =====
if ($_POST && isset($_POST['add_user'])) {
    $username = trim($_POST['username']);
    $nim = trim($_POST['nim']);
    $email = trim($_POST['email']);
    $phone = trim($_POST['phone']);

    $check_stmt = $conn->prepare("SELECT id FROM users WHERE nim = ?");
    $check_stmt->bind_param("s", $nim);
    $check_stmt->execute();
    $check_result = $check_stmt->get_result();

    if ($check_result->num_rows > 0) {
        $error_msg = "NIM <strong>$nim</strong> sudah terdaftar! Gunakan NIM lain.";
    } else {
        try {
            $qr_token = bin2hex(random_bytes(16));
            
            $stmt = $conn->prepare("INSERT INTO users (username, nim, email, phone, qr_token) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sssss", $username, $nim, $email, $phone, $qr_token);
            $stmt->execute();
            
            $new_user_id = $conn->insert_id;
            $msg = "Mahasiswa <strong>$username</strong> berhasil ditambahkan!";
            $stmt->close();
            
            // Auto-generate QR Code
            try {
                $qr_data = json_encode([
                    'nim' => $nim,
                    'token' => $qr_token,
                    'type' => 'evoting_login'
                ]);
                
                $qr = \Endroid\QrCode\QrCode::create($qr_data)
                    ->setSize(400)
                    ->setMargin(10);
                
                $writer = new \Endroid\QrCode\Writer\PngWriter();
                $result_qr = $writer->write($qr);
                
                $upload_dir = '../uploads/qr/';
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0777, true);
                }
                
                $qr_filename = $nim . '.png';
                $qr_path = $upload_dir . $qr_filename;
                $result_qr->saveToFile($qr_path);
                
                $msg .= " QR Code berhasil di-generate otomatis.";
                
            } catch (Exception $e) {
                $msg .= " Namun gagal generate QR Code: " . $e->getMessage();
            }
            
        } catch (mysqli_sql_exception $e) {
            $error_msg = "Gagal menambahkan mahasiswa: " . $e->getMessage();
        }
    }

    $check_stmt->close();
}

$q = mysqli_query($conn, "SELECT * FROM users ORDER BY id DESC");
$total_users = mysqli_num_rows($q);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Mahasiswa - E-Voting</title>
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
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .page-header-left h1 {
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

        .stats-badge {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            padding: 12px 20px;
            border-radius: 12px;
            font-weight: 600;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
            box-shadow: 0 4px 15px rgba(59, 130, 246, 0.3);
        }

        .success-alert, .error-alert {
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            animation: slideIn 0.5s ease;
        }

        .success-alert {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
        }

        .error-alert {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            box-shadow: 0 4px 15px rgba(239, 68, 68, 0.3);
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
            padding: 30px;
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
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            box-shadow: 0 4px 15px rgba(251, 191, 36, 0.3);
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 20px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group label {
            color: #1a365d;
            font-weight: 600;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .required {
            color: #ef4444;
        }

        .form-group input {
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
        }

        .form-group input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .btn-primary {
            background: linear-gradient(135deg, #1e40af 0%, #1e3a8a 100%);
            color: white;
            padding: 14px 30px;
            border: none;
            border-radius: 10px;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(30, 64, 175, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(30, 64, 175, 0.4);
        }

        /* TABLE */
        .table-controls {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            flex-wrap: wrap;
            gap: 15px;
        }

        .search-box {
            position: relative;
            flex: 1;
            max-width: 400px;
        }

        .search-box input {
            width: 100%;
            padding: 12px 15px 12px 45px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
        }

        .search-box input:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .search-icon {
            position: absolute;
            left: 15px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 18px;
            color: #64748b;
        }

        .table-container {
            overflow-x: auto;
            border-radius: 12px;
            box-shadow: 0 0 0 1px #e2e8f0;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            background: white;
        }

        thead {
            background: linear-gradient(135deg, #1a365d 0%, #2c5282 100%);
        }

        th {
            color: white;
            padding: 16px;
            text-align: left;
            font-weight: 600;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        td {
            padding: 16px;
            border-bottom: 1px solid #f1f5f9;
            color: #1e293b;
            font-size: 14px;
        }

        tbody tr {
            transition: all 0.3s ease;
        }

        tbody tr:hover {
            background: #f8fafc;
        }

        .user-id {
            font-weight: 700;
            color: #1a365d;
            background: #f1f5f9;
            padding: 6px 12px;
            border-radius: 8px;
            display: inline-block;
        }

        .user-name {
            font-weight: 600;
            color: #1e293b;
        }

        .user-nim {
            color: #3b82f6;
            font-weight: 600;
        }

        .user-email {
            color: #64748b;
            font-size: 13px;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-generate, .btn-qr, .btn-send, .btn-delete {
            color: white;
            padding: 8px 12px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 12px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.3s ease;
            border: none;
            cursor: pointer;
        }

        .btn-generate {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }

        .btn-qr {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }

        .btn-send {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
        }

        .btn-send.sent {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            cursor: default;
            opacity: 0.8;
        }

        .btn-delete {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
        }

        .btn-generate:hover, .btn-qr:hover, .btn-send:hover:not(.sent), .btn-delete:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
        }

        .qr-status {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .qr-status.ready {
            background: #d1fae5;
            color: #065f46;
        }

        .qr-status.pending {
            background: #fef3c7;
            color: #92400e;
        }

        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: #64748b;
        }

        .no-data-icon {
            font-size: 64px;
            margin-bottom: 20px;
        }

        .no-data h3 {
            font-size: 20px;
            margin-bottom: 10px;
            color: #1a365d;
        }

        /* Toast */
        .toast {
            position: fixed;
            bottom: 30px;
            right: 30px;
            background: white;
            padding: 20px 25px;
            border-radius: 12px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.2);
            display: none;
            align-items: center;
            gap: 15px;
            z-index: 9999;
            animation: slideUp 0.3s ease;
            min-width: 300px;
        }

        .toast.show {
            display: flex;
        }

        .toast.success {
            border-left: 4px solid #10b981;
        }

        .toast.error {
            border-left: 4px solid #ef4444;
        }

        .toast-icon {
            font-size: 24px;
        }

        .toast-message {
            flex: 1;
            color: #1e293b;
            font-weight: 500;
        }

        @keyframes slideUp {
            from {
                transform: translateY(100px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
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
    <!-- Toast Notification -->
    <div id="toast" class="toast">
        <span id="toastIcon" class="toast-icon"></span>
        <span id="toastMessage" class="toast-message"></span>
    </div>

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
            <a href="users.php" class="menu-item active">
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
            <a href="qr_generate.php" class="menu-item">
                <span class="menu-icon">📱</span>
                <span>Generate QR Code</span>
            </a>
            <a href="view_qr.php" class="menu-item">
                <span class="menu-icon">👁️</span>
                <span>Lihat QR Code</span>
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
            <div class="page-header-left">
                <h1>👥 Data Mahasiswa Pemilih</h1>
                <div class="breadcrumb">
                    <a href="index.php">Dashboard</a> / Data Mahasiswa
                </div>
            </div>
            <div class="stats-badge">
                <span style="font-size: 20px;">📊</span>
                <span>Total: <strong><?= $total_users ?></strong> Mahasiswa</span>
            </div>
        </div>

        <?php if(isset($msg)): ?>
            <div class="success-alert">
                <span style="font-size: 20px;">✓</span>
                <span><?= $msg ?></span>
            </div>
        <?php endif; ?>

        <?php if(isset($error_msg)): ?>
            <div class="error-alert">
                <span style="font-size: 20px;">⚠️</span>
                <span><?= $error_msg ?></span>
            </div>
        <?php endif; ?>

        <!-- FORM TAMBAH MAHASISWA -->
        <div class="card">
            <div class="card-header">
                <div class="card-icon">➕</div>
                <div>
                    <h2>Tambah Mahasiswa Baru</h2>
                    <p style="color: #64748b; font-size: 13px; margin-top: 5px;">Daftarkan mahasiswa yang berhak memilih (QR Code akan di-generate otomatis)</p>
                </div>
            </div>
            <form method="POST">
                <input type="hidden" name="add_user" value="1">
                <div class="form-grid">
                    <div class="form-group">
                        <label>
                            <span>👤</span>
                            <span>Username</span>
                            <span class="required">*</span>
                        </label>
                        <input name="username" type="text" placeholder="Masukkan username mahasiswa" required>
                    </div>
                    <div class="form-group">
                        <label>
                            <span>🎓</span>
                            <span>NIM</span>
                            <span class="required">*</span>
                        </label>
                        <input name="nim" type="text" placeholder="Masukkan NIM mahasiswa" required>
                    </div>
                    <div class="form-group">
                        <label>
                            <span>✉️</span>
                            <span>Email</span>
                        </label>
                        <input name="email" type="email" placeholder="contoh@email.com">
                    </div>
                    <div class="form-group">
                        <label>
                            <span>📱</span>
                            <span>No. WhatsApp</span>
                        </label>
                        <input name="phone" type="text" placeholder="08xxxxxxxxxx">
                    </div>
                </div>
                <button type="submit" class="btn-primary">
                    <span>✓</span>
                    <span>TAMBAH MAHASISWA</span>
                </button>
            </form>
        </div>

        <!-- DAFTAR MAHASISWA -->
        <div class="card">
            <div class="card-header">
                <div class="card-icon">📋</div>
                <div>
                    <h2>Daftar Mahasiswa Terdaftar</h2>
                    <p style="color: #64748b; font-size: 13px; margin-top: 5px;">Total <?= $total_users ?> mahasiswa terdaftar</p>
                </div>
            </div>

            <div class="table-controls">
                <div class="search-box">
                    <span class="search-icon">🔍</span>
                    <input type="text" id="searchInput" placeholder="Cari berdasarkan nama, NIM, atau email..." onkeyup="searchTable()">
                </div>
            </div>

            <?php if ($total_users > 0): ?>
                <div class="table-container">
                    <table id="usersTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>NIM</th>
                                <th>Email</th>
                                <th>WhatsApp</th>
                                <th>Status QR</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            mysqli_data_seek($q, 0);
                            while($row = mysqli_fetch_assoc($q)): 
                                $qr_file = "../uploads/qr/" . $row['nim'] . ".png";
                                $qr_exists = file_exists($qr_file);
                            ?>
                            <tr>
                                <td>
                                    <span class="user-id">#<?= $row['id'] ?></span>
                                </td>
                                <td>
                                    <span class="user-name"><?= htmlspecialchars($row['username']) ?></span>
                                </td>
                                <td>
                                    <span class="user-nim"><?= htmlspecialchars($row['nim']) ?></span>
                                </td>
                                <td>
                                    <span class="user-email"><?= htmlspecialchars($row['email']) ?: '-' ?></span>
                                </td>
                                <td>
                                    <span class="user-email"><?= htmlspecialchars($row['phone']) ?: '-' ?></span>
                                </td>
                                <td>
                                    <?php if($qr_exists): ?>
                                        <span class="qr-status ready">✓ Ready</span>
                                    <?php else: ?>
                                        <span class="qr-status pending">⏳ Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if($qr_exists): ?>
                                            <a href="<?= $qr_file ?>" 
                                               class="btn-qr"
                                               download
                                               title="Download QR Code">
                                               <span>📥</span>
                                               <span>QR</span>
                                            </a>

                                            <?php if(!empty($row['email'])): ?>
                                                <button class="btn-send <?= !empty($row['email_sent']) ? 'sent' : '' ?>" 
                                                        onclick="sendQR(<?= $row['id'] ?>, 'email')"
                                                        id="emailBtn<?= $row['id'] ?>"
                                                        title="<?= !empty($row['email_sent']) ? 'QR sudah dikirim via email' : 'Kirim QR via email' ?>">
                                                    <span><?= !empty($row['email_sent']) ? '✓' : '📧' ?></span>
                                                    <span><?= !empty($row['email_sent']) ? 'Terkirim' : 'Email' ?></span>
                                                </button>
                                            <?php endif; ?>

                                            <?php if(!empty($row['phone'])): ?>
                                                <button class="btn-send <?= !empty($row['wa_sent']) ? 'sent' : '' ?>" 
                                                        onclick="sendQR(<?= $row['id'] ?>, 'whatsapp')"
                                                        id="waBtn<?= $row['id'] ?>"
                                                        title="<?= !empty($row['wa_sent']) ? 'QR sudah dikirim via WhatsApp' : 'Kirim QR via WhatsApp' ?>">
                                                    <span><?= !empty($row['wa_sent']) ? '✓' : '💬' ?></span>
                                                    <span><?= !empty($row['wa_sent']) ? 'Terkirim' : 'WA' ?></span>
                                                </button>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <a href="users.php?generate_qr=<?= $row['id'] ?>" 
                                               class="btn-generate"
                                               title="Generate QR Code untuk <?= htmlspecialchars($row['username']) ?>"
                                               onclick="return confirm('Generate QR Code untuk <?= htmlspecialchars($row['username']) ?>?')">
                                               <span>⚡</span>
                                               <span>Generate QR</span>
                                            </a>
                                        <?php endif; ?>
                                        
                                        <a href="users.php?delete=<?= $row['id'] ?>" 
                                           class="btn-delete"
                                           title="Hapus mahasiswa <?= htmlspecialchars($row['username']) ?>"
                                           onclick="return confirm('⚠️ KONFIRMASI PENGHAPUSAN\n\n📋 Data yang akan dihapus:\nNama: <?= htmlspecialchars($row['username']) ?>\nNIM: <?= htmlspecialchars($row['nim']) ?>\n\n⚠️ PERHATIAN:\n• Semua data voting mahasiswa ini akan dihapus\n• File QR Code akan dihapus\n• Data tidak dapat dikembalikan\n\nYakin ingin melanjutkan?')">
                                           <span>🗑️</span>
                                           <span>Hapus</span>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="no-data">
                    <div class="no-data-icon">📭</div>
                    <h3>Belum Ada Mahasiswa Terdaftar</h3>
                    <p>Silakan tambahkan mahasiswa menggunakan form di atas</p>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        // Search table function
        function searchTable() {
            const input = document.getElementById('searchInput');
            const filter = input.value.toLowerCase();
            const table = document.getElementById('usersTable');
            const tr = table.getElementsByTagName('tr');

            for (let i = 1; i < tr.length; i++) {
                const tdUsername = tr[i].getElementsByTagName('td')[1];
                const tdNIM = tr[i].getElementsByTagName('td')[2];
                const tdEmail = tr[i].getElementsByTagName('td')[3];
                
                if (tdUsername || tdNIM || tdEmail) {
                    const usernameValue = tdUsername.textContent || tdUsername.innerText;
                    const nimValue = tdNIM.textContent || tdNIM.innerText;
                    const emailValue = tdEmail.textContent || tdEmail.innerText;
                    
                    if (usernameValue.toLowerCase().indexOf(filter) > -1 || 
                        nimValue.toLowerCase().indexOf(filter) > -1 || 
                        emailValue.toLowerCase().indexOf(filter) > -1) {
                        tr[i].style.display = '';
                    } else {
                        tr[i].style.display = 'none';
                    }
                }
            }
        }

        // Show toast notification
        function showToast(message, type = 'success') {
            const toast = document.getElementById('toast');
            const toastIcon = document.getElementById('toastIcon');
            const toastMessage = document.getElementById('toastMessage');

            toastIcon.textContent = type === 'success' ? '✓' : '⚠️';
            toastMessage.textContent = message;

            toast.className = 'toast ' + type + ' show';

            setTimeout(() => {
                toast.classList.remove('show');
            }, 5000);
        }

        // Send QR Code function
        function sendQR(userId, method) {
            const btnId = method === 'email' ? 'emailBtn' + userId : 'waBtn' + userId;
            const btn = document.getElementById(btnId);
            
            // Jika sudah terkirim, tidak perlu kirim lagi
            if (btn.classList.contains('sent')) {
                showToast('QR Code sudah pernah dikirim sebelumnya', 'error');
                return;
            }

            // Disable button sementara
            btn.disabled = true;
            btn.style.opacity = '0.6';
            btn.style.cursor = 'wait';
            
            const originalHTML = btn.innerHTML;
            btn.innerHTML = '<span>⏳</span><span>Mengirim...</span>';

            // Kirim request
            fetch('send_qr.php?id=' + userId + '&method=' + method)
                .then(response => {
                    // Log response untuk debug
                    console.log('Response status:', response.status);
                    console.log('Response headers:', response.headers);
                    
                    return response.text();
                })
                .then(text => {
                    console.log('Response text:', text);
                    
                    // Coba parse JSON
                    let data;
                    try {
                        data = JSON.parse(text);
                    } catch (e) {
                        console.error('JSON parse error:', e);
                        console.error('Response was:', text);
                        throw new Error('Server mengembalikan response yang tidak valid. Cek console untuk detail.');
                    }
                    
                    if (data.success) {
                        // Update button menjadi terkirim
                        btn.classList.add('sent');
                        btn.innerHTML = '<span>✓</span><span>Terkirim</span>';
                        btn.disabled = false;
                        btn.style.opacity = '1';
                        btn.style.cursor = 'default';
                        
                        showToast(data.message, 'success');
                        
                        // Jika WhatsApp, buka link WA
                        if (method === 'whatsapp' && data.redirect) {
                            setTimeout(() => {
                                window.open(data.redirect, '_blank');
                            }, 500);
                        }
                    } else {
                        // Kembalikan button
                        btn.disabled = false;
                        btn.style.opacity = '1';
                        btn.style.cursor = 'pointer';
                        btn.innerHTML = originalHTML;
                        
                        showToast(data.message || 'Gagal mengirim QR Code', 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    
                    // Kembalikan button
                    btn.disabled = false;
                    btn.style.opacity = '1';
                    btn.style.cursor = 'pointer';
                    btn.innerHTML = originalHTML;
                    
                    showToast('Terjadi kesalahan: ' + error.message, 'error');
                });
        }

        // Auto-hide alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            const alerts = document.querySelectorAll('.success-alert, .error-alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    alert.style.animation = 'slideIn 0.5s ease reverse';
                    setTimeout(() => {
                        alert.style.display = 'none';
                    }, 500);
                }, 5000);
            });
        });
    </script>
</body>
</html>