<?php
require_once 'config.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$user_id = getUserId();

// Ambil semua paket langganan
$plans_query = "SELECT * FROM subscription_plans ORDER BY duration_days ASC";
$plans_result = mysqli_query($conn, $plans_query);

// Cek langganan aktif user
$active_subscription = getUserSubscription($conn, $user_id);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paket Langganan Premium - Perpustakaan Online</title>
    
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

        /* Pricing Card Hover */
        .pricing-card {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .pricing-card:hover {
            transform: translateY(-12px);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.1);
        }

        /* Popular Badge Shimmer */
        .shimmer {
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.4), transparent);
            background-size: 200% 100%;
            animation: shimmer 2s infinite;
        }
        @keyframes shimmer {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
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

        <div class="text-center max-w-3xl mx-auto mb-16 animate-fade-up">
            <span class="text-indigo-600 font-bold tracking-wider text-sm uppercase mb-2 block">Investasi Leher ke Atas</span>
            <h1 class="text-4xl md:text-5xl font-extrabold text-slate-900 mb-6 tracking-tight leading-tight">
                Buka Potensi Diri dengan <br>
                <span class="text-transparent bg-clip-text bg-gradient-to-r from-indigo-600 to-purple-600">Akses Tanpa Batas</span>
            </h1>
            <p class="text-lg text-slate-500 leading-relaxed">
                Ribuan buku premium menunggu Anda. Pilih paket yang sesuai dengan kebutuhan belajar dan hiburan Anda.
            </p>
        </div>

        <?php if ($active_subscription): ?>
            <div class="max-w-4xl mx-auto mb-16 animate-fade-up" style="animation-delay: 0.1s;">
                <div class="relative overflow-hidden rounded-3xl bg-slate-900 p-8 md:p-10 shadow-2xl text-white border border-slate-800">
                    <div class="absolute inset-0 bg-gradient-to-br from-indigo-600/30 to-purple-600/30 opacity-50"></div>
                    <div class="absolute top-0 right-0 -mt-10 -mr-10 w-64 h-64 bg-indigo-500 rounded-full blur-[80px] opacity-20"></div>
                    
                    <div class="relative z-10 flex flex-col md:flex-row justify-between items-start md:items-center gap-6">
                        <div>
                            <div class="flex items-center gap-2 mb-3">
                                <span class="bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider flex items-center gap-1">
                                    <span class="w-2 h-2 bg-emerald-400 rounded-full animate-pulse"></span>
                                    Status Aktif
                                </span>
                            </div>
                            <h2 class="text-3xl font-bold mb-1 tracking-tight">Paket <?php echo htmlspecialchars($active_subscription['plan_name']); ?></h2>
                            <p class="text-slate-300 text-sm">Nikmati kebebasan membaca tanpa batas.</p>
                        </div>
                        
                        <div class="text-left md:text-right">
                            <p class="text-xs text-slate-400 uppercase tracking-wider mb-1">Berakhir Pada</p>
                            <p class="text-2xl font-mono font-bold tracking-tight text-white">
                                <?php echo date('d F Y', strtotime($active_subscription['end_date'])); ?>
                            </p>
                            <a href="my-books.php" class="inline-block mt-3 text-sm text-indigo-300 hover:text-white transition underline underline-offset-4">
                                Lihat Koleksi Saya &rarr;
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 max-w-7xl mx-auto mb-20">
            <?php 
            // Variabel styling untuk kartu
            $colors = [
                ['border-green-200', 'text-green-900', 'bg-green-50', 'bg-white'], // Basic
                ['border-indigo-200', 'text-indigo-600', 'bg-indigo-50', 'bg-white ring-4 ring-indigo-50'], // Popular (Middle)
                ['border-amber-200', 'text-amber-600', 'bg-amber-50', 'bg-white'] // Ultimate
            ];
            
            $btn_styles = [
                'bg-green-500 text-white hover:bg-green-600 shadow-lg shadow-green-200',
                'bg-indigo-600 text-white hover:bg-indigo-700 shadow-lg shadow-indigo-200',
                'bg-amber-500 text-white hover:bg-amber-600 shadow-lg shadow-amber-200'
            ];

            $icons = ['🌱', '🚀', '💎'];
            
            $index = 0;
            mysqli_data_seek($plans_result, 0);
            
            while ($plan = mysqli_fetch_assoc($plans_result)): 
                // Logika sederhana: paket tengah dianggap populer/recommended
                $is_popular = ($index == 1); 
                $style_idx = $index % 3;
            ?>
                <div class="pricing-card relative flex flex-col rounded-3xl p-8 <?php echo $colors[$style_idx][3]; ?> border <?php echo $colors[$style_idx][0]; ?> animate-fade-up" style="animation-delay: <?php echo $index * 0.1; ?>s;">
                    
                    <?php if ($is_popular): ?>
                        <div class="absolute top-0 left-1/2 transform -translate-x-1/2 -translate-y-1/2 bg-gradient-to-r from-indigo-600 to-purple-600 text-white px-6 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider shadow-lg">
                            Paling Populer
                        </div>
                    <?php endif; ?>

                    <div class="mb-6">
                        <div class="w-12 h-12 rounded-2xl <?php echo $colors[$style_idx][2]; ?> flex items-center justify-center text-2xl mb-4">
                            <?php echo $icons[$style_idx]; ?>
                        </div>
                        <h3 class="text-xl font-bold text-slate-900"><?php echo htmlspecialchars($plan['name']); ?></h3>
                        <p class="text-slate-500 text-sm mt-1 min-h-[40px]"><?php echo htmlspecialchars($plan['description']); ?></p>
                    </div>

                    <div class="mb-8">
                        <div class="flex items-baseline">
                            <span class="text-sm font-semibold text-slate-500 mr-1">Rp</span>
                            <span class="text-4xl font-extrabold text-slate-900"><?php echo number_format($plan['price'], 0, ',', '.'); ?></span>
                        </div>
                        <p class="text-slate-400 text-sm mt-1">
                            Per <?php echo $plan['duration_days']; ?> hari 
                            <span class="text-xs bg-slate-100 px-2 py-0.5 rounded-md ml-2">
                                ~Rp <?php echo number_format($plan['price'] / $plan['duration_days'], 0, ',', '.'); ?>/hari
                            </span>
                        </p>
                    </div>

                    <ul class="space-y-4 mb-8 flex-grow">
                        <li class="flex items-start text-sm text-slate-600">
                            <svg class="w-5 h-5 text-emerald-500 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            <span>Akses <strong>Unlimited</strong> semua buku</span>
                        </li>
                        <li class="flex items-start text-sm text-slate-600">
                            <svg class="w-5 h-5 text-emerald-500 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            <span>Baca Offline (Download)</span>
                        </li>
                        <li class="flex items-start text-sm text-slate-600">
                            <svg class="w-5 h-5 text-emerald-500 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            <span>Prioritas Support</span>
                        </li>
                        <?php if($style_idx > 0): ?>
                        <li class="flex items-start text-sm text-slate-600">
                            <svg class="w-5 h-5 text-emerald-500 mr-3 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                            <span>Akses Buku Terbaru (Early Access)</span>
                        </li>
                        <?php endif; ?>
                    </ul>

                    <?php if ($active_subscription && $active_subscription['plan_id'] == $plan['id']): ?>
                        <button disabled class="w-full py-3.5 rounded-xl font-bold text-sm bg-slate-100 text-slate-400 cursor-not-allowed flex items-center justify-center gap-2">
                            <span>✅</span> Sedang Aktif
                        </button>
                    <?php else: ?>
                        <a href="checkout-subscription.php?plan_id=<?php echo $plan['id']; ?>" 
                           class="block text-center w-full py-3.5 rounded-xl font-bold text-sm transition transform active:scale-95 <?php echo $btn_styles[$style_idx]; ?>">
                            Pilih Paket
                        </a>
                    <?php endif; ?>
                </div>
            <?php 
                $index++;
            endwhile; 
            ?>
        </div>

        <div class="max-w-6xl mx-auto mb-20 animate-fade-up" style="animation-delay: 0.2s;">
            <div class="text-center mb-10">
                <h2 class="text-3xl font-bold text-slate-900">Mengapa Berlangganan?</h2>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="bg-white p-8 rounded-2xl shadow-sm border border-slate-100 text-center hover:shadow-md transition">
                    <div class="w-14 h-14 bg-blue-50 text-blue-600 rounded-xl flex items-center justify-center text-2xl mx-auto mb-4">
                        📚
                    </div>
                    <h3 class="font-bold text-lg text-slate-800 mb-2">Ribuan Judul Buku</h3>
                    <p class="text-slate-500 text-sm">Akses perpustakaan digital dengan koleksi terlengkap dari berbagai genre dan penulis.</p>
                </div>
                <div class="bg-white p-8 rounded-2xl shadow-sm border border-slate-100 text-center hover:shadow-md transition">
                    <div class="w-14 h-14 bg-purple-50 text-purple-600 rounded-xl flex items-center justify-center text-2xl mx-auto mb-4">
                        ⚡
                    </div>
                    <h3 class="font-bold text-lg text-slate-800 mb-2">Tanpa Iklan</h3>
                    <p class="text-slate-500 text-sm">Nikmati pengalaman membaca yang fokus dan nyaman tanpa gangguan iklan apapun.</p>
                </div>
                <div class="bg-white p-8 rounded-2xl shadow-sm border border-slate-100 text-center hover:shadow-md transition">
                    <div class="w-14 h-14 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center text-2xl mx-auto mb-4">
                        📱
                    </div>
                    <h3 class="font-bold text-lg text-slate-800 mb-2">Multi Device</h3>
                    <p class="text-slate-500 text-sm">Akses akun Anda dari smartphone, tablet, atau desktop. Sinkronisasi otomatis.</p>
                </div>
            </div>
        </div>

        <div class="max-w-3xl mx-auto animate-fade-up" style="animation-delay: 0.3s;">
            <h2 class="text-2xl font-bold text-slate-900 mb-8 text-center">Pertanyaan Umum</h2>
            <div class="space-y-4">
                <div class="bg-white rounded-xl p-6 shadow-sm border border-slate-100">
                    <h3 class="font-bold text-slate-800 mb-2 text-sm md:text-base">Apakah langganan diperpanjang otomatis?</h3>
                    <p class="text-slate-500 text-sm">Tidak, sistem kami menggunakan sistem <i>one-time payment</i> untuk durasi tertentu. Anda perlu membeli paket lagi jika masa aktif habis.</p>
                </div>
                <div class="bg-white rounded-xl p-6 shadow-sm border border-slate-100">
                    <h3 class="font-bold text-slate-800 mb-2 text-sm md:text-base">Metode pembayaran apa saja yang tersedia?</h3>
                    <p class="text-slate-500 text-sm">Kami mendukung berbagai metode pembayaran melalui Payment Gateway, termasuk Transfer Bank, E-Wallet (GoPay, OVO), dan QRIS.</p>
                </div>
                <div class="bg-white rounded-xl p-6 shadow-sm border border-slate-100">
                    <h3 class="font-bold text-slate-800 mb-2 text-sm md:text-base">Apakah saya bisa membatalkan langganan?</h3>
                    <p class="text-slate-500 text-sm">Pembelian paket bersifat final dan tidak dapat dikembalikan (non-refundable). Namun Anda bisa menikmati layanan hingga masa aktif berakhir.</p>
                </div>
            </div>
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