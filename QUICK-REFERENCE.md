# 📖 QUICK REFERENCE - RATING & RIWAYAT BACA

## 🎯 Fitur Singkat

### Rating ⭐
- User dapat memberi rating 1-5 bintang + review untuk buku
- Rating otomatis diperhitungkan untuk menentukan rata-rata
- Hanya user dengan akses buku yang bisa rating

### Riwayat Baca 📖
- Auto-tracking waktu membaca (dalam menit)
- Mencatat berapa kali buku dibaca
- Sorting: terbaru, paling sering, paling lama
- Statistik total membaca

---

## 📁 File Structure

```
perpus/
├── handle-rating-history.php     ← Backend API
├── reading-history.php            ← Halaman riwayat baca
├── book-detail.php                ← Modified (tambah rating UI)
├── assets/
│   └── rating-tracker.js          ← JavaScript library
├── database-updates.sql           ← DB schema
├── FITUR-RATING-RIWAYAT-BACA.md  ← Full docs
├── IMPLEMENTATION-SUMMARY.md      ← Technical docs
├── INSTALASI.md                   ← Installation guide
└── QUICK-REFERENCE.md             ← This file
```

---

## 🚀 Setup Cepat

### 1. Database
```sql
-- Jalankan di phpMyAdmin atau MySQL client
-- File: database-updates.sql

CREATE TABLE book_ratings (...);
CREATE TABLE reading_history (...);
ALTER TABLE books ADD COLUMN average_rating ...;
ALTER TABLE books ADD COLUMN rating_count ...;
```

### 2. Copy Files
```
handle-rating-history.php   → /perpus/
reading-history.php         → /perpus/
rating-tracker.js           → /perpus/assets/
```

### 3. Done!
Sudah siap untuk digunakan

---

## 💡 Usage Examples

### Contoh 1: User Memberi Rating
```
1. Login → Buka buku detail
2. Klik "⭐ Berikan Rating"
3. Pilih bintang (misal 4)
4. Tulis review (opsional)
5. Klik "Simpan Rating"
6. ✅ Rating tersimpan
```

### Contoh 2: Lihat Riwayat Baca
```
1. Klik "📖 Riwayat Baca" dari book detail
2. Atau buka: /reading-history.php
3. Pilih filter (Terbaru/Paling Sering/Paling Lama)
4. Lihat statistik & cards buku
```

### Contoh 3: API Calls
```javascript
// Tracking waktu membaca
fetch('handle-rating-history.php', {
  method: 'POST',
  body: new FormData({
    action: 'track_reading',
    book_id: 1,
    reading_time: 45  // menit
  })
})

// Get rating
fetch('handle-rating-history.php?action=get_rating&book_id=1')

// Get history
fetch('handle-rating-history.php?action=get_history&sort=recent&limit=20')
```

---

## 🗄️ Database Schema (Singkat)

### book_ratings
```sql
id (PK) | user_id | book_id | rating (1-5) | review | created_at | updated_at
```

### reading_history
```sql
id (PK) | user_id | book_id | first_read_at | last_read_at | reading_count | reading_time_minutes
```

### books (modified)
```sql
... | average_rating | rating_count
```

---

## 🔌 API Endpoints

### POST: Submit Rating
```
POST /handle-rating-history.php
Body: action=submit_rating&book_id=1&rating=4&review=Bagus
Response: {success, message, average_rating, rating_count}
```

### GET: Get Rating
```
GET /handle-rating-history.php?action=get_rating&book_id=1
Response: {success, user_rating, all_ratings}
```

### POST: Track Reading
```
POST /handle-rating-history.php
Body: action=track_reading&book_id=1&reading_time=45
Response: {success, message}
```

### GET: Get History
```
GET /handle-rating-history.php?action=get_history&sort=recent&limit=20
Response: {success, data: []}
```

---

## 🎨 UI Components

### Modal Rating
```html
<div id="ratingModal">
  <h2>Berikan Rating</h2>
  <div class="star-picker">⭐⭐⭐⭐☆</div>
  <textarea>Review...</textarea>
  <button>Simpan Rating</button>
</div>
```

### Reading History Card
```
[Cover] Title | Author | Category
           | Kali dibaca: 3
           | Waktu baca: 2 jam 15 menit
           | Dibaca: 2 hari lalu
```

### Statistics
```
Total Buku Dibaca: 15
Total Pembacaan: 42 kali
Waktu Membaca: 128 jam
Rata-rata Rating: 4.2/5
```

---

## 🔐 Access Control

✅ **Bisa Rating:**
- User yang sudah login
- Punya akses ke buku (gratis/dibeli/subscriber)

❌ **Tidak Bisa Rating:**
- User yang belum login
- Tidak punya akses ke buku

✅ **Bisa Track Reading:**
- User yang sedang membaca buku
- Automatic saat leave page

---

## 📊 Key Functions

### JavaScript (rating-tracker.js)
```javascript
initReadingTracker(bookId)      // Init tracking
saveReadingHistory()             // Save time spent
displayRatings(bookId)          // Show ratings
openRatingModal(bid, title)     // Open modal
submitRating(event)              // Submit rating
```

### PHP (handle-rating-history.php)
```php
action = submit_rating      // Insert/update rating
action = get_rating         // Get ratings for book
action = track_reading      // Record reading session
action = get_history        // Get user's history
```

---

## ⚠️ Common Issues & Fixes

| Issue | Cause | Fix |
|-------|-------|-----|
| Login error saat rating | Belum login | Login dulu |
| Modal tidak muncul | JS error | F12 → Check console |
| Rating tidak saved | API error | Check network tab |
| History tidak ada | Belum track | Buka buku & tinggalkan |
| Database error | Schema belum created | Run database-updates.sql |

---

## 📱 URLs

```
Homepage          : /index.php
Book Detail       : /book-detail.php?id=1
Reading History   : /reading-history.php
API Handler       : /handle-rating-history.php
```

---

## 🎓 Learning Path

1. **Setup** → Follow INSTALASI.md
2. **Read** → FITUR-RATING-RIWAYAT-BACA.md (complete docs)
3. **Tech** → IMPLEMENTATION-SUMMARY.md (technical details)
4. **Code** → Read source files directly
5. **Test** → Try all features yourself

---

## 💬 FAQ

**Q: Bagaimana user tahu rating mereka tersimpan?**
A: Ada notifikasi hijau "✅ Rating berhasil disimpan"

**Q: Apakah reading time auto-track?**
A: Ya! Otomatis saat user buka halaman baca

**Q: Bisa edit rating?**
A: Ya! Submit rating baru akan replace yang lama

**Q: Bagaimana jika belum punya akses buku?**
A: Tombol "Berikan Rating" tidak akan muncul

**Q: Data history bisa dihapus?**
A: Belum ada fitur delete (optional untuk future)

---

## 🚀 Performance Tips

- Loading dioptimalkan dengan caching
- Database indexing untuk query cepat
- JavaScript async untuk non-blocking UI
- Minimal database calls per action

---

## ✅ Checklist Sebelum Go Live

- [ ] Database sudah updated
- [ ] Files sudah di-copy
- [ ] Test semua fitur
- [ ] Browser compatibility check
- [ ] Mobile responsive test
- [ ] Error handling tested
- [ ] Security review
- [ ] Performance check

---

## 📞 Quick Support

**Problem?**
1. Check console (F12)
2. Check browser network tab
3. Check database
4. Check file permissions

**Still stuck?**
- Read FITUR-RATING-RIWAYAT-BACA.md
- Read IMPLEMENTATION-SUMMARY.md
- Check source code
- Review SQL queries

---

**Last Updated:** January 25, 2026  
**Version:** 1.0  
**Status:** Production Ready ✅
