<?php
require_once 'config.php';

// Ambil kategori
$categories_query = "SELECT * FROM categories ORDER BY name";
$categories_result = mysqli_query($conn, $categories_query);

// Pagination setup untuk buku gratis
$books_per_page = 12;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $books_per_page;

// Filter dan search khusus buku gratis
$filter_category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// Query untuk menghitung total buku gratis
$count_query = "SELECT COUNT(*) as total FROM books b 
                LEFT JOIN categories c ON b.category_id = c.id 
                WHERE b.is_free = 1";

if ($filter_category > 0) {
    $count_query .= " AND b.category_id = $filter_category";
}

if (!empty($search)) {
    $count_query .= " AND (b.title LIKE '%$search%' OR b.author LIKE '%$search%' OR c.name LIKE '%$search%')";
}

$count_result = mysqli_query($conn, $count_query);
$total_books = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_books / $books_per_page);

// Query untuk mengambil buku gratis dengan pagination
$books_query = "SELECT b.*, c.name as category_name FROM books b 
                LEFT JOIN categories c ON b.category_id = c.id 
                WHERE b.is_free = 1";

if ($filter_category > 0) {
    $books_query .= " AND b.category_id = $filter_category";
}

if (!empty($search)) {
    $books_query .= " AND (b.title LIKE '%$search%' OR b.author LIKE '%$search%' OR c.name LIKE '%$search%')";
}

$books_query .= " ORDER BY b.created_at DESC LIMIT $books_per_page OFFSET $offset";
$books_result = mysqli_query($conn, $books_query);

// Get user_id untuk cek favorite
$user_id = getUserId();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buku Gratis - Perpustakaan Online</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes float {
            0%, 100% {
                transform: translateY(0px);
            }
            50% {
                transform: translateY(-10px);
            }
        }

        .animate-fade-in-up {
            animation: fadeInUp 0.6s ease-out forwards;
        }

        .animate-float {
            animation: float 3s ease-in-out infinite;
        }

        .book-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }

        .book-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 40px rgba(16, 185, 129, 0.2);
        }

        .book-cover-wrapper {
            position: relative;
            width: 100%;
            padding-top: 140%;
            overflow: hidden;
            border-radius: 12px 12px 0 0;
            background: linear-gradient(135deg, #059669 0%, #10b981 100%);
        }

        .book-cover-image {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
        }

        .default-cover-icon {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 5rem;
            opacity: 0.4;
        }

        .glass-navbar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-bottom: 1px solid rgba(16, 185, 129, 0.1);
        }

        .hero-pattern {
             background: linear-gradient(135deg, #071e3c 0%, #0e468fff 50%, #2382ffff 100%);
            position: relative;
        }

        .hero-pattern::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-image:
                radial-gradient(circle at 20% 50%, rgba(255, 255, 255, 0.1) 0%, transparent 50%),
                radial-gradient(circle at 80% 80%, rgba(255, 255, 255, 0.1) 0%, transparent 50%);
        }

        .search-box {
            transition: all 0.3s ease;
        }

        .search-box:focus-within {
            transform: translateY(-2px);
            box-shadow: 0 10px 30px rgba(16, 185, 129, 0.15);
        }

        .like-btn {
            transition: all 0.3s ease;
        }

        .like-btn:hover {
            transform: scale(1.1);
        }

        .like-btn.liked {
            color: #ef4444;
        }

        .badge-free {
            background: linear-gradient(135deg, #10b981 0%, #059669 100%);
        }

        .pagination-btn {
            transition: all 0.3s ease;
        }

        .pagination-btn:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.2);
        }

        .pagination-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .pagination-btn.active {
            background: #1e3a8a;
            color: white;
            font-weight: bold;
        }

        #fi {
            background: #ffffffff;
        }
    </style>
</head>

<body class="bg-gray-50">
    <!-- Navbar -->
    <nav class="glass-navbar shadow-sm sticky top-0 z-50">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <a href="index.php" class="flex items-center space-x-3 group">
                    <span class="text-3xl">
                        <img src="logo/logo.png"
                            alt="Logo LitBook"
                            class="h-10 w-auto object-contain logo">
                    </span>
                    <span class="text-xl font-bold text-blue-900">LitBook</span>
                </a>
                <div class="flex items-center space-x-6">
                    <a href="index.php" class="text-gray-700 hover:text-green-700 font-medium transition">
                        🏠 Beranda
                    </a>
                    <?php if (isLoggedIn()): ?>
                        <a href="subscription.php" class="flex items-center space-x-2 bg-blue-900 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-800 transition">
                            <span>⭐</span>
                            <span>Langganan</span>
                        </a>
                        <a href="my-books.php" class="text-gray-700 hover:text-blue-900 font-medium transition">
                            📖 Buku Saya
                        </a>
                        <a href="my-favorites.php" class="text-gray-700 hover:text-blue-900 font-medium transition">
                            ❤️ Favorit
                        </a>
                        <div class="relative group">
                            <button class="flex items-center space-x-2 bg-gray-100 px-4 py-2 rounded-lg hover:bg-gray-200 transition">
                                <?php
                                $display_name = '';
                                if (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') {
                                    $display_name = $_SESSION['username'];
                                } else {
                                    if (!empty($_SESSION['full_name']) && trim($_SESSION['full_name']) != '') {
                                        $display_name = trim($_SESSION['full_name']);
                                    } elseif (!empty($_SESSION['username'])) {
                                        $display_name = $_SESSION['username'];
                                    } else {
                                        $display_name = 'User';
                                    }
                                }
                                $initial = strtoupper(substr($display_name, 0, 1));
                                ?>
                                <div class="w-8 h-8 bg-blue-900 rounded-full flex items-center justify-center text-white font-bold text-sm">
                                    <?php echo $initial; ?>
                                </div>
                                <span class="font-medium text-gray-700 text-sm">
                                    <?php echo htmlspecialchars($display_name); ?>
                                </span>
                                <span class="text-gray-500 text-xs">▼</span>
                            </button>
                            <div class="absolute right-0 mt-2 w-48 bg-white rounded-lg shadow-xl opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200">
                                <a href="profile.php" class="block px-4 py-3 text-gray-700 hover:bg-gray-50 rounded-t-lg transition text-sm font-medium">
                                    👤 Profile
                                </a>
                                <a href="logout.php" class="block px-4 py-3 text-red-600 hover:bg-red-50 rounded-b-lg transition text-sm font-medium">
                                    🚪 Logout
                                </a>
                            </div>
                        </div>
                    <?php else: ?>
                        <a href="login.php" class="text-gray-700 hover:text-blue-900 font-medium transition">Login</a>
                        <a href="register.php" class="bg-blue-900 text-white px-6 py-2 rounded-lg hover:bg-blue-800 transition font-medium">
                            Daftar Gratis
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <div class="hero-pattern text-white py-16 relative overflow-hidden">
        <div class="container mx-auto px-4 text-center relative z-10 animate-fade-in-up">
            <h1 class="text-5xl md:text-6xl font-bold mb-4 leading-tight">
                📗 Buku Gratis
            </h1>
            <p class="text-xl mb-6 text-green-50 max-w-2xl mx-auto">
                Akses ribuan buku berkualitas tanpa biaya sepeserpun!
            </p>
            <div class="inline-block bg-white bg-opacity-20 backdrop-blur-md px-8 py-4 rounded-2xl border-2 border-white border-opacity-30">
                <p class="text-3xl font-bold"><?php echo $total_books; ?></p>
                <p class="text-sm text-green-50">Buku Gratis Tersedia</p>
            </div>
        </div>
        <div class="absolute top-10 left-10 text-5xl opacity-20 animate-float">📗</div>
        <div class="absolute bottom-10 right-10 text-5xl opacity-20 animate-float" style="animation-delay: 1s;">📚</div>
    </div>

    <div class="container mx-auto px-4 py-12">
        <!-- Filter dan Pencarian -->
        <div id="books" class="bg-white rounded-xl shadow-md p-6 mb-12 animate-fade-in-up search-box">
            <h3 class="text-xl font-bold text-blue-900 mb-4 flex items-center">
                <span class="text-2xl mr-2">🔍</span>
                Cari Buku Gratis
            </h3>
            <form method="GET" action="#books" class="flex flex-col md:flex-row gap-3">
                <div class="flex-1 relative">
                    <input type="text" name="search" placeholder="Cari judul buku, penulis, atau kategori..."
                        value="<?php echo htmlspecialchars($search); ?>"
                        class="w-full px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-blue-900 transition text-gray-700">
                    <span class="absolute right-4 top-3 text-xl text-gray-400">🔎</span>
                </div>
                <select name="category" class="px-4 py-3 border-2 border-gray-200 rounded-lg focus:outline-none focus:border-blue-900 transition text-gray-700 bg-white">
                    <option value="0">📚 Semua Kategori</option>
                    <?php
                    mysqli_data_seek($categories_result, 0);
                    while ($cat = mysqli_fetch_assoc($categories_result)):
                    ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo $filter_category == $cat['id'] ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                <button type="submit" class="bg-blue-900 text-white px-8 py-3 rounded-lg hover:bg-blue-800 transition font-bold">
                    Cari Buku
                </button>
            </form>
        </div>

        <!-- Koleksi Buku Gratis -->
        <section class="animate-fade-in-up">
            <div class="mb-8">
                <h2 class="text-3xl font-bold text-blue-900 mb-2">📚 Koleksi Lengkap Buku Gratis</h2>
                <p class="text-gray-600">Semua buku dapat dibaca tanpa biaya apapun</p>
                <?php if ($total_books > 0): ?>
                    <p class="text-sm text-gray-500 mt-2">
                        Menampilkan <?php echo $offset + 1; ?>-<?php echo min($offset + $books_per_page, $total_books); ?> dari <?php echo $total_books; ?> buku
                    </p>
                <?php endif; ?>
            </div>

            <?php if (mysqli_num_rows($books_result) > 0): ?>
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6 mb-8">
                    <?php while ($book = mysqli_fetch_assoc($books_result)):
                        $is_favorited = $user_id ? isFavorited($conn, $user_id, $book['id']) : false;
                    ?>
                        <div class="book-card bg-white rounded-xl shadow-md overflow-hidden">
                            <!-- Book Cover -->
                            <div class="book-cover-wrapper">
                                <?php if ($book['cover_image'] && file_exists('uploads/covers/' . $book['cover_image'])): ?>
                                    <img src="uploads/covers/<?php echo htmlspecialchars($book['cover_image']); ?>"
                                        alt="<?php echo htmlspecialchars($book['title']); ?>"
                                        class="book-cover-image">
                                <?php else: ?>
                                    <span class="default-cover-icon text-white">📗</span>
                                <?php endif; ?>
                                <!-- Badge -->
                                <div class="absolute top-3 right-3 badge-free text-white px-3 py-1 rounded-full text-xs font-bold shadow-lg z-10">
                                    GRATIS
                                </div>
                            </div>

                            <!-- Book Info -->
                            <div class="p-4">
                                <h3 class="font-bold text-base mb-1 text-gray-800 line-clamp-2">
                                    <?php echo htmlspecialchars($book['title']); ?>
                                </h3>
                                <p class="text-gray-600 text-xs mb-1">✍️ <?php echo htmlspecialchars($book['author']); ?></p>
                                <p class="text-gray-500 text-xs mb-3">📂 <?php echo htmlspecialchars($book['category_name']); ?></p>

                                <!-- Action Buttons -->
                                <div class="flex gap-2">
                                    <?php if ($user_id): ?>
                                        <button onclick="toggleFavorite(<?php echo $book['id']; ?>, this)"
                                            class="like-btn flex-shrink-0 w-10 h-10 flex items-center justify-center border-2 border-blue-900 text-blue-900 rounded-lg hover:bg-blue-50 transition <?php echo $is_favorited ? 'liked' : ''; ?>"
                                            data-favorited="<?php echo $is_favorited ? 'true' : 'false'; ?>">
                                            <span class="text-lg"><?php echo $is_favorited ? '❤️' : '🤍'; ?></span>
                                        </button>
                                    <?php endif; ?>
                                    <a href="book-detail.php?id=<?php echo $book['id']; ?>"
                                        class="flex-1 text-center bg-blue-900 text-white py-2 rounded-lg font-medium hover:bg-blue-800 transition text-sm">
                                        Baca Sekarang
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="flex justify-center items-center gap-2 mt-8">
                        <!-- First Page Button -->
                        <?php if ($page > 1): ?>
                            <a href="?page=1<?php echo $filter_category ? '&category=' . $filter_category : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>#books"
                                class="pagination-btn px-4 py-2 bg-white border-2 border-blue-900 text-blue-900 rounded-lg font-medium hover:bg-blue-50"
                                title="Halaman Pertama">
                                <<
                            </a>
                        <?php else: ?>
                            <button disabled class="pagination-btn px-4 py-2 bg-gray-200 border-2 border-gray-300 text-gray-500 rounded-lg font-medium cursor-not-allowed">
                                <<
                            </button>
                        <?php endif; ?>

                        <!-- Page Numbers -->
                        <div class="flex gap-2">
                            <?php
                            $start_page = max(1, $page - 2);
                            $end_page = min($total_pages, $page + 2);

                            if ($start_page > 1): ?>
                                <a href="?page=1<?php echo $filter_category ? '&category=' . $filter_category : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>#books"
                                    class="pagination-btn px-4 py-2 bg-white border-2 border-blue-900 text-blue-900 rounded-lg font-medium hover:bg-blue-50">
                                    1
                                </a>
                                <?php if ($start_page > 2): ?>
                                    <span class="px-2 py-2 text-gray-500">...</span>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php for ($i = $start_page; $i <= $end_page; $i++): ?>
                                <a href="?page=<?php echo $i; ?><?php echo $filter_category ? '&category=' . $filter_category : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>#books"
                                    class="pagination-btn px-4 py-2 border-2 rounded-lg font-medium <?php echo $i == $page ? 'active' : 'bg-white border-blue-900 text-blue-900 hover:bg-blue-50'; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>

                            <?php if ($end_page < $total_pages): ?>
                                <?php if ($end_page < $total_pages - 1): ?>
                                    <span class="px-2 py-2 text-gray-500">...</span>
                                <?php endif; ?>
                                <a href="?page=<?php echo $total_pages; ?><?php echo $filter_category ? '&category=' . $filter_category : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>#books"
                                    class="pagination-btn px-4 py-2 bg-white border-2 border-blue-900 text-blue-900 rounded-lg font-medium hover:bg-blue-50">
                                    <?php echo $total_pages; ?>
                                </a>
                            <?php endif; ?>
                        </div>

                        <!-- Last Page Button -->
                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?php echo $total_pages; ?><?php echo $filter_category ? '&category=' . $filter_category : ''; ?><?php echo $search ? '&search=' . urlencode($search) : ''; ?>#books"
                                class="pagination-btn px-4 py-2 bg-white border-2 border-blue-900 text-blue-900 rounded-lg font-medium hover:bg-blue-50"
                                title="Halaman Terakhir">
                                >>
                            </a>
                        <?php else: ?>
                            <button disabled class="pagination-btn px-4 py-2 bg-gray-200 border-2 border-gray-300 text-gray-500 rounded-lg font-medium cursor-not-allowed">
                                >>
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <div class="text-center py-16">
                    <div class="text-6xl mb-4">📭</div>
                    <h3 class="text-2xl font-bold text-gray-700 mb-2">Tidak Ada Buku Ditemukan</h3>
                    <p class="text-gray-500 mb-6">Coba ubah filter atau kata kunci pencarian Anda</p>
                    <a href="free-books.php" class="inline-block bg-blue-900 text-white px-6 py-3 rounded-lg hover:bg-blue-800 transition font-medium">
                        Lihat Semua Buku Gratis
                    </a>
                </div>
            <?php endif; ?>
        </section>
    </div>

    <!-- Footer -->
    <footer class="border-t border-gray-200 text-black py-10 mt-20" id="fi">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-6">
                <div>
                    <div class="flex items-center space-x-3 mb-3">
                        <span class="text-3xl">
                            <img src="logo/logo.png"
                                alt="Logo LitBook"
                                class="h-10 w-auto object-contain logo">
                        </span>
                        <span class="text-xl font-bold text-blue-900">LitBook</span>
                    </div>
                    <p class="text-blue-800 text-sm">Platform perpustakaan digital terlengkap di Indonesia</p>
                </div>
                <div>
                    <h4 class="font-bold text-lg mb-3">Link Cepat</h4>
                    <ul class="space-y-2 text-blue-800 text-sm">
                        <li><a href="index.php" class="hover:text-blue-200 transition">Beranda</a></li>
                        <li><a href="free-books.php" class="hover:text-blue-200 transition">Buku Gratis</a></li>
                        <li><a href="#" class="hover:text-blue-200 transition">Tentang Kami</a></li>
                        <li><a href="#" class="hover:text-blue-200 transition">Kontak</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold text-lg mb-3">Hubungi Kami</h4>
                    <p class="text-blue-800 text-sm">📧 info@perpustakaan.com</p>
                    <p class="text-blue-800 text-sm">📱 +62 123 4567 890</p>
                </div>
            </div>
            <div class="border-blue-800 pt-6 text-center text-blue-800 text-sm">
                <p>&copy; 2025 Perpustakaan Online. All rights reserved. Made with ❤️</p>
            </div>
        </div>
    </footer>

    <!-- JavaScript untuk Toggle Favorite -->
    <script>
        function toggleFavorite(bookId, button) {
            const formData = new FormData();
            formData.append('book_id', bookId);

            const heartIcon = button.querySelector('span');
            const isFavorited = button.dataset.favorited === 'true';

            fetch('toggle-favorite.php', {
                    method: 'POST',
                    body: formData
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        if (data.action === 'added') {
                            heartIcon.textContent = '❤️';
                            button.classList.add('liked');
                            button.dataset.favorited = 'true';
                        } else {
                            heartIcon.textContent = '🤍';
                            button.classList.remove('liked');
                            button.dataset.favorited = 'false';
                        }

                        button.style.transform = 'scale(1.2)';
                        setTimeout(() => {
                            button.style.transform = 'scale(1)';
                        }, 200);

                        showNotification(data.message, 'success');
                    } else {
                        if (data.message.includes('login')) {
                            window.location.href = 'login.php';
                        } else {
                            showNotification(data.message, 'error');
                        }
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Terjadi kesalahan', 'error');
                });
        }

        function showNotification(message, type) {
            const notification = document.createElement('div');
            notification.className = `fixed top-4 right-4 px-6 py-3 rounded-lg shadow-lg text-white font-medium z-50 ${type === 'success' ? 'bg-green-500' : 'bg-red-500'}`;
            notification.style.animation = 'fadeInUp 0.3s ease-out';
            notification.textContent = message;
            document.body.appendChild(notification);

            setTimeout(() => {
                notification.style.opacity = '0';
                setTimeout(() => notification.remove(), 300);
            }, 2500);
        }

        // Auto scroll HANYA jika ada hash #books di URL (dari pagination)
        window.addEventListener('load', function() {
            if (window.location.hash === '#books') {
                const booksSection = document.getElementById('books');
                if (booksSection) {
                    setTimeout(() => {
                        booksSection.scrollIntoView({
                            behavior: 'smooth',
                            block: 'start'
                        });
                    }, 100);
                }
            }
        });
    </script>
</body>

</html>