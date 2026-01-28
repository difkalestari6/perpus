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

// Inisialisasi variabel
$success = '';
$error = '';

// Handle Actions FIRST (sebelum query data)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'update_status') {
        $transaction_id = (int)$_POST['transaction_id'];
        $new_status = sanitize($_POST['new_status']);

        if (in_array($new_status, ['pending', 'completed', 'failed'])) {
            $update_query = "UPDATE transactions SET status = ? WHERE id = ?";
            $update_stmt = mysqli_prepare($conn, $update_query);
            mysqli_stmt_bind_param($update_stmt, "si", $new_status, $transaction_id);

            if (mysqli_stmt_execute($update_stmt)) {
                $success = "Status transaksi berhasil diupdate!";
            } else {
                $error = "Gagal mengupdate status transaksi!";
            }
        } else {
            $error = "Status tidak valid!";
        }
    }
}

// Pagination
$limit = 15;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Filter & Search
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$type_filter = isset($_GET['type']) ? sanitize($_GET['type']) : '';
$status_filter = isset($_GET['status']) ? sanitize($_GET['status']) : '';
$date_from = isset($_GET['date_from']) ? sanitize($_GET['date_from']) : '';
$date_to = isset($_GET['date_to']) ? sanitize($_GET['date_to']) : '';

// Build query
$where = array();
$params = array();
$types = "";

if (!empty($search)) {
    $where[] = "u.username LIKE ?";
    $search_param = "%$search%";
    $params[] = $search_param;
    $types .= "s";
}

if (!empty($type_filter)) {
    $where[] = "t.type = ?";
    $params[] = $type_filter;
    $types .= "s";
}

if (!empty($status_filter)) {
    $where[] = "t.status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

if (!empty($date_from)) {
    $where[] = "DATE(t.created_at) >= ?";
    $params[] = $date_from;
    $types .= "s";
}

if (!empty($date_to)) {
    $where[] = "DATE(t.created_at) <= ?";
    $params[] = $date_to;
    $types .= "s";
}

$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Count total
$count_query = "SELECT COUNT(*) as total FROM transactions t 
                JOIN users u ON t.user_id = u.id 
                $where_clause";
$count_stmt = mysqli_prepare($conn, $count_query);
if (!empty($params)) {
    mysqli_stmt_bind_param($count_stmt, $types, ...$params);
}
mysqli_stmt_execute($count_stmt);
$total_transactions = mysqli_fetch_assoc(mysqli_stmt_get_result($count_stmt))['total'];
$total_pages = ceil($total_transactions / $limit);

// Get transactions with details
$query = "SELECT t.*, u.username, u.email 
          FROM transactions t 
          JOIN users u ON t.user_id = u.id 
          $where_clause 
          ORDER BY t.created_at DESC 
          LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = mysqli_prepare($conn, $query);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$transactions_result = mysqli_stmt_get_result($stmt);

// Statistics
$stats_query = "SELECT 
    COUNT(*) as total_count,
    SUM(amount) as total_revenue,
    SUM(CASE WHEN type = 'book' THEN amount ELSE 0 END) as book_revenue,
    SUM(CASE WHEN type = 'subscription' THEN amount ELSE 0 END) as subscription_revenue,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_count,
    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
    SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_count
FROM transactions t 
JOIN users u ON t.user_id = u.id 
$where_clause";

$stats_stmt = mysqli_prepare($conn, $stats_query);
if (!empty($where)) {
    // Remove limit and offset parameters
    $stats_types = substr($types, 0, -2);
    $stats_params = array_slice($params, 0, -2);
    if (!empty($stats_params)) {
        mysqli_stmt_bind_param($stats_stmt, $stats_types, ...$stats_params);
    }
}
mysqli_stmt_execute($stats_stmt);
$stats = mysqli_fetch_assoc(mysqli_stmt_get_result($stats_stmt));

// Pastikan stats tidak null
if (!$stats) {
    $stats = array(
        'total_count' => 0,
        'total_revenue' => 0,
        'book_revenue' => 0,
        'subscription_revenue' => 0,
        'completed_count' => 0,
        'pending_count' => 0,
        'failed_count' => 0
    );
}

// Get transaction detail for modal
$transaction_detail = null;
if (isset($_GET['detail'])) {
    $detail_id = (int)$_GET['detail'];
    $detail_query = "SELECT t.*, u.username, u.email, u.full_name 
                     FROM transactions t 
                     JOIN users u ON t.user_id = u.id 
                     WHERE t.id = ?";
    $detail_stmt = mysqli_prepare($conn, $detail_query);
    mysqli_stmt_bind_param($detail_stmt, "i", $detail_id);
    mysqli_stmt_execute($detail_stmt);
    $transaction_detail = mysqli_fetch_assoc(mysqli_stmt_get_result($detail_stmt));

    if ($transaction_detail) {
        // Get item details based on type
        if ($transaction_detail['type'] === 'book') {
            $item_query = "SELECT b.title, b.author, b.price 
                           FROM book_purchases bp 
                           JOIN books b ON bp.book_id = b.id 
                           WHERE bp.id = ?";
            $item_stmt = mysqli_prepare($conn, $item_query);
            mysqli_stmt_bind_param($item_stmt, "i", $transaction_detail['reference_id']);
            mysqli_stmt_execute($item_stmt);
            $transaction_detail['item'] = mysqli_fetch_assoc(mysqli_stmt_get_result($item_stmt));
        } else {
            $item_query = "SELECT sp.name, sp.duration_days, us.start_date, us.end_date 
                           FROM user_subscriptions us 
                           JOIN subscription_plans sp ON us.plan_id = sp.id 
                           WHERE us.id = ?";
            $item_stmt = mysqli_prepare($conn, $item_query);
            mysqli_stmt_bind_param($item_stmt, "i", $transaction_detail['reference_id']);
            mysqli_stmt_execute($item_stmt);
            $transaction_detail['item'] = mysqli_fetch_assoc(mysqli_stmt_get_result($item_stmt));
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Transaksi - Admin Pustaka</title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F8FAFC;
        }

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
        ::-webkit-scrollbar {
            width: 6px;
        }

        ::-webkit-scrollbar-track {
            background: transparent;
        }

        ::-webkit-scrollbar-thumb {
            background: #CBD5E1;
            border-radius: 10px;
        }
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
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                </a>
            </div>
        </div>

    <main class="flex-1 overflow-y-auto bg-[#F8FAFC]">
        <header class="sticky top-0 z-10 bg-white/80 backdrop-blur-md border-b border-slate-200 px-8 py-5 flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">Laporan Transaksi 💰</h1>
                <p class="text-sm text-slate-500 mt-1">Pantau arus kas dan riwayat pembelian secara real-time.</p>
            </div>

            <div class="flex items-center space-x-3">
                <a href="../index.php" class="px-4 py-2 text-sm font-medium text-indigo-600 bg-indigo-50 border border-indigo-100 rounded-lg hover:bg-indigo-100 transition">
                    🌐 Lihat Website
                </a>
            </div>
        </header>

        <div class="p-8 max-w-7xl mx-auto space-y-8">

            <?php if ($success): ?>
                <div class="animate-fadeIn bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 p-4 rounded-lg shadow-sm flex items-center justify-between">
                    <div class="flex items-center">
                        <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span class="font-medium"><?php echo $success; ?></span>
                    </div>
                    <button onclick="this.parentElement.style.display='none'" class="text-emerald-500 hover:text-emerald-800">✕</button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="animate-fadeIn bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-lg shadow-sm flex items-center justify-between">
                    <div class="flex items-center">
                        <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span class="font-medium"><?php echo $error; ?></span>
                    </div>
                    <button onclick="this.parentElement.style.display='none'" class="text-red-500 hover:text-red-800">✕</button>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 animate-fadeIn">
                <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100">
                    <div class="flex items-center gap-4 mb-2">
                        <div class="p-3 bg-blue-50 text-blue-600 rounded-xl">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-slate-500">Total Transaksi</p>
                            <h3 class="text-2xl font-bold text-slate-800"><?php echo $stats['total_count']; ?></h3>
                        </div>
                    </div>
                </div>

                <div class="bg-gradient-to-br from-indigo-600 to-purple-700 rounded-2xl p-6 shadow-lg shadow-indigo-500/30 text-white">
                    <div class="flex items-center gap-4 mb-2">
                        <div class="p-3 bg-white/20 rounded-xl backdrop-blur-sm">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-indigo-100">Total Pendapatan</p>
                            <h3 class="text-2xl font-bold"><?php echo formatRupiah($stats['total_revenue'] ?? 0); ?></h3>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100">
                    <div class="flex items-center gap-4 mb-2">
                        <div class="p-3 bg-purple-50 text-purple-600 rounded-xl">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-slate-500">Penjualan Buku</p>
                            <h3 class="text-xl font-bold text-slate-800"><?php echo formatRupiah($stats['book_revenue'] ?? 0); ?></h3>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-2xl p-6 shadow-sm border border-slate-100">
                    <div class="flex items-center gap-4 mb-2">
                        <div class="p-3 bg-amber-50 text-amber-600 rounded-xl">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path>
                            </svg>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-slate-500">Subscription</p>
                            <h3 class="text-xl font-bold text-slate-800"><?php echo formatRupiah($stats['subscription_revenue'] ?? 0); ?></h3>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 animate-fadeIn" style="animation-delay: 0.1s">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-6 gap-4">
                    <div class="md:col-span-2">
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Cari User</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                </svg>
                            </span>
                            <input type="text" name="search" placeholder="Username..." value="<?php echo htmlspecialchars($search); ?>"
                                class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Tipe</label>
                        <select name="type" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
                            <option value="">Semua</option>
                            <option value="book" <?php echo $type_filter === 'book' ? 'selected' : ''; ?>>Buku</option>
                            <option value="subscription" <?php echo $type_filter === 'subscription' ? 'selected' : ''; ?>>Langganan</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Status</label>
                        <select name="status" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
                            <option value="">Semua</option>
                            <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="completed" <?php echo $status_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="failed" <?php echo $status_filter === 'failed' ? 'selected' : ''; ?>>Failed</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Dari Tanggal</label>
                        <input type="date" name="date_from" value="<?php echo htmlspecialchars($date_from); ?>" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Sampai Tanggal</label>
                        <input type="date" name="date_to" value="<?php echo htmlspecialchars($date_to); ?>" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
                    </div>

                    <div class="md:col-span-6 flex gap-2 justify-end pt-2 border-t border-slate-100 mt-2">
                        <a href="transactions.php" class="px-5 py-2.5 bg-slate-100 text-slate-600 rounded-xl hover:bg-slate-200 font-semibold transition text-sm">
                            Reset Filter
                        </a>
                        <button type="submit" class="px-5 py-2.5 bg-indigo-600 text-white rounded-xl hover:bg-indigo-700 font-semibold shadow-md transition transform active:scale-95 text-sm">
                            Terapkan Filter
                        </button>
                    </div>
                </form>
            </div>

            <div class="grid grid-cols-3 gap-4 mb-6 animate-fadeIn" style="animation-delay: 0.15s">
                <div class="bg-emerald-50 border border-emerald-100 rounded-xl p-3 text-center">
                    <span class="text-xs text-emerald-600 font-bold uppercase tracking-wider">Sukses</span>
                    <p class="text-lg font-bold text-emerald-700"><?php echo $stats['completed_count']; ?></p>
                </div>
                <div class="bg-amber-50 border border-amber-100 rounded-xl p-3 text-center">
                    <span class="text-xs text-amber-600 font-bold uppercase tracking-wider">Pending</span>
                    <p class="text-lg font-bold text-amber-700"><?php echo $stats['pending_count']; ?></p>
                </div>
                <div class="bg-rose-50 border border-rose-100 rounded-xl p-3 text-center">
                    <span class="text-xs text-rose-600 font-bold uppercase tracking-wider">Gagal</span>
                    <p class="text-lg font-bold text-rose-700"><?php echo $stats['failed_count']; ?></p>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden animate-fadeIn" style="animation-delay: 0.2s">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500 border-b border-slate-200">
                                <th class="px-6 py-4 font-semibold w-16">#</th>
                                <th class="px-6 py-4 font-semibold">User</th>
                                <th class="px-6 py-4 font-semibold">Tipe</th>
                                <th class="px-6 py-4 font-semibold">Nominal</th>
                                <th class="px-6 py-4 font-semibold">Status</th>
                                <th class="px-6 py-4 font-semibold">Tanggal</th>
                                <th class="px-6 py-4 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <?php
                            $no = $offset + 1;
                            while ($trans = mysqli_fetch_assoc($transactions_result)):
                            ?>
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="px-6 py-4 text-slate-400 font-mono text-xs">
                                        #<?php echo $trans['id']; ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-8 h-8 rounded-full bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center text-white text-xs font-bold shadow-sm">
                                                <?php echo strtoupper(substr($trans['username'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <div class="font-bold text-slate-800"><?php echo htmlspecialchars($trans['username']); ?></div>
                                                <div class="text-slate-400 text-xs truncate max-w-[150px]"><?php echo htmlspecialchars($trans['email']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-bold <?php echo $trans['type'] === 'book' ? 'bg-purple-50 text-purple-700 border border-purple-100' : 'bg-amber-50 text-amber-700 border border-amber-100'; ?>">
                                            <?php echo $trans['type'] === 'book' ? '📚 Buku' : '⭐ Premium'; ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 font-bold text-slate-700">
                                        <?php echo formatRupiah($trans['amount']); ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php
                                        $statusClass = '';
                                        $statusDot = '';
                                        if ($trans['status'] === 'completed') {
                                            $statusClass = 'bg-emerald-100 text-emerald-700 border border-emerald-200';
                                            $statusDot = 'bg-emerald-500';
                                        } elseif ($trans['status'] === 'pending') {
                                            $statusClass = 'bg-amber-100 text-amber-700 border border-amber-200';
                                            $statusDot = 'bg-amber-500';
                                        } else {
                                            $statusClass = 'bg-rose-100 text-rose-700 border border-rose-200';
                                            $statusDot = 'bg-rose-500';
                                        }
                                        ?>
                                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium <?php echo $statusClass; ?>">
                                            <span class="w-1.5 h-1.5 rounded-full <?php echo $statusDot; ?>"></span>
                                            <?php echo ucfirst($trans['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 text-slate-500 text-xs">
                                        <?php echo date('d M Y', strtotime($trans['created_at'])); ?><br>
                                        <span class="text-slate-400"><?php echo date('H:i', strtotime($trans['created_at'])); ?></span>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="?detail=<?php echo $trans['id']; ?>" class="p-2 text-slate-500 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Lihat Detail">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                </svg>
                                            </a>
                                            <button onclick="openStatusModal(<?php echo $trans['id']; ?>, '<?php echo $trans['status']; ?>')" class="p-2 text-slate-500 hover:text-emerald-600 hover:bg-emerald-50 rounded-lg transition" title="Update Status">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>

                <?php if ($total_pages > 1): ?>
                    <div class="p-4 border-t border-slate-100 flex justify-center">
                        <div class="flex gap-2">
                            <?php
                            $query_params = http_build_query([
                                'search' => $search,
                                'type' => $type_filter,
                                'status' => $status_filter,
                                'date_from' => $date_from,
                                'date_to' => $date_to
                            ]);

                            for ($i = 1; $i <= $total_pages; $i++):
                            ?>
                                <a href="?page=<?php echo $i; ?>&<?php echo $query_params; ?>"
                                    class="px-4 py-2 text-sm font-medium rounded-lg transition <?php echo $page === $i ? 'bg-indigo-600 text-white shadow-md' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'; ?>">
                                    <?php echo $i; ?>
                                </a>
                            <?php endfor; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <div id="statusModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center z-50 animate-fadeIn p-4">
        <div class="bg-white rounded-2xl p-8 max-w-sm w-full shadow-2xl border border-slate-100 transform transition-all">
            <h2 class="text-xl font-bold mb-6 text-slate-800 flex items-center gap-2">
                <span class="p-2 bg-emerald-100 text-emerald-600 rounded-lg"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg></span>
                Update Status
            </h2>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="update_status">
                <input type="hidden" name="transaction_id" id="status_transaction_id">

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Status Transaksi</label>
                    <select name="new_status" id="new_status" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-500 outline-none transition">
                        <option value="pending">⏳ Pending</option>
                        <option value="completed">✅ Completed</option>
                        <option value="failed">❌ Failed</option>
                    </select>
                </div>

                <div class="flex gap-3 pt-2">
                    <button type="button" onclick="closeStatusModal()" class="flex-1 px-4 py-2.5 bg-slate-100 text-slate-600 rounded-xl hover:bg-slate-200 font-semibold transition">
                        Batal
                    </button>
                    <button type="submit" class="flex-1 px-4 py-2.5 bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 font-semibold shadow-md transition">
                        Simpan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <?php if ($transaction_detail): ?>
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center z-50 p-4 animate-fadeIn">
            <div class="bg-white rounded-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto shadow-2xl border border-slate-100">
                <div class="p-6 border-b border-slate-100 flex justify-between items-center sticky top-0 bg-white z-10">
                    <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                        <span class="p-2 bg-indigo-100 text-indigo-600 rounded-lg">#</span>
                        Transaksi <?php echo $transaction_detail['id']; ?>
                    </h2>
                    <a href="transactions.php" class="p-2 text-slate-400 hover:text-slate-600 rounded-full hover:bg-slate-100 transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </a>
                </div>

                <div class="p-8 space-y-8">
                    <div class="bg-gradient-to-br from-indigo-50 to-blue-50 border border-indigo-100 rounded-xl p-6">
                        <div class="grid grid-cols-2 gap-6">
                            <div>
                                <p class="text-xs font-bold text-indigo-400 uppercase mb-1">Username</p>
                                <p class="font-bold text-slate-800 text-lg"><?php echo htmlspecialchars($transaction_detail['username']); ?></p>
                            </div>
                            <div>
                                <p class="text-xs font-bold text-indigo-400 uppercase mb-1">Email</p>
                                <p class="font-medium text-slate-700"><?php echo htmlspecialchars($transaction_detail['email']); ?></p>
                            </div>
                            <div>
                                <p class="text-xs font-bold text-indigo-400 uppercase mb-1">Total Bayar</p>
                                <p class="font-bold text-indigo-600 text-xl"><?php echo formatRupiah($transaction_detail['amount']); ?></p>
                            </div>
                            <div>
                                <p class="text-xs font-bold text-indigo-400 uppercase mb-1">Tanggal</p>
                                <p class="font-medium text-slate-700"><?php echo date('d M Y, H:i', strtotime($transaction_detail['created_at'])); ?></p>
                            </div>
                        </div>
                    </div>

                    <?php if (isset($transaction_detail['item'])): ?>
                        <div class="bg-white border border-slate-200 rounded-xl p-6">
                            <h3 class="font-bold text-slate-800 mb-4 flex items-center gap-2">
                                <span class="<?php echo $transaction_detail['type'] === 'book' ? 'text-purple-500' : 'text-amber-500'; ?>">
                                    <?php echo $transaction_detail['type'] === 'book' ? '📚' : '⭐'; ?>
                                </span>
                                Detail Produk
                            </h3>

                            <?php if ($transaction_detail['type'] === 'book'): ?>
                                <div class="space-y-3">
                                    <div class="flex justify-between border-b border-slate-100 pb-2">
                                        <span class="text-slate-500 text-sm">Judul Buku</span>
                                        <span class="font-bold text-slate-800"><?php echo htmlspecialchars($transaction_detail['item']['title']); ?></span>
                                    </div>
                                    <div class="flex justify-between border-b border-slate-100 pb-2">
                                        <span class="text-slate-500 text-sm">Penulis</span>
                                        <span class="font-medium text-slate-700"><?php echo htmlspecialchars($transaction_detail['item']['author']); ?></span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-slate-500 text-sm">Harga Asli</span>
                                        <span class="font-mono text-slate-600"><?php echo formatRupiah($transaction_detail['item']['price']); ?></span>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="space-y-3">
                                    <div class="flex justify-between border-b border-slate-100 pb-2">
                                        <span class="text-slate-500 text-sm">Paket</span>
                                        <span class="font-bold text-slate-800"><?php echo htmlspecialchars($transaction_detail['item']['name']); ?></span>
                                    </div>
                                    <div class="flex justify-between border-b border-slate-100 pb-2">
                                        <span class="text-slate-500 text-sm">Durasi</span>
                                        <span class="font-medium text-slate-700"><?php echo $transaction_detail['item']['duration_days']; ?> Hari</span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span class="text-slate-500 text-sm">Periode</span>
                                        <span class="font-mono text-slate-600 text-sm">
                                            <?php echo date('d/m/y', strtotime($transaction_detail['item']['start_date'])); ?> -
                                            <?php echo date('d/m/y', strtotime($transaction_detail['item']['end_date'])); ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <script>
        function openStatusModal(transactionId, currentStatus) {
            document.getElementById('status_transaction_id').value = transactionId;
            document.getElementById('new_status').value = currentStatus;
            document.getElementById('statusModal').classList.remove('hidden');
        }

        function closeStatusModal() {
            document.getElementById('statusModal').classList.add('hidden');
        }
    </script>
</body>

</html>