<script>
(function () {
  'use strict';

  var VAPID_PUBLIC_KEY = @json(config('webpush.vapid.publicKey'));
  var SUBSCRIBE_URL = @json(route('push.subscribe'));
  var UNSUBSCRIBE_URL = @json(route('push.unsubscribe'));
  // Id user yang sedang login -- dipakai supaya catatan "sudah dikonfirmasi ke server"
  // di localStorage berlaku PER USER, bukan per browser/perangkat.
  var USER_ID = @json(auth()->id());

  // Browser lama/tidak mendukung Web Push (atau bukan konteks aman/HTTPS) --
  // diam saja, jangan ganggu tampilan sama sekali.
  if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window) || !VAPID_PUBLIC_KEY) {
    return;
  }

  function urlBase64ToUint8Array(base64String) {
    var padding = '='.repeat((4 - (base64String.length % 4)) % 4);
    var base64 = (base64String + padding).replace(/-/g, '+').replace(/_/g, '/');
    var rawData = window.atob(base64);
    var outputArray = new Uint8Array(rawData.length);
    for (var i = 0; i < rawData.length; ++i) outputArray[i] = rawData.charCodeAt(i);
    return outputArray;
  }

  function csrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.content : '';
  }

  function postJson(url, body) {
    return fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrfToken() },
      body: JSON.stringify(body || {}),
    });
  }

  function subscribeKeyPayload(subscription) {
    var json = subscription.toJSON();
    return { endpoint: json.endpoint, keys: json.keys };
  }

  function doSubscribe(registration) {
    return registration.pushManager.subscribe({
      userVisibleOnly: true,
      applicationServerKey: urlBase64ToUint8Array(VAPID_PUBLIC_KEY),
    }).then(function (subscription) {
      return postJson(SUBSCRIBE_URL, subscribeKeyPayload(subscription));
    });
  }

  // Dipanggil dari dialog konfirmasi logout (partials/global-shell-enhancements.blade.php)
  // SEBELUM form logout benar-benar submit -- supaya:
  //   1) baris push_subscriptions milik user yang lagi logout ini kehapus
  //      dari server (postJson ke UNSUBSCRIBE_URL), DAN
  //   2) subscription-nya di level BROWSER (PushManager) juga benar-benar
  //      di-unsubscribe (subscription.unsubscribe()).
  //
  // Awalnya langkah (2) sengaja DILEWATI supaya user berikutnya yang login
  // di device yang sama bisa auto ke-subscribe ulang tanpa prompt izin lagi.
  // Tapi itu artinya endpoint push di browser ini tetap "hidup" walau baris
  // DB-nya sudah terhapus -- kalau penghapusan baris DB gagal/telat karena
  // race condition, network, atau deploy yang belum sinkron, device ini
  // masih bisa kebobolan nerima notifikasi push padahal usernya sudah
  // logout. Supaya jaminannya benar-benar "tidak ada notif di luar sistem
  // kalau belum/sudah-tidak login" (bukan cuma "biasanya tidak ada"), kedua
  // langkah di atas WAJIB dua-duanya, bukan cuma DB.
  //
  // Konsekuensinya: user berikutnya yang login di device ini akan di-
  // subscribe ulang secara otomatis (tetap tanpa prompt izin baru, karena
  // izin notifikasi browser sifatnya per-origin bukan per-subscription --
  // lihat cabang 'granted' di init()), hanya perlu 1 request tambahan ke
  // SUBSCRIBE_URL yang tidak terasa oleh user.
  //
  // Promise SELALU resolve (tidak pernah reject) dan dibatasi waktu tunggu,
  // supaya proses logout tidak pernah nge-hang gara-gara network/push service
  // lambat atau error.
  window.cycloneUnsubscribePush = function () {
    return new Promise(function (resolve) {
      var settled = false;
      var finish = function () {
        if (settled) return;
        settled = true;
        resolve();
      };
      setTimeout(finish, 2500); // jaring pengaman, jangan sampai logout ketahan lama

      if (!('serviceWorker' in navigator) || !('PushManager' in window)) return finish();

      navigator.serviceWorker.getRegistration().then(function (registration) {
        if (!registration) return finish();
        return registration.pushManager.getSubscription().then(function (subscription) {
          if (!subscription) return finish();

          // Hapus dulu baris DB-nya (server jadi tidak akan kirim push baru
          // ke endpoint ini), BARU cabut subscription-nya di browser. Urutan
          // ini dijaga supaya kalau salah satu gagal, sisi lain tetap sudah
          // aman: DB dihapus duluan berarti server sudah berhenti mengirim
          // meski unsubscribe browser di bawah ini gagal.
          return postJson(UNSUBSCRIBE_URL, { endpoint: subscription.endpoint })
            .catch(function () {})
            .then(function () {
              return subscription.unsubscribe().catch(function () {});
            })
            .then(finish);
        });
      }).catch(finish);
    });
  };

  // Key localStorage untuk mencatat kapan terakhir subscription dikonfirmasi
  // ke server. Dipakai supaya tiap page load tidak langsung kirim POST ke
  // SUBSCRIBE_URL (boros request), tapi tetap periodik refresh supaya baris
  // push_subscriptions di server tidak stale/hilang karena push service
  // (FCM/Mozilla) mengganti endpoint setelah browser update atau device restart.
  var CONFIRM_INTERVAL_MS = 6 * 60 * 60 * 1000; // 6 jam
  // Kunci dibuat per user. Sebelumnya satu kunci untuk seluruh browser, jadi kalau
  // user A baru saja dikonfirmasi lalu user B login di HP yang sama (subscription
  // browser masih ada, mis. A tidak logout lewat tombol Keluar), B dianggap "sudah
  // dikonfirmasi" selama 6 jam dan TIDAK PERNAH didaftarkan ke server -> B tidak
  // menerima push, sementara A malah masih menerimanya di HP itu.
  var LAST_CONFIRM_KEY = 'cyclone_push_confirmed_at:' + USER_ID;

  function shouldConfirmToServer() {
    try {
      var last = parseInt(localStorage.getItem(LAST_CONFIRM_KEY) || '0', 10);
      return (Date.now() - last) > CONFIRM_INTERVAL_MS;
    } catch (e) { return true; }
  }

  function markConfirmed() {
    try { localStorage.setItem(LAST_CONFIRM_KEY, String(Date.now())); } catch (e) {}
  }

  function doSubscribeAndConfirm(registration) {
    return doSubscribe(registration).then(function () { markConfirmed(); }).catch(function () {});
  }

  function confirmExistingToServer(existing) {
    return postJson(SUBSCRIBE_URL, subscribeKeyPayload(existing))
      .then(function () { markConfirmed(); })
      .catch(function () {});
  }

  // ------------------------------------------------------------------
  // API manual untuk tombol "Aktifkan Notifikasi" di menu notifikasi
  // (lonceng) -- lihat partials/push-permission-menu.blade.php.
  // ------------------------------------------------------------------
  // init() di bawah SUDAH otomatis manggil Notification.requestPermission()
  // begitu halaman dimuat kalau izinnya masih 'default'. Tapi banyak browser
  // (terutama Chrome versi baru) diam-diam MEMBLOKIR/menahan prompt izin
  // notifikasi yang tidak dipicu langsung oleh interaksi user (klik/tap) --
  // alih-alih prompt native muncul, browser cuma membiarkan izinnya tetap
  // 'default' tanpa menunjukkan apa pun ke user. Akibatnya, buat sebagian
  // pengguna permintaan otomatis itu efektifnya tidak pernah kelihatan.
  // Dua fungsi berikut diexpose ke window supaya tombol manual di menu
  // notifikasi punya cara yang pasti (dipicu klik user) untuk memicu ulang
  // prompt izin tsb, dan supaya UI tombol itu tahu status izin saat ini.
  window.cyclonePushPermissionState = function () {
    return ('Notification' in window) ? Notification.permission : 'unsupported';
  };

  window.cycloneRequestPushPermission = function () {
    return Notification.requestPermission().then(function (permission) {
      if (permission !== 'granted') return permission;
      return navigator.serviceWorker.register('/sw.js').then(function (registration) {
        return doSubscribeAndConfirm(registration).then(function () { return 'granted'; });
      }).catch(function () { return 'granted'; });
    });
  };

  // Badge di ikon app dibersihkan begitu app dibuka/dilihat user.
  function clearBadge() {
    try { if (navigator.clearAppBadge) navigator.clearAppBadge().catch(function () {}); } catch (e) {}
  }
  clearBadge();
  document.addEventListener('visibilitychange', function () {
    if (document.visibilityState === 'visible') clearBadge();
  });

  // ------------------------------------------------------------------
  // Ajakan AKTIFKAN NOTIFIKASI yang langsung terlihat (tidak tersembunyi di
  // dalam menu lonceng). Chrome/Android sering menahan prompt izin otomatis,
  // jadi pengguna baru (baru buka URL / baru pasang pintasan / baru login)
  // sebelumnya tidak pernah diminta izin dan baru berfungsi setelah mengatur
  // izin situs secara manual. Banner ini memberi tombol yang dipicu klik user,
  // sehingga prompt izin pasti muncul. Hilang sendiri begitu izin diberikan;
  // kalau ditutup, muncul lagi di sesi/kunjungan berikutnya sampai aktif.
  // ------------------------------------------------------------------
  function initNotifBanner() {
    if (!document.body) return;
    var state = Notification.permission;
    if (state === 'granted') return;

    var dismissKey = 'cyclone_notif_banner_dismissed:' + USER_ID + ':' + state;
    try { if (sessionStorage.getItem(dismissKey) === '1') return; } catch (e) {}
    if (document.getElementById('cycloneNotifBanner')) return;

    var style = document.createElement('style');
    // Desktop (default): banner di bawah layar, seperti sebelumnya.
    // HP (lebar <= 768px): pop-up modal di TENGAH layar dengan latar redup,
    // supaya pengguna langsung terarah ke tombol Aktifkan Notifikasi.
    style.textContent =
      '#cycloneNotifBanner{position:fixed;left:12px;right:12px;bottom:calc(14px + env(safe-area-inset-bottom,0px));z-index:950;margin:0 auto;max-width:520px;padding:14px 16px;border-radius:14px;background:var(--panel,#fff);color:var(--text,#22281f);border:1px solid var(--gold-solid,#d9920b);border-left-width:5px;box-shadow:0 12px 32px rgba(0,0,0,.35);font-size:13.5px;line-height:1.45}' +
      '#cycloneNotifBanner strong{display:block;font-size:14.5px;margin-bottom:4px}' +
      '#cycloneNotifBanner .cnb-icon{display:none}' +
      '#cycloneNotifBanner .cnb-actions{display:flex;gap:10px;margin-top:12px;flex-wrap:wrap}' +
      '#cycloneNotifBanner button{flex:1 1 140px;min-height:44px;border-radius:10px;font:inherit;font-weight:700;cursor:pointer;border:1px solid var(--border-strong,rgba(150,110,20,.4));background:transparent;color:inherit}' +
      '#cycloneNotifBanner button.cnb-primary{border-color:transparent;background:linear-gradient(135deg,var(--gold-solid-bright,#FF9800),var(--gold-solid,#d9920b));color:var(--on-gold,#241a05)}' +
      '#cycloneNotifBackdrop{display:none}' +
      '@media (max-width:768px){' +
        '#cycloneNotifBackdrop{display:block;position:fixed;inset:0;z-index:950;background:rgba(2,6,10,.62);-webkit-backdrop-filter:blur(2px);backdrop-filter:blur(2px);animation:cnbFade .2s ease both}' +
        ':root[data-theme="light"] #cycloneNotifBackdrop{background:rgba(40,32,14,.45)}' +
        '#cycloneNotifBanner{z-index:951;left:50%;right:auto;top:50%;bottom:auto;margin:0;width:calc(100% - 40px);max-width:380px;max-height:calc(100vh - 40px);max-height:calc(100dvh - 40px);overflow-y:auto;box-sizing:border-box;padding:26px 22px 20px;border-radius:20px;border-left-width:1px;text-align:center;font-size:14px;line-height:1.55;box-shadow:0 24px 64px rgba(0,0,0,.5);transform:translate(-50%,-50%);animation:cnbPop .22s ease both}' +
        '#cycloneNotifBanner .cnb-icon{display:flex;align-items:center;justify-content:center;width:56px;height:56px;margin:0 auto 14px;border-radius:50%;background:var(--gold-dim,rgba(255,152,0,.16));color:var(--gold-bright,#FF9800)}' +
        '#cycloneNotifBanner .cnb-icon svg{width:28px;height:28px}' +
        '#cycloneNotifBanner strong{font-size:18px;margin-bottom:8px}' +
        '#cycloneNotifBanner .cnb-actions{flex-direction:column;gap:10px;margin-top:20px}' +
        '#cycloneNotifBanner button{flex:0 0 auto;width:100%;min-height:48px;font-size:14.5px}' +
      '}' +
      '@keyframes cnbFade{from{opacity:0}to{opacity:1}}' +
      '@keyframes cnbPop{from{opacity:0;transform:translate(-50%,-47%) scale(.96)}to{opacity:1;transform:translate(-50%,-50%) scale(1)}}' +
      '@media (prefers-reduced-motion:reduce){#cycloneNotifBanner,#cycloneNotifBackdrop{animation:none!important}}';
    document.head.appendChild(style);

    // Latar redup hanya tampil di HP (CSS menyembunyikannya di desktop).
    var backdrop = document.createElement('div');
    backdrop.id = 'cycloneNotifBackdrop';
    backdrop.setAttribute('aria-hidden', 'true');

    var box = document.createElement('div');
    box.id = 'cycloneNotifBanner';
    box.setAttribute('role', 'dialog');
    box.setAttribute('aria-label', 'Aktifkan notifikasi');

    // Ikon lonceng (hanya tampil di mode pop-up HP).
    var icon = document.createElement('div');
    icon.className = 'cnb-icon';
    icon.setAttribute('aria-hidden', 'true');
    icon.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>';

    var title = document.createElement('strong');
    var text = document.createElement('div');
    var actions = document.createElement('div');
    actions.className = 'cnb-actions';

    function close(simpan) {
      if (simpan) { try { sessionStorage.setItem(dismissKey, '1'); } catch (e) {} }
      if (box.parentNode) box.parentNode.removeChild(box);
      if (backdrop.parentNode) backdrop.parentNode.removeChild(backdrop);
    }
    function tombol(label, primary, onClick) {
      var b = document.createElement('button');
      b.type = 'button';
      b.textContent = label;
      if (primary) b.className = 'cnb-primary';
      b.addEventListener('click', onClick);
      actions.appendChild(b);
      return b;
    }

    if (state === 'denied') {
      title.textContent = 'Notifikasi diblokir';
      text.textContent = 'Supaya pemberitahuan tetap muncul saat aplikasi ditutup, izinkan notifikasi: buka menu \u22EE di Chrome \u2192 Setelan situs (atau Info situs) \u2192 Notifikasi \u2192 Izinkan, lalu muat ulang aplikasi.';
      tombol('Mengerti', true, function () { close(true); });
    } else {
      title.textContent = 'Aktifkan notifikasi';
      text.textContent = 'Agar pemberitahuan surat, laporan, dan permintaan tetap muncul di HP walau aplikasi sedang ditutup, izinkan notifikasi.';
      tombol('Aktifkan Notifikasi', true, function () {
        if (typeof window.cycloneRequestPushPermission !== 'function') return close(false);
        window.cycloneRequestPushPermission().then(function (hasil) {
          if (hasil === 'granted') return close(false);
          // Ditolak/ditutup tanpa memilih: tutup banner; kunjungan berikutnya
          // akan menampilkan petunjuk yang sesuai (default lagi / denied).
          close(true);
        }).catch(function () { close(true); });
      });
      tombol('Nanti', false, function () { close(true); });
    }

    box.appendChild(icon);
    box.appendChild(title);
    box.appendChild(text);
    box.appendChild(actions);
    document.body.appendChild(backdrop);
    document.body.appendChild(box);
  }

  function init() {
    if (Notification.permission === 'denied') return; // browser sendiri yang blokir prompt ulang, jangan paksa

    navigator.serviceWorker.register('/sw.js').then(function (registration) {
      // Sudah pernah diizinkan sebelumnya (device/browser ini).
      if (Notification.permission === 'granted') {
        registration.pushManager.getSubscription().then(function (existing) {
          if (existing) {
            // Subscription masih ada di browser. Konfirmasi ke server hanya
            // kalau sudah lebih dari CONFIRM_INTERVAL_MS sejak terakhir
            // dikonfirmasi -- supaya baris push_subscriptions di server tidak
            // hilang/kadaluarsa tanpa user harus reload manual, tapi juga
            // tidak membanjiri server dengan POST tiap page load.
            //
            // Catatan: ini WAJIB juga dijalankan pada page load pertama
            // (shouldConfirmToServer() = true karena localStorage kosong)
            // supaya subscription lama yang mungkin sudah ada di browser
            // tapi belum/sudah tidak tersimpan di server (mis. setelah server
            // deploy ulang, atau baris DB terhapus karena 404/410 dari push
            // service) langsung terdaftar ulang tanpa perlu user klik apapun.
            if (shouldConfirmToServer()) {
              confirmExistingToServer(existing);
            }
          } else {
            // Subscription hilang dari browser (mis. browser update, clear
            // site data, atau push service reset endpoint) -- subscribe ulang
            // tanpa perlu minta izin lagi (izin sudah 'granted').
            doSubscribeAndConfirm(registration);
          }
        });
      }

      // Belum pernah ditanya (Notification.permission === 'default') --
      // tetap dicoba minta izin otomatis begitu halaman dimuat (untuk
      // browser yang masih mengizinkan prompt tanpa interaksi user).
      // Untuk browser yang menahan/blokir prompt otomatis ini (lihat
      // catatan di window.cycloneRequestPushPermission di atas), user
      // tetap punya jalan pasti lewat tombol "Aktifkan Notifikasi" di
      // menu notifikasi (partials/push-permission-menu.blade.php).
      else if (Notification.permission === 'default') {
        Notification.requestPermission().then(function (permission) {
          if (permission === 'granted') doSubscribeAndConfirm(registration);
        }).catch(function () {});
      }
    }).catch(function () {
      // Gagal daftar service worker (mis. browser lawas) -- diam saja,
      // fitur notifikasi in-app (lonceng) tetap jalan seperti biasa.
    });
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
  // Beri jeda singkat supaya tidak menumpuk dengan layar loading / animasi pembuka.
  function jadwalkanBanner() { setTimeout(initNotifBanner, 1500); }
  if (document.readyState === 'complete') jadwalkanBanner();
  else window.addEventListener('load', jadwalkanBanner);
})();
</script>
