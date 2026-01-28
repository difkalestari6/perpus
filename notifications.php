<?php
session_start();
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = $_SESSION['user_id'];

// Handle mark as read
if (isset($_GET['mark_read']) && isset($_GET['id'])) {
    $notification_id = (int)$_GET['id'];
    markNotificationAsRead($notification_id, $user_id);
    redirect('notifications.php');
}

// Handle mark all as read
if (isset($_GET['mark_all_read'])) {
    markAllNotificationsAsRead($user_id);
    redirect('notifications.php');
}

// Get notifications
$notifications = getUserNotifications($user_id, 50);
$unread_count = getUnreadNotificationCount($user_id);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi - Perpustakaan Online</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F8FAFC;
        }
        /* Smooth Fade In */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-in {
            animation: fadeIn 0.4s ease-out;
        }
    </style>
</head>

<body class="text-slate-800">
    <?php require_once 'assets/navbar.php'; ?>

    <div class="container mx-auto px-4 py-8">
        <div class="max-w-3xl mx-auto">
            
            <div class="mb-8">
                <a href="index.php" class="inline-flex items-center text-slate-500 hover:text-indigo-600 font-medium transition mb-4">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    Kembali ke Beranda
                </a>

                <div class="flex flex-col md:flex-row justify-between items-end md:items-center gap-4 bg-white p-6 rounded-2xl shadow-sm border border-slate-100">
                    <div>
                        <h1 class="text-2xl font-bold text-slate-800 flex items-center gap-2">
                            🔔 Notifikasi
                            <?php if ($unread_count > 0): ?>
                                <span class="bg-red-500 text-white text-xs font-bold px-2 py-1 rounded-full animate-pulse">
                                    <?php echo $unread_count; ?> Baru
                                </span>
                            <?php endif; ?>
                        </h1>
                        <p class="text-slate-500 text-sm mt-1">
                            Pantau aktivitas terbaru perpustakaan Anda di sini.
                        </p>
                    </div>
                    
                    <?php if ($unread_count > 0): ?>
                        <a href="notifications.php?mark_all_read=1"
                           class="flex items-center gap-2 px-4 py-2 bg-indigo-50 text-indigo-600 rounded-xl hover:bg-indigo-100 transition text-sm font-semibold border border-indigo-100">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                            </svg>
                            Tandai Semua Dibaca
                        </a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="space-y-4">
                <?php if (empty($notifications)): ?>
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-16 text-center animate-fade-in">
                        <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mx-auto mb-4">
                            <span class="text-4xl">🔕</span>
                        </div>
                        <h3 class="text-lg font-bold text-slate-800 mb-1">Belum Ada Notifikasi</h3>
                        <p class="text-slate-500 text-sm">Saat ini belum ada update terbaru untuk Anda.</p>
                        <a href="index.php" class="inline-flex mt-6 px-6 py-2.5 bg-indigo-600 text-white rounded-xl hover:bg-indigo-700 transition font-medium text-sm shadow-lg shadow-indigo-500/30">
                            Jelajahi Buku
                        </a>
                    </div>
                <?php else: ?>
                    
                    <?php foreach ($notifications as $notif): ?>
                        <div class="group relative bg-white rounded-2xl p-5 border border-slate-100 transition-all duration-300 hover:shadow-lg hover:border-indigo-100 animate-fade-in
                                    <?php echo !$notif['is_read'] ? 'bg-gradient-to-r from-indigo-50/40 to-white' : ''; ?>">
                            
                            <?php if (!$notif['is_read']): ?>
                                <span class="absolute top-5 right-5 w-3 h-3 bg-red-500 rounded-full border-2 border-white shadow-sm"></span>
                            <?php endif; ?>

                            <div class="flex gap-5">
                                <div class="flex-shrink-0">
                                    <?php if ($notif['book_id'] && $notif['cover_image']): ?>
                                        <a href="book-detail.php?id=<?php echo $notif['book_id']; ?>" class="block overflow-hidden rounded-lg shadow-sm w-16 h-24">
                                            <img src="uploads/covers/<?php echo htmlspecialchars($notif['cover_image']); ?>"
                                                 class="w-full h-full object-cover transform group-hover:scale-105 transition duration-500">
                                        </a>
                                    <?php else: ?>
                                        <div class="w-16 h-24 bg-gradient-to-br from-slate-100 to-slate-200 rounded-lg flex items-center justify-center text-2xl shadow-inner">
                                            📚
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <div class="flex-1 flex flex-col justify-center">
                                    <div class="pr-6"> <div class="flex items-center gap-2 mb-1">
                                            <?php if ($notif['type'] == 'new_book'): ?>
                                                <span class="px-2 py-0.5 bg-emerald-100 text-emerald-700 rounded text-[10px] font-bold uppercase tracking-wider">Buku Baru</span>
                                            <?php else: ?>
                                                <span class="px-2 py-0.5 bg-blue-100 text-blue-700 rounded text-[10px] font-bold uppercase tracking-wider">Info</span>
                                            <?php endif; ?>
                                            
                                            <span class="text-xs text-slate-400">• <?php echo timeAgo($notif['created_at']); ?></span>
                                        </div>

                                        <h3 class="font-bold text-slate-800 text-base mb-1 group-hover:text-indigo-600 transition">
                                            <?php echo htmlspecialchars($notif['title']); ?>
                                        </h3>
                                        
                                        <p class="text-slate-600 text-sm leading-relaxed line-clamp-2">
                                            <?php echo $notif['message']; ?>
                                        </p>
                                    </div>

                                    <div class="flex items-center gap-3 mt-3">
                                        <?php if ($notif['book_id']): ?>
                                            <a href="book-detail.php?id=<?php echo $notif['book_id']; ?>"
                                               class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 flex items-center gap-1">
                                                Lihat Buku 
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor">
                                                    <path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd" />
                                                </svg>
                                            </a>
                                        <?php endif; ?>

                                        <?php if (!$notif['is_read']): ?>
                                            <a href="notifications.php?mark_read=1&id=<?php echo $notif['id']; ?>"
                                               class="text-xs font-medium text-slate-400 hover:text-slate-600 flex items-center gap-1 ml-auto hover:bg-slate-100 px-2 py-1 rounded transition">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                                </svg>
                                                Tandai dibaca
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
        </div>
    </div>

</body>
</html>