<?php
// Matikan semua output error agar tidak ganggu JSON response
error_reporting(0);
ini_set('display_errors', 0);

session_start();
if (!isset($_SESSION['admin'])) {
    header('Content-Type: application/json');
    die(json_encode(['success' => false, 'message' => 'Unauthorized']));
}

require "../config.php";
require "email_config.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require '../vendor/autoload.php';

header('Content-Type: application/json');

// Validasi parameter
if (!isset($_GET['id']) || !isset($_GET['method'])) {
    die(json_encode(['success' => false, 'message' => 'Parameter tidak lengkap']));
}

$user_id = intval($_GET['id']);
$method = $_GET['method'];

// Validasi method
if (!in_array($method, ['email', 'whatsapp'])) {
    die(json_encode(['success' => false, 'message' => 'Metode tidak valid']));
}

try {
    // Ambil data user
    $stmt = $conn->prepare("SELECT username, nim, email, phone, qr_token FROM users WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 0) {
        throw new Exception('User tidak ditemukan');
    }

    $user = $result->fetch_assoc();
    $qr_file = "../uploads/qr/" . $user['nim'] . ".png";

    // Cek QR Code
    if (!file_exists($qr_file)) {
        throw new Exception('QR Code belum di-generate');
    }

    // ==========================================
    // KIRIM VIA EMAIL
    // ==========================================
    if ($method === 'email') {
        if (empty($user['email'])) {
            throw new Exception('Email tidak tersedia');
        }

        // Validasi konfigurasi email
        $validation = validateEmailConfig();
        if (!$validation['valid']) {
            throw new Exception(implode(", ", $validation['errors']));
        }

        $mail = new PHPMailer(true);

        // SMTP Configuration
        $mail->isSMTP();
        $mail->Host       = $email_config['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $email_config['username'];
        $mail->Password   = $email_config['password'];
        
        // Set encryption
        if ($email_config['encryption'] === 'tls') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } elseif ($email_config['encryption'] === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        }
        
        $mail->Port = $email_config['port'];
        
        // SSL Options
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        
        // Timeout
        $mail->Timeout = 30;
        $mail->SMTPKeepAlive = false;
        
        // Debug off untuk production
        $mail->SMTPDebug = 0;
        
        // Charset
        $mail->CharSet = 'UTF-8';

        // Email settings
        $mail->setFrom($email_config['from_email'], $email_config['from_name']);
        $mail->addAddress($user['email'], $user['username']);
        $mail->addReplyTo($email_config['from_email'], $email_config['from_name']);

        // Attach QR Code
        $mail->addAttachment($qr_file, 'QR_Code_Login.png');

        // Email content
        $mail->isHTML(true);
        $mail->Subject = 'QR Code Login E-Voting - ' . $user['username'];
        
        $mail->Body = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; background: #f4f4f4; margin: 0; padding: 0; }
                .container { max-width: 600px; margin: 20px auto; background: white; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; }
                .header h1 { margin: 0 0 10px 0; font-size: 28px; }
                .header p { margin: 0; font-size: 16px; opacity: 0.9; }
                .content { padding: 30px; }
                .info-box { background: #f8f9fa; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #667eea; }
                .info-box h3 { margin-top: 0; color: #667eea; font-size: 18px; }
                .info-box p { margin: 10px 0; }
                .credentials { background: #e3f2fd; padding: 20px; border-radius: 8px; margin: 20px 0; }
                .credentials h4 { margin-top: 0; color: #1976d2; }
                .credentials p { margin: 8px 0; font-size: 15px; }
                .credentials strong { color: #667eea; }
                .instructions { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border: 2px solid #e0e0e0; }
                .instructions h3 { margin-top: 0; color: #333; }
                .instructions ol { padding-left: 20px; }
                .instructions li { margin: 10px 0; }
                .warning { background: #fff3cd; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #ffc107; }
                .warning h3 { margin-top: 0; color: #856404; }
                .warning p { margin: 0; color: #856404; line-height: 1.8; }
                .btn { display: inline-block; background: #667eea; color: white; padding: 12px 30px; text-decoration: none; border-radius: 8px; margin: 15px 0; font-weight: bold; }
                .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; background: #f8f9fa; }
                .footer p { margin: 5px 0; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>🗳️ E-Voting System</h1>
                    <p>QR Code Login Anda Sudah Siap!</p>
                </div>
                
                <div class="content">
                    <div class="info-box">
                        <h3>👋 Halo, ' . htmlspecialchars($user['username']) . '!</h3>
                        <p>QR Code login untuk sistem E-Voting telah berhasil di-generate. Gunakan QR Code ini untuk login dengan mudah dan cepat ke sistem voting.</p>
                    </div>
                    
                    <div class="credentials">
                        <h4>📋 Informasi Login Anda:</h4>
                        <p>👤 Username: <strong>' . htmlspecialchars($user['username']) . '</strong></p>
                        <p>🎓 NIM: <strong>' . htmlspecialchars($user['nim']) . '</strong></p>
                    </div>

                    <div class="instructions">
                        <h3>📱 Cara Login dengan QR Code:</h3>
                        <ol>
                            <li>Buka aplikasi <strong>QR Scanner</strong> di smartphone Anda</li>
                            <li>Scan <strong>QR Code</strong> yang terlampir dalam email ini</li>
                            <li>Anda akan <strong>otomatis login</strong> ke sistem E-Voting</li>
                        </ol>
                        
                        <p style="margin-top: 20px;"><strong>Atau login manual:</strong></p>
                        <p>🔗 Akses: <a href="http://localhost/evoting/mahasiswa/login.php" style="color: #667eea;">http://localhost/evoting/mahasiswa/login.php</a></p>
                        <p>Gunakan <strong>Username</strong> dan <strong>NIM</strong> di atas untuk login.</p>
                    </div>

                    <div class="warning">
                        <h3>⚠️ Penting - Harap Diperhatikan!</h3>
                        <p>
                            • <strong>Jangan bagikan</strong> QR Code ini kepada orang lain<br>
                            • <strong>Simpan QR Code</strong> dengan aman di perangkat Anda<br>
                            • <strong>Gunakan hanya</strong> untuk keperluan voting Anda sendiri<br>
                            • Jika QR Code hilang, hubungi administrator
                        </p>
                    </div>
                </div>

                <div class="footer">
                    <p><strong>E-Voting System</strong></p>
                    <p>Email ini dikirim secara otomatis oleh sistem</p>
                    <p>Jika ada pertanyaan, hubungi administrator</p>
                    <p style="margin-top: 10px;">&copy; 2025 E-Voting System. All rights reserved.</p>
                </div>
            </div>
        </body>
        </html>
        ';

        $mail->AltBody = 'QR Code Login E-Voting - ' . $user['username'] . "\n\n" .
                        'Username: ' . $user['username'] . "\n" .
                        'NIM: ' . $user['nim'] . "\n\n" .
                        'Cara Login dengan QR Code:' . "\n" .
                        '1. Buka aplikasi QR Scanner di smartphone Anda' . "\n" .
                        '2. Scan QR Code yang terlampir dalam email ini' . "\n" .
                        '3. Anda akan otomatis login ke sistem E-Voting' . "\n\n" .
                        'Atau login manual di: http://localhost/evoting/mahasiswa/login.php' . "\n\n" .
                        'PENTING:' . "\n" .
                        '- Jangan bagikan QR Code kepada orang lain' . "\n" .
                        '- Simpan QR Code dengan aman' . "\n\n" .
                        'Email otomatis dari E-Voting System';

        // Send email
        $mail->send();
        
        // Update database
        $stmt = $conn->prepare("UPDATE users SET email_sent = 1, email_sent_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        echo json_encode([
            'success' => true, 
            'message' => 'QR Code berhasil dikirim ke ' . $user['email'] . ' ✓'
        ]);

    } 
    // ==========================================
    // KIRIM VIA WHATSAPP
    // ==========================================
    elseif ($method === 'whatsapp') {
        if (empty($user['phone'])) {
            throw new Exception('Nomor WhatsApp tidak tersedia. Silakan tambahkan nomor di profil mahasiswa.');
        }

        // Format nomor
        $phone = preg_replace('/[^0-9]/', '', $user['phone']);
        if (substr($phone, 0, 1) === '0') {
            $phone = '62' . substr($phone, 1);
        }
        if (substr($phone, 0, 2) !== '62') {
            $phone = '62' . $phone;
        }

        // URL
        $qr_url = 'http://localhost/evoting/uploads/qr/' . $user['nim'] . '.png';
        $login_url = 'http://localhost/evoting/mahasiswa/login.php';

        // Pesan WhatsApp
        $message = "🗳️ *E-VOTING SYSTEM*\n\n";
        $message .= "Halo *" . $user['username'] . "*!\n\n";
        $message .= "QR Code login Anda sudah siap. ✓\n\n";
        $message .= "📋 *Informasi Login:*\n";
        $message .= "👤 Username: *" . $user['username'] . "*\n";
        $message .= "🎓 NIM: *" . $user['nim'] . "*\n\n";
        $message .= "📱 *Download QR Code:*\n";
        $message .= $qr_url . "\n\n";
        $message .= "🔗 *Link Login:*\n";
        $message .= $login_url . "\n\n";
        $message .= "📱 *Cara Login dengan QR Code:*\n";
        $message .= "1️⃣ Buka aplikasi QR Scanner\n";
        $message .= "2️⃣ Scan QR Code yang dikirim\n";
        $message .= "3️⃣ Otomatis login ke sistem\n\n";
        $message .= "⚠️ *PENTING:*\n";
        $message .= "• Jangan bagikan QR Code ke orang lain\n";
        $message .= "• Simpan QR Code dengan aman\n";
        $message .= "• Gunakan hanya untuk voting Anda\n\n";
        $message .= "_Pesan otomatis dari sistem E-Voting_";

        $encoded_message = urlencode($message);
        $wa_url = "https://wa.me/{$phone}?text={$encoded_message}";

        // Update database
        $stmt = $conn->prepare("UPDATE users SET wa_sent = 1, wa_sent_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        echo json_encode([
            'success' => true,
            'message' => 'Membuka WhatsApp untuk kirim ke ' . $user['phone'] . ' ✓',
            'redirect' => $wa_url
        ]);
    }

} catch (Exception $e) {
    // Tangkap semua error dan kirim sebagai JSON
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}
?>