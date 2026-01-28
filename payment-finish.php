<?php
session_start();
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$order_id = isset($_GET['order_id']) ? $_GET['order_id'] : '';
$status = isset($_GET['status']) ? $_GET['status'] : 'pending';
$type = isset($_GET['type']) ? $_GET['type'] : '';
$mode = isset($_GET['mode']) ? $_GET['mode'] : 'midtrans';

$user_id = getUserId();

// Jika mode mock atau status success, update database
if (($mode === 'mock' || $status === 'success') && !empty($order_id)) {
    mysqli_begin_transaction($conn);

    try {
        if ($type === 'subscription') {
            // ========================================
            // LOGIKA AKUMULATIF SUBSCRIPTION
            // ========================================

            // Update subscription yang baru dibeli menjadi success
            $query = "UPDATE user_subscriptions 
                      SET payment_status = 'success', is_active = 1 
                      WHERE order_id = ? AND user_id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "si", $order_id, $user_id);
            mysqli_stmt_execute($stmt);

            // PENTING: JANGAN nonaktifkan subscription lama!
            // Biarkan tetap aktif hingga end_date-nya
            // Sistem akan otomatis menggunakan end_date terbaru

            // OPSIONAL: Nonaktifkan hanya subscription yang sudah expired
            $query_cleanup = "UPDATE user_subscriptions 
                             SET is_active = 0 
                             WHERE user_id = ? 
                             AND end_date < NOW()";
            $stmt_cleanup = mysqli_prepare($conn, $query_cleanup);
            mysqli_stmt_bind_param($stmt_cleanup, "i", $user_id);
            mysqli_stmt_execute($stmt_cleanup);
        } elseif ($type === 'book') {
            // Update book purchase
            $query = "UPDATE book_purchases 
                      SET payment_status = 'success' 
                      WHERE order_id = ? AND user_id = ?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "si", $order_id, $user_id);
            mysqli_stmt_execute($stmt);

            // Jika tidak ada rows affected, berarti belum ada record
            if (mysqli_stmt_affected_rows($stmt) === 0) {
                // Ambil dari transactions
                $get_trans = "SELECT * FROM transactions WHERE order_id = ? AND user_id = ?";
                $stmt_trans = mysqli_prepare($conn, $get_trans);
                mysqli_stmt_bind_param($stmt_trans, "si", $order_id, $user_id);
                mysqli_stmt_execute($stmt_trans);
                $trans_result = mysqli_stmt_get_result($stmt_trans);
                $trans = mysqli_fetch_assoc($trans_result);

                if ($trans) {
                    // Insert book purchase
                    $book_id = $trans['reference_id'];
                    $insert_purchase = "INSERT INTO book_purchases (order_id, user_id, book_id, price, payment_status) 
                                        VALUES (?, ?, ?, ?, 'success')";
                    $stmt_insert = mysqli_prepare($conn, $insert_purchase);
                    mysqli_stmt_bind_param($stmt_insert, "siid", $order_id, $user_id, $book_id, $trans['amount']);
                    mysqli_stmt_execute($stmt_insert);
                }
            }
        }

        // Update status di tabel transactions
        $trans_query = "UPDATE transactions 
                        SET status = 'completed' 
                        WHERE order_id = ? AND user_id = ?";
        $stmt_trans = mysqli_prepare($conn, $trans_query);
        mysqli_stmt_bind_param($stmt_trans, "si", $order_id, $user_id);
        mysqli_stmt_execute($stmt_trans);

        mysqli_commit($conn);

        // Force status to success after successful update
        $status = 'success';
    } catch (Exception $e) {
        mysqli_rollback($conn);
        $status = 'error';
        error_log('Payment finish error: ' . $e->getMessage());
    }
}

// Get transaction info
$query = "SELECT * FROM transactions WHERE order_id = ? AND user_id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "si", $order_id, $user_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$transaction = mysqli_fetch_assoc($result);

if (!$transaction) {
    redirect('index.php');
}
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Status Pembayaran - Perpustakaan Online</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F8FAFC;
        }

        /* Animations */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-fade-in {
            animation: fadeIn 0.6s cubic-bezier(0.16, 1, 0.3, 1) forwards;
        }

        @keyframes scaleIn {
            0% { transform: scale(0.8); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }
        .animate-scale-in {
            animation: scaleIn 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
        }

        /* Icon Animations */
        @keyframes bounce {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-15px); }
        }
        .animate-bounce-custom {
            animation: bounce 2s infinite;
        }

        @keyframes pulse {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.1); opacity: 0.8; }
        }
        .animate-pulse-custom {
            animation: pulse 2s infinite;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            10%, 30%, 50%, 70%, 90% { transform: translateX(-5px); }
            20%, 40%, 60%, 80% { transform: translateX(5px); }
        }
        .animate-shake {
            animation: shake 0.8s ease-in-out;
        }

        /* Receipt styling */
        .receipt-edge {
            background-image: linear-gradient(135deg, transparent 50%, #F8FAFC 50%), linear-gradient(45deg, transparent 50%, #F8FAFC 50%);
            background-size: 20px 20px;
            background-repeat: repeat-x;
            height: 20px;
            width: 100%;
            position: absolute;
            bottom: -10px;
            left: 0;
            z-index: 1;
        }
    </style>
</head>

<body class="bg-gradient-to-br from-slate-100 to-slate-200 min-h-screen flex items-center justify-center p-4">

    <div class="max-w-md w-full animate-fade-in">
        
        <?php if ($status === 'success'): ?>
            <div class="bg-white rounded-3xl shadow-2xl overflow-hidden relative">
                <div class="bg-gradient-to-br from-emerald-500 to-teal-600 p-10 text-center relative overflow-hidden">
                    <div class="absolute inset-0 bg-white/10 opacity-30 pattern-dots"></div>
                    <div class="relative z-10">
                        <div class="w-24 h-24 bg-white rounded-full flex items-center justify-center mx-auto mb-4 shadow-lg animate-scale-in">
                            <span class="text-6xl animate-bounce-custom">🎉</span>
                        </div>
                        <h1 class="text-3xl font-extrabold text-white mb-1">Pembayaran Berhasil!</h1>
                        <p class="text-emerald-100 text-sm">Transaksi Anda telah dikonfirmasi.</p>
                    </div>
                </div>

                <div class="p-8 bg-white relative">
                    <?php if ($mode === 'mock'): ?>
                        <div class="bg-amber-50 border border-amber-200 text-amber-700 px-4 py-3 rounded-xl mb-6 text-center text-xs font-semibold">
                            ⚠️ Mode Demo: Simulasi Pembayaran
                        </div>
                    <?php endif; ?>

                    <div class="space-y-4">
                        <div class="flex justify-between items-center pb-4 border-b border-dashed border-slate-200">
                            <span class="text-slate-500 text-sm">Order ID</span>
                            <span class="text-slate-800 font-mono font-medium text-sm"><?php echo htmlspecialchars($order_id); ?></span>
                        </div>
                        <div class="flex justify-between items-center pb-4 border-b border-dashed border-slate-200">
                            <span class="text-slate-500 text-sm">Tipe Transaksi</span>
                            <span class="text-slate-800 font-bold">
                                <?php echo $type === 'subscription' ? 'Langganan Premium' : 'Pembelian Buku'; ?>
                            </span>
                        </div>
                        <div class="flex justify-between items-center pb-4 border-b border-dashed border-slate-200">
                            <span class="text-slate-500 text-sm">Status</span>
                            <span class="bg-emerald-100 text-emerald-700 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider">Lunas</span>
                        </div>
                        <div class="flex justify-between items-center pt-2">
                            <span class="text-slate-500 font-medium">Total Bayar</span>
                            <span class="text-2xl font-extrabold text-slate-800"><?php echo formatRupiah($transaction['amount']); ?></span>
                        </div>
                    </div>

                    <div class="mt-8 space-y-3">
                        <?php if ($type === 'subscription'): ?>
                            <a href="my-books.php" class="block w-full py-3.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow-lg hover:shadow-xl transition-all transform hover:-translate-y-1 text-center flex items-center justify-center gap-2">
                                <span>📚</span> Lihat Koleksi Buku
                            </a>
                        <?php else: ?>
                            <?php
                            preg_match('/BOOK-(\d+)-/', $order_id, $matches);
                            $book_id_from_order = isset($matches[1]) ? $matches[1] : 0;
                            ?>
                            <a href="read-book.php?id=<?php echo $book_id_from_order; ?>" class="block w-full py-3.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl shadow-lg hover:shadow-xl transition-all transform hover:-translate-y-1 text-center flex items-center justify-center gap-2">
                                <span>📖</span> Baca Buku Sekarang
                            </a>
                        <?php endif; ?>
                        
                        <a href="index.php" class="block w-full py-3.5 bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold rounded-xl transition text-center">
                            Kembali ke Beranda
                        </a>
                    </div>
                </div>
                <div class="h-2 bg-gradient-to-r from-emerald-500 to-teal-500"></div>
            </div>

        <?php elseif ($status === 'pending'): ?>
            <div class="bg-white rounded-3xl shadow-2xl overflow-hidden">
                <div class="bg-gradient-to-br from-amber-400 to-orange-500 p-10 text-center relative">
                    <div class="relative z-10">
                        <div class="w-24 h-24 bg-white rounded-full flex items-center justify-center mx-auto mb-4 shadow-lg animate-scale-in">
                            <span class="text-6xl animate-pulse-custom">⏳</span>
                        </div>
                        <h1 class="text-3xl font-extrabold text-white mb-1">Menunggu Pembayaran</h1>
                        <p class="text-amber-50 text-sm">Selesaikan pembayaran untuk melanjutkan.</p>
                    </div>
                </div>

                <div class="p-8 bg-white">
                    <div class="space-y-4">
                        <div class="flex justify-between items-center pb-4 border-b border-dashed border-slate-200">
                            <span class="text-slate-500 text-sm">Order ID</span>
                            <span class="text-slate-800 font-mono font-medium text-sm"><?php echo htmlspecialchars($order_id); ?></span>
                        </div>
                        <div class="flex justify-between items-center pb-4 border-b border-dashed border-slate-200">
                            <span class="text-slate-500 text-sm">Total</span>
                            <span class="text-amber-600 font-bold text-lg"><?php echo formatRupiah($transaction['amount']); ?></span>
                        </div>
                        <div class="bg-amber-50 p-4 rounded-xl text-amber-800 text-sm text-center">
                            Harap segera lakukan pembayaran sesuai instruksi yang diberikan.
                        </div>
                    </div>

                    <div class="mt-8 flex gap-3">
                        <a href="my-books.php" class="flex-1 py-3 bg-amber-500 hover:bg-amber-600 text-white font-bold rounded-xl shadow-lg transition text-center">
                            Cek Status
                        </a>
                        <a href="index.php" class="flex-1 py-3 bg-slate-100 hover:bg-slate-200 text-slate-600 font-bold rounded-xl transition text-center">
                            Beranda
                        </a>
                    </div>
                </div>
            </div>

        <?php else: ?>
            <div class="bg-white rounded-3xl shadow-2xl overflow-hidden">
                <div class="bg-gradient-to-br from-rose-500 to-red-600 p-10 text-center relative">
                    <div class="relative z-10">
                        <div class="w-24 h-24 bg-white rounded-full flex items-center justify-center mx-auto mb-4 shadow-lg animate-shake">
                            <span class="text-6xl">❌</span>
                        </div>
                        <h1 class="text-3xl font-extrabold text-white mb-1">Pembayaran Gagal</h1>
                        <p class="text-rose-100 text-sm">Terjadi kesalahan saat memproses transaksi.</p>
                    </div>
                </div>

                <div class="p-8 bg-white text-center">
                    <p class="text-slate-600 mb-8">
                        Maaf, kami tidak dapat memverifikasi pembayaran Anda. Silakan coba lagi atau hubungi dukungan pelanggan jika masalah berlanjut.
                    </p>

                    <div class="space-y-3">
                        <a href="index.php" class="block w-full py-3.5 bg-rose-600 hover:bg-rose-700 text-white font-bold rounded-xl shadow-lg transition transform hover:-translate-y-1">
                            Coba Lagi
                        </a>
                        <a href="index.php" class="block w-full py-3.5 bg-slate-100 hover:bg-slate-200 text-slate-600 font-semibold rounded-xl transition">
                            Kembali ke Beranda
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    </div>

</body>
</html>