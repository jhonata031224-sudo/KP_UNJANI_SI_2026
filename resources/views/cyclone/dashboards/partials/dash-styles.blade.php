<script>
  (function(){
    try {
      var t = localStorage.getItem('cyclone-theme-v2');
      if (t !== 'dark') { document.documentElement.setAttribute('data-theme', 'light'); }
    } catch (e) {}
    try {
      // Kalau sidebar terakhir kali diciutkan, tandai di <html> SEBELUM
      // <body>/sidebar sempat di-parse sama sekali -- CSS di bawah (selector
      // html.cyclone-sidebar-collapsing) langsung paksa semua flyout submenu
      // tersembunyi dari cat pertama, nggak gantung ke urutan/timing script
      // lain yang baru jalan belakangan pas sidebar & submenu-nya sudah ada
      // di DOM (itu yang bikin sempat kelihatan sekilas sebelum ditutup lagi).
      if (localStorage.getItem('cyclone-sidebar-collapsed') === '1') {
        document.documentElement.classList.add('cyclone-sidebar-collapsing');
      }
    } catch (e) {}
    // Ganti tema instan di SELURUH halaman (semua role: Admin, Pimpinan,
    // Satuan): daripada hapus transition satu-satu di tiap komponen (tombol,
    // link sidebar, badge, modal, dst -- jumlahnya puluhan dan tersebar di
    // banyak file), begitu atribut data-theme di <html> berubah -- dari
    // mana pun perubahan itu dipicu (tiap dashboard punya handler toggle
    // tema sendiri-sendiri) -- kelas "theme-switching" langsung ditempel
    // ke <html>. Selama kelas itu ada, CSS di bawah memaksa transition:none
    // di semua elemen, jadi warnanya "satset" langsung berubah tanpa efek
    // fade. Kelas itu dilepas lagi 2 frame kemudian supaya transisi hover,
    // buka/tutup menu, dsb di luar momen ganti tema tetap jalan normal.
    try {
      var themeRoot = document.documentElement;
      var themeFreezeTimer = null;
      var freezeTransitions = function(){
        themeRoot.classList.add('theme-switching');
        if (themeFreezeTimer) cancelAnimationFrame(themeFreezeTimer);
        themeFreezeTimer = requestAnimationFrame(function(){
          requestAnimationFrame(function(){
            themeRoot.classList.remove('theme-switching');
          });
        });
      };
      new MutationObserver(function(mutations){
        for (var i = 0; i < mutations.length; i++) {
          if (mutations[i].attributeName === 'data-theme') { freezeTransitions(); break; }
        }
      }).observe(themeRoot, { attributes: true, attributeFilter: ['data-theme'] });
    } catch (e) {}
  })();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@500;600;700&family=JetBrains+Mono:wght@400;500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
  /* Dipasang bareng MutationObserver di <script> atas: selama <html> punya
     kelas "theme-switching" (aktif sesaat tiap kali ganti tema), SEMUA
     transition di halaman dipaksa mati supaya perubahan warna terlihat
     instan/satset -- terlepas dari berapa banyak komponen (tombol, sidebar,
     badge, modal, dst) yang masing-masing punya transition warna sendiri. */
  html.theme-switching,html.theme-switching *,html.theme-switching *::before,html.theme-switching *::after{
    transition:none!important;
  }

  :root{
    --bg:#06090C;
    --bg-deep:#04070A;
    --panel:#11181F;
    --panel-2:#151F27;
    --panel-alt:#0D141A;
    --border:rgba(217,146,11,.22);
    --border-soft:rgba(217,146,11,.13);
    --border-strong:rgba(217,146,11,.42);
    --gold:#FF9800;
    --gold-bright:#FF9800;
    --gold-dim:rgba(255,152,0,.14);
    --green:#FF9800;
    --green-bright:#FF9800;
    --green-dim:rgba(255,152,0,.14);
    /* Hijau "asli" khusus notifikasi sukses -- var(--green*) di atas sengaja
       disamakan dengan gold (aksen hijau dihilangkan dari elemen dashboard
       lain), tapi notifikasi sukses (toast) harus tetap hijau seperti
       konvensi umum dan seperti toast logout di landing page. */
    --success:#2f9e63;
    --success-bright:#3fc27d;
    --success-dim:rgba(63,194,125,.14);
    --amber:#e0a83a;
    --amber-dim:rgba(224,168,58,.15);
    --red:#c0564f;
    --red-dim:rgba(181,52,47,.16);
    /* Oranye "sedang diproses/diperbarui" -- sengaja terpisah dari --gold/
       --amber (yang cenderung kecoklatan) supaya status in-progress
       kebaca tegas sebagai oranye, bukan gold/brand. */
    --p-orange:#ea580c;
    --p-orange-bg:rgba(234,88,12,.12);
    --p-orange-border:rgba(234,88,12,.32);
    --text:#F5F1E8;
    --text-muted:#A9A39A;
    --text-dim:#77736C;
    --display:'Rajdhani', sans-serif;
    --mono:'JetBrains Mono', monospace;
    --body:'Inter', sans-serif;
    --sidebar-w:256px;

    --gold-solid:#FF9800;
    --gold-solid-bright:#FF9800;
    --on-gold:#241a05;

    --surface:rgba(6,9,12,.92);
    --hover-tint:rgba(255,255,255,.04);

    color-scheme:dark;
  }

  :root[data-theme="light"]{
    --bg:#f5f2e7;
    --bg-deep:#ffffff;
    --panel:#ffffff;
    --panel-2:#faf8ef;
    --panel-alt:#f2efe2;
    --border:rgba(150,110,10,.25);
    --border-soft:rgba(150,110,10,.15);
    --border-strong:rgba(150,110,10,.4);
    --gold:#FF9800;
    --gold-bright:#FF9800;
    --gold-dim:rgba(255,152,0,.16);
    --green:#1f7a49;
    --green-bright:#166138;
    --green-dim:rgba(31,122,73,.12);
    --success:#1f7a48;
    --success-bright:#166238;
    --success-dim:rgba(31,122,72,.14);
    --amber:#a4700a;
    --amber-dim:rgba(164,112,10,.14);
    --red:#af372e;
    --red-dim:rgba(175,55,46,.12);
    --p-orange:#ea580c;
    --p-orange-bg:rgba(234,88,12,.12);
    --p-orange-border:rgba(234,88,12,.32);
    --text:#22281f;
    --text-muted:#5b6a5f;
    --text-dim:#7d8b81;

    --surface:rgba(255,255,255,.85);
    --hover-tint:rgba(0,0,0,.035);

    color-scheme:light;
  }

  /* Kill-switch murni CSS (bukan gantung ke timing script) buat cegah
     flyout submenu sidebar sempat kelihatan sekilas pas refresh dengan
     sidebar ciutkan -- class ini ditaruh di <html> paling awal (lihat
     script pertama di atas), sebelum sidebar/submenu sempat ke-parse sama
     sekali, jadi berlaku dari cat pertama. Dilepas lagi oleh
     cycloneInitSidebarCollapse() di bawah begitu status submenu per-role
     sudah beres diproses. */
  html.cyclone-sidebar-collapsing .side-subnav{display:none!important;}

  *{margin:0;padding:0;box-sizing:border-box;}
  html,body{height:100%;}
  body{
    background:var(--bg);color:var(--text);font-family:var(--body);
    -webkit-font-smoothing:antialiased;
    background-image:
      radial-gradient(ellipse 70% 45% at 15% -10%, rgba(217,146,11,.08), transparent 60%),
      radial-gradient(ellipse 50% 35% at 100% 10%, rgba(242,185,75,.045), transparent 60%);
    background-attachment:fixed;
  }
  ::selection{background:var(--gold);color:var(--bg-deep);}

  /* Transisi warna saat ganti tema sengaja dimatikan (perubahan tema jadi instan,
     konsisten dengan landing page) */

  body::before{
    content:"";position:fixed;inset:0;z-index:0;pointer-events:none;opacity:.4;
    background-image:
      linear-gradient(rgba(217,146,11,.03) 1px, transparent 1px),
      linear-gradient(90deg, rgba(217,146,11,.03) 1px, transparent 1px);
    background-size:42px 42px;
    mask-image:radial-gradient(ellipse 70% 60% at 20% 0%, #000 0%, transparent 75%);
  }

  .eyebrow{font-family:var(--mono);font-size:11px;letter-spacing:.18em;color:var(--gold-bright);text-transform:uppercase;display:flex;align-items:center;gap:9px;}
  .hud-panel{position:relative;background:linear-gradient(180deg, rgba(255,255,255,.02), transparent), var(--panel);border:1px solid var(--border-soft);border-radius:12px;box-shadow:0 1px 0 rgba(255,255,255,.02) inset, 0 10px 30px rgba(0,0,0,.25);}
  .hud-panel::before{content:"";position:absolute;top:0;left:14px;right:14px;height:1px;background:linear-gradient(90deg, transparent, var(--border-strong), transparent);}

  .shell{display:flex;min-height:100vh;position:relative;z-index:1;}
  .sidebar{width:var(--sidebar-w);flex-shrink:0;background:var(--surface);backdrop-filter:blur(12px);border-right:1px solid var(--border-soft);display:flex;flex-direction:column;position:sticky;top:0;height:100vh;transition:transform .25s ease;z-index:100010;}
  .side-brand{height:82px;padding:0 22px;border-bottom:1px solid var(--border-soft);display:flex;align-items:center;gap:13px;box-sizing:border-box;background:var(--surface);flex-shrink:0;position:relative;}
  .side-brand img{width:46px;height:46px;border-radius:50%;object-fit:cover;border:1px solid var(--border-strong);box-shadow:0 0 0 3px rgba(217,146,11,.08);flex-shrink:0;}
  .side-brand .logo{font-family:var(--display);font-weight:700;font-size:15px;line-height:1.2;letter-spacing:.015em;text-transform:uppercase;flex:1;min-width:0;}
  .side-brand .logo span{color:var(--gold-bright);}
  .side-unit{padding:16px 22px;border-bottom:1px solid var(--border-soft);}
  .side-unit .eyebrow{margin-bottom:6px;}
  .side-unit .name{font-family:var(--display);font-weight:700;font-size:16px;line-height:1.3;letter-spacing:.01em;}
  .side-nav{padding:14px 12px;flex:1;display:flex;flex-direction:column;gap:2px;overflow-y:auto;overflow-x:hidden;}
  .side-nav-label{font-family:var(--mono);font-size:10px;letter-spacing:.14em;color:var(--text-dim);text-transform:uppercase;padding:10px 10px 6px;}
  .side-link{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:9px;color:var(--text-muted);font-size:13.5px;font-weight:500;cursor:pointer;border:1px solid transparent;text-decoration:none;font-family:var(--body);box-sizing:border-box;}
  .side-link:hover{background:var(--hover-tint);color:var(--text);}
  .side-link.active{background:var(--gold-dim);color:var(--gold-bright);border-color:var(--border);font-weight:600;}
  .side-link .dot{width:6px;height:6px;border-radius:50%;background:currentColor;opacity:.6;flex-shrink:0;}

  .side-dropdown{display:flex;flex-direction:column;}
  .side-dropdown-toggle{width:100%;background:none;border:1px solid transparent;text-align:left;}
  .side-link-label{flex:1;}
  .side-dropdown-arrow{width:13px;height:13px;flex-shrink:0;stroke:currentColor;fill:none;stroke-width:2.3;opacity:.65;transition:transform .2s ease;}
  .side-dropdown.open .side-dropdown-toggle{color:var(--text);}
  .side-dropdown.open .side-dropdown-arrow{transform:rotate(180deg);}
  .side-dropdown-menu{max-height:0;overflow:hidden;transition:max-height .22s ease;display:flex;flex-direction:column;gap:2px;}
  .side-dropdown.open .side-dropdown-menu{max-height:420px;margin-top:2px;}
  .side-sublink{padding-left:32px;}

  .side-foot{padding:14px 22px 20px;border-top:1px solid var(--border-soft);}
  .side-user{display:flex;align-items:center;gap:10px;margin-bottom:12px;}
  .side-avatar{width:34px;height:34px;border-radius:50%;background:var(--gold-dim);color:var(--gold-bright);display:flex;align-items:center;justify-content:center;font-family:var(--mono);font-weight:700;font-size:13px;flex-shrink:0;border:1px solid var(--border);}
  .side-user .n{font-size:13px;font-weight:600;line-height:1.3;color:var(--text);}
  .side-user .j{font-size:11.5px;color:var(--text-muted);}
  form.logout button{width:100%;font-family:var(--mono);font-size:11.5px;border:1px solid var(--border);background:transparent;padding:9px 12px;border-radius:8px;cursor:pointer;color:var(--text-muted);letter-spacing:.04em;text-transform:uppercase;display:flex;align-items:center;gap:10px;text-align:left;box-sizing:border-box;}
  form.logout button:hover{border-color:var(--red);color:var(--red);}
  .side-icon{width:18px;height:18px;flex-shrink:0;display:flex;align-items:center;justify-content:center;opacity:.85;}
  .side-icon svg{width:18px;height:18px;stroke:currentColor;fill:none;}
  .side-link .side-text{flex:1;}
  .sidebar.collapsed form.logout button{justify-content:center;padding:9px;gap:0;}

  .main{flex:1;min-width:0;}
  .topbar{background:var(--surface);backdrop-filter:blur(12px);border-bottom:1px solid var(--border-soft);height:82px;padding:0 32px;box-sizing:border-box;display:flex;justify-content:space-between;align-items:center;position:sticky;top:0;z-index:30;gap:16px;}
  .menu-btn{display:none;align-items:center;justify-content:center;width:42px;height:42px;flex-shrink:0;box-sizing:border-box;font-size:18px;line-height:1;background:transparent;border:1px solid var(--border);border-radius:8px;cursor:pointer;color:var(--text);position:relative;z-index:41;touch-action:manipulation;-webkit-tap-highlight-color:rgba(212,175,55,.25);transition:transform .2s ease;}
  .menu-btn:hover{border-color:var(--gold);color:var(--gold-bright);transform:translateY(-2px);}
  .menu-btn:active{transform:translateY(0);}
  .topbar-title{font-family:var(--display);font-weight:700;font-size:20px;letter-spacing:.01em;}
  .topbar-sub{font-size:12.5px;color:var(--text-muted);margin-top:3px;}

  .badge{display:inline-flex;align-items:center;gap:6px;font-family:var(--mono);font-size:10.5px;letter-spacing:.06em;background:var(--gold-dim);color:var(--gold-bright);padding:7px 14px;border-radius:8px;text-transform:uppercase;border:1px solid var(--border);box-sizing:border-box;line-height:1.2;}
  .badge.green{background:var(--gold-dim);color:var(--gold-bright);border-color:var(--border);}
  /* Username tampil apa adanya sesuai database (bukan kode/singkatan satuan
     yang memang sengaja kapital semua), jadi text-transform-nya di-reset. */
  .badge.badge-plain{text-transform:none;letter-spacing:normal;}
  .badge.amber{background:var(--amber-dim);color:var(--amber);border-color:rgba(224,168,58,.3);}
  .badge.red{background:var(--red-dim);color:var(--red);border-color:rgba(198,40,40,.3);}

  .topbar-actions{display:flex;align-items:center;gap:12px;flex-shrink:0;}
  .btn-icon-toggle{width:42px;height:42px;border-radius:8px;flex-shrink:0;box-sizing:border-box;display:flex;align-items:center;justify-content:center;border:1px solid var(--border);background:transparent;cursor:pointer;color:var(--text-muted);transition:border-color .2s ease,color .2s ease,transform .2s ease;}
  .btn-icon-toggle:hover{border-color:var(--gold);color:var(--gold-bright);transform:translateY(-2px);}
  .btn-icon-toggle svg{width:17px;height:17px;stroke:currentColor;fill:none;stroke-width:1.8;}
  .btn-icon-toggle .icon-sun circle{fill:var(--gold-dim);transition:fill .2s ease;}
  .btn-icon-toggle .icon-moon path{fill:var(--gold-dim);transition:fill .2s ease;}
  .btn-icon-toggle:hover .icon-sun circle{fill:var(--gold);}
  .btn-icon-toggle:hover .icon-moon path{fill:var(--gold);}
  .btn-icon-toggle .icon-sun{display:none;}
  :root[data-theme="light"] .btn-icon-toggle .icon-sun{display:block;}
  :root[data-theme="light"] .btn-icon-toggle .icon-moon{display:none;}

  .profile-menu{position:relative;}
  .profile-menu-btn{width:42px;height:42px;border-radius:8px;flex-shrink:0;box-sizing:border-box;display:flex;align-items:center;justify-content:center;position:relative;overflow:hidden;border:1px solid var(--border);background:var(--gold-dim);cursor:pointer;color:var(--gold-bright);font-family:var(--mono);font-weight:700;font-size:13px;transition:border-color .2s ease,color .2s ease,transform .2s ease,background-color .2s ease;}
  .profile-menu-btn:hover{border-color:var(--gold);transform:translateY(-2px);}
  .profile-menu-btn.open{border-color:var(--gold);}
  .profile-dropdown{position:absolute;top:calc(100% + 10px);right:0;width:252px;background:var(--panel);border:1px solid var(--border-soft);border-radius:12px;box-shadow:0 1px 0 rgba(255,255,255,.02) inset, 0 14px 34px rgba(0,0,0,.35);padding:8px;z-index:50;box-sizing:border-box;opacity:0;visibility:hidden;transform:translateY(-6px);pointer-events:none;transition:opacity .18s ease,transform .18s ease,visibility .18s ease;}
  @media(max-width:340px){#profileDropdown.profile-dropdown{position:fixed;left:12px;right:12px;top:90px;width:auto;}}
  .profile-dropdown.open{opacity:1;visibility:visible;transform:translateY(0);pointer-events:auto;}
  .profile-dropdown-head{display:flex;align-items:center;gap:10px;padding:8px 8px 12px;border-bottom:1px solid var(--border-soft);margin-bottom:6px;}
  .profile-dropdown-avatar{width:38px;height:38px;border-radius:50%;background:var(--gold-dim);color:var(--gold-bright);display:flex;align-items:center;justify-content:center;font-family:var(--mono);font-weight:700;font-size:13px;flex-shrink:0;border:1px solid var(--border);position:relative;overflow:hidden;}
  .profile-photo{position:absolute;inset:0;width:100%;height:100%;object-fit:cover;display:none;}
  .profile-photo.visible{display:block;}
  .profile-initial.hidden{display:none;}
  .profile-dropdown-name{font-size:13.5px;font-weight:600;color:var(--text);line-height:1.3;}
  .profile-dropdown-role{font-size:11px;color:var(--text-muted);margin-top:2px;font-family:var(--mono);letter-spacing:.02em;}
  .profile-dropdown-item{display:flex;align-items:center;gap:9px;width:100%;padding:9px 10px;border-radius:8px;background:transparent;border:none;color:var(--text-muted);font-family:var(--body);font-size:13px;cursor:pointer;text-align:left;text-decoration:none;box-sizing:border-box;}
  .profile-dropdown-item:hover{background:var(--hover-tint);color:var(--text);}
  .profile-dropdown-item svg{width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:1.8;flex-shrink:0;}
  .profile-dropdown-item.danger{color:var(--red);}
  .profile-dropdown-item.danger:hover{background:var(--red-dim);color:var(--red);}
  .profile-dropdown-item[disabled]{opacity:.5;cursor:not-allowed;pointer-events:none;}
  .profile-dropdown-divider{height:1px;background:var(--border-soft);margin:6px 2px;}
  .profile-dropdown form{margin:0;}
  .profile-dropdown-back{display:flex;align-items:center;gap:8px;width:100%;padding:9px 10px;margin-bottom:4px;border-radius:8px;background:transparent;border:none;color:var(--text-muted);font-family:var(--body);font-size:12.5px;font-weight:600;cursor:pointer;text-align:left;}
  .profile-dropdown-back:hover{background:var(--hover-tint);color:var(--text);}
  .profile-dropdown-back svg{width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:1.8;flex-shrink:0;}
  .profile-dropdown-head-lg{display:flex;flex-direction:column;align-items:center;text-align:center;gap:4px;padding:8px 8px 16px;border-bottom:1px solid var(--border-soft);margin-bottom:8px;}
  .profile-dropdown-avatar-lg{width:72px;height:72px;border-radius:50%;background:var(--gold-dim);color:var(--gold-bright);display:flex;align-items:center;justify-content:center;font-family:var(--mono);font-weight:700;font-size:24px;border:1px solid var(--border);position:relative;overflow:hidden;margin-bottom:8px;}

  .profile-modal-overlay{position:fixed;inset:0;z-index:100;padding:24px;box-sizing:border-box;background:rgba(2,4,6,.68);backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;opacity:0;visibility:hidden;pointer-events:none;transition:opacity .2s ease,visibility .2s ease;}
  :root[data-theme="light"] .profile-modal-overlay{background:rgba(40,32,14,.42);}
  .profile-modal-overlay.open{opacity:1;visibility:visible;pointer-events:auto;}
  .profile-modal-card{width:460px;max-width:100%;max-height:88vh;overflow-y:auto;position:relative;box-sizing:border-box;background:var(--panel);border:1px solid var(--border-soft);border-radius:20px;box-shadow:0 1px 0 rgba(255,255,255,.02) inset, 0 32px 80px rgba(0,0,0,.5);padding:28px 32px 28px;transform:translateY(14px) scale(.97);transition:transform .2s ease;}
  .profile-modal-overlay.open .profile-modal-card{transform:translateY(0) scale(1);}
  /* Scrollbar modal profil (Pengaturan Akun / Tentang Notifikasi / Bantuan): track transparan
     + diberi jarak atas-bawah sebesar radius kartu, supaya sudut kanan atas & bawah tetap
     melengkung (bukan terpotong track scrollbar bawaan browser yang kotak). */
  .profile-modal-card::-webkit-scrollbar{width:12px;}
  .profile-modal-card::-webkit-scrollbar-track{background:transparent;margin:20px 0;}
  .profile-modal-card::-webkit-scrollbar-thumb{background:var(--border);border-radius:10px;border:3px solid transparent;background-clip:padding-box;}
  .profile-modal-card::-webkit-scrollbar-thumb:hover{background:var(--gold);background-clip:padding-box;}
  @supports not selector(::-webkit-scrollbar){.profile-modal-card{scrollbar-width:thin;scrollbar-color:var(--border) transparent;}}
  .profile-modal-close{position:absolute;top:20px;right:16px;width:36px;height:36px;border-radius:9px;flex-shrink:0;display:flex;align-items:center;justify-content:center;box-sizing:border-box;border:1px solid var(--border);background:transparent;color:var(--text-muted);cursor:pointer;transition:border-color .2s ease,color .2s ease,transform .2s ease;}
  .profile-modal-close:hover{border-color:var(--red);color:var(--red);transform:rotate(90deg);}
  .profile-modal-close svg{width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2;}
  .profile-modal-title{font-size:18px;font-weight:700;color:var(--text);padding:0 4px 16px;border-bottom:1px solid var(--border-soft);margin-bottom:16px;}
  .profile-help-text{font-size:14px;line-height:1.7;color:var(--text-muted);padding:0 4px;margin:0;}

  .help-intro{font-size:12.5px;color:var(--text-muted);line-height:1.65;margin:0 2px 18px;}
  .help-topics{display:flex;flex-direction:column;gap:2px;}
  .help-topic{display:flex;gap:12px;padding:11px 8px;border-radius:10px;transition:background .15s ease;}
  .help-topic:hover{background:var(--hover-tint);}
  .help-topic-icon{width:34px;height:34px;border-radius:9px;background:var(--gold-dim);color:var(--gold-bright);display:flex;align-items:center;justify-content:center;flex-shrink:0;}
  .help-topic-icon svg{width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:1.8;}
  .help-topic-body{min-width:0;padding-top:1px;}
  .help-topic-title{font-size:13px;font-weight:700;color:var(--text);margin-bottom:3px;}
  .help-topic-desc{font-size:11.5px;color:var(--text-muted);line-height:1.55;}
  .help-footer{display:flex;align-items:flex-start;gap:10px;margin:16px 2px 0;padding-top:16px;border-top:1px solid var(--border-soft);}
  .help-footer-icon{width:26px;height:26px;border-radius:8px;background:var(--gold-dim);color:var(--gold-bright);display:flex;align-items:center;justify-content:center;flex-shrink:0;}
  .help-footer-icon svg{width:13px;height:13px;stroke:currentColor;fill:none;stroke-width:1.8;}
  .help-footer p{font-size:11px;color:var(--text-dim);line-height:1.6;margin:0;padding-top:3px;}
  .help-footer p b{color:var(--text-muted);}
  .profile-modal-card .profile-dropdown-item{padding:12px 14px;font-size:14.5px;gap:11px;}
  .profile-modal-card .profile-dropdown-item svg{width:17px;height:17px;}
  .profile-modal-card .profile-dropdown-head-lg{padding:8px 8px 22px;margin-bottom:14px;gap:5px;}
  .profile-modal-card .profile-dropdown-avatar-lg{width:92px;height:92px;font-size:30px;margin-bottom:10px;}
  .profile-modal-card .profile-dropdown-name{font-size:16.5px;}
  .profile-modal-card .profile-dropdown-role{font-size:12px;}
  .profile-form-notice{background:var(--gold-dim);border:1px solid var(--border);color:var(--text-muted);border-radius:10px;padding:12px 14px;font-size:12.5px;line-height:1.6;margin:2px 2px 16px;}
  .profile-form-notice b{color:var(--gold-bright);}
  .profile-form{display:flex;flex-direction:column;gap:14px;padding:0 2px 4px;}
  .profile-form-field{display:flex;flex-direction:column;gap:6px;margin-bottom:14px;}
  .profile-form-field:last-of-type{margin-bottom:0;}
  .profile-form-field label{font-family:var(--mono);font-size:11px;letter-spacing:.05em;color:var(--text-dim);text-transform:uppercase;}
  .profile-form-field input,.profile-form-field textarea{border:1px solid var(--border);border-radius:10px;padding:12px 14px;font-family:var(--body);font-size:14px;background:var(--bg-deep);color:var(--text);resize:none;}
  .profile-form-field input:focus,.profile-form-field textarea:focus{outline:none;border-color:var(--gold);}
  .profile-form-field input::placeholder,.profile-form-field textarea::placeholder{color:var(--text-dim);}
  .profile-form-error{font-size:11.5px;color:var(--red);display:none;line-height:1.5;}
  /* Validasi wajib-diisi custom (senada sama form login & Buat Permintaan
     Laporan) -- ganti tooltip bawaan browser jadi pesan Bahasa Indonesia +
     border merah, reset otomatis begitu field-nya diisi ulang. */
  .profile-form-field input.field-invalid{border-color:var(--red)!important;box-shadow:0 0 0 3px color-mix(in srgb, var(--red) 15%, transparent);}
  .profile-field-error{display:flex;align-items:center;gap:6px;margin-top:5px;font-size:10.5px;color:var(--red);animation:profileErrorIn .2s ease;}
  .profile-field-error::before{content:"";width:13px;height:13px;flex-shrink:0;border-radius:50%;background:var(--red);-webkit-mask:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23000' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cline x1='12' y1='8' x2='12' y2='13'/%3E%3Ccircle cx='12' cy='16.5' r='.6' fill='%23000' stroke='none'/%3E%3Ccircle cx='12' cy='12' r='9.3'/%3E%3C/svg%3E") center/contain no-repeat;mask:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23000' stroke-width='2.4' stroke-linecap='round' stroke-linejoin='round'%3E%3Cline x1='12' y1='8' x2='12' y2='13'/%3E%3Ccircle cx='12' cy='16.5' r='.6' fill='%23000' stroke='none'/%3E%3Ccircle cx='12' cy='12' r='9.3'/%3E%3C/svg%3E") center/contain no-repeat;}
  @keyframes profileErrorIn{from{opacity:0;transform:translateY(-3px);}to{opacity:1;transform:translateY(0);}}
  .profile-pending-state{text-align:center;padding:26px 12px 10px;}
  .profile-pending-state svg{width:34px;height:34px;stroke:var(--gold-bright);margin:0 auto 12px;display:block;}
  .profile-pending-state h4{margin:0 0 7px;font-family:var(--display);font-size:15px;color:var(--text);}
  .profile-pending-state p{margin:0;font-size:12px;color:var(--text-muted);line-height:1.65;}
  /* Atur Foto Profil: modal geser+zoom sebelum foto beneran diupload,
     crop-nya lingkaran (sama kayak bentuk avatar-nya). */
  .crop-modal{position:fixed;inset:0;z-index:100095;background:rgba(2,4,6,.68);backdrop-filter:blur(4px);-webkit-backdrop-filter:blur(4px);display:flex;align-items:center;justify-content:center;padding:20px;box-sizing:border-box;opacity:0;visibility:hidden;pointer-events:none;transition:opacity .2s ease,visibility .2s ease;}
  :root[data-theme="light"] .crop-modal{background:rgba(40,32,14,.42);}
  .crop-modal.open{opacity:1;visibility:visible;pointer-events:auto;}
  .crop-modal-card{width:min(360px,100%);background:var(--panel);border:1px solid var(--border-soft);border-radius:20px;padding:24px;box-sizing:border-box;box-shadow:0 1px 0 rgba(255,255,255,.02) inset,0 32px 80px rgba(0,0,0,.5);transform:translateY(14px) scale(.97);transition:transform .2s ease;}
  .crop-modal.open .crop-modal-card{transform:translateY(0) scale(1);}
  .crop-modal-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:18px;}
  .crop-modal-head h3{margin:0;font-family:var(--display);font-size:17px;color:var(--text);}
  .crop-modal-close{flex-shrink:0;width:32px;height:32px;border-radius:9px;border:1px solid var(--border);background:transparent;color:var(--text-muted);display:flex;align-items:center;justify-content:center;cursor:pointer;transition:border-color .2s ease,color .2s ease,transform .2s ease;}
  .crop-modal-close:hover{border-color:var(--red);color:var(--red);transform:rotate(90deg);}
  .crop-modal-close svg{width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:2;}
  .crop-stage{position:relative;width:270px;height:270px;max-width:100%;margin:0 auto;border-radius:12px;overflow:hidden;background:#000;cursor:grab;touch-action:none;}
  .crop-stage.is-dragging{cursor:grabbing;}
  .crop-stage img{position:absolute;top:0;left:0;max-width:none;transform-origin:0 0;user-select:none;-webkit-user-drag:none;pointer-events:none;}
  .crop-mask{position:absolute;inset:0;pointer-events:none;border-radius:50%;box-shadow:0 0 0 9999px rgba(2,4,6,.62);}
  .crop-zoom-row{display:flex;align-items:center;gap:10px;margin-top:18px;}
  .crop-zoom-row svg{width:16px;height:16px;stroke:var(--text-dim);flex-shrink:0;}
  .crop-zoom-row input[type="range"]{flex:1;accent-color:var(--gold-bright);cursor:pointer;}
  .crop-modal-actions{display:flex;gap:10px;justify-content:flex-end;margin-top:20px;}
  .crop-modal-hint{margin:10px 0 0;font-size:10.5px;color:var(--text-dim);text-align:center;}
  .profile-field-toggle-wrap{position:relative;}
  .profile-field-toggle-wrap input{padding-right:42px;width:100%;box-sizing:border-box;}
  .field-toggle{position:absolute;top:0;bottom:0;right:2px;margin:auto 0;height:36px;width:36px;padding:0;line-height:0;box-sizing:border-box;display:flex;align-items:center;justify-content:center;background:none;border:none;cursor:pointer;color:var(--text-dim);transition:color .2s ease;}
  .field-toggle:hover{color:var(--gold-bright);}
  .field-toggle svg{width:18px;height:18px;stroke:currentColor;fill:none;stroke-width:1.7;}
  .field-toggle .icon-eye-off{display:none;}
  .field-toggle.is-visible .icon-eye{display:none;}
  .field-toggle.is-visible .icon-eye-off{display:block;}
  .profile-subtabs{display:flex;border-bottom:1px solid var(--border-soft);margin:0 2px 22px;}
  /* min-width:0 -> kedua tombol persis 1/2 lebar container (tanpa ini flex
     item nggak mau nyusut di bawah lebar teks-nya, jadi "Ganti Password"
     lebih lebar dari "Foto Profil" -> garis bawahnya jadi beda panjang). */
  .profile-subtab-btn{position:relative;flex:1;min-width:0;display:flex;align-items:center;justify-content:center;gap:7px;box-sizing:border-box;border:0;background:transparent;color:var(--text-dim);font-family:var(--body);font-size:12.5px;font-weight:600;padding:0 6px 13px;cursor:pointer;transition:color .15s ease;}
  .profile-subtab-btn svg{width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:1.8;flex-shrink:0;opacity:.65;transition:opacity .15s ease;}
  .profile-subtab-btn:hover{color:var(--text);}
  .profile-subtab-btn:hover svg{opacity:1;}
  /* Garis aktif: lebar SAMA di kedua tab (left:8/right:8 + tombol kini
     sama lebar). Reveal-nya fade + geser-naik kecil (opacity + translateY),
     BUKAN transform:scaleX() -- scaleX bikin garis 2px ke-render lewat layer
     terpisah + snap sub-pixel yang beda, jadi kelihatan lebih tipis daripada
     garis yang sudah settle. Kondisi aktif = transform:none -> 2px pixel-crisp
     identik. translateY dianimasikan (GPU) jadi transisinya mulus. */
  .profile-subtab-btn::after{content:"";position:absolute;left:8px;right:8px;bottom:-1px;height:2px;border-radius:2px 2px 0 0;background:var(--gold-bright);opacity:0;transform:translateY(4px);transition:opacity .2s ease,transform .26s cubic-bezier(.34,1.15,.64,1);}
  .profile-subtab-btn.active{color:var(--gold-bright);}
  .profile-subtab-btn.active svg{opacity:1;}
  .profile-subtab-btn.active::after{opacity:1;transform:none;}
  .profile-subtab-panel{display:none;}
  .profile-subtab-panel.active{display:block;animation:profileTabFade .2s ease;}
  @keyframes profileTabFade{from{opacity:0;transform:translateY(3px);}to{opacity:1;transform:translateY(0);}}
  .profile-photo-actions{display:flex;gap:10px;margin-top:8px;}
  .profile-photo-actions form{flex:1;display:flex;}
  .profile-form button[type="submit"]{justify-content:center;}
  .profile-btn{flex:1;display:flex;align-items:center;justify-content:center;gap:7px;box-sizing:border-box;border-radius:10px;padding:10px 12px;font-family:var(--body);font-size:13px;font-weight:600;cursor:pointer;transition:background .15s ease,border-color .15s ease,color .15s ease;}
  .profile-btn svg{width:15px;height:15px;stroke:currentColor;fill:none;stroke-width:1.8;flex-shrink:0;}
  .profile-btn-primary{border:1px solid var(--gold);background:var(--gold-dim);color:var(--gold-bright);}
  .profile-btn-primary:hover{background:var(--gold);color:var(--on-gold);}
  .profile-btn-outline{border:1px solid var(--border);background:transparent;color:var(--text-muted);}
  .profile-btn-outline:hover{border-color:var(--red);color:var(--red);background:var(--red-dim);}
  .profile-btn[disabled]{opacity:.6;cursor:not-allowed;pointer-events:none;}
  .profile-photo-hint{font-size:11px;color:var(--text-dim);text-align:center;margin-top:12px;line-height:1.5;}
  @media (max-width:560px){.profile-modal-card{width:100%;padding:24px 20px 22px;}.profile-modal-close{top:16px;right:12px;}}

  .content{padding:30px 32px 64px;max-width:1180px;position:relative;z-index:1;}
  .side-collapse-btn{position:absolute;right:-1px;top:50%;transform:translateY(-50%);background:var(--panel,var(--surface));border:1px solid var(--border-strong,var(--border-soft));border-radius:8px;width:16px;height:52px;display:flex;align-items:center;justify-content:center;cursor:pointer;color:var(--text-muted);box-shadow:0 2px 8px rgba(0,0,0,.3);z-index:6;transition:right .3s cubic-bezier(.4,0,.2,1);}
  .side-collapse-btn:hover{background:var(--gold-dim);color:var(--gold-bright);border-color:var(--gold,var(--border-strong));}
  .side-collapse-btn svg{width:11px;height:11px;transition:transform .25s ease;}
  .sidebar.collapsed{width:76px;}
  .sidebar.collapsed .side-collapse-btn{right:-16px;}
  .sidebar.collapsed .side-collapse-btn svg{transform:rotate(180deg);}
  .sidebar.collapsed .side-brand{padding:0;justify-content:center;}
  .sidebar.collapsed .side-brand .logo{display:none;}
  .sidebar.collapsed .side-nav-label,.sidebar.collapsed .side-text,.sidebar.collapsed .chevron,.sidebar.collapsed .side-subnav{display:none;}
  .sidebar.collapsed .side-link,.sidebar.collapsed .side-nav-group-title{justify-content:center;padding:10px;gap:0;}
  .sidebar{transition:width .25s cubic-bezier(.4,0,.2,1),transform .28s cubic-bezier(.4,0,.2,1);}
  .tab-panel{display:none;}
  .tab-panel.active{display:block;animation:fadeIn .25s ease;}
  @keyframes fadeIn{from{opacity:0;transform:translateY(6px);}to{opacity:1;transform:translateY(0);}}

  .section-head{margin-bottom:20px;}
  .section-head h2{font-family:var(--display);font-size:22px;font-weight:700;margin-bottom:5px;letter-spacing:.01em;}
  .section-head p{font-size:13px;color:var(--text-muted);}

  .dash-hero{display:flex;justify-content:space-between;align-items:flex-end;flex-wrap:wrap;gap:18px;margin-bottom:24px;padding:24px 26px;position:relative;background:linear-gradient(180deg, rgba(255,255,255,.02), transparent), var(--panel);border:1px solid var(--border-soft);border-radius:12px;box-shadow:0 1px 0 rgba(255,255,255,.02) inset, 0 10px 30px rgba(0,0,0,.25);}
  .dash-hero::before{content:"";position:absolute;top:0;left:14px;right:14px;height:1px;background:linear-gradient(90deg, transparent, var(--border-strong), transparent);}
  {{-- Eyebrow font-weight & ukuran nama (h2) disamakan ke Beranda Pimpinan
       (.pimp-eyebrow/.pimp-hero h1, implementasi terpisah sendiri di
       laporan-pimpinan.blade.php) -- sebelumnya eyebrow gak nyetel
       font-weight sama sekali (jatuh ke normal, beda dari Pimpinan yang
       800) & nama satuan cuma 26px/22px (Pimpinan 30px/25px). Ini file
       SHARED (dipakai Admin & Satuan/laporan-role.blade.php), jadi fix-nya
       otomatis kena ke keduanya sekaligus, gak perlu override terpisah di
       2 tempat. --}}
  .dash-hero-eyebrow{font-family:var(--mono);font-size:11px;font-weight:800;letter-spacing:.14em;text-transform:uppercase;color:var(--gold-bright);margin-bottom:8px;}
  .dash-hero h2{font-family:var(--display);font-size:30px;font-weight:700;margin-bottom:6px;}
  .dash-hero p{font-size:13px;color:var(--text-muted);}
  @media(max-width:700px){.dash-hero{padding:20px;}.dash-hero h2{font-size:25px;}}

  .stat-grid{display:grid;grid-template-columns:repeat(4,1fr);gap:14px;margin-bottom:26px;}
  .stat-card{padding:19px;position:relative;background:linear-gradient(180deg, rgba(255,255,255,.02), transparent), var(--panel);border:1px solid var(--border-soft);border-radius:12px;box-shadow:0 1px 0 rgba(255,255,255,.02) inset, 0 10px 30px rgba(0,0,0,.25);}
  .stat-card::before{content:"";position:absolute;top:0;left:14px;right:14px;height:1px;background:linear-gradient(90deg, transparent, var(--border-strong), transparent);}
  .stat-card .lbl{font-family:var(--mono);font-size:10.5px;color:var(--text-dim);text-transform:uppercase;letter-spacing:.06em;margin-bottom:9px;}
  .stat-card .val{font-family:var(--display);font-size:28px;font-weight:700;color:var(--gold-bright);}
  .stat-card .sub{font-size:11.5px;color:var(--text-dim);margin-top:5px;}
  @media(max-width:980px){.stat-grid{grid-template-columns:repeat(2,1fr);}}

  .panel{padding:24px;margin-bottom:20px;position:relative;background:linear-gradient(180deg, rgba(255,255,255,.02), transparent), var(--panel);border:1px solid var(--border-soft);border-radius:12px;box-shadow:0 1px 0 rgba(255,255,255,.02) inset, 0 10px 30px rgba(0,0,0,.25);}
  .panel::before{content:"";position:absolute;top:0;left:14px;right:14px;height:1px;background:linear-gradient(90deg, transparent, var(--border-strong), transparent);}
  .panel-head{display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;gap:12px;flex-wrap:wrap;}
  .panel-head h3{font-family:var(--display);font-size:17px;font-weight:700;letter-spacing:.01em;}
  .panel-head h2{font-family:var(--display);font-size:22px;font-weight:700;letter-spacing:.01em;}
  .panel-head p{font-size:12px;color:var(--text-muted);margin-top:2px;}

  .tbl-wrap{overflow-x:auto;}
  table.dtbl{width:100%;border-collapse:collapse;font-size:13px;}
  table.dtbl th{text-align:left;font-family:var(--mono);font-size:10.5px;letter-spacing:.06em;text-transform:uppercase;color:var(--text-dim);padding:11px 12px;border-bottom:1px solid var(--border-soft);white-space:nowrap;}
  table.dtbl td{padding:13px 12px;border-bottom:1px solid var(--border-soft);vertical-align:middle;color:var(--text);}
  table.dtbl tr:last-child td{border-bottom:none;}
  table.dtbl .btn-row{flex-wrap:nowrap;}
  table.dtbl .btn-row .btn{white-space:nowrap;}
  .tbl-wrap.tbl-scroll{overflow-y:auto;}
  .tbl-wrap.tbl-scroll thead th{position:sticky;top:0;z-index:1;background:var(--panel);}
  .tbl-wrap.tbl-scroll::-webkit-scrollbar{width:8px;}
  .tbl-wrap.tbl-scroll::-webkit-scrollbar-track{background:transparent;}
  .tbl-wrap.tbl-scroll::-webkit-scrollbar-thumb{background:var(--border);border-radius:8px;}
  .tbl-wrap.tbl-scroll::-webkit-scrollbar-thumb:hover{background:var(--gold);}
  table.dtbl tr:hover td{background:var(--hover-tint);}

  /* Pengguna Aktif (#tblSesiAktif): 6 kolom — lebar dikunci (table-layout:fixed)
     supaya tabel TIDAK ikut goyang/reflow tiap "Terakhir Aktif" berubah teks
     (mis. "3 menit yang lalu" -> "58 detik yang lalu", panjang teks beda).
     Tanpa ini, browser hitung ulang lebar kolom tiap kali konten berubah. */
  #tblSesiAktif{table-layout:fixed;}
  #tblSesiAktif th:nth-child(1),#tblSesiAktif td:nth-child(1){width:18%;}  /* Pengguna      */
  #tblSesiAktif th:nth-child(2),#tblSesiAktif td:nth-child(2){width:12%;}  /* IP Address    */
  #tblSesiAktif th:nth-child(3),#tblSesiAktif td:nth-child(3){width:22%;}  /* Perangkat     */
  #tblSesiAktif th:nth-child(4),#tblSesiAktif td:nth-child(4){width:22%;}  /* Titik Lokasi  */
  #tblSesiAktif th:nth-child(5),#tblSesiAktif td:nth-child(5){width:14%;}  /* Terakhir Aktif*/
  #tblSesiAktif th:nth-child(6),#tblSesiAktif td:nth-child(6){width:12%;}  /* Aksi          */
  #tblSesiAktif td{overflow:hidden;text-overflow:ellipsis;}
  #tblSesiAktif th:last-child,#tblSesiAktif td:last-child{text-align:center;}
  /* Kolom Titik Lokasi: link Google Maps — hint muncul saat hover */
  #tblSesiAktif a.geo-maps-link{display:flex;align-items:flex-start;gap:5px;text-decoration:none;color:inherit;border-radius:6px;padding:3px 4px;margin:-3px -4px;transition:background .15s;}
  #tblSesiAktif a.geo-maps-link:hover{background:var(--hover-tint);}
  #tblSesiAktif a.geo-maps-link:hover .geo-maps-hint{opacity:1!important;}

  .status-dot{display:inline-flex;align-items:center;gap:7px;font-weight:600;font-size:12.5px;}
  .status-dot::before{content:"";width:8px;height:8px;border-radius:50%;background:currentColor;box-shadow:0 0 8px 1px currentColor;animation:statusDotBlink 1.6s ease-in-out infinite;}
  @keyframes statusDotBlink{0%,100%{opacity:1;}50%{opacity:.35;}}
  .status-dot.ok{color:var(--gold-bright);}
  .status-dot.warn{color:var(--amber);}
  .status-dot.bad{color:var(--red);}

  .gauge-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:14px;}
  .gauge-card{padding:16px;position:relative;background:var(--panel-alt);border:1px solid var(--border-soft);border-radius:10px;}
  .gauge-card-head{display:flex;justify-content:space-between;align-items:flex-start;gap:10px;margin-bottom:14px;}
  .gauge-card-name{font-family:var(--display);font-weight:700;font-size:14px;}
  .gauge-card-url{font-family:var(--mono);font-size:10.5px;color:var(--text-dim);margin-top:2px;}
  .meter{margin-bottom:10px;}
  .meter-row{display:flex;justify-content:space-between;font-size:11.5px;color:var(--text-muted);margin-bottom:5px;}
  .meter-row span:last-child{font-family:var(--mono);color:var(--text);font-weight:600;}
  .progress-bar{height:7px;border-radius:5px;background:var(--bg-deep);border:1px solid var(--border-soft);overflow:hidden;}
  .progress-fill{height:100%;border-radius:5px;transition:width .3s ease;}
  .progress-fill.ok{background:var(--gold-bright);}
  .progress-fill.warn{background:var(--amber);}
  .progress-fill.bad{background:var(--red);}
  .meter-foot{display:flex;justify-content:space-between;flex-wrap:wrap;gap:6px;font-size:11px;color:var(--text-dim);margin-top:12px;padding-top:10px;border-top:1px solid var(--border-soft);}
  .meter-foot b{color:var(--text);}

  .period-toggle{display:flex;gap:8px;flex-wrap:wrap;}
  .period-toggle .btn{text-transform:none;}

  .confirm-overlay{position:fixed;inset:0;z-index:100200;background:rgba(2,4,6,.6);backdrop-filter:blur(3px);display:flex;align-items:center;justify-content:center;padding:20px;opacity:0;pointer-events:none;transition:opacity .2s ease;}
  :root[data-theme="light"] .confirm-overlay{background:rgba(60,50,20,.35);}
  .confirm-overlay.open{opacity:1;pointer-events:auto;}
  .confirm-box{width:100%;max-width:360px;background:var(--p-surface,var(--panel-2));border:1px solid var(--p-border,var(--border));border-radius:14px;padding:28px 26px 24px;text-align:center;transform:translateY(10px) scale(.98);transition:transform .2s ease;box-shadow:0 20px 50px -20px rgba(0,0,0,.5);}
  .confirm-overlay.open .confirm-box{transform:translateY(0) scale(1);}
  .confirm-icon{width:52px;height:52px;margin:0 auto 14px;border-radius:50%;background:var(--red-dim);color:var(--red);display:flex;align-items:center;justify-content:center;}
  .confirm-icon svg{width:24px;height:24px;stroke:currentColor;fill:none;stroke-width:1.9;}
  .confirm-box h3{font-family:var(--display);font-size:19px;font-weight:700;margin:0 0 8px;color:var(--p-text,var(--text));}
  .confirm-box p{font-size:13px;color:var(--p-muted,var(--text-muted));line-height:1.6;margin:0;}
  .confirm-actions{display:flex;gap:10px;margin-top:22px;}
  .confirm-actions .btn{flex:1;justify-content:center;}

  .btn{font-family:var(--mono);font-weight:600;font-size:11.5px;letter-spacing:.04em;padding:9px 15px;border-radius:8px;border:1px solid var(--border);background:transparent;color:var(--text);cursor:pointer;display:inline-flex;align-items:center;gap:6px;text-decoration:none;text-transform:uppercase;transition:transform .15s ease, border-color .15s ease, color .15s ease, box-shadow .15s ease, background-color .15s ease;}
  .btn:hover{border-color:var(--gold);color:var(--gold-bright);transform:translateY(-1px);}
  .btn-primary{background:linear-gradient(135deg,var(--gold-solid-bright),var(--gold-solid));color:var(--on-gold);border-color:transparent;box-shadow:0 8px 22px -8px rgba(217,146,11,.5);}
  .btn-primary:hover{color:var(--on-gold);box-shadow:0 10px 26px -6px rgba(217,146,11,.6);}
  .btn-secondary{background:var(--panel);color:var(--text);border-color:var(--border);}
  .btn-secondary:hover{border-color:var(--primary,#3b82f6);color:var(--primary,#3b82f6);transform:translateY(-1px);}
  .btn-success{background:linear-gradient(135deg,#22c55e,#16a34a);color:#fff;border-color:transparent;box-shadow:0 8px 22px -8px rgba(22,163,74,.4);}
  .btn-success:hover{color:#fff;box-shadow:0 10px 26px -6px rgba(22,163,74,.55);}
  .btn-warning{background:linear-gradient(135deg,#f59e0b,#d97706);color:#fff;border-color:transparent;box-shadow:0 8px 22px -8px rgba(217,119,6,.4);}
  .btn-warning:hover{color:#fff;box-shadow:0 10px 26px -6px rgba(217,119,6,.55);}
  .btn-ghost-red{color:var(--red);border-color:rgba(198,40,40,.3);}
  .btn-ghost-red:hover{border-color:var(--red);color:var(--red);}
  /* Kembaran .btn-ghost-red tapi hijau -- dipakai tombol "Ya, Setujui" di
     konfirmasi supaya bentuknya sama persis dgn "Ya, Tolak", beda warna doang. */
  .btn-ghost-green{color:var(--success);border-color:color-mix(in srgb,var(--success) 32%,transparent);}
  .btn-ghost-green:hover{border-color:var(--success);color:var(--success);}
  .btn-sm{padding:7px 12px;font-size:10.5px;}
  .btn-row{display:flex;gap:8px;flex-wrap:wrap;}

  .form-grid{display:grid;grid-template-columns:1fr 1fr;gap:16px;}
  .form-field{display:flex;flex-direction:column;gap:6px;}
  .form-field.full{grid-column:1/-1;}
  .form-field label{font-family:var(--mono);font-size:10.5px;letter-spacing:.06em;color:var(--text-dim);text-transform:uppercase;}
  .form-field input,.form-field select,.form-field textarea{border:1px solid var(--border);border-radius:10px;padding:11px 13px;font-family:var(--body);font-size:13.5px;background:var(--bg-deep);color:var(--text);}
  .form-field select{cursor:pointer;}
  .form-field select option{background:var(--panel-2);color:var(--text);padding:10px 14px;margin:2px 0;}
  .form-field input:focus,.form-field select:focus,.form-field textarea:focus{outline:none;border-color:var(--gold);}
  .form-field input::placeholder,.form-field textarea::placeholder{color:var(--text-dim);text-transform:none;}
  /* Validasi wajib-diisi custom (senada sama form Ganti Password/Foto Profil
     & form login) -- ganti tooltip bawaan browser jadi pesan Bahasa
     Indonesia + border merah, pakai ulang .profile-field-error yang sama. */
  .form-field input.field-invalid,.form-field select.field-invalid{border-color:var(--red)!important;box-shadow:0 0 0 3px color-mix(in srgb, var(--red) 15%, transparent);}
  .form-field small{font-size:11px;line-height:1.5;color:var(--text-dim);}
  .form-hint{font-size:11px;color:var(--text-dim);}
  @media(max-width:640px){.form-grid{grid-template-columns:1fr;}}

  /* Handle resize bawaan browser (garis-garis diagonal di pojok kanan
     bawah textarea) dimatikan total di SELURUH dashboard -- tinggi
     textarea sudah diatur lewat "rows"/CSS masing-masing, jadi tanda ini
     cuma "sampah visual" yang bikin pojok kartu keliatan kurang rapi.
     Diletakkan di sini (dash-styles, dimuat di semua dashboard) sebagai
     jaring pengaman generik untuk textarea yang belum punya aturan
     resize eksplisit; textarea dengan class spesifik (.form-field,
     .deadline-field, dll) sudah diubah langsung ke resize:none juga di
     file masing-masing supaya tidak kalah spesifisitas CSS. */
  textarea{resize:none;}

  .notice{background:var(--gold-dim);border:1px solid var(--border);color:var(--text);border-radius:10px;padding:14px 16px;font-size:12.5px;line-height:1.65;margin-bottom:22px;}
  .notice b{color:var(--gold-bright);}
  .org-list{list-style:none;font-size:13px;}
  .org-list li{padding:10px 0;border-bottom:1px solid var(--border-soft);display:flex;justify-content:space-between;align-items:center;gap:10px;}
  .org-list li:last-child{border-bottom:none;}
  .org-list .lvl1{padding-left:0;font-weight:700;font-family:var(--display);font-size:15px;color:var(--text);}
  .org-list .lvl2{padding-left:18px;color:var(--text-muted);}
  .org-list .lvl3{padding-left:36px;color:var(--text-dim);font-size:12.5px;}

  @media(max-width:900px){
    .sidebar{position:fixed;left:0;top:0;transform:translateX(-100%);box-shadow:0 0 40px rgba(0,0,0,.4);pointer-events:none;}
    .sidebar.open{transform:translateX(0);pointer-events:auto;}
    .menu-btn{display:inline-flex;position:relative;z-index:100011;}
    .stat-grid{grid-template-columns:1fr 1fr;}
    .content{padding:22px 16px 60px;}
    .topbar{padding:0 16px;}
  }

  /* Scrim gelap di belakang sidebar mobile -- dibuat/ditoggle otomatis lewat
     initSidebarBackdrop() di partials/pengumuman-banner.blade.php (sinkron
     lewat MutationObserver ke class "open" sidebar, jadi tetap ikut nutup
     dari mana pun sidebar itu ditoggle: hamburger, tap di luar, atau klik
     link menu). Sengaja HANYA tampil di breakpoint sidebar off-canvas
     (≤900px) -- di layar besar sidebar statis, tidak butuh scrim. z-index
     di bawah .sidebar (100010) & .menu-btn (100011) supaya keduanya tetap
     bisa ditekan buat menutup selagi scrim aktif. */
  .sidebar-backdrop{display:none;}
  @media(max-width:900px){
    .sidebar-backdrop{
      display:block;position:fixed;inset:0;z-index:100009;
      background:rgba(2,4,6,.6);
      opacity:0;visibility:hidden;pointer-events:none;
      transition:opacity .25s ease,visibility .25s ease;
    }
    :root[data-theme="light"] .sidebar-backdrop{background:rgba(40,32,14,.4);}
    .sidebar-backdrop.open{opacity:1;visibility:visible;pointer-events:auto;}
  }

  /* ===== Jaring pengaman responsif tambahan untuk HP kecil (≤480px) --
     MURNI nambahin override, nggak mengubah/menghapus rule manapun di
     atas. Beberapa grid 2-kolom (KPI/statistik/monitor/report/detail dsb)
     di masing-masing dashboard sudah collapse ke 2 kolom di breakpoint
     tablet-nya sendiri, tapi di layar HP yang sangat sempit (≤480px) 2
     kolom itu masih bisa kepepet -- di sini dipaksa 1 kolom penuh biar
     nyaman dibaca & disentuh, apa pun urutan CSS-nya (makanya pakai
     !important, supaya jadi jaring pengaman terakhir yang selalu menang
     di lebar ini, tanpa perlu ubah rule asli tiap file). Class yang
     ditarget di sini murni struktur layout (grid), BUKAN elemen
     fungsional -- jadi tidak ada interaksi/fitur yang berubah. ===== */
  @media(max-width:480px){
    .stat-grid,.kpi-grid,.report-grid,.monitor-grid,.pimp-kpis,.satlak-grid,
    .detail-grid,.chart-box-grid,.dash-two-col,.perm-grid{
      grid-template-columns:1fr!important;
    }
    .topbar{padding:0 12px;gap:10px;}
    .topbar-title{font-size:17px;}
    .side-brand{padding:0 14px;}
    .content{padding:18px 12px 56px;}
    .badge{font-size:9.5px;padding:6px 10px;}
    .dash-hero{padding:16px;}
    .profile-modal-card{padding:20px 16px 18px;}
  }

  /* z-index harus di atas SEMUA overlay modal (.user-modal-overlay 10030,
     .confirm-overlay, .styled-select-menu 100060, overlay lain s/d 100500) --
     sejak Tambah/Ubah Satuan submit-nya AJAX & modalnya tetap kebuka, toast
     sukses harus tetap kelihatan di depan modal, bukan ketutup di belakangnya. */

  /* Dipakai bareng oleh semua partial polling realtime (log-aktivitas-realtime,
     laporan-role-realtime-sync, danpus-kendala-kasansi-realtime, dst) buat
     baris tabel yang disisipkan/diperbarui live -- fade+slide halus buat
     baris BARU, kedip gold sebentar buat baris yang cuma BERUBAH. Senada
     sama animasi .tab-panel.active (fadeIn) yang sudah ada di atas. */
  @keyframes cycloneRowIn{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:translateY(0)}}
  @keyframes cycloneRowUpdate{0%{background:var(--gold-dim)}100%{background:transparent}}
  @keyframes cycloneRowOut{from{opacity:1;transform:translateX(0)}to{opacity:0;transform:translateX(-14px)}}
  .cyclone-row-in{animation:cycloneRowIn .35s ease}
  .cyclone-row-updated{animation:cycloneRowUpdate 1.2s ease}
  .cyclone-row-out{animation:cycloneRowOut .26s ease forwards;pointer-events:none}
  /* Popup (toast) seragam bergaya kartu notifikasi -- dipakai SEMUA jenis
     (sukses/gagal/info/peringatan/notifikasi baru). Tampilan sama, yang beda
     cuma warna aksen + ikon + label per jenis (var --nt-c / --nt-bg). */
  .cyclone-ntoast-stack{position:fixed;z-index:200001;top:calc(env(safe-area-inset-top,0px) + 20px);left:50%;transform:translateX(-50%);width:min(400px,calc(100vw - 24px));display:flex;flex-direction:column;gap:10px;pointer-events:none;}
  @media (max-width:700px){.cyclone-ntoast-stack{top:calc(env(safe-area-inset-top,0px) + 92px);}}
  .cyclone-ntoast{--nt-c:var(--gold-bright,#ff9800);--nt-bg:var(--gold-dim,rgba(255,152,0,.14));--nt-bd:var(--border-strong,rgba(212,175,55,.42));position:relative;overflow:hidden;pointer-events:auto;display:flex;align-items:flex-start;gap:12px;padding:13px 42px 17px 14px;box-sizing:border-box;border-radius:14px;background:var(--panel,#1b2721);border:1px solid var(--nt-bd);box-shadow:0 18px 44px rgba(0,0,0,.45);color:var(--text,#f4f1e6);font-family:var(--body,inherit);opacity:0;transform:translateY(-14px) scale(.97);animation:cycloneNToastIn .38s cubic-bezier(.2,.9,.25,1.15) forwards;-webkit-tap-highlight-color:transparent;}
  .cyclone-ntoast.is-success{--nt-c:var(--success-bright,#3fc27d);--nt-bg:var(--success-dim,rgba(63,194,125,.14));--nt-bd:rgba(63,194,125,.42);}
  .cyclone-ntoast.is-error{--nt-c:var(--red,#e5484d);--nt-bg:var(--red-dim,rgba(198,40,40,.16));--nt-bd:rgba(198,40,40,.42);}
  .cyclone-ntoast.is-info{--nt-c:var(--amber,#d99a1e);--nt-bg:var(--amber-dim,rgba(183,121,0,.16));--nt-bd:rgba(183,121,0,.42);}
  .cyclone-ntoast.is-warning{--nt-c:#f0b429;--nt-bg:rgba(240,180,41,.15);--nt-bd:rgba(240,180,41,.45);}
  .cyclone-ntoast.is-clickable{cursor:pointer;}
  .cyclone-ntoast.is-clickable:active{transform:scale(.985);}
  .cyclone-ntoast.is-leaving{animation:cycloneNToastOut .28s ease forwards;}
  .cyclone-ntoast-icon{flex:0 0 auto;width:34px;height:34px;border-radius:50%;background:var(--nt-bg);color:var(--nt-c);display:flex;align-items:center;justify-content:center;}
  .cyclone-ntoast-icon svg{width:17px;height:17px;stroke:currentColor;fill:none;stroke-width:2;}
  .cyclone-ntoast-body{display:flex;flex-direction:column;gap:3px;min-width:0;}
  .cyclone-ntoast-label{font-family:var(--mono,monospace);font-size:10px;font-weight:700;letter-spacing:.09em;text-transform:uppercase;color:var(--nt-c);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
  .cyclone-ntoast-text{font-size:13.5px;font-weight:600;line-height:1.4;overflow-wrap:anywhere;display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden;}
  .cyclone-ntoast-time{font-size:11px;color:var(--text-muted,#9fb3a5);}
  .cyclone-ntoast-close{position:absolute;top:8px;right:8px;width:28px;height:28px;border:0;border-radius:8px;background:transparent;color:var(--text-muted,#9fb3a5);cursor:pointer;display:flex;align-items:center;justify-content:center;padding:0;}
  .cyclone-ntoast-close:hover{background:var(--nt-bg);color:var(--nt-c);}
  .cyclone-ntoast-close svg{width:14px;height:14px;stroke:currentColor;fill:none;stroke-width:2;pointer-events:none;}
  .cyclone-ntoast-bar{position:absolute;left:0;bottom:0;height:3px;width:100%;background:var(--nt-c);transform-origin:left;animation:cycloneNToastBar var(--nt-ms,3500ms) linear forwards;}
  .cyclone-ntoast:hover .cyclone-ntoast-bar,.cyclone-ntoast:active .cyclone-ntoast-bar{animation-play-state:paused;}
  html[data-theme="light"] .cyclone-ntoast.is-notif .cyclone-ntoast-label{color:#a85a00;}
  html[data-theme="light"] .cyclone-ntoast{box-shadow:0 14px 34px rgba(60,40,0,.22);}
  @keyframes cycloneNToastIn{to{opacity:1;transform:translateY(0) scale(1);}}
  @keyframes cycloneNToastOut{from{opacity:1;transform:translateY(0) scale(1);}to{opacity:0;transform:translateY(-10px) scale(.96);}}
  @keyframes cycloneNToastBar{from{transform:scaleX(1);}to{transform:scaleX(0);}}
  @media (prefers-reduced-motion:reduce){.cyclone-ntoast,.cyclone-ntoast.is-leaving{animation-duration:.01s;}}

  /* ===== state kosong (tabel/list tanpa data) -- 1 sistem dipakai di semua
     dashboard (Admin, Pimpinan, role Satlak/dst), biar nggak ada lagi teks
     polos "Belum ada..." doang tanpa ikon/hierarki. ===== */
  .empty-state{padding:32px 16px;text-align:center;border:2px dotted var(--p-border,var(--border));border-radius:12px;background:var(--p-surface-2,var(--panel-alt));}
  .empty-state svg{margin:0 auto 12px;display:block;}
  .empty-state-title{font-size:13px;font-weight:700;color:var(--p-text,var(--text));}
  .empty-state-sub{font-size:11.5px;color:var(--p-muted,var(--text-muted));margin-top:4px;}
  td>.empty-state{padding:22px 12px;}

  /* ===== Tombol file custom "Pilih File" -- ganti widget bawaan browser
     (yang teksnya ikut bahasa browser/OS, mis. "Choose File") dengan tombol
     buatan sendiri supaya teksnya SELALU "Pilih File" di semua role: admin
     (Upload Backup, Gambar Latar Beranda) dan satlak/satuan direktorat
     (Lampiran Update Progres). Lihat script cycloneEnhanceFileInputs di
     bawah -- input asli disembunyikan visual tapi tetap berfungsi. ===== */
  .cyclone-file-wrap{display:inline-flex;align-items:center;gap:10px;flex-wrap:wrap;max-width:100%;}
  .cyclone-file-wrap input[type="file"]{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0;}
  .cyclone-file-trigger{display:inline-flex;align-items:center;gap:7px;font-family:var(--mono);font-weight:700;font-size:11px;letter-spacing:.03em;text-transform:uppercase;padding:9px 15px;border-radius:8px;border:1px solid var(--border);background:var(--panel-alt);color:var(--text);cursor:pointer;transition:border-color .15s ease,background-color .15s ease,color .15s ease;flex-shrink:0;}
  .cyclone-file-trigger svg{width:14px;height:14px;stroke:currentColor;flex-shrink:0;}
  .cyclone-file-trigger:hover{border-color:var(--gold-bright);background:var(--panel);}
  .cyclone-file-trigger:active{transform:scale(.97);}
  .cyclone-file-name{font-family:var(--body);font-size:11.5px;color:var(--text-muted);word-break:break-all;}

  /* ─── KCARD: Card-based Kendala Kasansi (pengirim & penerima) ─────────── */
  .kcard-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));align-items:start;gap:14px;padding:4px 0 8px;}
  /* Kartu kendala kasansi (kirim & terima) -- ikut tema global (dark/light)
     lewat variabel --panel/--border-soft/--text dsb, sama kayak pola kartu
     Surat (surat-file-card di surat-card-styles.blade.php). */
  .kcard{position:relative;background:var(--panel);border:1px solid var(--border-soft);border-radius:14px;padding:14px 16px;display:flex;flex-direction:column;gap:8px;transition:border-color .2s ease,box-shadow .2s ease,transform .15s ease;box-shadow:0 10px 30px rgba(0,0,0,.15);}
  .kcard:hover{border-color:var(--gold-bright);box-shadow:0 4px 20px rgba(0,0,0,.18);transform:translateY(-2px);}

  /* Header */
  .kcard-header{display:flex;align-items:center;justify-content:space-between;gap:8px;flex-wrap:wrap;}
  .kcard-meta{display:flex;align-items:center;gap:6px;flex-wrap:wrap;}

  /* Body */
  .kcard-body{display:flex;flex-direction:column;gap:4px;}
  .kcard-body-row{display:flex;align-items:center;gap:10px;}
  .kcard-icon{flex-shrink:0;width:36px;height:36px;border-radius:10px;background:rgba(255,152,0,.13);color:var(--gold-bright);display:flex;align-items:center;justify-content:center;}
  .kcard-icon svg{width:18px;height:18px;}
  .kcard-sender{font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--text-dim);}
  .kcard-perihal{font-size:15px;font-weight:800;color:var(--text);line-height:1.35;}
  .kcard-kategori{font-size:11px;color:var(--text-muted);font-style:italic;}

  /* Info status laporan kendala (sisi pengirim / Kasansi) */
  .kcard-info{background:var(--panel-alt);border:1px solid var(--border-soft);border-radius:9px;padding:9px 11px;display:flex;flex-direction:column;gap:5px;}
  .kcard-info-label{font-size:9.5px;font-weight:700;text-transform:uppercase;letter-spacing:.07em;color:var(--text-dim);margin-bottom:2px;}
  .kcard-info-status{font-size:10.5px;font-weight:700;}
  .kcard-info-status.done{color:var(--success-bright);}
  .kcard-info-status.waiting{color:var(--text-dim);font-style:italic;}

  /* Confirm info (arsip pimpinan) */
  .kcard-confirm-info{display:flex;align-items:flex-start;gap:7px;font-size:11px;color:var(--text-muted);background:var(--panel-alt);border:1px solid var(--border-soft);border-radius:9px;padding:8px 11px;line-height:1.4;}
  .kcard-confirm-info svg{width:13px;height:13px;flex-shrink:0;margin-top:1px;stroke:var(--success-bright);}
  .kcard-confirm-info strong{color:var(--text);font-weight:700;}

  /* Footer */
  .kcard-footer{display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;margin-top:0;padding-top:8px;border-top:1px solid var(--border-soft);}
  .kcard-footer:not(:has(.kcard-date)){justify-content:flex-end;}
  .kcard-date{display:inline-flex;align-items:center;gap:5px;font-size:11px;color:var(--text-dim);white-space:nowrap;}
  .kcard-date svg{width:12px;height:12px;flex-shrink:0;opacity:.7;}
  .kcard-actions{display:flex;align-items:center;gap:7px;flex-wrap:wrap;}

  /* Buttons */
  .kcard-btn{display:inline-flex;align-items:center;gap:5px;border-radius:8px;padding:7px 11px;font-size:11px;font-weight:700;cursor:pointer;white-space:nowrap;border:1px solid var(--border);background:var(--panel-alt);color:var(--text);transition:border-color .15s ease,background .15s ease,transform .12s ease;}
  .kcard-btn svg{width:13px;height:13px;flex-shrink:0;}
  .kcard-btn:hover{transform:translateY(-1px);}
  .kcard-btn:active{transform:translateY(0) scale(.97);}
  .kcard-btn-detail:hover{border-color:var(--gold-bright);background:var(--panel);color:var(--gold-bright);}
  .kcard-btn-approve{border-color:var(--success);color:var(--success);}
  .kcard-btn-approve:hover{background:var(--success-dim);}
  .kcard-btn-reject{border-color:var(--red);color:var(--red);}
  .kcard-btn-reject:hover{background:var(--red-dim,rgba(181,52,47,.1));}
  .kcard-btn-archive{border-color:var(--success);color:var(--success);}
  .kcard-btn-archive:hover{background:var(--success-dim);}

  /* Empty state */
  .kcard-empty{grid-column:1/-1;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;padding:48px 20px;text-align:center;color:var(--text-dim);}
  .kcard-empty-title{font-size:14px;font-weight:700;color:var(--text-muted);}
  .kcard-empty-sub{font-size:12px;color:var(--text-dim);line-height:1.5;max-width:320px;}

  /* status-dot khusus kcard */
  .kcard .status-dot{font-size:11.5px;}

  /* Responsive: 1 kolom di layar sempit */
  @media(max-width:640px){
    .kcard-grid{grid-template-columns:1fr;}
    .kcard-footer{flex-direction:column;align-items:flex-start;}
    .kcard-actions{width:100%;}
    .kcard-btn{flex:1;justify-content:center;}
  }

  /* ===== Mode kartu untuk tabel data (table.dtbl) di layar HP (≤640px) =====
     Tabel data (Daftar Pengguna, Data Satuan, Riwayat Aktivitas, dst) kalau
     dipaksa tetap tabel di layar sempit jadi kepotong/overflow ke samping.
     Di breakpoint ini <thead> disembunyikan dan tiap <tr> disulap jadi
     kartu ringkas berdiri (tiap <td> ditumpuk vertikal dengan label kolom
     otomatis lewat ::before). Ini PURE CSS, cuma nyala di bawah breakpoint
     ini -- markup tabel & tampilan desktop/tablet (>640px) TIDAK disentuh
     sama sekali, tetap tabel seperti biasa. Label per kolom di-hardcode
     lewat nth-child menyesuaikan urutan <thead> masing-masing tabel, jadi
     tidak perlu ubah satu pun baris di Blade partial / JS row-builder. */
  @media(max-width:640px){
    /* dulu box tabel dibatasi tinggi + scroll internal (data-row-limit,
       kelas tbl-scroll, termasuk yang di-set inline lewat style="max-height"
       atau lewat JS terapkanRowLimitWrap()) -- di mode kartu ini dimatikan
       supaya list-nya ngikut scroll halaman biasa, bukan nge-scroll dalam
       kotak kecil yang malah bikin canggung dipegang di HP. */
    .tbl-wrap{overflow-x:hidden;}
    .tbl-wrap.tbl-scroll{overflow-y:visible!important;max-height:none!important;}

    table.dtbl thead{display:none;}
    table.dtbl,table.dtbl tbody{display:block;width:100%;table-layout:auto;}
    table.dtbl tr{display:block;background:var(--panel);border:1px solid var(--border-soft);border-radius:12px;padding:4px 14px;margin-bottom:12px;}
    table.dtbl tr:last-child{margin-bottom:0;}
    table.dtbl td{display:flex;align-items:flex-start;justify-content:space-between;gap:14px;padding:11px 0;border-bottom:1px solid var(--border-soft);text-align:right;font-size:13px;width:auto!important;overflow:visible;text-overflow:clip;}
    table.dtbl tr:last-child td:last-child{border-bottom:none;}
    table.dtbl td::before{content:attr(data-label);flex-shrink:0;text-align:left;font-family:var(--mono);font-size:10.5px;letter-spacing:.06em;text-transform:uppercase;color:var(--text-dim);padding-top:1px;}

    /* baris kosong ("Belum ada data...", colspan penuh) tampil polos tanpa label */
    table.dtbl td[colspan]{display:block;text-align:center;padding:8px 0;}
    table.dtbl td[colspan]::before{content:none;}

    /* kolom Aksi berisi tombol (btn-row) -- ditumpuk penuh ke bawah label,
       bukan disempitkan sejajar ke kanan seperti kolom teks biasa */
    #tblPengguna td:nth-child(5),
    #tblSatuan td:nth-child(5),
    #tblRiwayatBackup td:nth-child(5),
    #tblResetPassword td:nth-child(4),
    #tblSesiAktif td:nth-child(6){flex-direction:column;align-items:stretch;text-align:left;}
    #tblPengguna td:nth-child(5)::before,
    #tblSatuan td:nth-child(5)::before,
    #tblRiwayatBackup td:nth-child(5)::before,
    #tblResetPassword td:nth-child(4)::before,
    #tblSesiAktif td:nth-child(6)::before{margin-bottom:8px;}
    table.dtbl .btn-row{justify-content:flex-end;}
    table.dtbl .btn-row .table-action-btn{flex:1;text-align:center;}

    /* kolom "Perangkat/Browser" (Pengguna Aktif) isinya beberapa baris teks
       -- ditumpuk ke bawah label juga biar tidak sempit ke kanan */
    #tblSesiAktif td:nth-child(3),
    #tblSesiAktif td:nth-child(4){flex-direction:column;align-items:flex-start;text-align:left;}
    #tblSesiAktif td:nth-child(3)::before,
    #tblSesiAktif td:nth-child(4)::before{margin-bottom:6px;}

    /* Label tiap kolom, urut sesuai <thead> tabel masing-masing */
    #tblPengguna td:nth-child(1)::before{content:"Nama";}
    #tblPengguna td:nth-child(2)::before{content:"Username";}
    #tblPengguna td:nth-child(3)::before{content:"Email";}
    #tblPengguna td:nth-child(4)::before{content:"Satuan";}
    #tblPengguna td:nth-child(5)::before{content:"Aksi";}

    #tblSatuan td:nth-child(1)::before{content:"Kode";}
    #tblSatuan td:nth-child(2)::before{content:"Nama";}
    #tblSatuan td:nth-child(3)::before{content:"Kategori";}
    #tblSatuan td:nth-child(4)::before{content:"Jumlah Pengguna";}
    #tblSatuan td:nth-child(5)::before{content:"Aksi";}

    #tblLogAktivitas td:nth-child(1)::before,#tblDlAktivitas td:nth-child(1)::before{content:"Waktu";}
    #tblLogAktivitas td:nth-child(2)::before,#tblDlAktivitas td:nth-child(2)::before{content:"Pengguna";}
    #tblLogAktivitas td:nth-child(3)::before,#tblDlAktivitas td:nth-child(3)::before{content:"Aksi";}
    #tblLogAktivitas td:nth-child(4)::before,#tblDlAktivitas td:nth-child(4)::before{content:"Deskripsi";}
    #tblLogAktivitas td:nth-child(5)::before,#tblDlAktivitas td:nth-child(5)::before{content:"IP";}
    /* Isi Deskripsi (Riwayat Aktivitas & Data Aktivitas) di mode kartu HP: rata kiri-kanan (justify), bukan cuma
       rata kanan. Baris terakhir rata kiri (standar justify); teks 1 baris tetap menempel kanan
       karena lebar itemnya menyusut mengikuti isi. Label "DESKRIPSI" tidak terpengaruh. */
    #tblLogAktivitas td:nth-child(4),#tblDlAktivitas td:nth-child(4){text-align:justify;text-align-last:left;text-justify:inter-word;}

    #tblRiwayatBackup td:nth-child(1)::before{content:"Nama File";}
    #tblRiwayatBackup td:nth-child(2)::before{content:"Ukuran";}
    #tblRiwayatBackup td:nth-child(3)::before{content:"Tanggal";}
    #tblRiwayatBackup td:nth-child(4)::before{content:"Jam";}
    #tblRiwayatBackup td:nth-child(5)::before{content:"Aksi";}

    #tblDlPengguna td:nth-child(1)::before{content:"No";}
    #tblDlPengguna td:nth-child(2)::before{content:"Nama";}
    #tblDlPengguna td:nth-child(3)::before{content:"Username";}
    #tblDlPengguna td:nth-child(4)::before{content:"Email";}
    #tblDlPengguna td:nth-child(5)::before{content:"Satuan";}
    #tblDlPengguna td:nth-child(6)::before{content:"Dibuat";}

    #tblResetPassword td:nth-child(1)::before{content:"Pengaju";}
    #tblResetPassword td:nth-child(2)::before{content:"Catatan";}
    #tblResetPassword td:nth-child(3)::before{content:"Tanggal";}
    #tblResetPassword td:nth-child(4)::before{content:"Aksi";}

    #tblRekapSatuan td:nth-child(1)::before{content:"Satuan";}
    #tblRekapSatuan td:nth-child(2)::before{content:"Total Pelaporan";}
    #tblRekapSatuan td:nth-child(3)::before{content:"Disetujui";}
    #tblRekapSatuan td:nth-child(4)::before{content:"Ditolak";}
    #tblRekapSatuan td:nth-child(5)::before{content:"Terlambat";}
    #tblRekapSatuan td:nth-child(6)::before{content:"Dibatalkan";}

    #tblSesiAktif td:nth-child(1)::before{content:"Pengguna";}
    #tblSesiAktif td:nth-child(2)::before{content:"IP Address";}
    #tblSesiAktif td:nth-child(4)::before{content:"Titik Lokasi";}
    #tblSesiAktif td:nth-child(5)::before{content:"Terakhir Aktif";}
    #tblSesiAktif td:nth-child(6)::before{content:"Aksi";}

    /* ===== Pengguna Aktif (mobile): tiap kartu dirapikan ===== */
    /* kartu: bingkai jelas, isi tidak mepet */
    #tblSesiAktif tr{padding:0 16px;border:1px solid var(--border-strong,var(--border));overflow:hidden;}
    /* tiap field = 1 blok: label kecil di atas, isi di bawah rata kiri, dipisah garis tegas */
    #tblSesiAktif td{flex-direction:column;align-items:flex-start;justify-content:flex-start;text-align:left;gap:6px;padding:14px 0;border-bottom:1px solid var(--border-strong,var(--border));}
    #tblSesiAktif td:last-child{border-bottom:none;padding-bottom:16px;}
    #tblSesiAktif td::before{margin:0;padding:0;line-height:1.2;}
    #tblSesiAktif td:nth-child(3)::before{content:"Perangkat / Browser";}
    #tblSesiAktif td:nth-child(3){max-width:none!important;}
    /* nama + badge "Sesi Anda" satu baris, badge tidak patah jadi 2 baris */
    #tblSesiAktif .sa-user{display:flex;flex-wrap:wrap;align-items:center;gap:6px 8px;font-weight:600;font-size:14px;color:var(--text);}
    #tblSesiAktif .sa-user .badge{white-space:nowrap;padding:4px 10px;}
    /* teks isi: ukuran & jarak baris seragam */
    #tblSesiAktif td{font-size:14px;line-height:1.4;}
    #tblSesiAktif td > span{line-height:1.4;}
    /* hint hover "Lihat di Google Maps" tidak relevan di layar sentuh & bikin celah kosong */
    #tblSesiAktif .geo-maps-hint{display:none!important;}
    #tblSesiAktif a.geo-maps-link{margin:0;padding:0;}
    /* tombol aksi selebar kartu */
    #tblSesiAktif td:nth-child(6) form{display:block!important;width:100%;}
    #tblSesiAktif td:nth-child(6) .btn{width:100%;justify-content:center;text-align:center;padding:11px 14px;}

    /* ===== Cadangan Data (mobile) ===== */
    /* 2 tombol aksi (Buat Cadangan / Unggah File Cadangan): grid 2 kolom SAMA lebar, sebaris, rata kiri-kanan
       sejajar judul kartu (padding baris dihapus karena panel sudah punya padding), tinggi 38px, font/berat/radius/bayangan SAMA di kedua tombol (teks 10px, padding 12px) supaya tidak mepet. */
    .main .content section[data-tab-panel="backup"] .backup-action-row{padding:4px 0 0!important;margin:0!important;}
    .main .content section[data-tab-panel="backup"] .backup-action-row .backup-create-form,
    .main .content section[data-tab-panel="backup"] .backup-action-row .backup-create-form .backup-create-actions{width:100%!important;max-width:100%!important;margin:0!important;padding:0!important;box-sizing:border-box!important;}
    .main .content section[data-tab-panel="backup"] .backup-action-row .backup-create-form .backup-create-actions{display:grid!important;grid-template-columns:minmax(0,1fr) minmax(0,1fr)!important;gap:10px!important;align-items:center!important;justify-content:stretch!important;}
    .main .content section[data-tab-panel="backup"] .backup-action-row .backup-create-actions>.btn{display:inline-flex!important;align-items:center!important;justify-content:center!important;width:100%!important;min-width:0!important;max-width:100%!important;height:38px!important;min-height:38px!important;margin:0!important;padding:0 12px!important;box-sizing:border-box!important;text-align:center!important;white-space:nowrap!important;overflow:hidden!important;text-overflow:ellipsis!important;font-size:10px!important;font-weight:700!important;letter-spacing:.02em!important;line-height:1!important;border-radius:10px!important;box-shadow:none!important;}
    /* Riwayat Backup: kartu per file. Selector diperkuat (pakai id + !important) karena
       admin-ui-consistency memaksa lebar kolom 20%, rata tengah, & table-layout:fixed untuk desktop. */
    .main .content [data-tab-panel="backup"] #tblRiwayatBackup{width:100%!important;table-layout:auto!important;}
    .main .content [data-tab-panel="backup"] #tblRiwayatBackup tr{padding:0 16px!important;border-color:var(--border-strong,var(--border))!important;}
    .main .content [data-tab-panel="backup"] #tblRiwayatBackup td{display:flex!important;flex-direction:column!important;align-items:flex-start!important;justify-content:flex-start!important;text-align:left!important;gap:6px;width:100%!important;max-width:none!important;box-sizing:border-box;padding:14px 0!important;border-bottom:1px solid var(--border-strong,var(--border))!important;}
    .main .content [data-tab-panel="backup"] #tblRiwayatBackup td:last-child{border-bottom:none!important;padding-bottom:16px!important;}
    .main .content [data-tab-panel="backup"] #tblRiwayatBackup td::before{margin:0;padding:0;line-height:1.2;}
    .main .content [data-tab-panel="backup"] #tblRiwayatBackup td:nth-child(1){word-break:break-all;font-weight:600;line-height:1.4;}
    .main .content [data-tab-panel="backup"] #tblRiwayatBackup td:nth-child(5) .btn-row{display:flex!important;width:100%;gap:10px;justify-content:stretch!important;}
    .main .content [data-tab-panel="backup"] #tblRiwayatBackup td:nth-child(5) .btn-row .btn,
    .main .content [data-tab-panel="backup"] #tblRiwayatBackup td:nth-child(5) .btn-row .table-action-btn{flex:1 1 0;height:42px;display:inline-flex;align-items:center;justify-content:center;text-align:center;}
    /* keadaan kosong ("Belum ada backup dibuat"): penuh selebar kartu, di tengah, tanpa label kolom */
    .main .content [data-tab-panel="backup"] #tblRiwayatBackup td[colspan]{display:block!important;text-align:center!important;padding:16px 0!important;border-bottom:none!important;}
    .main .content [data-tab-panel="backup"] #tblRiwayatBackup td[colspan]::before{content:none!important;display:none!important;}
    .main .content [data-tab-panel="backup"] #tblRiwayatBackup td[colspan] .empty-state{display:block;width:100%;box-sizing:border-box;margin:0;padding:24px 14px;}
    .main .content [data-tab-panel="backup"] #tblRiwayatBackup td[colspan] .empty-state-title{white-space:normal;word-break:normal;}

    /* ===== Mode Maintenance (mobile) ===== */
    /* header: ikon & teks sejajar rapi, padding pas */
    .main .content [data-tab-panel="mode-maintenance"] .rdl-head-panel{padding:18px 16px;}
    .main .content [data-tab-panel="mode-maintenance"] .rdl-head-content{align-items:flex-start;gap:14px;}
    .main .content [data-tab-panel="mode-maintenance"] .rdl-head-icon{width:44px;height:44px;}
    .main .content [data-tab-panel="mode-maintenance"] .rdl-head-content h2{font-size:20px;line-height:1.25;margin:0 0 6px;}
    .main .content [data-tab-panel="mode-maintenance"] .rdl-head-content p{font-size:13px;line-height:1.55;margin:0;}
    /* judul panel + badge status: ditumpuk rata kiri */
    .main .content [data-tab-panel="mode-maintenance"] .panel-head{flex-direction:column;align-items:flex-start;gap:10px;}
    /* form sebelumnya dobel padding (panel + form) sehingga baris saklar bergeser & meluber -> padding form dinolkan */
    .main .content [data-tab-panel="mode-maintenance"] .mm-panel-body{padding:0!important;gap:16px;}
    .main .content [data-tab-panel="mode-maintenance"] .mm-switch-row{padding:14px;gap:14px;align-items:center;}
    .main .content [data-tab-panel="mode-maintenance"] .mm-switch-row > div:first-child{flex:1 1 auto;min-width:0;}
    .main .content [data-tab-panel="mode-maintenance"] .mm-switch-row-label{font-size:14px;}
    .main .content [data-tab-panel="mode-maintenance"] .mm-switch-row-sub{font-size:12px;line-height:1.5;overflow-wrap:break-word;word-break:normal;}
    .main .content [data-tab-panel="mode-maintenance"] .mm-switch-row-label{overflow-wrap:break-word;line-height:1.3;}
    .main .content [data-tab-panel="mode-maintenance"] .mm-switch-row > div:first-child{overflow:hidden;padding-right:4px;}
    .main .content [data-tab-panel="mode-maintenance"] .mm-switch{align-self:center;margin-left:auto;}
    .main .content [data-tab-panel="mode-maintenance"] .mm-switch{flex:0 0 44px;}
    .main .content [data-tab-panel="mode-maintenance"] .mm-field label{font-size:12px;margin-bottom:6px;}
    .main .content [data-tab-panel="mode-maintenance"] .mm-field textarea{font-size:14px;min-height:110px;padding:10px 12px;}
    .main .content [data-tab-panel="mode-maintenance"] .mm-field-hint{font-size:11.5px;line-height:1.5;}
    .main .content [data-tab-panel="mode-maintenance"] .mm-panel-body > div:last-child .btn{width:100%;height:44px;display:inline-flex;align-items:center;justify-content:center;}
  }
</style>
<script>
  function cycloneEnhanceFileInputs(root){
    (root||document).querySelectorAll('input[type="file"]:not([hidden])').forEach(function(input){
      if(input.dataset.cycloneEnhanced==='1')return;
      if(input.dataset.filePickerReady==='1'||input.closest('.landing-file-picker'))return;
      input.dataset.cycloneEnhanced='1';
      // Kalau file ini sudah punya file aktif tersimpan di server (mis. Gambar
      // Latar Beranda/Logo yang sedang dipakai sistem -- ditandai lewat atribut
      // data-has-current="1" di elemen <input>), teks tombol diganti dari
      // "Pilih File" generik jadi lebih spesifik (mis. "Ganti Gambar") lewat
      // data-label-existing, dan keterangan "Tidak ada file yang dipilih"
      // disembunyikan karena sebenarnya SUDAH ada file yang terpakai.
      var hasCurrent=input.dataset.hasCurrent==='1';
      var labelExisting=input.dataset.labelExisting;
      var wrap=document.createElement('div');
      wrap.className='cyclone-file-wrap';
      input.parentNode.insertBefore(wrap,input);
      wrap.appendChild(input);
      var trigger=document.createElement('button');
      trigger.type='button';
      trigger.className='cyclone-file-trigger';
      trigger.innerHTML='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M12 16V4"></path><path d="m7 9 5-5 5 5"></path><path d="M5 14v4a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-4"></path></svg><span>'+((hasCurrent&&labelExisting)?labelExisting:'Pilih File')+'</span>';
      trigger.addEventListener('click',function(){input.click();});
      wrap.appendChild(trigger);
      var nameEl=document.createElement('span');
      nameEl.className='cyclone-file-name';
      nameEl.textContent=hasCurrent?'':'Tidak ada file yang dipilih';
      wrap.appendChild(nameEl);
      input.addEventListener('change',function(){
        if(input.files && input.files.length===1){nameEl.textContent=input.files[0].name;}
        else if(input.files && input.files.length>1){nameEl.textContent=input.files.length+' file dipilih';}
        else{nameEl.textContent=hasCurrent?'':'Tidak ada file yang dipilih';}
      });
    });
  }
  window.cycloneEnhanceFileInputs=cycloneEnhanceFileInputs;
  if(document.readyState==='loading'){document.addEventListener('DOMContentLoaded',function(){cycloneEnhanceFileInputs();});}else{cycloneEnhanceFileInputs();}
</script>
<script>
  var CYCLONE_TOAST_ICONS = {
    success: '<path d="M20 6L9 17l-5-5"></path>',
    error: '<circle cx="12" cy="12" r="9.3"></circle><path d="M15 9l-6 6M9 9l6 6"></path>',
    info: '<circle cx="12" cy="12" r="9.3"></circle><line x1="12" y1="11" x2="12" y2="16.5"></line><circle cx="12" cy="7.8" r=".6" fill="currentColor" stroke="none"></circle>',
    warning: '<path d="M10.3 3.9L1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><circle cx="12" cy="16.8" r=".6" fill="currentColor" stroke="none"></circle>',
    notif: '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"></path><path d="M13.73 21a2 2 0 0 1-3.46 0"></path>'
  };
  var CYCLONE_TOAST_LABELS = { success:'Berhasil', error:'Gagal', info:'Info', warning:'Perhatian', notif:'Notifikasi baru' };
  var CYCLONE_TOAST_MAKS = 4;

  function cycloneToastStack(){
    var stack = document.getElementById('cycloneNToastStack');
    if(!stack){
      stack = document.createElement('div');
      stack.id = 'cycloneNToastStack';
      stack.className = 'cyclone-ntoast-stack';
      stack.setAttribute('role','status');
      stack.setAttribute('aria-live','polite');
      document.body.appendChild(stack);
    }
    return stack;
  }
  function cycloneCloseToast(el){
    if(!el || el.dataset.leaving) return;
    el.dataset.leaving = '1';
    el.classList.add('is-leaving');
    setTimeout(function(){ if(el.parentNode) el.parentNode.removeChild(el); }, 300);
  }
  // opts (opsional): {label, ms, onClick, time}
  function cycloneShowToast(type, message, opts){
    opts = opts || {};
    if(type === 'danger') type = 'error';
    if(!CYCLONE_TOAST_ICONS[type]) type = 'info';
    var stack = cycloneToastStack();
    var aktif = Array.prototype.slice.call(stack.querySelectorAll('.cyclone-ntoast:not([data-leaving])'));
    while(aktif.length >= CYCLONE_TOAST_MAKS) cycloneCloseToast(aktif.pop());

    var el = document.createElement('div');
    el.className = 'cyclone-ntoast is-' + type + (opts.onClick ? ' is-clickable' : '');
    el.style.setProperty('--nt-ms', (opts.ms || 3500) + 'ms');
    el.innerHTML =
      '<span class="cyclone-ntoast-icon"><svg viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + CYCLONE_TOAST_ICONS[type] + '</svg></span>' +
      '<span class="cyclone-ntoast-body"><span class="cyclone-ntoast-label"></span><span class="cyclone-ntoast-text"></span>' + (opts.time ? '<span class="cyclone-ntoast-time"></span>' : '') + '</span>' +
      '<button type="button" class="cyclone-ntoast-close" aria-label="Tutup"><svg viewBox="0 0 24 24" stroke-linecap="round" stroke-linejoin="round"><path d="M6 6l12 12M18 6L6 18"></path></svg></button>' +
      '<span class="cyclone-ntoast-bar"></span>';
    el.querySelector('.cyclone-ntoast-label').textContent = opts.label || CYCLONE_TOAST_LABELS[type];
    el.querySelector('.cyclone-ntoast-text').textContent = message;
    if(opts.time) el.querySelector('.cyclone-ntoast-time').textContent = opts.time;
    el.querySelector('.cyclone-ntoast-close').addEventListener('click', function(e){ e.stopPropagation(); cycloneCloseToast(el); });
    if(opts.onClick) el.addEventListener('click', function(){ cycloneCloseToast(el); opts.onClick(); });
    el.querySelector('.cyclone-ntoast-bar').addEventListener('animationend', function(){ cycloneCloseToast(el); });
    stack.insertBefore(el, stack.firstChild); // terbaru di paling atas
    return el;
  }
  window.cycloneCloseToast = cycloneCloseToast;
  window.cycloneToastStack = cycloneToastStack;
  window.cycloneShowToast = cycloneShowToast;

  // Deteksi sesi habis (419) pada semua request fetch() di dashboard, termasuk
  // polling realtime dan modal (upload backup, tolak laporan, dll). Tanpa ini,
  // request yang gagal karena token/sesi kadaluarsa akan diam-diam gagal tanpa
  // keterangan ke user.
  (function cycloneInit419Guard(){
    if (window.__cycloneSessionExpiredHandled) return;
    var originalFetch = window.fetch;
    if (typeof originalFetch !== 'function') return;
    var warned = false;
    function hasUnsavedFormInput(){
      var fields = document.querySelectorAll('form input[type="text"], form input[type="url"], form input[type="email"], form textarea');
      for (var i = 0; i < fields.length; i++) {
        if (fields[i].value && fields[i].value.trim() !== '' && fields[i].defaultValue !== fields[i].value) return true;
      }
      return false;
    }
    function handleExpired(){
      if (warned) return;
      warned = true;
      window.__cycloneSessionExpiredHandled = true;
      var banner = cycloneShowToast('error',
        hasUnsavedFormInput() ? 'Sesi kamu sudah berakhir. Salin dulu perubahan yang belum disimpan, lalu klik untuk muat ulang.' : 'Sesi kamu sudah berakhir. Klik untuk masuk kembali.',
        { label:'Sesi Habis', onClick:function(){ window.location.reload(); } });
      var bar = banner.querySelector('.cyclone-ntoast-bar');
      if(bar) bar.remove(); // sesi habis: tidak hilang sendiri
      // Tidak auto-reload — biar user sempat menyalin isian form yang belum tersimpan.
    }
    window.fetch = function(){
      var args = arguments;
      var method = 'GET';
      try {
        if (args[1] && args[1].method) method = String(args[1].method).toUpperCase();
        else if (args[0] && typeof args[0] === 'object' && args[0].method) method = String(args[0].method).toUpperCase();
      } catch (e) {}
      return originalFetch.apply(this, args).then(function(response){
        // Cuma tanggapi 419 dari aksi simpan/ubah/hapus (POST/PUT/PATCH/DELETE).
        // Polling background (GET) yang kena 419 di-skip diam-diam supaya tidak
        // mengganggu/menghapus isian form yang sedang diketik user.
        if (response && response.status === 419 && method !== 'GET') {
          handleExpired();
        }
        return response;
      });
    };
  })();

  @if(session('login_success'))
    document.addEventListener('DOMContentLoaded', function(){
      cycloneShowToast('success', {!! json_encode('Selamat Datang '.session('login_success')) !!});
    });
  @endif

  function cycloneInitSidebarCollapse(){
    var sidebar = document.getElementById('sidebar');
    var btn = document.getElementById('sideCollapseBtn');
    if(!sidebar || !btn) return;
    // Kill-switch CSS (html.cyclone-sidebar-collapsing) sudah nggak
    // diperlukan lagi begitu titik ini tercapai -- status open/closed tiap
    // submenu per-role udah selesai diproses oleh script masing-masing
    // halaman duluan sebelum DOMContentLoaded ini sempat jalan.
    document.documentElement.classList.remove('cyclone-sidebar-collapsing');
    var KEY = 'cyclone-sidebar-collapsed';
    var pendingApply = 0;
    function apply(collapsed){
      if (collapsed) {
        document.querySelectorAll('.side-nav-group.open').forEach(function(g){ g.classList.remove('open'); });
      }
      sidebar.classList.toggle('collapsed', collapsed);
      if (!collapsed && typeof window.cycloneRestoreGroupState === 'function') {
        window.cycloneRestoreGroupState();
      }
      pendingApply++;
      var myApply = pendingApply;
      setTimeout(function(){
        if(myApply !== pendingApply) return;
        var content = document.querySelector('.content');
        if(content) content.style.maxWidth = collapsed ? '1360px' : '';
        var pimpPage = document.querySelector('.pimp-page');
        if(pimpPage) pimpPage.style.maxWidth = collapsed ? '1680px' : '';
        (window.cycloneCharts || []).forEach(function(chart){
          try{ chart.resize(); }catch(e){}
        });
        if (typeof window.cycloneRepositionSubnavFlyouts === 'function') {
          window.cycloneRepositionSubnavFlyouts();
        }
      }, 260);
    }
    btn.addEventListener('click', function(){
      var collapsed = !sidebar.classList.contains('collapsed');
      apply(collapsed);
      try{ localStorage.setItem(KEY, collapsed ? '1' : '0'); }catch(e){}
    });
    try{
      if(localStorage.getItem(KEY) === '1') apply(true);
    }catch(e){}
  }
  if(document.readyState === 'loading'){
    document.addEventListener('DOMContentLoaded', cycloneInitSidebarCollapse);
  } else {
    cycloneInitSidebarCollapse();
  }

  // Modal/overlay (.confirm-overlay, .crop-modal, .user-modal-overlay) yang
  // markup-nya kejebak di DALAM .shell/.content -- yang punya sendiri
  // position:relative + z-index, jadi bikin "stacking context" baru --
  // z-index tinggi-nya (misalnya 100095 punya .crop-modal) cuma menang
  // SESAMA isi .shell, nggak akan pernah bisa di atas overlay lain yang
  // memang sudah jadi anak langsung <body> (misalnya #profileModalOverlay,
  // z-index cuma 100, tapi menang karena .shell sendiri di root cuma
  // "bernilai" z-index:1). Ini murni soal urutan tumpukan CSS, bukan besar
  // kecilnya angka z-index. Perbaikannya: pindahin SEMUA overlay begini ke
  // jadi anak langsung <body>, biar z-index-nya beneran dibanding di level
  // teratas -- bukan cuma di dalam .shell doang.
  function cycloneBebaskanOverlayDariShell() {
    document.querySelectorAll('.confirm-overlay, .crop-modal, .user-modal-overlay').forEach(function (el) {
      if (el.parentElement && el.parentElement !== document.body) {
        document.body.appendChild(el);
      }
    });
  }
  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', cycloneBebaskanOverlayDariShell);
  } else {
    cycloneBebaskanOverlayDariShell();
  }
</script>