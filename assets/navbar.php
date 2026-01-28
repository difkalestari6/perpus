<?php
// Get notification count if user is logged in
$unread_notification_count = 0;
if (isset($_SESSION['user_id']) && function_exists('isLoggedIn') && isLoggedIn()) {
    $unread_notification_count = getUnreadNotificationCount($_SESSION['user_id']);
}
?>

<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
    body {
        font-family: 'Plus Jakarta Sans', sans-serif;
    }

    .glass-nav {
        background: rgba(255, 255, 255, 0.85);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        border-bottom: 1px solid rgba(226, 232, 240, 0.6);
    }

    /* Smooth Dropdown Animation */
    .group:hover .group-hover\:visible {
        visibility: visible;
        opacity: 1;
        transform: translateY(0);
    }

    .dropdown-menu {
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        transform: translateY(10px);
    }

    /* Hide scrollbar for notification list */
    .no-scrollbar::-webkit-scrollbar {
        display: none;
    }

    .no-scrollbar {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }
</style>

<nav class="glass-nav sticky top-0 z-50 transition-all duration-300">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-20">

            <a href="index.php" class="flex items-center gap-3 group">
                <div class="relative w-10 h-10 flex items-center justify-center bg-gradient-to-br from-indigo-600 to-blue-500 rounded-xl shadow-lg shadow-indigo-500/20 group-hover:scale-105 transition-transform duration-300">
                    <img src="logo/logo.png" alt="LitBook" class="w-6 h-6 object-contain brightness-0 invert" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                    <svg style="display:none;" class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                </div>
                <span class="text-xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-slate-800 to-slate-600">LitBook</span>
            </a>

            <div class="flex items-center gap-2 md:gap-6">

                <?php if (function_exists('isLoggedIn') && isLoggedIn()): ?>

                    <div class="hidden md:flex items-center gap-1">
                        <a href="reading-history.php" class="px-4 py-2 text-sm font-medium text-slate-600 hover:text-yellow-600 hover:bg-yellow-50 rounded-full transition-all flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            Riwayat
                        </a>
                        <a href="my-books.php" class="px-4 py-2 text-sm font-medium text-slate-600 hover:text-indigo-600 hover:bg-indigo-50 rounded-full transition-all flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                            Buku Saya
                        </a>
                        <a href="my-favorites.php" class="px-4 py-2 text-sm font-medium text-slate-600 hover:text-pink-600 hover:bg-pink-50 rounded-full transition-all flex items-center gap-2">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" />
                            </svg>
                            Favorit
                        </a>
                        <a href="subscription.php" class="ml-2 px-5 py-2.5 text-sm font-bold text-white bg-slate-900 hover:bg-indigo-600 rounded-full shadow-md hover:shadow-lg transition-all transform hover:-translate-y-0.5 flex items-center gap-2">
                            <svg class="w-4 h-4 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                            </svg>
                            Langganan
                        </a>
                    </div>

                    <div class="h-6 w-px bg-slate-200 hidden md:block"></div>

                    <div class="relative group">
                        <button class="relative p-2 text-slate-500 hover:text-indigo-600 hover:bg-slate-100 rounded-full transition-all">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>

                            <?php if ($unread_notification_count > 0): ?>
                                <span class="absolute top-1.5 right-1.5 flex h-2.5 w-2.5">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-red-500 border-2 border-white"></span>
                                </span>
                            <?php endif; ?>
                        </button>

                        <div class="dropdown-menu absolute right-0 mt-4 w-80 bg-white rounded-2xl shadow-xl ring-1 ring-slate-900/5 invisible opacity-0 group-hover:visible group-hover:opacity-100 origin-top-right z-50">
                            <div class="p-4 border-b border-slate-50 flex justify-between items-center bg-slate-50/50 rounded-t-2xl">
                                <h3 class="font-bold text-slate-800 text-sm">Notifikasi</h3>
                                <a href="notifications.php" class="text-xs font-semibold text-indigo-600 hover:text-indigo-700">Lihat Semua</a>
                            </div>

                            <div class="max-h-64 overflow-y-auto no-scrollbar p-2">
                                <?php if ($unread_notification_count > 0): ?>
                                    <?php
                                    $recent_notifications = getUserNotifications($_SESSION['user_id'], 3, true);
                                    foreach ($recent_notifications as $notif):
                                    ?>
                                        <a href="notifications.php" class="block p-3 rounded-xl hover:bg-slate-50 transition-colors mb-1">
                                            <div class="flex gap-3">
                                                <div class="mt-1 w-2 h-2 rounded-full bg-indigo-500 shrink-0"></div>
                                                <div>
                                                    <p class="text-sm font-medium text-slate-700 line-clamp-2 leading-snug">
                                                        <?php echo htmlspecialchars($notif['title']); ?>
                                                    </p>
                                                    <p class="text-xs text-slate-400 mt-1">
                                                        <?php echo timeAgo($notif['created_at']); ?>
                                                    </p>
                                                </div>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="py-8 text-center">
                                        <p class="text-3xl mb-2">🔕</p>
                                        <p class="text-sm text-slate-500">Tidak ada notifikasi baru</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <div class="relative group">
                        <button class="flex items-center gap-3 pl-2 pr-1 py-1 rounded-full hover:bg-slate-100 transition-all border border-transparent hover:border-slate-200">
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

                            <div class="w-9 h-9 rounded-full bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center text-white font-bold text-sm shadow-md">
                                <?php echo $initial; ?>
                            </div>

                            <div class="hidden md:block text-left mr-1">
                                <p class="text-sm font-bold text-slate-700 leading-none max-w-[100px] truncate"><?php echo htmlspecialchars($display_name); ?></p>
                                <p class="text-[10px] text-slate-500 font-medium leading-none mt-1">
                                    <?php echo (isset($_SESSION['role']) && $_SESSION['role'] === 'admin') ? 'Administrator' : 'Member'; ?>
                                </p>
                            </div>

                            <svg class="w-4 h-4 text-slate-400 hidden md:block" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div class="dropdown-menu absolute right-0 mt-2 w-56 bg-white rounded-2xl shadow-xl ring-1 ring-slate-900/5 invisible opacity-0 group-hover:visible group-hover:opacity-100 origin-top-right z-50 overflow-hidden">
                            <div class="px-4 py-4 bg-slate-50 border-b border-slate-100 md:hidden">
                                <p class="text-sm font-bold text-slate-800 truncate"><?php echo htmlspecialchars($display_name); ?></p>
                            </div>

                            <div class="p-2">
                                <a href="profile.php" class="flex items-center gap-3 px-3 py-2.5 text-sm font-medium text-slate-600 hover:text-indigo-600 hover:bg-indigo-50 rounded-xl transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                    Edit Profil
                                </a>
                                <a href="my-books.php" class="md:hidden flex items-center gap-3 px-3 py-2.5 text-sm font-medium text-slate-600 hover:text-indigo-600 hover:bg-indigo-50 rounded-xl transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                    </svg>
                                    Buku Saya
                                </a>
                                <div class="my-1 border-t border-slate-100"></div>
                                <a href="logout.php" class="flex items-center gap-3 px-3 py-2.5 text-sm font-medium text-red-600 hover:bg-red-50 rounded-xl transition-colors">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                                    </svg>
                                    Keluar
                                </a>
                            </div>
                        </div>
                    </div>

                <?php else: ?>
                    <div class="flex items-center gap-3">
                        <a href="login.php" class="px-5 py-2.5 text-sm font-bold text-slate-600 hover:text-indigo-600 transition-colors">
                            Masuk
                        </a>
                        <a href="register.php" class="px-6 py-2.5 text-sm font-bold text-white bg-slate-900 hover:bg-indigo-600 rounded-full shadow-lg hover:shadow-xl transition-all transform hover:-translate-y-0.5">
                            Daftar Sekarang
                        </a>
                    </div>
                <?php endif; ?>

            </div>
        </div>
    </div>
</nav>