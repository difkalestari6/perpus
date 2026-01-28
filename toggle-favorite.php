<?php
session_start();
require_once 'config.php';
require_once 'functions.php';

header('Content-Type: application/json');

// Cek apakah user sudah login
if (!isLoggedIn()) {
    echo json_encode([
        'success' => false,
        'message' => 'Anda harus login terlebih dahulu'
    ]);
    exit;
}

// Validasi method
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Method tidak valid'
    ]);
    exit;
}

// Ambil data
$book_id = isset($_POST['book_id']) ? (int)$_POST['book_id'] : 0;
$user_id = getUserId();

if ($book_id <= 0) {
    echo json_encode([
        'success' => false,
        'message' => 'ID buku tidak valid'
    ]);
    exit;
}

// Toggle favorite
$result = toggleFavorite($conn, $user_id, $book_id);

// Tambahkan info jumlah favorit
if ($result['success']) {
    $result['favorite_count'] = getBookFavoriteCount($conn, $book_id);
}

echo json_encode($result);