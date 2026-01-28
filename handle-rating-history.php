<?php
require_once 'config.php';

header('Content-Type: application/json');

$user_id = getUserId();
if (!$user_id) {
    echo json_encode(['success' => false, 'message' => 'Silakan login terlebih dahulu']);
    exit;
}

// Get action from GET or POST
$action = $_GET['action'] ?? $_POST['action'] ?? '';

// ============================================
// SUBMIT RATING
// ============================================
if ($action === 'submit_rating' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $book_id = (int)$_POST['book_id'] ?? 0;
    $rating = (int)$_POST['rating'] ?? 0;
    $review = trim($_POST['review'] ?? '');

    if ($book_id <= 0 || $rating < 1 || $rating > 5) {
        echo json_encode(['success' => false, 'message' => 'Data tidak valid']);
        exit;
    }

    // Check if user has purchased or can access the book
    $access_check = "SELECT bp.id FROM book_purchases bp 
                     WHERE bp.user_id = $user_id AND bp.book_id = $book_id AND bp.payment_status = 'success'
                     UNION
                     SELECT b.id FROM books b WHERE b.id = $book_id AND b.is_free = 1";
    $access_result = mysqli_query($conn, $access_check);

    if (mysqli_num_rows($access_result) == 0) {
        echo json_encode(['success' => false, 'message' => 'Anda tidak memiliki akses ke buku ini']);
        exit;
    }

    // Escape review
    $review = mysqli_real_escape_string($conn, $review);

    // Insert atau update rating
    $check_rating = "SELECT id FROM book_ratings WHERE user_id = $user_id AND book_id = $book_id";
    $check_result = mysqli_query($conn, $check_rating);

    if (mysqli_num_rows($check_result) > 0) {
        // Update existing rating
        $update_query = "UPDATE book_ratings SET rating = $rating, review = '$review', updated_at = NOW()
                        WHERE user_id = $user_id AND book_id = $book_id";
        $success = mysqli_query($conn, $update_query);
    } else {
        // Insert new rating
        $insert_query = "INSERT INTO book_ratings (user_id, book_id, rating, review) 
                        VALUES ($user_id, $book_id, $rating, '$review')";
        $success = mysqli_query($conn, $insert_query);
    }

    if ($success) {
        // Update average rating di tabel books
        $avg_query = "SELECT AVG(rating) as avg_rating, COUNT(*) as count FROM book_ratings WHERE book_id = $book_id";
        $avg_result = mysqli_query($conn, $avg_query);
        $avg_data = mysqli_fetch_assoc($avg_result);

        $update_avg = "UPDATE books SET average_rating = " . $avg_data['avg_rating'] . ", rating_count = " . $avg_data['count'] . " WHERE id = $book_id";
        mysqli_query($conn, $update_avg);

        echo json_encode([
            'success' => true,
            'message' => 'Rating berhasil disimpan',
            'rating' => $rating,
            'average_rating' => round($avg_data['avg_rating'], 2),
            'rating_count' => $avg_data['count']
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Gagal menyimpan rating']);
    }
    exit;
}

// ============================================
// GET RATING
// ============================================
if ($action === 'get_rating') {
    $book_id = (int)$_GET['book_id'] ?? 0;

    if ($book_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Book ID tidak valid']);
        exit;
    }

    // Get user's rating
    $user_rating_query = "SELECT rating, review FROM book_ratings WHERE user_id = $user_id AND book_id = $book_id";
    $user_rating_result = mysqli_query($conn, $user_rating_query);
    $user_rating = mysqli_fetch_assoc($user_rating_result);

    // Get all ratings for this book
    $all_ratings_query = "SELECT br.*, u.username FROM book_ratings br
                         JOIN users u ON br.user_id = u.id
                         WHERE br.book_id = $book_id
                         ORDER BY br.created_at DESC";
    $all_ratings_result = mysqli_query($conn, $all_ratings_query);
    $all_ratings = [];

    while ($rating = mysqli_fetch_assoc($all_ratings_result)) {
        $all_ratings[] = [
            'user' => $rating['username'],
            'rating' => (int)$rating['rating'],
            'review' => $rating['review'],
            'created_at' => $rating['created_at']
        ];
    }

    echo json_encode([
        'success' => true,
        'user_rating' => $user_rating,
        'all_ratings' => $all_ratings
    ]);
    exit;
}

// ============================================
// TRACK READING
// ============================================
if ($action === 'track_reading' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $book_id = (int)$_POST['book_id'] ?? 0;
    $reading_time = (int)$_POST['reading_time'] ?? 0;

    if ($book_id <= 0) {
        echo json_encode(['success' => false, 'message' => 'Book ID tidak valid']);
        exit;
    }

    // Check if reading history exists
    $check_history = "SELECT id, reading_count, reading_time_minutes FROM reading_history 
                     WHERE user_id = $user_id AND book_id = $book_id";
    $check_result = mysqli_query($conn, $check_history);

    if (mysqli_num_rows($check_result) > 0) {
        $history = mysqli_fetch_assoc($check_result);
        $new_count = $history['reading_count'] + 1;
        $new_time = $history['reading_time_minutes'] + $reading_time;

        $update_query = "UPDATE reading_history 
                        SET reading_count = $new_count, 
                            reading_time_minutes = $new_time,
                            last_read_at = NOW()
                        WHERE user_id = $user_id AND book_id = $book_id";
        mysqli_query($conn, $update_query);
    } else {
        $insert_query = "INSERT INTO reading_history (user_id, book_id, reading_count, reading_time_minutes)
                        VALUES ($user_id, $book_id, 1, $reading_time)";
        mysqli_query($conn, $insert_query);
    }

    echo json_encode(['success' => true, 'message' => 'Riwayat baca berhasil disimpan']);
    exit;
}

// ============================================
// GET READING HISTORY
// ============================================
if ($action === 'get_history') {
    $sort = $_GET['sort'] ?? 'recent'; // recent, most_read, most_time
    $limit = (int)($_GET['limit'] ?? 20);

    $order_by = 'rh.last_read_at DESC';
    if ($sort === 'most_read') {
        $order_by = 'rh.reading_count DESC';
    } elseif ($sort === 'most_time') {
        $order_by = 'rh.reading_time_minutes DESC';
    }

    $query = "SELECT rh.*, b.id, b.title, b.author, b.cover_image, b.average_rating
              FROM reading_history rh
              JOIN books b ON rh.book_id = b.id
              WHERE rh.user_id = $user_id
              ORDER BY $order_by
              LIMIT $limit";

    $result = mysqli_query($conn, $query);
    $history = [];

    while ($row = mysqli_fetch_assoc($result)) {
        $history[] = [
            'id' => (int)$row['id'],
            'book_id' => (int)$row['book_id'],
            'title' => $row['title'],
            'author' => $row['author'],
            'cover_image' => $row['cover_image'],
            'first_read_at' => $row['first_read_at'],
            'last_read_at' => $row['last_read_at'],
            'reading_count' => (int)$row['reading_count'],
            'reading_time_minutes' => (int)$row['reading_time_minutes'],
            'average_rating' => (float)$row['average_rating']
        ];
    }

    echo json_encode(['success' => true, 'data' => $history]);
    exit;
}

echo json_encode(['success' => false, 'message' => 'Action tidak ditemukan']);
?>
