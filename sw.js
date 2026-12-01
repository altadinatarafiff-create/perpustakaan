// ============================================================
// Service Worker - Skaju Pustaka Push Notification (Android)
// File: sw.js
// ============================================================

const CACHE_NAME = 'skajupus-v3';

// Lokasi aplikasi mengikuti tempat sw.js dipasang: '/' atau '/perpustakaan/'.
const BASE = (function () {
  const jalur = self.location.pathname;
  const potong = jalur.lastIndexOf('/');
  return potong >= 0 ? (jalur.slice(0, potong + 1) || '/') : '/';
})();

const HALAMAN_DEFAULT = BASE + 'index.php';
const IKON_DEFAULT = BASE + 'pic/logo-skaju.png';

self.addEventListener('install', (event) => {
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(self.clients.claim());
});

// Notifikasi lama bisa saja membawa alamat lengkap dari alamat uji
// (ngrok/localhost). Ubah menjadi alamat situs yang sedang dipakai.
function keAlamatLokal(url) {
  if (!url) {
    return HALAMAN_DEFAULT;
  }

  try {
    const tujuan = new URL(url, self.location.origin);

    let jalur = tujuan.pathname;
    // Data lama bisa masih memakai awalan /perpustakaan/.
    if (BASE !== '/perpustakaan/' && jalur.indexOf('/perpustakaan/') === 0) {
      jalur = jalur.slice('/perpustakaan'.length);
    }

    return jalur + tujuan.search + tujuan.hash;
  } catch (e) {
    return HALAMAN_DEFAULT;
  }
}

// Terima notifikasi push dari server
self.addEventListener('push', (event) => {
  let data = {
    title: 'Skaju Pustaka',
    body: 'Ada notifikasi baru dari perpustakaan',
    url: HALAMAN_DEFAULT,
    icon: IKON_DEFAULT
  };

  if (event.data) {
    try {
      data = event.data.json();
    } catch (e) {
      data = {
        title: 'Skaju Pustaka',
        body: event.data.text(),
        url: HALAMAN_DEFAULT,
        icon: IKON_DEFAULT
      };
    }
  }

  const target = keAlamatLokal(data.url);

  const options = {
    body: data.body || 'Ada notifikasi baru',
    icon: data.icon || IKON_DEFAULT,
    badge: IKON_DEFAULT,
    vibrate: [100, 50, 100],
    tag: 'skajupus-notif',
    renotify: true,
    requireInteraction: false,
    data: { url: target },
    actions: [
      { action: 'open', title: 'Buka', icon: IKON_DEFAULT },
      { action: 'close', title: 'Tutup' }
    ]
  };

  event.waitUntil(
    self.registration.showNotification(data.title || 'Skaju Pustaka', options)
  );
});

// Klik notifikasi -> buka halaman web
self.addEventListener('notificationclick', (event) => {
  event.notification.close();

  const data = event.notification.data || {};
  const target = keAlamatLokal(data.url);
  const alamatPenuh = new URL(target, self.location.origin).href;

  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
      for (const client of clientList) {
        if (client.url === alamatPenuh && 'focus' in client) {
          return client.focus();
        }
      }

      // Kalau situs sudah terbuka di halaman lain, pindahkan tab itu.
      for (const client of clientList) {
        try {
          if (new URL(client.url).origin === self.location.origin && 'navigate' in client) {
            return client.navigate(alamatPenuh).then((hasil) => hasil && hasil.focus ? hasil.focus() : hasil);
          }
        } catch (e) {
          // abaikan, lanjut ke openWindow
        }
      }

      if (clients.openWindow) {
        return clients.openWindow(alamatPenuh);
      }
    })
  );
});

// Tutup notifikasi jika user pilih aksi "Tutup"
self.addEventListener('notificationclose', (event) => {
  // Tidak perlu aksi tambahan
});
