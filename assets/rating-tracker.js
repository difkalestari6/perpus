// ============================================
// RATING & READING HISTORY TRACKER - FIXED
// ============================================

let readingStartTime = null;
let bookId = null;
let trackingInterval = null;
let isPageVisible = true;
let lastTrackTime = null;

// ============================================
// READING HISTORY TRACKING
// ============================================

// Inisialisasi tracking saat halaman dimuat
function initReadingTracker(bid) {
    bookId = bid;
    readingStartTime = Date.now();
    lastTrackTime = Date.now();
    
    console.log('📚 Reading tracker initialized for book:', bookId);
    console.log('⏰ Start time:', new Date(readingStartTime).toLocaleTimeString());

    // Track setiap 60 detik (1 menit)
    trackingInterval = setInterval(() => {
        if (isPageVisible) {
            console.log('⏱️ Interval tick - saving reading history');
            saveReadingHistory();
        }
    }, 60000); // 60 seconds = 1 minute

    // Simpan riwayat baca saat user meninggalkan halaman/menutup tab
    window.addEventListener('beforeunload', (e) => {
        console.log('👋 Page unloading - final save');
        saveReadingHistory();
    });
    
    window.addEventListener('pagehide', (e) => {
        console.log('📴 Page hiding - final save');
        saveReadingHistory();
    });
    
    document.addEventListener('visibilitychange', handleVisibilityChange);
}

function handleVisibilityChange() {
    if (document.hidden) {
        // Page is hidden, save reading history
        console.log('👁️ Page hidden - saving reading history');
        isPageVisible = false;
        saveReadingHistory();
    } else {
        // Page is visible again, reset timer
        console.log('👀 Page visible - resuming tracking');
        isPageVisible = true;
        lastTrackTime = Date.now();
    }
}

function saveReadingHistory() {
    if (!bookId || !lastTrackTime) {
        console.log('⚠️ No bookId or lastTrackTime, skipping save');
        return;
    }

    const currentTime = Date.now();
    const readingTimeMs = currentTime - lastTrackTime;
    const readingTimeMinutes = Math.round(readingTimeMs / 60000); // Convert to minutes

    // Minimal 1 menit untuk disimpan
    if (readingTimeMinutes < 1) {
        console.log(`⏱️ Reading time ${readingTimeMinutes} min < 1, skipping`);
        return;
    }

    console.log(`💾 Saving reading history: ${readingTimeMinutes} minutes for book ${bookId}`);

    const formData = new FormData();
    formData.append('book_id', bookId);
    formData.append('reading_time', readingTimeMinutes);

    // PERBAIKAN: Gunakan track-reading.php (bukan handle-rating-history.php)
    // Use sendBeacon untuk memastikan request terkirim bahkan saat page unload
    if (navigator.sendBeacon) {
        const success = navigator.sendBeacon('track-reading.php', formData);
        console.log('📡 SendBeacon result:', success ? '✅ Sent' : '❌ Failed');
    } else {
        // Fallback untuk browser lama
        fetch('track-reading.php', {
            method: 'POST',
            body: formData,
            keepalive: true,
            credentials: 'same-origin'
        })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                console.log('✅ Reading history saved successfully:', data);
            } else {
                console.error('❌ Failed to save:', data.message);
            }
        })
        .catch(e => console.error('❌ Error saving reading history:', e));
    }

    // Reset timer setelah save
    lastTrackTime = Date.now();
}

// Cleanup function
function cleanupReadingTracker() {
    console.log('🧹 Cleaning up reading tracker');
    if (trackingInterval) {
        clearInterval(trackingInterval);
    }
    saveReadingHistory(); // Save one last time
}

// ============================================
// RATING SYSTEM
// ============================================

// (Rating functions tetap sama seperti sebelumnya)
function displayRatings(bookId) {
    fetch(`handle-rating-history.php?action=get_rating&book_id=${bookId}`)
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                const ratingContainer = document.getElementById('ratingsContainer');
                if (!ratingContainer) return;

                ratingContainer.innerHTML = '';

                if (data.user_rating) {
                    const userRatingDiv = document.createElement('div');
                    userRatingDiv.className = 'bg-indigo-50 border border-indigo-200 rounded-xl p-4 mb-6';
                    userRatingDiv.innerHTML = `
                        <div class="flex items-center gap-2 mb-2">
                            <span class="text-lg font-bold text-indigo-700">Rating Anda</span>
                            <div class="flex gap-1">
                                ${Array.from({ length: 5 }, (_, i) => `
                                    <span class="text-xl">${i < data.user_rating.rating ? '★' : '☆'}</span>
                                `).join('')}
                            </div>
                        </div>
                        ${data.user_rating.review ? `<p class="text-slate-700 text-sm">"${data.user_rating.review}"</p>` : ''}
                    `;
                    ratingContainer.appendChild(userRatingDiv);
                }

                if (data.all_ratings && data.all_ratings.length > 0) {
                    const othersDiv = document.createElement('div');
                    othersDiv.innerHTML = `
                        <h3 class="font-bold text-lg mb-4 flex items-center gap-2">
                            <span>💬</span> Rating dari Pembaca Lain
                        </h3>
                        <div class="space-y-3 max-h-96 overflow-y-auto">
                            ${data.all_ratings.map(rating => `
                                <div class="border border-slate-200 rounded-lg p-4 hover:shadow-md transition">
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="font-semibold text-slate-800">${rating.user}</span>
                                        <div class="flex gap-1">
                                            ${Array.from({ length: 5 }, (_, i) => `
                                                <span class="text-sm">${i < rating.rating ? '★' : '☆'}</span>
                                            `).join('')}
                                        </div>
                                    </div>
                                    ${rating.review ? `<p class="text-slate-600 text-sm">${rating.review}</p>` : ''}
                                    <p class="text-xs text-slate-400 mt-2">${new Date(rating.created_at).toLocaleDateString('id-ID')}</p>
                                </div>
                            `).join('')}
                        </div>
                    `;
                    ratingContainer.appendChild(othersDiv);
                }
            }
        })
        .catch(e => console.error('Error loading ratings:', e));
}

function openRatingModal(bookId, bookTitle) {
    const modal = document.getElementById('ratingModal');
    if (!modal) return;

    document.getElementById('bookId').value = bookId;
    document.getElementById('bookTitle').textContent = bookTitle;
    modal.classList.remove('hidden');

    fetch(`handle-rating-history.php?action=get_rating&book_id=${bookId}`)
        .then(r => r.json())
        .then(data => {
            if (data.success && data.user_rating) {
                document.getElementById(`star${data.user_rating.rating}`).checked = true;
                updateStars(data.user_rating.rating);
                document.getElementById('review').value = data.user_rating.review || '';
            }
        });
}

function closeRatingModal() {
    const modal = document.getElementById('ratingModal');
    if (modal) modal.classList.add('hidden');
}

function updateStars(rating) {
    for (let i = 1; i <= 5; i++) {
        const icon = document.getElementById(`star-icon-${i}`);
        if (icon) {
            icon.textContent = i <= rating ? '★' : '☆';
            icon.style.color = i <= rating ? '#FBBF24' : '#D1D5DB';
        }
    }
}

function submitRating(event) {
    event.preventDefault();

    const bookId = document.getElementById('bookId').value;
    const rating = document.querySelector('input[name="rating"]:checked');
    if (!rating) {
        showNotification('Silakan pilih rating', 'error');
        return;
    }

    const formData = new FormData();
    formData.append('action', 'submit_rating');
    formData.append('book_id', bookId);
    formData.append('rating', rating.value);
    formData.append('review', document.getElementById('review').value);

    fetch('handle-rating-history.php', {
        method: 'POST',
        body: formData
    })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                showNotification('✅ Rating berhasil disimpan', 'success');
                closeRatingModal();
                displayRatings(bookId);
            } else {
                showNotification(data.message || 'Gagal menyimpan rating', 'error');
            }
        })
        .catch(e => {
            showNotification('Terjadi kesalahan', 'error');
            console.error(e);
        });
}

function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `fixed top-24 right-4 px-6 py-3 rounded-xl shadow-xl text-white font-bold text-sm z-50 transform transition-all duration-300 ${type === 'success' ? 'bg-emerald-500' : 'bg-rose-500'}`;
    notification.textContent = message;
    document.body.appendChild(notification);

    setTimeout(() => {
        notification.style.opacity = '0';
        setTimeout(() => notification.remove(), 300);
    }, 3000);
}

// Close modal when clicking outside
document.addEventListener('DOMContentLoaded', () => {
    const modal = document.getElementById('ratingModal');
    if (modal) {
        modal.addEventListener('click', (e) => {
            if (e.target.id === 'ratingModal') {
                closeRatingModal();
            }
        });
    }
});