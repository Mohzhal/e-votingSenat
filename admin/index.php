<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

require "../config.php";
require "../functions.php";

// Ambil data statistik
$total_users = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users"))['total'];
$total_candidates = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM candidates"))['total'];
$total_votes = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM votes"))['total'];
$participation_rate = $total_users > 0 ? round(($total_votes / $total_users) * 100, 1) : 0;

// Ambil data rekapitulasi per kandidat
$recap_query = mysqli_query($conn, "
    SELECT c.id, c.name, c.photo, COUNT(v.id) as vote_count 
    FROM candidates c 
    LEFT JOIN votes v ON c.id = v.candidate_id 
    GROUP BY c.id 
    ORDER BY vote_count DESC
");

$recap_data = [];
while ($row = mysqli_fetch_assoc($recap_query)) {
    $recap_data[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - E-Voting</title>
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
            padding: 20px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
        }

        .header-left h1 {
            color: #1a365d;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .header-left p {
            color: #64748b;
            font-size: 14px;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 20px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 13px;
        }

        .status-open {
            background: #dcfce7;
            color: #166534;
        }

        .status-closed {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            animation: pulse 2s infinite;
        }

        .dot-open {
            background: #16a34a;
        }

        .dot-closed {
            background: #dc2626;
        }

        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.5; }
        }

        /* STATS CARDS */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            position: relative;
            overflow: hidden;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.1);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            transition: width 0.3s ease;
        }

        .stat-card:hover::before {
            width: 8px;
        }

        .stat-card.blue::before {
            background: #3b82f6;
        }

        .stat-card.yellow::before {
            background: #fbbf24;
        }

        .stat-card.red::before {
            background: #ef4444;
        }

        .stat-card.navy::before {
            background: #1e40af;
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 15px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .stat-card.blue .stat-icon {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
        }

        .stat-card.yellow .stat-icon {
            background: rgba(251, 191, 36, 0.1);
            color: #f59e0b;
        }

        .stat-card.red .stat-icon {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }

        .stat-card.navy .stat-icon {
            background: rgba(30, 64, 175, 0.1);
            color: #1e40af;
        }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: #1a365d;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #64748b;
            font-size: 14px;
            font-weight: 500;
        }

        /* RECAPITULATION SECTION */
        .recap-section {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }

        .section-title {
            color: #1a365d;
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .recap-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .recap-card {
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .recap-card.winner {
            border-color: #fbbf24;
            background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
            box-shadow: 0 4px 15px rgba(251, 191, 36, 0.2);
        }

        .recap-card.winner::before {
            content: '🏆 PEMENANG';
            position: absolute;
            top: 10px;
            right: -30px;
            background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
            color: #1a365d;
            padding: 5px 40px;
            font-size: 10px;
            font-weight: 700;
            transform: rotate(45deg);
            box-shadow: 0 2px 10px rgba(251, 191, 36, 0.3);
        }

        .candidate-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 15px;
        }

        .candidate-photo {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #e2e8f0;
        }

        .recap-card.winner .candidate-photo {
            border-color: #fbbf24;
        }

        .candidate-info {
            flex: 1;
        }

        .candidate-name {
            font-size: 18px;
            font-weight: 600;
            color: #1a365d;
            margin-bottom: 5px;
        }

        .candidate-votes {
            font-size: 14px;
            color: #64748b;
        }

        .vote-progress {
            margin-top: 15px;
        }

        .progress-bar {
            width: 100%;
            height: 8px;
            background: #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 8px;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #3b82f6 0%, #1e40af 100%);
            border-radius: 10px;
            transition: width 1s ease-in-out;
        }

        .recap-card.winner .progress-fill {
            background: linear-gradient(135deg, #fbbf24 0%, #f59e0b 100%);
        }

        .vote-percentage {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 12px;
            color: #64748b;
        }

        .percentage-value {
            font-weight: 700;
            color: #1a365d;
            font-size: 14px;
        }

        /* QUICK ACTIONS */
        .quick-actions {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .action-btn {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 12px;
            padding: 25px;
            background: #f8fafc;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            text-decoration: none;
            color: #1a365d;
            transition: all 0.3s ease;
            text-align: center;
        }

        .action-btn:hover {
            border-color: #fbbf24;
            background: #fffbeb;
            transform: translateY(-3px);
            box-shadow: 0 4px 15px rgba(251, 191, 36, 0.2);
        }

        .action-btn-icon {
            font-size: 36px;
        }

        .action-btn-text {
            font-weight: 600;
            font-size: 14px;
        }

        /* EMPTY STATE */
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #64748b;
        }

        .empty-icon {
            font-size: 64px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .empty-text {
            font-size: 16px;
        }

        /* RESPONSIVE */
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .main-content {
                margin-left: 0;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .recap-grid {
                grid-template-columns: 1fr;
            }

            .candidate-header {
                flex-direction: column;
                text-align: center;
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
            <a href="index.php" class="menu-item active">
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
                <h1>Dashboard Admin</h1>
                <p>Selamat datang di panel administrasi E-Voting</p>
            </div>
            <div class="header-right">
                <div class="status-badge <?= isVotingOpen($conn) ? 'status-open' : 'status-closed' ?>">
                    <span class="status-dot <?= isVotingOpen($conn) ? 'dot-open' : 'dot-closed' ?>"></span>
                    <?= isVotingOpen($conn) ? "Voting Dibuka" : "Voting Ditutup" ?>
                </div>
            </div>
        </div>

        <!-- STATS CARDS -->
        <div class="stats-grid">
            <div class="stat-card blue">
                <div class="stat-header">
                    <div>
                        <div class="stat-value"><?= $total_users ?></div>
                        <div class="stat-label">Total Mahasiswa</div>
                    </div>
                    <div class="stat-icon">👥</div>
                </div>
            </div>

            <div class="stat-card yellow">
                <div class="stat-header">
                    <div>
                        <div class="stat-value"><?= $total_candidates ?></div>
                        <div class="stat-label">Calon Ketua</div>
                    </div>
                    <div class="stat-icon">🏆</div>
                </div>
            </div>

            <div class="stat-card red">
                <div class="stat-header">
                    <div>
                        <div class="stat-value"><?= $total_votes ?></div>
                        <div class="stat-label">Total Suara</div>
                    </div>
                    <div class="stat-icon">🗳️</div>
                </div>
            </div>

            <div class="stat-card navy">
                <div class="stat-header">
                    <div>
                        <div class="stat-value"><?= $participation_rate ?>%</div>
                        <div class="stat-label">Partisipasi</div>
                    </div>
                    <div class="stat-icon">📈</div>
                </div>
            </div>
        </div>

        <!-- REKAPITULASI HASIL VOTING -->
        <div class="recap-section">
            <div class="section-title">
                <span>📊</span>
                <span>Rekapitulasi Hasil Voting</span>
            </div>

            <?php if (count($recap_data) > 0): ?>
                <div class="recap-grid">
                    <?php 
                    $max_votes = 0;
                    foreach ($recap_data as $candidate) {
                        if ($candidate['vote_count'] > $max_votes) {
                            $max_votes = $candidate['vote_count'];
                        }
                    }
                    
                    foreach ($recap_data as $index => $candidate): 
                        $percentage = $total_votes > 0 ? round(($candidate['vote_count'] / $total_votes) * 100, 1) : 0;
                        $is_winner = ($candidate['vote_count'] == $max_votes && $max_votes > 0);
                    ?>
                        <div class="recap-card <?= $is_winner ? 'winner' : '' ?>">
                            <div class="candidate-header">
                                <?php if (!empty($candidate['photo'])): ?>
                                    <img src="../uploads/candidates/<?= $candidate['photo'] ?>" 
                                         alt="<?= $candidate['name'] ?>" class="candidate-photo">
                                <?php else: ?>
                                    <div class="candidate-photo" style="background: #e2e8f0; display: flex; align-items: center; justify-content: center; color: #64748b; font-size: 12px;">
                                        No Photo
                                    </div>
                                <?php endif; ?>
                                
                                <div class="candidate-info">
                                    <div class="candidate-name"><?= htmlspecialchars($candidate['name']) ?></div>
                                    <div class="candidate-votes">
                                        <?= $candidate['vote_count'] ?> suara
                                    </div>
                                </div>
                            </div>

                            <div class="vote-progress">
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?= $percentage ?>%"></div>
                                </div>
                                <div class="vote-percentage">
                                    <span>Persentase</span>
                                    <span class="percentage-value"><?= $percentage ?>%</span>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-icon">📊</div>
                    <div class="empty-text">Belum ada data voting</div>
                </div>
            <?php endif; ?>
        </div>

        <!-- QUICK ACTIONS -->
        <div class="quick-actions">
            <div class="section-title">
                <span>⚡</span>
                <span>Aksi Cepat</span>
            </div>
            <div class="actions-grid">
                <a href="users.php" class="action-btn">
                    <div class="action-btn-icon">👥</div>
                    <div class="action-btn-text">Kelola Mahasiswa</div>
                </a>
                <a href="candidates.php" class="action-btn">
                    <div class="action-btn-icon">🏆</div>
                    <div class="action-btn-text">Kelola Calon</div>
                </a>
                <a href="settings.php" class="action-btn">
                    <div class="action-btn-icon">⚙️</div>
                    <div class="action-btn-text">Pengaturan Voting</div>
                </a>
                <a href="recap.php" class="action-btn">
                    <div class="action-btn-icon">📈</div>
                    <div class="action-btn-text">Detail Rekapitulasi</div>
                </a>
            </div>
        </div>
    </div>

    <script>
        // Animasi progress bar saat halaman dimuat
        document.addEventListener('DOMContentLoaded', function() {
            const progressBars = document.querySelectorAll('.progress-fill');
            progressBars.forEach(bar => {
                const width = bar.style.width;
                bar.style.width = '0';
                setTimeout(() => {
                    bar.style.width = width;
                }, 500);
            });
        });
    </script>
</body>
</html>