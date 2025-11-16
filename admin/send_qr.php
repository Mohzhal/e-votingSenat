<?php
session_start();
if (!isset($_SESSION['admin'])) {
    die(json_encode(['success' => false, 'message' => 'Unauthorized']));
}

require "../config.php";
require "email_config.php"; // Load email configuration

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Untuk PHPMailer - pastikan sudah install via composer
// composer require phpmailer/phpmailer
require '../vendor/autoload.php';

header('Content-Type: application/json');

// Validasi konfigurasi email
$validation = validateEmailConfig();
if (!$validation['valid'] && isset($_GET['method']) && $_GET['method'] === 'email') {
    die(json_encode([
        'success' => false, 
        'message' => implode("\n", $validation['errors'])
    ]));
}

if (!isset($_GET['id']) || !isset($_GET['method'])) {
    die(json_encode(['success' => false, 'message' => 'Parameter tidak lengkap']));
}

$user_id = intval($_GET['id']);
$method = $_GET['method']; // 'email' atau 'whatsapp'

// Ambil data user
$stmt = $conn->prepare("SELECT username, nim, email, phone, qr_token FROM users WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows == 0) {
    die(json_encode(['success' => false, 'message' => 'User tidak ditemukan']));
}

$user = $result->fetch_assoc();
$qr_file = "../uploads/qr/" . $user['nim'] . ".png";

// Cek apakah QR Code sudah ada
if (!file_exists($qr_file)) {
    die(json_encode(['success' => false, 'message' => 'QR Code belum di-generate. Silakan generate terlebih dahulu.']));
}

// ==========================================
// KIRIM VIA EMAIL
// ==========================================
if ($method === 'email') {
    if (empty($user['email'])) {
        die(json_encode(['success' => false, 'message' => 'Email tidak tersedia']));
    }

    $mail = new PHPMailer(true);

    try {
        // SMTP Configuration - SESUAIKAN DENGAN SMTP ANDA
       try {
        // SMTP Configuration dari email_config.php
        $mail->isSMTP();
        $mail->Host       = $email_config['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $email_config['username'];
        $mail->Password   = $email_config['password'];
        
        // Set encryption type
        if ($email_config['encryption'] === 'tls') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        } elseif ($email_config['encryption'] === 'ssl') {
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        }
        
        $mail->Port = $email_config['port'];
        
        // Tambahan untuk mengatasi SSL/TLS issues
        $mail->SMTPOptions = array(
            'ssl' => array(
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        
        // Timeout settings
        $mail->Timeout = 30;
        $mail->SMTPKeepAlive = false;
        
        // Debug mode
        if ($email_debug) {
            $mail->SMTPDebug = 2;
            $mail->Debugoutput = function($str, $level) {
                error_log("SMTP Debug level $level: $str");
            };
        }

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
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f8f9fa; padding: 30px; border-radius: 0 0 10px 10px; }
                .info-box { background: white; padding: 20px; border-radius: 8px; margin: 20px 0; border-left: 4px solid #667eea; }
                .info-box h3 { margin-top: 0; color: #667eea; }
                .credentials { background: #e3f2fd; padding: 15px; border-radius: 8px; margin: 15px 0; }
                .credentials p { margin: 8px 0; font-weight: bold; }
                .btn { display: inline-block; background: #667eea; color: white; padding: 12px 30px; text-decoration: none; border-radius: 8px; margin: 15px 0; }
                .footer { text-align: center; margin-top: 30px; color: #666; font-size: 12px; }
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
                        <p>QR Code login untuk sistem E-Voting telah tersedia. Gunakan QR Code ini untuk login dengan mudah dan cepat.</p>
                    </div>
                    
                    <div class="credentials">
                        <h4 style="margin-top: 0;">📋 Informasi Login Anda:</h4>
                        <p>👤 Username: <span style="color: #667eea;">' . htmlspecialchars($user['username']) . '</span></p>
                        <p>🎓 NIM: <span style="color: #667eea;">' . htmlspecialchars($user['nim']) . '</span></p>
                    </div>

                    <div class="info-box">
                        <h3>📱 Cara Login dengan QR Code:</h3>
                        <ol>
                            <li>Buka aplikasi QR Scanner di smartphone Anda</li>
                            <li>Scan QR Code yang terlampir dalam email ini</li>
                            <li>Anda akan otomatis login ke sistem E-Voting</li>
                        </ol>
                        <p><strong>Atau login manual:</strong></p>
                        <p>Akses: <a href="http://localhost/evoting/mahasiswa/login.php">http://localhost/evoting/mahasiswa/login.php</a></p>
                        <p>Gunakan Username dan NIM di atas untuk login.</p>
                    </div>

                    <div class="info-box" style="background: #fff3cd; border-left-color: #ffc107;">
                        <h3 style="color: #856404;">⚠️ Penting!</h3>
                        <p style="color: #856404; margin: 0;">
                            • Jangan bagikan QR Code ini kepada orang lain<br>
                            • Simpan QR Code dengan aman<br>
                            • Gunakan hanya untuk keperluan voting Anda
                        </p>
                    </div>

                    <div class="footer">
                        <p>Email ini dikirim secara otomatis oleh sistem E-Voting</p>
                        <p>Jika ada pertanyaan, hubungi administrator</p>
                        <p>&copy; 2025 E-Voting System. All rights reserved.</p>
                    </div>
                </div>
            </div>
        </body>
        </html>
        ';

        $mail->AltBody = 'QR Code Login E-Voting - ' . $user['username'] . "\n\n" .
                        'Username: ' . $user['username'] . "\n" .
                        'NIM: ' . $user['nim'] . "\n\n" .
                        'Silakan cek attachment untuk QR Code Anda.';

        $mail->send();
        
        // Update database - tandai sudah terkirim
        $stmt = $conn->prepare("UPDATE users SET email_sent = 1, email_sent_at = NOW() WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();

        echo json_encode([
            'success' => true, 
            'message' => 'QR Code berhasil dikirim ke ' . $user['email']
        ]);

    } catch (Exception $e) {
        echo json_encode([
            'success' => false, 
            'message' => 'Gagal mengirim email: ' . $mail->ErrorInfo
        ]);
    }
}

// ==========================================
// KIRIM VIA WHATSAPP
// ==========================================
elseif ($method === 'whatsapp') {
    // WhatsApp Web API - membuka WA dengan pesan pre-filled
    // Nomor WA harus diisi di database atau hardcode
    
    // Contoh: ambil nomor dari database (tambahkan kolom 'phone' di table users)
    if (empty($user['phone'])) {
        die(json_encode([
            'success' => false, 
            'message' => 'Nomor WhatsApp tidak tersedia. Silakan tambahkan nomor di profil mahasiswa.'
        ]));
    }

    // Format nomor (hapus karakter non-digit, tambah 62 jika belum ada)
    $phone = preg_replace('/[^0-9]/', '', $user['phone']);
    if (substr($phone, 0, 1) === '0') {
        $phone = '62' . substr($phone, 1);
    }

    // URL QR Code (untuk diakses via web)
    $qr_url = 'http://localhost/evoting/uploads/qr/' . $user['nim'] . '.png';
    
    // URL login
    $login_url = 'http://localhost/evoting/mahasiswa/login.php';

    // Pesan WhatsApp
    $message = "🗳️ *E-VOTING SYSTEM*\n\n";
    $message .= "Halo *" . $user['username'] . "*!\n\n";
    $message .= "QR Code login Anda sudah siap.\n\n";
    $message .= "📋 *Informasi Login:*\n";
    $message .= "👤 Username: " . $user['username'] . "\n";
    $message .= "🎓 NIM: " . $user['nim'] . "\n\n";
    $message .= "📱 *Download QR Code:*\n";
    $message .= $qr_url . "\n\n";
    $message .= "🔗 *Link Login:*\n";
    $message .= $login_url . "\n\n";
    $message .= "⚠️ *PENTING:*\n";
    $message .= "• Jangan bagikan QR Code ke orang lain\n";
    $message .= "• Simpan QR Code dengan aman\n\n";
    $message .= "_Pesan otomatis dari sistem E-Voting_";

    // Encode pesan untuk URL
    $encoded_message = urlencode($message);

    // WhatsApp Web URL
    $wa_url = "https://wa.me/{$phone}?text={$encoded_message}";

    // Update database
    $stmt = $conn->prepare("UPDATE users SET wa_sent = 1, wa_sent_at = NOW() WHERE id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    echo json_encode([
        'success' => true,
        'message' => 'Membuka WhatsApp...',
        'redirect' => $wa_url
    ]);
}

else {
    echo json_encode([
        'success' => false, 
        'message' => 'Metode pengiriman tidak valid'
    ]);
}
?>