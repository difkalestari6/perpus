<?php
session_start();
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = getUserId();
$favorite_books = getUserFavoriteBooks($conn, $user_id);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buku Favorit Saya - Perpustakaan Online</title>
    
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

        @keyframes fadeOut {
            from { opacity: 1; transform: scale(1); }
            to { opacity: 0; transform: scale(0.9); }
        }

        /* Book Card Premium Hover */
        .book-card-premium {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .book-card-premium:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        
        .book-cover-img {
            transition: transform 0.5s ease;
        }
        .book-card-premium:hover .book-cover-img {
            transform: scale(1.05);
        }

        /* Remove Button Hover */
        .btn-remove:hover {
            background-color: #FEF2F2; /* red-50 */
            color: #EF4444; /* red-500 */
            border-color: #FECACA; /* red-200 */
        }
    </style>
</head>
<body class="text-slate-800 antialiased min-h-screen flex flex-col">

    <?php include 'assets/navbar.php'; ?>

    <main class="flex-grow container mx-auto px-4 py-8">
        
        <div class="max-w-7xl mx-auto mb-6 animate-fade-up">
            <a href="index.php" class="inline-flex items-center text-slate-500 hover:text-indigo-600 font-medium transition group">
                <div class="w-8 h-8 rounded-full bg-white border border-slate-200 flex items-center justify-center mr-2 group-hover:border-indigo-200 group-hover:bg-indigo-50 transition shadow-sm">
                    <svg class="w-4 h-4 transform group-hover:-translate-x-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                </div>
                Kembali ke Beranda
            </a>
        </div>

        <div class="text-center mb-12 animate-fade-up">
            <div class="inline-flex items-center justify-center p-3 bg-pink-50 rounded-2xl mb-4">
                <span class="text-4xl">❤️</span>
            </div>
            <h1 class="text-4xl md:text-5xl font-extrabold text-slate-900 mb-4 tracking-tight">
                Buku <span class="text-transparent bg-clip-text bg-gradient-to-r from-pink-500 to-rose-600">Favorit</span>
            </h1>
            <p class="text-lg text-slate-500 max-w-2xl mx-auto">
                Koleksi buku yang Anda simpan untuk dibaca nanti. <br>
                Total: <span class="font-bold text-slate-800 bg-slate-100 px-2 py-0.5 rounded-lg"><?php echo count($favorite_books); ?></span> buku tersimpan.
            </p>
        </div>

        <div class="max-w-7xl mx-auto animate-fade-up" style="animation-delay: 0.1s;">
            <?php if (empty($favorite_books)): ?>
                <div class="bg-white rounded-3xl border-2 border-dashed border-slate-200 p-16 text-center max-w-2xl mx-auto">
                    <div class="w-24 h-24 bg-pink-50 rounded-full flex items-center justify-center mx-auto mb-6 animate-pulse">
                        <svg class="w-10 h-10 text-pink-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"></path></svg>
                    </div>
                    <h3 class="text-2xl font-bold text-slate-800 mb-2">Belum Ada Favorit</h3>
                    <p class="text-slate-500 mb-8 max-w-md mx-auto">
                        Anda belum menambahkan buku ke daftar favorit. Temukan buku menarik dan tekan ikon hati untuk menyimpannya.
                    </p>
                    <a href="index.php" class="inline-flex items-center px-8 py-3.5 bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-xl font-bold hover:shadow-lg hover:scale-105 transition transform">
                        <span>🔍</span>
                        <span class="ml-2">Jelajahi Buku</span>
                    </a>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-8">
                    <?php foreach ($favorite_books as $book): ?>
                        
                        <div class="book-card book-card-premium group relative flex flex-col bg-white rounded-2xl p-3 border border-slate-100 shadow-sm" id="book-card-<?php echo $book['id']; ?>">
                            
                            <div class="relative w-full aspect-[2/3] rounded-xl overflow-hidden mb-4 bg-slate-100 shadow-inner">
                                <?php if ($book['cover_image'] && file_exists('uploads/covers/' . $book['cover_image'])): ?>
                                    <img src="uploads/covers/<?php echo htmlspecialchars($book['cover_image']); ?>" 
                                         alt="<?php echo htmlspecialchars($book['title']); ?>"
                                         class="book-cover-img w-full h-full object-cover">
                                <?php else: ?>
                                    <div class="w-full h-full flex flex-col items-center justify-center bg-slate-200 text-slate-400">
                                        <span class="text-4xl mb-2"><?php echo $book['is_free'] ? '📗' : '📘'; ?></span>
                                        <span class="text-xs font-bold">Cover</span>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="absolute top-2 right-2 px-2 py-1 rounded-lg text-[10px] font-bold shadow-sm z-10 
                                    <?php echo $book['is_free'] ? 'bg-emerald-500 text-white' : 'bg-white/90 backdrop-blur text-indigo-600'; ?>">
                                    <?php echo $book['is_free'] ? 'GRATIS' : 'PREMIUM'; ?>
                                </div>
                            </div>

                            <div class="flex-grow flex flex-col px-1">
                                <h3 class="font-bold text-slate-800 text-lg leading-tight mb-1 line-clamp-2 group-hover:text-pink-600 transition-colors">
                                    <?php echo htmlspecialchars($book['title']); ?>
                                </h3>
                                <p class="text-sm text-slate-500 mb-4 line-clamp-1">
                                    <?php echo htmlspecialchars($book['author']); ?>
                                </p>
                                
                                <div class="mt-auto flex gap-2">
                                    <button onclick="toggleFavorite(<?php echo $book['id']; ?>, this)"
                                            class="btn-remove w-10 h-10 flex items-center justify-center rounded-xl bg-pink-50 text-pink-500 border border-pink-100 transition-colors duration-200"
                                            title="Hapus dari Favorit">
                                        <svg class="w-5 h-5 fill-current" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"/></svg>
                                    </button>
                                    
                                    <a href="book-detail.php?id=<?php echo $book['id']; ?>" 
                                       class="flex-1 bg-slate-900 text-white rounded-xl font-bold text-sm flex items-center justify-center hover:bg-indigo-600 transition-colors shadow-md">
                                        Lihat
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <footer class="bg-white border-t border-slate-200 mt-auto">
        <div class="container mx-auto px-4 py-8">
            <div class="text-center text-slate-500 text-sm">
                <p>&copy; <?php echo date('Y'); ?> Perpustakaan Online. Hak Cipta Dilindungi.</p>
            </div>
        </div>
    </footer>

    <script>
        function toggleFavorite(bookId, button) {
            const formData = new FormData();
            formData.append('book_id', bookId);

            // Tambahkan efek loading sementara
            button.innerHTML = '<svg class="animate-spin h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>';
            button.disabled = true;

            fetch('toggle-favorite.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Cari elemen kartu buku
                    const card = button.closest('.book-card');
                    
                    // Animasi Fade Out (CSS sudah disiapkan)
                    card.style.transition = "all 0.5s ease";
                    card.style.opacity = "0";
                    card.style.transform = "scale(0.9)";
                    
                    setTimeout(() => {
                        card.remove();
                        // Cek jika habis, reload untuk tampilkan empty state
                        const remaining = document.querySelectorAll('.book-card').length;
                        if (remaining === 0) {
                            location.reload();
                        }
                    }, 500);

                    showNotification('Buku dihapus dari favorit', 'success');
                } else {
                    // Balikin tombol jika gagal
                    button.disabled = false;
                    button.innerHTML = '<svg class="w-5 h-5 fill-current" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"/></svg>';
                    showNotification(data.message || 'Gagal menghapus', 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Terjadi kesalahan koneksi', 'error');
                button.disabled = false;
            });
        }

        function showNotification(message, type) {
            // Hapus notifikasi lama jika ada
            const existing = document.querySelector('.fixed-notification');
            if (existing) existing.remove();

            const notification = document.createElement('div');
            notification.className = `fixed-notification fixed top-24 right-4 px-6 py-3 rounded-xl shadow-xl text-white font-bold text-sm z-50 transform transition-all duration-300 translate-y-4 opacity-0 flex items-center gap-2 ${type === 'success' ? 'bg-emerald-500' : 'bg-rose-500'}`;
            notification.innerHTML = `<span>${type === 'success' ? '💔' : '⚠️'}</span> ${message}`;
            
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