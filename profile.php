<?php
require_once 'config.php';

// Cek apakah user sudah login
if (!isLoggedIn()) {
    header('Location: login.php');
    exit;
}

$user_id = getUserId();
$message = '';
$error = '';

// ==========================================
// BAGIAN LOGIKA (TIDAK DIUBAH SAMA SEKALI)
// ==========================================

// Ambil data user
$user_query = "SELECT * FROM users WHERE id = ?";
$stmt = mysqli_prepare($conn, $user_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$user_result = mysqli_stmt_get_result($stmt);
$user = mysqli_fetch_assoc($user_result);

// Hitung total spend dari transactions yang completed
$total_spend_query = "SELECT COALESCE(SUM(amount), 0) as total_spend 
                      FROM transactions 
                      WHERE user_id = ? AND status = 'completed'";
$stmt = mysqli_prepare($conn, $total_spend_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$spend_result = mysqli_stmt_get_result($stmt);
$spend_data = mysqli_fetch_assoc($spend_result);
$total_spend = $spend_data['total_spend'];

// Hitung total buku yang dimiliki (dari book_purchases dengan status success)
$total_books_query = "SELECT COUNT(DISTINCT book_id) as total_books 
                      FROM book_purchases 
                      WHERE user_id = ? AND payment_status = 'success'";
$stmt = mysqli_prepare($conn, $total_books_query);
mysqli_stmt_bind_param($stmt, "i", $user_id);
mysqli_stmt_execute($stmt);
$books_result = mysqli_stmt_get_result($stmt);
$books_data = mysqli_fetch_assoc($books_result);
$total_books = $books_data['total_books'];

// Tambah buku gratis yang pernah dibaca (opsional, bisa disesuaikan)
// Jika Anda ingin menghitung semua buku yang bisa diakses user
$free_books_count_query = "SELECT COUNT(*) as free_count FROM books WHERE is_free = 1";
$free_result = mysqli_query($conn, $free_books_count_query);
$free_data = mysqli_fetch_assoc($free_result);
$total_books_accessible = $total_books + $free_data['free_count'];

// Update profil jika form disubmit
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = mysqli_real_escape_string($conn, trim($_POST['full_name']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];

    // Validasi email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format email tidak valid";
    } else {
        // Cek apakah email sudah digunakan user lain
        $check_email = "SELECT id FROM users WHERE email = ? AND id != ?";
        $stmt = mysqli_prepare($conn, $check_email);
        mysqli_stmt_bind_param($stmt, "si", $email, $user_id);
        mysqli_stmt_execute($stmt);
        $email_result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($email_result) > 0) {
            $error = "Email sudah digunakan oleh user lain";
        } else {
            // Update data dasar
            $update_query = "UPDATE users SET full_name = ?, email = ? WHERE id = ?";
            $stmt = mysqli_prepare($conn, $update_query);
            mysqli_stmt_bind_param($stmt, "ssi", $full_name, $email, $user_id);

            if (mysqli_stmt_execute($stmt)) {
                $_SESSION['full_name'] = $full_name;
                $_SESSION['email'] = $email;

                // Update password jika diisi
                if (!empty($current_password) && !empty($new_password)) {
                    // Verifikasi password lama
                    if (password_verify($current_password, $user['password'])) {
                        if ($new_password === $confirm_password) {
                            if (strlen($new_password) >= 6) {
                                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                                $update_pass = "UPDATE users SET password = ? WHERE id = ?";
                                $stmt = mysqli_prepare($conn, $update_pass);
                                mysqli_stmt_bind_param($stmt, "si", $hashed_password, $user_id);
                                mysqli_stmt_execute($stmt);
                                $message = "Profil dan password berhasil diupdate!";
                            } else {
                                $error = "Password baru minimal 6 karakter";
                            }
                        } else {
                            $error = "Konfirmasi password tidak cocok";
                        }
                    } else {
                        $error = "Password lama tidak sesuai";
                    }
                } else {
                    $message = "Profil berhasil diupdate!";
                }

                // Refresh data user
                $stmt = mysqli_prepare($conn, $user_query);
                mysqli_stmt_bind_param($stmt, "i", $user_id);
                mysqli_stmt_execute($stmt);
                $user_result = mysqli_stmt_get_result($stmt);
                $user = mysqli_fetch_assoc($user_result);
            } else {
                $error = "Gagal mengupdate profil";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - Perpustakaan Online</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">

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

        /* Stat Card Hover */
        .stat-card {
            transition: all 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }
    </style>
</head>
<body class="text-slate-800 antialiased min-h-screen flex flex-col">

    <?php include 'assets/navbar.php'; ?>

    <main class="flex-grow container mx-auto px-4 py-8">
        
        <div class="max-w-5xl mx-auto mb-6 animate-fade-up">
            <a href="index.php" class="inline-flex items-center text-slate-500 hover:text-indigo-600 font-medium transition group">
                <div class="w-8 h-8 rounded-full bg-white border border-slate-200 flex items-center justify-center mr-2 group-hover:border-indigo-200 group-hover:bg-indigo-50 transition shadow-sm">
                    <svg class="w-4 h-4 transform group-hover:-translate-x-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                </div>
                Kembali ke Beranda
            </a>
        </div>

        <div class="max-w-5xl mx-auto">
            
            <div class="flex flex-col md:flex-row items-center gap-6 mb-10 animate-fade-up">
                <div class="w-24 h-24 rounded-full bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center text-4xl font-bold text-white shadow-xl ring-4 ring-white">
                    <?php echo strtoupper(substr($user['full_name'], 0, 1)); ?>
                </div>
                <div class="text-center md:text-left">
                    <h1 class="text-3xl font-bold text-slate-900"><?php echo htmlspecialchars($user['full_name']); ?></h1>
                    <p class="text-slate-500 text-lg">@<?php echo htmlspecialchars($user['username']); ?></p>
                    <span class="inline-block mt-2 px-3 py-1 bg-indigo-50 text-indigo-700 text-xs font-bold rounded-full border border-indigo-100 uppercase tracking-wide">
                        <?php echo ucfirst($user['role']); ?> Account
                    </span>
                </div>
            </div>

            <?php if ($message): ?>
                <div class="mb-8 animate-fade-up bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3 rounded-xl flex items-center gap-3 shadow-sm">
                    <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                    <p class="font-medium"><?php echo htmlspecialchars($message); ?></p>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="mb-8 animate-fade-up bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 rounded-xl flex items-center gap-3 shadow-sm">
                    <svg class="w-5 h-5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                    <p class="font-medium"><?php echo htmlspecialchars($error); ?></p>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10 animate-fade-up" style="animation-delay: 0.1s;">
                <div class="stat-card bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-2xl">
                        💰
                    </div>
                    <div>
                        <p class="text-sm text-slate-500 font-medium">Total Pengeluaran</p>
                        <h3 class="text-xl font-bold text-slate-800"><?php echo formatRupiah($total_spend); ?></h3>
                    </div>
                </div>

                <div class="stat-card bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl">
                        📚
                    </div>
                    <div>
                        <p class="text-sm text-slate-500 font-medium">Koleksi Premium</p>
                        <h3 class="text-xl font-bold text-slate-800"><?php echo $total_books; ?> Buku</h3>
                    </div>
                </div>

                <div class="stat-card bg-white p-6 rounded-2xl shadow-sm border border-slate-100 flex items-center gap-4">
                    <div class="w-12 h-12 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-2xl">
                        ⭐
                    </div>
                    <div>
                        <p class="text-sm text-slate-500 font-medium">Status Akun</p>
                        <h3 class="text-xl font-bold text-slate-800"><?php echo ucfirst($user['role']); ?></h3>
                    </div>
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-lg border border-slate-100 overflow-hidden animate-fade-up" style="animation-delay: 0.2s;">
                <div class="p-6 md:p-8 border-b border-slate-100 bg-slate-50/50">
                    <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                        <span>⚙️</span> Pengaturan Akun
                    </h2>
                    <p class="text-slate-500 text-sm mt-1">Perbarui informasi profil dan keamanan akun Anda.</p>
                </div>

                <div class="p-6 md:p-8">
                    <form method="POST" class="space-y-6">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="md:col-span-2">
                                <label class="block text-sm font-bold text-slate-700 mb-2">Username</label>
                                <div class="relative">
                                    <input type="text" value="<?php echo htmlspecialchars($user['username']); ?>" readonly
                                        class="w-full pl-4 pr-10 py-3 bg-slate-100 border border-slate-200 rounded-xl text-slate-500 cursor-not-allowed font-medium focus:outline-none">
                                    <span class="absolute right-4 top-3.5 text-slate-400">🔒</span>
                                </div>
                                <p class="text-xs text-slate-400 mt-1">Username tidak dapat diubah.</p>
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-slate-700 mb-2">Nama Lengkap</label>
                                <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required
                                    class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition text-slate-700">
                            </div>

                            <div>
                                <label class="block text-sm font-bold text-slate-700 mb-2">Email</label>
                                <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required
                                    class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition text-slate-700">
                            </div>
                        </div>

                        <div class="border-t border-slate-100 pt-6 mt-6">
                            <h3 class="text-lg font-bold text-slate-800 mb-4 flex items-center gap-2">
                                <span>🔒</span> Keamanan Password
                            </h3>
                            <div class="bg-indigo-50 border border-indigo-100 rounded-xl p-4 mb-6">
                                <p class="text-sm text-indigo-700">Kosongkan bagian ini jika tidak ingin mengubah password.</p>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div class="md:col-span-2">
                                    <label class="block text-sm font-bold text-slate-700 mb-2">Password Saat Ini</label>
                                    <input type="password" name="current_password"
                                        class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition"
                                        placeholder="Diperlukan untuk konfirmasi perubahan">
                                </div>

                                <div>
                                    <label class="block text-sm font-bold text-slate-700 mb-2">Password Baru</label>
                                    <input type="password" name="new_password"
                                        class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition"
                                        placeholder="Min. 6 karakter">
                                </div>

                                <div>
                                    <label class="block text-sm font-bold text-slate-700 mb-2">Ulangi Password Baru</label>
                                    <input type="password" name="confirm_password"
                                        class="w-full px-4 py-3 bg-white border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition"
                                        placeholder="Pastikan sama dengan password baru">
                                    <div class="text-right mt-2">
                                        <a href="forgot-password.php" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 transition">Lupa Password?</a>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-col-reverse md:flex-row gap-4 pt-4">
                            <a href="index.php" class="w-full md:w-auto px-6 py-3 bg-white border border-slate-300 text-slate-700 rounded-xl font-bold hover:bg-slate-50 transition text-center">
                                Batal
                            </a>
                            <button type="submit" class="w-full md:w-auto flex-1 px-6 py-3 bg-indigo-600 text-white rounded-xl font-bold hover:bg-indigo-700 transition shadow-lg shadow-indigo-200">
                                Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="mt-6 text-center animate-fade-up" style="animation-delay: 0.3s;">
                <p class="text-xs text-slate-400">
                    <span class="font-bold">Catatan:</span> Statistik buku hanya menghitung koleksi premium yang telah Anda beli. Buku gratis dapat diakses tanpa batas oleh semua pengguna.
                </p>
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