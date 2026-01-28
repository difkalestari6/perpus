<?php
require_once 'config.php';

// Check if user is logged in
$user_id = getUserId();
if (!$user_id) {
    header('Location: login.php');
    exit;
}

// Get sorting preference
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'recent';
$sort_options = ['recent' => 'Terbaru', 'most_read' => 'Paling Sering Dibaca', 'most_time' => 'Waktu Baca Terbanyak'];

// Query untuk mengambil riwayat baca dengan rating dinamis
$order_by = 'rh.last_read_at DESC';
if ($sort === 'most_read') {
    $order_by = 'rh.reading_count DESC';
} elseif ($sort === 'most_time') {
    $order_by = 'rh.reading_time_minutes DESC';
}

$query = "SELECT rh.*, 
          b.id, b.title, b.author, b.cover_image, b.category_id, 
          c.name as category_name,
          COALESCE(AVG(br.rating), 0) as average_rating
          FROM reading_history rh
          JOIN books b ON rh.book_id = b.id
          LEFT JOIN categories c ON b.category_id = c.id
          LEFT JOIN book_ratings br ON b.id = br.book_id
          WHERE rh.user_id = $user_id
          GROUP BY rh.id, b.id, b.title, b.author, b.cover_image, b.category_id, c.name,
                   rh.user_id, rh.book_id, rh.first_read_at, rh.last_read_at, 
                   rh.reading_count, rh.reading_time_minutes
          ORDER BY $order_by";

$result = mysqli_query($conn, $query);
$reading_history = [];
while ($row = mysqli_fetch_assoc($result)) {
    $reading_history[] = $row;
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Baca - Perpustakaan Online</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F8FAFC;
        }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .animate-fade-up {
            animation: fadeUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        .book-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 12px 24px rgba(0, 0, 0, 0.1);
        }

        .book-card {
            transition: all 0.3s ease;
        }
    </style>
</head>

<body class="text-slate-800">
    <?php require_once 'assets/navbar.php'; ?>

    <main class="container mx-auto px-4 py-12">
        <!-- Header -->
        <div class="mb-8 animate-fade-up">
            <div class="flex items-center gap-3 mb-2">
                <span class="text-4xl">📖</span>
                <h1 class="text-3xl md:text-4xl font-bold text-slate-900">Riwayat Baca</h1>
            </div>
            <p class="text-slate-600">Lihat buku-buku yang telah Anda baca dan statistik membaca Anda</p>
        </div>

        <!-- Filter & Sort -->
        <div class="bg-white rounded-xl shadow-sm border border-slate-100 p-6 mb-8 animate-fade-up" style="animation-delay: 0.1s;">
            <div class="flex flex-col md:flex-row items-center gap-4">
                <span class="text-slate-600 font-semibold">Urutkan berdasarkan:</span>
                <div class="flex gap-2 flex-wrap">
                    <?php foreach ($sort_options as $key => $label): ?>
                        <a href="reading-history.php?sort=<?php echo $key; ?>"
                           class="px-4 py-2 rounded-lg font-semibold transition-all <?php echo $sort === $key ? 'bg-indigo-600 text-white shadow-lg' : 'bg-slate-100 text-slate-700 hover:bg-slate-200'; ?>">
                            <?php echo $label; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Reading History -->
        <?php if (count($reading_history) > 0): ?>
            <div class="grid gap-6 animate-fade-up" style="animation-delay: 0.2s;">
                <?php foreach ($reading_history as $index => $history):
                    $reading_hours = floor($history['reading_time_minutes'] / 60);
                    $reading_mins = $history['reading_time_minutes'] % 60;
                    $time_str = $reading_hours > 0 ? "$reading_hours jam $reading_mins menit" : "$reading_mins menit";
                    $last_read = new DateTime($history['last_read_at']);
                    $now = new DateTime();
                    $diff = $now->diff($last_read);
                    
                    if ($diff->days == 0 && $diff->h == 0) {
                        $last_read_str = 'Hari ini';
                    } elseif ($diff->days == 0) {
                        $last_read_str = $diff->h . ' jam lalu';
                    } elseif ($diff->days == 1) {
                        $last_read_str = 'Kemarin';
                    } else {
                        $last_read_str = $diff->days . ' hari lalu';
                    }
                ?>
                    <div class="bg-white rounded-2xl shadow-sm hover:shadow-md border border-slate-100 overflow-hidden book-card flex flex-col md:flex-row">
                        <!-- Cover -->
                        <div class="md:w-48 flex-shrink-0">
                            <div class="relative w-full h-56 md:h-64 bg-slate-200 overflow-hidden">
                                <?php if ($history['cover_image'] && file_exists('uploads/covers/' . $history['cover_image'])): ?>
                                    <img src="uploads/covers/<?php echo htmlspecialchars($history['cover_image']); ?>"
                                         alt="<?php echo htmlspecialchars($history['title']); ?>"
                                         class="w-full h-full object-cover">
                                <?php else: ?>
                                    <div class="w-full h-full flex items-center justify-center bg-slate-300 text-slate-500">
                                        <span class="text-4xl">📚</span>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Content -->
                        <div class="flex-1 p-6 flex flex-col justify-between">
                            <div>
                                <div class="flex items-start justify-between gap-4 mb-3">
                                    <div>
                                        <span class="inline-block text-xs font-bold text-indigo-600 uppercase tracking-wide mb-2">
                                            <?php echo htmlspecialchars($history['category_name']); ?>
                                        </span>
                                        <h3 class="text-xl font-bold text-slate-900 mb-1">
                                            <?php echo htmlspecialchars($history['title']); ?>
                                        </h3>
                                        <p class="text-sm text-slate-600 mb-4">
                                            oleh <span class="font-semibold"><?php echo htmlspecialchars($history['author']); ?></span>
                                        </p>
                                    </div>
                                    <?php if ($history['average_rating'] > 0): ?>
                                        <div class="flex items-center gap-1 bg-amber-50 px-3 py-2 rounded-lg whitespace-nowrap">
                                            <span class="text-lg">⭐</span>
                                            <span class="font-bold text-amber-700"><?php echo number_format($history['average_rating'], 1); ?>/5</span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <!-- Statistics -->
                            <div class="grid grid-cols-3 gap-3 mb-4">
                                <div class="bg-blue-50 rounded-lg p-3 text-center">
                                    <div class="text-sm text-slate-600">Kali Dibaca</div>
                                    <div class="text-2xl font-bold text-blue-600"><?php echo $history['reading_count']; ?></div>
                                </div>
                                <div class="bg-green-50 rounded-lg p-3 text-center">
                                    <div class="text-sm text-slate-600">Waktu Baca</div>
                                    <div class="text-lg font-bold text-green-600"><?php echo $time_str; ?></div>
                                </div>
                                <div class="bg-purple-50 rounded-lg p-3 text-center">
                                    <div class="text-sm text-slate-600">Dibaca</div>
                                    <div class="text-lg font-bold text-purple-600"><?php echo $last_read_str; ?></div>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div class="flex gap-3 pt-4 border-t border-slate-200">
                                <a href="book-detail.php?id=<?php echo $history['id']; ?>"
                                   class="flex-1 bg-indigo-600 text-white font-bold rounded-lg py-2 text-center hover:bg-indigo-700 transition">
                                    Baca Lagi
                                </a>
                                <button onclick="openRatingModal(<?php echo $history['book_id']; ?>, '<?php echo htmlspecialchars($history['title']); ?>')"
                                        class="flex-1 bg-amber-100 text-amber-700 font-bold rounded-lg py-2 hover:bg-amber-200 transition">
                                    💬 Rating
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Statistics Summary -->
            <div class="mt-12 grid grid-cols-1 md:grid-cols-4 gap-4 animate-fade-up" style="animation-delay: 0.3s;">
                <?php
                $total_books = count($reading_history);
                $total_reads = array_sum(array_column($reading_history, 'reading_count'));
                $total_time = array_sum(array_column($reading_history, 'reading_time_minutes'));
                $avg_rating = 0;
                $rated_books = array_filter($reading_history, function($h) { return $h['average_rating'] > 0; });
                if (count($rated_books) > 0) {
                    $avg_rating = array_sum(array_column($rated_books, 'average_rating')) / count($rated_books);
                }
                ?>
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl p-6 text-white shadow-lg">
                    <div class="text-sm font-semibold opacity-90 mb-2">Total Buku Dibaca</div>
                    <div class="text-4xl font-bold"><?php echo $total_books; ?></div>
                </div>
                <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl p-6 text-white shadow-lg">
                    <div class="text-sm font-semibold opacity-90 mb-2">Total Pembacaan</div>
                    <div class="text-4xl font-bold"><?php echo $total_reads; ?></div>
                </div>
                <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl p-6 text-white shadow-lg">
                    <div class="text-sm font-semibold opacity-90 mb-2">Waktu Membaca</div>
                    <div class="text-4xl font-bold"><?php echo floor($total_time / 60); ?> <span class="text-sm">jam</span></div>
                </div>
                <div class="bg-gradient-to-br from-amber-500 to-amber-600 rounded-xl p-6 text-white shadow-lg">
                    <div class="text-sm font-semibold opacity-90 mb-2">Rata-rata Rating</div>
                    <div class="text-4xl font-bold"><?php echo number_format($avg_rating, 1); ?>/5</div>
                </div>
            </div>

        <?php else: ?>
            <!-- Empty State -->
            <div class="bg-white rounded-3xl border-2 border-dashed border-slate-200 p-16 text-center max-w-2xl mx-auto animate-fade-up">
                <div class="w-24 h-24 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-6 text-4xl">
                    📚
                </div>
                <h3 class="text-xl font-bold text-slate-800 mb-2">Belum Ada Riwayat Baca</h3>
                <p class="text-slate-500 mb-8">Mulai membaca buku untuk melihat riwayat baca Anda di sini.</p>
                <a href="index.php" class="inline-flex items-center px-8 py-3 bg-indigo-600 text-white rounded-xl font-bold hover:bg-indigo-700 transition">
                    🔍 Cari Buku
                </a>
            </div>
        <?php endif; ?>
    </main>

    <!-- Rating Modal -->
    <div id="ratingModal" class="fixed inset-0 bg-black/50 hidden flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-2xl max-w-md w-full p-8 animate-fade-up">
            <h2 class="text-2xl font-bold text-slate-900 mb-2">Berikan Rating</h2>
            <p id="bookTitle" class="text-slate-600 mb-6"></p>

            <form onsubmit="submitRating(event)">
                <input type="hidden" id="bookId" value="">

                <!-- Star Rating -->
                <div class="mb-6">
                    <label class="block text-sm font-semibold text-slate-700 mb-3">Rating (1-5 bintang)</label>
                    <div class="flex gap-2">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <input type="radio" name="rating" value="<?php echo $i; ?>" id="star<?php echo $i; ?>" class="hidden" required>
                            <label for="star<?php echo $i; ?>" class="cursor-pointer text-4xl transition hover:scale-110" onclick="updateStars(<?php echo $i; ?>)">
                                <span id="star-icon-<?php echo $i; ?>">☆</span>
                            </label>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- Review -->
                <div class="mb-6">
                    <label for="review" class="block text-sm font-semibold text-slate-700 mb-2">Review (Opsional)</label>
                    <textarea id="review" name="review" rows="4"
                              placeholder="Bagikan pendapat Anda tentang buku ini..."
                              class="w-full px-4 py-2 border border-slate-200 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:border-transparent outline-none resize-none"></textarea>
                </div>

                <!-- Buttons -->
                <div class="flex gap-3">
                    <button type="button" onclick="closeRatingModal()"
                            class="flex-1 px-4 py-2 border border-slate-200 text-slate-700 rounded-lg font-bold hover:bg-slate-50 transition">
                        Batal
                    </button>
                    <button type="submit"
                            class="flex-1 px-4 py-2 bg-indigo-600 text-white rounded-lg font-bold hover:bg-indigo-700 transition">
                        Simpan Rating
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openRatingModal(bookId, bookTitle) {
            document.getElementById('bookId').value = bookId;
            document.getElementById('bookTitle').textContent = bookTitle;
            document.getElementById('ratingModal').classList.remove('hidden');

            // Load existing rating
            fetch(`handle-rating-history.php?action=get_rating&book_id=${bookId}`)
                .then(r => r.json())
                .then(data => {
                    if (data.success && data.user_rating) {
                        document.getElementById(`star${data.user_rating.rating}`).checked = true;
                        updateStars(data.user_rating.rating);
                        document.getElementById('review').value = data.user_rating.review || '';
                    }
                });
        }

        function closeRatingModal() {
            document.getElementById('ratingModal').classList.add('hidden');
        }

        function updateStars(rating) {
            for (let i = 1; i <= 5; i++) {
                const icon = document.getElementById(`star-icon-${i}`);
                icon.textContent = i <= rating ? '★' : '☆';
                icon.style.color = i <= rating ? '#FBBF24' : '#D1D5DB';
            }
        }

        function submitRating(event) {
            event.preventDefault();

            const formData = new FormData();
            formData.append('action', 'submit_rating');
            formData.append('book_id', document.getElementById('bookId').value);
            formData.append('rating', document.querySelector('input[name="rating"]:checked').value);
            formData.append('review', document.getElementById('review').value);

            fetch('handle-rating-history.php', {
                method: 'POST',
                body: formData
            })
                .then(r => r.json())
                .then(data => {
                    if (data.success) {
                        showNotification(data.message, 'success');
                        closeRatingModal();
                    } else {
                        showNotification(data.message || 'Gagal menyimpan rating', 'error');
                    }
                });
        }

        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `fixed top-24 right-4 px-6 py-3 rounded-xl shadow-xl text-white font-bold text-sm z-50 transform transition-all duration-300 ${type === 'success' ? 'bg-emerald-500' : 'bg-rose-500'}`;
            notification.innerHTML = `<span>${type === 'success' ? '✅' : '⚠️'}</span> ${message}`;
            document.body.appendChild(notification);

            setTimeout(() => notification.remove(), 3000);
        }

        // Close modal when clicking outside
        document.getElementById('ratingModal').addEventListener('click', (e) => {
            if (e.target.id === 'ratingModal') {
                closeRatingModal();
            }
        });
    </script>
</body>

</html>
