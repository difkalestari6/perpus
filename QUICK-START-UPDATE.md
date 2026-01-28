# 🎯 Quick Start - Fitur Rating & Riwayat Baca (Update)

## 📍 File-File yang Penting

### User Features
| File | Fungsi |
|------|--------|
| `book-detail.php` | 📖 Lihat rating/komentar dari user lain |
| `read-book.php` | 📚 Baca buku (riwayat otomatis terekam) |
| `reading-history.php` | 📊 Lihat riwayat baca Anda |
| `handle-rating-history.php` | 🔌 API backend (POST rating, GET rating/history) |
| `assets/rating-tracker.js` | ⚙️ JavaScript untuk tracking |

### Admin Features
| File | Fungsi |
|------|--------|
| `admin/ratings.php` | 🎛️ Dashboard manage semua ratings |
| `admin/dashboard.php` | 📊 Main dashboard (punya link ke ratings) |

---

## 🔧 Yang Sudah Diperbaiki

### 1. Read-Book.php
```php
// ✅ SUDAH: Tambah script di <head>
<script src="assets/rating-tracker.js"></script>

// ✅ SUDAH: Initialize tracker di <script>
if (bookId) {
    initReadingTracker(bookId);
}
```

### 2. Book-Detail.php
```html
<!-- ✅ SUDAH: Tambah section untuk display ratings -->
<div class="mt-16 bg-white rounded-3xl shadow-2xl p-10">
    <h2 class="text-3xl font-bold">💬 Ulasan Pembaca</h2>
    <div id="ratingsContainer"></div>
</div>

<script>
// ✅ SUDAH: Function untuk load semua ratings
function loadAllRatings() { ... }
</script>
```

### 3. Admin/Ratings.php (NEW)
```php
✅ SUDAH DIBUAT - File baru dengan:
- Statistics dashboard (total rating, avg rating, distribution)
- Search & filter
- Table dengan semua rating
- Delete functionality
- Auto-update average rating saat delete
```

---

## 🧪 Testing Commands

```bash
# Test 1: Cek riwayat baca terekam
curl "http://localhost/perpus/reading-history.php"

# Test 2: Cek admin ratings page
curl "http://localhost/perpus/admin/ratings.php"

# Test 3: Cek API rating endpoint
curl "http://localhost/perpus/handle-rating-history.php?action=get_rating&book_id=1"
```

---

## 📊 Database

Harus ada 2 tabel:
```sql
-- Sudah ada
CREATE TABLE book_ratings (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    book_id INT,
    rating INT,
    review TEXT,
    created_at TIMESTAMP
);

CREATE TABLE reading_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    book_id INT,
    reading_count INT,
    reading_time_minutes INT,
    last_read_at TIMESTAMP
);
```

Kolom di books table:
```sql
ALTER TABLE books ADD average_rating DECIMAL(3,2) DEFAULT 0.00;
ALTER TABLE books ADD rating_count INT DEFAULT 0;
```

---

## 🚀 Menggunakan Fitur

### User Memberi Rating
1. Buka `book-detail.php?id=X`
2. Klik "⭐ Berikan Rating"
3. Pilih bintang & tulis komentar
4. Klik "Simpan Rating"
5. ✅ Rating otomatis tampil di section "💬 Ulasan Pembaca"

### Admin Kelola Rating
1. Login sebagai admin
2. Pergi ke Dashboard > "⭐ Rating & Komentar"
3. Lihat statistik, cari, filter, atau hapus rating
4. ✅ Rata-rata rating buku otomatis ter-update

### User Track Riwayat Baca
1. Buka buku di `read-book.php?id=X`
2. Baca halaman (tracking otomatis)
3. Keluar/tutup halaman
4. ✅ Riwayat otomatis ter-save ke `reading-history.php`

---

## 🔍 Flow Diagram

```
┌─────────────────────────────────────────────┐
│         USER READS BOOK                     │
│    (read-book.php?id=X)                     │
└────────────────┬────────────────────────────┘
                 │
                 ├─► rating-tracker.js
                 │   - Hitung waktu baca
                 │   - Set event listener
                 │
                 ├─► Saat user leave/close
                 │   - sendBeacon ke API
                 │   - Kirim: book_id, reading_time
                 │
                 └─► handle-rating-history.php
                     - Action: track_reading
                     - Simpan ke reading_history table
                     │
                     └─► ✅ Muncul di reading-history.php

┌─────────────────────────────────────────────┐
│        USER GIVES RATING                    │
│    (book-detail.php?id=X)                   │
└────────────────┬────────────────────────────┘
                 │
                 ├─► Click "⭐ Berikan Rating"
                 │   - Modal popup
                 │   - Pilih bintang & komentar
                 │
                 ├─► Click "Simpan Rating"
                 │   - submitRating() function
                 │   - POST ke API
                 │
                 └─► handle-rating-history.php
                     - Action: submit_rating
                     - Simpan ke book_ratings table
                     - Update average_rating & rating_count
                     │
                     ├─► ✅ Muncul di section "💬 Ulasan"
                     └─► ✅ Terlihat di admin/ratings.php

┌─────────────────────────────────────────────┐
│      ADMIN MANAGE RATINGS                   │
│    (admin/ratings.php)                      │
└────────────────┬────────────────────────────┘
                 │
                 ├─► Lihat statistik & distribusi rating
                 │   - Total rating
                 │   - Avg rating
                 │   - Count per bintang
                 │
                 ├─► Search & Filter
                 │   - Cari judul, user, komentar
                 │   - Sort: terbaru, tertinggi, dll
                 │
                 ├─► Delete Rating
                 │   - Pilih rating yang ingin dihapus
                 │   - Average rating otomatis ter-update
                 │
                 └─► ✅ Manage ratings dengan mudah
```

---

## 🎨 UI Elements Baru

### Book Detail Page
```
[Detail Buku ... tombol rating ... deskripsi ...]

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
💬 Ulasan Pembaca
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
👤 Username1                    ⭐⭐⭐⭐⭐ 5/5
📅 25 Jan 2026, 14:30
💬 "Buku yang sangat bagus dan inspiratif!"

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
👤 Username2                    ⭐⭐⭐⭐ 4/5
📅 24 Jan 2026, 10:15
💬 "Suka sekali, tapi ada beberapa bagian..."

```

### Admin Ratings Page
```
⭐ Rating & Komentar Buku

[Statistics Cards]
Total: 45 | Avg: 4.2/5 | 5⭐: 32 | Comments: 38

[Rating Distribution Bar Charts]

[Search & Filter]

[Rating Table]
| Buku | User | Rating | Komentar | Tanggal | Aksi |
|------|------|--------|----------|---------|------|
```

---

## 🛠️ Troubleshooting

| Problem | Solution |
|---------|----------|
| Riwayat kosong | Pastikan file `assets/rating-tracker.js` ada & `read-book.php` load script |
| Rating tidak muncul | Buka F12 > Console, cek ada error? |
| Admin page error | Pastikan sudah login sebagai admin |
| Database error | Jalankan `database-updates.sql` untuk create tables |

---

## 📚 File Reference

**Jika ada yang hilang, pastikan semua file ini ada:**

```
perpus/
├── read-book.php                    ✅ (modified)
├── book-detail.php                  ✅ (modified)
├── handle-rating-history.php        ✅ (should exist)
├── reading-history.php              ✅ (should exist)
├── assets/
│   └── rating-tracker.js            ✅ (should exist)
├── admin/
│   ├── dashboard.php                ✅
│   └── ratings.php                  ✅ (NEW)
└── verify-setup.php                 ✅ (helper)
```

---

**Last Updated:** 25 Jan 2026
**Status:** ✅ Production Ready
