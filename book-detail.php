<?php
session_start();
require_once 'config.php';
require_once 'functions.php';

$book_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($book_id <= 0) {
    redirect('index.php');
}

$query = "SELECT b.*, c.name as category_name FROM books b 
          LEFT JOIN categories c ON b.category_id = c.id 
          WHERE b.id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $book_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$book = mysqli_fetch_assoc($result);

if (!$book) {
    redirect('index.php');
}

$user_id = getUserId();
$can_read = false;
$can_download = false; // NEW: Variable untuk cek akses download
$already_purchased = false;
$has_subscription = false; // NEW: Track subscription status

$is_favorited = false;
if ($user_id) {
    $is_favorited = isFavorited($conn, $user_id, $book_id);
}
$favorite_count = getBookFavoriteCount($conn, $book_id);

if ($user_id) {
    $can_read = canReadBook($conn, $user_id, $book);
    $can_download = canDownloadBook($conn, $user_id, $book); // NEW: Cek akses download
    $already_purchased = hasPurchasedBook($conn, $user_id, $book_id);
    $has_subscription = hasActiveSubscription($conn, $user_id); // NEW: Cek subscription
}

$success = isset($_GET['success']) ? true : false;
$error_msg = '';

if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'already_purchased':
            $error_msg = 'Anda sudah membeli buku ini sebelumnya!';
            break;
        case 'payment_failed':
            $error_msg = 'Pembayaran gagal. Silakan coba lagi.';
            break;
        default:
            $error_msg = 'Terjadi kesalahan. Silakan coba lagi.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($book['title']); ?> - Perpustakaan Online</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @keyframes slideInFromTop {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
            }

            to {
                opacity: 1;
            }
        }

        @keyframes shimmer {
            0% {
                background-position: -1000px 0;
            }

            100% {
                background-position: 1000px 0;
            }
        }

        @keyframes pulse-glow {

            0%,
            100% {
                box-shadow: 0 0 20px rgba(99, 102, 241, 0.4);
            }

            50% {
                box-shadow: 0 0 40px rgba(99, 102, 241, 0.6);
            }
        }

        .animate-slide-in {
            animation: slideInFromTop 0.6s ease-out;
        }

        .animate-fade-in {
            animation: fadeIn 0.8s ease-out;
        }

        .book-cover-3d {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            position: relative;
            overflow: hidden;
            transform-style: preserve-3d;
            transition: transform 0.3s ease;
        }

        .book-cover-3d:hover {
            transform: rotateY(-5deg) rotateX(5deg) scale(1.05);
        }

        .book-cover-3d::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: linear-gradient(45deg,
                    transparent 30%,
                    rgba(255, 255, 255, 0.2) 50%,
                    transparent 70%);
            animation: shimmer 3s infinite;
            z-index: 1;
        }

        .book-cover-3d img {
            position: relative;
            z-index: 0;
        }

        .default-cover-icon {
            position: relative;
            z-index: 2;
        }

        .glass-effect {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        .gradient-text {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .btn-glow {
            animation: pulse-glow 2s infinite;
        }

        .success-alert {
            animation: slideInFromTop 0.5s ease-out;
        }
    </style>
</head>

<body class="bg-gradient-to-br from-gray-50 to-gray-100 min-h-screen">
    <!-- Navbar -->
    <?php include 'assets/navbar.php'; ?>

    <div class="container mx-auto px-4 py-12">
        <!-- Success Alert -->
        <?php if ($success): ?>
            <div class="success-alert bg-gradient-to-r from-green-50 to-emerald-50 border-2 border-green-400 text-green-800 px-6 py-4 rounded-2xl mb-8 shadow-lg flex items-center space-x-3">
                <span class="text-3xl">✅</span>
                <div>
                    <p class="font-bold text-lg">Pembelian Berhasil!</p>
                    <p class="text-sm">Anda sekarang dapat membaca dan mendownload buku ini. Selamat membaca!</p>
                </div>
            </div>
        <?php endif; ?>
        <!-- Error Alert -->
        <?php if ($error_msg): ?>
            <div class="bg-red-50 border-2 border-red-400 text-red-800 px-6 py-4 rounded-2xl mb-8 shadow-lg flex items-center space-x-3 animate-fade-in">
                <span class="text-3xl">⚠️</span>
                <div>
                    <p class="font-bold text-lg">Perhatian!</p>
                    <p class="text-sm"><?php echo $error_msg; ?></p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Back to Home Button -->
        <a href="index.php" class="inline-flex items-center space-x-2 text-blue-900 hover:text-blue-700 font-semibold mb-8 transition hover:scale-105 transform">
            <span class="text-2xl">←</span>
            <span>Kembali ke Beranda</span>
        </a>

        <!-- Book Detail Card -->
        <div class="glass-effect rounded-3xl shadow-2xl overflow-hidden animate-fade-in">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-0">
                <!-- Cover Buku Section -->
                <div class="lg:col-span-1 bg-gradient-to-br from-indigo-100 to-purple-100 p-8 flex items-center justify-center">
                    <div class="animate-slide-in">
                        <div class="book-cover-3d rounded-2xl h-[500px] w-full max-w-[350px] flex items-center justify-center shadow-2xl overflow-hidden">
                            <?php if ($book['cover_image'] && file_exists('uploads/covers/' . $book['cover_image'])): ?>
                                <img src="uploads/covers/<?php echo htmlspecialchars($book['cover_image']); ?>"
                                    alt="<?php echo htmlspecialchars($book['title']); ?>"
                                    class="w-full h-full object-cover">
                            <?php else: ?>
                                <span class="default-cover-icon text-white text-[150px]">
                                    <?php echo $book['is_free'] ? '📗' : '📘'; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Detail Buku Section -->
                <div class="lg:col-span-2 p-10">
                    <div class="animate-slide-in">
                        <!-- Badge Status -->
                        <div class="mb-4">
                            <?php if ($book['is_free']): ?>
                                <span class="bg-gradient-to-r from-green-400 to-emerald-500 text-white text-sm font-bold px-4 py-2 rounded-full shadow-lg">
                                    ✨ GRATIS
                                </span>
                            <?php else: ?>
                                <span class="bg-gradient-to-r from-indigo-500 to-purple-600 text-white text-sm font-bold px-4 py-2 rounded-full shadow-lg">
                                    ⭐ PREMIUM
                                </span>
                            <?php endif; ?>
                        </div>

                        <!-- Favorite Button & Count -->
                        <?php if (isLoggedIn()): ?>
                            <div class="flex items-center space-x-3 mt-4 flex-wrap gap-3">
                                <button onclick="toggleFavorite(<?php echo $book['id']; ?>)"
                                    id="favoriteBtn"
                                    class="flex items-center space-x-2 px-6 py-3 rounded-full font-semibold transition-all transform hover:scale-105 <?php echo $is_favorited ? 'bg-red-100 text-red-600' : 'bg-gray-100 text-gray-600 hover:bg-red-50'; ?>">
                                    <span class="text-2xl" id="heartIcon"><?php echo $is_favorited ? '❤️' : '🤍'; ?></span>
                                    <span id="favoriteText"><?php echo $is_favorited ? 'Hapus dari Favorit' : 'Tambah ke Favorit'; ?></span>
                                </button>
                                <div class="text-sm text-gray-500">
                                    <span id="favoriteCount"><?php echo $favorite_count; ?></span> orang menyukai buku ini
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Title & Author -->
                        <h1 class="text-5xl font-bold text-gray-800 mt-4 mb-3 leading-tight">
                            <?php echo htmlspecialchars($book['title']); ?>
                        </h1>
                        <p class="text-2xl text-gray-600 mb-6 flex items-center">
                            <span class="mr-2">✍️</span>
                            <?php echo htmlspecialchars($book['author']); ?>
                        </p>

                        <!-- Category Badge & Rating -->
                        <div class="flex items-center space-x-3 mb-8 flex-wrap gap-3">
                            <div class="bg-indigo-100 text-indigo-700 px-4 py-2 rounded-full font-semibold flex items-center space-x-2">
                                <span>📂</span>
                                <span><?php echo htmlspecialchars($book['category_name']); ?></span>
                            </div>
                            <?php if ($book['rating_count'] > 0): ?>
                                <div class="bg-amber-100 text-amber-700 px-4 py-2 rounded-full font-semibold flex items-center space-x-2">
                                    <span>⭐</span>
                                    <span><?php echo number_format($book['average_rating'], 1); ?>/5 (<?php echo $book['rating_count']; ?> rating)</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Description -->
                        <div class="mb-8 bg-gray-50 p-6 rounded-2xl">
                            <h3 class="font-bold text-xl mb-3 flex items-center text-gray-800">
                                <span class="text-2xl mr-2">📝</span>
                                Deskripsi Buku
                            </h3>
                            <p class="text-gray-700 leading-relaxed text-lg">
                                <?php echo nl2br(htmlspecialchars($book['description'])); ?>
                            </p>
                        </div>

                        <!-- Price & Action Section -->
                        <div class="border-t-2 border-gray-200 pt-8">
                            <div class="flex items-center justify-between mb-6">
                                <div>
                                    <p class="text-gray-600 text-sm mb-1">Harga:</p>
                                    <p class="text-5xl font-bold gradient-text">
                                        <?php echo $book['is_free'] ? 'Gratis' : formatRupiah($book['price']); ?>
                                    </p>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="space-y-4">
                                <?php if ($user_id && ($already_purchased || $book['is_free'] || $has_subscription)): ?>
                                    <!-- Rating Button untuk user yang punya akses -->
                                    <button onclick="openRatingModal(<?php echo $book['id']; ?>, '<?php echo addslashes(htmlspecialchars($book['title'])); ?>')" class="w-full bg-amber-50 text-amber-700 px-6 py-3 rounded-xl font-bold hover:bg-amber-100 transition flex items-center justify-center gap-2 border border-amber-200">
                                        <span class="text-xl">⭐</span> Berikan Rating
                                    </button>
                                <?php endif; ?>
                                <?php if ($book['is_free']): ?>
                                    <!-- Buku Gratis - 2 Buttons (Baca & Download) -->
                                    <div class="grid grid-cols-2 gap-4">
                                        <a href="read-book.php?id=<?php echo $book['id']; ?>"
                                            class="block text-center bg-gradient-to-r from-green-500 to-emerald-600 text-white px-6 py-4 rounded-2xl hover:shadow-2xl font-bold text-lg transform hover:scale-105 transition btn-glow">
                                            📖 Baca Online
                                        </a>
                                        <a href="download-book.php?id=<?php echo $book['id']; ?>"
                                            class="block text-center bg-gradient-to-r from-blue-500 to-cyan-600 text-white px-6 py-4 rounded-2xl hover:shadow-2xl font-bold text-lg transform hover:scale-105 transition">
                                            📥 Download PDF
                                        </a>
                                    </div>
                                <?php elseif ($already_purchased): ?>
                                    <!-- Sudah Beli - 2 Buttons (Baca & Download) -->
                                    <div class="grid grid-cols-2 gap-4">
                                        <a href="read-book.php?id=<?php echo $book['id']; ?>"
                                            class="block text-center bg-gradient-to-r from-indigo-600 to-purple-600 text-white px-6 py-4 rounded-2xl hover:shadow-2xl font-bold text-lg transform hover:scale-105 transition btn-glow">
                                            📖 Baca Online
                                        </a>
                                        <a href="download-book.php?id=<?php echo $book['id']; ?>"
                                            class="block text-center bg-gradient-to-r from-green-600 to-emerald-600 text-white px-6 py-4 rounded-2xl hover:shadow-2xl font-bold text-lg transform hover:scale-105 transition">
                                            📥 Download PDF
                                        </a>
                                    </div>
                                    <div class="bg-green-50 border-2 border-green-300 text-green-700 px-6 py-3 rounded-2xl flex items-center space-x-2">
                                        <span class="text-2xl">✓</span>
                                        <span class="font-semibold">Anda sudah membeli buku ini - Bisa Baca & Download</span>
                                    </div>
                                <?php elseif ($has_subscription && $can_read): ?>
                                    <!-- Punya Subscription - HANYA Baca (TIDAK bisa download) -->
                                    <a href="read-book.php?id=<?php echo $book['id']; ?>"
                                        class="block text-center w-full bg-gradient-to-r from-indigo-600 to-purple-600 text-white px-10 py-4 rounded-2xl hover:shadow-2xl font-bold text-xl transform hover:scale-105 transition btn-glow">
                                        📖 Baca Online (Subscriber)
                                    </a>
                                    <div class="bg-blue-50 border-2 border-blue-300 text-blue-700 px-6 py-3 rounded-2xl">
                                        <p class="font-semibold mb-2">ℹ️ Akses Langganan</p>
                                        <p class="text-sm">
                                            Sebagai subscriber, Anda bisa <strong>membaca online semua buku premium</strong>.<br>
                                            Untuk dapat <strong>mendownload PDF</strong>, silakan beli buku ini secara permanen.
                                        </p>
                                    </div>
                                    <a href="checkout-book.php?id=<?php echo $book_id; ?>"
                                        class="block text-center w-full bg-gradient-to-r from-orange-500 to-red-500 text-white px-10 py-4 rounded-2xl hover:shadow-2xl font-bold text-lg transform hover:scale-105 transition">
                                        💎 Beli Permanen untuk Download - <?php echo formatRupiah($book['price']); ?>
                                    </a>
                                <?php else: ?>
                                    <!-- Belum Punya Akses -->
                                    <?php if (isLoggedIn()): ?>
                                        <a href="checkout-book.php?id=<?php echo $book_id; ?>"
                                            class="block text-center w-full bg-gradient-to-r from-indigo-600 to-purple-600 text-white px-10 py-4 rounded-2xl hover:shadow-2xl font-bold text-xl transform hover:scale-105 transition btn-glow">
                                            🛒 Beli Sekarang - <?php echo formatRupiah($book['price']); ?>
                                        </a>
                                        <div class="bg-gradient-to-r from-yellow-50 to-orange-50 border-2 border-yellow-300 p-6 rounded-2xl">
                                            <p class="text-gray-700 text-center">
                                                <span class="font-semibold">💡 Hemat lebih banyak!</span><br>
                                                <a href="subscription.php" class="text-indigo-600 hover:text-indigo-700 font-bold text-lg underline">
                                                    Berlangganan sekarang
                                                </a>
                                                untuk akses <span class="font-bold">baca online UNLIMITED</span> semua buku premium!
                                            </p>
                                        </div>
                                    <?php else: ?>
                                        <a href="login.php" class="block text-center bg-gradient-to-r from-indigo-600 to-purple-600 text-white px-10 py-4 rounded-2xl hover:shadow-2xl font-bold text-xl transform hover:scale-105 transition">
                                            🔐 Login untuk Membeli
                                        </a>
                                        <p class="text-center text-gray-600 text-sm">
                                            Belum punya akun? <a href="register.php" class="text-indigo-600 font-semibold hover:underline">Daftar gratis</a>
                                        </p>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Comments & Ratings Section -->
        <div class="mt-16 bg-white rounded-3xl shadow-2xl p-10">
            <h2 class="text-3xl font-bold text-gray-800 mb-2">💬 Ulasan Pembaca</h2>
            <p class="text-gray-600 mb-8">Lihat apa yang dikatakan pembaca lain tentang buku ini</p>

            <div id="ratingsContainer" class="space-y-6">
                <!-- Ratings will be loaded here by JavaScript -->
                <div class="text-center py-12">
                    <p class="text-gray-500">📖 Memuat ulasan...</p>
                </div>
            </div>
        </div>

        <!-- Back Button -->
        <div class="mt-8">
            <a href="index.php" class="inline-flex items-center space-x-2 text-indigo-600 hover:text-indigo-700 font-semibold text-lg transition group">
                <span class="transform group-hover:-translate-x-1 transition">←</span>
                <span>Kembali ke Beranda</span>
            </a>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-gradient-to-r from-gray-900 via-indigo-900 to-purple-900 text-white py-12 mt-20">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-8">
                <div>
                    <div class="flex items-center space-x-3 mb-4">
                        <span class="text-4xl">📚</span>
                        <span class="text-2xl font-bold">Perpustakaan Online</span>
                    </div>
                    <p class="text-gray-300">Platform perpustakaan digital terlengkap di Indonesia</p>
                </div>
                <div>
                    <h4 class="font-bold text-lg mb-4">Link Cepat</h4>
                    <ul class="space-y-2 text-gray-300">
                        <li><a href="#" class="hover:text-yellow-300 transition">Tentang Kami</a></li>
                        <li><a href="#" class="hover:text-yellow-300 transition">Kontak</a></li>
                        <li><a href="#" class="hover:text-yellow-300 transition">FAQ</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold text-lg mb-4">Hubungi Kami</h4>
                    <p class="text-gray-300">📧 info@perpustakaan.com</p>
                    <p class="text-gray-300">📱 +62 123 4567 890</p>
                </div>
            </div>
            <div class="border-t border-gray-700 pt-6 text-center text-gray-400">
                <p>&copy; 2025 Perpustakaan Online. All rights reserved. Made with ❤️</p>
            </div>
        </div>
    </footer>

    <!-- Rating Modal -->
    <div id="ratingModal" class="fixed inset-0 bg-black/50 hidden flex items-center justify-center p-4 z-50">
        <div class="bg-white rounded-2xl max-w-md w-full p-8" style="animation: slideInFromTop 0.5s ease-out;">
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

    <script src="assets/rating-tracker.js"></script>
    <script>
        // Initialize reading tracker
        <?php if ($user_id && $can_read): ?>
            initReadingTracker(<?php echo $book_id; ?>);
        <?php endif; ?>

        function toggleFavorite(bookId) {
            const btn = document.getElementById('favoriteBtn');
            const icon = document.getElementById('heartIcon');
            const text = document.getElementById('favoriteText');
            const count = document.getElementById('favoriteCount');

            btn.disabled = true;

            const formData = new FormData();
            formData.append('book_id', bookId);

            fetch('toggle-favorite.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        if (data.action === 'added') {
                            btn.className = 'flex items-center space-x-2 px-6 py-3 rounded-full font-semibold transition-all transform hover:scale-105 bg-red-100 text-red-600';
                            icon.textContent = '❤️';
                            text.textContent = 'Hapus dari Favorit';
                        } else {
                            btn.className = 'flex items-center space-x-2 px-6 py-3 rounded-full font-semibold transition-all transform hover:scale-105 bg-gray-100 text-gray-600 hover:bg-red-50';
                            icon.textContent = '🤍';
                            text.textContent = 'Tambah ke Favorit';
                        }
                        count.textContent = data.favorite_count;

                        icon.style.transform = 'scale(1.5)';
                        setTimeout(() => {
                            icon.style.transform = 'scale(1)';
                        }, 200);

                        showNotification(data.message, 'success');
                    } else {
                        showNotification(data.message, 'error');
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Terjadi kesalahan', 'error');
                })
                .finally(() => {
                    btn.disabled = false;
                });
        }

        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `fixed top-4 right-4 px-6 py-4 rounded-lg shadow-lg text-white font-semibold z-50 ${type === 'success' ? 'bg-green-500' : 'bg-red-500'}`;
            notification.style.animation = 'slideInFromTop 0.5s ease-out';
            notification.textContent = message;
            document.body.appendChild(notification);

            setTimeout(() => {
                notification.style.opacity = '0';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }

        // Load all ratings for this book
        function loadAllRatings() {
            const bookId = <?php echo $book_id; ?>;
            const container = document.getElementById('ratingsContainer');

            fetch(`handle-rating-history.php?action=get_rating&book_id=${bookId}`)
                .then(r => r.json())
                .then(data => {
                    container.innerHTML = '';

                    if (!data.success || !data.all_ratings || data.all_ratings.length === 0) {
                        container.innerHTML = `
                            <div class="text-center py-12">
                                <p class="text-gray-500 text-lg">😢 Belum ada ulasan untuk buku ini</p>
                                <p class="text-gray-400 mt-2">Jadilah yang pertama memberi ulasan!</p>
                            </div>
                        `;
                        return;
                    }

                    // Display all ratings
                    const ratingsHTML = data.all_ratings.map((rating, index) => `
                        <div class="border-b pb-6 last:border-b-0">
                            <div class="flex items-start justify-between mb-3">
                                <div>
                                    <p class="font-bold text-gray-800">${htmlEscape(rating.user)}</p>
                                    <p class="text-xs text-gray-500 mt-1">${formatDate(rating.created_at)}</p>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="text-xl">${'⭐'.repeat(rating.rating)}</span>
                                    <span class="text-sm font-bold text-amber-600">${rating.rating}/5</span>
                                </div>
                            </div>
                            ${rating.review ? `
                                <div class="bg-gray-50 p-4 rounded-lg">
                                    <p class="text-gray-700 leading-relaxed">${htmlEscape(rating.review)}</p>
                                </div>
                            ` : ''}
                        </div>
                    `).join('');

                    container.innerHTML = ratingsHTML;
                })
                .catch(error => {
                    console.error('Error loading ratings:', error);
                    container.innerHTML = `
                        <div class="text-center py-12">
                            <p class="text-red-500">⚠️ Gagal memuat ulasan</p>
                        </div>
                    `;
                });
        }

        function htmlEscape(str) {
            return String(str)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function formatDate(dateString) {
            const options = { year: 'numeric', month: 'short', day: 'numeric', hour: '2-digit', minute: '2-digit' };
            return new Date(dateString).toLocaleDateString('id-ID', options);
        }

        // Load ratings when page loads
        document.addEventListener('DOMContentLoaded', loadAllRatings);
    </script>
</body>

</html>