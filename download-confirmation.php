<?php
require_once __DIR__ . '/config.php';

// Cek login
if (!isLoggedIn()) {
    redirect('login.php');
}

$book_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($book_id <= 0) {
    redirect('index.php');
}

// Get book data
$query = "SELECT * FROM books WHERE id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $book_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$book = mysqli_fetch_assoc($result);

if (!$book) {
    redirect('index.php');
}

// Get user data
$user_id = getUserId();
$user_query = "SELECT * FROM users WHERE id = ?";
$user_stmt = mysqli_prepare($conn, $user_query);
mysqli_stmt_bind_param($user_stmt, "i", $user_id);
mysqli_stmt_execute($user_stmt);
$user_result = mysqli_stmt_get_result($user_stmt);
$user = mysqli_fetch_assoc($user_result);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Download Buku - <?php echo htmlspecialchars($book['title']); ?></title>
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
            border-radius: 15px;
            padding: 40px;
            max-width: 600px;
            width: 100%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }

        .icon {
            text-align: center;
            font-size: 80px;
            margin-bottom: 20px;
            animation: bounce 2s infinite;
        }

        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% {
                transform: translateY(0);
            }
            40% {
                transform: translateY(-10px);
            }
            60% {
                transform: translateY(-5px);
            }
        }

        h1 {
            color: #333;
            text-align: center;
            margin-bottom: 10px;
            font-size: 28px;
        }

        .book-title {
            text-align: center;
            color: #667eea;
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 30px;
        }

        .alert {
            background: #d1ecf1;
            border-left: 4px solid #0c5460;
            padding: 20px;
            margin-bottom: 20px;
            border-radius: 5px;
        }

        .alert h3 {
            color: #0c5460;
            margin-bottom: 10px;
            font-size: 18px;
        }

        .alert p {
            color: #0c5460;
            line-height: 1.6;
            margin-bottom: 8px;
        }

        .email-box {
            background: #fff3cd;
            border: 2px solid #ffc107;
            padding: 20px;
            border-radius: 10px;
            margin: 20px 0;
            text-align: center;
        }

        .email-label {
            font-size: 14px;
            color: #856404;
            margin-bottom: 10px;
        }

        .email-display {
            font-size: 20px;
            font-weight: bold;
            color: #333;
            background: white;
            padding: 15px;
            border-radius: 5px;
            word-break: break-all;
        }

        .instructions {
            background: #e7f3ff;
            border-left: 4px solid #2196F3;
            padding: 20px;
            border-radius: 5px;
            margin: 20px 0;
        }

        .instructions h3 {
            color: #2196F3;
            font-size: 16px;
            margin-bottom: 15px;
        }

        .instructions ol {
            margin-left: 20px;
            color: #666;
        }

        .instructions li {
            margin-bottom: 10px;
            line-height: 1.5;
        }

        .warning {
            background: #fff3cd;
            border: 1px solid #ffc107;
            color: #856404;
            padding: 15px;
            border-radius: 5px;
            margin: 20px 0;
            font-size: 14px;
        }

        .warning strong {
            display: block;
            margin-bottom: 5px;
        }

        .btn-container {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }

        .btn {
            flex: 1;
            padding: 15px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            transition: all 0.3s;
        }

        .btn-download {
            background: #28a745;
            color: white;
        }

        .btn-download:hover {
            background: #218838;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(40, 167, 69, 0.4);
        }

        .btn-back {
            background: #6c757d;
            color: white;
        }

        .btn-back:hover {
            background: #5a6268;
        }

        .note {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
            margin-top: 20px;
            font-size: 14px;
            color: #666;
            text-align: center;
        }

        @media (max-width: 600px) {
            .container {
                padding: 25px;
            }

            .btn-container {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="icon">📧</div>
        <h1>Siap untuk Download?</h1>
        <div class="book-title"><?php echo htmlspecialchars($book['title']); ?></div>

        <div class="alert">
            <h3>📬 Password akan dikirim ke Email Anda</h3>
            <p>Untuk keamanan, password untuk membuka file PDF akan dikirim ke email Anda setelah download dimulai.</p>
            <p>Password bersifat <strong>RANDOM dan UNIK</strong> untuk setiap download.</p>
        </div>

        <div class="email-box">
            <div class="email-label">📧 Email Anda:</div>
            <div class="email-display"><?php echo htmlspecialchars($user['email']); ?></div>
        </div>

        <div class="instructions">
            <h3>📝 Langkah-langkah:</h3>
            <ol>
                <li><strong>Klik tombol "Mulai Download"</strong> di bawah ini</li>
                <li><strong>File PDF akan otomatis terdownload</strong></li>
                <li><strong>Cek email Anda</strong> - Password akan dikirim dalam beberapa detik</li>
                <li><strong>Buka file PDF</strong> yang sudah didownload</li>
                <li><strong>Copy password dari email</strong> dan paste saat diminta</li>
                <li><strong>Selamat membaca!</strong> 📚</li>
            </ol>
        </div>

        <div class="warning">
            <strong>⚠️ Catatan Penting:</strong>
            • Pastikan email Anda aktif dan bisa menerima email<br>
            • Cek folder Spam jika email tidak masuk dalam 5 menit<br>
            • Password HANYA dikirim SEKALI untuk setiap download<br>
            • Jika lupa password, download ulang untuk mendapatkan password baru
        </div>

        <div class="btn-container">
            <a href="download-book.php?id=<?php echo $book_id; ?>" class="btn btn-download">
                🚀 Mulai Download
            </a>
            <a href="book-detail.php?id=<?php echo $book_id; ?>" class="btn btn-back">
                ← Kembali
            </a>
        </div>

        <div class="note">
            💡 <strong>Tips:</strong> Simpan password di tempat yang aman. Anda akan membutuhkan password ini setiap kali membuka file PDF.
        </div>
    </div>
</body>
</html>