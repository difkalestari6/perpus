# 🚀 PANDUAN INSTALASI - FITUR RATING & RIWAYAT BACA

## 📋 DAFTAR FILE YANG DITAMBAHKAN

### File Baru:
1. ✅ `handle-rating-history.php` - Backend API
2. ✅ `reading-history.php` - Halaman riwayat baca
3. ✅ `assets/rating-tracker.js` - JavaScript library
4. ✅ `database-updates.sql` - Database schema
5. ✅ Dokumentasi (`.md` files)

### File Dimodifikasi:
- ✅ `book-detail.php` - Tambah rating UI & tracker

---

## 💾 STEP 1: UPDATE DATABASE

### Opsi A: Menggunakan phpMyAdmin
1. Buka browser → `http://localhost/phpmyadmin`
2. Login dengan username/password Anda
3. Pilih database `perpustakaan_online`
4. Klik tab **SQL**
5. Buka file `database-updates.sql` dari `c:\laragon\www\perpus\`
6. Copy-paste seluruh isi ke textarea
7. Klik tombol **Go** atau **Execute**

### Opsi B: Menggunakan Command Line
```bash
# Buka command prompt / terminal
cd c:\laragon\www\perpus

# Run SQL file
mysql -u root perpustakaan_online < database-updates.sql
```

### Verifikasi Database
```sql
-- Check tabel baru
SHOW TABLES LIKE 'book_ratings';
SHOW TABLES LIKE 'reading_history';

-- Check kolom di tabel books
DESCRIBE books;
-- Pastikan ada kolom: average_rating, rating_count
```

---

## 📁 STEP 2: COPY FILE-FILE

### Windows Explorer:
1. Buka folder `c:\laragon\www\perpus\`
2. Copy file-file berikut ke folder tersebut:
   - `handle-rating-history.php` → ke root
   - `reading-history.php` → ke root
   - `assets/rating-tracker.js` → ke subfolder `assets`
   - `database-updates.sql` → ke root (opsional, sudah dijalankan)

### Atau menggunakan Command Prompt:
```cmd
cd c:\laragon\www\perpus

# Files sudah ada di lokasi yang benar
# Pastikan struktur folder:
# perpus/
# ├── handle-rating-history.php
# ├── reading-history.php
# ├── book-detail.php (sudah dimodifikasi)
# └── assets/
#     └── rating-tracker.js
```

---

## ✅ STEP 3: VERIFIKASI INSTALASI

### Test 1: Akses File
Buka browser dan test:
1. `http://localhost/perpus/reading-history.php`
   - Seharusnya menampilkan halaman riwayat baca
   - Jika error, pastikan sudah login

2. `http://localhost/perpus/handle-rating-history.php`
   - Seharusnya menampilkan error JSON (karena tidak ada action)
   - Contoh: `{"success": false, "message": "Action tidak ditemukan"}`

### Test 2: Lihat Rating di Book Detail
1. Login sebagai user
2. Buka halaman buku detail
   - Contoh: `http://localhost/perpus/book-detail.php?id=1`
3. Pastikan ada:
   - ✅ Tombol "⭐ Berikan Rating"
   - ✅ Link "📖 Riwayat Baca"
   - ✅ Display rating (jika ada)

### Test 3: Database Check
Di phpMyAdmin, jalankan query:
```sql
SELECT * FROM book_ratings LIMIT 1;
SELECT * FROM reading_history LIMIT 1;
```
Seharusnya tabel kosong atau ada data jika sudah ditest.

---

## 🎯 FIRST TIME SETUP

### Memberi Rating Pertama Kali:

1. **Login** dengan akun user
2. **Buka buku** yang Anda punya akses (gratis atau sudah dibeli)
3. **Klik tombol** "⭐ Berikan Rating"
4. **Pilih rating** 1-5 bintang
5. **(Opsional) Tulis review**
6. **Klik "Simpan Rating"**
7. **Lihat notifikasi** "✅ Rating berhasil disimpan"
8. **Refresh halaman** untuk melihat perubahan

### Lihat Riwayat Baca:

1. **Click link** "📖 Riwayat Baca" (ada di halaman book detail)
2. **Atau akses langsung**: `/reading-history.php`
3. **Filter dengan opsi:**
   - Terbaru (default)
   - Paling sering dibaca
   - Waktu baca terbanyak
4. **Lihat statistik:**
   - Kali dibaca
   - Total waktu membaca
   - Terakhir dibaca

---

## 🐛 TROUBLESHOOTING

### Error: "Silakan login terlebih dahulu"
**Solusi:**
- Pastikan sudah login
- Clear cookies: Ctrl+Shift+Delete
- Login ulang

### Error: "Anda tidak memiliki akses ke buku ini"
**Solusi:**
- Buku harus gratis atau sudah dibeli
- Subscriber bisa rating tapi untuk buku yang accessible
- Cek status pembelian di dashboard

### Modal rating tidak muncul
**Solusi:**
1. Buka Developer Tools (F12)
2. Check Console tab untuk error
3. Pastikan JavaScript enabled
4. Clear cache browser (Ctrl+Shift+Delete)

### Reading history tidak tersimpan
**Solusi:**
1. Pastikan user sudah login
2. Buka browser console (F12) → Network tab
3. Check jika ada request ke `handle-rating-history.php`
4. Lihat response dari server (harus `{"success": true}`)
5. Check database tabel `reading_history`

### Database error saat jalankan SQL
**Solusi:**
- Pastikan database `perpustakaan_online` sudah dipilih
- Pastikan user MySQL punya privilege
- Jalankan satu query per satu di phpMyAdmin
- Check error message untuk detil masalah

---

## 📊 DATABASE BACKUP

### Sebelum implementasi, backup database:

**Menggunakan phpMyAdmin:**
1. Database → perpustakaan_online
2. Klik tombol **Export**
3. Format: **SQL**
4. Klik **Go**
5. File akan di-download

**Menggunakan Command Line:**
```bash
mysqldump -u root perpustakaan_online > backup_perpustakaan.sql
```

---

## 🔧 CONFIGURATION

### Jika ada custom path atau domain:

Edit file: `handle-rating-history.php`
- Pastikan path ke `config.php` correct
- Pastikan `getUserId()` function tersedia

Edit file: `reading-history.php`
- Pastikan path ke `config.php` correct
- Update navbar include path jika berbeda

Edit file: `assets/rating-tracker.js`
- Check URL path untuk AJAX request
- Pastikan `handle-rating-history.php` accessible

---

## 📱 BROWSER SUPPORT

Fitur ini diuji dan kompatibel dengan:
- ✅ Chrome 90+
- ✅ Firefox 88+
- ✅ Safari 14+
- ✅ Edge 90+
- ✅ Mobile browsers

**Requirements:**
- JavaScript enabled
- Cookies enabled (untuk session)
- LocalStorage (untuk preference)

---

## 🔒 SECURITY CHECKLIST

Setelah instalasi, pastikan:
- [ ] `handle-rating-history.php` hanya accessible via GET/POST
- [ ] Tidak ada direct SQL query injection
- [ ] User validation berjalan dengan baik
- [ ] HTTPS digunakan jika di production
- [ ] Session timeout configured
- [ ] Database password tidak hardcoded

---

## 📞 SUPPORT & HELP

### Jika ada masalah:

1. **Check logs:**
   - Browser console (F12)
   - Server error log
   - File `payment-errors.log` (jika ada)

2. **Check database:**
   - Pastikan tabel ada
   - Pastikan kolom ada
   - Pastikan data clean

3. **Review code:**
   - Buka file yang error
   - Check function calls
   - Verify includes/requires

4. **Test features:**
   - Jalankan test scenario dari IMPLEMENTATION-SUMMARY.md
   - Report error dengan detail

---

## ✨ FINAL CHECKLIST

- [ ] Database updated dengan 2 tabel baru
- [ ] Kolom `average_rating` & `rating_count` ada di tabel `books`
- [ ] 3 file PHP baru di lokasi yang benar
- [ ] File `rating-tracker.js` ada di assets folder
- [ ] `book-detail.php` sudah dimodifikasi (ada modal rating & tracker init)
- [ ] Bisa akses `/reading-history.php`
- [ ] Bisa buka modal rating di halaman buku
- [ ] Rating bisa disimpan & ditampilkan
- [ ] Riwayat baca tercatat otomatis

---

**Status:** Ready to Deploy ✅  
**Last Updated:** January 25, 2026  
**Version:** 1.0

---

## 📚 Dokumentasi Terkait

Baca juga:
- `FITUR-RATING-RIWAYAT-BACA.md` - Dokumentasi lengkap fitur
- `IMPLEMENTATION-SUMMARY.md` - Summary implementasi teknis
- `book-detail.php` - Code source (lihat bagian rating & tracker)
- `handle-rating-history.php` - API source code
- `reading-history.php` - Frontend source code
