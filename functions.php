<?php
// functions.php - Helper Functions untuk Perpustakaan Online

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

/**
 * ========================================
 * FUNGSI HELPER UMUM
 * ========================================
 */

/**
 * Sanitize input data
 */
function sanitize($data)
{
    if (is_array($data)) {
        return array_map('sanitize', $data);
    }
    return htmlspecialchars(strip_tags(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Format angka ke Rupiah
 */
function formatRupiah($angka)
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

/**
 * Get User ID dari session
 */
function getUserId()
{
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}

/**
 * Cek apakah user sudah login
 */
function isLoggedIn()
{
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Cek apakah user adalah admin
 */
function isAdmin()
{
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

/**
 * Redirect helper
 */
function redirect($url)
{
    header("Location: " . $url);
    exit();
}

/**
 * ========================================
 * FUNGSI UNTUK BUKU DAN PEMBELIAN
 * ========================================
 */

/**
 * Cek apakah user bisa membaca buku ONLINE
 * Subscription = bisa baca online
 * Pembelian = bisa baca online + download
 */
function canReadBook($conn, $user_id, $book)
{
    // Jika buku gratis, semua orang bisa baca
    if (isset($book['is_free']) && $book['is_free'] == 1) {
        return true;
    }

    // Jika user tidak login, tidak bisa baca buku berbayar
    if (!$user_id) {
        return false;
    }

    // Cek apakah user punya subscription aktif (HANYA BACA ONLINE)
    if (hasActiveSubscription($conn, $user_id)) {
        return true;
    }

    // Cek apakah user sudah membeli buku ini (BACA + DOWNLOAD)
    if (isset($book['id'])) {
        return hasPurchasedBook($conn, $user_id, $book['id']);
    }

    return false;
}

/**
 * NEW FUNCTION: Cek apakah user bisa DOWNLOAD buku
 * HANYA buku yang dibeli atau gratis yang bisa di-download
 * Subscription TIDAK bisa download
 */
function canDownloadBook($conn, $user_id, $book)
{
    // Jika buku gratis, semua orang bisa download
    if (isset($book['is_free']) && $book['is_free'] == 1) {
        return true;
    }

    // Jika user tidak login, tidak bisa download
    if (!$user_id) {
        return false;
    }

    // HANYA yang sudah BELI buku yang bisa download
    // Subscription TIDAK bisa download
    if (isset($book['id'])) {
        return hasPurchasedBook($conn, $user_id, $book['id']);
    }

    return false;
}

/**
 * Cek apakah user sudah membeli buku tertentu
 */
function hasPurchasedBook($conn, $user_id, $book_id)
{
    if (!$user_id || !$book_id) {
        return false;
    }

    // Cek di book_purchases dengan status success
    $query = "SELECT id FROM book_purchases 
              WHERE user_id = ? AND book_id = ? AND payment_status = 'success'";
    $stmt = mysqli_prepare($conn, $query);

    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, "ii", $user_id, $book_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return mysqli_num_rows($result) > 0;
}

/**
 * Cek apakah user punya subscription aktif
 * UPDATED: Menggunakan end_date terbaru untuk sistem akumulatif
 */
function hasActiveSubscription($conn, $user_id)
{
    if (!$user_id) {
        return false;
    }

    $query = "SELECT id FROM user_subscriptions 
              WHERE user_id = ? 
              AND is_active = 1 
              AND payment_status = 'success'
              AND end_date >= NOW()
              ORDER BY end_date DESC
              LIMIT 1";
    $stmt = mysqli_prepare($conn, $query);

    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return mysqli_num_rows($result) > 0;
}

/**
 * Get subscription info user dengan end_date terbaru
 * UPDATED: Untuk sistem akumulatif
 */
function getUserSubscription($conn, $user_id)
{
    // Validasi user_id
    if (!$user_id) {
        return null;
    }

    // Ambil subscription dengan end_date terbaru
    $query = "SELECT us.*, sp.name as plan_name, sp.duration_days 
              FROM user_subscriptions us
              JOIN subscription_plans sp ON us.plan_id = sp.id
              WHERE us.user_id = ? 
              AND us.is_active = 1 
              AND us.payment_status = 'success'
              AND us.end_date >= NOW()
              ORDER BY us.end_date DESC
              LIMIT 1";
    $stmt = mysqli_prepare($conn, $query);

    if (!$stmt) {
        return null;
    }

    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (!$result) {
        return null;
    }

    return mysqli_fetch_assoc($result);
}

/**
 * Get total sisa hari subscription (akumulatif)
 * NEW FUNCTION: Untuk menghitung total hari dari semua subscription yang masih aktif
 */
function getSubscriptionRemainingDays($conn, $user_id)
{
    if (!$user_id) {
        return 0;
    }

    // Ambil end_date terbaru dari semua subscription aktif
    $query = "SELECT MAX(end_date) as max_end_date 
              FROM user_subscriptions 
              WHERE user_id = ? 
              AND is_active = 1 
              AND payment_status = 'success'
              AND end_date >= NOW()";
    $stmt = mysqli_prepare($conn, $query);

    if (!$stmt) {
        return 0;
    }

    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    if (!$row || !$row['max_end_date']) {
        return 0;
    }

    // Hitung selisih hari
    $now = new DateTime();
    $end = new DateTime($row['max_end_date']);
    $diff = $now->diff($end);

    return (int)$diff->days;
}

/**
 * Get riwayat semua subscription user
 * NEW FUNCTION: Untuk menampilkan history di halaman My Books
 */
function getUserSubscriptionHistory($conn, $user_id)
{
    $history = array();

    if (!$user_id) {
        return $history;
    }

    $query = "SELECT us.*, sp.name as plan_name, sp.duration_days, sp.price
              FROM user_subscriptions us
              JOIN subscription_plans sp ON us.plan_id = sp.id
              WHERE us.user_id = ? 
              AND us.payment_status = 'success'
              ORDER BY us.created_at DESC";
    $stmt = mysqli_prepare($conn, $query);

    if (!$stmt) {
        return $history;
    }

    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (!$result) {
        return $history;
    }

    while ($row = mysqli_fetch_assoc($result)) {
        $history[] = $row;
    }

    return $history;
}

/**
 * Get daftar buku yang dibeli user
 */
function getUserPurchasedBooks($conn, $user_id)
{
    $books = array();

    // Validasi user_id
    if (!$user_id) {
        return $books;
    }

    $query = "SELECT b.*, bp.purchased_at, bp.price as paid_price
              FROM book_purchases bp
              JOIN books b ON bp.book_id = b.id
              WHERE bp.user_id = ? AND bp.payment_status = 'success'
              ORDER BY bp.purchased_at DESC";
    $stmt = mysqli_prepare($conn, $query);

    if (!$stmt) {
        return $books;
    }

    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (!$result) {
        return $books;
    }

    while ($row = mysqli_fetch_assoc($result)) {
        $books[] = $row;
    }

    return $books;
}

/**
 * ========================================
 * FUNGSI TRANSAKSI
 * ========================================
 */

/**
 * Proses pembelian buku
 */
function purchaseBook($conn, $user_id, $book_id, $amount)
{
    mysqli_begin_transaction($conn);

    try {
        // Cek apakah sudah pernah beli
        if (hasPurchasedBook($conn, $user_id, $book_id)) {
            throw new Exception("Anda sudah membeli buku ini");
        }

        // Insert ke book_purchases
        $query = "INSERT INTO book_purchases (user_id, book_id, price, payment_status) 
                  VALUES (?, ?, ?, 'success')";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "iid", $user_id, $book_id, $amount);
        mysqli_stmt_execute($stmt);

        $purchase_id = mysqli_insert_id($conn);

        // Insert ke transactions
        $query = "INSERT INTO transactions (user_id, type, reference_id, amount, status) 
                  VALUES (?, 'book', ?, ?, 'completed')";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "iid", $user_id, $purchase_id, $amount);
        mysqli_stmt_execute($stmt);

        mysqli_commit($conn);
        return array('success' => true, 'message' => 'Buku berhasil dibeli');
    } catch (Exception $e) {
        mysqli_rollback($conn);
        return array('success' => false, 'message' => $e->getMessage());
    }
}

/**
 * Proses pembelian subscription
 * DEPRECATED: Fungsi ini tidak digunakan lagi karena proses subscription
 * sekarang dihandle oleh payment-process.php dan payment-finish.php
 */
function purchaseSubscription($conn, $user_id, $plan_id, $amount)
{
    mysqli_begin_transaction($conn);

    try {
        // Get plan details
        $query = "SELECT * FROM subscription_plans WHERE id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $plan_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $plan = mysqli_fetch_assoc($result);

        if (!$plan) {
            throw new Exception("Paket subscription tidak ditemukan");
        }

        // UPDATED: Cek apakah ada subscription aktif untuk sistem akumulatif
        $check_sub_query = "SELECT * FROM user_subscriptions 
                           WHERE user_id = ? 
                           AND is_active = 1 
                           AND end_date >= NOW()
                           AND payment_status = 'success'
                           ORDER BY end_date DESC 
                           LIMIT 1";
        $stmt_check = mysqli_prepare($conn, $check_sub_query);
        mysqli_stmt_bind_param($stmt_check, "i", $user_id);
        mysqli_stmt_execute($stmt_check);
        $existing_sub_result = mysqli_stmt_get_result($stmt_check);
        $existing_sub = mysqli_fetch_assoc($existing_sub_result);

        // Hitung tanggal mulai dan berakhir
        if ($existing_sub) {
            // AKUMULATIF: Tambah dari end_date yang sudah ada
            $start_date = $existing_sub['end_date'];
            $end_date = date('Y-m-d H:i:s', strtotime($existing_sub['end_date'] . " +{$plan['duration_days']} days"));
        } else {
            // Subscription baru
            $start_date = date('Y-m-d H:i:s');
            $end_date = date('Y-m-d H:i:s', strtotime("+{$plan['duration_days']} days"));
        }

        // Insert subscription baru (JANGAN nonaktifkan yang lama!)
        $query = "INSERT INTO user_subscriptions (user_id, plan_id, start_date, end_date, is_active, payment_status) 
                  VALUES (?, ?, ?, ?, 1, 'success')";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "iiss", $user_id, $plan_id, $start_date, $end_date);
        mysqli_stmt_execute($stmt);

        $subscription_id = mysqli_insert_id($conn);

        // Insert ke transactions
        $query = "INSERT INTO transactions (user_id, type, reference_id, amount, status) 
                  VALUES (?, 'subscription', ?, ?, 'completed')";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "iid", $user_id, $subscription_id, $amount);
        mysqli_stmt_execute($stmt);

        mysqli_commit($conn);
        return array('success' => true, 'message' => 'Subscription berhasil dibeli');
    } catch (Exception $e) {
        mysqli_rollback($conn);
        return array('success' => false, 'message' => $e->getMessage());
    }
}

/**
 * ========================================
 * FUNGSI EMAIL
 * ========================================
 */

/**
 * Kirim Email menggunakan PHPMailer
 */
function sendEmail($to, $subject, $body)
{
    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;

        // Recipients
        $mail->setFrom(SMTP_FROM, SMTP_FROM_NAME);
        $mail->addAddress($to);

        // Content
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $body;

        $mail->send();
        return array('success' => true, 'message' => 'Email berhasil dikirim');
    } catch (Exception $e) {
        return array('success' => false, 'message' => "Email gagal dikirim: {$mail->ErrorInfo}");
    }
}

/**
 * Kirim Email Verifikasi
 */
function sendVerificationEmail($conn, $user_id, $email, $username)
{
    // Generate token
    $token = bin2hex(random_bytes(32));

    // Simpan token ke database
    $query = "UPDATE users SET verification_token = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "si", $token, $user_id);
    mysqli_stmt_execute($stmt);

    // Buat link verifikasi
    $verification_link = BASE_URL . "verify-email.php?token=" . $token;

    // Template email
    $subject = "Verifikasi Email - Perpustakaan Online";
    $body = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #4CAF50; color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; background: #f9f9f9; }
            .button { display: inline-block; padding: 12px 30px; background: #4CAF50; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Selamat Datang di Perpustakaan Online</h2>
            </div>
            <div class='content'>
                <p>Halo <strong>{$username}</strong>,</p>
                <p>Terima kasih telah mendaftar di Perpustakaan Online. Untuk mengaktifkan akun Anda, silakan klik tombol verifikasi di bawah ini:</p>
                <p style='text-align: center;'>
                    <a href='{$verification_link}' class='button'>Verifikasi Email</a>
                </p>
                <p>Atau salin link berikut ke browser Anda:</p>
                <p style='word-break: break-all; color: #666;'>{$verification_link}</p>
                <p>Link verifikasi ini berlaku selama 24 jam.</p>
                <p>Jika Anda tidak mendaftar di situs kami, abaikan email ini.</p>
            </div>
            <div class='footer'>
                <p>&copy; 2024 Perpustakaan Online. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>
    ";

    return sendEmail($email, $subject, $body);
}

/**
 * Kirim Email Reset Password
 */
function sendResetPasswordEmail($conn, $email)
{
    // Cek apakah email terdaftar
    $query = "SELECT id, username FROM users WHERE email = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($result) == 0) {
        return array('success' => false, 'message' => 'Email tidak terdaftar');
    }

    $user = mysqli_fetch_assoc($result);

    // Generate token
    $token = bin2hex(random_bytes(32));
    $expire = date('Y-m-d H:i:s', strtotime('+1 hour'));

    // Simpan token ke database
    $query = "UPDATE users SET reset_token = ?, reset_token_expire = ? WHERE id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ssi", $token, $expire, $user['id']);
    mysqli_stmt_execute($stmt);

    // Buat link reset
    $reset_link = BASE_URL . "reset-password.php?token=" . $token;

    // Template email
    $subject = "Reset Password - Perpustakaan Online";
    $body = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; line-height: 1.6; }
            .container { max-width: 600px; margin: 0 auto; padding: 20px; }
            .header { background: #f44336; color: white; padding: 20px; text-align: center; }
            .content { padding: 20px; background: #f9f9f9; }
            .button { display: inline-block; padding: 12px 30px; background: #f44336; color: white; text-decoration: none; border-radius: 5px; margin: 20px 0; }
            .footer { text-align: center; padding: 20px; color: #666; font-size: 12px; }
        </style>
    </head>
    <body>
        <div class='container'>
            <div class='header'>
                <h2>Reset Password</h2>
            </div>
            <div class='content'>
                <p>Halo <strong>{$user['username']}</strong>,</p>
                <p>Kami menerima permintaan untuk mereset password akun Anda. Klik tombol di bawah ini untuk mereset password:</p>
                <p style='text-align: center;'>
                    <a href='{$reset_link}' class='button'>Reset Password</a>
                </p>
                <p>Atau salin link berikut ke browser Anda:</p>
                <p style='word-break: break-all; color: #666;'>{$reset_link}</p>
                <p>Link ini berlaku selama 1 jam.</p>
                <p>Jika Anda tidak meminta reset password, abaikan email ini.</p>
            </div>
            <div class='footer'>
                <p>&copy; 2024 Perpustakaan Online. All rights reserved.</p>
            </div>
        </div>
    </body>
    </html>
    ";

    return sendEmail($email, $subject, $body);
}

/**
 * ========================================
 * FUNGSI UTILITAS LAINNYA
 * ========================================
 */

/**
 * Format tanggal Indonesia
 */
function formatTanggal($date)
{
    if (!$date) {
        return '-';
    }

    $bulan = array(
        1 => 'Januari',
        'Februari',
        'Maret',
        'April',
        'Mei',
        'Juni',
        'Juli',
        'Agustus',
        'September',
        'Oktober',
        'November',
        'Desember'
    );

    $timestamp = strtotime($date);
    if (!$timestamp) {
        return '-';
    }

    $tanggal = date('d', $timestamp);
    $bulan_num = date('n', $timestamp);
    $tahun = date('Y', $timestamp);

    return $tanggal . ' ' . $bulan[$bulan_num] . ' ' . $tahun;
}

/**
 * Generate excerpt dari text
 */
function excerpt($text, $limit = 150)
{
    if (!$text || strlen($text) <= $limit) {
        return $text;
    }

    $text = substr($text, 0, $limit);
    $text = substr($text, 0, strrpos($text, ' '));

    return $text . '...';
}

/**
 * Upload file image
 */
function uploadImage($file, $target_dir = 'uploads/')
{
    // Validasi file
    if (!isset($file['name']) || !isset($file['tmp_name'])) {
        return array('success' => false, 'message' => 'File tidak valid');
    }

    $allowed_types = array('jpg', 'jpeg', 'png', 'gif');
    $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($file_ext, $allowed_types)) {
        return array('success' => false, 'message' => 'Hanya file JPG, JPEG, PNG & GIF yang diperbolehkan');
    }

    // Check file size (max 5MB)
    if ($file['size'] > 5000000) {
        return array('success' => false, 'message' => 'Ukuran file terlalu besar (max 5MB)');
    }

    // Generate unique filename
    $new_filename = uniqid() . '_' . time() . '.' . $file_ext;
    $target_file = $target_dir . $new_filename;

    // Create directory if not exists
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    // Upload file
    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        return array('success' => true, 'filename' => $new_filename);
    } else {
        return array('success' => false, 'message' => 'Gagal mengupload file');
    }
}

/**
 * ========================================
 * FUNGSI UNTUK FAVORITES
 * ========================================
 */

/**
 * Cek apakah buku sudah difavoritkan oleh user
 */
function isFavorited($conn, $user_id, $book_id)
{
    if (!$user_id || !$book_id) {
        return false;
    }

    $query = "SELECT id FROM user_favorites WHERE user_id = ? AND book_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    
    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, "ii", $user_id, $book_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    return mysqli_num_rows($result) > 0;
}

/**
 * Tambah atau hapus favorite
 */
function toggleFavorite($conn, $user_id, $book_id)
{
    if (!$user_id || !$book_id) {
        return array('success' => false, 'message' => 'Data tidak valid');
    }

    // Cek apakah sudah difavorite
    if (isFavorited($conn, $user_id, $book_id)) {
        // Hapus dari favorite
        $query = "DELETE FROM user_favorites WHERE user_id = ? AND book_id = ?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ii", $user_id, $book_id);
        
        if (mysqli_stmt_execute($stmt)) {
            return array('success' => true, 'action' => 'removed', 'message' => 'Dihapus dari favorit');
        }
    } else {
        // Tambah ke favorite
        $query = "INSERT INTO user_favorites (user_id, book_id) VALUES (?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ii", $user_id, $book_id);
        
        if (mysqli_stmt_execute($stmt)) {
            return array('success' => true, 'action' => 'added', 'message' => 'Ditambahkan ke favorit');
        }
    }

    return array('success' => false, 'message' => 'Gagal memproses favorit');
}

/**
 * Get daftar buku favorit user
 */
function getUserFavoriteBooks($conn, $user_id)
{
    $books = array();

    if (!$user_id) {
        return $books;
    }

    $query = "SELECT b.*, c.name as category_name, f.created_at as favorited_at
              FROM user_favorites f
              JOIN books b ON f.book_id = b.id
              LEFT JOIN categories c ON b.category_id = c.id
              WHERE f.user_id = ?
              ORDER BY f.created_at DESC";
    $stmt = mysqli_prepare($conn, $query);

    if (!$stmt) {
        return $books;
    }

    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);

    if (!$result) {
        return $books;
    }

    while ($row = mysqli_fetch_assoc($result)) {
        $books[] = $row;
    }

    return $books;
}

/**
 * Get jumlah favorit untuk sebuah buku
 */
function getBookFavoriteCount($conn, $book_id)
{
    if (!$book_id) {
        return 0;
    }

    $query = "SELECT COUNT(*) as total FROM user_favorites WHERE book_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    
    if (!$stmt) {
        return 0;
    }

    mysqli_stmt_bind_param($stmt, "i", $book_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);

    return (int)$row['total'];
}


// Tambahkan fungsi-fungsi ini ke file functions.php

/**
 * Create notification untuk chapter baru
 */
/**
 * Create notification untuk chapter baru
 * FIXED: Menggunakan tabel book_purchases sesuai struktur database
 */
function createNewChapterNotification($book_id, $book_title, $chapter_number, $chapter_title) {
    global $conn;
    
    // Get all users who have PURCHASED this book (bukan subscription)
    $users_query = "SELECT DISTINCT user_id 
                    FROM book_purchases 
                    WHERE book_id = ? 
                    AND payment_status = 'success'";
    $stmt = mysqli_prepare($conn, $users_query);
    
    if (!$stmt) {
        error_log("Error preparing statement: " . mysqli_error($conn));
        return false;
    }
    
    mysqli_stmt_bind_param($stmt, "i", $book_id);
    mysqli_stmt_execute($stmt);
    $users_result = mysqli_stmt_get_result($stmt);
    
    if (!$users_result) {
        return false;
    }
    
    $title = "Chapter Baru Tersedia";
    $message = "Chapter {$chapter_number}: '{$chapter_title}' telah ditambahkan ke buku '{$book_title}'. Baca sekarang!";
    
    $insert_query = "INSERT INTO notifications (user_id, book_id, type, title, message) 
                     VALUES (?, ?, 'new_chapter', ?, ?)";
    $insert_stmt = mysqli_prepare($conn, $insert_query);
    
    if (!$insert_stmt) {
        return false;
    }
    
    $success_count = 0;
    while ($user = mysqli_fetch_assoc($users_result)) {
        $user_id = $user['user_id'];
        mysqli_stmt_bind_param($insert_stmt, "iiss", $user_id, $book_id, $title, $message);
        if (mysqli_stmt_execute($insert_stmt)) {
            $success_count++;
        }
    }
    
    mysqli_stmt_close($stmt);
    mysqli_stmt_close($insert_stmt);
    
    return $success_count > 0;
}

/**
 * Get notifikasi untuk user
 */
function getUserNotifications($user_id, $limit = 10, $unread_only = false) {
    global $conn;
    
    $where = "WHERE n.user_id = ?";
    if ($unread_only) {
        $where .= " AND n.is_read = 0";
    }
    
    $query = "SELECT n.*, b.title as book_title, b.cover_image 
              FROM notifications n 
              LEFT JOIN books b ON n.book_id = b.id 
              {$where}
              ORDER BY n.created_at DESC 
              LIMIT ?";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $user_id, $limit);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $notifications = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $notifications[] = $row;
    }
    
    return $notifications;
}

/**
 * Get jumlah notifikasi yang belum dibaca
 */
function getUnreadNotificationCount($user_id) {
    global $conn;
    
    $query = "SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND is_read = 0";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $row = mysqli_fetch_assoc($result);
    
    return (int)$row['count'];
}

/**
 * Tandai notifikasi sebagai sudah dibaca
 */
function markNotificationAsRead($notification_id, $user_id) {
    global $conn;
    
    $query = "UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $notification_id, $user_id);
    return mysqli_stmt_execute($stmt);
}

/**
 * Tandai semua notifikasi sebagai sudah dibaca
 */
function markAllNotificationsAsRead($user_id) {
    global $conn;
    
    $query = "UPDATE notifications SET is_read = 1 WHERE user_id = ? AND is_read = 0";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    return mysqli_stmt_execute($stmt);
}

/**
 * Hapus notifikasi lama (lebih dari 30 hari)
 */
function cleanOldNotifications() {
    global $conn;
    
    $query = "DELETE FROM notifications WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)";
    return mysqli_query($conn, $query);
}

/**
 * Get buku-buku baru yang belum dilihat user
 */
function getNewBooksForUser($user_id, $days = 7) {
    global $conn;
    
    $query = "SELECT b.*, c.name as category_name 
              FROM books b 
              LEFT JOIN categories c ON b.category_id = c.id
              LEFT JOIN user_book_views ubv ON ubv.book_id = b.id AND ubv.user_id = ?
              WHERE b.created_at >= DATE_SUB(NOW(), INTERVAL ? DAY)
              AND ubv.id IS NULL
              ORDER BY b.created_at DESC";
    
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $user_id, $days);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    
    $books = [];
    while ($row = mysqli_fetch_assoc($result)) {
        $books[] = $row;
    }
    
    return $books;
}

/**
 * Tandai buku sebagai sudah dilihat
 */
function markBookAsViewed($user_id, $book_id) {
    global $conn;
    
    $query = "INSERT IGNORE INTO user_book_views (user_id, book_id) VALUES (?, ?)";
    $stmt = mysqli_prepare($conn, $query);
    mysqli_stmt_bind_param($stmt, "ii", $user_id, $book_id);
    return mysqli_stmt_execute($stmt);
}

/**
 * Format waktu menjadi "X menit yang lalu", "X jam yang lalu", dll
 */
function timeAgo($timestamp) {
    $time = strtotime($timestamp);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'Baru saja';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' menit yang lalu';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' jam yang lalu';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' hari yang lalu';
    } elseif ($diff < 2592000) {
        $weeks = floor($diff / 604800);
        return $weeks . ' minggu yang lalu';
    } else {
        return date('d M Y', $time);
    }
}

/**
 * Create notification untuk buku baru
 * Fungsi ini membuat notifikasi ke semua user ketika ada buku baru ditambahkan
 */
function createNewBookNotification($book_id, $book_title, $author, $category_name) {
    global $conn;
    
    // Get all registered users (baik yang verified maupun tidak)
    $users_query = "SELECT id FROM users WHERE role = 'user'";
    $users_result = mysqli_query($conn, $users_query);
    
    if (!$users_result) {
        return false;
    }
    
    $title = "Buku Baru Tersedia";
    $message = "Buku baru '{$book_title}' oleh {$author} telah ditambahkan di kategori {$category_name}. Lihat sekarang!";
    
    $insert_query = "INSERT INTO notifications (user_id, book_id, type, title, message) VALUES (?, ?, 'new_book', ?, ?)";
    $insert_stmt = mysqli_prepare($conn, $insert_query);
    
    if (!$insert_stmt) {
        return false;
    }
    
    $success_count = 0;
    while ($user = mysqli_fetch_assoc($users_result)) {
        $user_id = $user['id'];
        mysqli_stmt_bind_param($insert_stmt, "iiss", $user_id, $book_id, $title, $message);
        if (mysqli_stmt_execute($insert_stmt)) {
            $success_count++;
        }
    }
    
    mysqli_stmt_close($insert_stmt);
    
    return $success_count > 0;
}
?>