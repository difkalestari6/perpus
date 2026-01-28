<?php
session_start();
require_once '../config.php';
require_once '../functions.php';

if (!isAdmin()) {
    redirect('../login.php');
}

$book_id = isset($_GET['book_id']) ? (int)$_GET['book_id'] : 0;

if ($book_id <= 0) {
    redirect('books.php');
}

// Get book info
$book_query = "SELECT * FROM books WHERE id = ?";
$stmt = mysqli_prepare($conn, $book_query);
mysqli_stmt_bind_param($stmt, "i", $book_id);
mysqli_stmt_execute($stmt);
$book_result = mysqli_stmt_get_result($stmt);
$book = mysqli_fetch_assoc($book_result);

if (!$book) {
    redirect('books.php');
}

$message = '';
$error = '';

// Handle Add/Update Chapter
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        $chapter_number = (int)$_POST['chapter_number'];
        $chapter_title = $_POST['chapter_title'];
        $content = $_POST['content'];

        if ($_POST['action'] === 'add') {
            $query = "INSERT INTO book_chapters (book_id, chapter_number, chapter_title, content) VALUES (?, ?, ?, ?)";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "iiss", $book_id, $chapter_number, $chapter_title, $content);
            
            if (mysqli_stmt_execute($stmt)) {
                $message = 'Chapter berhasil ditambahkan!';
            } else {
                $error = 'Gagal menambahkan chapter.';
            }
        } elseif ($_POST['action'] === 'update') {
            $chapter_id = (int)$_POST['chapter_id'];
            $query = "UPDATE book_chapters SET chapter_number=?, chapter_title=?, content=? WHERE id=? AND book_id=?";
            $stmt = mysqli_prepare($conn, $query);
            mysqli_stmt_bind_param($stmt, "issii", $chapter_number, $chapter_title, $content, $chapter_id, $book_id);
            
            if (mysqli_stmt_execute($stmt)) {
                $message = 'Chapter berhasil diupdate!';
            } else {
                $error = 'Gagal mengupdate chapter.';
            }
        }
    }
}

// Handle Delete Chapter
if (isset($_GET['delete_chapter'])) {
    $chapter_id = (int)$_GET['delete_chapter'];
    $delete_query = "DELETE FROM book_chapters WHERE id = ? AND book_id = ?";
    $stmt = mysqli_prepare($conn, $delete_query);
    mysqli_stmt_bind_param($stmt, "ii", $chapter_id, $book_id);
    
    if (mysqli_stmt_execute($stmt)) {
        $message = 'Chapter berhasil dihapus!';
    } else {
        $error = 'Gagal menghapus chapter.';
    }
}

// Get all chapters
$chapters_query = "SELECT * FROM book_chapters WHERE book_id = ? ORDER BY chapter_number ASC";
$stmt = mysqli_prepare($conn, $chapters_query);
mysqli_stmt_bind_param($stmt, "i", $book_id);
mysqli_stmt_execute($stmt);
$chapters_result = mysqli_stmt_get_result($stmt);

// Get chapter for edit
$edit_chapter = null;
if (isset($_GET['edit_chapter'])) {
    $edit_id = (int)$_GET['edit_chapter'];
    $edit_query = "SELECT * FROM book_chapters WHERE id = ? AND book_id = ?";
    $stmt = mysqli_prepare($conn, $edit_query);
    mysqli_stmt_bind_param($stmt, "ii", $edit_id, $book_id);
    mysqli_stmt_execute($stmt);
    $edit_result = mysqli_stmt_get_result($stmt);
    $edit_chapter = mysqli_fetch_assoc($edit_result);
}

$admin_name = !empty($_SESSION['full_name']) ? $_SESSION['full_name'] : $_SESSION['username'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Chapter - <?php echo htmlspecialchars($book['title']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50">
    <div class="min-h-screen">
        <!-- Header -->
        <div class="bg-white border-b sticky top-0 z-50">
            <div class="container mx-auto px-6 py-4">
                <div class="flex justify-between items-center">
                    <div class="flex items-center space-x-4">
                        <a href="books.php" class="text-blue-600 hover:text-blue-800 font-semibold">
                            ← Kembali ke Kelola Buku
                        </a>
                        <div class="h-6 w-px bg-gray-300"></div>
                        <h1 class="text-xl font-bold text-gray-800">
                            Kelola Chapter: <?php echo htmlspecialchars($book['title']); ?>
                        </h1>
                    </div>
                    <div class="text-sm text-gray-600">
                        Admin: <span class="font-semibold"><?php echo htmlspecialchars($admin_name); ?></span>
                    </div>
                </div>
            </div>
        </div>

        <div class="container mx-auto px-6 py-8">
            <!-- Alerts -->
            <?php if ($message): ?>
                <div class="bg-green-50 border-l-4 border-green-500 text-green-700 p-4 rounded-lg mb-6">
                    ✅ <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded-lg mb-6">
                    ❌ <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <!-- Form Add/Edit Chapter -->
            <div class="bg-white rounded-2xl shadow-sm border p-8 mb-8">
                <h2 class="text-xl font-bold mb-6">
                    <?php echo $edit_chapter ? '✏️ Edit Chapter' : '➕ Tambah Chapter Baru'; ?>
                </h2>

                <form method="POST" class="space-y-6">
                    <input type="hidden" name="action" value="<?php echo $edit_chapter ? 'update' : 'add'; ?>">
                    <?php if ($edit_chapter): ?>
                        <input type="hidden" name="chapter_id" value="<?php echo $edit_chapter['id']; ?>">
                    <?php endif; ?>

                    <div class="grid grid-cols-2 gap-6">
                        <div>
                            <label class="block font-semibold mb-2">📖 Nomor Chapter *</label>
                            <input type="number" name="chapter_number" required min="1"
                                value="<?php echo $edit_chapter ? $edit_chapter['chapter_number'] : ''; ?>"
                                placeholder="1"
                                class="w-full px-4 py-3 border-2 rounded-lg focus:border-blue-500">
                        </div>
                        <div>
                            <label class="block font-semibold mb-2">📝 Judul Chapter *</label>
                            <input type="text" name="chapter_title" required
                                value="<?php echo $edit_chapter ? htmlspecialchars($edit_chapter['chapter_title']) : ''; ?>"
                                placeholder="Contoh: Pertemuan Pertama"
                                class="w-full px-4 py-3 border-2 rounded-lg focus:border-blue-500">
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold mb-2">📄 Konten Chapter *</label>
                        <textarea name="content" rows="15" required
                            placeholder="Tuliskan isi chapter di sini..."
                            class="w-full px-4 py-3 border-2 rounded-lg font-mono text-sm focus:border-blue-500"><?php echo $edit_chapter ? htmlspecialchars($edit_chapter['content']) : ''; ?></textarea>
                    </div>

                    <div class="flex justify-end space-x-3 pt-4 border-t">
                        <?php if ($edit_chapter): ?>
                            <a href="manage-chapters.php?book_id=<?php echo $book_id; ?>" 
                                class="px-6 py-3 bg-gray-100 rounded-lg hover:bg-gray-200">
                                Batal
                            </a>
                        <?php endif; ?>
                        <button type="submit" 
                            class="px-8 py-3 text-white bg-gradient-to-r from-blue-600 to-indigo-600 rounded-lg hover:shadow-lg">
                            <?php echo $edit_chapter ? '💾 Update Chapter' : '➕ Tambah Chapter'; ?>
                        </button>
                    </div>
                </form>
            </div>

            <!-- Chapters List -->
            <div class="bg-white rounded-2xl shadow-sm border overflow-hidden">
                <div class="p-6 border-b bg-gradient-to-r from-blue-50 to-indigo-50">
                    <div class="flex justify-between items-center">
                        <h2 class="text-xl font-bold">📑 Daftar Chapter</h2>
                        <span class="px-4 py-2 bg-blue-600 text-white rounded-lg text-sm font-semibold">
                            Total: <?php echo mysqli_num_rows($chapters_result); ?> Chapter
                        </span>
                    </div>
                </div>
                <div class="divide-y">
                    <?php if (mysqli_num_rows($chapters_result) > 0): ?>
                        <?php while ($chapter = mysqli_fetch_assoc($chapters_result)): ?>
                            <div class="p-6 hover:bg-gray-50 transition">
                                <div class="flex justify-between items-start">
                                    <div class="flex-1">
                                        <div class="flex items-center space-x-3 mb-2">
                                            <span class="px-3 py-1 bg-blue-100 text-blue-700 rounded-full text-sm font-bold">
                                                Chapter <?php echo $chapter['chapter_number']; ?>
                                            </span>
                                            <h3 class="text-lg font-bold text-gray-800">
                                                <?php echo htmlspecialchars($chapter['chapter_title']); ?>
                                            </h3>
                                        </div>
                                        <p class="text-sm text-gray-600 line-clamp-2">
                                            <?php echo htmlspecialchars(substr($chapter['content'], 0, 200)) . '...'; ?>
                                        </p>
                                        <div class="flex items-center space-x-4 mt-3 text-sm text-gray-500">
                                            <span>📅 <?php echo date('d M Y', strtotime($chapter['created_at'])); ?></span>
                                            <span>📝 <?php echo number_format(strlen($chapter['content'])); ?> karakter</span>
                                        </div>
                                    </div>
                                    <div class="flex space-x-3 ml-6">
                                        <a href="manage-chapters.php?book_id=<?php echo $book_id; ?>&edit_chapter=<?php echo $chapter['id']; ?>"
                                            class="px-4 py-2 bg-blue-50 text-blue-700 rounded-lg hover:bg-blue-100 font-semibold">
                                            ✏️ Edit
                                        </a>
                                        <a href="manage-chapters.php?book_id=<?php echo $book_id; ?>&delete_chapter=<?php echo $chapter['id']; ?>"
                                            onclick="return confirm('Yakin hapus chapter ini?')"
                                            class="px-4 py-2 bg-red-50 text-red-700 rounded-lg hover:bg-red-100 font-semibold">
                                            🗑️ Hapus
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="p-12 text-center">
                            <div class="text-6xl mb-4">📭</div>
                            <p class="text-gray-500 text-lg">Belum ada chapter. Tambahkan chapter pertama!</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>