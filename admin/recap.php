<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header("Location: login.php");
    exit;
}

require "../config.php";

// Ambil data rekapitulasi
$recap_query = mysqli_query($conn, "
    SELECT 
        c.id,
        c.name,
        c.photo,
        c.bio,
        COUNT(v.id) as vote_count,
        (SELECT COUNT(*) FROM votes) as total_votes,
        (SELECT COUNT(*) FROM users) as total_users
    FROM candidates c 
    LEFT JOIN votes v ON c.id = v.candidate_id 
    GROUP BY c.id 
    ORDER BY vote_count DESC
");

$candidates = [];
$total_votes = 0;
$total_users = 0;

while ($row = mysqli_fetch_assoc($recap_query)) {
    $candidates[] = $row;
    $total_votes = $row['total_votes'];
    $total_users = $row['total_users'];
}

// Hitung persentase partisipasi
$participation_rate = $total_users > 0 ? round(($total_votes / $total_users) * 100, 1) : 0;

// Cari pemenang (kandidat dengan suara terbanyak)
$max_votes = 0;
foreach ($candidates as $candidate) {
    if ($candidate['vote_count'] > $max_votes) {
        $max_votes = $candidate['vote_count'];
    }
}

// Siapkan data untuk chart
$chart_data = [];
$colors = ['#3b82f6', '#f59e0b', '#10b981', '#ef4444', '#8b5cf6', '#06b6d4', '#f97316', '#84cc16'];
foreach ($candidates as $index => $candidate) {
    $percentage = $total_votes > 0 ? round(($candidate['vote_count'] / $total_votes) * 100, 1) : 0;
    $chart_data[] = [
        'name' => $candidate['name'],
        'votes' => $candidate['vote_count'],
        'percentage' => $percentage,
        'color' => $colors[$index % count($colors)]
    ];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekapitulasi Hasil Voting - E-Voting</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
        }

        /* HEADER */
        .header {
            background: white;
            padding: 30px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
            border: 3px solid #ffd700;
        }

        .header h1 {
            color: #1e3c72;
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 10px;
        }

        .header p {
            color: #64748b;
            font-size: 1.1rem;
            margin-bottom: 20px;
        }

        .stats-overview {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }

        .stat-item {
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            padding: 20px;
            border-radius: 15px;
            text-align: center;
            border: 2px solid #e2e8f0;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #1e3c72;
            margin-bottom: 5px;
        }

        .stat-label {
            color: #64748b;
            font-size: 0.9rem;
            font-weight: 500;
        }

        /* CHART SECTION */
        .chart-section {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .chart-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 40px;
            align-items: center;
        }

        .chart-wrapper {
            position: relative;
            height: 400px;
        }

        .chart-legend {
            display: flex;
            flex-direction: column;
            gap: 15px;
            max-height: 400px;
            overflow-y: auto;
            padding: 20px;
            background: #f8fafc;
            border-radius: 15px;
            border: 2px solid #e2e8f0;
        }

        .legend-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            border-radius: 10px;
            transition: all 0.3s ease;
            cursor: pointer;
        }

        .legend-item:hover {
            background: #e2e8f0;
            transform: translateX(5px);
        }

        .legend-color {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            border: 2px solid white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }

        .legend-info {
            flex: 1;
        }

        .legend-name {
            font-weight: 600;
            color: #1e3c72;
            margin-bottom: 2px;
        }

        .legend-stats {
            font-size: 0.85rem;
            color: #64748b;
        }

        /* WINNER SECTION */
        .winner-section {
            background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
            padding: 40px;
            border-radius: 20px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(251, 191, 36, 0.3);
            text-align: center;
            border: 4px solid #f59e0b;
            position: relative;
            overflow: hidden;
        }

        .winner-section::before {
            content: '🏆 PEMENANG';
            position: absolute;
            top: 20px;
            right: -35px;
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
            padding: 10px 50px;
            font-size: 14px;
            font-weight: 700;
            transform: rotate(45deg);
            box-shadow: 0 4px 15px rgba(245, 158, 11, 0.4);
        }

        .winner-content {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 30px;
            flex-wrap: wrap;
        }

        .winner-photo {
            width: 150px;
            height: 150px;
            border-radius: 50%;
            object-fit: cover;
            border: 6px solid #f59e0b;
            box-shadow: 0 8px 25px rgba(245, 158, 11, 0.4);
        }

        .winner-info {
            text-align: left;
            flex: 1;
            min-width: 300px;
        }

        .winner-name {
            font-size: 2rem;
            font-weight: 700;
            color: #1e3c72;
            margin-bottom: 10px;
        }

        .winner-votes {
            font-size: 1.5rem;
            color: #dc2626;
            font-weight: 600;
            margin-bottom: 15px;
        }

        .winner-bio {
            color: #64748b;
            line-height: 1.6;
        }

        /* CANDIDATES GRID */
        .candidates-section {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 30px;
        }

        .section-title {
            color: #1e3c72;
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 30px;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .candidates-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
        }

        .candidate-card {
            border: 3px solid #e2e8f0;
            border-radius: 15px;
            padding: 25px;
            transition: all 0.3s ease;
            background: white;
            position: relative;
            overflow: hidden;
        }

        .candidate-card.winner-card {
            border-color: #f59e0b;
            background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
            box-shadow: 0 8px 25px rgba(251, 191, 36, 0.2);
        }

        .candidate-card.winner-card::before {
            content: '🥇';
            position: absolute;
            top: 15px;
            right: 15px;
            font-size: 2rem;
        }

        .candidate-header {
            display: flex;
            align-items: center;
            gap: 20px;
            margin-bottom: 20px;
        }

        .candidate-photo {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            border: 3px solid #e2e8f0;
        }

        .candidate-card.winner-card .candidate-photo {
            border-color: #f59e0b;
        }

        .candidate-basic-info {
            flex: 1;
        }

        .candidate-name {
            font-size: 1.4rem;
            font-weight: 600;
            color: #1e3c72;
            margin-bottom: 5px;
        }

        .candidate-rank {
            color: #64748b;
            font-size: 0.9rem;
        }

        .vote-stats {
            margin-bottom: 20px;
        }

        .vote-count {
            font-size: 1.5rem;
            font-weight: 700;
            color: #dc2626;
            margin-bottom: 5px;
        }

        .vote-percentage {
            color: #64748b;
            font-size: 1rem;
        }

        .progress-bar {
            width: 100%;
            height: 10px;
            background: #e2e8f0;
            border-radius: 10px;
            overflow: hidden;
            margin-bottom: 15px;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(135deg, #3b82f6 0%, #1e40af 100%);
            border-radius: 10px;
            transition: width 1s ease-in-out;
        }

        .candidate-card.winner-card .progress-fill {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }

        .candidate-bio {
            color: #64748b;
            font-size: 0.9rem;
            line-height: 1.5;
            border-top: 1px solid #e2e8f0;
            padding-top: 15px;
        }

        /* ACTION BUTTONS */
        .action-buttons {
            display: flex;
            gap: 15px;
            justify-content: center;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 10px;
            font-size: 1rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #ffd700 0%, #f59e0b 100%);
            color: #1e3c72;
        }

        .btn-success {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        /* RESPONSIVE */
        @media (max-width: 1024px) {
            .chart-container {
                grid-template-columns: 1fr;
            }
            
            .chart-wrapper {
                height: 300px;
            }
        }

        @media (max-width: 768px) {
            .header h1 {
                font-size: 2rem;
            }
            
            .winner-content {
                flex-direction: column;
                text-align: center;
            }
            
            .winner-info {
                text-align: center;
            }
            
            .candidates-grid {
                grid-template-columns: 1fr;
            }
            
            .candidate-header {
                flex-direction: column;
                text-align: center;
            }
            
            .stats-overview {
                grid-template-columns: 1fr;
            }
            
            .chart-wrapper {
                height: 250px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- HEADER -->
        <div class="header">
            <h1>📊 Rekapitulasi Hasil Voting</h1>
            <p>Hasil akhir pemilihan ketua senat periode 2025</p>
            
            <div class="stats-overview">
                <div class="stat-item">
                    <div class="stat-value"><?= count($candidates) ?></div>
                    <div class="stat-label">Total Kandidat</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?= $total_users ?></div>
                    <div class="stat-label">Total Pemilih</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?= $total_votes ?></div>
                    <div class="stat-label">Total Suara</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?= $participation_rate ?>%</div>
                    <div class="stat-label">Tingkat Partisipasi</div>
                </div>
            </div>
        </div>

        <!-- CHART SECTION -->
        <?php if (count($candidates) > 0 && $total_votes > 0): ?>
        <div class="chart-section">
            <div class="section-title">
                <span>📈</span>
                <span>Diagram Hasil Voting</span>
            </div>
            
            <div class="chart-container">
                <div class="chart-wrapper">
                    <canvas id="voteChart"></canvas>
                </div>
                
                <div class="chart-legend">
                    <?php foreach ($chart_data as $item): ?>
                    <div class="legend-item" data-candidate="<?= $item['name'] ?>">
                        <div class="legend-color" style="background-color: <?= $item['color'] ?>"></div>
                        <div class="legend-info">
                            <div class="legend-name"><?= $item['name'] ?></div>
                            <div class="legend-stats">
                                <?= $item['votes'] ?> suara (<?= $item['percentage'] ?>%)
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <?php if (count($candidates) > 0 && $max_votes > 0): ?>
            <!-- WINNER SECTION -->
            <div class="winner-section">
                <?php 
                $winner = null;
                foreach ($candidates as $candidate) {
                    if ($candidate['vote_count'] == $max_votes) {
                        $winner = $candidate;
                        break;
                    }
                }
                ?>
                <div class="winner-content">
                    <?php if (!empty($winner['photo'])): ?>
                        <img src="../uploads/candidates/<?= $winner['photo'] ?>" 
                             alt="<?= $winner['name'] ?>" class="winner-photo">
                    <?php else: ?>
                        <div class="winner-photo" style="background: #e2e8f0; display: flex; align-items: center; justify-content: center; color: #64748b; font-size: 14px;">
                            No Photo
                        </div>
                    <?php endif; ?>
                    
                    <div class="winner-info">
                        <div class="winner-name"><?= htmlspecialchars($winner['name']) ?></div>
                        <div class="winner-votes"><?= $winner['vote_count'] ?> Suara (<?= round(($winner['vote_count'] / $total_votes) * 100, 1) ?>%)</div>
                        <div class="winner-bio">
                            <?= nl2br(htmlspecialchars($winner['bio'] ?: 'Tidak ada deskripsi')) ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- CANDIDATES RESULTS -->
        <div class="candidates-section">
            <div class="section-title">
                <span>🏆</span>
                <span>Hasil Seluruh Kandidat</span>
            </div>

            <?php if (count($candidates) > 0): ?>
                <div class="candidates-grid">
                    <?php foreach ($candidates as $index => $candidate): 
                        $percentage = $total_votes > 0 ? round(($candidate['vote_count'] / $total_votes) * 100, 1) : 0;
                        $is_winner = ($candidate['vote_count'] == $max_votes && $max_votes > 0);
                        $rank = $index + 1;
                    ?>
                        <div class="candidate-card <?= $is_winner ? 'winner-card' : '' ?>">
                            <div class="candidate-header">
                                <?php if (!empty($candidate['photo'])): ?>
                                    <img src="../uploads/candidates/<?= $candidate['photo'] ?>" 
                                         alt="<?= $candidate['name'] ?>" class="candidate-photo">
                                <?php else: ?>
                                    <div class="candidate-photo" style="background: #e2e8f0; display: flex; align-items: center; justify-content: center; color: #64748b; font-size: 12px;">
                                        No Photo
                                    </div>
                                <?php endif; ?>
                                
                                <div class="candidate-basic-info">
                                    <div class="candidate-name"><?= htmlspecialchars($candidate['name']) ?></div>
                                    <div class="candidate-rank">Peringkat #<?= $rank ?></div>
                                </div>
                            </div>

                            <div class="vote-stats">
                                <div class="vote-count"><?= $candidate['vote_count'] ?> Suara</div>
                                <div class="vote-percentage"><?= $percentage ?>% dari total suara</div>
                            </div>

                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?= $percentage ?>%"></div>
                            </div>

                            <?php if (!empty($candidate['bio'])): ?>
                                <div class="candidate-bio">
                                    <?= nl2br(htmlspecialchars($candidate['bio'])) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: #64748b;">
                    <div style="font-size: 4rem; margin-bottom: 20px;">📊</div>
                    <div style="font-size: 1.2rem;">Belum ada data kandidat</div>
                </div>
            <?php endif; ?>
        </div>

        <!-- ACTION BUTTONS -->
        <div class="action-buttons">
            <a href="index.php" class="btn btn-primary">
                ← Kembali ke Dashboard
            </a>
            <a href="export_excel.php" class="btn btn-success">
                📊 Export Excel
            </a>
            <button onclick="window.print()" class="btn btn-secondary">
                🖨️ Cetak Laporan
            </button>
        </div>
    </div>

    <script>
        // Data untuk chart
        const chartData = <?= json_encode($chart_data) ?>;
        
        // Inisialisasi Chart
        const ctx = document.getElementById('voteChart').getContext('2d');
        const voteChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: chartData.map(item => item.name),
                datasets: [{
                    data: chartData.map(item => item.percentage),
                    backgroundColor: chartData.map(item => item.color),
                    borderColor: '#ffffff',
                    borderWidth: 3,
                    hoverOffset: 15
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed;
                                const dataIndex = context.dataIndex;
                                const votes = chartData[dataIndex].votes;
                                return `${label}: ${value}% (${votes} suara)`;
                            }
                        }
                    }
                },
                cutout: '60%',
                animation: {
                    animateScale: true,
                    animateRotate: true
                }
            }
        });

        // Interaksi dengan legend
        document.querySelectorAll('.legend-item').forEach(item => {
            item.addEventListener('click', function() {
                const candidateName = this.getAttribute('data-candidate');
                const index = chartData.findIndex(item => item.name === candidateName);
                
                if (index !== -1) {
                    // Highlight slice di chart
                    voteChart.setActiveElements([{ datasetIndex: 0, index: index }]);
                    voteChart.update();
                    
                    // Scroll ke candidate card
                    const candidateCard = document.querySelector(`.candidate-name:contains("${candidateName}")`).closest('.candidate-card');
                    if (candidateCard) {
                        candidateCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        candidateCard.style.animation = 'highlight 1.5s ease-in-out';
                        setTimeout(() => {
                            candidateCard.style.animation = '';
                        }, 1500);
                    }
                }
            });
        });

        // Animasi progress bar
        document.addEventListener('DOMContentLoaded', function() {
            const progressBars = document.querySelectorAll('.progress-fill');
            progressBars.forEach(bar => {
                const width = bar.style.width;
                bar.style.width = '0';
                setTimeout(() => {
                    bar.style.width = width;
                }, 300);
            });
        });

        // Auto refresh setiap 30 detik
        setTimeout(() => {
            window.location.reload();
        }, 30000);

        // CSS untuk highlight animation
        const style = document.createElement('style');
        style.textContent = `
            @keyframes highlight {
                0% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.7); }
                70% { box-shadow: 0 0 0 10px rgba(59, 130, 246, 0); }
                100% { box-shadow: 0 0 0 0 rgba(59, 130, 246, 0); }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>