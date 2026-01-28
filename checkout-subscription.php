<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$plan_id = isset($_GET['plan_id']) ? (int)$_GET['plan_id'] : 0;
$user_id = getUserId();

if ($plan_id <= 0) {
    redirect('subscription.php');
}

// Ambil data paket
$query = "SELECT * FROM subscription_plans WHERE id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $plan_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$plan = mysqli_fetch_assoc($result);

if (!$plan) {
    redirect('subscription.php');
}

// Ambil data user
$user_query = "SELECT * FROM users WHERE id = ?";
$stmt = mysqli_prepare($conn, $user_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$user_result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($user_result);

// Generate Order ID
$order_id = 'SUB-' . $plan_id . '-' . $user_id . '-' . time();

// Cek payment mode
$is_mock_mode = (PAYMENT_MODE === 'mock');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout Langganan - <?php echo htmlspecialchars($plan['name']); ?></title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <?php if (!$is_mock_mode): ?>
    <script type="text/javascript" src="<?php echo MIDTRANS_SNAP_URL; ?>" data-client-key="<?php echo MIDTRANS_CLIENT_KEY; ?>"></script>
    <?php endif; ?>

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

        /* Glass Navbar */
        .glass-nav {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.5);
        }
    </style>
</head>
<body class="text-slate-800 antialiased min-h-screen flex flex-col bg-gradient-to-br from-indigo-50 via-purple-50 to-pink-50">

    <nav class="glass-nav sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <a href="index.php" class="flex items-center gap-3 group">
                    <div class="relative w-10 h-10 flex items-center justify-center bg-gradient-to-br from-indigo-600 to-blue-500 rounded-xl shadow-lg shadow-indigo-500/20 group-hover:scale-105 transition-transform duration-300">
                        <span class="text-xl">📚</span>
                    </div>
                    <span class="text-xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-slate-800 to-slate-600">Perpustakaan</span>
                </a>
            </div>
        </div>
    </nav>

    <?php if ($is_mock_mode): ?>
    <div class="max-w-7xl mx-auto px-4 mt-6 animate-fade-up">
        <div class="bg-amber-50 border-l-4 border-amber-500 text-amber-800 p-4 rounded-r-lg shadow-sm flex items-start gap-3">
            <svg class="w-6 h-6 text-amber-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
            <div>
                <strong class="font-bold block">Mode Demonstrasi Aktif</strong>
                <span class="text-sm opacity-90">Pembayaran ini hanya simulasi. Tidak ada saldo asli yang akan terpotong.</span>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <main class="flex-grow container mx-auto px-4 py-8">
        
        <div class="max-w-6xl mx-auto mb-8 animate-fade-up">
            <a href="subscription.php" class="inline-flex items-center text-slate-500 hover:text-indigo-600 font-medium transition group">
                <div class="w-8 h-8 rounded-full bg-white border border-slate-200 flex items-center justify-center mr-2 group-hover:border-indigo-200 group-hover:bg-indigo-50 transition shadow-sm">
                    <svg class="w-4 h-4 transform group-hover:-translate-x-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                </div>
                Kembali ke Pilihan Paket
            </a>
        </div>

        <div class="max-w-6xl mx-auto">
            
            <div class="text-center mb-10 animate-fade-up">
                <h1 class="text-3xl md:text-4xl font-extrabold text-slate-900 mb-2">Konfirmasi Langganan</h1>
                <p class="text-slate-500">Selesaikan pembayaran untuk mulai menikmati akses premium.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 animate-fade-up" style="animation-delay: 0.1s;">
                
                <div class="lg:col-span-2 space-y-6">
                    
                    <div class="bg-white rounded-3xl p-8 shadow-xl shadow-slate-200/50 border border-slate-100 relative overflow-hidden">
                        <div class="absolute top-0 right-0 w-64 h-64 bg-gradient-to-br from-indigo-50 to-purple-50 rounded-full blur-3xl -mr-16 -mt-16 opacity-60 pointer-events-none"></div>

                        <div class="relative z-10">
                            <h2 class="text-lg font-bold text-slate-400 uppercase tracking-wider mb-6 flex items-center gap-2">
                                <svg class="w-5 h-5 text-indigo-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"></path></svg>
                                Detail Paket
                            </h2>

                            <div class="bg-gradient-to-r from-indigo-600 to-purple-600 rounded-2xl p-6 text-white shadow-lg relative overflow-hidden">
                                <div class="relative z-10 flex flex-col md:flex-row justify-between items-center gap-6">
                                    <div class="text-center md:text-left">
                                        <p class="text-indigo-100 text-sm font-medium mb-1">Paket Pilihan</p>
                                        <h3 class="text-3xl font-bold mb-2"><?php echo htmlspecialchars($plan['name']); ?></h3>
                                        <p class="text-indigo-100 opacity-90"><?php echo htmlspecialchars($plan['description']); ?></p>
                                    </div>
                                    <div class="bg-white/20 backdrop-blur-md rounded-xl p-4 min-w-[140px] text-center border border-white/20">
                                        <p class="text-xs uppercase tracking-widest text-indigo-100 mb-1">Durasi</p>
                                        <p class="text-3xl font-bold font-mono"><?php echo $plan['duration_days']; ?></p>
                                        <p class="text-xs font-medium">Hari</p>
                                    </div>
                                </div>
                                <div class="absolute -bottom-6 -left-6 text-9xl opacity-10 pointer-events-none">👑</div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-3xl p-8 border border-slate-100 shadow-sm">
                        <h2 class="text-lg font-bold text-slate-400 uppercase tracking-wider mb-6 flex items-center gap-2">
                            <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                            Informasi Pelanggan
                        </h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100">
                                <label class="block text-xs font-bold text-slate-400 uppercase mb-1">Nama Lengkap</label>
                                <p class="text-slate-800 font-semibold text-lg"><?php echo htmlspecialchars($user['full_name']); ?></p>
                            </div>
                            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100">
                                <label class="block text-xs font-bold text-slate-400 uppercase mb-1">Email</label>
                                <p class="text-slate-800 font-semibold text-lg"><?php echo htmlspecialchars($user['email']); ?></p>
                            </div>
                            <div class="md:col-span-2 p-4 bg-slate-50 rounded-xl border border-slate-100">
                                <label class="block text-xs font-bold text-slate-400 uppercase mb-1">Username</label>
                                <p class="text-slate-800 font-semibold text-lg">@<?php echo htmlspecialchars($user['username']); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-1">
                    <div class="bg-white rounded-3xl p-8 border border-slate-100 shadow-xl shadow-indigo-100/50 sticky top-24">
                        <h2 class="text-xl font-bold text-slate-800 mb-6 flex items-center gap-2">
                            <span>🧾</span> Ringkasan Pembayaran
                        </h2>
                        
                        <div class="space-y-4 mb-6 pb-6 border-b-2 border-slate-100">
                            <div class="flex justify-between items-center text-sm">
                                <span class="text-slate-500">Harga Paket</span>
                                <span class="font-medium text-slate-700"><?php echo formatRupiah($plan['price']); ?></span>
                            </div>
                            <div class="flex justify-between items-center text-sm">
                                <span class="text-slate-500">Biaya Admin</span>
                                <span class="font-bold text-emerald-600">Gratis</span>
                            </div>
                        </div>

                        <div class="flex justify-between items-center mb-8">
                            <span class="text-base font-bold text-slate-800">Total Tagihan</span>
                            <span class="text-3xl font-extrabold text-indigo-600"><?php echo formatRupiah($plan['price']); ?></span>
                        </div>

                        <button id="pay-button" class="w-full bg-slate-900 text-white py-4 rounded-xl font-bold text-lg shadow-lg hover:bg-slate-800 transform hover:-translate-y-1 transition-all duration-300 flex items-center justify-center gap-3 group">
                            <span>💳</span>
                            <span><?php echo $is_mock_mode ? 'Simulasi Bayar' : 'Bayar Sekarang'; ?></span>
                            <svg class="w-5 h-5 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
                        </button>

                        <div class="mt-6 pt-6 border-t border-slate-100">
                            <p class="text-xs text-slate-400 font-medium mb-3 text-center">Metode Pembayaran Didukung:</p>
                            <div class="flex justify-center gap-3 opacity-50 grayscale hover:grayscale-0 transition-all duration-300">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/8/86/Gopay_logo.svg" class="h-4" alt="GoPay">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/e/eb/Logo_ovo_purple.svg" class="h-4" alt="OVO">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/5/5c/Bank_Central_Asia.svg/2560px-Bank_Central_Asia.svg.png" class="h-4" alt="BCA">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/9/9d/Logo_Indomaret.png" class="h-4" alt="Indomaret">
                            </div>
                        </div>

                        <p class="text-[10px] text-slate-400 text-center mt-4 flex items-center justify-center gap-1">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                            Pembayaran Aman & Terenkripsi
                        </p>
                    </div>
                </div>

            </div>
        </div>
    </main>

    <footer class="bg-white border-t border-slate-200 mt-auto py-8">
        <div class="container mx-auto px-4 text-center text-slate-500 text-sm">
            <p>&copy; <?php echo date('Y'); ?> Perpustakaan Online. All rights reserved.</p>
        </div>
    </footer>

    <script>
        const payButton = document.getElementById('pay-button');
        const isMockMode = <?php echo $is_mock_mode ? 'true' : 'false'; ?>;
        
        payButton.addEventListener('click', function() {
            // Loading State
            payButton.disabled = true;
            payButton.innerHTML = '<svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Memproses...';
            
            // Request payment
            fetch('payment-process.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    type: 'subscription',
                    plan_id: <?php echo $plan_id; ?>,
                    amount: <?php echo $plan['price']; ?>,
                    order_id: '<?php echo $order_id; ?>'
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    if (data.mode === 'mock') {
                        // Mock payment - langsung redirect ke success
                        setTimeout(() => {
                            alert('🎉 DEMO MODE: Pembayaran berhasil disimulasikan!');
                            window.location.href = 'payment-finish.php?order_id=' + data.order_id + '&status=success&type=subscription&mode=mock';
                        }, 1000);
                    } else {
                        // Real Midtrans payment
                        snap.pay(data.snap_token, {
                            onSuccess: function(result) {
                                window.location.href = 'payment-finish.php?order_id=' + result.order_id + '&status=success&type=subscription';
                            },
                            onPending: function(result) {
                                window.location.href = 'payment-finish.php?order_id=' + result.order_id + '&status=pending&type=subscription';
                            },
                            onError: function(result) {
                                window.location.href = 'payment-finish.php?order_id=' + result.order_id + '&status=error&type=subscription';
                            },
                            onClose: function() {
                                payButton.disabled = false;
                                payButton.innerHTML = '<span>💳</span><span>Bayar Sekarang</span><svg class="w-5 h-5 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>';
                                alert('⚠️ Anda menutup popup pembayaran. Silakan coba lagi.');
                            }
                        });
                    }
                } else {
                    alert('❌ Error: ' + data.message);
                    payButton.disabled = false;
                    payButton.innerHTML = '<span>💳</span><span>' + (isMockMode ? 'Simulasi Bayar' : 'Bayar Sekarang') + '</span>';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('❌ Terjadi kesalahan saat memproses pembayaran. Silakan coba lagi.');
                payButton.disabled = false;
                payButton.innerHTML = '<span>💳</span><span>' + (isMockMode ? 'Simulasi Bayar' : 'Bayar Sekarang') + '</span>';
            });
        });
    </script>
</body>
</html>