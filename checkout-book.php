<?php
session_start();
require_once 'config.php';
require_once 'functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

$book_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$user_id = getUserId();

if ($book_id <= 0) {
    redirect('index.php');
}

// Ambil data buku
$query = "SELECT * FROM books WHERE id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $book_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$book = mysqli_fetch_assoc($result);

if (!$book) {
    redirect('index.php');
}

// Cek apakah buku gratis
if ($book['is_free'] == 1) {
    redirect('book-detail.php?id=' . $book_id);
}

// Cek apakah sudah dibeli
if (hasPurchasedBook($conn, $user_id, $book_id)) {
    redirect('book-detail.php?id=' . $book_id . '&error=already_purchased');
}

// Ambil data user
$user_query = "SELECT * FROM users WHERE id = ?";
$stmt = mysqli_prepare($conn, $user_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$user_result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($user_result);

// Generate Order ID
$order_id = 'BOOK-' . $book_id . '-' . $user_id . '-' . time();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - <?php echo htmlspecialchars($book['title']); ?></title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <script type="text/javascript" src="<?php echo MIDTRANS_SNAP_URL; ?>" data-client-key="<?php echo MIDTRANS_CLIENT_KEY; ?>"></script>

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

        /* Glassmorphism Navbar */
        .glass-nav {
            background: rgba(255, 255, 255, 0.8);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.5);
        }
    </style>
</head>
<body class="text-slate-800 antialiased min-h-screen flex flex-col">

    <nav class="glass-nav sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-20">
                <a href="index.php" class="flex items-center gap-3 group">
                    <div class="relative w-10 h-10 flex items-center justify-center bg-gradient-to-br from-indigo-600 to-blue-500 rounded-xl shadow-lg shadow-indigo-500/20 group-hover:scale-105 transition-transform duration-300">
                        <img src="logo/logo.png" alt="LitBook" class="w-6 h-6 object-contain brightness-0 invert" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                        <svg style="display:none;" class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                    </div>
                    <span class="text-xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-slate-800 to-slate-600">LitBook</span>
                </a>
            </div>
        </div>
    </nav>

    <main class="flex-grow container mx-auto px-4 py-12">
        <div class="max-w-5xl mx-auto">
            
            <div class="text-center mb-10 animate-fade-up">
                <h1 class="text-3xl md:text-4xl font-extrabold text-slate-900 mb-3">Checkout Pembelian</h1>
                <p class="text-slate-500 text-lg">Selesaikan pembayaran untuk mulai membaca buku pilihan Anda.</p>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 animate-fade-up" style="animation-delay: 0.1s;">
                
                <div class="lg:col-span-2 space-y-6">
                    
                    <div class="bg-white rounded-3xl p-8 border border-slate-100 shadow-xl shadow-slate-200/50">
                        <div class="flex items-center gap-3 mb-6 pb-4 border-b border-slate-100">
                            <span class="bg-indigo-50 text-indigo-600 p-2 rounded-lg">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                            </span>
                            <h2 class="text-xl font-bold text-slate-800">Detail Pesanan</h2>
                        </div>

                        <div class="flex flex-col md:flex-row gap-6">
                            <div class="w-full md:w-32 aspect-[2/3] bg-slate-100 rounded-xl overflow-hidden shadow-md flex-shrink-0">
                                <?php if ($book['cover_image'] && file_exists('uploads/covers/' . $book['cover_image'])): ?>
                                    <img src="uploads/covers/<?php echo htmlspecialchars($book['cover_image']); ?>" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <div class="w-full h-full flex flex-col items-center justify-center text-slate-400">
                                        <span class="text-3xl mb-1">📘</span>
                                        <span class="text-xs font-bold">Cover</span>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="flex-grow">
                                <span class="inline-block px-3 py-1 rounded-full bg-indigo-50 text-indigo-600 text-xs font-bold uppercase tracking-wide mb-2">Buku Premium</span>
                                <h3 class="text-2xl font-bold text-slate-900 mb-2 leading-tight"><?php echo htmlspecialchars($book['title']); ?></h3>
                                <p class="text-slate-500 text-sm mb-4">Penulis: <span class="font-medium text-slate-700"><?php echo htmlspecialchars($book['author']); ?></span></p>
                                <p class="text-slate-600 text-sm leading-relaxed line-clamp-3 mb-4">
                                    <?php echo htmlspecialchars(substr($book['description'], 0, 200)) . '...'; ?>
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="bg-white rounded-3xl p-8 border border-slate-100 shadow-sm">
                        <div class="flex items-center gap-3 mb-6 pb-4 border-b border-slate-100">
                            <span class="bg-emerald-50 text-emerald-600 p-2 rounded-lg">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                            </span>
                            <h2 class="text-xl font-bold text-slate-800">Informasi Pembeli</h2>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label class="block text-xs font-bold text-slate-400 uppercase mb-1">Nama Lengkap</label>
                                <p class="text-slate-700 font-semibold text-lg"><?php echo htmlspecialchars($user['full_name']); ?></p>
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-400 uppercase mb-1">Email</label>
                                <p class="text-slate-700 font-semibold text-lg"><?php echo htmlspecialchars($user['email']); ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-1">
                    <div class="bg-white rounded-3xl p-8 border border-slate-100 shadow-xl shadow-indigo-100/50 sticky top-24">
                        <h2 class="text-xl font-bold text-slate-800 mb-6">Ringkasan Pembayaran</h2>
                        
                        <div class="space-y-3 mb-6">
                            <div class="flex justify-between items-center text-sm">
                                <span class="text-slate-500">Harga Buku</span>
                                <span class="font-medium text-slate-700"><?php echo formatRupiah($book['price']); ?></span>
                            </div>
                            <div class="flex justify-between items-center text-sm">
                                <span class="text-slate-500">Biaya Layanan</span>
                                <span class="font-bold text-emerald-600">Gratis</span>
                            </div>
                            <div class="h-px bg-slate-100 my-2"></div>
                            <div class="flex justify-between items-center">
                                <span class="text-base font-bold text-slate-800">Total Bayar</span>
                                <span class="text-2xl font-extrabold text-indigo-600"><?php echo formatRupiah($book['price']); ?></span>
                            </div>
                        </div>

                        <div class="mb-6">
                            <p class="text-xs text-slate-400 font-medium mb-2 text-center">Metode Pembayaran Tersedia:</p>
                            <div class="flex justify-center gap-3 opacity-60 grayscale hover:grayscale-0 transition-all duration-300">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/8/86/Gopay_logo.svg" class="h-" alt="GoPay">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/e/eb/Logo_ovo_purple.svg" class="h-4" alt="OVO">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/5/5c/Bank_Central_Asia.svg/2560px-Bank_Central_Asia.svg.png" class="h-4" alt="BCA">
                                <img src="https://upload.wikimedia.org/wikipedia/commons/9/9d/Logo_Indomaret.png" class="h-4" alt="Indomaret">
                            </div>
                        </div>

                        <button id="pay-button" class="w-full py-4 rounded-xl font-bold text-white bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 shadow-lg shadow-indigo-200 transform hover:-translate-y-1 transition-all duration-300 flex items-center justify-center gap-2">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                            Bayar Sekarang
                        </button>
                        
                        <p class="text-xs text-slate-400 text-center mt-4">
                            Transaksi aman & terenkripsi oleh Midtrans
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
        
        payButton.addEventListener('click', function() {
            // Loading State
            payButton.disabled = true;
            payButton.innerHTML = '<svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg> Memproses...';
            
            // Request Snap Token
            fetch('payment-process.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    type: 'book',
                    book_id: <?php echo $book_id; ?>,
                    amount: <?php echo $book['price']; ?>,
                    order_id: '<?php echo $order_id; ?>'
                })
            })
            .then(response => response.json())
            .then(data => {
                console.log('Payment Response:', data);
                
                if (data.success) {
                    if (data.mode === 'mock') {
                        // MODE SIMULASI
                        setTimeout(() => {
                            alert('🎉 PEMBAYARAN TEST BERHASIL!\n\n(Mode Simulasi Aktif)');
                            window.location.href = 'payment-finish.php?order_id=<?php echo $order_id; ?>&status=success&type=book&mode=mock';
                        }, 1000);
                    } else {
                        // MODE MIDTRANS
                        snap.pay(data.snap_token, {
                            onSuccess: function(result) {
                                window.location.href = 'payment-finish.php?order_id=' + result.order_id + '&status=success&type=book&mode=midtrans';
                            },
                            onPending: function(result) {
                                window.location.href = 'payment-finish.php?order_id=' + result.order_id + '&status=pending&type=book&mode=midtrans';
                            },
                            onError: function(result) {
                                window.location.href = 'payment-finish.php?order_id=' + result.order_id + '&status=error&type=book&mode=midtrans';
                            },
                            onClose: function() {
                                payButton.disabled = false;
                                payButton.innerHTML = 'Bayar Sekarang';
                                alert('Anda menutup popup pembayaran. Silakan coba lagi.');
                            }
                        });
                    }
                } else {
                    alert('Error: ' + data.message);
                    payButton.disabled = false;
                    payButton.innerHTML = 'Bayar Sekarang';
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Terjadi kesalahan koneksi.');
                payButton.disabled = false;
                payButton.innerHTML = 'Bayar Sekarang';
            });
        });
    </script>
</body>
</html>