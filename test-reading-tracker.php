<?php
session_start();
require_once 'config.php';
require_once 'functions.php';

$user_id = getUserId();

if (!$user_id) {
    echo "<div style='padding: 20px; background: #fee; border: 1px solid #c00; border-radius: 5px;'>";
    echo "<h2>❌ User tidak login</h2>";
    echo "<p>Silakan <a href='login.php'>login</a> terlebih dahulu untuk mengetes reading tracker.</p>";
    echo "</div>";
    exit;
}

echo "<div style='padding: 20px; background: #efe; border: 1px solid #0c0; border-radius: 5px;'>";
echo "<h2>✅ User sudah login</h2>";
echo "<p><strong>User ID:</strong> $user_id</p>";
echo "<p><strong>Session Data:</strong> " . json_encode($_SESSION) . "</p>";
echo "</div>";

// Cek reading_history table
$check_table = "SHOW TABLES LIKE 'reading_history'";
$result = mysqli_query($conn, $check_table);
$table_exists = mysqli_num_rows($result) > 0;

echo "<div style='padding: 20px; margin-top: 20px; background: #eef; border: 1px solid #00c; border-radius: 5px;'>";
if ($table_exists) {
    echo "<h2>✅ Tabel reading_history ada</h2>";
    
    // Cek user's reading history
    $history_query = "SELECT * FROM reading_history WHERE user_id = ? ORDER BY last_read_at DESC LIMIT 10";
    $stmt = mysqli_prepare($conn, $history_query);
    mysqli_stmt_bind_param($stmt, "i", $user_id);
    mysqli_stmt_execute($stmt);
    $history_result = mysqli_stmt_get_result($stmt);
    $histories = mysqli_fetch_all($history_result, MYSQLI_ASSOC);
    
    if (count($histories) > 0) {
        echo "<p><strong>Riwayat baca Anda:</strong></p>";
        echo "<table border='1' cellpadding='10' style='width: 100%;'>";
        echo "<tr><th>Book ID</th><th>Read Count</th><th>Time (min)</th><th>Last Read</th></tr>";
        foreach ($histories as $h) {
            echo "<tr>";
            echo "<td>" . $h['book_id'] . "</td>";
            echo "<td>" . $h['reading_count'] . "</td>";
            echo "<td>" . $h['reading_time_minutes'] . "</td>";
            echo "<td>" . $h['last_read_at'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>⚠️ Belum ada riwayat baca. Baca buku terlebih dahulu!</p>";
    }
} else {
    echo "<h2>❌ Tabel reading_history TIDAK ada</h2>";
    echo "<p>Buat tabel dengan query SQL berikut:</p>";
    echo "<pre>";
    echo "CREATE TABLE reading_history (\n";
    echo "  id INT AUTO_INCREMENT PRIMARY KEY,\n";
    echo "  user_id INT NOT NULL,\n";
    echo "  book_id INT NOT NULL,\n";
    echo "  first_read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,\n";
    echo "  last_read_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,\n";
    echo "  reading_count INT DEFAULT 0,\n";
    echo "  reading_time_minutes INT DEFAULT 0,\n";
    echo "  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,\n";
    echo "  FOREIGN KEY (book_id) REFERENCES books(id) ON DELETE CASCADE\n";
    echo ");\n";
    echo "</pre>";
}
echo "</div>";

// Cek error log
echo "<div style='padding: 20px; margin-top: 20px; background: #ffd; border: 1px solid #cc0; border-radius: 5px;'>";
echo "<h2>📋 Debug Info</h2>";
echo "<p><strong>PHP Error Log:</strong></p>";
echo "<pre>";
if (ini_get('error_log')) {
    $log_file = ini_get('error_log');
    if (file_exists($log_file)) {
        $lines = file($log_file, FILE_IGNORE_NEW_LINES);
        $recent = array_slice($lines, -20);
        foreach ($recent as $line) {
            if (strpos($line, 'Track reading') !== false || strpos($line, 'reading_history') !== false) {
                echo htmlspecialchars($line) . "\n";
            }
        }
    }
}
echo "</pre>";
echo "</div>";

?>

<!DOCTYPE html>
<html>
<head>
    <title>Reading Tracker Test</title>
    <style>
        body { font-family: Arial; margin: 20px; }
        .test-section { margin: 20px 0; padding: 15px; border-radius: 5px; }
        button { padding: 10px 20px; background: #06f; color: white; border: none; border-radius: 5px; cursor: pointer; }
        button:hover { background: #04c; }
    </style>
</head>
<body>

<div style='padding: 20px; margin-top: 20px; background: #fff; border: 1px solid #ccc; border-radius: 5px;'>
    <h2>🧪 Manual Track Reading Test</h2>
    <p>Klik tombol di bawah untuk test manual tracking:</p>
    <button onclick="testTrackReading(1, 5)">Simulasi: Baca Buku 1 selama 5 menit</button>
    <button onclick="testTrackReading(2, 10)">Simulasi: Baca Buku 2 selama 10 menit</button>
    <p><small>Refresh halaman setelah testing untuk melihat hasilnya</small></p>
</div>

<script>
async function testTrackReading(bookId, minutes) {
    const formData = new FormData();
    formData.append('book_id', bookId);
    formData.append('reading_time', minutes);
    
    try {
        const response = await fetch('track-reading.php', {
            method: 'POST',
            body: formData
        });
        
        const data = await response.json();
        if (data.success) {
            alert('✅ Berhasil: ' + data.message);
        } else {
            alert('❌ Gagal: ' + data.message);
        }
    } catch (error) {
        alert('❌ Error: ' + error.message);
    }
}
</script>

</body>
</html>
