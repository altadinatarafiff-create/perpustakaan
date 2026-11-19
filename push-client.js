// ============================================================
// Push Client — Skaju Pustaka (Android)
// File: push-client.js
// ============================================================

// !! GANTI dengan VAPID Public Key yang kamu generate (lihat instruksi di bawah) !!
const VAPID_PUBLIC_KEY = "BJwL5Y2S6aZCHnsqiH18QDl_K53NlsAsoIV_BeA8F5C71SB2WUKtKSW16ShOyVkBQvRacm3ZrDXfZNifr5ve7dQ";

function urlBase64ToUint8Array(base64String) {
  const padding = '='.repeat((4 - (base64String.length % 4)) % 4);
  const base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
  const raw = atob(base64);
  const output = new Uint8Array(raw.length);
  for (let i = 0; i < raw.length; i++) {
    output[i] = raw.charCodeAt(i);
  }
  return output;
}

async function initPush() {
  if (!('PushManager' in window) || !('serviceWorker' in navigator)) {
    console.warn('Browser tidak mendukung Push API / Service Worker');
    return;
  }

  if (VAPID_PUBLIC_KEY.startsWith('BM8x0R6s')) {
    console.warn('Silakan ganti VAPID_PUBLIC_KEY di push-client.js dengan kunci asli');
    // Tetap mencoba register service worker agar notifikasi lokal bisa diterima jika sudah ada subscription
  }

  try {
    const registration = await navigator.serviceWorker.register('/perpustakaan/sw.js', {
      scope: '/perpustakaan/'
    });

    const permission = await Notification.requestPermission();
    if (permission !== 'granted') {
      console.warn('Izin notifikasi tidak diberikan oleh pengguna');
      return;
    }

    const subscription = await registration.pushManager.subscribe({
      userVisibleOnly: true,
      applicationServerKey: urlBase64ToUint8Array(VAPID_PUBLIC_KEY)
    });

    // Simpan subscription ke server (database)
    const res = await fetch('/perpustakaan/save-subscription.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(subscription)
    });

    const result = await res.json();
    if (result.success) {
      console.log('Push subscription berhasil disimpan ke database');
    } else {
      console.error('Gagal menyimpan subscription:', result.error);
    }
  } catch (err) {
    console.error('Push init error:', err);
  }
}

// Jalankan setelah DOM siap.
// NOTE: Chrome Android hanya menampilkan popup izin notifikasi jika ada
// interaksi pengguna (klik/tap). Jadi jika izin belum 'granted', tunggu
// tap/klik pertama sebelum meminta izin + subscribe.
function startPush() {
  if ('Notification' in window && Notification.permission === 'default') {
    const kick = () => {
      document.removeEventListener('click', kick);
      document.removeEventListener('touchstart', kick);
      initPush();
    };
    document.addEventListener('click', kick, { once: true });
    document.addEventListener('touchstart', kick, { once: true });
  } else {
    initPush();
  }
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', startPush);
} else {
  startPush();
}
