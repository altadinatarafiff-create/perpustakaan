// ============================================================
// Push Client - Skaju Pustaka (Android / Chrome)
// File: push-client.js
//
// Berkas ini dipakai halaman desktop maupun halaman mobile.
// Kunci VAPID diambil dari server (push-key.php) supaya tidak pernah
// berbeda dengan kunci yang dipakai saat mengirim notifikasi.
// ============================================================

(function () {
  if (window.SkajuPush) {
    return;
  }

  var BASE = (function () {
    var skrip = document.currentScript;
    if (skrip && skrip.src) {
      try {
        var alamat = new URL(skrip.src, window.location.href);
        return alamat.pathname.replace(/[^/]*$/, '');
      } catch (e) {
        // lanjut ke nilai cadangan
      }
    }
    return '/';
  })();
  var KEY_CADANGAN = 'BJwL5Y2S6aZCHnsqiH18QDl_K53NlsAsoIV_BeA8F5C71SB2WUKtKSW16ShOyVkBQvRacm3ZrDXfZNifr5ve7dQ';

  var keyCache = null;
  var pendaftaranCache = null;
  var sedangProses = false;

  function dukung() {
    return ('serviceWorker' in navigator) && ('PushManager' in window) && ('Notification' in window);
  }

  function keB64url(buffer) {
    var bytes = new Uint8Array(buffer);
    var teks = '';
    for (var i = 0; i < bytes.length; i++) {
      teks += String.fromCharCode(bytes[i]);
    }
    return btoa(teks).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
  }

  function keUint8(base64String) {
    var padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    var base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    var raw = atob(base64);
    var output = new Uint8Array(raw.length);
    for (var i = 0; i < raw.length; i++) {
      output[i] = raw.charCodeAt(i);
    }
    return output;
  }

  function ambilKey() {
    if (keyCache) {
      return Promise.resolve(keyCache);
    }

    return fetch(BASE + 'push-key.php', { credentials: 'same-origin' })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        keyCache = (data && data.key) ? data.key : KEY_CADANGAN;
        return keyCache;
      })
      .catch(function () {
        keyCache = KEY_CADANGAN;
        return keyCache;
      });
  }

  function siapkanSW() {
    if (pendaftaranCache) {
      return Promise.resolve(pendaftaranCache);
    }
    return navigator.serviceWorker
      .register(BASE + 'sw.js', { scope: BASE, updateViaCache: 'none' })
      .then(function (reg) {
        pendaftaranCache = reg;
        return reg;
      });
  }

  function simpanLangganan(sub) {
    var isi = typeof sub.toJSON === 'function' ? sub.toJSON() : {
      endpoint: sub.endpoint,
      keys: {
        p256dh: sub.getKey ? keB64url(sub.getKey('p256dh')) : '',
        auth: sub.getKey ? keB64url(sub.getKey('auth')) : ''
      }
    };

    return fetch(BASE + 'save-subscription.php', {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(isi)
    }).then(function (res) { return res.json(); });
  }

  function langgananSah(reg, key) {
    return reg.pushManager.getSubscription().then(function (sub) {
      if (!sub) {
        return null;
      }

      var keyLama = sub.options && sub.options.applicationServerKey
        ? keB64url(sub.options.applicationServerKey)
        : '';

      if (keyLama && keyLama !== key) {
        // Kunci server berubah: langganan lama tidak akan pernah terkirim.
        return sub.unsubscribe().then(function () { return null; });
      }

      return sub;
    });
  }

  function daftarkan() {
    if (sedangProses) {
      return Promise.resolve(null);
    }
    sedangProses = true;
    perbaruiTampilan('memproses');

    return siapkanSW()
      .then(function (reg) {
        return ambilKey().then(function (key) {
          return langgananSah(reg, key).then(function (sub) {
            if (sub) {
              return sub;
            }
            return reg.pushManager.subscribe({
              userVisibleOnly: true,
              applicationServerKey: keUint8(key)
            });
          });
        });
      })
      .then(function (sub) {
        return simpanLangganan(sub).then(function (hasil) {
          sedangProses = false;
          if (hasil && hasil.success) {
            perbaruiTampilan('aktif');
            return sub;
          }
          perbaruiTampilan('gagal');
          return null;
        });
      })
      .catch(function (err) {
        sedangProses = false;
        console.warn('Push: gagal mendaftar -', err && err.message ? err.message : err);
        perbaruiTampilan('gagal');
        return null;
      });
  }

  function minta() {
    if (!dukung()) {
      perbaruiTampilan('tidak');
      return Promise.resolve(null);
    }

    if (Notification.permission === 'granted') {
      return daftarkan();
    }

    if (Notification.permission === 'denied') {
      perbaruiTampilan('ditolak');
      return Promise.resolve(null);
    }

    return Notification.requestPermission().then(function (izin) {
      if (izin === 'granted') {
        return daftarkan();
      }
      perbaruiTampilan('ditolak');
      return null;
    });
  }

  function label(status) {
    switch (status) {
      case 'aktif': return 'Aktif di perangkat ini';
      case 'memproses': return 'Sedang mengaktifkan...';
      case 'gagal': return 'Gagal diaktifkan, coba lagi';
      case 'ditolak': return 'Diblokir browser. Izinkan lewat pengaturan situs';
      case 'tidak': return 'Browser ini tidak mendukung notifikasi';
      default: return 'Belum aktif';
    }
  }

  function perbaruiTampilan(status) {
    var teks = label(status);

    var semuaStatus = document.querySelectorAll('[data-skaju-push-status]');
    for (var i = 0; i < semuaStatus.length; i++) {
      semuaStatus[i].textContent = teks;
      semuaStatus[i].setAttribute('data-skaju-push-state', status);
    }

    var tombol = document.querySelectorAll('[data-skaju-push-aktifkan]');
    for (var j = 0; j < tombol.length; j++) {
      tombol[j].disabled = (status === 'memproses' || status === 'aktif');
      tombol[j].textContent = (status === 'aktif') ? 'Notifikasi Aktif' : 'Aktifkan Notifikasi';
    }
  }

  function init() {
    if (!dukung()) {
      perbaruiTampilan('tidak');
      return;
    }

    var tombol = document.querySelectorAll('[data-skaju-push-aktifkan]');
    for (var i = 0; i < tombol.length; i++) {
      tombol[i].addEventListener('click', function (e) {
        e.preventDefault();
        minta();
      });
    }

    if (Notification.permission === 'granted') {
      daftarkan();
    } else if (Notification.permission === 'denied') {
      perbaruiTampilan('ditolak');
    } else {
      perbaruiTampilan('belum');
    }
  }

  window.SkajuPush = {
    init: init,
    minta: minta,
    perbaruiTampilan: perbaruiTampilan
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
