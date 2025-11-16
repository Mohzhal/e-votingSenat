<?php
session_start();
require "../config.php";

// cek login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];

// cek apakah voting masih buka
$set = mysqli_fetch_assoc(mysqli_query($conn, "SELECT v FROM settings WHERE k='voting_open'"));
if ($set['v'] == "0") {
    // Design untuk voting ditutup
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Voting Ditutup</title>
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

            .container {
                background: white;
                border-radius: 25px;
                padding: 50px 40px;
                text-align: center;
                box-shadow: 0 20px 40px rgba(0,0,0,0.1);
                max-width: 500px;
                width: 100%;
                border: 4px solid #ffd700;
            }

            .icon {
                font-size: 5rem;
                margin-bottom: 20px;
            }

            .closed-icon {
                color: #dc3545;
            }

            .voted-icon {
                color: #28a745;
            }

            h1 {
                color: #1e3c72;
                font-size: 2.2rem;
                margin-bottom: 15px;
                text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
            }

            p {
                color: #495057;
                font-size: 1.1rem;
                line-height: 1.6;
                margin-bottom: 25px;
            }

            .highlight {
                background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
                color: #1e3c72;
                padding: 8px 15px;
                border-radius: 10px;
                font-weight: 600;
                display: inline-block;
                margin: 10px 0;
            }

            .button-group {
                display: flex;
                gap: 15px;
                justify-content: center;
                margin-top: 30px;
                flex-wrap: wrap;
            }

            .btn {
                padding: 12px 30px;
                border: none;
                border-radius: 12px;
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
                background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
                color: #1e3c72;
            }

            .btn-danger {
                background: linear-gradient(135deg, #dc3545 0%, #e74c3c 100%);
                color: white;
            }

            .btn:hover {
                transform: translateY(-3px);
                box-shadow: 0 8px 20px rgba(0,0,0,0.2);
            }

            .decoration {
                position: absolute;
                width: 100px;
                height: 100px;
                border-radius: 50%;
                opacity: 0.1;
            }

            .decoration-1 {
                background: #ffd700;
                top: 10%;
                left: 10%;
            }

            .decoration-2 {
                background: #dc3545;
                bottom: 10%;
                right: 10%;
            }

            .info-box {
                background: #e3f2fd;
                border-left: 4px solid #1e3c72;
                padding: 15px;
                border-radius: 10px;
                margin: 20px 0;
                text-align: left;
            }

            .info-box h3 {
                color: #1e3c72;
                margin-bottom: 8px;
                font-size: 1.1rem;
            }

            @media (max-width: 768px) {
                .container {
                    padding: 30px 20px;
                }
                
                h1 {
                    font-size: 1.8rem;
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
        <div class="decoration decoration-1"></div>
        <div class="decoration decoration-2"></div>
        
        <div class="container">
            <div class="icon closed-icon">⏰</div>
            <h1>Voting Telah Ditutup</h1>
            <p>Maaf, sesi voting untuk pemilihan ketua senat telah berakhir.</p>
            
            <div class="info-box">
                <h3>📋 Informasi</h3>
                <p>Periode voting sudah selesai. Hasil pemilihan akan diumumkan segera oleh panitia.</p>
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
    exit;
}

// cek apakah user sudah memilih
$cek = mysqli_query($conn, "SELECT * FROM votes WHERE user_id='$user_id'");
if (mysqli_num_rows($cek) > 0) {
    // Ambil data voting user
    $vote_data = mysqli_fetch_assoc($cek);
    $candidate_id = $vote_data['candidate_id'];
    
    // Ambil data kandidat yang dipilih
    $candidate_query = mysqli_query($conn, "SELECT * FROM candidates WHERE id='$candidate_id'");
    $candidate = mysqli_fetch_assoc($candidate_query);
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Terima Kasih Telah Memilih</title>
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

            .container {
                background: white;
                border-radius: 25px;
                padding: 50px 40px;
                text-align: center;
                box-shadow: 0 20px 40px rgba(0,0,0,0.1);
                max-width: 600px;
                width: 100%;
                border: 4px solid #ffd700;
                position: relative;
                overflow: hidden;
            }

            .ribbon {
                position: absolute;
                top: 20px;
                right: -30px;
                background: linear-gradient(135deg, #dc3545 0%, #e74c3c 100%);
                color: white;
                padding: 8px 40px;
                transform: rotate(45deg);
                font-weight: 600;
                font-size: 0.9rem;
                box-shadow: 0 2px 10px rgba(0,0,0,0.2);
            }

            .icon {
                font-size: 5rem;
                margin-bottom: 20px;
            }

            .success-icon {
                color: #28a745;
                animation: bounce 2s infinite;
            }

            @keyframes bounce {
                0%, 20%, 50%, 80%, 100% {
                    transform: translateY(0);
                }
                40% {
                    transform: translateY(-10px);
                }
                60% {
                    transform: translateY(-5px);
                }
            }

            h1 {
                color: #1e3c72;
                font-size: 2.2rem;
                margin-bottom: 15px;
                text-shadow: 1px 1px 2px rgba(0,0,0,0.1);
            }

            p {
                color: #495057;
                font-size: 1.1rem;
                line-height: 1.6;
                margin-bottom: 25px;
            }

            .highlight {
                background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
                color: #1e3c72;
                padding: 8px 15px;
                border-radius: 10px;
                font-weight: 600;
                display: inline-block;
                margin: 10px 0;
            }

            .candidate-card {
                background: linear-gradient(135deg, #f8f9ff 0%, #eef2ff 100%);
                border: 2px solid #1e3c72;
                border-radius: 15px;
                padding: 20px;
                margin: 20px 0;
                text-align: center;
            }

            .candidate-photo {
                width: 100px;
                height: 100px;
                border-radius: 50%;
                object-fit: cover;
                border: 3px solid #ffd700;
                margin: 0 auto 15px;
                display: block;
            }

            .candidate-name {
                color: #1e3c72;
                font-size: 1.4rem;
                font-weight: 600;
                margin-bottom: 10px;
            }

            .vote-info {
                background: #e3f2fd;
                border-radius: 10px;
                padding: 15px;
                margin: 20px 0;
                text-align: left;
            }

            .vote-info h3 {
                color: #1e3c72;
                margin-bottom: 10px;
                font-size: 1.1rem;
            }

            .button-group {
                display: flex;
                gap: 15px;
                justify-content: center;
                margin-top: 30px;
                flex-wrap: wrap;
            }

            .btn {
                padding: 12px 30px;
                border: none;
                border-radius: 12px;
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
                background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
                color: #1e3c72;
            }

            .btn-danger {
                background: linear-gradient(135deg, #dc3545 0%, #e74c3c 100%);
                color: white;
            }

            .btn:hover {
                transform: translateY(-3px);
                box-shadow: 0 8px 20px rgba(0,0,0,0.2);
            }

            .confetti {
                position: absolute;
                width: 10px;
                height: 10px;
                background: #ffd700;
                border-radius: 50%;
                opacity: 0.7;
            }

            .decoration {
                position: absolute;
                width: 80px;
                height: 80px;
                border-radius: 50%;
                opacity: 0.1;
            }

            .decoration-1 {
                background: #ffd700;
                top: 10%;
                left: 5%;
            }

            .decoration-2 {
                background: #dc3545;
                bottom: 10%;
                right: 5%;
            }

            @media (max-width: 768px) {
                .container {
                    padding: 30px 20px;
                }
                
                h1 {
                    font-size: 1.8rem;
                }
                
                .button-group {
                    flex-direction: column;
                }
                
                .btn {
                    width: 100%;
                    justify-content: center;
                }
                
                .ribbon {
                    font-size: 0.8rem;
                    right: -35px;
                }
            }
        </style>
    </head>
    <body>
        <!-- Decoration Elements -->
        <div class="decoration decoration-1"></div>
        <div class="decoration decoration-2"></div>
        
        <div class="container">
            <div class="ribbon">SUDAH MEMILIH</div>
            
            <div class="icon success-icon">✅</div>
            <h1>Terima Kasih!</h1>
            <p>Anda telah menggunakan hak pilih Anda dalam pemilihan ketua senat.</p>
            
            <div class="highlight">
                🗳️ Suara Anda telah tercatat dan tidak dapat diubah
            </div>

            <!-- Candidate Info -->
            <div class="candidate-card">
                <?php if (!empty($candidate['photo'])) { ?>
                    <img src="../uploads/candidates/<?= $candidate['photo']; ?>" 
                         alt="<?= $candidate['name'] ?>" class="candidate-photo">
                <?php } else { ?>
                    <div class="candidate-photo" style="background: #e9ecef; display: flex; align-items: center; justify-content: center; color: #6c757d; font-size: 0.8rem;">
                        No Photo
                    </div>
                <?php } ?>
                
                <div class="candidate-name"><?= htmlspecialchars($candidate['name']) ?></div>
                <p style="color: #666; font-size: 0.9rem;">Kandidat yang Anda pilih</p>
            </div>

            <!-- Voting Information -->
            <div class="vote-info">
                <h3>📋 Informasi Voting</h3>
                <p><strong>Waktu Vote:</strong> <?= date('d F Y H:i:s', strtotime($vote_data['voted_at'])) ?></p>
                <p><strong>Status:</strong> <span style="color: #28a745;">✓ Berhasil dicatat</span></p>
                <p><strong>Peringatan:</strong> Setiap pemilih hanya dapat memilih satu kali</p>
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

        <script>
            // Simple confetti effect
            function createConfetti() {
                const container = document.body;
                const colors = ['#ffd700', '#dc3545', '#1e3c72', '#28a745'];
                
                for (let i = 0; i < 20; i++) {
                    const confetti = document.createElement('div');
                    confetti.className = 'confetti';
                    confetti.style.left = Math.random() * 100 + 'vw';
                    confetti.style.top = '-10px';
                    confetti.style.backgroundColor = colors[Math.floor(Math.random() * colors.length)];
                    confetti.style.transform = `scale(${Math.random() * 0.5 + 0.5})`;
                    container.appendChild(confetti);
                    
                    // Animation
                    const animation = confetti.animate([
                        { top: '-10px', transform: 'rotate(0deg)' },
                        { top: '100vh', transform: 'rotate(360deg)' }
                    ], {
                        duration: Math.random() * 3000 + 2000,
                        easing: 'cubic-bezier(0.1, 0.8, 0.3, 1)'
                    });
                    
                    animation.onfinish = () => confetti.remove();
                }
            }
            
            // Create confetti on page load
            setTimeout(createConfetti, 500);
            setInterval(createConfetti, 3000);
        </script>
    </body>
    </html>
    <?php
    exit;
}

// Jika belum memilih, tampilkan halaman voting biasa
// ... [kode halaman voting yang sudah ada sebelumnya] ...
?>

<!-- TAMPILAN VOTING NORMAL (kode yang sudah ada) -->
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pemilihan Ketua Senat</title>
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
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            text-align: center;
            color: white;
            margin-bottom: 30px;
        }

        .header h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .header p {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .voting-form {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
            border: 3px solid #ffd700;
        }

        .upload-section {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            border: 2px dashed #1e3c72;
        }

        .upload-section label {
            font-weight: 600;
            color: #1e3c72;
            display: block;
            margin-bottom: 10px;
            font-size: 1.1rem;
        }

        .file-input-wrapper {
            position: relative;
            display: inline-block;
            width: 100%;
        }

        .file-input {
            width: 100%;
            padding: 12px;
            border: 2px solid #1e3c72;
            border-radius: 10px;
            background: white;
            cursor: pointer;
            transition: all 0.3s ease;
        }

        .file-input:focus {
            border-color: #ffd700;
            box-shadow: 0 0 0 3px rgba(255, 215, 0, 0.3);
        }

        .candidates-section h3 {
            color: #1e3c72;
            margin-bottom: 20px;
            font-size: 1.5rem;
            text-align: center;
        }

        .candidates-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .candidate-card {
            border: 2px solid #e9ecef;
            border-radius: 15px;
            padding: 20px;
            cursor: pointer;
            transition: all 0.3s ease;
            position: relative;
            background: white;
        }

        .candidate-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 25px rgba(30, 60, 114, 0.2);
            border-color: #1e3c72;
        }

        .candidate-card.selected {
            border-color: #1e3c72;
            background: linear-gradient(135deg, #f8f9ff 0%, #eef2ff 100%);
            box-shadow: 0 10px 25px rgba(30, 60, 114, 0.3);
            border-width: 3px;
        }

        .candidate-photo {
            width: 120px;
            height: 120px;
            border-radius: 50%;
            object-fit: cover;
            display: block;
            margin: 0 auto 15px;
            border: 4px solid #e9ecef;
            transition: all 0.3s ease;
        }

        .candidate-card.selected .candidate-photo {
            border-color: #ffd700;
            border-width: 4px;
        }

        .candidate-name {
            text-align: center;
            font-size: 1.3rem;
            font-weight: 600;
            color: #1e3c72;
            margin-bottom: 15px;
        }

        .candidate-bio, .candidate-visi, .candidate-misi {
            margin-bottom: 15px;
        }

        .candidate-bio h4, .candidate-visi h4, .candidate-misi h4 {
            color: #1e3c72;
            margin-bottom: 5px;
            font-size: 1rem;
        }

        .candidate-bio p, .candidate-visi p, .candidate-misi p {
            color: #6c757d;
            line-height: 1.5;
            font-size: 0.9rem;
        }

        .radio-input {
            position: absolute;
            opacity: 0;
        }

        .selected-badge {
            position: absolute;
            top: 10px;
            right: 10px;
            background: linear-gradient(135deg, #dc3545 0%, #e74c3c 100%);
            color: white;
            padding: 5px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 600;
            display: none;
        }

        .candidate-card.selected .selected-badge {
            display: block;
        }

        .submit-btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1.2rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-transform: uppercase;
            letter-spacing: 1px;
            border: 2px solid #ffd700;
        }

        .submit-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(30, 60, 114, 0.4);
            background: linear-gradient(135deg, #2a5298 0%, #1e3c72 100%);
        }

        .submit-btn:disabled {
            background: #6c757d;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
            border-color: #6c757d;
        }

        .requirements {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
            font-size: 0.9rem;
            color: #856404;
            border-left: 4px solid #ffd700;
        }

        @media (max-width: 768px) {
            .candidates-grid {
                grid-template-columns: 1fr;
            }
            
            .header h1 {
                font-size: 2rem;
            }
            
            .voting-form {
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Pemilihan Ketua Senat</h1>
            <p>Pilih calon ketua senat yang menurut Anda paling capable</p>
        </div>

        <form action="vote_submit.php" method="POST" enctype="multipart/form-data" class="voting-form">
            <!-- Upload Foto Section -->
            <div class="upload-section">
                <label for="foto_voting">📷 Upload Foto Selfie (Wajib)</label>
                <div class="file-input-wrapper">
                    <input type="file" name="foto_voting" id="foto_voting" class="file-input" accept="image/jpeg,image/png" required>
                </div>
                <div class="requirements">
                    <strong>Persyaratan:</strong> Format JPG/PNG, maksimal 2MB. Foto akan digunakan untuk verifikasi keaslian suara.
                </div>
            </div>

            <!-- Candidates Section -->
            <div class="candidates-section">
                <h3>Pilih Salah Satu Kandidat</h3>
                <div class="candidates-grid" id="candidatesGrid">
                    <?php 
                    $candidates = mysqli_query($conn, "SELECT * FROM candidates");
                    while($c = mysqli_fetch_assoc($candidates)) { ?>
                        <div class="candidate-card" onclick="selectCandidate(<?= $c['id'] ?>)">
                            <input type="radio" name="candidate_id" value="<?= $c['id'] ?>" 
                                   id="candidate_<?= $c['id'] ?>" class="radio-input" required>
                            
                            <!-- Selected Badge -->
                            <div class="selected-badge">✓ Dipilih</div>
                            
                            <!-- Candidate Photo -->
                            <?php if (!empty($c['photo'])) { ?>
                                <img src="../uploads/candidates/<?= $c['photo']; ?>" 
                                     alt="<?= $c['name'] ?>" class="candidate-photo">
                            <?php } else { ?>
                                <div class="candidate-photo" style="background: #e9ecef; display: flex; align-items: center; justify-content: center; color: #6c757d;">
                                    No Photo
                                </div>
                            <?php } ?>
                            
                            <!-- Candidate Name -->
                            <div class="candidate-name"><?= htmlspecialchars($c['name']) ?></div>
                            
                            <!-- Candidate Bio -->
                            <div class="candidate-bio">
                                <h4>Profil</h4>
                                <p><?= nl2br(htmlspecialchars($c['bio'] ?: 'Tidak ada informasi')) ?></p>
                            </div>
                            
                            <!-- Candidate Vision -->
                            <div class="candidate-visi">
                                <h4>Visi</h4>
                                <p><?= nl2br(htmlspecialchars($c['visi'] ?: 'Belum ada visi')) ?></p>
                            </div>
                            
                            <!-- Candidate Mission -->
                            <div class="candidate-misi">
                                <h4>Misi</h4>
                                <p><?= nl2br(htmlspecialchars($c['misi'] ?: 'Belum ada misi')) ?></p>
                            </div>
                        </div>
                    <?php } ?>
                </div>
            </div>

            <!-- Submit Button -->
            <button type="submit" class="submit-btn" id="submitBtn" disabled>
                🗳️ Kirim Suara Saya
            </button>
        </form>
    </div>

    <script>
        let selectedCandidateId = null;

        function selectCandidate(candidateId) {
            // Remove selected class from all cards
            document.querySelectorAll('.candidate-card').forEach(card => {
                card.classList.remove('selected');
            });
            
            // Add selected class to clicked card
            const selectedCard = document.querySelector(`.candidate-card input[value="${candidateId}"]`).parentElement;
            selectedCard.classList.add('selected');
            
            // Update radio button
            document.querySelector(`#candidate_${candidateId}`).checked = true;
            selectedCandidateId = candidateId;
            
            // Enable submit button
            document.getElementById('submitBtn').disabled = false;
            
            // Scroll to submit button
            document.getElementById('submitBtn').scrollIntoView({ 
                behavior: 'smooth', 
                block: 'center' 
            });
        }

        // Form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const fileInput = document.getElementById('foto_voting');
            const file = fileInput.files[0];
            
            if (file) {
                // Check file size (2MB)
                if (file.size > 2 * 1024 * 1024) {
                    e.preventDefault();
                    alert('Ukuran foto terlalu besar. Maksimal 2MB.');
                    return;
                }
                
                // Check file type
                const allowedTypes = ['image/jpeg', 'image/png'];
                if (!allowedTypes.includes(file.type)) {
                    e.preventDefault();
                    alert('Format foto harus JPG atau PNG.');
                    return;
                }
            }
            
            if (!selectedCandidateId) {
                e.preventDefault();
                alert('Silakan pilih salah satu kandidat.');
                return;
            }
            
            // Show confirmation
            if (!confirm('Apakah Anda yakin dengan pilihan ini? Suara tidak dapat diubah setelah dikirim.')) {
                e.preventDefault();
            }
        });

        // File input change handler
        document.getElementById('foto_voting').addEventListener('change', function(e) {
            const file = e.target.files[0];
            if (file) {
                // Update UI to show selected file
                this.style.borderColor = '#28a745';
                this.style.background = '#f8fff8';
            }
        });
    </script>
</body>
</html>