<?php
session_start();
require "../config.php";

// Jika user sudah login, cek apakah sudah vote
if (isset($_SESSION['user_id'])) {
    // Cek apakah user sudah melakukan voting
    $user_id = $_SESSION['user_id'];
    $check_vote = mysqli_query($conn, "SELECT id FROM votes WHERE user_id = '$user_id'");
    
    if (mysqli_num_rows($check_vote) > 0) {
        // Sudah vote, redirect ke halaman hasil/terima kasih
        header("Location: vote.php");
        exit;
    }
    // Jika belum vote, lanjut ke form login (biarkan user login ulang atau lanjut)
}

// Query settings menggunakan struktur key-value (k, v)
$result = mysqli_query($conn, "SELECT v FROM settings WHERE k='voting_open'");

if ($result && mysqli_num_rows($result) > 0) {
    $row = mysqli_fetch_assoc($result);
    if ($row['v'] == '0') {
        die("<h2>Voting telah ditutup oleh admin.</h2>");
    }
}

$error = "";

if ($_POST) {
    $username = trim($_POST['username']);
    $nim = trim($_POST['nim']);

    // Gunakan prepared statement untuk keamanan
    $stmt = $conn->prepare("SELECT id, username, nim FROM users WHERE username = ? AND nim = ?");
    $stmt->bind_param("ss", $username, $nim);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $row = $result->fetch_assoc();
        
        // Cek apakah user sudah pernah vote
        $check_voted = $conn->prepare("SELECT id FROM votes WHERE user_id = ?");
        $check_voted->bind_param("i", $row['id']);
        $check_voted->execute();
        $voted_result = $check_voted->get_result();
        
        if ($voted_result->num_rows > 0) {
            // Sudah vote
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['already_voted'] = true;
            header("Location: vote.php");
            exit;
        } else {
            // Belum vote, set session dan redirect
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['username'] = $row['username'];
            header("Location: vote.php");
            exit;
        }
        
        $check_voted->close();
    } else {
        $error = "Username atau NIM salah!";
    }
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Mahasiswa - E-Voting</title>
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

        .login-container {
            background: white;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            overflow: hidden;
            max-width: 450px;
            width: 100%;
        }

        .login-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            text-align: center;
        }

        .login-header h2 {
            font-size: 28px;
            margin-bottom: 10px;
        }

        .login-header p {
            opacity: 0.9;
            font-size: 14px;
        }

        .login-body {
            padding: 40px;
        }

        .info-box {
            background: #e3f2fd;
            border-left: 4px solid #2196F3;
            padding: 12px;
            margin-bottom: 20px;
            border-radius: 5px;
            font-size: 14px;
            color: #1976D2;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
            font-size: 14px;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            font-size: 15px;
            transition: border-color 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
        }

        .btn-login {
            width: 100%;
            padding: 14px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }

        .btn-login:active {
            transform: translateY(0);
        }

        .error-message {
            background: #fee;
            color: #c33;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #c33;
            font-size: 14px;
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

        .qr-link {
            display: block;
            text-align: center;
            padding: 15px;
            background: #f8f9ff;
            border: 2px dashed #667eea;
            border-radius: 8px;
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
        }

        .qr-link:hover {
            background: #667eea;
            color: white;
            border-style: solid;
        }

        .qr-icon {
            display: inline-block;
            margin-right: 8px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: white;
            text-decoration: none;
            font-size: 14px;
            padding: 8px 16px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 5px;
            transition: all 0.3s;
        }

        .back-link:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .logout-link {
            display: block;
            text-align: center;
            margin-top: 15px;
            color: #999;
            text-decoration: none;
            font-size: 13px;
        }

        .logout-link:hover {
            color: #667eea;
        }

        @media (max-width: 480px) {
            .login-container {
                margin: 10px;
            }

            .login-body {
                padding: 30px 20px;
            }

            .login-header h2 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-header">
            <a href="../index.php" class="back-link">← Kembali</a>
            <h2>🗳️ E-Voting</h2>
            <p>Silakan login untuk melakukan voting</p>
        </div>

        <div class="login-body">
            <?php if (isset($_SESSION['user_id'])): ?>
                <div class="info-box">
                    ℹ️ Anda sudah login sebelumnya. Silakan lanjutkan ke halaman voting atau login ulang.
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="error-message">
                    ❌ <?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <div class="form-group">
                    <label for="username">Username</label>
                    <input 
                        type="text" 
                        id="username" 
                        name="username" 
                        placeholder="Masukkan username Anda"
                        required
                        autocomplete="username"
                        value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="nim">NIM</label>
                    <input 
                        type="text" 
                        id="nim" 
                        name="nim" 
                        placeholder="Masukkan NIM Anda"
                        required
                        autocomplete="off"
                    >
                </div>

                <button type="submit" class="btn-login">
                    Login
                </button>
            </form>

            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="logout.php" class="logout-link">Logout dari session sebelumnya</a>
            <?php endif; ?>

            <div class="divider">
                <span>ATAU</span>
            </div>

            <a href="login_qr.php" class="qr-link">
                <span class="qr-icon">📱</span>
                Login dengan QR Code
            </a>
        </div>
    </div>
</body>
</html>