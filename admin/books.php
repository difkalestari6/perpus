<?php
session_start();
require_once '../config.php';
require_once '../functions.php';

if (!isAdmin()) {
    redirect('../login.php');
}

$message = '';
$error = '';

// ==========================================
// BAGIAN LOGIKA (TIDAK DIUBAH SAMA SEKALI)
// ==========================================

// Handle Create/Update Book
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'create' || $_POST['action'] === 'update') {
        $title = $_POST['title'];
        $author = $_POST['author'];
        $description = $_POST['description'];
        $content = $_POST['content'] ?? '';
        $price = (float)$_POST['price'];
        $category_id = (int)$_POST['category_id'];
        $is_free = isset($_POST['is_free']) ? 1 : 0;

        $cover_image = null;
        if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] === UPLOAD_ERR_OK) {
            $allowed_types = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            $file_type = $_FILES['cover_image']['type'];

            if (in_array($file_type, $allowed_types)) {
                $file_extension = pathinfo($_FILES['cover_image']['name'], PATHINFO_EXTENSION);
                $new_filename = 'book_' . time() . '_' . uniqid() . '.' . $file_extension;
                $upload_path = '../uploads/covers/' . $new_filename;

                if (!file_exists('../uploads/covers')) {
                    mkdir('../uploads/covers', 0777, true);
                }

                if (move_uploaded_file($_FILES['cover_image']['tmp_name'], $upload_path)) {
                    $cover_image = $new_filename;
                } else {
                    $error = 'Gagal mengupload gambar.';
                }
            } else {
                $error = 'Tipe file tidak diizinkan.';
            }
        }

        if ($_POST['action'] === 'create' && !$error) {
            $query = "INSERT INTO books (title, author, description, content, price, category_id, is_free, cover_image) 
                      VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "ssssdiis", $title, $author, $description, $content, $price, $category_id, $is_free, $cover_image);

            if (mysqli_stmt_execute($stmt)) {
                $book_id = mysqli_insert_id($conn);

                // Get category name
                $cat_query = "SELECT name FROM categories WHERE id = ?";
                $cat_stmt = mysqli_prepare($conn, $cat_query);
                mysqli_stmt_bind_param($cat_stmt, "i", $category_id);
                mysqli_stmt_execute($cat_stmt);
                $cat_result = mysqli_stmt_get_result($cat_stmt);
                $category = mysqli_fetch_assoc($cat_result);

                // Create notification for all users
                createNewBookNotification($book_id, $title, $author, $category['name']);

                header("Location: books.php?manage_chapters=$book_id&success=book_created");
                exit;
            } else {
                $error = 'Gagal menambahkan buku.';
            }
        } elseif ($_POST['action'] === 'update' && !$error) {
            $book_id = (int)$_POST['book_id'];

            if ($cover_image) {
                $old_query = "SELECT cover_image FROM books WHERE id = ?";
                $stmt = mysqli_prepare($conn, $old_query);
                mysqli_stmt_bind_param($stmt, "i", $book_id);
                mysqli_stmt_execute($stmt);
                $result = mysqli_stmt_get_result($stmt);
                $old_book = mysqli_fetch_assoc($result);

                if ($old_book['cover_image'] && file_exists('../uploads/covers/' . $old_book['cover_image'])) {
                    unlink('../uploads/covers/' . $old_book['cover_image']);
                }

                $query = "UPDATE books SET title=?, author=?, description=?, content=?, price=?, category_id=?, is_free=?, cover_image=? WHERE id=?";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, "ssssdiiisi", $title, $author, $description, $content, $price, $category_id, $is_free, $cover_image, $book_id);
            } else {
                $query = "UPDATE books SET title=?, author=?, description=?, content=?, price=?, category_id=?, is_free=? WHERE id=?";
                $stmt = mysqli_prepare($conn, $query);
                mysqli_stmt_bind_param($stmt, "ssssdiii", $title, $author, $description, $content, $price, $category_id, $is_free, $book_id);
            }

            if (mysqli_stmt_execute($stmt)) {
                $message = 'Buku berhasil diupdate!';
            } else {
                $error = 'Gagal mengupdate buku: ' . mysqli_error($conn);
            }
        }
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $book_id = (int)$_GET['delete'];

    $img_query = "SELECT cover_image FROM books WHERE id = ?";
    $stmt = mysqli_prepare($conn, $img_query);
    mysqli_stmt_bind_param($stmt, "i", $book_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $book = mysqli_fetch_assoc($result);

    if ($book['cover_image'] && file_exists('../uploads/covers/' . $book['cover_image'])) {
        unlink('../uploads/covers/' . $book['cover_image']);
    }

    $delete_query = "DELETE FROM books WHERE id = ?";
    $stmt = mysqli_prepare($conn, $delete_query);
    mysqli_stmt_bind_param($stmt, "i", $book_id);

    if (mysqli_stmt_execute($stmt)) {
        $message = 'Buku berhasil dihapus!';
    } else {
        $error = 'Gagal menghapus buku.';
    }
}

// Handle Chapter Create/Update/Delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['chapter_action'])) {
    $book_id = (int)$_POST['book_id'];

    if ($_POST['chapter_action'] === 'create_chapter') {
        $chapter_title = $_POST['chapter_title'];
        $chapter_number = (int)$_POST['chapter_number'];
        $chapter_content = $_POST['chapter_content'];

        $query = "INSERT INTO book_chapters (book_id, chapter_title, chapter_number, content) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "isis", $book_id, $chapter_title, $chapter_number, $chapter_content);

        if (mysqli_stmt_execute($stmt)) {
            // Set has_chapters = 1 di tabel books
            $update_book_query = "UPDATE books SET has_chapters = 1 WHERE id = ?";
            $update_stmt = mysqli_prepare($conn, $update_book_query);
            mysqli_stmt_bind_param($update_stmt, "i", $book_id);
            mysqli_stmt_execute($update_stmt);

            // Get book info for notification
            $book_query = "SELECT title, author FROM books WHERE id = ?";
            $book_stmt = mysqli_prepare($conn, $book_query);
            mysqli_stmt_bind_param($book_stmt, "i", $book_id);
            mysqli_stmt_execute($book_stmt);
            $book_result = mysqli_stmt_get_result($book_stmt);
            $book_info = mysqli_fetch_assoc($book_result);

            // Create notification for new chapter
            createNewChapterNotification($book_id, $book_info['title'], $chapter_number, $chapter_title);

            $message = '✅ Chapter berhasil ditambahkan!';
        } else {
            $error = 'Gagal menambahkan chapter.';
        }
    } elseif ($_POST['chapter_action'] === 'update_chapter') {
        $chapter_id = (int)$_POST['chapter_id'];
        $chapter_title = $_POST['chapter_title'];
        $chapter_number = (int)$_POST['chapter_number'];
        $chapter_content = $_POST['chapter_content'];

        $query = "UPDATE book_chapters SET chapter_title=?, chapter_number=?, content=? WHERE id=?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "sisi", $chapter_title, $chapter_number, $chapter_content, $chapter_id);

        if (mysqli_stmt_execute($stmt)) {
            $message = '✅ Chapter berhasil diupdate!';
        } else {
            $error = 'Gagal mengupdate chapter.';
        }
    } elseif ($_POST['chapter_action'] === 'delete_chapter') {
        $chapter_id = (int)$_POST['chapter_id'];

        $query = "DELETE FROM book_chapters WHERE id=?";
        $stmt = mysqli_prepare($conn, $query);
        mysqli_stmt_bind_param($stmt, "i", $chapter_id);

        if (mysqli_stmt_execute($stmt)) {
            $message = '✅ Chapter berhasil dihapus!';
        } else {
            $error = 'Gagal menghapus chapter.';
        }
    }
}

// Get all books
$books_query = "SELECT b.*, c.name as category_name
                FROM books b 
                LEFT JOIN categories c ON b.category_id = c.id 
                ORDER BY b.created_at DESC";
$books_result = mysqli_query($conn, $books_query);

$categories_query = "SELECT * FROM categories ORDER BY name";
$categories_result = mysqli_query($conn, $categories_query);

$edit_book = null;
if (isset($_GET['edit'])) {
    $edit_id = (int)$_GET['edit'];
    $edit_query = "SELECT * FROM books WHERE id = ?";
    $stmt = mysqli_prepare($conn, $edit_query);
    mysqli_stmt_bind_param($stmt, "i", $edit_id);
    mysqli_stmt_execute($stmt);
    $edit_result = mysqli_stmt_get_result($stmt);
    $edit_book = mysqli_fetch_assoc($edit_result);
}

// Get chapters jika edit_book ada
$chapters = [];
if ($edit_book) {
    $chapters_query = "SELECT * FROM book_chapters WHERE book_id = ? ORDER BY chapter_number ASC";
    $chapters_stmt = mysqli_prepare($conn, $chapters_query);
    mysqli_stmt_bind_param($chapters_stmt, "i", $edit_book['id']);
    mysqli_stmt_execute($chapters_stmt);
    $chapters_result = mysqli_stmt_get_result($chapters_stmt);
    $chapters = mysqli_fetch_all($chapters_result, MYSQLI_ASSOC);
}

$edit_chapter = null;
if (isset($_GET['edit_chapter'])) {
    $chapter_id = (int)$_GET['edit_chapter'];
    $chapter_query = "SELECT * FROM book_chapters WHERE id = ?";
    $chapter_stmt = mysqli_prepare($conn, $chapter_query);
    mysqli_stmt_bind_param($chapter_stmt, "i", $chapter_id);
    mysqli_stmt_execute($chapter_stmt);
    $chapter_result = mysqli_stmt_get_result($chapter_stmt);
    $edit_chapter = mysqli_fetch_assoc($chapter_result);
}

// Mode view
$manage_chapters_mode = isset($_GET['manage_chapters']);
$manage_chapters_book = null;
if ($manage_chapters_mode) {
    $book_id = (int)$_GET['manage_chapters'];
    $book_query = "SELECT * FROM books WHERE id = ?";
    $stmt = mysqli_prepare($conn, $book_query);
    mysqli_stmt_bind_param($stmt, "i", $book_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $manage_chapters_book = mysqli_fetch_assoc($result);

    // Get chapters
    $chapters_query = "SELECT * FROM book_chapters WHERE book_id = ? ORDER BY chapter_number ASC";
    $chapters_stmt = mysqli_prepare($conn, $chapters_query);
    mysqli_stmt_bind_param($chapters_stmt, "i", $book_id);
    mysqli_stmt_execute($chapters_stmt);
    $chapters_result = mysqli_stmt_get_result($chapters_stmt);
    $chapters = mysqli_fetch_all($chapters_result, MYSQLI_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Buku - Admin Pustaka</title>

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

    <main class="flex-1 overflow-y-auto bg-[#F8FAFC]">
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
        <header class="sticky top-0 z-10 bg-white/80 backdrop-blur-md border-b border-slate-200 px-8 py-5 flex items-center justify-between">
            <div>
                <h1 class="text-2xl font-bold text-slate-800">
                    <?php
                    if ($manage_chapters_mode && $manage_chapters_book) {
                        echo 'Kelola Chapter <span class="text-slate-400 font-light mx-2">|</span> <span class="text-indigo-600">' . htmlspecialchars($manage_chapters_book['title']) . '</span>';
                    } else {
                        echo 'Manajemen Buku';
                    }
                    ?>
                </h1>
                <p class="text-sm text-slate-500 mt-1">
                    <?php
                    if ($manage_chapters_mode) {
                        echo 'Atur isi dan urutan bab untuk buku ini.';
                    } else {
                        echo 'Tambah, edit, dan kelola koleksi buku perpustakaan.';
                    }
                    ?>
                </p>
            </div>

            <div class="flex items-center space-x-3">
                <?php if ($manage_chapters_mode): ?>
                    <a href="books.php" class="px-4 py-2 text-sm font-medium text-slate-600 bg-white border border-slate-300 rounded-lg hover:bg-slate-50 transition">
                        ← Kembali ke Daftar
                    </a>
                <?php endif; ?>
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
                        <span><?php echo $message; ?></span>
                    </div>
                    <button onclick="this.parentElement.style.display='none'" class="text-emerald-500 hover:text-emerald-800">✕</button>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="animate-fadeIn bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-lg shadow-sm mb-6 flex items-center justify-between">
                    <div class="flex items-center">
                        <svg class="w-6 h-6 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                        <span><?php echo $error; ?></span>
                    </div>
                    <button onclick="this.parentElement.style.display='none'" class="text-red-500 hover:text-red-800">✕</button>
                </div>
            <?php endif; ?>

            <?php if ($manage_chapters_mode && $manage_chapters_book): ?>

                <?php if (isset($_GET['success']) && $_GET['success'] === 'book_created'): ?>
                    <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm flex items-center justify-center z-50 animate-fadeIn">
                        <div class="bg-white rounded-2xl shadow-2xl p-8 w-full max-w-md text-center border border-slate-100">
                            <div class="w-20 h-20 bg-green-100 rounded-full flex items-center justify-center mx-auto mb-4">
                                <span class="text-4xl">🎉</span>
                            </div>
                            <h2 class="text-2xl font-bold text-slate-800 mb-2">Buku Berhasil Dibuat!</h2>
                            <p class="text-slate-500 mb-6">
                                Buku <strong>"<?php echo htmlspecialchars($manage_chapters_book['title']); ?>"</strong> telah ditambahkan. <br>Sekarang, yuk tambahkan isinya (chapter).
                            </p>
                            <button onclick="this.closest('.fixed').remove()"
                                class="w-full px-6 py-3 bg-indigo-600 text-white rounded-xl hover:bg-indigo-700 font-semibold shadow-lg shadow-indigo-500/30 transition transform hover:-translate-y-1">
                                Mulai Tambah Chapter
                            </button>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <div class="lg:col-span-1">
                        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 sticky top-28">
                            <h2 class="text-lg font-bold text-slate-800 mb-1">
                                <?php echo $edit_chapter ? '✏️ Edit Chapter' : '➕ Tambah Chapter Baru'; ?>
                            </h2>
                            <p class="text-xs text-slate-400 mb-6">Isi formulir di bawah ini dengan lengkap.</p>

                            <form method="POST" class="space-y-4">
                                <input type="hidden" name="book_id" value="<?php echo $manage_chapters_book['id']; ?>">
                                <input type="hidden" name="chapter_action" value="<?php echo $edit_chapter ? 'update_chapter' : 'create_chapter'; ?>">
                                <?php if ($edit_chapter): ?>
                                    <input type="hidden" name="chapter_id" value="<?php echo $edit_chapter['id']; ?>">
                                <?php endif; ?>

                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-1">No. Urut Chapter</label>
                                    <input type="number" name="chapter_number" required min="1"
                                        value="<?php echo $edit_chapter ? $edit_chapter['chapter_number'] : ''; ?>"
                                        class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition">
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-1">Judul Chapter</label>
                                    <input type="text" name="chapter_title" required placeholder="Contoh: Pendahuluan"
                                        value="<?php echo $edit_chapter ? htmlspecialchars($edit_chapter['chapter_title']) : ''; ?>"
                                        class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition">
                                </div>

                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-1">Isi Konten</label>
                                    <textarea name="chapter_content" rows="8" required placeholder="Tulis cerita di sini..."
                                        class="w-full px-4 py-2 bg-slate-50 border border-slate-200 rounded-lg focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition"><?php echo $edit_chapter ? htmlspecialchars($edit_chapter['content']) : ''; ?></textarea>
                                </div>

                                <div class="flex gap-2 pt-2">
                                    <?php if ($edit_chapter): ?>
                                        <a href="books.php?manage_chapters=<?php echo $manage_chapters_book['id']; ?>" class="flex-1 px-4 py-2.5 bg-slate-100 text-slate-700 rounded-xl hover:bg-slate-200 font-semibold text-center text-sm transition">
                                            Batal
                                        </a>
                                    <?php endif; ?>
                                    <button type="submit" class="flex-1 px-4 py-2.5 bg-indigo-600 text-white rounded-xl hover:bg-indigo-700 font-semibold text-sm shadow-md transition">
                                        <?php echo $edit_chapter ? 'Simpan Perubahan' : 'Simpan Chapter'; ?>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="lg:col-span-2">
                        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6">
                            <div class="flex justify-between items-center mb-6">
                                <h3 class="font-bold text-slate-800">Daftar Chapter (<?php echo count($chapters); ?>)</h3>
                            </div>

                            <?php if (empty($chapters)): ?>
                                <div class="text-center py-12 border-2 border-dashed border-slate-200 rounded-xl bg-slate-50">
                                    <div class="text-4xl mb-3">📝</div>
                                    <h3 class="text-slate-600 font-medium">Belum ada chapter</h3>
                                    <p class="text-slate-400 text-sm">Mulai menulis dengan mengisi form di sebelah kiri.</p>
                                </div>
                            <?php else: ?>
                                <div class="space-y-4">
                                    <?php foreach ($chapters as $chapter): ?>
                                        <div class="group relative bg-white border border-slate-100 rounded-xl p-5 hover:border-indigo-200 hover:shadow-md transition-all">
                                            <div class="flex justify-between items-start">
                                                <div>
                                                    <div class="flex items-center gap-2 mb-1">
                                                        <span class="bg-indigo-50 text-indigo-700 text-xs font-bold px-2 py-1 rounded">Bab <?php echo $chapter['chapter_number']; ?></span>
                                                        <h4 class="font-bold text-slate-800 text-lg group-hover:text-indigo-600 transition">
                                                            <?php echo htmlspecialchars($chapter['chapter_title']); ?>
                                                        </h4>
                                                    </div>
                                                    <p class="text-slate-500 text-sm line-clamp-2 pl-1 border-l-2 border-slate-200 mt-2">
                                                        <?php echo htmlspecialchars(substr($chapter['content'], 0, 200)); ?>...
                                                    </p>
                                                </div>
                                                <div class="flex flex-col gap-2 ml-4">
                                                    <a href="books.php?manage_chapters=<?php echo $manage_chapters_book['id']; ?>&edit_chapter=<?php echo $chapter['id']; ?>"
                                                        class="p-2 text-blue-600 bg-blue-50 rounded-lg hover:bg-blue-600 hover:text-white transition" title="Edit">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                        </svg>
                                                    </a>
                                                    <form method="POST" onsubmit="return confirm('Yakin hapus chapter ini?')">
                                                        <input type="hidden" name="book_id" value="<?php echo $manage_chapters_book['id']; ?>">
                                                        <input type="hidden" name="chapter_action" value="delete_chapter">
                                                        <input type="hidden" name="chapter_id" value="<?php echo $chapter['id']; ?>">
                                                        <button type="submit" class="p-2 text-red-600 bg-red-50 rounded-lg hover:bg-red-600 hover:text-white transition" title="Hapus">
                                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                                            </svg>
                                                        </button>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            <?php else: ?>

                <div class="grid grid-cols-1 xl:grid-cols-2 gap-8">

                    <div class="xl:col-span-1">
                        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 p-6 sticky top-28">
                            <h2 class="text-lg font-bold text-slate-800 mb-1">
                                <?php echo $edit_book ? '✏️ Edit Buku' : '➕ Tambah Buku Baru'; ?>
                            </h2>
                            <p class="text-xs text-slate-400 mb-6">Lengkapi informasi buku di bawah ini.</p>

                            <form method="POST" enctype="multipart/form-data" class="space-y-5">
                                <input type="hidden" name="action" value="<?php echo $edit_book ? 'update' : 'create'; ?>">
                                <?php if ($edit_book): ?>
                                    <input type="hidden" name="book_id" value="<?php echo $edit_book['id']; ?>">
                                <?php endif; ?>

                                <div>
                                    <label class="block text-sm font-semibold text-slate-700 mb-2">Cover Buku</label>
                                    <div class="flex gap-4 items-start">
                                        <div id="imagePreview" class="w-32 h-44 bg-slate-100 border-2 border-dashed border-slate-300 rounded-lg overflow-hidden flex items-center justify-center shrink-0">
                                            <?php if ($edit_book && $edit_book['cover_image']): ?>
                                                <img src="../uploads/covers/<?php echo htmlspecialchars($edit_book['cover_image']); ?>" class="w-full h-full object-cover">
                                            <?php else: ?>
                                                <span class="text-slate-400 text-xs">No Img</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="flex-1">
                                            <input type="file" name="cover_image" accept="image/*" onchange="previewImage(event)"
                                                class="block w-full text-sm text-slate-500
                                                file:mr-4 file:py-2.5 file:px-4
                                                file:rounded-full file:border-0
                                                file:text-sm file:font-semibold
                                                file:bg-indigo-50 file:text-indigo-700
                                                hover:file:bg-indigo-100
                                                cursor-pointer">
                                            <p class="text-xs text-slate-400 mt-2">JPG, PNG, WEBP. Max 2MB.</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div class="md:col-span-2">
                                        <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Judul Buku</label>
                                        <input type="text" name="title" required
                                            value="<?php echo $edit_book ? htmlspecialchars($edit_book['title']) : ''; ?>"
                                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Penulis</label>
                                        <input type="text" name="author" required
                                            value="<?php echo $edit_book ? htmlspecialchars($edit_book['author']) : ''; ?>"
                                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Kategori</label>
                                        <select name="category_id" required class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
                                            <option value="">Pilih...</option>
                                            <?php
                                            mysqli_data_seek($categories_result, 0);
                                            while ($cat = mysqli_fetch_assoc($categories_result)):
                                            ?>
                                                <option value="<?php echo $cat['id']; ?>"
                                                    <?php echo ($edit_book && $edit_book['category_id'] == $cat['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($cat['name']); ?>
                                                </option>
                                            <?php endwhile; ?>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Harga (Rp)</label>
                                        <input type="number" name="price" step="1000" min="0"
                                            value="<?php echo $edit_book ? $edit_book['price'] : '0'; ?>"
                                            class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition">
                                    </div>

                                    <div class="flex items-center pt-5">
                                        <label class="flex items-center cursor-pointer select-none">
                                            <div class="relative">
                                                <input type="checkbox" name="is_free" value="1" class="sr-only peer" <?php echo ($edit_book && $edit_book['is_free']) ? 'checked' : ''; ?>>
                                                <div class="w-10 h-6 bg-slate-200 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500"></div>
                                            </div>
                                            <span class="ml-3 text-sm font-medium text-slate-600">Gratis?</span>
                                        </label>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-bold text-slate-500 uppercase mb-1">Sinopsis</label>
                                    <textarea name="description" rows="4" required
                                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition"><?php echo $edit_book ? htmlspecialchars($edit_book['description']) : ''; ?></textarea>
                                </div>

                                <div class="flex gap-3 pt-2">
                                    <?php if ($edit_book): ?>
                                        <a href="books.php" class="px-5 py-3 bg-slate-100 text-slate-600 rounded-xl hover:bg-slate-200 font-semibold transition text-center">Batal</a>
                                    <?php endif; ?>
                                    <button type="submit" class="flex-1 px-5 py-3 bg-gradient-to-r from-indigo-600 to-purple-600 text-white rounded-xl hover:shadow-lg hover:from-indigo-700 hover:to-purple-700 font-semibold transition transform active:scale-95">
                                        <?php echo $edit_book ? 'Update Buku' : 'Simpan Buku Baru'; ?>
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="xl:col-span-1">
                        <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                            <div class="p-6 border-b border-slate-100 flex flex-col sm:flex-row justify-between items-center gap-4 bg-slate-50/50">
                                <div class="flex items-center gap-2">
                                    <h3 class="font-bold text-slate-800">Daftar Koleksi</h3>
                                    <span class="text-xs font-semibold bg-indigo-100 text-indigo-600 px-3 py-1 rounded-full"><?php echo mysqli_num_rows($books_result); ?></span>
                                </div>
                                <div class="relative w-full sm:w-64">
                                    <input type="text" id="searchInput" placeholder="Cari judul buku..."
                                        class="w-full pl-9 pr-4 py-2 text-sm bg-white border border-slate-200 rounded-lg focus:outline-none focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500 transition">
                                    <svg class="w-4 h-4 absolute left-3 top-2.5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                                    </svg>
                                </div>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="w-full text-left border-collapse" id="bookTable">
                                    <thead>
                                        <tr class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500 border-b border-slate-200">
                                            <th class="px-6 py-4 font-semibold">Buku</th>
                                            <th class="px-6 py-4 font-semibold">Info</th>
                                            <th class="px-6 py-4 font-semibold text-right">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 text-sm">
                                        <?php
                                        mysqli_data_seek($books_result, 0); // Reset pointer
                                        while ($book = mysqli_fetch_assoc($books_result)):
                                            // Count chapters
                                            $chapter_count_query = "SELECT COUNT(*) as total FROM book_chapters WHERE book_id = ?";
                                            $stmt = mysqli_prepare($conn, $chapter_count_query);
                                            mysqli_stmt_bind_param($stmt, "i", $book['id']);
                                            mysqli_stmt_execute($stmt);
                                            $chapter_count = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt))['total'];
                                        ?>
                                            <tr class="hover:bg-slate-50 transition-colors book-row">
                                                <td class="px-6 py-4">
                                                    <div class="flex items-center gap-4">
                                                        <div class="w-12 h-16 rounded-md overflow-hidden bg-slate-200 shadow-sm shrink-0">
                                                            <?php if ($book['cover_image']): ?>
                                                                <img src="../uploads/covers/<?php echo htmlspecialchars($book['cover_image']); ?>" class="w-full h-full object-cover">
                                                            <?php else: ?>
                                                                <div class="w-full h-full flex items-center justify-center text-slate-400 text-xs">N/A</div>
                                                            <?php endif; ?>
                                                        </div>
                                                        <div>
                                                            <div class="font-bold text-slate-800 text-base book-title"><?php echo htmlspecialchars($book['title']); ?></div>
                                                            <div class="text-slate-500 text-xs mt-0.5">Oleh: <?php echo htmlspecialchars($book['author']); ?></div>
                                                            <?php if ($book['is_free']): ?>
                                                                <span class="inline-block mt-1 text-emerald-600 font-bold text-[10px] bg-emerald-50 px-2 py-0.5 rounded border border-emerald-100">Gratis</span>
                                                            <?php else: ?>
                                                                <span class="inline-block mt-1 font-bold text-slate-700 text-[10px] bg-slate-100 px-2 py-0.5 rounded"><?php echo formatRupiah($book['price']); ?></span>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td class="px-6 py-4">
                                                    <div class="flex flex-col gap-2">
                                                        <span class="inline-flex w-fit items-center px-2.5 py-0.5 rounded text-xs font-medium bg-indigo-50 text-indigo-700 border border-indigo-100">
                                                            <?php echo htmlspecialchars($book['category_name']); ?>
                                                        </span>
                                                        <span class="text-xs text-slate-500 flex items-center gap-1">
                                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                                                            </svg>
                                                            <?php echo $chapter_count; ?> Chapter
                                                        </span>
                                                    </div>
                                                </td>
                                                <td class="px-6 py-4 text-right">
                                                    <div class="flex items-center justify-end gap-2">
                                                        <a href="books.php?edit=<?php echo $book['id']; ?>" class="p-2 text-slate-500 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Edit Info">
                                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path>
                                                            </svg>
                                                        </a>
                                                        <a href="books.php?manage_chapters=<?php echo $book['id']; ?>" class="p-2 text-slate-500 hover:text-purple-600 hover:bg-purple-50 rounded-lg transition" title="Kelola Isi Buku">
                                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                                                            </svg>
                                                        </a>
                                                        <a href="books.php?delete=<?php echo $book['id']; ?>" onclick="return confirm('Yakin hapus buku ini? Semua chapter juga akan terhapus.')" class="p-2 text-slate-500 hover:text-red-600 hover:bg-red-50 rounded-lg transition" title="Hapus">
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
                            </div>

                            <?php if (mysqli_num_rows($books_result) == 0): ?>
                                <div class="p-12 text-center text-slate-400">
                                    <p>Belum ada buku yang ditambahkan.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            <?php endif; ?>
        </div>
    </main>

    <script>
        function previewImage(event) {
            const file = event.target.files[0];
            const preview = document.getElementById('imagePreview');
            if (file) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    preview.innerHTML = `<img src="${e.target.result}" class="w-full h-full object-cover">`;
                }
                reader.readAsDataURL(file);
            }
        }

        // Live Search Script
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.addEventListener('keyup', function() {
                const filter = this.value.toLowerCase();
                const rows = document.querySelectorAll('.book-row');

                rows.forEach(row => {
                    const titleElement = row.querySelector('.book-title');
                    if (titleElement) {
                        const titleText = titleElement.textContent.toLowerCase();
                        if (titleText.includes(filter)) {
                            row.style.display = '';
                        } else {
                            row.style.display = 'none';
                        }
                    }
                });
            });
        }
    </script>
</body>

</html>