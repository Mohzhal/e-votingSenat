<?php
/**
 * KONFIGURASI EMAIL UNTUK E-VOTING SYSTEM
 * 
 * File ini berisi konfigurasi SMTP untuk pengiriman email QR Code
 * Silakan sesuaikan dengan SMTP server Anda
 */

// ==========================================
// KONFIGURASI EMAIL GMAIL
// ==========================================

$email_config = [
    'provider' => 'gmail',
    'host' => 'smtp.gmail.com',
    'username' => 'zxzztech@gmail.com',        // ✓ Email Anda
    'password' => 'rwjbuhexpxoggizw',          // ✓ App Password Gmail
    'from_email' => 'zxzztech@gmail.com',      // Email pengirim
    'from_name' => 'E-Voting System',          // Nama pengirim
    'port' => 465,                              // Port SSL
    'encryption' => 'ssl'                       // SSL encryption
];

// ==========================================
// ALTERNATIVE: MAILTRAP (Untuk Testing)
// ==========================================
// Uncomment jika ingin menggunakan Mailtrap untuk testing
/*
$email_config = [
    'provider' => 'mailtrap',
    'host' => 'smtp.mailtrap.io',
    'username' => 'your-mailtrap-username',
    'password' => 'your-mailtrap-password',
    'from_email' => 'noreply@evoting.test',
    'from_name' => 'E-Voting System',
    'port' => 2525,
    'encryption' => 'tls'
];
*/

// ==========================================
// ALTERNATIVE: SMTP CUSTOM (cPanel/WHM)
// ==========================================
/*
$email_config = [
    'provider' => 'custom',
    'host' => 'mail.yourdomain.com',
    'username' => 'noreply@yourdomain.com',
    'password' => 'your-password',
    'from_email' => 'noreply@yourdomain.com',
    'from_name' => 'E-Voting System',
    'port' => 587,
    'encryption' => 'tls'
];
*/

// ==========================================
// URL APLIKASI
// ==========================================
$app_config = [
    'base_url' => 'http://localhost/evoting',
    'app_name' => 'E-Voting System',
    'admin_email' => 'admin@example.com'
];

// ==========================================
// DEBUG MODE
// ==========================================
// Set false untuk production
$email_debug = false;

// ==========================================
// TEMPLATE EMAIL
// ==========================================
$email_template = [
    'subject' => 'QR Code Login E-Voting - {username}',
    'header_title' => '🗳️ E-Voting System',
    'header_subtitle' => 'QR Code Login Anda Sudah Siap!',
];

// ==========================================
// WHATSAPP CONFIG
// ==========================================
$whatsapp_config = [
    'enabled' => true,
    'message_template' => "🗳️ *E-VOTING SYSTEM*\n\n" .
                         "Halo *{username}*!\n\n" .
                         "QR Code login Anda sudah siap.\n\n" .
                         "📋 *Informasi Login:*\n" .
                         "👤 Username: {username}\n" .
                         "🎓 NIM: {nim}\n\n" .
                         "📱 *Download QR Code:*\n" .
                         "{qr_url}\n\n" .
                         "🔗 *Link Login:*\n" .
                         "{login_url}\n\n" .
                         "⚠️ *PENTING:*\n" .
                         "• Jangan bagikan QR Code ke orang lain\n" .
                         "• Simpan QR Code dengan aman\n\n" .
                         "_Pesan otomatis dari sistem E-Voting_"
];

// ==========================================
// VALIDASI KONFIGURASI
// ==========================================
function validateEmailConfig() {
    global $email_config;
    
    $errors = [];
    
    // Cek apakah masih menggunakan default value
    if (empty($email_config['username'])) {
        $errors[] = "⚠️ Email username kosong! Silakan isi di email_config.php";
    }
    
    if (empty($email_config['password'])) {
        $errors[] = "⚠️ Email password kosong! Silakan isi di email_config.php";
    }
    
    if (strpos($email_config['username'], 'your-') !== false) {
        $errors[] = "⚠️ Email username belum diubah! Silakan edit file email_config.php";
    }
    
    if (strpos($email_config['password'], 'xxxx') !== false) {
        $errors[] = "⚠️ Email password belum diubah! Silakan edit file email_config.php";
    }
    
    if (!empty($errors)) {
        return [
            'valid' => false,
            'errors' => $errors
        ];
    }
    
    return ['valid' => true];
}

// ==========================================
// HELPER FUNCTIONS
// ==========================================

/**
 * Get full URL for QR Code
 */
function getQRCodeUrl($nim) {
    global $app_config;
    return $app_config['base_url'] . '/uploads/qr/' . $nim . '.png';
}

/**
 * Get login page URL
 */
function getLoginUrl() {
    global $app_config;
    return $app_config['base_url'] . '/mahasiswa/login.php';
}

/**
 * Get QR login URL with token
 */
function getQRLoginUrl($token) {
    global $app_config;
    return $app_config['base_url'] . '/mahasiswa/login_qr.php?token=' . $token;
}

/**
 * Format phone number for WhatsApp (add 62 prefix)
 */
function formatPhoneForWhatsApp($phone) {
    // Hapus karakter non-digit
    $phone = preg_replace('/[^0-9]/', '', $phone);
    
    // Jika dimulai dengan 0, ganti dengan 62
    if (substr($phone, 0, 1) === '0') {
        $phone = '62' . substr($phone, 1);
    }
    
    // Jika belum ada prefix 62, tambahkan
    if (substr($phone, 0, 2) !== '62') {
        $phone = '62' . $phone;
    }
    
    return $phone;
}

// ==========================================
// CARA SETUP GMAIL APP PASSWORD
// ==========================================
/*

📧 LANGKAH-LANGKAH SETUP GMAIL APP PASSWORD:

1️⃣ AKTIFKAN 2-STEP VERIFICATION
   • Buka: https://myaccount.google.com/security
   • Klik "2-Step Verification"
   • Ikuti langkah-langkahnya
   • Verifikasi dengan nomor HP

2️⃣ GENERATE APP PASSWORD
   • Buka: https://myaccount.google.com/apppasswords
   • Pilih App: "Mail"
   • Pilih Device: "Other (Custom name)"
   • Ketik: "E-Voting System"
   • Klik "Generate"
   • Copy 16-digit password (format: xxxx xxxx xxxx xxxx)

3️⃣ PASTE PASSWORD
   • Paste password ke $email_config['password']
   • TANPA SPASI!
   • Contoh: 'abcdabcdabcdabcd'

4️⃣ TEST KIRIM EMAIL
   • Login ke admin panel
   • Klik tombol "Kirim Email" pada user
   • Cek inbox penerima

⚠️ TROUBLESHOOTING:

❌ "SMTP Authentication failed"
   → App Password salah atau 2-Step belum aktif
   → Pastikan copy password dengan benar (tanpa spasi)

❌ "SMTP connect() failed"
   → Cek koneksi internet
   → Firewall mungkin block port 465
   → Coba ganti port ke 587 dan encryption ke 'tls'

❌ "Could not instantiate mail"
   → PHPMailer belum terinstall
   → Jalankan: composer require phpmailer/phpmailer

❌ Server mengembalikan HTML error
   → Cek error PHP di send_qr.php
   → Aktifkan error reporting untuk debug
   → Lihat log error di browser console

✅ TIPS:
   • Gunakan Mailtrap untuk testing (gratis)
   • Jangan expose App Password di public repository
   • Untuk production, gunakan SMTP dedicated service
   • Set $email_debug = false untuk production

*/
?>