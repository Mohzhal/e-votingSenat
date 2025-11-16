<?php
/**
 * TEST EMAIL CONNECTION
 * Simpan file ini di folder admin/ dan akses via browser
 * URL: http://localhost/evoting/admin/test_email.php
 */

require "email_config.php";

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Cek PHPMailer
if (!file_exists('../vendor/autoload.php')) {
    die("❌ PHPMailer belum terinstall!<br>Jalankan: <code>composer require phpmailer/phpmailer</code>");
}

require '../vendor/autoload.php';

echo "<h2>🧪 Test Email Configuration</h2>";
echo "<hr>";

// Tampilkan konfigurasi (hide password)
echo "<h3>📋 Konfigurasi SMTP:</h3>";
echo "<ul>";
echo "<li>Provider: " . $email_config['provider'] . "</li>";
echo "<li>Host: " . $email_config['host'] . "</li>";
echo "<li>Username: " . $email_config['username'] . "</li>";
echo "<li>Password: " . str_repeat('*', strlen($email_config['password'])) . " (hidden)</li>";
echo "<li>Port: " . $email_config['port'] . "</li>";
echo "<li>Encryption: " . $email_config['encryption'] . "</li>";
echo "<li>Debug Mode: " . ($email_debug ? 'ON' : 'OFF') . "</li>";
echo "</ul>";

// Test kirim email
if (isset($_GET['test'])) {
    $test_email = $_GET['email'] ?? $email_config['username'];
    
    echo "<hr>";
    echo "<h3>📧 Mengirim Test Email ke: $test_email</h3>";
    echo "<div style='background: #f5f5f5; padding: 15px; border-left: 4px solid #3b82f6; margin: 20px 0;'>";
    
    $mail = new PHPMailer(true);
    
    try {
        // SMTP Configuration
        $mail->isSMTP();
        $mail->Host       = $email_config['host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $email_config['username'];
        $mail->Password   = $email_config['password'];
        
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
        
        // Debug
        $mail->SMTPDebug = 2;
        $mail->Debugoutput = 'html';
        
        // Email content
        $mail->setFrom($email_config['from_email'], $email_config['from_name']);
        $mail->addAddress($test_email);
        $mail->Subject = 'Test Email - E-Voting System';
        $mail->Body = 'Ini adalah test email dari sistem E-Voting. Jika Anda menerima email ini, berarti konfigurasi SMTP sudah benar!';
        
        $mail->send();
        
        echo "</div>";
        echo "<div style='background: #10b981; color: white; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
        echo "✅ <strong>EMAIL BERHASIL DIKIRIM!</strong><br>";
        echo "Cek inbox email: $test_email";
        echo "</div>";
        
    } catch (Exception $e) {
        echo "</div>";
        echo "<div style='background: #ef4444; color: white; padding: 15px; border-radius: 8px; margin: 20px 0;'>";
        echo "❌ <strong>GAGAL MENGIRIM EMAIL</strong><br>";
        echo "Error: " . $e->getMessage() . "<br>";
        echo "SMTP Error: " . $mail->ErrorInfo;
        echo "</div>";
    }
} else {
    echo "<hr>";
    echo "<h3>🚀 Mulai Test</h3>";
    echo "<form method='GET'>";
    echo "<input type='hidden' name='test' value='1'>";
    echo "<label>Email Tujuan Test:</label><br>";
    echo "<input type='email' name='email' value='" . $email_config['username'] . "' style='width: 300px; padding: 8px; border: 1px solid #ddd; border-radius: 4px;'><br><br>";
    echo "<button type='submit' style='background: #3b82f6; color: white; padding: 10px 20px; border: none; border-radius: 6px; cursor: pointer; font-weight: bold;'>📧 KIRIM TEST EMAIL</button>";
    echo "</form>";
}

echo "<hr>";
echo "<h3>🔍 Checklist:</h3>";
echo "<ol>";
echo "<li>✅ PHPMailer terinstall</li>";
echo "<li>" . (extension_loaded('openssl') ? '✅' : '❌') . " PHP OpenSSL Extension</li>";
echo "<li>" . (function_exists('fsockopen') ? '✅' : '❌') . " PHP Socket Functions</li>";
echo "<li>" . (ini_get('allow_url_fopen') ? '✅' : '❌') . " allow_url_fopen enabled</li>";
echo "</ol>";

echo "<hr>";
echo "<h3>💡 Troubleshooting:</h3>";
echo "<ul>";
echo "<li><strong>SMTP connect() failed:</strong> Cek internet, firewall, atau port diblokir</li>";
echo "<li><strong>SMTP Authentication failed:</strong> App Password salah atau 2-Step Verification belum aktif</li>";
echo "<li><strong>SSL/TLS error:</strong> Coba ganti port 587 (TLS) ke 465 (SSL) atau sebaliknya</li>";
echo "<li><strong>Timeout:</strong> Koneksi internet lambat atau SMTP server down</li>";
echo "</ul>";

echo "<hr>";
echo "<p><a href='test_email.php' style='background: #6b7280; color: white; padding: 8px 16px; text-decoration: none; border-radius: 6px;'>🔄 Reset Test</a></p>";
?>