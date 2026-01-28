# 📚 FITUR RATING DAN RIWAYAT BACA

Dokumentasi lengkap untuk fitur Rating dan Riwayat Baca yang telah diimplementasikan dalam aplikasi Perpustakaan Online.

## 🎯 Fitur yang Ditambahkan

### 1. **RATING BUKU**
Pengguna dapat memberikan rating 1-5 bintang dan review untuk buku yang telah dibaca atau dibeli.

#### File-file yang Terkait:
- `handle-rating-history.php` - Backend untuk handle rating
- `book-detail.php` - Tombol rating dan modal
- `reading-history.php` - Halaman riwayat baca dengan rating
- `assets/rating-tracker.js` - JavaScript untuk rating interface

#### Fitur Rating:
- ⭐ Rating 1-5 bintang dengan visual interaktif
- 💬 Review/komentar opsional untuk setiap rating
- 📊 Menampilkan rata-rata rating dan jumlah yang rating
- 🔄 Update/edit rating yang sudah diberikan sebelumnya
- 📝 Validasi akses - hanya user yang punya akses ke buku (beli/gratis/subscriber) yang bisa rating

### 2. **RIWAYAT BACA**
Tracking otomatis waktu dan frekuensi pembacaan setiap buku.

#### File-file yang Terkait:
- `reading-history.php` - Halaman utama riwayat baca
- `handle-rating-history.php` - Backend untuk tracking
- `book-detail.php` - Inisialisasi reading tracker

#### Fitur Riwayat Baca:
- 📖 Pencatatan otomatis waktu membaca (dalam menit)
- 📊 Statistik:
  - Kali dibaca
  - Total waktu membaca
  - Tanggal baca terakhir
- 🔄 Sorting:
  - Terbaru (default)
  - Paling sering dibaca
  - Waktu baca terbanyak
- 📈 Ringkasan statistik total:
  - Total buku dibaca
  - Total pembacaan
  - Total waktu membaca
  - Rata-rata rating

---

## 🗄️ STRUKTUR DATABASE

### Tabel: `book_ratings`
```sql
CREATE TABLE `book_ratings` (
  `id` int AUTO_INCREMENT PRIMARY KEY,
  `user_id` int NOT NULL,
  `book_id` int NOT NULL,
  `rating` int NOT NULL (1-5),
  `review` text,
  `created_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY `unique_user_book` (`user_id`, `book_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`book_id`) REFERENCES `books`(`id`) ON DELETE CASCADE,
  KEY `idx_book_rating` (`book_id`)
);
```

### Tabel: `reading_history`
```sql
CREATE TABLE `reading_history` (
  `id` int AUTO_INCREMENT PRIMARY KEY,
  `user_id` int NOT NULL,
  `book_id` int NOT NULL,
  `first_read_at` timestamp DEFAULT CURRENT_TIMESTAMP,
  `last_read_at` timestamp DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `reading_count` int DEFAULT 1,
  `reading_time_minutes` int DEFAULT 0,
  UNIQUE KEY `unique_user_book_history` (`user_id`, `book_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`book_id`) REFERENCES `books`(`id`) ON DELETE CASCADE,
  KEY `idx_user_history` (`user_id`),
  KEY `idx_last_read` (`last_read_at`)
);
```

### Kolom Tambahan pada Tabel: `books`
```sql
ALTER TABLE `books` ADD COLUMN `average_rating` decimal(3,2) DEFAULT 0.00;
ALTER TABLE `books` ADD COLUMN `rating_count` int DEFAULT 0;
```

---

## 🔌 API ENDPOINTS

### Rating API

#### 1. Submit Rating
**Endpoint:** `POST handle-rating-history.php`

**Parameter:**
```json
{
  "action": "submit_rating",
  "book_id": 1,
  "rating": 4,
  "review": "Buku yang bagus dan inspiratif"
}
```

**Response:**
```json
{
  "success": true,
  "message": "Rating berhasil disimpan",
  "rating": 4,
  "average_rating": 4.5,
  "rating_count": 12
}
```

#### 2. Get Rating
**Endpoint:** `GET handle-rating-history.php?action=get_rating&book_id=1`

**Response:**
```json
{
  "success": true,
  "user_rating": {
    "rating": 4,
    "review": "Buku yang bagus..."
  },
  "all_ratings": [
    {
      "user": "john_doe",
      "rating": 5,
      "review": "Masterpiece!",
      "created_at": "2026-01-25 10:30:00"
    }
  ]
}
```

### Reading History API

#### 1. Track Reading
**Endpoint:** `POST handle-rating-history.php`

**Parameter:**
```json
{
  "action": "track_reading",
  "book_id": 1,
  "reading_time": 45
}
```

**Response:**
```json
{
  "success": true,
  "message": "Riwayat baca berhasil disimpan"
}
```

#### 2. Get History
**Endpoint:** `GET handle-rating-history.php?action=get_history&sort=recent&limit=20`

**Query Parameters:**
- `sort`: `recent` (default) | `most_read` | `most_time`
- `limit`: jumlah buku yang ditampilkan (default: 20)

**Response:**
```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "book_id": 5,
      "title": "Senja di Atas Awan",
      "author": "R. A. Pradipta",
      "cover_image": "book_xxx.png",
      "first_read_at": "2026-01-15 10:00:00",
      "last_read_at": "2026-01-25 15:30:00",
      "reading_count": 3,
      "reading_time_minutes": 245,
      "average_rating": 4.5
    }
  ]
}
```

---

## 🎨 INTERFACE & HALAMAN

### 1. Halaman Reading History (`reading-history.php`)
**Fitur:**
- ✅ Menampilkan daftar buku yang telah dibaca
- ✅ Filter/sorting berdasarkan:
  - Terbaru dibaca
  - Paling sering dibaca
  - Waktu baca terbanyak
- ✅ Card buku dengan informasi:
  - Cover buku
  - Judul dan penulis
  - Kategori
  - Rating (jika ada)
  - Statistik membaca (kali dibaca, waktu baca, kapan terakhir dibaca)
  - Tombol "Baca Lagi" dan "Rating"
- ✅ Ringkasan statistik:
  - Total buku dibaca
  - Total pembacaan
  - Total waktu membaca
  - Rata-rata rating

### 2. Modal Rating (di `book-detail.php`)
**Fitur:**
- ⭐ Pilih rating 1-5 bintang (dengan hover effect)
- 💬 Textarea untuk review (opsional)
- ✅ Simpan/Update rating
- ✅ Batal

### 3. Rating Display (di `book-detail.php`)
**Fitur:**
- 📊 Menampilkan rata-rata rating dan jumlah rating di header buku
- ⭐ Tombol "Berikan Rating" untuk user yang punya akses

---

## 💻 INSTALASI & SETUP

### 1. Update Database
Jalankan query SQL dari `database-updates.sql`:

```bash
mysql -u root perpustakaan_online < database-updates.sql
```

Atau gunakan phpMyAdmin:
1. Buka phpMyAdmin
2. Pilih database `perpustakaan_online`
3. Tab SQL
4. Copy-paste isi dari `database-updates.sql`
5. Execute

### 2. Upload File-file
Copy file-file berikut ke direktori project:
- `handle-rating-history.php` (root)
- `reading-history.php` (root)
- `assets/rating-tracker.js` (assets folder)

### 3. Update Existing Files
Modifikasi file berikut:
- `book-detail.php` - Sudah dilakukan secara otomatis

---

## 🔐 SECURITY

### Validasi Akses:
1. **Rating**: Hanya user yang login dan punya akses ke buku (gratis/dibeli/subscriber) yang bisa rating
2. **Reading History**: Hanya menampilkan riwayat milik user yang login
3. **SQL Injection Prevention**: Menggunakan `mysqli_real_escape_string()` dan prepared statements
4. **XSS Protection**: Menggunakan `htmlspecialchars()` untuk output

---

## 📱 RESPONSIVE DESIGN

Semua halaman dan komponen dirancang responsive untuk:
- ✅ Desktop (1920px+)
- ✅ Laptop (1024px - 1919px)
- ✅ Tablet (768px - 1023px)
- ✅ Mobile (320px - 767px)

---

## 🎯 FITUR LANJUTAN (OPSIONAL)

Ide-ide untuk pengembangan lebih lanjut:

1. **Export Rating & History**
   - Export ke CSV/PDF
   - Share statistik baca

2. **Reading Goals**
   - Target waktu baca per minggu
   - Pencapaian (achievements)

3. **Social Features**
   - Lihat rating dari user lain
   - Follow pembaca lain
   - Share review ke media sosial

4. **Recommendations**
   - Rekomendasi buku berdasarkan rating tinggi
   - Rekomendasi lanjutan dari buku yang pernah dibaca

5. **Analytics**
   - Dashboard statistik membaca
   - Grafik progress membaca
   - Heatmap waktu membaca

6. **Audio Integration**
   - Audiobook support
   - Auto-track listening time

---

## 🐛 TROUBLESHOOTING

### Masalah: Reading history tidak tercatat
**Solusi:**
1. Pastikan user sudah login
2. Pastikan JavaScript tidak terblokir
3. Check browser console untuk error
4. Pastikan `handle-rating-history.php` dapat diakses

### Masalah: Rating tidak muncul
**Solusi:**
1. Refresh halaman
2. Clear browser cache
3. Check tabel `book_ratings` di database
4. Pastikan kolom `average_rating` ada di tabel `books`

### Masalah: Modal rating tidak muncul
**Solusi:**
1. Pastikan user sudah login
2. Pastikan user punya akses ke buku
3. Check console untuk error JavaScript
4. Pastikan file `rating-tracker.js` terbuka dengan benar

---

## 📞 SUPPORT

Untuk pertanyaan atau masalah, silakan:
1. Check console browser (F12)
2. Check server error logs
3. Lihat file `payment-errors.log` (jika ada error payment-related)

---

**Version:** 1.0  
**Last Updated:** January 25, 2026  
**Author:** Development Team
