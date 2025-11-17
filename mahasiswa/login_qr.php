<?php
session_start();
require "../config.php";

// Jika ada token dari QR
if (isset($_GET['token'])) {
    $token = $_GET['token'];

    // Cek token di database
    $stmt = $conn->prepare("SELECT id, username, nim FROM users WHERE qr_token = ? LIMIT 1");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows == 1) {
        $user = $res->fetch_assoc();

        // Set session login
        $_SESSION['user_id'] = $user['id'];

        // Redirect langsung ke voting
        header("Location: vote.php");
        exit;
    } else {
        // Token tidak ditemukan
        ?>
        <!DOCTYPE html>
        <html lang="id">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title>QR Token Invalid</title>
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
                    border-radius: 20px;
                    padding: 40px;
                    text-align: center;
                    box-shadow: 0 15px 35px rgba(0,0,0,0.2);
                    max-width: 500px;
                    width: 100%;
                    border: 3px solid #dc3545;
                }

                .icon {
                    font-size: 4rem;
                    color: #dc3545;
                    margin-bottom: 20px;
                }

                h2 {
                    color: #1e3c72;
                    margin-bottom: 15px;
                    font-size: 1.8rem;
                }

                p {
                    color: #6c757d;
                    line-height: 1.6;
                    margin-bottom: 15px;
                }

                .token-box {
                    background: #f8f9fa;
                    padding: 15px;
                    border-radius: 10px;
                    margin: 20px 0;
                    word-break: break-all;
                    font-family: monospace;
                    font-size: 0.9rem;
                    border: 1px solid #dee2e6;
                }

                .btn {
                    display: inline-block;
                    padding: 12px 30px;
                    background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
                    color: white;
                    text-decoration: none;
                    border-radius: 10px;
                    font-weight: 600;
                    margin-top: 20px;
                    transition: all 0.3s ease;
                }

                .btn:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 8px 20px rgba(30, 60, 114, 0.4);
                }

                .info-list {
                    text-align: left;
                    background: #e3f2fd;
                    padding: 20px;
                    border-radius: 10px;
                    margin-top: 20px;
                    border-left: 4px solid #1e3c72;
                }

                .info-list h3 {
                    color: #1e3c72;
                    margin-bottom: 10px;
                    font-size: 1.1rem;
                }

                .info-list ul {
                    list-style: none;
                    padding-left: 0;
                }

                .info-list li {
                    padding: 5px 0;
                    color: #495057;
                }

                .info-list li:before {
                    content: "✓ ";
                    color: #28a745;
                    font-weight: bold;
                    margin-right: 5px;
                }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="icon">⚠️</div>
                <h2>QR Token Tidak Valid!</h2>
                <p>Token QR yang Anda gunakan tidak ditemukan dalam sistem atau sudah tidak aktif.</p>
                
                <div class="token-box">
                    <strong>Token:</strong><br>
                    <?= htmlspecialchars($token) ?>
                </div>

                <div class="info-list">
                    <h3>Kemungkinan Penyebab:</h3>
                    <ul>
                        <li>QR Code kadaluarsa atau tidak valid</li>
                        <li>Token sudah digunakan atau dihapus</li>
                        <li>Data mahasiswa telah dihapus dari sistem</li>
                        <li>QR Code berasal dari sistem lain</li>
                    </ul>
                </div>

                <a href="login.php" class="btn">🔙 Kembali ke Login</a>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
}

// Jika ada data QR JSON dari scan
if (isset($_GET['qr_data'])) {
    $qr_data = $_GET['qr_data'];
    
    // Decode JSON
    $data = json_decode($qr_data, true);
    
    if ($data && isset($data['token']) && isset($data['type']) && $data['type'] == 'evoting_login') {
        $token = $data['token'];
        
        // Cek token di database
        $stmt = $conn->prepare("SELECT id, username, nim FROM users WHERE qr_token = ? LIMIT 1");
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $res = $stmt->get_result();
        
        if ($res->num_rows == 1) {
            $user = $res->fetch_assoc();
            
            // Set session login
            $_SESSION['user_id'] = $user['id'];
            
            // Redirect langsung ke voting
            header("Location: vote.php");
            exit;
        }
    }
    
    // Jika sampai sini berarti QR data tidak valid
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>QR Data Invalid</title>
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
                border-radius: 20px;
                padding: 40px;
                text-align: center;
                box-shadow: 0 15px 35px rgba(0,0,0,0.2);
                max-width: 500px;
                width: 100%;
                border: 3px solid #dc3545;
            }

            .icon {
                font-size: 4rem;
                color: #dc3545;
                margin-bottom: 20px;
            }

            h2 {
                color: #1e3c72;
                margin-bottom: 15px;
                font-size: 1.8rem;
            }

            p {
                color: #6c757d;
                line-height: 1.6;
                margin-bottom: 15px;
            }

            .btn {
                display: inline-block;
                padding: 12px 30px;
                background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
                color: white;
                text-decoration: none;
                border-radius: 10px;
                font-weight: 600;
                margin-top: 20px;
                transition: all 0.3s ease;
            }

            .btn:hover {
                transform: translateY(-2px);
                box-shadow: 0 8px 20px rgba(30, 60, 114, 0.4);
            }
        </style>
    </head>
    <body>
        <div class="container">
            <div class="icon">⚠️</div>
            <h2>QR Code Tidak Valid!</h2>
            <p>QR Code yang Anda scan tidak valid atau format data tidak sesuai.</p>
            <a href="login.php" class="btn">🔙 Kembali ke Login</a>
        </div>
    </body>
    </html>
    <?php
    exit;
}

// Jika dibuka tanpa parameter apapun → tampilkan instruksi
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login dengan QR Code</title>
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
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            max-width: 600px;
            width: 100%;
            border: 3px solid #ffd700;
        }

        .icon {
            font-size: 5rem;
            margin-bottom: 20px;
        }

        h1 {
            color: #1e3c72;
            margin-bottom: 15px;
            font-size: 2rem;
        }

        p {
            color: #6c757d;
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .instructions {
            background: #f8f9fa;
            padding: 25px;
            border-radius: 15px;
            margin: 30px 0;
            text-align: left;
            border-left: 4px solid #1e3c72;
        }

        .instructions h3 {
            color: #1e3c72;
            margin-bottom: 15px;
            font-size: 1.2rem;
        }

        .instructions ol {
            padding-left: 20px;
        }

        .instructions li {
            margin-bottom: 10px;
            color: #495057;
            line-height: 1.6;
        }

        .btn-group {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s ease;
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
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }

        .warning-box {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            border-radius: 10px;
            padding: 15px;
            margin-top: 20px;
            color: #856404;
            border-left: 4px solid #ffd700;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="icon">📱</div>
        <h1>Login dengan QR Code</h1>
        <p>Gunakan QR Code yang telah diberikan oleh admin untuk melakukan login dan voting.</p>

        <div class="instructions">
            <h3>📋 Cara Menggunakan:</h3>
            <ol>
                <li>Dapatkan QR Code dari admin (via email atau WhatsApp)</li>
                <li>Scan QR Code menggunakan aplikasi scanner QR</li>
                <li>Anda akan otomatis login dan diarahkan ke halaman voting</li>
                <li>Pilih kandidat dan kirim suara Anda</li>
            </ol>
        </div>

        <div class="warning-box">
            <strong>⚠️ Penting:</strong> Pastikan QR Code yang Anda scan adalah QR Code resmi dari sistem E-Voting. Jangan scan QR Code dari sumber yang tidak terpercaya.
        </div>

        <div class="btn-group">
            <a href="login.php" class="btn btn-primary">
                🔐 Login Manual
            </a>
            <a href="../index.php" class="btn btn-secondary">
                🏠 Halaman Utama
            </a>
        </div>
    </div>
</body>
</html>