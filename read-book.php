<?php
session_start();
require_once 'config.php';
require_once 'functions.php';

$book_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$current_chapter = isset($_GET['chapter']) ? (int)$_GET['chapter'] : 1;

if ($book_id <= 0) {
    redirect('index.php');
}

$query = "SELECT * FROM books WHERE id = ?";
$stmt = mysqli_prepare($conn, $query);
mysqli_stmt_bind_param($stmt, "i", $book_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$book = mysqli_fetch_assoc($result);

if (!$book) {
    redirect('index.php');
}

// Cek akses
$user_id = getUserId();
$can_access = false;

if ($book['is_free']) {
    $can_access = true;
} elseif ($user_id) {
    $can_access = canReadBook($conn, $user_id, $book);
}

if (!$can_access) {
    redirect('book-detail.php?id=' . $book_id);
}

// Get chapters if book has chapters
$chapters = [];
$total_chapters = 0;
$chapter_content = '';
$chapter_title = '';

// Check if book has chapters (improved condition)
$has_chapters = ($book['has_chapters'] == 1);

if ($has_chapters) {
    $chapters_query = "SELECT * FROM book_chapters WHERE book_id = ? ORDER BY chapter_number ASC";
    $stmt = mysqli_prepare($conn, $chapters_query);
    mysqli_stmt_bind_param($stmt, "i", $book_id);
    mysqli_stmt_execute($stmt);
    $chapters_result = mysqli_stmt_get_result($stmt);

    while ($ch = mysqli_fetch_assoc($chapters_result)) {
        $chapters[] = $ch;
    }

    $total_chapters = count($chapters);

    // Validate and get current chapter content
    if ($total_chapters > 0) {
        // Ensure current_chapter is valid
        if ($current_chapter < 1 || $current_chapter > $total_chapters) {
            $current_chapter = 1;
        }

        $chapter_index = $current_chapter - 1;
        $chapter_content = $chapters[$chapter_index]['content'];
        $chapter_title = $chapters[$chapter_index]['chapter_title'];
    } else {
        // No chapters found but has_chapters is true - fallback to book content
        $chapter_content = $book['content'];
        $has_chapters = false;
    }
} else {
    $chapter_content = $book['content'];
}

// Update reading progress
if ($user_id && $has_chapters) {
    $progress_percent = ($current_chapter / $total_chapters) * 100;

    $check_query = "SELECT id FROM reading_progress WHERE user_id = ? AND book_id = ?";
    $stmt = mysqli_prepare($conn, $check_query);
    mysqli_stmt_bind_param($stmt, "ii", $user_id, $book_id);
    mysqli_stmt_execute($stmt);
    $check_result = mysqli_stmt_get_result($stmt);

    if (mysqli_num_rows($check_result) > 0) {
        $update_query = "UPDATE reading_progress SET current_chapter = ?, progress_percent = ? WHERE user_id = ? AND book_id = ?";
        $stmt = mysqli_prepare($conn, $update_query);
        mysqli_stmt_bind_param($stmt, "idii", $current_chapter, $progress_percent, $user_id, $book_id);
        mysqli_stmt_execute($stmt);
    } else {
        $insert_query = "INSERT INTO reading_progress (user_id, book_id, current_chapter, progress_percent) VALUES (?, ?, ?, ?)";
        $stmt = mysqli_prepare($conn, $insert_query);
        mysqli_stmt_bind_param($stmt, "iiid", $user_id, $book_id, $current_chapter, $progress_percent);
        mysqli_stmt_execute($stmt);
    }
}

// Get current progress
$progress_percent = 0;
if ($user_id) {
    $progress_query = "SELECT progress_percent FROM reading_progress WHERE user_id = ? AND book_id = ?";
    $stmt = mysqli_prepare($conn, $progress_query);
    mysqli_stmt_bind_param($stmt, "ii", $user_id, $book_id);
    mysqli_stmt_execute($stmt);
    $progress_result = mysqli_stmt_get_result($stmt);
    if ($row = mysqli_fetch_assoc($progress_result)) {
        $progress_percent = $row['progress_percent'];
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sedang Membaca: <?php echo htmlspecialchars($book['title']); ?></title>

    <script src="https://cdn.tailwindcss.com"></script>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Merriweather:ital,wght@0,300;0,400;0,700;1,300;1,400&display=swap" rel="stylesheet">

    <!-- Rating & Reading History Tracker -->
    <script src="assets/rating-tracker.js"></script>

    <style>
        body {
            font-family: 'Inter', sans-serif;
            background-color: #F8FAFC;
            color: #1e293b;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        /* Reading Typography */
        .reading-area {
            font-family: 'Merriweather', serif;
            font-size: 1.125rem;
            /* 18px default */
            line-height: 1.8;
            color: #334155;
        }

        .reading-area p {
            margin-bottom: 1.75em;
            text-align: justify;
        }

        /* Dark Mode Styles */
        body.dark-mode {
            background-color: #111827;
            color: #e5e7eb;
        }

        body.dark-mode .bg-white {
            background-color: #1f2937;
            color: #e5e7eb;
            border-color: #374151;
        }

        body.dark-mode .reading-area {
            color: #d1d5db;
        }

        body.dark-mode .text-gray-800 {
            color: #f3f4f6;
        }

        body.dark-mode .text-gray-600 {
            color: #9ca3af;
        }

        body.dark-mode .text-gray-500 {
            color: #6b7280;
        }

        body.dark-mode .border-gray-200 {
            border-color: #374151;
        }

        body.dark-mode .bg-gray-50 {
            background-color: #111827;
        }

        body.dark-mode .shadow-lg {
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.5);
        }

        /* Progress Bar */
        .progress-container {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: #e2e8f0;
            z-index: 100;
        }

        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #4F46E5, #818CF8);
            transition: width 0.3s ease;
        }
    </style>
</head>

<body>

    <header class="sticky top-0 z-40 bg-white/90 backdrop-blur-md border-b border-gray-200 transition-colors duration-300">
        <div class="max-w-4xl mx-auto px-4 h-16 flex items-center justify-between">
            <div class="flex items-center gap-4 min-w-0">
                <a href="book-detail.php?id=<?php echo $book['id']; ?>" class="text-slate-500 hover:text-indigo-600 transition p-2 rounded-full hover:bg-slate-100 flex-shrink-0" title="Kembali">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                </a>
                <div class="min-w-0">
                    <h1 class="text-sm font-bold text-gray-800 truncate"><?php echo htmlspecialchars($book['title']); ?></h1>
                    <?php if ($has_chapters && $chapter_title): ?>
                        <p class="text-xs text-gray-500 truncate">Chapter <?php echo $current_chapter; ?>: <?php echo htmlspecialchars($chapter_title); ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="flex items-center gap-1 sm:gap-2">
                <?php if ($has_chapters): ?>
                    <button onclick="toggleChapterList()" class="p-2 text-slate-500 hover:text-indigo-600 hover:bg-slate-100 rounded-lg transition" title="Daftar Isi">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                <?php endif; ?>

                <div class="hidden sm:flex items-center bg-gray-100 rounded-lg p-1 mx-2">
                    <button onclick="changeFontSize(-1)" class="p-1.5 px-3 text-sm font-serif hover:bg-white rounded shadow-sm transition">A-</button>
                    <button onclick="changeFontSize(1)" class="p-1.5 px-3 text-lg font-serif hover:bg-white rounded shadow-sm transition">A+</button>
                </div>

                <button onclick="toggleTheme()" id="themeBtn" class="p-2 text-slate-500 hover:text-indigo-600 hover:bg-slate-100 rounded-lg transition" title="Mode Gelap/Terang">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                    </svg>
                </button>
            </div>
        </div>
    </header>

    <main class="max-w-3xl mx-auto px-4 sm:px-6 py-10 pb-24">

        <article class="bg-white p-8 md:p-12 rounded-2xl shadow-lg border border-gray-100 transition-colors duration-300">
            <div class="text-center mb-10 border-b border-gray-100 pb-8">
                <h1 class="text-3xl md:text-4xl font-extrabold text-gray-800 mb-2 leading-tight font-serif">
                    <?php echo htmlspecialchars($book['title']); ?>
                </h1>
                <p class="text-gray-500 font-medium">oleh <?php echo htmlspecialchars($book['author']); ?></p>

                <?php if ($has_chapters && $chapter_title): ?>
                    <div class="mt-6 inline-flex items-center gap-2 px-4 py-1.5 bg-indigo-50 text-indigo-700 rounded-full text-sm font-medium">
                        <span class="font-bold">#<?php echo $current_chapter; ?></span>
                        <span class="w-1 h-1 bg-indigo-400 rounded-full"></span>
                        <span><?php echo htmlspecialchars($chapter_title); ?></span>
                    </div>
                <?php endif; ?>
            </div>

            <div id="contentArea" class="reading-area">
                <?php echo nl2br(htmlspecialchars($chapter_content)); ?>
            </div>
        </article>

        <?php if ($has_chapters): ?>
            <div class="max-w-3xl mx-auto mt-8 flex flex-col sm:flex-row justify-between items-center gap-4">

                <?php if ($current_chapter > 1): ?>
                    <a href="read-book.php?id=<?php echo $book_id; ?>&chapter=<?php echo $current_chapter - 1; ?>"
                        class="w-full sm:w-auto px-6 py-3 bg-white border border-gray-200 text-gray-700 rounded-xl hover:border-indigo-500 hover:text-indigo-600 font-medium transition shadow-sm flex items-center justify-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                        Chapter Sebelumnya
                    </a>
                <?php else: ?>
                    <div class="w-full sm:w-auto"></div> <?php endif; ?>

                <?php if ($current_chapter < $total_chapters): ?>
                    <a href="read-book.php?id=<?php echo $book_id; ?>&chapter=<?php echo $current_chapter + 1; ?>"
                        class="w-full sm:w-auto px-8 py-3 bg-indigo-600 text-white rounded-xl hover:bg-indigo-700 font-bold transition shadow-md shadow-indigo-200 flex items-center justify-center gap-2 group">
                        Chapter Selanjutnya
                        <svg class="w-4 h-4 transform group-hover:translate-x-1 transition" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </a>
                <?php else: ?>
                    <a href="book-detail.php?id=<?php echo $book['id']; ?>"
                        class="w-full sm:w-auto px-8 py-3 bg-emerald-600 text-white rounded-xl hover:bg-emerald-700 font-bold transition shadow-md shadow-emerald-200 flex items-center justify-center gap-2">
                        <span>🎉</span> Selesai Membaca
                    </a>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <div class="mt-12 text-center">
                <a href="book-detail.php?id=<?php echo $book['id']; ?>"
                    class="inline-block px-8 py-3 bg-indigo-600 text-white rounded-xl hover:bg-indigo-700 font-bold transition shadow-lg">
                    Kembali ke Detail Buku
                </a>
            </div>
        <?php endif; ?>

    </main>

    <div class="fixed bottom-0 left-0 right-0 bg-white border-t border-gray-200 px-4 py-2 z-40 transition-colors duration-300">
        <div class="max-w-4xl mx-auto flex items-center gap-4">
            <span class="text-xs font-bold text-indigo-600 w-12 text-right"><?php echo number_format($progress_percent, 0); ?>%</span>
            <div class="flex-1 h-2 bg-gray-200 rounded-full overflow-hidden">
                <div class="h-full bg-indigo-600 rounded-full transition-all duration-500" style="width: <?php echo $progress_percent; ?>%"></div>
            </div>
            <span class="text-xs text-gray-500 w-16">
                Ch. <?php echo $current_chapter; ?>/<?php echo $total_chapters; ?>
            </span>
        </div>
    </div>

    <?php if ($has_chapters): ?>
        <div id="chapterModal" class="fixed inset-0 z-50 hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity" onclick="toggleChapterList()"></div>

            <div class="fixed inset-y-0 right-0 flex max-w-full pl-10">
                <div class="w-screen max-w-md transform transition duration-500 ease-in-out bg-white shadow-2xl flex flex-col h-full">
                    <div class="px-6 py-4 border-b border-gray-200 flex items-center justify-between bg-gray-50">
                        <h2 class="text-lg font-bold text-gray-900">Daftar Isi</h2>
                        <button type="button" class="text-gray-400 hover:text-gray-500" onclick="toggleChapterList()">
                            <span class="sr-only">Close</span>
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                        </button>
                    </div>

                    <div class="flex-1 overflow-y-auto p-4 space-y-2">
                        <?php foreach ($chapters as $ch): ?>
                            <a href="read-book.php?id=<?php echo $book_id; ?>&chapter=<?php echo $ch['chapter_number']; ?>"
                                class="block p-4 rounded-xl border transition-all duration-200 group
                           <?php echo ($ch['chapter_number'] == $current_chapter)
                                ? 'bg-indigo-50 border-indigo-200 ring-1 ring-indigo-200'
                                : 'bg-white border-gray-100 hover:border-indigo-200 hover:shadow-md'; ?>">
                                <div class="flex items-center justify-between">
                                    <div>
                                        <span class="text-xs font-bold uppercase tracking-wider <?php echo ($ch['chapter_number'] == $current_chapter) ? 'text-indigo-600' : 'text-gray-400'; ?>">
                                            Chapter <?php echo $ch['chapter_number']; ?>
                                        </span>
                                        <h3 class="font-semibold text-gray-800 mt-1 group-hover:text-indigo-700">
                                            <?php echo htmlspecialchars($ch['chapter_title']); ?>
                                        </h3>
                                    </div>
                                    <?php if ($ch['chapter_number'] == $current_chapter): ?>
                                        <div class="w-2 h-2 bg-indigo-600 rounded-full animate-pulse"></div>
                                    <?php endif; ?>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <script>
        (() => {
            // =========================
            // GLOBAL SAFE VARIABLES
            // =========================
            window.BOOK_ID = <?php echo $book_id; ?>;
            window.USER_ID = <?php echo $user_id ? (int)$user_id : 'null'; ?>;

            const contentArea = document.getElementById('contentArea');
            const body = document.body;

            let currentFontSize = 18;
            let lastTrackTime = Date.now();
            let isPageVisible = true;

            // =========================
            // INIT READING TRACKER
            // =========================
            if (window.BOOK_ID && window.USER_ID && typeof initReadingTracker === 'function') {
                console.log('🚀 Initializing reading tracker...');
                initReadingTracker(window.BOOK_ID);
            }

            // =========================
            // EXPOSED UI FUNCTIONS
            // =========================
            window.toggleChapterList = function() {
                document.getElementById('chapterModal')?.classList.toggle('hidden');
            };

            window.changeFontSize = function(amount) {
                currentFontSize += amount;
                if (currentFontSize < 14) currentFontSize = 14;
                if (currentFontSize > 32) currentFontSize = 32;
                contentArea.style.fontSize = currentFontSize + 'px';
            };

            window.toggleTheme = function() {
                body.classList.toggle('dark-mode');
                localStorage.setItem(
                    'readerTheme',
                    body.classList.contains('dark-mode') ? 'dark' : 'light'
                );
            };

            // =========================
            // LOAD THEME
            // =========================
            window.addEventListener('DOMContentLoaded', () => {
                if (localStorage.getItem('readerTheme') === 'dark') {
                    body.classList.add('dark-mode');
                }
            });

            // =========================
            // VISIBILITY TRACK
            // =========================
            document.addEventListener('visibilitychange', () => {
                isPageVisible = !document.hidden;
                if (isPageVisible) lastTrackTime = Date.now();
            });

            // =========================
            // INTERVAL TRACKING
            // =========================
            setInterval(() => {
                if (!isPageVisible || !window.BOOK_ID) return;

                const now = Date.now();
                const minutes = Math.round((now - lastTrackTime) / 60000);

                if (minutes > 0) {
                    fetch('track-reading.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: `book_id=${window.BOOK_ID}&reading_time=${minutes}`
                    });

                    lastTrackTime = now;
                }
            }, 60000);

            // =========================
            // FINAL TRACK ON EXIT
            // =========================
            window.addEventListener('beforeunload', () => {
                const now = Date.now();
                const minutes = Math.round((now - lastTrackTime) / 60000);

                if (minutes > 0 && window.BOOK_ID) {
                    navigator.sendBeacon(
                        'track-reading.php',
                        new URLSearchParams({
                            book_id: window.BOOK_ID,
                            reading_time: minutes
                        })
                    );
                }
            });
        })();
    </script>

</body>

</html>