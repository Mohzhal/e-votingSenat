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
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 600px;
            margin: 0 auto;
        }

        .header {
            text-align: center;
            color: white;
            margin-bottom: 30px;
        }

        .header h1 {
            font-size: 2rem;
            margin-bottom: 10px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.3);
        }

        .card {
            background: white;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 15px 35px rgba(0,0,0,0.2);
            border: 3px solid #ffd700;
        }

        .scanner-container {
            position: relative;
            width: 100%;
            max-width: 400px;
            margin: 0 auto 20px;
            background: #000;
            border-radius: 15px;
            overflow: hidden;
        }

        #video {
            width: 100%;
            display: block;
        }

        .scanner-overlay {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            width: 250px;
            height: 250px;
            border: 3px solid #ffd700;
            border-radius: 15px;
            pointer-events: none;
        }

        .scanner-overlay::before,
        .scanner-overlay::after {
            content: '';
            position: absolute;
            width: 30px;
            height: 30px;
            border: 4px solid #ffd700;
        }

        .scanner-overlay::before {
            top: -4px;
            left: -4px;
            border-right: none;
            border-bottom: none;
        }

        .scanner-overlay::after {
            bottom: -4px;
            right: -4px;
            border-left: none;
            border-top: none;
        }

        .status {
            text-align: center;
            padding: 15px;
            border-radius: 10px;
            margin: 20px 0;
            font-weight: 600;
        }

        .status.waiting {
            background: #e3f2fd;
            color: #1e3c72;
        }

        .status.success {
            background: #d4edda;
            color: #155724;
        }

        .status.error {
            background: #f8d7da;
            color: #721c24;
        }

        .instructions {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-top: 20px;
            border-left: 4px solid #1e3c72;
        }

        .instructions h3 {
            color: #1e3c72;
            margin-bottom: 10px;
            font-size: 1.1rem;
        }

        .instructions ul {
            padding-left: 20px;
        }

        .instructions li {
            margin-bottom: 8px;
            color: #495057;
        }

        .btn-group {
            display: flex;
            gap: 10px;
            justify-content: center;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn-primary {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            color: white;
        }

        .btn-secondary {
            background: linear-gradient(135deg, #6c757d 0%, #5a6268 100%);
            color: white;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.2);
        }

        #result {
            margin-top: 20px;
        }

        .loading {
            display: none;
            text-align: center;
            padding: 20px;
        }

        .loading.show {
            display: block;
        }

        .spinner {
            border: 4px solid #f3f3f3;
            border-top: 4px solid #1e3c72;
            border-radius: 50%;
            width: 40px;
            height: 40px;
            animation: spin 1s linear infinite;
            margin: 0 auto;
        }

        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>📱 Scan QR Code</h1>
            <p>Arahkan kamera ke QR Code untuk login</p>
        </div>

        <div class="card">
            <div class="scanner-container">
                <div id="reader"></div>
                <div class="scanner-overlay"></div>
            </div>

            <div id="status" class="status waiting">
                📷 Siap untuk scan QR Code
            </div>

            <div id="loading" class="loading">
                <div class="spinner"></div>
                <p style="margin-top: 10px; color: #1e3c72; font-weight: 600;">Memproses...</p>
            </div>

            <div id="result"></div>

            <div class="instructions">
                <h3>📋 Instruksi:</h3>
                <ul>
                    <li>Izinkan akses kamera ketika diminta</li>
                    <li>Arahkan kamera ke QR Code</li>
                    <li>Tunggu hingga QR Code terdeteksi</li>
                    <li>Anda akan otomatis login dan masuk ke halaman voting</li>
                </ul>
            </div>

            <div class="btn-group">
                <a href="login.php" class="btn btn-secondary">🔙 Kembali</a>
            </div>
        </div>
    </div>

    <script>
        let html5QrCode;
        let isProcessing = false;

        function onScanSuccess(decodedText, decodedResult) {
            if (isProcessing) return;
            isProcessing = true;

            // Stop scanning
            html5QrCode.stop().then(() => {
                console.log("QR Code scan stopped");
            }).catch((err) => {
                console.error("Error stopping scanner:", err);
            });

            // Show loading
            document.getElementById('loading').classList.add('show');
            document.getElementById('status').style.display = 'none';

            // Parse QR data
            try {
                const qrData = JSON.parse(decodedText);
                
                if (qrData.type === 'evoting_login' && qrData.token) {
                    // Update status
                    const statusDiv = document.getElementById('status');
                    statusDiv.className = 'status success';
                    statusDiv.innerHTML = '✅ QR Code Valid! Mengalihkan...';
                    statusDiv.style.display = 'block';
                    document.getElementById('loading').classList.remove('show');
                    
                    // Redirect to login handler
                    setTimeout(() => {
                        window.location.href = 'login_qr.php?token=' + encodeURIComponent(qrData.token);
                    }, 1000);
                } else {
                    throw new Error('Invalid QR format');
                }
            } catch (e) {
                // If not JSON, try as direct URL
                if (decodedText.includes('login_qr.php?token=')) {
                    document.getElementById('status').className = 'status success';
                    document.getElementById('status').innerHTML = '✅ QR Code Valid! Mengalihkan...';
                    document.getElementById('status').style.display = 'block';
                    document.getElementById('loading').classList.remove('show');
                    
                    setTimeout(() => {
                        window.location.href = decodedText;
                    }, 1000);
                } else {
                    document.getElementById('status').className = 'status error';
                    document.getElementById('status').innerHTML = '❌ QR Code tidak valid untuk E-Voting';
                    document.getElementById('status').style.display = 'block';
                    document.getElementById('loading').classList.remove('show');
                    
                    // Restart scanner after 3 seconds
                    setTimeout(() => {
                        isProcessing = false;
                        html5QrCode.start(
                            { facingMode: "environment" },
                            config,
                            onScanSuccess,
                            onScanError
                        );
                        document.getElementById('status').className = 'status waiting';
                        document.getElementById('status').innerHTML = '📷 Siap untuk scan QR Code';
                    }, 3000);
                }
            }
        }

        function onScanError(errorMessage) {
            // Silent error handling - don't show every frame error
        }

        // Configuration
        const config = {
            fps: 10,
            qrbox: { width: 250, height: 250 },
            aspectRatio: 1.0
        };

        // Initialize scanner
        html5QrCode = new Html5Qrcode("reader");

        html5QrCode.start(
            { facingMode: "environment" },
            config,
            onScanSuccess,
            onScanError
        ).catch((err) => {
            console.error("Error starting scanner:", err);
            document.getElementById('status').className = 'status error';
            document.getElementById('status').innerHTML = '❌ Gagal mengakses kamera. Pastikan Anda memberikan izin akses kamera.';
        });

        // Cleanup on page unload
        window.addEventListener('beforeunload', () => {
            if (html5QrCode) {
                html5QrCode.stop().catch(err => console.error(err));
            }
        });
    </script>
</body>
</html>