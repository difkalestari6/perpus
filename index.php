<?php
require_once 'config.php';

// Ambil kategori
$categories_query = "SELECT * FROM categories ORDER BY name";
$categories_result = mysqli_query($conn, $categories_query);

// ==========================================
// UPDATE: LIMIT DIUBAH JADI 5 AGAR PAS 1 BARIS
// ==========================================
$free_books_query = "SELECT b.*, c.name as category_name FROM books b 
                      LEFT JOIN categories c ON b.category_id = c.id 
                      WHERE b.is_free = 1 ORDER BY b.created_at DESC LIMIT 5";
$free_books_result = mysqli_query($conn, $free_books_query);

// Pagination setup
$books_per_page = 15;
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$offset = ($page - 1) * $books_per_page;

// Filter dan search
$filter_category = isset($_GET['category']) ? (int)$_GET['category'] : 0;
$search = isset($_GET['search']) ? mysqli_real_escape_string($conn, $_GET['search']) : '';

// Query untuk menghitung total buku
$count_query = "SELECT COUNT(*) as total FROM books b 
                LEFT JOIN categories c ON b.category_id = c.id WHERE 1=1";

if ($filter_category > 0) {
    $count_query .= " AND b.category_id = $filter_category";
}

if (!empty($search)) {
    $count_query .= " AND (b.title LIKE '%$search%' OR b.author LIKE '%$search%' OR c.name LIKE '%$search%')";
}

$count_result = mysqli_query($conn, $count_query);
$total_books = mysqli_fetch_assoc($count_result)['total'];
$total_pages = ceil($total_books / $books_per_page);

// Query untuk mengambil buku dengan pagination
$books_query = "SELECT b.*, c.name as category_name FROM books b 
                LEFT JOIN categories c ON b.category_id = c.id WHERE 1=1";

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
    <title>Beranda - Perpustakaan Online</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F8FAFC;
        }

        /* Animations */
        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-up {
            animation: fadeUp 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        /* Book Card Premium */
        .book-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .book-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        
        .book-cover-wrapper img {
            transition: transform 0.5s ease;
        }
        .book-card:hover .book-cover-wrapper img {
            transform: scale(1.05);
        }

        /* Hero Pattern */
        .hero-section {
            background-color: #0F172A;
            background-image: radial-gradient(at 0% 0%, hsla(253,16%,7%,1) 0, transparent 50%), radial-gradient(at 50% 0%, hsla(225,39%,30%,1) 0, transparent 50%), radial-gradient(at 100% 0%, hsla(339,49%,30%,1) 0, transparent 50%);
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 8px; }
        ::-webkit-scrollbar-track { background: #f1f1f1; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    </style>
</head>

<body class="text-slate-800 antialiased min-h-screen flex flex-col">

    <?php require_once 'assets/navbar.php'; ?>

    <div class="hero-section text-white pt-24 pb-20 relative overflow-hidden">
        <div class="absolute top-10 left-10 text-7xl opacity-5 animate-pulse">📖</div>
        <div class="absolute bottom-10 right-10 text-8xl opacity-5 animate-bounce">📚</div>

        <div class="container mx-auto px-4 text-center relative z-10 animate-fade-up">
            <span class="inline-block py-1 px-3 rounded-full bg-indigo-500/20 border border-indigo-400/30 text-indigo-300 text-sm font-semibold mb-4 backdrop-blur-sm">
                Perpustakaan Digital Masa Depan
            </span>
            <h1 class="text-5xl md:text-6xl font-extrabold mb-6 leading-tight tracking-tight">
                Jelajahi Dunia<br />
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-400 to-cyan-400">Tanpa Batas</span>
            </h1>
            <p class="text-lg md:text-xl text-slate-300 mb-10 max-w-2xl mx-auto leading-relaxed">
                Ribuan buku dari berbagai kategori siap menemani hari-harimu. Baca kapan saja, di mana saja, dengan akses mudah.
            </p>
            <div class="flex flex-col sm:flex-row justify-center items-center gap-4">
                <a href="subscription.php" class="w-full sm:w-auto bg-white text-slate-900 px-8 py-3.5 rounded-full font-bold hover:bg-slate-50 transform hover:-translate-y-1 transition shadow-lg shadow-white/10 flex items-center justify-center gap-2">
                    <span>🚀</span> Lihat Paket Premium
                </a>
                <a href="#browse-books" class="w-full sm:w-auto px-8 py-3.5 rounded-full font-bold border border-slate-600 hover:bg-slate-800 hover:border-slate-500 transition flex items-center justify-center gap-2 text-slate-300 hover:text-white">
                    <span>🔍</span> Cari Buku
                </a>
            </div>
        </div>
    </div>

    <main class="flex-grow container mx-auto px-4 py-12" id="browse-books">
        
        <?php if (mysqli_num_rows($free_books_result) > 0): ?>
            <section class="mb-16 animate-fade-up">
                <div class="flex items-end justify-between mb-8 border-b border-slate-200 pb-4">
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <span class="text-2xl">🎁</span>
                            <h2 class="text-2xl font-bold text-slate-900">Buku Gratis</h2>
                        </div>
                        <p class="text-slate-500 text-sm">Bacaan berkualitas tanpa biaya sepeserpun.</p>
                    </div>
                    <a href="free-books.php" class="text-sm font-semibold text-indigo-600 hover:text-indigo-800 flex items-center gap-1 group transition-colors">
                        Lihat Semua <span class="group-hover:translate-x-1 transition-transform">→</span>
                    </a>
                </div>

                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-6">
                    <?php while ($book = mysqli_fetch_assoc($free_books_result)):
                        $is_favorited = $user_id ? isFavorited($conn, $user_id, $book['id']) : false;
                    ?>
                        <div class="book-card group relative bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden flex flex-col">
                            <div class="book-cover-wrapper relative w-full aspect-[2/3] overflow-hidden bg-slate-100">
                                <?php if ($book['cover_image'] && file_exists('uploads/covers/' . $book['cover_image'])): ?>
                                    <img src="uploads/covers/<?php echo htmlspecialchars($book['cover_image']); ?>" 
                                         alt="<?php echo htmlspecialchars($book['title']); ?>"
                                         class="w-full h-full object-cover">
                                <?php else: ?>
                                    <div class="w-full h-full flex flex-col items-center justify-center bg-slate-200 text-slate-400">
                                        <span class="text-4xl mb-2">📗</span>
                                        <span class="text-xs font-bold">Cover</span>
                                    </div>
                                <?php endif; ?>
                                <div class="absolute top-2 right-2 bg-emerald-500 text-white text-[10px] font-bold px-2 py-1 rounded-full shadow-md z-10 uppercase tracking-wide">
                                    Gratis
                                </div>
                            </div>
                            
                            <div class="p-3 flex-grow flex flex-col">
                                <span class="text-[10px] font-bold text-indigo-500 uppercase tracking-wide mb-1 block">
                                    <?php echo htmlspecialchars($book['category_name']); ?>
                                </span>
                                <h3 class="font-bold text-slate-800 text-sm leading-tight mb-1 line-clamp-2 group-hover:text-indigo-600 transition-colors">
                                    <?php echo htmlspecialchars($book['title']); ?>
                                </h3>
                                <p class="text-xs text-slate-500 mb-4 line-clamp-1">
                                    <?php echo htmlspecialchars($book['author']); ?>
                                </p>
                                
                                <div class="mt-auto flex gap-2">
                                    <?php if ($user_id): ?>
                                        <button onclick="toggleFavorite(<?php echo $book['id']; ?>, this)"
                                                class="w-8 h-8 flex items-center justify-center rounded-lg bg-slate-50 text-slate-400 hover:bg-pink-50 hover:text-pink-500 transition-colors <?php echo $is_favorited ? 'text-pink-500 bg-pink-50' : ''; ?>"
                                                data-favorited="<?php echo $is_favorited ? 'true' : 'false'; ?>">
                                            <span class="text-sm"><?php echo $is_favorited ? '❤️' : '🤍'; ?></span>
                                        </button>
                                    <?php endif; ?>
                                    <a href="book-detail.php?id=<?php echo $book['id']; ?>" class="flex-1 bg-slate-900 text-white text-xs font-bold rounded-lg flex items-center justify-center hover:bg-indigo-600 transition-colors">
                                        Baca
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>
            </section>
        <?php endif; ?>

        <div class="bg-white rounded-2xl shadow-lg shadow-slate-200/50 border border-slate-100 p-6 mb-12 animate-fade-up" style="animation-delay: 0.1s;">
            <div class="flex flex-col md:flex-row items-center justify-between gap-6">
                <div class="w-full md:w-auto">
                    <h3 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                        <span>🔍</span> Cari Buku Favoritmu
                    </h3>
                    <p class="text-slate-500 text-sm mt-1">Gunakan filter untuk hasil yang lebih spesifik</p>
                </div>
                <form method="GET" action="#browse-books" class="w-full md:flex-1 flex flex-col md:flex-row gap-3">
                    <div class="flex-1 relative">
                        <input type="text" name="search" placeholder="Judul, penulis, atau kata kunci..." 
                               value="<?php echo htmlspecialchars($search); ?>"
                               class="w-full pl-11 pr-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition text-slate-700">
                        <svg class="w-5 h-5 text-slate-400 absolute left-4 top-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <div class="relative min-w-[200px]">
                        <select name="category" class="w-full pl-11 pr-10 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition text-slate-700 appearance-none cursor-pointer">
                            <option value="0">Semua Kategori</option>
                            <?php
                            mysqli_data_seek($categories_result, 0);
                            while ($cat = mysqli_fetch_assoc($categories_result)):
                            ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo $filter_category == $cat['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                        <svg class="w-5 h-5 text-slate-400 absolute left-4 top-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"></path></svg>
                        <svg class="w-4 h-4 text-slate-400 absolute right-4 top-4 pointer-events-none" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path></svg>
                    </div>
                    <button type="submit" class="bg-indigo-600 text-white px-8 py-3 rounded-xl font-bold hover:bg-indigo-700 transition shadow-md shadow-indigo-200">
                        Cari
                    </button>
                </form>
            </div>
        </div>

        <section class="animate-fade-up" style="animation-delay: 0.2s;">
            <div class="flex items-center justify-between mb-8 pb-4 border-b border-slate-200">
                <div>
                    <h2 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
                        <span>📚</span> Semua Koleksi
                    </h2>
                </div>
                <?php if ($total_books > 0): ?>
                    <span class="bg-indigo-50 text-indigo-700 px-3 py-1 rounded-full text-xs font-bold">
                        <?php echo $total_books; ?> Buku
                    </span>
                <?php endif; ?>
            </div>

            <?php if (mysqli_num_rows($books_result) > 0): ?>
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-6 mb-12">
                    <?php while ($book = mysqli_fetch_assoc($books_result)):
                        $is_favorited = $user_id ? isFavorited($conn, $user_id, $book['id']) : false;
                    ?>
                        <div class="book-card group relative bg-white rounded-2xl border border-slate-100 shadow-sm overflow-hidden flex flex-col">
                            <div class="book-cover-wrapper relative w-full aspect-[2/3] overflow-hidden bg-slate-100">
                                <?php if ($book['cover_image'] && file_exists('uploads/covers/' . $book['cover_image'])): ?>
                                    <img src="uploads/covers/<?php echo htmlspecialchars($book['cover_image']); ?>" 
                                         alt="<?php echo htmlspecialchars($book['title']); ?>"
                                         class="w-full h-full object-cover">
                                <?php else: ?>
                                    <div class="w-full h-full flex flex-col items-center justify-center bg-slate-200 text-slate-400">
                                        <span class="text-4xl mb-2">📘</span>
                                        <span class="text-xs font-bold">Cover</span>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="absolute top-2 right-2 px-2 py-1 rounded-lg text-[10px] font-bold shadow-sm z-10 
                                    <?php echo $book['is_free'] ? 'bg-emerald-500 text-white' : 'bg-white/90 backdrop-blur text-indigo-600'; ?>">
                                    <?php echo $book['is_free'] ? 'GRATIS' : formatRupiah($book['price']); ?>
                                </div>
                            </div>
                            
                            <div class="p-3 flex-grow flex flex-col">
                                <span class="text-[10px] font-bold text-indigo-500 uppercase tracking-wide mb-1 block">
                                    <?php echo htmlspecialchars($book['category_name']); ?>
                                </span>
                                <h3 class="font-bold text-slate-800 text-sm leading-tight mb-1 line-clamp-2 group-hover:text-indigo-600 transition-colors">
                                    <?php echo htmlspecialchars($book['title']); ?>
                                </h3>
                                <p class="text-xs text-slate-500 mb-4 line-clamp-1">
                                    <?php echo htmlspecialchars($book['author']); ?>
                                </p>
                                
                                <div class="mt-auto flex gap-2">
                                    <?php if ($user_id): ?>
                                        <button onclick="toggleFavorite(<?php echo $book['id']; ?>, this)"
                                                class="w-8 h-8 flex items-center justify-center rounded-lg bg-slate-50 text-slate-400 hover:bg-pink-50 hover:text-pink-500 transition-colors <?php echo $is_favorited ? 'text-pink-500 bg-pink-50' : ''; ?>"
                                                data-favorited="<?php echo $is_favorited ? 'true' : 'false'; ?>">
                                            <span class="text-sm"><?php echo $is_favorited ? '❤️' : '🤍'; ?></span>
                                        </button>
                                    <?php endif; ?>
                                    <a href="book-detail.php?id=<?php echo $book['id']; ?>" class="flex-1 bg-slate-900 text-white text-xs font-bold rounded-lg flex items-center justify-center hover:bg-indigo-600 transition-colors">
                                        Detail
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>

                <?php if ($total_pages > 1): ?>
                    <div class="flex justify-center gap-2">
                        <?php 
                        $url_params = "?";
                        if($filter_category) $url_params .= "category=$filter_category&";
                        if($search) $url_params .= "search=".urlencode($search)."&";
                        
                        // Previous
                        if ($page > 1): ?>
                            <a href="<?php echo $url_params; ?>page=<?php echo $page-1; ?>#browse-books" class="w-10 h-10 flex items-center justify-center rounded-xl bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 hover:border-indigo-300 hover:text-indigo-600 transition">←</a>
                        <?php endif; ?>

                        <?php
                        $start = max(1, $page - 2);
                        $end = min($total_pages, $page + 2);
                        
                        for ($i = $start; $i <= $end; $i++): 
                        ?>
                            <a href="<?php echo $url_params; ?>page=<?php echo $i; ?>#browse-books" 
                               class="w-10 h-10 flex items-center justify-center rounded-xl font-bold transition
                               <?php echo $i == $page ? 'bg-indigo-600 text-white shadow-lg shadow-indigo-200' : 'bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 hover:text-indigo-600'; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($page < $total_pages): ?>
                            <a href="<?php echo $url_params; ?>page=<?php echo $page+1; ?>#browse-books" class="w-10 h-10 flex items-center justify-center rounded-xl bg-white border border-slate-200 text-slate-600 hover:bg-slate-50 hover:border-indigo-300 hover:text-indigo-600 transition">→</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <div class="bg-white rounded-3xl border-2 border-dashed border-slate-200 p-16 text-center max-w-2xl mx-auto">
                    <div class="w-24 h-24 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-6 text-4xl">
                        📭
                    </div>
                    <h3 class="text-xl font-bold text-slate-800 mb-2">Tidak Ada Buku Ditemukan</h3>
                    <p class="text-slate-500 mb-6">Kami tidak dapat menemukan buku yang cocok dengan pencarian Anda. Coba kata kunci lain atau reset filter.</p>
                    <a href="index.php" class="inline-flex items-center px-6 py-2.5 bg-slate-900 text-white rounded-xl font-semibold hover:bg-indigo-600 transition">
                        Reset Pencarian
                    </a>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <footer class="bg-white border-t border-slate-200 pt-16 pb-8 mt-auto">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8 mb-12">
                <div class="col-span-1 md:col-span-2">
                    <div class="flex items-center gap-2 mb-4">
                        <span class="text-2xl">📚</span>
                        <span class="text-xl font-bold text-slate-800">LitBook</span>
                    </div>
                    <p class="text-slate-500 leading-relaxed max-w-sm">
                        Platform perpustakaan digital modern yang menyediakan akses mudah ke ribuan buku berkualitas untuk meningkatkan literasi Indonesia.
                    </p>
                </div>
                <div>
                    <h4 class="font-bold text-slate-800 mb-4">Navigasi</h4>
                    <ul class="space-y-2 text-sm text-slate-500">
                        <li><a href="#" class="hover:text-indigo-600 transition">Beranda</a></li>
                        <li><a href="subscription.php" class="hover:text-indigo-600 transition">Langganan</a></li>
                        <li><a href="#" class="hover:text-indigo-600 transition">Tentang Kami</a></li>
                    </ul>
                </div>
                <div>
                    <h4 class="font-bold text-slate-800 mb-4">Bantuan</h4>
                    <ul class="space-y-2 text-sm text-slate-500">
                        <li><a href="#" class="hover:text-indigo-600 transition">Pusat Bantuan</a></li>
                        <li><a href="#" class="hover:text-indigo-600 transition">Syarat & Ketentuan</a></li>
                        <li><a href="#" class="hover:text-indigo-600 transition">Kebijakan Privasi</a></li>
                    </ul>
                </div>
            </div>
            <div class="border-t border-slate-100 pt-8 text-center text-sm text-slate-400">
                <p>&copy; <?php echo date('Y'); ?> LitBook Library. All rights reserved.</p>
            </div>
        </div>
    </footer>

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
                            button.classList.add('text-pink-500', 'bg-pink-50');
                            button.classList.remove('text-slate-400', 'bg-slate-50');
                            button.dataset.favorited = 'true';
                        } else {
                            heartIcon.textContent = '🤍';
                            button.classList.remove('text-pink-500', 'bg-pink-50');
                            button.classList.add('text-slate-400', 'bg-slate-50');
                            button.dataset.favorited = 'false';
                        }

                        // Animation Pulse
                        button.classList.add('scale-110');
                        setTimeout(() => button.classList.remove('scale-110'), 200);

                        showNotification(data.message, 'success');
                    } else {
                        if (data.message && data.message.toLowerCase().includes('login')) {
                            window.location.href = 'login.php';
                        } else {
                            showNotification(data.message || 'Terjadi kesalahan', 'error');
                        }
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    showNotification('Terjadi kesalahan koneksi', 'error');
                });
        }

        function showNotification(message, type) {
            // Hapus notifikasi lama jika ada
            const existing = document.querySelector('.fixed-notification');
            if (existing) existing.remove();

            const notification = document.createElement('div');
            notification.className = `fixed-notification fixed top-24 right-4 px-6 py-3 rounded-xl shadow-xl text-white font-bold text-sm z-50 transform transition-all duration-300 translate-y-4 opacity-0 flex items-center gap-2 ${type === 'success' ? 'bg-emerald-500' : 'bg-rose-500'}`;
            notification.innerHTML = `<span>${type === 'success' ? '✅' : '⚠️'}</span> ${message}`;
            
            document.body.appendChild(notification);

            // Animate In
            requestAnimationFrame(() => {
                notification.classList.remove('translate-y-4', 'opacity-0');
            });

            // Remove after 3s
            setTimeout(() => {
                notification.classList.add('translate-y-4', 'opacity-0');
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }
    </script>
</body>
</html>