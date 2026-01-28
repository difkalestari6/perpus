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

// Pagination
$limit = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $limit;

// Filter & Search
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$role_filter = isset($_GET['role']) ? sanitize($_GET['role']) : '';
$verified_filter = isset($_GET['verified']) ? sanitize($_GET['verified']) : '';

// Build query
$where = array();
$params = array();
$types = "";

if (!empty($search)) {
    $where[] = "(username LIKE ? OR email LIKE ? OR full_name LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= "sss";
}

if (!empty($role_filter)) {
    $where[] = "role = ?";
    $params[] = $role_filter;
    $types .= "s";
}

if ($verified_filter !== '') {
    $where[] = "email_verified = ?";
    $params[] = (int)$verified_filter;
    $types .= "i";
}

$where_clause = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

// Count total
$count_query = "SELECT COUNT(*) as total FROM users $where_clause";
$count_stmt = mysqli_prepare($conn, $count_query);
if (!empty($params)) {
    mysqli_stmt_bind_param($count_stmt, $types, ...$params);
}
mysqli_stmt_execute($count_stmt);
$count_result = mysqli_stmt_get_result($count_stmt);
$total_users = 0;
if ($count_result) {
    $count_data = mysqli_fetch_assoc($count_result);
    $total_users = $count_data['total'];
}
$total_pages = ceil($total_users / $limit);

// Get users
$query = "SELECT * FROM users $where_clause ORDER BY created_at DESC LIMIT ? OFFSET ?";
$params[] = $limit;
$params[] = $offset;
$types .= "ii";

$stmt = mysqli_prepare($conn, $query);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$users_result = mysqli_stmt_get_result($stmt);

// Tampilkan pesan dari session
if (isset($_SESSION['success_message'])) {
    $success = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

if (isset($_SESSION['error_message'])) {
    $error = $_SESSION['error_message'];
    unset($_SESSION['error_message']);
}

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        $user_id = (int)$_POST['user_id'];

        // Cek jangan hapus admin terakhir
        $admin_count = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as total FROM users WHERE role = 'admin'"))['total'];
        $user_to_delete = mysqli_fetch_assoc(mysqli_query($conn, "SELECT role FROM users WHERE id = $user_id"));

        if ($user_to_delete['role'] === 'admin' && $admin_count <= 1) {
            $_SESSION['error_message'] = "Tidak dapat menghapus admin terakhir!";
            header("Location: users.php");
            exit();
        } else {
            $delete_query = "DELETE FROM users WHERE id = ?";
            $delete_stmt = mysqli_prepare($conn, $delete_query);
            mysqli_stmt_bind_param($delete_stmt, "i", $user_id);

            if (mysqli_stmt_execute($delete_stmt)) {
                $_SESSION['success_message'] = "User berhasil dihapus!";
                header("Location: users.php");
                exit();
            } else {
                $_SESSION['error_message'] = "Gagal menghapus user!";
                header("Location: users.php");
                exit();
            }
        }
    }

    if ($action === 'verify') {
        $user_id = (int)$_POST['user_id'];
        $verify_query = "UPDATE users SET email_verified = 1, verification_token = NULL WHERE id = ?";
        $verify_stmt = mysqli_prepare($conn, $verify_query);
        mysqli_stmt_bind_param($verify_stmt, "i", $user_id);

        if (mysqli_stmt_execute($verify_stmt)) {
            $_SESSION['success_message'] = "Email berhasil diverifikasi!";
            header("Location: users.php");
            exit();
        } else {
            $_SESSION['error_message'] = "Gagal memverifikasi email!";
            header("Location: users.php");
            exit();
        }
    }

    if ($action === 'edit') {
        $user_id = (int)$_POST['user_id'];
        $username = sanitize($_POST['username']);
        $email = sanitize($_POST['email']);
        $full_name = sanitize($_POST['full_name']);
        $role = sanitize($_POST['role']);

        // Validasi
        if (empty($username) || empty($email) || empty($full_name)) {
            $_SESSION['error_message'] = "Semua field harus diisi!";
            header("Location: users.php");
            exit();
        } else {
            // Cek username/email duplikat
            $check_query = "SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ?";
            $check_stmt = mysqli_prepare($conn, $check_query);
            mysqli_stmt_bind_param($check_stmt, "ssi", $username, $email, $user_id);
            mysqli_stmt_execute($check_stmt);

            if (mysqli_num_rows(mysqli_stmt_get_result($check_stmt)) > 0) {
                $_SESSION['error_message'] = "Username atau email sudah digunakan!";
                header("Location: users.php");
                exit();
            } else {
                $update_query = "UPDATE users SET username = ?, email = ?, full_name = ?, role = ? WHERE id = ?";
                $update_stmt = mysqli_prepare($conn, $update_query);
                mysqli_stmt_bind_param($update_stmt, "ssssi", $username, $email, $full_name, $role, $user_id);

                if (mysqli_stmt_execute($update_stmt)) {
                    $_SESSION['success_message'] = "User berhasil diupdate!";
                    header("Location: users.php");
                    exit();
                } else {
                    $_SESSION['error_message'] = "Gagal mengupdate user!";
                    header("Location: users.php");
                    exit();
                }
            }
        }
    }
}

// Get user detail for modal
$user_detail = null;
$purchases = array();
$subscription = null;

if (isset($_GET['detail'])) {
    $detail_id = (int)$_GET['detail'];
    $detail_query = "SELECT * FROM users WHERE id = ?";
    $detail_stmt = mysqli_prepare($conn, $detail_query);
    mysqli_stmt_bind_param($detail_stmt, "i", $detail_id);
    mysqli_stmt_execute($detail_stmt);
    $user_detail = mysqli_fetch_assoc(mysqli_stmt_get_result($detail_stmt));

    if ($user_detail) {
        // Get purchases
        $purchases = getUserPurchasedBooks($conn, $detail_id);

        // Get subscription
        $subscription = getUserSubscription($conn, $detail_id);
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola User - Admin Pustaka</title>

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
                <h1 class="text-2xl font-bold text-slate-800">Manajemen Pengguna</h1>
                <p class="text-sm text-slate-500 mt-1">Kelola data member, hak akses, dan status verifikasi.</p>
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

            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 animate-fadeIn">
                <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="md:col-span-1">
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Pencarian</label>
                        <div class="relative">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-4 w-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </span>
                            <input type="text" name="search" placeholder="Nama, email, username..." value="<?php echo htmlspecialchars($search); ?>"
                                class="w-full pl-10 pr-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Role Akun</label>
                        <select name="role" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition cursor-pointer">
                            <option value="">Semua Role</option>
                            <option value="user" <?php echo $role_filter === 'user' ? 'selected' : ''; ?>>User</option>
                            <option value="admin" <?php echo $role_filter === 'admin' ? 'selected' : ''; ?>>Admin</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Status Verifikasi</label>
                        <select name="verified" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition cursor-pointer">
                            <option value="">Semua Status</option>
                            <option value="1" <?php echo $verified_filter === '1' ? 'selected' : ''; ?>>Terverifikasi</option>
                            <option value="0" <?php echo $verified_filter === '0' ? 'selected' : ''; ?>>Pending</option>
                        </select>
                    </div>

                    <div class="flex items-end gap-2">
                        <button type="submit" class="flex-1 px-4 py-2.5 bg-indigo-600 text-white rounded-xl hover:bg-indigo-700 font-semibold shadow-md transition transform active:scale-95">
                            Filter Data
                        </button>
                        <a href="users.php" class="px-4 py-2.5 bg-slate-100 text-slate-600 rounded-xl hover:bg-slate-200 font-semibold transition text-center">
                            Reset
                        </a>
                    </div>
                </form>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden animate-fadeIn" style="animation-delay: 0.1s">
                <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                    <div>
                        <h3 class="font-bold text-slate-800 text-lg">Daftar Pengguna</h3>
                        <p class="text-sm text-slate-500">Menampilkan halaman <?php echo $page; ?> dari <?php echo $total_pages; ?></p>
                    </div>
                    <span class="text-xs font-semibold bg-indigo-100 text-indigo-600 px-3 py-1 rounded-full">
                        Total: <?php echo $total_users; ?> User
                    </span>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500 border-b border-slate-200">
                                <th class="px-6 py-4 font-semibold">User</th>
                                <th class="px-6 py-4 font-semibold">Kontak</th>
                                <th class="px-6 py-4 font-semibold">Role</th>
                                <th class="px-6 py-4 font-semibold">Status</th>
                                <th class="px-6 py-4 font-semibold">Bergabung</th>
                                <th class="px-6 py-4 font-semibold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            <?php
                            $no = $offset + 1;
                            while ($user = mysqli_fetch_assoc($users_result)):
                                $initial = strtoupper(substr($user['username'], 0, 1));
                            ?>
                                <tr class="hover:bg-slate-50 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-3">
                                            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 flex items-center justify-center text-white font-bold shadow-sm shrink-0">
                                                <?php echo $initial; ?>
                                            </div>
                                            <div>
                                                <div class="font-bold text-slate-800"><?php echo htmlspecialchars($user['full_name']); ?></div>
                                                <div class="text-slate-400 text-xs">@<?php echo htmlspecialchars($user['username']); ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 text-slate-600">
                                        <?php echo htmlspecialchars($user['email']); ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php if ($user['role'] === 'admin'): ?>
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-bold bg-purple-50 text-purple-700 border border-purple-100">
                                                🛡️ Admin
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center px-2.5 py-1 rounded-md text-xs font-bold bg-blue-50 text-blue-700 border border-blue-100">
                                                👤 User
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4">
                                        <?php if ($user['email_verified']): ?>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-emerald-100 text-emerald-700">
                                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Verified
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium bg-amber-100 text-amber-700">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span> Pending
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-6 py-4 text-slate-500 text-xs">
                                        <?php echo date('d M Y', strtotime($user['created_at'])); ?>
                                    </td>
                                    <td class="px-6 py-4 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="?detail=<?php echo $user['id']; ?>" class="p-2 text-slate-500 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Lihat Detail">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                                </svg>
                                            </a>

                                            <button onclick="openEditModal(<?php echo htmlspecialchars(json_encode($user)); ?>)" class="p-2 text-slate-500 hover:text-indigo-600 hover:bg-indigo-50 rounded-lg transition" title="Edit User">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                </svg>
                                            </button>

                                            <?php if (!$user['email_verified']): ?>
                                                <form method="POST" class="inline" onsubmit="return confirm('Verifikasi email user ini secara manual?')">
                                                    <input type="hidden" name="action" value="verify">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <button type="submit" class="p-2 text-slate-500 hover:text-emerald-600 hover:bg-emerald-50 rounded-lg transition" title="Verifikasi Manual">
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                                        </svg>
                                                    </button>
                                                </form>
                                            <?php endif; ?>

                                            <form method="POST" class="inline" onsubmit="return confirm('Yakin hapus user ini? Tindakan ini tidak dapat dibatalkan.')">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                <button type="submit" class="p-2 text-slate-500 hover:text-red-600 hover:bg-red-50 rounded-lg transition" title="Hapus User">
                                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                    </svg>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>

                    <?php if ($total_users == 0): ?>
                        <div class="p-12 text-center text-slate-400">
                            Tidak ada user yang ditemukan dengan filter ini.
                        </div>
                    <?php endif; ?>
                </div>

                <?php if ($total_pages > 1): ?>
                    <div class="p-4 border-t border-slate-100 flex justify-center">
                        <div class="flex gap-2">
                            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo urlencode($role_filter); ?>&verified=<?php echo urlencode($verified_filter); ?>"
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

    <div id="editModal" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center z-50 animate-fadeIn p-4">
        <div class="bg-white rounded-2xl p-8 max-w-md w-full shadow-2xl border border-slate-100 transform transition-all">
            <h2 class="text-xl font-bold mb-6 text-slate-800 flex items-center gap-2">
                <span class="p-2 bg-indigo-100 text-indigo-600 rounded-lg"><svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                    </svg></span>
                Edit User
            </h2>
            <form method="POST" class="space-y-4">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="user_id" id="edit_user_id">

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Username</label>
                    <input type="text" name="username" id="edit_username" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Email</label>
                    <input type="email" name="email" id="edit_email" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Nama Lengkap</label>
                    <input type="text" name="full_name" id="edit_full_name" required class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Role Akun</label>
                    <select name="role" id="edit_role" class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
                        <option value="user">User</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>

                <div class="flex gap-3 pt-4">
                    <button type="button" onclick="closeEditModal()" class="flex-1 px-4 py-2.5 bg-slate-100 text-slate-600 rounded-xl hover:bg-slate-200 font-semibold transition">
                        Batal
                    </button>
                    <button type="submit" class="flex-1 px-4 py-2.5 bg-indigo-600 text-white rounded-xl hover:bg-indigo-700 font-semibold shadow-md transition">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <?php if ($user_detail): ?>
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center z-50 p-4 animate-fadeIn">
            <div class="bg-white rounded-2xl max-w-2xl w-full max-h-[90vh] overflow-y-auto shadow-2xl border border-slate-100">
                <div class="p-6 border-b border-slate-100 flex justify-between items-center sticky top-0 bg-white z-10">
                    <h2 class="text-xl font-bold text-slate-800 flex items-center gap-2">
                        <span class="p-2 bg-blue-100 text-blue-600 rounded-lg">👤</span>
                        Detail User
                    </h2>
                    <a href="users.php" class="p-2 text-slate-400 hover:text-slate-600 rounded-full hover:bg-slate-100 transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </a>
                </div>

                <div class="p-8 space-y-8">
                    <div class="bg-slate-50 rounded-xl p-6 border border-slate-100">
                        <div class="grid grid-cols-2 gap-6">
                            <div>
                                <p class="text-xs font-bold text-slate-500 uppercase mb-1">Username</p>
                                <p class="font-semibold text-slate-800 text-lg">@<?php echo htmlspecialchars($user_detail['username']); ?></p>
                            </div>
                            <div>
                                <p class="text-xs font-bold text-slate-500 uppercase mb-1">Email</p>
                                <p class="font-semibold text-slate-800 text-lg"><?php echo htmlspecialchars($user_detail['email']); ?></p>
                            </div>
                            <div>
                                <p class="text-xs font-bold text-slate-500 uppercase mb-1">Nama Lengkap</p>
                                <p class="font-semibold text-slate-800"><?php echo htmlspecialchars($user_detail['full_name']); ?></p>
                            </div>
                            <div>
                                <p class="text-xs font-bold text-slate-500 uppercase mb-1">Role</p>
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-bold bg-indigo-100 text-indigo-700">
                                    <?php echo ucfirst($user_detail['role']); ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <h3 class="font-bold text-slate-800 mb-4 flex items-center gap-2">
                            <span class="text-yellow-500">⭐</span> Status Langganan
                        </h3>
                        <?php if ($subscription): ?>
                            <div class="bg-gradient-to-r from-emerald-50 to-teal-50 border border-emerald-100 rounded-xl p-5 flex justify-between items-center">
                                <div>
                                    <p class="font-bold text-emerald-800 text-lg"><?php echo $subscription['plan_name']; ?></p>
                                    <p class="text-sm text-emerald-600">Premium Member</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-xs text-emerald-600 uppercase font-bold">Berakhir Pada</p>
                                    <p class="font-mono font-semibold text-emerald-800"><?php echo date('d M Y', strtotime($subscription['end_date'])); ?></p>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="border-2 border-dashed border-slate-200 rounded-xl p-6 text-center text-slate-400">
                                User ini tidak memiliki langganan aktif.
                            </div>
                        <?php endif; ?>
                    </div>

                    <div>
                        <h3 class="font-bold text-slate-800 mb-4 flex items-center gap-2">
                            <span class="text-blue-500">📚</span> Riwayat Pembelian Buku (<?php echo count($purchases); ?>)
                        </h3>
                        <?php if (!empty($purchases)): ?>
                            <div class="space-y-3 max-h-60 overflow-y-auto pr-2 custom-scrollbar">
                                <?php foreach ($purchases as $book): ?>
                                    <div class="flex items-center justify-between p-4 bg-white border border-slate-200 rounded-xl hover:border-indigo-200 transition">
                                        <div>
                                            <p class="font-bold text-slate-800"><?php echo htmlspecialchars($book['title']); ?></p>
                                            <p class="text-xs text-slate-500 mt-1">Dibeli: <?php echo date('d M Y, H:i', strtotime($book['purchased_at'])); ?></p>
                                        </div>
                                        <span class="font-mono font-bold text-slate-700 bg-slate-100 px-3 py-1 rounded-lg">
                                            <?php echo formatRupiah($book['paid_price']); ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <p class="text-slate-500 italic text-sm">Belum ada buku yang dibeli.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <script>
        function openEditModal(user) {
            document.getElementById('edit_user_id').value = user.id;
            document.getElementById('edit_username').value = user.username;
            document.getElementById('edit_email').value = user.email;
            document.getElementById('edit_full_name').value = user.full_name;
            document.getElementById('edit_role').value = user.role;
            document.getElementById('editModal').classList.remove('hidden');
        }

        function closeEditModal() {
            document.getElementById('editModal').classList.add('hidden');
        }
    </script>
</body>

</html>