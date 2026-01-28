<?php
session_start();
require_once 'config.php';
require_once 'functions.php';

// Enable error logging for debugging
error_log("=== TRACK READING REQUEST RECEIVED ===");
error_log("Session Data: " . json_encode($_SESSION));
error_log("POST Data: " . json_encode($_POST));

// Set JSON header
header('Content-Type: application/json');

// Get user ID
$user_id = getUserId();
if (!$user_id) {
    error_log("❌ FAILED: No user_id in session");
    echo json_encode(['success' => false, 'message' => 'User not logged in']);
    exit;
}

error_log("✅ User ID found: $user_id");

// Get POST data
$book_id = isset($_POST['book_id']) ? (int)$_POST['book_id'] : 0;
$reading_time = isset($_POST['reading_time']) ? (int)$_POST['reading_time'] : 0;

// Log received data
error_log("📖 Book ID: $book_id, Reading Time: $reading_time minutes");

// Validate data
if ($book_id <= 0) {
    error_log("❌ Invalid book_id: $book_id");
    echo json_encode(['success' => false, 'message' => 'Invalid book ID']);
    exit;
}

if ($reading_time <= 0) {
    error_log("❌ Invalid reading_time: $reading_time");
    echo json_encode(['success' => false, 'message' => 'Invalid reading time']);
    exit;
}

// Check if book exists
$book_check = "SELECT id FROM books WHERE id = ?";
$stmt = mysqli_prepare($conn, $book_check);
mysqli_stmt_bind_param($stmt, "i", $book_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if (mysqli_num_rows($result) == 0) {
    error_log("❌ Book not found: $book_id");
    echo json_encode(['success' => false, 'message' => 'Book not found']);
    exit;
}

// Check if history record exists
$check_query = "SELECT id, reading_count, reading_time_minutes 
                FROM reading_history 
                WHERE user_id = ? AND book_id = ?";
$stmt = mysqli_prepare($conn, $check_query);

if (!$stmt) {
    error_log("❌ Failed to prepare check query: " . mysqli_error($conn));
    echo json_encode(['success' => false, 'message' => 'Database error']);
    exit;
}

mysqli_stmt_bind_param($stmt, "ii", $user_id, $book_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if ($row = mysqli_fetch_assoc($result)) {
    // Update existing history
    $new_count = $row['reading_count'] + 1;
    $new_time = $row['reading_time_minutes'] + $reading_time;
    $history_id = $row['id'];
    
    error_log("🔄 Updating existing history - New count: $new_count, New time: $new_time");
    
    $update_query = "UPDATE reading_history 
                     SET reading_count = ?, 
                         reading_time_minutes = ?,
                         last_read_at = NOW()
                     WHERE id = ?";
    $stmt = mysqli_prepare($conn, $update_query);
    
    if (!$stmt) {
        error_log("❌ Failed to prepare update query: " . mysqli_error($conn));
        echo json_encode(['success' => false, 'message' => 'Database error']);
        exit;
    }
    
    mysqli_stmt_bind_param($stmt, "iii", $new_count, $new_time, $history_id);
    
    if (mysqli_stmt_execute($stmt)) {
        error_log("✅ History updated successfully");
        echo json_encode([
            'success' => true, 
            'message' => 'Reading history updated',
            'data' => [
                'reading_count' => $new_count,
                'reading_time_minutes' => $new_time
            ]
        ]);
    } else {
        error_log("❌ Failed to execute update: " . mysqli_error($conn));
        echo json_encode(['success' => false, 'message' => 'Failed to update history']);
    }
} else {
    // Insert new history
    error_log("➕ Creating new history record");
    
    $insert_query = "INSERT INTO reading_history 
                     (user_id, book_id, reading_count, reading_time_minutes, first_read_at, last_read_at)
                     VALUES (?, ?, 1, ?, NOW(), NOW())";
    $stmt = mysqli_prepare($conn, $insert_query);
    
    if (!$stmt) {
        error_log("❌ Failed to prepare insert query: " . mysqli_error($conn));
        echo json_encode(['success' => false, 'message' => 'Database error']);
        exit;
    }
    
    mysqli_stmt_bind_param($stmt, "iii", $user_id, $book_id, $reading_time);
    
    if (mysqli_stmt_execute($stmt)) {
        error_log("✅ History created successfully");
        echo json_encode([
            'success' => true, 
            'message' => 'Reading history created',
            'data' => [
                'reading_count' => 1,
                'reading_time_minutes' => $reading_time
            ]
        ]);
    } else {
        error_log("❌ Failed to execute insert: " . mysqli_error($conn));
        echo json_encode(['success' => false, 'message' => 'Failed to create history']);
    }
}
?>