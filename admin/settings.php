<?php
session_start();
require "../config.php";

if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

// CSRF generate
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['csrf_token'];

// Ambil semua settings dengan prepared statement
$settings_result = mysqli_query($conn, "SELECT k, v FROM settings");
$settings = [];
while ($row = mysqli_fetch_assoc($settings_result)) {
    $settings[$row['k']] = $row['v'];
}

$voting_status = intval($settings['voting_open'] ?? 0);
$email_admin = $settings['email_admin'] ?? '';

// Proses form
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    // CSRF Check
    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        die("CSRF Verification Failed!");
    }

    // Handle voting action (buka/tutup)
    if (isset($_POST['voting_action'])) {
        $new_status = $_POST['voting_action'] === 'open' ? '1' : '0';
        
        // Gunakan prepared statement untuk keamanan
        $stmt = $conn->prepare("UPDATE settings SET v=? WHERE k='voting_open'");
        $stmt->bind_param("s", $new_status);
        
        if ($stmt->execute()) {
            $voting_status = intval($new_status);
            $_SESSION['success_message'] = 'Status voting berhasil ' . ($new_status === '1' ? 'dibuka' : 'ditutup');
        } else {
            $_SESSION['error_message'] = 'Gagal mengubah status voting';
        }
        
        $stmt->close();
        
        // Redirect untuk refresh data
        header("Location: settings.php");
        exit;
    }

    // Handle email update
    if (isset($_POST['update_email'])) {
        $new_email = trim($_POST['email_admin']);
        
        if (filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
            $stmt = $conn->prepare("UPDATE settings SET v=? WHERE k='email_admin'");
            $stmt->bind_param("s", $new_email);
            
            if ($stmt->execute()) {
                $email_admin = $new_email;
                $_SESSION['success_message'] = 'Email admin berhasil diperbarui';
            } else {
                $_SESSION['error_message'] = 'Gagal memperbarui email admin';
            }
            
            $stmt->close();
        } else {
            $_SESSION['error_message'] = 'Format email tidak valid';
        }
        
        header("Location: settings.php");
        exit;
    }
}

// Ambil pesan notifikasi jika ada
$success_message = $_SESSION['success_message'] ?? '';
$error_message = $_SESSION['error_message'] ?? '';
unset($_SESSION['success_message'], $_SESSION['error_message']);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan Sistem - E-Voting</title>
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

        /* NOTIFICATION STYLES */
        .notification {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 15px 25px;
            border-radius: 10px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.2);
            z-index: 9999;
            animation: slideIn 0.3s ease;
            max-width: 400px;
        }

        .notification.success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }

        .notification.error {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
        }

        @keyframes slideIn {
            from {
                transform: translateX(400px);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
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
            transition: all 0.3s ease;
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
            margin-top: 2px;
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
            transform: translateX(5px);
        }

        .menu-item.active {
            background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
            color: #1a365d;
            font-weight: 600;
            box-shadow: 0 4px 15px rgba(251, 191, 36, 0.3);
        }

        .menu-icon {
            font-size: 20px;
            width: 24px;
            text-align: center;
        }

        .logout-item {
            position: absolute;
            bottom: 30px;
            left: 15px;
            right: 15px;
        }

        .logout-item .menu-item {
            background: rgba(239, 68, 68, 0.1);
            color: #fca5a5;
        }

        .logout-item .menu-item:hover {
            background: #ef4444;
            color: white;
        }

        /* MAIN CONTENT */
        .main-content {
            margin-left: 260px;
            padding: 30px;
            min-height: 100vh;
        }

        /* HEADER */
        .top-header {
            background: white;
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            border-left: 4px solid #1e3c72;
        }

        .header-left h1 {
            color: #1e3c72;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .header-left p {
            color: #64748b;
            font-size: 14px;
        }

        /* SETTINGS CARDS */
        .settings-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(400px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .settings-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            overflow: hidden;
            transition: all 0.3s ease;
            border: 2px solid #e2e8f0;
        }

        .settings-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.12);
        }

        .card-header {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            padding: 20px 25px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .card-icon {
            width: 50px;
            height: 50px;
            background: rgba(255,255,255,0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .card-title {
            font-size: 18px;
            font-weight: 600;
        }

        .card-content {
            padding: 25px;
        }

        /* VOTING CONTROL */
        .status-indicator {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
            padding: 15px;
            border-radius: 10px;
            background: #f8fafc;
        }

        .status-dot {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        .status-open .status-dot {
            background: #10b981;
        }

        .status-closed .status-dot {
            background: #ef4444;
        }

        .status-text {
            font-weight: 600;
            color: #1e3c72;
        }

        .status-open .status-text {
            color: #10b981;
        }

        .status-closed .status-text {
            color: #ef4444;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        .control-buttons {
            display: flex;
            gap: 12px;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            font-size: 14px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }

        .btn-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
        }

        .btn-warning {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }

        .btn:active {
            transform: translateY(0);
        }

        /* FORM STYLES */
        .form-group {
            margin-bottom: 20px;
        }

        .form-label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #1e3c72;
            font-size: 14px;
        }

        .form-control {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            background: #f8fafc;
        }

        .form-control:focus {
            outline: none;
            border-color: #3b82f6;
            background: white;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .form-text {
            font-size: 12px;
            color: #64748b;
            margin-top: 5px;
        }

        /* SYSTEM INFO */
        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }

        .info-item {
            background: #f8fafc;
            padding: 15px;
            border-radius: 10px;
            border-left: 4px solid #f59e0b;
        }

        .info-label {
            font-size: 12px;
            color: #64748b;
            margin-bottom: 5px;
        }

        .info-value {
            font-weight: 600;
            color: #1e3c72;
            font-size: 14px;
        }

        /* DANGER ZONE */
        .danger-zone {
            background: white;
            border-radius: 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            border: 2px solid #fee2e2;
            margin-top: 30px;
        }

        .danger-header {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            padding: 20px 25px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .danger-content {
            padding: 25px;
        }

        .danger-text {
            color: #991b1b;
            margin-bottom: 20px;
            font-size: 14px;
        }

        /* RESPONSIVE */
        @media (max-width: 1024px) {
            .settings-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main-content {
                margin-left: 0;
            }

            .control-buttons {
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
    <!-- NOTIFICATION -->
    <?php if ($success_message): ?>
        <div class="notification success" id="notification">
            ✅ <?= htmlspecialchars($success_message) ?>
        </div>
    <?php endif; ?>

    <?php if ($error_message): ?>
        <div class="notification error" id="notification">
            ❌ <?= htmlspecialchars($error_message) ?>
        </div>
    <?php endif; ?>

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
            <a href="settings.php" class="menu-item active">
                <span class="menu-icon">⚙️</span>
                <span>Pengaturan</span>
            </a>
        </div>

        <div class="menu-section" style="margin-top: 30px;">
            <div class="menu-title">Laporan</div>
            <a href="recap.php" class="menu-item">
                <span class="menu-icon">📈</span>
                <span>Rekapitulasi</span>
            </a>
            <a href="qr_generate.php" class="menu-item">
                <span class="menu-icon">📱</span>
                <span>Generate QR Code</span>
            </a>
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
        <!-- HEADER -->
        <div class="top-header">
            <div class="header-left">
                <h1>⚙️ Pengaturan Sistem</h1>
                <p>Kelola pengaturan dan konfigurasi sistem E-Voting</p>
            </div>
        </div>

        <!-- SETTINGS GRID -->
        <div class="settings-grid">
            <!-- VOTING CONTROL CARD -->
            <div class="settings-card">
                <div class="card-header">
                    <div class="card-icon">🗳️</div>
                    <div class="card-title">Kontrol Voting</div>
                </div>
                <div class="card-content">
                    <div class="status-indicator <?= $voting_status ? 'status-open' : 'status-closed' ?>">
                        <div class="status-dot"></div>
                        <div class="status-text">
                            <?= $voting_status ? "Voting Sedang Dibuka" : "Voting Sedang Ditutup" ?>
                        </div>
                    </div>
                    
                    <form method="POST" onsubmit="return confirmAction(event)">
                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                        
                        <div class="control-buttons">
                            <?php if (!$voting_status): ?>
                                <button type="submit" name="voting_action" value="open" class="btn btn-primary">
                                    <span>🔓</span>
                                    Buka Voting
                                </button>
                            <?php else: ?>
                                <button type="submit" name="voting_action" value="close" class="btn btn-danger">
                                    <span>🔒</span>
                                    Tutup Voting
                                </button>
                            <?php endif; ?>
                        </div>
                        
                        <div class="form-text">
                            <?php if ($voting_status): ?>
                                <span style="color: #10b981;">• Mahasiswa dapat melakukan voting</span><br>
                                <span style="color: #10b981;">• Sistem menerima suara masuk</span>
                            <?php else: ?>
                                <span style="color: #ef4444;">• Voting tidak dapat dilakukan</span><br>
                                <span style="color: #ef4444;">• Sistem tidak menerima suara</span>
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>

            <!-- EMAIL SETTINGS CARD -->
            <div class="settings-card">
                <div class="card-header">
                    <div class="card-icon">📧</div>
                    <div class="card-title">Email Admin</div>
                </div>
                <div class="card-content">
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                        
                        <div class="form-group">
                            <label class="form-label">Alamat Email Admin</label>
                            <input type="email" name="email_admin" value="<?= htmlspecialchars($email_admin) ?>" 
                                   class="form-control" placeholder="admin@example.com" required>
                            <div class="form-text">
                                Email ini akan digunakan untuk notifikasi dan komunikasi sistem
                            </div>
                        </div>
                        
                        <button type="submit" name="update_email" class="btn btn-warning">
                            <span>💾</span>
                            Simpan Perubahan
                        </button>
                    </form>
                </div>
            </div>

            <!-- SYSTEM INFO CARD -->
            <div class="settings-card">
                <div class="card-header">
                    <div class="card-icon">💻</div>
                    <div class="card-title">Informasi Sistem</div>
                </div>
                <div class="card-content">
                    <div class="info-grid">
                        <div class="info-item">
                            <div class="info-label">Versi PHP</div>
                            <div class="info-value"><?= phpversion() ?></div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Versi MySQL</div>
                            <div class="info-value">
                                <?= mysqli_get_server_info($conn) ?>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Waktu Server</div>
                            <div class="info-value" id="serverTime">
                                <?= date('d M Y H:i:s') ?>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="info-label">Zona Waktu</div>
                            <div class="info-value">
                                <?= date_default_timezone_get() ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- DANGER ZONE -->
        <div class="danger-zone">
            <div class="danger-header">
                <div class="card-icon">⚠️</div>
                <div class="card-title">Zona Berbahaya</div>
            </div>
            <div class="danger-content">
                <div class="danger-text">
                    <strong>Peringatan:</strong> Tindakan di bawah ini dapat mempengaruhi keseluruhan sistem. 
                    Harap berhati-hati dan pastikan Anda memahami konsekuensinya.
                </div>
                
                <div class="control-buttons">
                    <button class="btn btn-danger" onclick="showResetConfirmation()">
                        <span>🔄</span>
                        Reset Data Voting
                    </button>
                    
                    <button class="btn btn-danger" onclick="showClearConfirmation()">
                        <span>🗑️</span>
                        Hapus Semua Data
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Konfirmasi sebelum mengubah status voting
        function confirmAction(event) {
            const button = event.submitter;
            const action = button.value;
            let message = '';
            
            if (action === 'open') {
                message = '✅ Apakah Anda yakin ingin MEMBUKA voting?\n\nMahasiswa akan dapat melakukan voting setelah ini.';
            } else {
                message = '⚠️ Apakah Anda yakin ingin MENUTUP voting?\n\nMahasiswa tidak akan dapat melakukan voting setelah ini.';
            }
            
            return confirm(message);
        }

        function showResetConfirmation() {
            if (confirm('⚠️ PERINGATAN!\n\nAnda akan menghapus semua data voting. Tindakan ini tidak dapat dibatalkan!\n\nData yang akan dihapus:\n• Semua hasil voting\n• Data pemilihan\n\nApakah Anda yakin?')) {
                alert('Fitur reset data voting akan diimplementasikan di sini.');
                // window.location.href = 'reset_voting.php';
            }
        }

        function showClearConfirmation() {
            if (confirm('🚨 PERINGATAN KRITIS!\n\nAnda akan menghapus SEMUA data sistem!\n\nData yang akan dihapus:\n• Semua hasil voting\n• Data kandidat\n• Data mahasiswa\n• Semua pengaturan\n\nTindakan ini TIDAK DAPAT DIBATALKAN!\n\nApakah Anda benar-benar yakin?')) {
                alert('Fitur hapus semua data akan diimplementasikan di sini.');
                // window.location.href = 'clear_all_data.php';
            }
        }

        // Auto hide notification after 5 seconds
        const notification = document.getElementById('notification');
        if (notification) {
            setTimeout(() => {
                notification.style.animation = 'slideIn 0.3s ease reverse';
                setTimeout(() => {
                    notification.remove();
                }, 300);
            }, 5000);
        }

        // Auto refresh waktu setiap detik
        function updateTime() {
            const now = new Date();
            const timeElement = document.getElementById('serverTime');
            if (timeElement) {
                timeElement.textContent = now.toLocaleDateString('id-ID', { 
                    day: '2-digit', 
                    month: 'short', 
                    year: 'numeric',
                    hour: '2-digit',
                    minute: '2-digit',
                    second: '2-digit'
                });
            }
        }
        
        setInterval(updateTime, 1000);
    </script>
</body>
</html>