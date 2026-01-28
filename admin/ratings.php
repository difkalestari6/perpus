<?php
session_start();
require_once '../config.php';
require_once '../functions.php';

if (!isAdmin()) {
    redirect('../login.php');
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_rating') {
    $rating_id = (int)$_POST['rating_id'] ?? 0;
    
    if ($rating_id > 0) {
        // Get rating to update book average
        $rating_query = "SELECT book_id FROM book_ratings WHERE id = $rating_id";
        $rating_result = mysqli_query($conn, $rating_query);
        $rating_data = mysqli_fetch_assoc($rating_result);
        
        if ($rating_data) {
            $book_id = $rating_data['book_id'];
            
            // Delete rating
            $delete_query = "DELETE FROM book_ratings WHERE id = $rating_id";
            mysqli_query($conn, $delete_query);
            
            // Recalculate average rating
            $avg_query = "SELECT AVG(rating) as avg_rating, COUNT(*) as count FROM book_ratings WHERE book_id = $book_id";
            $avg_result = mysqli_query($conn, $avg_query);
            $avg_data = mysqli_fetch_assoc($avg_result);
            
            $new_avg = $avg_data['avg_rating'] ?? 0;
            $new_count = $avg_data['count'] ?? 0;
            
            $update_query = "UPDATE books SET average_rating = $new_avg, rating_count = $new_count WHERE id = $book_id";
            mysqli_query($conn, $update_query);
            
            $_SESSION['success'] = 'Rating berhasil dihapus!';
        }
    }
    
    redirect('ratings.php');
}

// Get all ratings with book info and user info
$sort = $_GET['sort'] ?? 'latest';
$search = $_GET['search'] ?? '';

$where = "1=1";
if (!empty($search)) {
    $search_escaped = mysqli_real_escape_string($conn, $search);
    $where = "(b.title LIKE '%$search_escaped%' OR u.username LIKE '%$search_escaped%' OR br.review LIKE '%$search_escaped%')";
}

$order = "br.created_at DESC";
if ($sort === 'highest') {
    $order = "br.rating DESC, br.created_at DESC";
} elseif ($sort === 'lowest') {
    $order = "br.rating ASC, br.created_at DESC";
} elseif ($sort === 'oldest') {
    $order = "br.created_at ASC";
}

$query = "SELECT br.*, b.title as book_title, b.cover_image, u.username, u.email
          FROM book_ratings br
          JOIN books b ON br.book_id = b.id
          JOIN users u ON br.user_id = u.id
          WHERE $where
          ORDER BY $order
          LIMIT 1000";

$result = mysqli_query($conn, $query);
$ratings = [];
while ($row = mysqli_fetch_assoc($result)) {
    $ratings[] = $row;
}

// Get statistics
$stats_query = "SELECT 
                COUNT(*) as total_ratings,
                AVG(rating) as avg_rating,
                COUNT(CASE WHEN rating = 5 THEN 1 END) as five_stars,
                COUNT(CASE WHEN rating = 4 THEN 1 END) as four_stars,
                COUNT(CASE WHEN rating = 3 THEN 1 END) as three_stars,
                COUNT(CASE WHEN rating = 2 THEN 1 END) as two_stars,
                COUNT(CASE WHEN rating = 1 THEN 1 END) as one_stars,
                COUNT(CASE WHEN review IS NOT NULL AND review != '' THEN 1 END) as with_review
                FROM book_ratings";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manajemen Rating & Komentar - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        .fade-in {
            animation: fadeIn 0.5s ease-in;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }
    </style>
</head>
<body class="bg-gray-100">
    <div class="min-h-screen flex">
        <!-- Sidebar -->
        <div class="w-64 bg-gradient-to-b from-indigo-600 to-indigo-800 text-white p-6 fixed h-screen overflow-y-auto">
            <div class="mb-8">
                <h1 class="text-3xl font-bold">📚 Admin</h1>
                <p class="text-indigo-200 text-sm mt-1">Perpustakaan Online</p>
            </div>

            <nav class="space-y-2">
                <a href="dashboard.php" class="block px-4 py-3 rounded-lg hover:bg-indigo-700 transition font-medium">
                    📊 Dashboard
                </a>
                <a href="books.php" class="block px-4 py-3 rounded-lg hover:bg-indigo-700 transition font-medium">
                    📖 Kelola Buku
                </a>
                <a href="categories.php" class="block px-4 py-3 rounded-lg hover:bg-indigo-700 transition font-medium">
                    📂 Kategori
                </a>
                <a href="users.php" class="block px-4 py-3 rounded-lg hover:bg-indigo-700 transition font-medium">
                    👥 User
                </a>
                <a href="transactions.php" class="block px-4 py-3 rounded-lg hover:bg-indigo-700 transition font-medium">
                    💳 Transaksi
                </a>
                <a href="ratings.php" class="block px-4 py-3 rounded-lg bg-indigo-700 font-bold">
                    ⭐ Rating & Komentar
                </a>
                <a href="admin-download-monitor.php" class="block px-4 py-3 rounded-lg hover:bg-indigo-700 transition font-medium">
                    📥 Download Monitor
                </a>
                <hr class="my-4 border-indigo-500">
                <a href="change-password.php" class="block px-4 py-3 rounded-lg hover:bg-indigo-700 transition font-medium">
                    🔐 Ganti Password
                </a>
                <a href="../logout.php" class="block px-4 py-3 rounded-lg hover:bg-red-700 transition font-medium">
                    🚪 Logout
                </a>
            </nav>
        </div>

        <!-- Main Content -->
        <div class="flex-1 ml-64">
            <div class="p-8">
                <!-- Header -->
                <div class="mb-8">
                    <h2 class="text-4xl font-bold text-gray-800 mb-2">⭐ Rating & Komentar Buku</h2>
                    <p class="text-gray-600">Kelola semua rating dan ulasan dari pengguna</p>
                </div>

                <!-- Success Message -->
                <?php if (isset($_SESSION['success'])): ?>
                    <div class="fade-in bg-green-50 border-l-4 border-green-500 p-4 mb-6">
                        <p class="text-green-700 font-semibold">✅ <?php echo $_SESSION['success']; unset($_SESSION['success']); ?></p>
                    </div>
                <?php endif; ?>

                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-8">
                    <div class="bg-white rounded-lg shadow p-6">
                        <p class="text-gray-600 text-sm font-semibold">Total Rating</p>
                        <p class="text-3xl font-bold text-indigo-600 mt-2"><?php echo $stats['total_ratings']; ?></p>
                    </div>
                    <div class="bg-white rounded-lg shadow p-6">
                        <p class="text-gray-600 text-sm font-semibold">Rata-rata Rating</p>
                        <p class="text-3xl font-bold text-amber-500 mt-2"><?php echo number_format($stats['avg_rating'], 1); ?>/5</p>
                    </div>
                    <div class="bg-white rounded-lg shadow p-6">
                        <p class="text-gray-600 text-sm font-semibold">⭐⭐⭐⭐⭐ (5 Bintang)</p>
                        <p class="text-3xl font-bold text-green-600 mt-2"><?php echo $stats['five_stars']; ?></p>
                    </div>
                    <div class="bg-white rounded-lg shadow p-6">
                        <p class="text-gray-600 text-sm font-semibold">Dengan Komentar</p>
                        <p class="text-3xl font-bold text-blue-600 mt-2"><?php echo $stats['with_review']; ?></p>
                    </div>
                </div>

                <!-- Rating Distribution -->
                <div class="bg-white rounded-lg shadow p-6 mb-8">
                    <h3 class="text-xl font-bold text-gray-800 mb-4">Distribusi Rating</h3>
                    <div class="space-y-3">
                        <?php 
                        $star_counts = [
                            5 => $stats['five_stars'],
                            4 => $stats['four_stars'],
                            3 => $stats['three_stars'],
                            2 => $stats['two_stars'],
                            1 => $stats['one_stars']
                        ];
                        $max_count = max($star_counts);
                        
                        foreach ($star_counts as $star => $count):
                            $percentage = $max_count > 0 ? ($count / $max_count) * 100 : 0;
                        ?>
                            <div class="flex items-center gap-4">
                                <span class="text-sm font-semibold text-gray-600 w-12"><?php echo str_repeat('⭐', $star); ?></span>
                                <div class="flex-1 bg-gray-200 rounded-full h-3 overflow-hidden">
                                    <div class="bg-amber-400 h-full transition-all" style="width: <?php echo $percentage; ?>%"></div>
                                </div>
                                <span class="text-sm font-semibold text-gray-600 w-12"><?php echo $count; ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Search & Filter -->
                <div class="bg-white rounded-lg shadow p-6 mb-8">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <form method="GET" class="flex gap-2">
                            <input type="text" name="search" placeholder="Cari judul, username, atau komentar..." 
                                   value="<?php echo htmlspecialchars($search); ?>"
                                   class="flex-1 px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none">
                            <button type="submit" class="px-6 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 font-semibold">
                                🔍 Cari
                            </button>
                        </form>
                        
                        <select name="sort" onchange="window.location.href='ratings.php?sort='+this.value<?php echo !empty($search) ? "++'&search='.encodeURIComponent('$search')" : ""; ?>"
                                class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-indigo-500 outline-none">
                            <option value="latest" <?php echo $sort === 'latest' ? 'selected' : ''; ?>>Terbaru</option>
                            <option value="oldest" <?php echo $sort === 'oldest' ? 'selected' : ''; ?>>Terlama</option>
                            <option value="highest" <?php echo $sort === 'highest' ? 'selected' : ''; ?>>Rating Tertinggi</option>
                            <option value="lowest" <?php echo $sort === 'lowest' ? 'selected' : ''; ?>>Rating Terendah</option>
                        </select>

                        <a href="ratings.php" class="px-4 py-2 bg-gray-300 text-gray-700 rounded-lg hover:bg-gray-400 font-semibold text-center">
                            🔄 Reset
                        </a>
                    </div>
                </div>

                <!-- Ratings Table -->
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead class="bg-gray-50 border-b">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-700">BUKU</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-700">USER</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-700">RATING</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-700">KOMENTAR</th>
                                    <th class="px-6 py-3 text-left text-xs font-semibold text-gray-700">TANGGAL</th>
                                    <th class="px-6 py-3 text-center text-xs font-semibold text-gray-700">AKSI</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                <?php if (empty($ratings)): ?>
                                    <tr>
                                        <td colspan="6" class="px-6 py-8 text-center text-gray-500">
                                            Tidak ada rating ditemukan
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($ratings as $rating): ?>
                                        <tr class="hover:bg-gray-50 transition">
                                            <td class="px-6 py-4">
                                                <div class="flex items-center gap-3">
                                                    <div class="w-10 h-10 bg-gray-200 rounded flex items-center justify-center flex-shrink-0">
                                                        <?php if ($rating['cover_image'] && file_exists("../uploads/covers/" . $rating['cover_image'])): ?>
                                                            <img src="../uploads/covers/<?php echo htmlspecialchars($rating['cover_image']); ?>" alt="" class="w-10 h-10 object-cover rounded">
                                                        <?php else: ?>
                                                            <span class="text-xl">📖</span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="min-w-0">
                                                        <p class="font-semibold text-gray-800 truncate"><?php echo htmlspecialchars($rating['book_title']); ?></p>
                                                        <p class="text-xs text-gray-500">ID: <?php echo $rating['book_id']; ?></p>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="min-w-0">
                                                    <p class="font-semibold text-gray-800"><?php echo htmlspecialchars($rating['username']); ?></p>
                                                    <p class="text-xs text-gray-500 truncate"><?php echo htmlspecialchars($rating['email']); ?></p>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="flex items-center gap-2">
                                                    <span class="text-xl"><?php echo str_repeat('⭐', $rating['rating']); ?></span>
                                                    <span class="text-sm font-bold text-amber-600"><?php echo $rating['rating']; ?>/5</span>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4">
                                                <div class="max-w-xs">
                                                    <?php if ($rating['review']): ?>
                                                        <p class="text-sm text-gray-700 line-clamp-2"><?php echo htmlspecialchars($rating['review']); ?></p>
                                                    <?php else: ?>
                                                        <p class="text-xs text-gray-400 italic">Tidak ada komentar</p>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 text-sm text-gray-600">
                                                <?php echo date('d M Y H:i', strtotime($rating['created_at'])); ?>
                                            </td>
                                            <td class="px-6 py-4 text-center">
                                                <button onclick="deleteRating(<?php echo $rating['id']; ?>, '<?php echo addslashes(htmlspecialchars($rating['book_title'])); ?>')"
                                                        class="text-red-600 hover:text-red-800 font-semibold text-sm px-3 py-1 hover:bg-red-50 rounded transition">
                                                    🗑️ Hapus
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Info -->
                <div class="mt-8 bg-blue-50 border-l-4 border-blue-500 p-4 rounded">
                    <p class="text-blue-700 text-sm">
                        <strong>💡 Informasi:</strong> Ketika Anda menghapus rating, rata-rata rating buku akan diperbarui secara otomatis.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div id="deleteModal" class="fixed inset-0 bg-black/50 hidden flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-lg max-w-sm w-full p-6">
            <h3 class="text-xl font-bold text-gray-800 mb-4">Hapus Rating?</h3>
            <p id="deleteMessage" class="text-gray-600 mb-6"></p>
            <div class="flex gap-3">
                <button onclick="closeDeleteModal()" class="flex-1 px-4 py-2 border border-gray-300 text-gray-700 rounded-lg font-semibold hover:bg-gray-50">
                    Batal
                </button>
                <button onclick="confirmDelete()" class="flex-1 px-4 py-2 bg-red-600 text-white rounded-lg font-semibold hover:bg-red-700">
                    Hapus
                </button>
            </div>
        </div>
    </div>

    <script>
        let deleteRatingId = null;

        function deleteRating(id, bookTitle) {
            deleteRatingId = id;
            document.getElementById('deleteMessage').textContent = `Apakah Anda yakin ingin menghapus rating untuk buku "${bookTitle}"?`;
            document.getElementById('deleteModal').classList.remove('hidden');
        }

        function closeDeleteModal() {
            document.getElementById('deleteModal').classList.add('hidden');
            deleteRatingId = null;
        }

        function confirmDelete() {
            if (deleteRatingId) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_rating">
                    <input type="hidden" name="rating_id" value="${deleteRatingId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Close modal on Escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                closeDeleteModal();
            }
        });
    </script>
</body>
</html>
