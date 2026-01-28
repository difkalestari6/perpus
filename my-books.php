<?php
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = getUserId();

// ==========================================
// BAGIAN LOGIKA (TIDAK DIUBAH SAMA SEKALI)
// ==========================================

// Cek langganan aktif
$active_sub_query = "SELECT us.*, sp.name as plan_name FROM user_subscriptions us 
                      JOIN subscription_plans sp ON us.plan_id = sp.id 
                      WHERE us.user_id = ? AND us.is_active = 1 AND us.end_date > NOW() 
                      ORDER BY us.end_date DESC LIMIT 1";
$stmt = mysqli_prepare($conn, $active_sub_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$active_sub_result = mysqli_stmt_get_result($stmt);
$active_subscription = mysqli_fetch_assoc($active_sub_result);

// Buku yang sudah dibeli
$purchased_books = "SELECT b.*, bp.purchased_at FROM book_purchases bp 
                    JOIN books b ON bp.book_id = b.id 
                    WHERE bp.user_id = ? 
                    ORDER BY bp.purchased_at DESC";
$stmt = mysqli_prepare($conn, $purchased_books);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$purchased_result = mysqli_stmt_get_result($stmt);

$subscription = getUserSubscription($conn, $user_id);
$remaining_days = getSubscriptionRemainingDays($conn, $user_id);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perpustakaan Pribadi - Buku Saya</title>
    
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

        /* Book Card Styles */
        .book-card-premium {
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }
        .book-card-premium:hover {
            transform: translateY(-8px);
            box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
        }
        .book-image-wrapper {
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            transition: transform 0.4s ease;
        }
        .book-card-premium:hover .book-image-wrapper {
            transform: scale(1.02);
        }
    </style>
</head>
<body class="text-slate-800 antialiased min-h-screen flex flex-col">

    <?php include 'assets/navbar.php'; ?>

    <main class="flex-grow container mx-auto px-4 py-8">
        
        <div class="max-w-7xl mx-auto mb-6 animate-fade-up">
            <a href="index.php" class="inline-flex items-center text-slate-500 hover:text-indigo-600 font-medium transition group">
                <div class="w-8 h-8 rounded-full bg-white border border-slate-200 flex items-center justify-center mr-2 group-hover:border-indigo-200 group-hover:bg-indigo-50 transition">
                    <svg class="w-4 h-4 transform group-hover:-translate-x-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                </div>
                Kembali ke Beranda
            </a>
        </div>

        <div class="text-center mb-12 animate-fade-up">
            <h1 class="text-4xl md:text-5xl font-extrabold text-slate-900 mb-4 tracking-tight">
                Koleksi <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-600 to-purple-600">Pribadi</span>
            </h1>
            <p class="text-lg text-slate-500 max-w-2xl mx-auto">
                Kelola langganan dan baca buku favorit Anda kapan saja.
            </p>
        </div>

        <div class="max-w-4xl mx-auto mb-16 animate-fade-up" style="animation-delay: 0.1s;">
            <?php if ($active_subscription): ?>
                <div class="relative overflow-hidden rounded-3xl bg-slate-900 p-8 md:p-10 shadow-2xl text-white border border-slate-800">
                    <div class="absolute inset-0 bg-gradient-to-br from-indigo-600/30 to-purple-600/30 opacity-50"></div>
                    <div class="absolute top-0 right-0 -mt-10 -mr-10 w-64 h-64 bg-indigo-500 rounded-full blur-[80px] opacity-20"></div>
                    <div class="absolute bottom-0 left-0 -mb-10 -ml-10 w-64 h-64 bg-purple-500 rounded-full blur-[80px] opacity-20"></div>
                    
                    <div class="relative z-10 flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
                        <div>
                            <div class="flex items-center gap-2 mb-3">
                                <span class="bg-yellow-400/20 text-yellow-300 border border-yellow-400/30 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider flex items-center gap-1">
                                    <svg class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/></svg>
                                    Premium
                                </span>
                            </div>
                            <h2 class="text-3xl font-bold mb-1 tracking-tight"><?php echo htmlspecialchars($active_subscription['plan_name']); ?></h2>
                            <p class="text-slate-300 text-sm">Nikmati akses tanpa batas ke seluruh konten.</p>
                        </div>
                        
                        <div class="text-left md:text-right">
                            <p class="text-xs text-slate-400 uppercase tracking-wider mb-1">Berlaku Hingga</p>
                            <p class="text-2xl font-mono font-bold tracking-tight text-white">
                                <?php echo date('d M Y', strtotime($active_subscription['end_date'])); ?>
                            </p>
                            <div class="mt-2 flex items-center md:justify-end gap-2 text-xs text-emerald-400 font-medium bg-emerald-400/10 px-3 py-1 rounded-lg w-fit md:ml-auto">
                                <span class="relative flex h-2 w-2">
                                  <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                  <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                                </span>
                                Status Aktif
                            </div>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="relative overflow-hidden rounded-3xl bg-white border border-slate-200 p-8 shadow-xl">
                    <div class="absolute top-0 right-0 w-32 h-32 bg-indigo-50 rounded-full blur-2xl -mr-16 -mt-16"></div>
                    <div class="relative z-10 flex flex-col md:flex-row items-center justify-between gap-6">
                        <div class="flex items-center gap-5">
                            <div class="w-16 h-16 bg-gradient-to-br from-indigo-500 to-purple-600 rounded-2xl flex items-center justify-center text-3xl shadow-lg shrink-0 text-white">
                                👑
                            </div>
                            <div>
                                <h3 class="text-xl font-bold text-slate-900">Upgrade ke Premium</h3>
                                <p class="text-slate-500 mt-1">Buka kunci akses tak terbatas ke semua koleksi buku terbaik kami.</p>
                            </div>
                        </div>
                        <a href="subscription.php" class="whitespace-nowrap px-8 py-3.5 bg-slate-900 text-white rounded-xl font-bold hover:bg-slate-800 transition transform hover:-translate-y-1 shadow-lg shadow-slate-900/20">
                            Lihat Paket →
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div class="animate-fade-up" style="animation-delay: 0.2s;">
            <div class="flex items-center justify-between mb-8 pb-4 border-b border-slate-200">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-indigo-100 rounded-lg flex items-center justify-center text-indigo-600">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                    </div>
                    <div>
                        <h2 class="text-xl font-bold text-slate-800">Koleksi Buku</h2>
                        <p class="text-xs text-slate-500">Daftar buku yang Anda miliki</p>
                    </div>
                </div>
                <span class="bg-white text-slate-700 px-4 py-1.5 rounded-full text-sm font-bold border border-slate-200 shadow-sm">
                    <?php echo mysqli_num_rows($purchased_result); ?> Item
                </span>
            </div>

            <?php if (mysqli_num_rows($purchased_result) > 0): ?>
                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-8">
                    <?php while ($book = mysqli_fetch_assoc($purchased_result)): ?>
                        <div class="book-card-premium group relative flex flex-col bg-white rounded-2xl p-3 border border-slate-100 shadow-sm">
                            
                            <div class="book-image-wrapper relative w-full aspect-[2/3] rounded-xl overflow-hidden mb-4 bg-slate-100">
                                <?php if ($book['cover_image'] && file_exists('uploads/covers/' . $book['cover_image'])): ?>
                                    <img src="uploads/covers/<?php echo htmlspecialchars($book['cover_image']); ?>" 
                                         alt="<?php echo htmlspecialchars($book['title']); ?>"
                                         class="w-full h-full object-cover">
                                <?php else: ?>
                                    <div class="w-full h-full flex flex-col items-center justify-center bg-slate-200 text-slate-400">
                                        <svg class="w-12 h-12 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                        <span class="text-xs font-medium">No Cover</span>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="absolute top-2 right-2 bg-white/90 backdrop-blur text-indigo-600 p-1.5 rounded-full shadow-md z-10" title="Terverifikasi Milik Anda">
                                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                                </div>
                            </div>

                            <div class="flex-grow flex flex-col px-2">
                                <h3 class="font-bold text-slate-800 text-lg leading-tight mb-1 line-clamp-2 group-hover:text-indigo-600 transition-colors">
                                    <?php echo htmlspecialchars($book['title']); ?>
                                </h3>
                                <p class="text-sm text-slate-500 mb-4 line-clamp-1">
                                    <?php echo htmlspecialchars($book['author']); ?>
                                </p>
                                
                                <div class="mt-auto">
                                    <div class="flex items-center justify-between text-xs text-slate-400 mb-3 pt-3 border-t border-slate-50">
                                        <span>Tanggal Beli</span>
                                        <span class="font-medium text-slate-600"><?php echo date('d/m/y', strtotime($book['purchased_at'])); ?></span>
                                    </div>
                                    
                                    <a href="book-detail.php?id=<?php echo $book['id']; ?>" 
                                       class="block w-full text-center bg-slate-900 text-white py-2.5 rounded-lg font-bold text-sm hover:bg-indigo-600 transition-colors duration-300 shadow-md hover:shadow-lg">
                                        Baca Buku
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endwhile; ?>
                </div>
            <?php else: ?>
                <div class="bg-white rounded-3xl border border-dashed border-slate-300 p-16 text-center max-w-2xl mx-auto">
                    <div class="w-24 h-24 bg-indigo-50 rounded-full flex items-center justify-center mx-auto mb-6">
                        <svg class="w-10 h-10 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                    </div>
                    <h3 class="text-2xl font-bold text-slate-800 mb-2">Belum Ada Koleksi</h3>
                    <p class="text-slate-500 mb-8 max-w-md mx-auto">
                        Anda belum memiliki buku apapun di perpustakaan pribadi. Mulai petualangan membaca Anda sekarang!
                    </p>
                    <a href="index.php" class="inline-flex items-center px-6 py-3 bg-indigo-600 text-white rounded-xl font-semibold hover:bg-indigo-700 transition shadow-lg shadow-indigo-600/20">
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        Cari Buku Menarik
                    </a>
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

</body>
</html>