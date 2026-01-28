<?php
/**
 * VERIFICATION SCRIPT - Rating & Riwayat Baca
 * 
 * File ini untuk mengecek apakah semua setup sudah benar
 * Jalankan di browser: http://localhost/perpus/verify-setup.php
 */

require_once 'config.php';

echo "<!DOCTYPE html>";
echo "<html lang='id'>";
echo "<head>";
echo "<meta charset='UTF-8'>";
echo "<meta name='viewport' content='width=device-width, initial-scale=1.0'>";
echo "<title>Verifikasi Setup - Rating & Riwayat Baca</title>";
echo "<script src='https://cdn.tailwindcss.com'></script>";
echo "</head>";
echo "<body class='bg-gray-100 p-8'>";

echo "<div class='max-w-2xl mx-auto'>";
echo "<h1 class='text-3xl font-bold text-gray-900 mb-8'>✅ VERIFICATION - Rating & Riwayat Baca</h1>";

$errors = [];
$warnings = [];
$success = [];

// ========================================
// 1. CHECK DATABASE TABLES
// ========================================
echo "<div class='bg-white rounded-lg shadow p-6 mb-6'>";
echo "<h2 class='text-xl font-bold mb-4'>1️⃣ Cek Database Tables</h2>";

// Check book_ratings
$check_ratings = "SHOW TABLES LIKE 'book_ratings'";
$result = mysqli_query($conn, $check_ratings);
if (mysqli_num_rows($result) > 0) {
    echo "<p class='text-green-600 font-semibold mb-2'>✅ Tabel `book_ratings` ada</p>";
    $success[] = "book_ratings";
} else {
    echo "<p class='text-red-600 font-semibold mb-2'>❌ Tabel `book_ratings` TIDAK ada</p>";
    $errors[] = "Jalankan database-updates.sql";
}

// Check reading_history
$check_history = "SHOW TABLES LIKE 'reading_history'";
$result = mysqli_query($conn, $check_history);
if (mysqli_num_rows($result) > 0) {
    echo "<p class='text-green-600 font-semibold mb-2'>✅ Tabel `reading_history` ada</p>";
    $success[] = "reading_history";
} else {
    echo "<p class='text-red-600 font-semibold mb-2'>❌ Tabel `reading_history` TIDAK ada</p>";
    $errors[] = "Jalankan database-updates.sql";
}

echo "</div>";

// ========================================
// 2. CHECK BOOK TABLE COLUMNS
// ========================================
echo "<div class='bg-white rounded-lg shadow p-6 mb-6'>";
echo "<h2 class='text-xl font-bold mb-4'>2️⃣ Cek Kolom Tabel `books`</h2>";

$check_avg_rating = "SHOW COLUMNS FROM books WHERE Field = 'average_rating'";
$result = mysqli_query($conn, $check_avg_rating);
if (mysqli_num_rows($result) > 0) {
    echo "<p class='text-green-600 font-semibold mb-2'>✅ Kolom `average_rating` ada</p>";
    $success[] = "average_rating";
} else {
    echo "<p class='text-red-600 font-semibold mb-2'>❌ Kolom `average_rating` TIDAK ada</p>";
    $errors[] = "Jalankan: ALTER TABLE books ADD COLUMN average_rating decimal(3,2) DEFAULT 0.00;";
}

$check_rating_count = "SHOW COLUMNS FROM books WHERE Field = 'rating_count'";
$result = mysqli_query($conn, $check_rating_count);
if (mysqli_num_rows($result) > 0) {
    echo "<p class='text-green-600 font-semibold mb-2'>✅ Kolom `rating_count` ada</p>";
    $success[] = "rating_count";
} else {
    echo "<p class='text-red-600 font-semibold mb-2'>❌ Kolom `rating_count` TIDAK ada</p>";
    $errors[] = "Jalankan: ALTER TABLE books ADD COLUMN rating_count int DEFAULT 0;";
}

echo "</div>";

// ========================================
// 3. CHECK FILES
// ========================================
echo "<div class='bg-white rounded-lg shadow p-6 mb-6'>";
echo "<h2 class='text-xl font-bold mb-4'>3️⃣ Cek File-File</h2>";

$files = [
    'handle-rating-history.php' => '/perpus/handle-rating-history.php',
    'reading-history.php' => '/perpus/reading-history.php',
    'rating-tracker.js' => '/perpus/assets/rating-tracker.js'
];

foreach ($files as $name => $path) {
    $full_path = $_SERVER['DOCUMENT_ROOT'] . $path;
    if (file_exists($full_path)) {
        echo "<p class='text-green-600 font-semibold mb-2'>✅ $name ada</p>";
        $success[] = $name;
    } else {
        echo "<p class='text-red-600 font-semibold mb-2'>❌ $name TIDAK ada di $path</p>";
        $errors[] = "Copy $name ke folder yang benar";
    }
}

echo "</div>";

// ========================================
// 4. CHECK API
// ========================================
echo "<div class='bg-white rounded-lg shadow p-6 mb-6'>";
echo "<h2 class='text-xl font-bold mb-4'>4️⃣ Cek API Endpoint</h2>";

// Try access handle-rating-history.php
$url = 'http://localhost/perpus/handle-rating-history.php';
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
curl_setopt($ch, CURLOPT_TIMEOUT, 5);
curl_setopt($ch, CURLOPT_COOKIE, 'PHPSESSID=' . session_id());
$response = curl_exec($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($http_code == 200) {
    echo "<p class='text-green-600 font-semibold mb-2'>✅ API endpoint accessible (HTTP 200)</p>";
    $success[] = "API";
    
    // Try decode response
    $data = json_decode($response, true);
    if ($data && isset($data['success']) === false) {
        echo "<p class='text-blue-600 text-sm'>ℹ️ Response: " . htmlspecialchars(substr($response, 0, 100)) . "</p>";
    }
} else {
    echo "<p class='text-red-600 font-semibold mb-2'>❌ API endpoint error (HTTP $http_code)</p>";
    $errors[] = "Check handle-rating-history.php";
}

echo "</div>";

// ========================================
// 5. CHECK DATA
// ========================================
echo "<div class='bg-white rounded-lg shadow p-6 mb-6'>";
echo "<h2 class='text-xl font-bold mb-4'>5️⃣ Cek Data dalam Database</h2>";

$count_ratings = mysqli_query($conn, "SELECT COUNT(*) as count FROM book_ratings");
$ratings_data = mysqli_fetch_assoc($count_ratings);
echo "<p class='text-gray-600 mb-2'>📊 Total rating di database: <strong>" . $ratings_data['count'] . "</strong></p>";

$count_history = mysqli_query($conn, "SELECT COUNT(*) as count FROM reading_history");
$history_data = mysqli_fetch_assoc($count_history);
echo "<p class='text-gray-600 mb-2'>📊 Total riwayat baca di database: <strong>" . $history_data['count'] . "</strong></p>";

if ($ratings_data['count'] == 0 && $history_data['count'] == 0) {
    echo "<p class='text-blue-600 text-sm mb-2'>ℹ️ Database kosong (normal untuk setup baru)</p>";
    $warnings[] = "Coba berikan rating & baca buku untuk generate data";
} else {
    echo "<p class='text-green-600 text-sm mb-2'>✅ Ada data di database</p>";
    $success[] = "Data exists";
}

echo "</div>";

// ========================================
// SUMMARY
// ========================================
echo "<div class='bg-white rounded-lg shadow p-6'>";
echo "<h2 class='text-xl font-bold mb-4'>📋 Summary</h2>";

$total = count($success) + count($errors);
$percent = $total > 0 ? ($success > 0 ? intval((count($success) / $total) * 100) : 0) : 0;

echo "<div class='mb-4'>";
echo "<div class='bg-gray-200 rounded-full h-4 overflow-hidden'>";
echo "<div class='bg-green-500 h-full transition-all' style='width: " . $percent . "%'></div>";
echo "</div>";
echo "<p class='text-sm text-gray-600 mt-2'>$percent% Complete</p>";
echo "</div>";

if (empty($errors)) {
    echo "<div class='bg-green-50 border border-green-200 rounded-lg p-4 mb-4'>";
    echo "<h3 class='text-green-800 font-bold mb-2'>✅ SETUP BERHASIL!</h3>";
    echo "<p class='text-green-700'>Semua checks passed. Sistem sudah siap digunakan!</p>";
    echo "</div>";
} else {
    echo "<div class='bg-red-50 border border-red-200 rounded-lg p-4 mb-4'>";
    echo "<h3 class='text-red-800 font-bold mb-2'>❌ Ada Masalah</h3>";
    echo "<ul class='text-red-700'>";
    foreach ($errors as $error) {
        echo "<li>• $error</li>";
    }
    echo "</ul>";
    echo "</div>";
}

if (!empty($warnings)) {
    echo "<div class='bg-yellow-50 border border-yellow-200 rounded-lg p-4'>";
    echo "<h3 class='text-yellow-800 font-bold mb-2'>⚠️ Warnings</h3>";
    echo "<ul class='text-yellow-700'>";
    foreach ($warnings as $warning) {
        echo "<li>• $warning</li>";
    }
    echo "</ul>";
    echo "</div>";
}

echo "</div>";

echo "<div class='mt-8 text-center'>";
echo "<a href='index.php' class='inline-block px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700'>← Kembali ke Homepage</a>";
echo "</div>";

echo "</div>";
echo "</body>";
echo "</html>";
?>
