<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

require "../config.php";
require "../functions.php";

// ===== DELETE CANDIDATE =====
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    mysqli_query($conn, "DELETE FROM candidates WHERE id=$id");
    header("Location: candidates.php");
    exit;
}

// ===== ADD CANDIDATE =====
if ($_POST) {
    $name = $_POST['name'];
    $bio = $_POST['bio'];
    $visi = $_POST['visi'];
    $misi = $_POST['misi'];

    // upload foto
    $photo = "";
    if ($_FILES['photo']['name']) {
        $photo = time() . "_" . $_FILES['photo']['name'];
        move_uploaded_file($_FILES['photo']['tmp_name'], "../uploads/candidates/" . $photo);
    }

    mysqli_query($conn, 
        "INSERT INTO candidates (name, bio, visi, misi, photo)
         VALUES ('$name', '$bio', '$visi', '$misi', '$photo')");

    $msg = "Calon ketua berhasil ditambahkan!";
}

// LOAD DATA
$q = mysqli_query($conn, "SELECT * FROM candidates ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Calon Ketua - E-Voting</title>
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

        .success-alert {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
            padding: 15px 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            font-weight: 500;
            box-shadow: 0 4px 15px rgba(16, 185, 129, 0.3);
            animation: slideIn 0.5s ease;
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
            gap: 12px;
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
            gap: 20px;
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

        .form-group input[type="text"],
        .form-group textarea,
        .form-group input[type="file"] {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 14px;
            transition: all 0.3s ease;
            font-family: 'Poppins', sans-serif;
        }

        .form-group textarea {
            min-height: 120px;
            resize: vertical;
        }

        .form-group input:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #3b82f6;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
        }

        .file-input-wrapper {
            position: relative;
            overflow: hidden;
            display: inline-block;
            width: 100%;
        }

        .file-input-wrapper input[type="file"] {
            cursor: pointer;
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

        /* CANDIDATES GRID */
        .candidates-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
            gap: 25px;
        }

        .candidate-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .candidate-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
            border-color: #fbbf24;
        }

        .candidate-photo-wrapper {
            width: 100%;
            height: 220px;
            overflow: hidden;
            background: linear-gradient(135deg, #1a365d 0%, #2c5282 100%);
            position: relative;
        }

        .candidate-photo {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .candidate-badge {
            position: absolute;
            top: 15px;
            left: 15px;
            background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
            color: #1a365d;
            padding: 6px 15px;
            border-radius: 20px;
            font-weight: 700;
            font-size: 12px;
            box-shadow: 0 4px 15px rgba(251, 191, 36, 0.5);
        }

        .candidate-info {
            padding: 20px;
        }

        .candidate-name {
            color: #1a365d;
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .info-section {
            margin-bottom: 15px;
        }

        .info-label {
            color: #64748b;
            font-size: 12px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 5px;
        }

        .info-content {
            color: #1e293b;
            font-size: 14px;
            line-height: 1.6;
            max-height: 100px;
            overflow-y: auto;
            padding: 10px;
            background: #f8fafc;
            border-radius: 8px;
        }

        .info-content::-webkit-scrollbar {
            width: 4px;
        }

        .info-content::-webkit-scrollbar-track {
            background: #e2e8f0;
            border-radius: 4px;
        }

        .info-content::-webkit-scrollbar-thumb {
            background: #94a3b8;
            border-radius: 4px;
        }

        .candidate-actions {
            padding: 15px 20px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .btn-delete {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-delete:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(239, 68, 68, 0.4);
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

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .main-content {
                margin-left: 0;
            }
            .candidates-grid {
                grid-template-columns: 1fr;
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
            <a href="candidates.php" class="menu-item active">
                <span class="menu-icon">🏆</span>
                <span>Data Calon Ketua</span>
            </a>
            <a href="settings.php" class="menu-item">
                <span class="menu-icon">⚙️</span>
                <span>Pengaturan</span>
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
            <h1>🏆 Data Calon Ketua Senat</h1>
            <div class="breadcrumb">
                <a href="index.php">Dashboard</a> / Data Calon Ketua
            </div>
        </div>

        <?php if(isset($msg)): ?>
            <div class="success-alert">
                <span style="font-size: 20px;">✓</span>
                <span><?= $msg ?></span>
            </div>
        <?php endif; ?>

        <!-- FORM TAMBAH CALON -->
        <div class="card">
            <div class="card-header">
                <div class="card-icon">➕</div>
                <h2>Tambah Calon Ketua Baru</h2>
            </div>
            <form method="POST" enctype="multipart/form-data">
                <div class="form-grid">
                    <div class="form-group">
                        <label>
                            👤 Nama Calon
                            <span class="required">*</span>
                        </label>
                        <input name="name" type="text" placeholder="Masukkan nama lengkap calon ketua" required>
                    </div>

                    <div class="form-group">
                        <label>
                            📝 Biodata
                            <span class="required">*</span>
                        </label>
                        <textarea name="bio" placeholder="Masukkan biodata lengkap calon (pendidikan, organisasi, prestasi, dll)" required></textarea>
                    </div>

                    <div class="form-group">
                        <label>
                            🎯 Visi
                            <span class="required">*</span>
                        </label>
                        <textarea name="visi" placeholder="Masukkan visi calon ketua senat" required></textarea>
                    </div>

                    <div class="form-group">
                        <label>
                            📋 Misi
                            <span class="required">*</span>
                        </label>
                        <textarea name="misi" placeholder="Masukkan misi calon ketua senat (pisahkan dengan enter untuk setiap poin)" required></textarea>
                    </div>

                    <div class="form-group">
                        <label>
                            📷 Foto Calon
                            <span class="required">*</span>
                        </label>
                        <div class="file-input-wrapper">
                            <input type="file" name="photo" accept="image/*" required>
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn-primary">
                    <span>✓</span>
                    <span>TAMBAH CALON KETUA</span>
                </button>
            </form>
        </div>

        <!-- DAFTAR CALON -->
        <div class="card">
            <div class="card-header">
                <div class="card-icon">📋</div>
                <h2>Daftar Calon Ketua Senat</h2>
            </div>

            <?php 
            $count = mysqli_num_rows($q);
            if ($count > 0): 
            ?>
                <div class="candidates-grid">
                    <?php 
                    mysqli_data_seek($q, 0);
                    while($row = mysqli_fetch_assoc($q)): 
                    ?>
                        <div class="candidate-card">
                            <div class="candidate-photo-wrapper">
                                <?php if($row['photo']): ?>
                                    <img src="../uploads/candidates/<?= $row['photo'] ?>" 
                                         class="candidate-photo" 
                                         alt="<?= esc($row['name']) ?>">
                                <?php else: ?>
                                    <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:48px;">
                                        👤
                                    </div>
                                <?php endif; ?>
                                <div class="candidate-badge">Calon #<?= $row['id'] ?></div>
                            </div>

                            <div class="candidate-info">
                                <div class="candidate-name">
                                    <span>🏆</span>
                                    <span><?= esc($row['name']) ?></span>
                                </div>

                                <div class="info-section">
                                    <div class="info-label">🎯 Visi</div>
                                    <div class="info-content"><?= nl2br(esc($row['visi'])) ?></div>
                                </div>

                                <div class="info-section">
                                    <div class="info-label">📋 Misi</div>
                                    <div class="info-content"><?= nl2br(esc($row['misi'])) ?></div>
                                </div>
                            </div>

                            <div class="candidate-actions">
                                <span style="color: #64748b; font-size: 12px;">ID: #<?= $row['id'] ?></span>
                                <a href="candidates.php?delete=<?= $row['id'] ?>" 
                                   class="btn-delete"
                                   onclick="return confirm('⚠️ Yakin ingin menghapus calon <?= esc($row['name']) ?>?\n\nData yang dihapus tidak dapat dikembalikan!')">
                                   <span>🗑️</span>
                                   <span>Hapus</span>
                                </a>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="no-data">
                    <div class="no-data-icon">📭</div>
                    <h3>Belum Ada Calon Ketua</h3>
                    <p>Silakan tambahkan calon ketua menggunakan form di atas</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>