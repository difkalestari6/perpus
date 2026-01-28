<?php
require_once 'config.php';
require_once 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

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

// Cek akses buku
$user_id = getUserId();
$can_access = canReadBook($conn, $user_id, $book);

if (!$can_access) {
    die('Anda tidak memiliki akses untuk mendownload buku ini. <a href="book-detail.php?id=' . $book_id . '">Kembali</a>');
}

// Get user data untuk watermark
$user_query = "SELECT * FROM users WHERE id = ?";
$user_stmt = mysqli_prepare($conn, $user_query);
mysqli_stmt_bind_param($user_stmt, "i", $user_id);
mysqli_stmt_execute($user_stmt);
$user_result = mysqli_stmt_get_result($user_stmt);
$user = mysqli_fetch_assoc($user_result);

// ===== GENERATE PASSWORD ACAK =====
function generateRandomPassword($length = 10) {
    $characters = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $password = '';
    $charactersLength = strlen($characters);
    
    for ($i = 0; $i < $length; $i++) {
        $password .= $characters[rand(0, $charactersLength - 1)];
    }
    
    return $password;
}

// Generate password acak 10 karakter
$pdf_password = generateRandomPassword(10);

// ===== KIRIM EMAIL PASSWORD =====
function sendPasswordEmail($user_email, $user_name, $book_title, $password) {
    $mail = new PHPMailer(true);
    
    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com'; // Ganti dengan SMTP server Anda
        $mail->SMTPAuth   = true;
        $mail->Username   = 'skybooking04@gmail.com'; // Ganti dengan email Anda
        $mail->Password   = 'ursd jsju rtdc vjdb'; // Ganti dengan App Password Gmail
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = 587;

        // Recipients
        $mail->setFrom('noreply@perpustakaanonline.com', 'Perpustakaan Online');
        $mail->addAddress($user_email, $user_name);

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Password PDF Buku: ' . $book_title;
        
        $mail->Body = '
        <html>
        <head>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 30px; text-align: center; border-radius: 10px 10px 0 0; }
                .content { background: #f9f9f9; padding: 30px; border-radius: 0 0 10px 10px; }
                .password-box { background: white; border: 2px dashed #667eea; padding: 20px; margin: 20px 0; text-align: center; border-radius: 8px; }
                .password { font-size: 24px; font-weight: bold; color: #667eea; letter-spacing: 3px; font-family: "Courier New", monospace; }
                .warning { background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px; margin: 20px 0; }
                .footer { text-align: center; margin-top: 30px; color: #666; font-size: 12px; }
                .btn { display: inline-block; padding: 12px 30px; background: #667eea; color: white; text-decoration: none; border-radius: 5px; margin-top: 15px; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>🔐 Password PDF Anda</h1>
                </div>
                <div class="content">
                    <p>Halo <strong>' . htmlspecialchars($user_name) . '</strong>,</p>
                    
                    <p>Terima kasih telah mengunduh buku <strong>"' . htmlspecialchars($book_title) . '"</strong> dari Perpustakaan Online.</p>
                    
                    <p>Untuk membuka file PDF yang telah Anda download, gunakan password berikut:</p>
                    
                    <div class="password-box">
                        <div style="color: #666; margin-bottom: 10px;">Password PDF Anda:</div>
                        <div class="password">' . $password . '</div>
                    </div>
                    
                    <div class="warning">
                        <strong>⚠️ Penting:</strong>
                        <ul>
                            <li>Simpan password ini dengan aman</li>
                            <li>Jangan bagikan password kepada orang lain</li>
                            <li>PDF ini dilindungi dan terikat dengan akun Anda</li>
                            <li>Copy dan distribute konten adalah melanggar hukum</li>
                        </ul>
                    </div>
                    
                    <p>Jika Anda kehilangan password ini, silakan download ulang buku untuk mendapatkan password baru.</p>
                    
                    <p style="margin-top: 30px;">Selamat membaca! 📚</p>
                    
                    <div class="footer">
                        <p>Email ini dikirim otomatis, mohon tidak membalas.</p>
                        <p>&copy; ' . date('Y') . ' Perpustakaan Online. All rights reserved.</p>
                    </div>
                </div>
            </div>
        </body>
        </html>
        ';

        $mail->AltBody = "Halo $user_name,\n\nPassword PDF untuk buku \"$book_title\":\n\n$password\n\nSimpan password ini dengan aman.\n\nSelamat membaca!\n\nPerpustakaan Online";

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Email gagal dikirim: {$mail->ErrorInfo}");
        return false;
    }
}

// Kirim email password
$email_sent = sendPasswordEmail($user['email'], $user['full_name'], $book['title'], $pdf_password);

// Create new PDF document
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Set document information
$pdf->SetCreator('Perpustakaan Online');
$pdf->SetAuthor($book['author']);
$pdf->SetTitle($book['title']);
$pdf->SetSubject($book['title']);

// Set default header data
$pdf->SetHeaderData('', 0, $book['title'], 'by ' . $book['author']);

// Set header and footer fonts
$pdf->setHeaderFont(Array(PDF_FONT_NAME_MAIN, '', PDF_FONT_SIZE_MAIN));
$pdf->setFooterFont(Array(PDF_FONT_NAME_DATA, '', PDF_FONT_SIZE_DATA));

// Set default monospaced font
$pdf->SetDefaultMonospacedFont(PDF_FONT_MONOSPACED);

// Set margins
$pdf->SetMargins(PDF_MARGIN_LEFT, PDF_MARGIN_TOP, PDF_MARGIN_RIGHT);
$pdf->SetHeaderMargin(PDF_MARGIN_HEADER);
$pdf->SetFooterMargin(PDF_MARGIN_FOOTER);

// Set auto page breaks
$pdf->SetAutoPageBreak(TRUE, PDF_MARGIN_BOTTOM);

// Set image scale factor
$pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);

// ===== PROTEKSI PDF DENGAN PASSWORD ACAK =====

// Password owner yang lebih kuat
$owner_password = md5($user['email'] . $book_id . 'owner_' . date('Ymd') . time());

// Set password protection dengan password acak
$pdf->SetProtection(
    array(), // Permissions kosong = BLOKIR print, copy, modify
    $pdf_password,   // User password = password acak yang dikirim via email
    $owner_password, // Owner password
    0,               // Mode enkripsi
    null
);

// Set font
$pdf->SetFont('times', '', 12);

// Add a page
$pdf->AddPage();

// Title
$pdf->SetFont('times', 'B', 24);
$pdf->Cell(0, 15, $book['title'], 0, 1, 'C');

// Author
$pdf->SetFont('times', 'I', 14);
$pdf->Cell(0, 10, 'Oleh: ' . $book['author'], 0, 1, 'C');

// Add some space
$pdf->Ln(10);

// Content
$pdf->SetFont('times', '', 12);

// Convert line breaks to HTML
$content = nl2br(htmlspecialchars($book['content']));

// Write content
$pdf->writeHTML($content, true, false, true, false, '');

// ===== WATERMARK DI SETIAP HALAMAN =====
$total_pages = $pdf->getNumPages();

// Generate unique download ID
$download_id = strtoupper(substr(md5($user_id . $book_id . time()), 0, 10));

for ($i = 1; $i <= $total_pages; $i++) {
    $pdf->setPage($i);
    
    // Watermark transparan diagonal dengan info user
    $pdf->SetAlpha(0.15);
    $pdf->SetFont('helvetica', 'B', 35);
    $pdf->SetTextColor(120, 120, 120);
    
    // Watermark diagonal di tengah
    $watermark_text = strtoupper($user['full_name']) . ' - ' . $user['email'];
    $pdf->StartTransform();
    $pdf->Rotate(45, 105, 148);
    $pdf->Text(40, 148, $watermark_text, 0, false, true, 0, 0, 'C');
    $pdf->StopTransform();
    
    // Watermark di footer dengan ID unik
    $pdf->SetAlpha(0.5);
    $pdf->SetFont('helvetica', '', 7);
    $pdf->SetTextColor(80, 80, 80);
    $footer_text = 'Lisensi: ' . $user['email'] . ' | Download: ' . date('d/m/Y H:i') . ' | ID: ' . $download_id;
    $pdf->Text(15, 285, $footer_text, 0, false, true, 0, 0, 'L');
    
    // Watermark tambahan di pojok kanan atas
    $pdf->Text(140, 15, 'ID: ' . $download_id, 0, false, true, 0, 0, 'L');
    
    $pdf->SetAlpha(1);
}

// Generate filename dengan info user
$clean_title = preg_replace('/[^a-zA-Z0-9_-]/', '_', $book['title']);
$filename = $clean_title . '_' . $user_id . '_' . time() . '.pdf';

// Output PDF
$pdf->Output($filename, 'D'); // D = Download

// Log download dengan tracking detail dan password
$download_token = md5($user_id . $book_id . time());
$user_ip = $_SERVER['REMOTE_ADDR'];
$user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : 'Unknown';

// Simpan password ke database (OPSIONAL - untuk recovery)
$log_query = "INSERT INTO book_downloads (user_id, book_id, download_token, user_ip, user_agent, downloaded_at) 
              VALUES (?, ?, ?, ?, ?, NOW())";
$log_stmt = mysqli_prepare($conn, $log_query);

if ($log_stmt) {
    mysqli_stmt_bind_param($log_stmt, "iisss", $user_id, $book_id, $download_token, $user_ip, $user_agent);
    mysqli_stmt_execute($log_stmt);
    mysqli_stmt_close($log_stmt);
}

// Optional: Simpan password hash ke database untuk recovery
$password_hash = password_hash($pdf_password, PASSWORD_DEFAULT);
$update_query = "UPDATE book_downloads SET pdf_password_hash = ? WHERE download_token = ?";
$update_stmt = mysqli_prepare($conn, $update_query);
if ($update_stmt) {
    mysqli_stmt_bind_param($update_stmt, "ss", $password_hash, $download_token);
    mysqli_stmt_execute($update_stmt);
    mysqli_stmt_close($update_stmt);
}

exit();
?>