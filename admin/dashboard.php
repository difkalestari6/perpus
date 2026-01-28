<?php
session_start();
require_once '../config.php';
require_once '../functions.php';

if (!isAdmin()) {
    redirect('../login.php');
}

// ==========================================
// BAGIAN LOGIKA (TIDAK DIUBAH SAMA SEKALI)
// ==========================================

// Statistik
$total_books_query = "SELECT COUNT(*) as total FROM books";
$total_books = mysqli_fetch_assoc(mysqli_query($conn, $total_books_query))['total'];

$total_users_query = "SELECT COUNT(*) as total FROM users WHERE role = 'user'";
$total_users = mysqli_fetch_assoc(mysqli_query($conn, $total_users_query))['total'];

$total_transactions_query = "SELECT COUNT(*) as total, SUM(amount) as revenue FROM transactions WHERE status = 'completed'";
$transactions_data = mysqli_fetch_assoc(mysqli_query($conn, $total_transactions_query));

$active_subscriptions_query = "SELECT COUNT(*) as total FROM user_subscriptions WHERE is_active = 1 AND end_date > NOW()";
$active_subscriptions = mysqli_fetch_assoc(mysqli_query($conn, $active_subscriptions_query))['total'];

// Transaksi terbaru
$recent_transactions = "SELECT t.*, u.username FROM transactions t 
                        JOIN users u ON t.user_id = u.id 
                        ORDER BY t.id DESC LIMIT 10";
$recent_trans_result = mysqli_query($conn, $recent_transactions);

// Data untuk chart aktivitas - Hitung transaksi 7 hari terakhir
$chart_labels = array();
$chart_data = array();
$chart_amounts = array();

for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $day_name = date('D', strtotime($date)); // Mon, Tue, Wed, dst

    // Hitung jumlah transaksi di hari tersebut
    $count_query = "SELECT COUNT(*) as total, SUM(amount) as total_amount FROM transactions 
                    WHERE DATE(created_at) = '$date' 
                    AND status = 'completed'";
    $count_result = mysqli_query($conn, $count_query);
    $count_data = mysqli_fetch_assoc($count_result);

    $chart_labels[] = $day_name;
    $chart_data[] = (int)$count_data['total'];
    $chart_amounts[] = (float)($count_data['total_amount'] ?? 0);
}

// Hitung persentase perubahan dari minggu lalu
$this_week_query = "SELECT COUNT(*) as total FROM transactions 
                    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
                    AND status = 'completed'";
$this_week_result = mysqli_query($conn, $this_week_query);
$this_week_count = mysqli_fetch_assoc($this_week_result)['total'];

$last_week_query = "SELECT COUNT(*) as total FROM transactions 
                    WHERE created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
                    AND created_at < DATE_SUB(NOW(), INTERVAL 7 DAY)
                    AND status = 'completed'";
$last_week_result = mysqli_query($conn, $last_week_query);
$last_week_count = mysqli_fetch_assoc($last_week_result)['total'];

// Hitung persentase
$percentage_change = 0;
if ($last_week_count > 0) {
    $percentage_change = (($this_week_count - $last_week_count) / $last_week_count) * 100;
}
$percentage_display = abs(round($percentage_change));
$is_increase = $percentage_change >= 0;
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Modern</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F3F4F6;
        }

        /* Smooth Fade In Animation */
        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-enter {
            animation: fadeIn 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            opacity: 0;
            /* Start hidden */
        }

        /* Custom Scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: #CBD5E1;
            border-radius: 10px;
        }

        ::-webkit-scrollbar-thumb:hover {
            background: #94A3B8;
        }

        /* Glass Effect Helper */
        .glass-panel {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(255, 255, 255, 0.5);
        }

        /* Sidebar Active State styling */
        .nav-link.active {
            background: linear-gradient(90deg, #4F46E5 0%, #6366F1 100%);
            color: white;
            box-shadow: 0 4px 12px rgba(79, 70, 229, 0.3);
        }
    </style>
</head>

<body class="text-slate-800 antialiased h-screen flex overflow-hidden">

    <?php include 'nav.php'; ?>

    <main class="flex-1 overflow-y-auto">

        <div class="p-4 bg-indigo-800 border-t border-slate-800">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-gradient-to-tr from-indigo-500 to-purple-500 flex items-center justify-center text-white font-bold text-sm shadow-lg">
                    <?php echo $admin_initial; ?>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-semibold text-white truncate"><?php echo htmlspecialchars($admin_name); ?></p>
                    <p class="text-xs text-slate-400">Administrator</p>
                </div>
                <a href="../logout.php" class="text-slate-400 hover:text-red-400 transition" title="Logout">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                </a>
            </div>
        </div>

    <main class="flex-1 overflow-y-auto bg-[#F8FAFC]">

        <header class="sticky top-0 z-10 bg-white/80 backdrop-blur-md border-b border-slate-200 px-8 py-5 flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Overview</h1>
                <p class="text-sm text-slate-500 mt-0.5"><?php echo date('l, d F Y'); ?> • Halo, <?php echo htmlspecialchars($admin_name); ?> 👋</p>
            </div>
            <a href="../index.php" class="flex items-center gap-2 px-5 py-2.5 text-sm font-semibold text-indigo-600 bg-indigo-50 hover:bg-indigo-100 rounded-full transition-colors border border-indigo-100">
                <span>Lihat Website</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" />
                </svg>
            </a>
        </header>

        <div class="p-8 max-w-7xl mx-auto space-y-8">

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 hover:shadow-lg transition-all duration-300 group animate-enter" style="animation-delay: 0.1s">
                    <div class="flex justify-between items-start mb-4">
                        <div class="p-3 bg-blue-50 text-blue-600 rounded-xl group-hover:bg-blue-600 group-hover:text-white transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-green-100 text-green-700">Available</span>
                    </div>
                    <h3 class="text-3xl font-bold text-slate-800 mb-1"><?php echo $total_books; ?></h3>
                    <p class="text-sm text-slate-500 font-medium">Total Buku</p>
                </div>

                <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 hover:shadow-lg transition-all duration-300 group animate-enter" style="animation-delay: 0.2s">
                    <div class="flex justify-between items-start mb-4">
                        <div class="p-3 bg-purple-50 text-purple-600 rounded-xl group-hover:bg-purple-600 group-hover:text-white transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-100 text-blue-700">Members</span>
                    </div>
                    <h3 class="text-3xl font-bold text-slate-800 mb-1"><?php echo $total_users; ?></h3>
                    <p class="text-sm text-slate-500 font-medium">Pengguna Terdaftar</p>
                </div>

                <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100 hover:shadow-lg transition-all duration-300 group animate-enter" style="animation-delay: 0.3s">
                    <div class="flex justify-between items-start mb-4">
                        <div class="p-3 bg-orange-50 text-orange-600 rounded-xl group-hover:bg-orange-600 group-hover:text-white transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" />
                            </svg>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-orange-100 text-orange-700">Premium</span>
                    </div>
                    <h3 class="text-3xl font-bold text-slate-800 mb-1"><?php echo $active_subscriptions; ?></h3>
                    <p class="text-sm text-slate-500 font-medium">Langganan Aktif</p>
                </div>

                <div class="bg-gradient-to-br from-indigo-600 to-purple-700 rounded-2xl p-6 shadow-lg shadow-indigo-500/30 text-white animate-enter" style="animation-delay: 0.4s">
                    <div class="flex justify-between items-start mb-4">
                        <div class="p-3 bg-white/20 backdrop-blur-sm rounded-xl">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-white/20 backdrop-blur-sm border border-white/10">+Revenue</span>
                    </div>
                    <h3 class="text-2xl font-bold mb-1 tracking-tight"><?php echo formatRupiah($transactions_data['revenue'] ?? 0); ?></h3>
                    <p class="text-sm text-indigo-100 font-medium opacity-90">Total Pendapatan</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

                <div class="lg:col-span-2 bg-white rounded-2xl p-6 shadow-sm border border-slate-100 animate-enter" style="animation-delay: 0.5s">
                    <div class="flex items-center justify-between mb-6">
                        <div>
                            <h2 class="text-lg font-bold text-slate-800">Analisis Transaksi</h2>
                            <p class="text-sm text-slate-500">Performa penjualan 7 hari terakhir</p>
                        </div>
                        <div class="text-right">
                            <?php if ($this_week_count > 0 || $last_week_count > 0): ?>
                                <span class="inline-flex items-center text-sm font-semibold <?php echo $is_increase ? 'text-green-600' : 'text-red-600'; ?>">
                                    <?php echo $is_increase ? '↑' : '↓'; ?> <?php echo $percentage_display; ?>%
                                </span>
                                <p class="text-xs text-slate-400">vs minggu lalu</p>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="relative h-[320px] w-full">
                        <canvas id="activityChart"></canvas>
                    </div>
                </div>

                <div class="space-y-6 animate-enter" style="animation-delay: 0.6s">
                    <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100">
                        <h3 class="text-sm font-bold text-slate-800 uppercase tracking-wider mb-4">Quick Actions</h3>
                        <div class="space-y-3">
                            <a href="books.php" class="flex items-center justify-between p-4 rounded-xl border border-slate-100 hover:border-indigo-200 hover:bg-indigo-50 hover:shadow-sm transition-all group">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-indigo-100 flex items-center justify-center text-indigo-600 group-hover:bg-indigo-600 group-hover:text-white transition-colors">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                                        </svg>
                                    </div>
                                    <span class="font-semibold text-slate-600 group-hover:text-indigo-700">Tambah Buku</span>
                                </div>
                                <svg class="w-5 h-5 text-slate-300 group-hover:text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </a>

                            <a href="users.php" class="flex items-center justify-between p-4 rounded-xl border border-slate-100 hover:border-purple-200 hover:bg-purple-50 hover:shadow-sm transition-all group">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-purple-100 flex items-center justify-center text-purple-600 group-hover:bg-purple-600 group-hover:text-white transition-colors">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                                        </svg>
                                    </div>
                                    <span class="font-semibold text-slate-600 group-hover:text-purple-700">User Baru</span>
                                </div>
                                <svg class="w-5 h-5 text-slate-300 group-hover:text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </a>
                        </div>
                    </div>

                    <div class="bg-gradient-to-b from-slate-800 to-slate-900 rounded-2xl p-6 text-white shadow-xl">
                        <div class="flex items-center justify-between mb-6">
                            <div class="flex items-center gap-2">
                                <span class="relative flex h-3 w-3">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-green-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-3 w-3 bg-green-500"></span>
                                </span>
                                <h3 class="font-bold text-sm">System Live</h3>
                            </div>
                            <span class="text-xs text-slate-400 bg-slate-700 px-2 py-1 rounded">v1.0</span>
                        </div>
                        <div class="space-y-4">
                            <div class="flex justify-between text-sm border-b border-slate-700 pb-2">
                                <span class="text-slate-400">Server Time</span>
                                <span class="font-mono"><?php echo date('H:i'); ?> WIB</span>
                            </div>
                            <div class="flex justify-between text-sm border-b border-slate-700 pb-2">
                                <span class="text-slate-400">Database</span>
                                <span class="text-green-400 font-medium">Connected</span>
                            </div>
                            <div class="flex justify-between text-sm">
                                <span class="text-slate-400">Total Transaksi</span>
                                <span class="font-mono"><?php echo $transactions_data['total']; ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden animate-enter" style="animation-delay: 0.7s">
                <div class="p-6 border-b border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-slate-800">Transaksi Terbaru</h2>
                        <p class="text-sm text-slate-500">Monitoring real-time transaksi masuk</p>
                    </div>
                    <a href="transactions.php" class="inline-flex items-center justify-center px-4 py-2 text-sm font-medium text-indigo-600 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition-colors">
                        Lihat Semua Data
                        <svg class="w-4 h-4 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3" />
                        </svg>
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50/50 border-b border-slate-200 text-xs uppercase tracking-wider text-slate-500 font-semibold">
                                <th class="px-6 py-4">ID</th>
                                <th class="px-6 py-4">User</th>
                                <th class="px-6 py-4">Produk</th>
                                <th class="px-6 py-4">Nominal</th>
                                <th class="px-6 py-4">Status</th>
                                <th class="px-6 py-4 text-right">Waktu</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <?php $no = 1;
                            while ($trans = mysqli_fetch_assoc($recent_trans_result)): ?>
                                <tr class="hover:bg-slate-50 transition-colors duration-150">
                                    <td class="px-6 py-5 text-slate-400 font-mono">#<?php echo $no++; ?></td>
                                    <td class="px-6 py-5">
                                        <div class="flex items-center gap-3">
                                            <div class="w-9 h-9 rounded-full bg-gradient-to-br from-indigo-500 to-purple-500 flex items-center justify-center text-white text-xs font-bold shadow-sm">
                                                <?php echo strtoupper(substr($trans['username'], 0, 1)); ?>
                                            </div>
                                            <div class="font-semibold text-slate-700"><?php echo htmlspecialchars($trans['username']); ?></div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-5">
                                        <?php if ($trans['type'] == 'book'): ?>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium bg-purple-50 text-purple-700 border border-purple-100">
                                                <span>📚</span> Buku
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium bg-amber-50 text-amber-700 border border-amber-100">
                                                <span>⭐</span> Langganan
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-5 font-bold text-slate-700">
                                        <?php echo formatRupiah($trans['amount']); ?>
                                    </td>
                                    <td class="px-6 py-5">
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-emerald-100 text-emerald-800 ring-1 ring-emerald-600/20">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            <?php echo ucfirst($trans['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-5 text-right text-slate-500 text-xs">
                                        <?php echo date('d M Y', strtotime($trans['created_at'])); ?><br>
                                        <span class="text-slate-400"><?php echo date('H:i', strtotime($trans['created_at'])); ?></span>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </main>

    <script>
        // Data dari PHP
        const chartLabels = <?php echo json_encode($chart_labels); ?>;
        const chartData = <?php echo json_encode($chart_data); ?>;
        const chartAmounts = <?php echo json_encode($chart_amounts); ?>;

        function formatRupiah(amount) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(amount);
        }

        // Setup Chart Modern
        const ctx = document.getElementById('activityChart').getContext('2d');

        // Buat Gradient
        let gradient = ctx.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, 'rgba(79, 70, 229, 0.4)'); // Indigo Start
        gradient.addColorStop(1, 'rgba(79, 70, 229, 0.0)'); // Transparent End

        const activityChart = new Chart(ctx, {
            type: 'line', // Ganti ke Line Chart untuk tampilan modern area
            data: {
                labels: chartLabels,
                datasets: [{
                    label: 'Transaksi',
                    data: chartData,
                    backgroundColor: gradient,
                    borderColor: '#4F46E5', // Indigo 600
                    borderWidth: 3,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#4F46E5',
                    pointBorderWidth: 3,
                    pointRadius: 5,
                    pointHoverRadius: 7,
                    fill: true, // Mengisi area bawah garis
                    tension: 0.4 // Membuat garis melengkung halus (bezier)
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        backgroundColor: '#1E293B',
                        padding: 12,
                        titleFont: {
                            family: 'Plus Jakarta Sans',
                            size: 13
                        },
                        bodyFont: {
                            family: 'Plus Jakarta Sans',
                            size: 12
                        },
                        displayColors: false,
                        cornerRadius: 8,
                        callbacks: {
                            label: function(context) {
                                const index = context.dataIndex;
                                return [
                                    context.raw + ' Transaksi',
                                    'Total: ' + formatRupiah(chartAmounts[index])
                                ];
                            }
                        }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        grid: {
                            color: '#F1F5F9',
                            borderDash: [5, 5]
                        },
                        ticks: {
                            font: {
                                family: 'Plus Jakarta Sans'
                            },
                            stepSize: 1
                        },
                        border: {
                            display: false
                        }
                    },
                    x: {
                        grid: {
                            display: false
                        },
                        ticks: {
                            font: {
                                family: 'Plus Jakarta Sans'
                            }
                        },
                        border: {
                            display: false
                        }
                    }
                },
                interaction: {
                    intersect: false,
                    mode: 'index'
                }
            }
        });
    </script>
</body>

</html>