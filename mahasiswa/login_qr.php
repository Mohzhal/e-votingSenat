<?php
session_start();

// Redirect jika sudah login
// if (isset($_SESSION['user_id'])) {
//     header("Location: vote.php");
//     exit;
// }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan QR Code - E-Voting</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
        }

        .scan-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            max-width: 500px;
            width: 100%;
            overflow: hidden;
        }

        .scan-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 40px 30px;
            text-align: center;
        }

        .scan-icon {
            width: 100px;
            height: 100px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 50px;
            margin: 0 auto 20px;
            animation: pulse 2s ease-in-out infinite;
        }

        @keyframes pulse {
            0%, 100% {
                transform: scale(1);
            }
            50% {
                transform: scale(1.05);
            }
        }

        .scan-header h2 {
            font-size: 28px;
            margin-bottom: 10px;
        }

        .scan-header p {
            opacity: 0.9;
            font-size: 14px;
        }

        .scan-body {
            padding: 40px;
        }

        .instruction-box {
            background: #f8f9ff;
            border: 2px dashed #667eea;
            border-radius: 12px;
            padding: 25px;
            margin-bottom: 30px;
        }

        .instruction-title {
            color: #1a365d;
            font-size: 18px;
            font-weight: 700;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .instruction-steps {
            list-style: none;
            padding: 0;
        }

        .instruction-steps li {
            display: flex;
            align-items: start;
            gap: 15px;
            margin-bottom: 15px;
            padding: 15px;
            background: white;
            border-radius: 10px;
            transition: transform 0.3s;
        }

        .instruction-steps li:hover {
            transform: translateX(5px);
        }

        .step-number {
            width: 35px;
            height: 35px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            flex-shrink: 0;
        }

        .step-text {
            flex: 1;
            color: #1e293b;
            line-height: 1.6;
        }

        .divider {
            display: flex;
            align-items: center;
            margin: 25px 0;
            color: #999;
            font-size: 14px;
        }

        .divider::before,
        .divider::after {
            content: '';
            flex: 1;
            height: 1px;
            background: #e0e0e0;
        }

        .divider span {
            padding: 0 15px;
        }

        .btn-back {
            display: block;
            text-align: center;
            padding: 15px;
            background: #f0f0f0;
            border: none;
            border-radius: 8px;
            color: #333;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-back:hover {
            background: #e0e0e0;
            transform: translateY(-2px);
        }

        .qr-demo {
            text-align: center;
            padding: 30px;
            background: linear-gradient(135deg, #f8f9ff 0%, #eef2ff 100%);
            border-radius: 15px;
            margin-bottom: 25px;
        }

        .qr-demo-image {
            width: 200px;
            height: 200px;
            background: white;
            border: 3px solid #667eea;
            border-radius: 15px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 80px;
            margin-bottom: 15px;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.2);
        }

        .qr-demo p {
            color: #64748b;
            font-size: 14px;
            font-weight: 500;
        }

        .info-card {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            color: white;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
            display: flex;
            align-items: start;
            gap: 15px;
        }

        .info-icon {
            width: 40px;
            height: 40px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }

        .info-content {
            flex: 1;
        }

        .info-content strong {
            display: block;
            font-size: 16px;
            margin-bottom: 8px;
        }

        .info-content p {
            opacity: 0.9;
            font-size: 14px;
            line-height: 1.6;
        }

        @media (max-width: 480px) {
            .scan-body {
                padding: 30px 20px;
            }

            .scan-header {
                padding: 30px 20px;
            }

            .qr-demo-image {
                width: 150px;
                height: 150px;
                font-size: 60px;
            }
        }
    </style>
</head>
<body>
    <div class="scan-container">
        <div class="scan-header">
            <div class="scan-icon">📱</div>
            <h2>Scan QR Code</h2>
            <p>Gunakan aplikasi QR Scanner untuk login</p>
        </div>

        <div class="scan-body">
            <div class="info-card">
                <div class="info-icon">💡</div>
                <div class="info-content">
                    <strong>QR Code Anda Ada di Mana?</strong>
                    <p>QR Code login telah diberikan oleh admin. Jika belum memiliki, silakan hubungi admin untuk mendapatkan QR Code Anda.</p>
                </div>
            </div>

            <div class="qr-demo">
                <div class="qr-demo-image">📷</div>
                <p>Contoh QR Code Login</p>
            </div>

            <div class="instruction-box">
                <div class="instruction-title">
                    <span>📋</span>
                    <span>Cara Login dengan QR Code</span>
                </div>
                
                <ul class="instruction-steps">
                    <li>
                        <div class="step-number">1</div>
                        <div class="step-text">
                            <strong>Siapkan QR Code Anda</strong><br>
                            Pastikan Anda sudah memiliki QR Code dari admin
                        </div>
                    </li>
                    <li>
                        <div class="step-number">2</div>
                        <div class="step-text">
                            <strong>Buka Aplikasi Scanner</strong><br>
                            Gunakan aplikasi QR Scanner di smartphone Anda
                        </div>
                    </li>
                    <li>
                        <div class="step-number">3</div>
                        <div class="step-text">
                            <strong>Scan QR Code</strong><br>
                            Arahkan kamera ke QR Code hingga terdeteksi
                        </div>
                    </li>
                    <li>
                        <div class="step-number">4</div>
                        <div class="step-text">
                            <strong>Login Otomatis</strong><br>
                            Anda akan otomatis login ke sistem voting
                        </div>
                    </li>
                </ul>
            </div>

            <div class="divider">
                <span>ATAU</span>
            </div>

            <a href="login.php" class="btn-back">
                ← Kembali ke Login Manual
            </a>
        </div>
    </div>
</body>
</html>