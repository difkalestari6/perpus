<?php
// Path ke config.php di parent directory
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../functions.php'; // Pastikan functions diload

// Cek login admin
if (!isAdmin()) {
    redirect('../login.php');
}

// ==========================================
// BAGIAN LOGIKA (TIDAK DIUBAH SAMA SEKALI)
// ==========================================

// Get download history
$query = "SELECT 
            bd.id,
            bd.downloaded_at,
            bd.download_token,
            bd.user_ip,
            u.full_name,
            u.email,
            u.username,
            b.title as book_title,
            b.author
          FROM book_downloads bd
          JOIN users u ON bd.user_id = u.id
          JOIN books b ON bd.book_id = b.id
          ORDER BY bd.downloaded_at DESC
          LIMIT 100";

$result = mysqli_query($conn, $query);

// Get statistics
$stats_query = "SELECT 
                  COUNT(DISTINCT user_id) as total_users,
                  COUNT(*) as total_downloads,
                  COUNT(DISTINCT book_id) as total_books
                FROM book_downloads";
$stats_result = mysqli_query($conn, $stats_query);
$stats = mysqli_fetch_assoc($stats_result);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitor Download - Admin Pustaka</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F8FAFC;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fadeIn {
            animation: fadeIn 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        /* Sidebar Link Active State */
        .nav-link.active {
            background: linear-gradient(90deg, #4F46E5 0%, #6366F1 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar { width: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #CBD5E1; border-radius: 10px; }
    </style>
</head>

<body class="text-slate-800 antialiased h-screen flex overflow-hidden">

    <?php include 'nav.php'; ?>

    <main class="flex-1 overflow-y-auto">

        <div class="p-4 bg-indigo-800 border-b border-slate-200">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-gradient-to-tr from-indigo-500 to-purple-500 flex items-center justify-center text-white font-bold text-sm shadow-lg">
                    <?php echo $admin_initial; ?>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-semibold text-white truncate"><?php echo htmlspecialchars($admin_name); ?></p>
                    <p class="text-xs text-slate-400">Administrator</p>
                </div>
                <a href="../logout.php" class="text-slate-400 hover:text-red-400 transition" title="Logout">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
                </a>
            </div>
        </div>

    <main class="flex-1 overflow-y-auto bg-[#F8FAFC]">
        <header class="sticky top-0 z-10 bg-white/80 backdrop-blur-md border-b border-slate-200 px-8 py-5 flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Monitor Download 📥</h1>
                <p class="text-sm text-slate-500 mt-1">Tracking aktivitas download untuk keamanan dan audit.</p>
            </div>
            
            <div class="flex items-center space-x-3">
                <a href="../index.php" class="px-4 py-2 text-sm font-medium text-indigo-600 bg-indigo-50 border border-indigo-100 rounded-lg hover:bg-indigo-100 transition">
                    🌐 Lihat Website
                </a>
            </div>
        </header>

        <div class="p-8 max-w-7xl mx-auto space-y-8">
            
            <div class="animate-fadeIn bg-amber-50 border-l-4 border-amber-500 text-amber-800 p-4 rounded-lg shadow-sm flex items-start gap-3">
                <svg class="w-6 h-6 text-amber-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <div>
                    <strong class="font-bold block">Catatan Keamanan</strong>
                    <span class="text-sm opacity-90">Setiap download tercatat dengan <i>watermark personal</i> user. File yang dibagikan secara ilegal dapat dilacak kembali ke pemilik aslinya.</span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 animate-fadeIn" style="animation-delay: 0.1s">
                <div class="bg-gradient-to-br from-indigo-600 to-blue-600 rounded-2xl p-6 shadow-lg shadow-indigo-500/30 text-white">
                    <div class="flex items-center gap-4 mb-2">
                        <div class="p-3 bg-white/20 rounded-xl backdrop-blur-sm">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-indigo-100">Total Download</p>
                            <h3 class="text-2xl font-bold"><?php echo number_format($stats['total_downloads']); ?></h3>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100">
                    <div class="flex items-center gap-4 mb-2">
                        <div class="p-3 bg-blue-50 text-blue-600 rounded-xl">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-slate-500">User Mengunduh</p>
                            <h3 class="text-2xl font-bold text-slate-800"><?php echo number_format($stats['total_users']); ?></h3>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100">
                    <div class="flex items-center gap-4 mb-2">
                        <div class="p-3 bg-purple-50 text-purple-600 rounded-xl">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-slate-500">Judul Buku</p>
                            <h3 class="text-2xl font-bold text-slate-800"><?php echo number_format($stats['total_books']); ?></h3>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden animate-fadeIn" style="animation-delay: 0.2s">
                <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                    <div>
                        <h3 class="font-bold text-slate-800 text-lg">Riwayat Download Terakhir</h3>
                        <p class="text-sm text-slate-500">100 aktivitas download terbaru</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500 border-b border-slate-200">
                                <th class="px-6 py-4 font-semibold">Waktu</th>
                                <th class="px-6 py-4 font-semibold">User</th>
                                <th class="px-6 py-4 font-semibold">Buku</th>
                                <th class="px-6 py-4 font-semibold">IP Address</th>
                                <th class="px-6 py-4 font-semibold">Secure Token</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <?php while ($row = mysqli_fetch_assoc($result)): 
                                $initial = strtoupper(substr($row['username'], 0, 1));
                            ?>
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="px-6 py-4 text-slate-500 text-xs whitespace-nowrap">
                                        <?php echo date('d M Y', strtotime($row['downloaded_at'])); ?><br>
                                        <span class="font-bold"><?php echo date('H:i:s', strtotime($row['downloaded_at'])); ?></span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-full bg-gradient-to-br from-slate-500 to-slate-600 flex items-center justify-center text-white text-xs font-bold shadow-sm shrink-0">
                                                <?php echo $initial; ?>
                                            </div>
                                            <div>
                                                <div class="font-bold text-slate-800"><?php echo htmlspecialchars($row['full_name']); ?></div>
                                                <div class="text-slate-400 text-xs"><?php echo htmlspecialchars($row['email']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-2">
                                            <div class="p-1.5 bg-indigo-50 rounded text-indigo-600">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                                            </div>
                                            <div>
                                                <div class="font-bold text-slate-800 text-sm"><?php echo htmlspecialchars($row['book_title']); ?></div>
                                                <div class="text-slate-500 text-xs italic">Oleh: <?php echo htmlspecialchars($row['author']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-mono font-medium bg-slate-100 text-slate-600 border border-slate-200">
                                            <?php echo htmlspecialchars($row['user_ip']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-mono font-medium bg-emerald-50 text-emerald-700 border border-emerald-100" title="<?php echo htmlspecialchars($row['download_token']); ?>">
                                            <?php echo substr($row['download_token'], 0, 16); ?>...
                                        </span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>

</body>
</html>