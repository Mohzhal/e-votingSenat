<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Voting System</title>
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

        .container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            padding: 50px;
            max-width: 600px;
            width: 100%;
            text-align: center;
        }

        .logo {
            width: 100px;
            height: 100px;
            margin: 0 auto 30px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 48px;
            color: white;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.4);
        }

        h1 {
            color: #333;
            margin-bottom: 15px;
            font-size: 32px;
        }

        .subtitle {
            color: #666;
            margin-bottom: 40px;
            font-size: 16px;
        }

        .login-options {
            display: flex;
            gap: 20px;
            flex-wrap: wrap;
            justify-content: center;
        }

        .login-card {
            flex: 1;
            min-width: 200px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 15px;
            padding: 30px 20px;
            text-decoration: none;
            color: white;
            transition: all 0.3s ease;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
            cursor: pointer;
        }

        .login-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.3);
        }

        .login-card .icon {
            font-size: 48px;
            margin-bottom: 15px;
        }

        .login-card h3 {
            font-size: 20px;
            margin-bottom: 10px;
        }

        .login-card p {
            color: rgba(255, 255, 255, 0.9);
            font-size: 14px;
            margin: 0;
        }

        .footer {
            margin-top: 40px;
            color: #999;
            font-size: 14px;
        }

        .info-banner {
            background: #e3f2fd;
            border-left: 4px solid #2196F3;
            padding: 15px;
            margin-bottom: 30px;
            border-radius: 5px;
            text-align: left;
        }

        .info-banner h4 {
            color: #1976D2;
            margin-bottom: 10px;
            font-size: 16px;
        }

        .info-banner ul {
            color: #1565C0;
            font-size: 14px;
            margin-left: 20px;
        }

        .info-banner ul li {
            margin-bottom: 5px;
        }

        @media (max-width: 600px) {
            .container {
                padding: 30px 20px;
            }

            h1 {
                font-size: 24px;
            }

            .login-options {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="logo">🗳️</div>
        <h1>Sistem E-Voting</h1>
        <p class="subtitle">Silakan pilih jenis login untuk melanjutkan</p>
        
        <div class="info-banner">
            <h4>📋 Panduan Penggunaan:</h4>
            <ul>
                <li><strong>Admin:</strong> Untuk mengelola kandidat dan melihat hasil voting</li>
                <li><strong>Mahasiswa:</strong> Untuk memberikan suara pada kandidat pilihan</li>
                <li>Setiap mahasiswa hanya dapat memberikan suara 1 kali</li>
            </ul>
        </div>

        <div class="login-options">
            <a href="admin/login.php" class="login-card">
                <div class="icon">👤</div>
                <h3>Login Admin</h3>
                <p>Untuk administrator sistem</p>
            </a>
            
            <a href="mahasiswa/login.php" class="login-card">
                <div class="icon">🎓</div>
                <h3>Login Mahasiswa</h3>
                <p>Untuk mahasiswa pemilih</p>
            </a>
        </div>

        <div class="footer">
            © <?php echo date('Y'); ?> E-Voting System | Developed with ❤️
        </div>
    </div>
</body>
</html>