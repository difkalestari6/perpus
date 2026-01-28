<?php
session_start();
require_once '../config.php';
require_once '../functions.php';

if (!isAdmin()) {
    redirect('../login.php');
}

$message = '';

// ==========================================
// BAGIAN LOGIKA (TIDAK DIUBAH SAMA SEKALI)
// ==========================================

// Handle Create/Update
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = mysqli_real_escape_string($conn, $_POST['name']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);

    if (isset($_POST['action']) && $_POST['action'] === 'create') {
        $query = "INSERT INTO categories (name, description) VALUES (?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ss", $name, $description);
        mysqli_stmt_execute($stmt);
        $message = 'Kategori berhasil ditambahkan!';
    } elseif (isset($_POST['action']) && $_POST['action'] === 'update') {
        $cat_id = (int)$_POST['cat_id'];
        $query = "UPDATE categories SET name=?, description=? WHERE id=?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "ssi", $name, $description, $cat_id);
        mysqli_stmt_execute($stmt);
        $message = 'Kategori berhasil diupdate!';
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $cat_id = (int)$_GET['delete'];
    $delete_query = "DELETE FROM categories WHERE id = ?";
    $stmt = mysqli_prepare($conn, $delete_query);
    mysqli_stmt_bind_param($stmt, "i", $cat_id);
    mysqli_stmt_execute($stmt);
    $message = 'Kategori berhasil dihapus!';
}

// Get all categories
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name");

// Get category for edit
$edit_cat = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $stmt = mysqli_prepare($conn, "SELECT * FROM categories WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $edit_id);
    mysqli_stmt_execute($stmt);
    $edit_cat = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Kategori - Admin Pustaka</title>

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
                <h1 class="text-2xl font-bold text-slate-800">Kategori Buku</h1>
                <p class="text-sm text-slate-500 mt-1">Kelola genre dan label untuk koleksi buku.</p>
            </div>

            <div class="flex items-center space-x-3">
                <a href="../index.php" class="px-4 py-2 text-sm font-medium text-indigo-600 bg-indigo-50 border border-indigo-100 rounded-lg hover:bg-indigo-100 transition">
                    🌐 Lihat Website
                </a>
            </div>
        </header>

        <div class="p-8 max-w-7xl mx-auto">

            <?php if ($message): ?>
                <div class="animate-fadeIn bg-emerald-50 border-l-4 border-emerald-500 text-emerald-700 p-4 rounded-lg shadow-sm mb-6 flex items-center justify-between">
                    <div class="flex items-center">
                        <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span class="font-medium"><?php echo $message; ?></span>
                    </div>
                    <button onclick="this.parentElement.style.display='none'" class="text-emerald-500 hover:text-emerald-800">✕</button>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

                <div class="lg:col-span-1">
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 sticky top-28">
                        <h2 class="text-lg font-bold text-slate-800 mb-1">
                            <?php echo $edit_cat ? '✏️ Edit Kategori' : '➕ Tambah Baru'; ?>
                        </h2>
                        <p class="text-xs text-slate-400 mb-6">
                            <?php echo $edit_cat ? 'Ubah detail kategori terpilih.' : 'Buat kategori buku baru.'; ?>
                        </p>

                        <form method="POST" class="space-y-4">
                            <input type="hidden" name="action" value="<?php echo $edit_cat ? 'update' : 'create'; ?>">
                            <?php if ($edit_cat): ?>
                                <input type="hidden" name="cat_id" value="<?php echo $edit_cat['id']; ?>">
                            <?php endif; ?>

                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Kategori <span class="text-red-500">*</span></label>
                                <input type="text" name="name" required
                                    value="<?php echo $edit_cat ? htmlspecialchars($edit_cat['name']) : ''; ?>"
                                    placeholder="Misal: Fiksi Ilmiah"
                                    class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
                            </div>

                            <div>
                                <label class="block text-sm font-semibold text-slate-700 mb-1">Deskripsi</label>
                                <textarea name="description" rows="4"
                                    placeholder="Penjelasan singkat..."
                                    class="w-full px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition"><?php echo $edit_cat ? htmlspecialchars($edit_cat['description']) : ''; ?></textarea>
                            </div>

                            <div class="pt-2 flex gap-2">
                                <?php if ($edit_cat): ?>
                                    <a href="categories.php" class="flex-1 px-4 py-2.5 bg-slate-100 text-slate-600 rounded-xl hover:bg-slate-200 font-semibold text-center text-sm transition">Batal</a>
                                <?php endif; ?>
                                <button type="submit" class="flex-1 px-4 py-2.5 bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-xl hover:shadow-lg hover:from-indigo-700 hover:to-purple-700 font-semibold text-sm transition transform active:scale-95">
                                    <?php echo $edit_cat ? 'Update' : 'Simpan'; ?>
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="lg:col-span-2">
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                        <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                            <h3 class="font-bold text-slate-800">Daftar Kategori</h3>
                            <span class="text-xs font-semibold bg-indigo-100 text-indigo-600 px-3 py-1 rounded-full">Total: <?php echo mysqli_num_rows($categories); ?></span>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse">
                                <thead>
                                    <tr class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500 border-b border-slate-200">
                                        <th class="px-6 py-4 font-semibold w-16 text-center">No</th>
                                        <th class="px-6 py-4 font-semibold">Nama</th>
                                        <th class="px-6 py-4 font-semibold">Deskripsi</th>
                                        <th class="px-6 py-4 font-semibold text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 text-sm">
                                    <?php
                                    mysqli_data_seek($categories, 0);
                                    $no = 1;
                                    while ($cat = mysqli_fetch_assoc($categories)):
                                    ?>
                                        <tr class="hover:bg-slate-50 transition-colors">
                                            <td class="px-6 py-4 text-center text-slate-400 font-mono text-xs">
                                                <?php echo $no++; ?>
                                            </td>
                                            <td class="px-6 py-4">
                                                <span class="inline-flex items-center px-2.5 py-1 rounded-md text-sm font-semibold bg-indigo-50 text-indigo-700 border border-indigo-100">
                                                    <?php echo htmlspecialchars($cat['name']); ?>
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-slate-500">
                                                <?php if ($cat['description']): ?>
                                                    <?php echo htmlspecialchars($cat['description']); ?>
                                                <?php else: ?>
                                                    <span class="text-slate-300 italic">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-6 py-4 text-right">
                                                <div class="flex items-center justify-end gap-2">
                                                    <a href="?edit=<?php echo $cat['id']; ?>" class="p-2 text-slate-500 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Edit">
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                        </svg>
                                                    </a>
                                                    <a href="?delete=<?php echo $cat['id']; ?>"
                                                        onclick="return confirm('Yakin ingin menghapus kategori \'<?php echo htmlspecialchars($cat['name']); ?>\'?')"
                                                        class="p-2 text-slate-500 hover:text-red-600 hover:bg-red-50 rounded-lg transition" title="Hapus">
                                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                        </svg>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>

                            <?php if (mysqli_num_rows($categories) == 0): ?>
                                <div class="p-8 text-center text-slate-400">
                                    Belum ada kategori data.
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </main>

</body>

</html>