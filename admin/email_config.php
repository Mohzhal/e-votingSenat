<?php
/**
 * KONFIGURASI EMAIL UNTUK E-VOTING SYSTEM
 * 
 * File ini berisi konfigurasi SMTP untuk pengiriman email QR Code
 * Silakan sesuaikan dengan SMTP server Anda
 */

// ==========================================
// PILIH METODE EMAIL (uncomment salah satu)
// ==========================================

// OPTION 1: GMAIL (Recommended untuk production kecil)
$email_config = [
    'provider' => 'gmail',
    'host' => 'smtp.gmail.com',
    'username' => 'zxzztech@gmail.com',
    'password' => 'rwjbuhexpxoggizw',
    'from_email' => 'zxzztech@gmail.com',
    'from_name' => 'E-Voting System',
    'port' => 465,           // ⚠️ GANTI DARI 587 KE 465
    'encryption' => 'ssl'    // ⚠️ GANTI DARI tls KE ssl
];

// OPTION 2: MAILTRAP (Recommended untuk development/testing)
// Daftar gratis di: https://mailtrap.io
/*
$email_config = [
    'provider' => 'mailtrap',
    'host' => 'smtp.mailtrap.io',
    'username' => 'your-mailtrap-username', // ⚠️ GANTI INI
    'password' => 'your-mailtrap-password', // ⚠️ GANTI INI
    'from_email' => 'noreply@evoting.test',
    'from_name' => 'E-Voting System',
    'port' => 2525,
    'encryption' => 'tls'
];
*/

// OPTION 3: SMTP CUSTOM (cPanel, WHM, dll)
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
    'base_url' => 'http://localhost/evoting', // ⚠️ SESUAIKAN dengan URL server Anda
    'app_name' => 'E-Voting System',
    'admin_email' => 'admin@example.com'
];

// ==========================================
// DEBUG MODE
// ==========================================
// Set true untuk melihat debug SMTP, false untuk production
$email_debug = true;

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

LANGKAH-LANGKAH SETUP GMAIL:

1. Buka Google Account: https://myaccount.google.com/security

2. Aktifkan "2-Step Verification"
   - Klik "2-Step Verification"
   - Ikuti langkah-langkahnya
   - Verifikasi dengan nomor HP

3. Generate App Password
   - Buka: https://myaccount.google.com/apppasswords
   - Pilih "App": Mail
   - Pilih "Device": Other (Custom name)
   - Ketik: "E-Voting System"
   - Klik "Generate"
   - Copy 16-digit password (format: xxxx xxxx xxxx xxxx)

4. Paste password ke variable $email_config['password']
   - TANPA SPASI
   - Contoh: 'abcdabcdabcdabcd'

5. Test kirim email dari admin panel

TROUBLESHOOTING:
- "SMTP Authentication failed" → App Password salah atau 2-Step belum aktif
- "SMTP connect() failed" → Cek internet atau firewall block port 587
- "Could not instantiate mail" → PHPMailer belum terinstall

*/
?>