<?php
require_once '../config.php';

// Cek login admin
if (!isLoggedIn() || !isAdmin()) {
    redirect('../login.php');
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password     = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error = 'Semua field wajib diisi';
    } elseif ($new_password !== $confirm_password) {
        $error = 'Konfirmasi password tidak cocok';
    } elseif (strlen($new_password) < 6) {
        $error = 'Password baru minimal 6 karakter';
    } else {
        $user_id = $_SESSION['user_id'];

        // Ambil password lama
        $query = "SELECT password FROM users WHERE id = ? LIMIT 1";
        $stmt  = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $user   = mysqli_fetch_assoc($result);

        if ($user && password_verify($current_password, $user['password'])) {
            // Update password baru
            $new_hashed = password_hash($new_password, PASSWORD_DEFAULT);

            $update = "UPDATE users SET password = ? WHERE id = ?";
            $stmt2  = mysqli_prepare($conn, $update);
            mysqli_stmt_bind_param($stmt2, "si", $new_hashed, $user_id);

            if (mysqli_stmt_execute($stmt2)) {
                $success = 'Password berhasil diperbarui';
            } else {
                $error = 'Gagal memperbarui password';
            }
        } else {
            $error = 'Password lama salah';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Ubah Password Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-purple-600 to-indigo-700 min-h-screen flex items-center justify-center p-4">

<div class="w-full max-w-md bg-white rounded-2xl shadow-xl p-8">
    <h1 class="text-2xl font-bold text-center text-gray-800 mb-6">
        🔑 Ubah Password
    </h1>

    <?php if ($error): ?>
        <div class="mb-4 bg-red-50 border-l-4 border-red-500 text-red-700 p-3 rounded">
            <?= $error ?>
        </div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="mb-4 bg-green-50 border-l-4 border-green-500 text-green-700 p-3 rounded">
            <?= $success ?>
        </div>
    <?php endif; ?>

    <form method="POST" class="space-y-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">
                Password Lama
            </label>
            <input type="password" name="current_password" required
                   class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-purple-400">
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">
                Password Baru
            </label>
            <input type="password" name="new_password" required
                   class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-purple-400">
        </div>

        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">
                Konfirmasi Password Baru
            </label>
            <input type="password" name="confirm_password" required
                   class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-purple-400">
        </div>

        <button type="submit"
                class="w-full bg-gradient-to-r from-purple-600 to-indigo-600 text-white py-3 rounded-lg font-semibold hover:opacity-90 transition">
            Simpan Perubahan
        </button>
    </form>

    <div class="text-center mt-6">
        <a href="dashboard.php" class="text-sm text-purple-600 hover:underline">
            ← Kembali ke Dashboard
        </a>
    </div>
</div>

</body>
</html>
        