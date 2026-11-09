// ============================================================
// Service Worker — Skaju Pustaka Push Notification (Android)
// File: sw.js
// ============================================================

const CACHE_NAME = 'skajupus-v1';

self.addEventListener('install', (event) => {
  self.skipWaiting();
});

self.addEventListener('activate', (event) => {
  event.waitUntil(self.clients.claim());
});

// Terima notifikasi push dari server
self.addEventListener('push', (event) => {
  let data = {
    title: 'Skaju Pustaka',
    body: 'Ada notifikasi baru dari perpustakaan',
    url: '/perpustakaan/index.php',
    icon: '/perpustakaan/pic/logo-skaju.png'
  };

  if (event.data) {
    try {
      data = event.data.json();
    } catch (e) {
      data = {
        title: 'Skaju Pustaka',
        body: event.data.text(),
        url: '/perpustakaan/index.php',
        icon: '/perpustakaan/pic/logo-skaju.png'
      };
    }
  }

  const options = {
    body: data.body || 'Ada notifikasi baru',
    icon: data.icon || '/perpustakaan/pic/logo-skaju.png',
    badge: '/perpustakaan/pic/logo-skaju.png',
    vibrate: [100, 50, 100],
    tag: 'skajupus-notif',
    renotify: true,
    requireInteraction: false,
    data: {
      url: data.url || '/perpustakaan/index.php'
    },
    actions: [
      { action: 'open', title: 'Buka', icon: '/perpustakaan/pic/logo-skaju.png' },
      { action: 'close', title: 'Tutup' }
    ]
  };

  event.waitUntil(
    self.registration.showNotification(data.title || 'Skaju Pustaka', options)
  );
});

// Klik notifikasi → buka halaman web
self.addEventListener('notificationclick', (event) => {
  event.notification.close();

  const url = event.notification.data && event.notification.data.url
    ? event.notification.data.url
    : '/perpustakaan/index.php';

  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
      for (const client of clientList) {
        if (client.url === new URL(url, self.location.origin).href && 'focus' in client) {
          return client.focus();
        }
      }
      if (clients.openWindow) {
        return clients.openWindow(url);
      }
    })
  );
});

// Tutup notifikasi jika user pilih aksi "Tutup"
self.addEventListener('notificationclose', (event) => {
  // Tidak perlu aksi tambahan
});
