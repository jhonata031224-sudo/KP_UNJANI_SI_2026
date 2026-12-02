{{-- Pengingat surat yang BELUM DIBALAS.
     Surat turun dari Danpus yang sudah dikonfirmasi satuan ini tapi belum dikirim
     balik (kartunya masih di Surat Masuk dengan tombol "Kirim Surat").
     Kotak tampil di bagian atas dashboard dan hilang otomatis setelah balasan dikirim.

     Selama dashboard terbuka, kotak diperbarui lewat polling ke
     route('pengingat-surat.index') tiap N menit, N = pengaturan "Pengingat" di
     profil pengguna (users.pengingat_surat_menit; 0 = tidak diulang). Tiap polling
     yang menemukan surat tertunda juga memunculkan toast pengingat. --}}
@php
    $suratBelumDibalas = ($suratMasuk ?? collect())
        ->filter(fn ($s) => $s->isMenungguBalasanSatuan($satuan->id))
        ->sortBy(fn ($s) => $s->dikonfirmasi_at ?? $s->updated_at)
        ->values();
    $pengingatMenit = (int) ($user->pengingat_surat_menit ?? 10);
@endphp
<style>
.pengingat-surat{margin:0 0 16px;padding:14px 16px;border:1px solid var(--gold-solid,#d9920b);border-left-width:5px;border-radius:12px;background:color-mix(in srgb,var(--gold-solid,#d9920b) 12%,var(--panel,transparent))}
.pengingat-surat-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.pengingat-surat-head strong{font-size:14px}
.pengingat-surat ul{margin:10px 0 0;padding:0;list-style:none;display:grid;gap:6px}
.pengingat-surat li{display:flex;justify-content:space-between;gap:10px;font-size:13px}
.pengingat-surat li span:last-child{white-space:nowrap;color:var(--text-muted)}
.pengingat-surat-more{margin-top:6px;font-size:12px;color:var(--text-muted)}
@media (max-width:640px){.pengingat-surat-head .btn{width:100%;text-align:center}.pengingat-surat li{flex-direction:column;gap:2px}}
</style>
<div id="pengingatSuratWrap"
     data-url="{{ route('pengingat-surat.index') }}"
     data-interval="{{ $pengingatMenit }}"
     data-nama="{{ $satuan->nama }}">
@if($suratBelumDibalas->isNotEmpty())
<div class="pengingat-surat" role="status">
  <div class="pengingat-surat-head">
    <strong>{{ $suratBelumDibalas->count() }} surat menunggu balasan dari {{ $satuan->nama }}</strong>
    <a href="#surat-masuk" class="btn btn-primary btn-sm">Buka Surat Masuk</a>
  </div>
  <ul>
    @foreach($suratBelumDibalas->take(3) as $sb)
      @php $sejak = $sb->dikonfirmasi_at ?? $sb->updated_at; @endphp
      <li><span>{{ \Illuminate\Support\Str::limit($sb->perihalUntuk($satuan->id), 70) }}</span><span>{{ $sejak ? $sejak->diffForHumans() : '' }}</span></li>
    @endforeach
  </ul>
  @if($suratBelumDibalas->count() > 3)<div class="pengingat-surat-more">dan {{ $suratBelumDibalas->count() - 3 }} surat lainnya.</div>@endif
</div>
@endif
</div>
<script>
(function () {
  'use strict';
  var wrap = document.getElementById('pengingatSuratWrap');
  if (!wrap || wrap.dataset.bound) return;
  wrap.dataset.bound = '1';

  var url = wrap.dataset.url;
  var nama = wrap.dataset.nama || '';
  var interval = parseInt(wrap.dataset.interval, 10);
  if (isNaN(interval) || interval < 0) interval = 10;
  var timer = null, lastCheck = Date.now(), busy = false;

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function render(d) {
    if (!d || !d.jumlah) { wrap.innerHTML = ''; return; }
    var html = '<div class="pengingat-surat" role="status"><div class="pengingat-surat-head"><strong>' +
      esc(d.jumlah) + ' surat menunggu balasan dari ' + esc(nama) + '</strong>' +
      '<a href="#surat-masuk" class="btn btn-primary btn-sm">Buka Surat Masuk</a></div><ul>';
    (d.surat || []).forEach(function (s) {
      html += '<li><span>' + esc(s.perihal) + '</span><span>' + esc(s.sejak) + '</span></li>';
    });
    html += '</ul>';
    if (d.lainnya > 0) html += '<div class="pengingat-surat-more">dan ' + esc(d.lainnya) + ' surat lainnya.</div>';
    wrap.innerHTML = html + '</div>';
  }

  function cek(tampilToast) {
    if (busy) return;
    busy = true;
    lastCheck = Date.now();
    fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) {
        if (!d) return;
        render(d);
        if (tampilToast && d.jumlah > 0 && interval > 0 && window.cycloneShowToast) {
          window.cycloneShowToast('info', 'Ada ' + d.jumlah + ' surat yang belum dibalas. Buka Surat Masuk untuk mengirim balasan.', {
            label: 'Pengingat', ms: 8000,
            onClick: function () { location.hash = '#surat-masuk'; }
          });
        }
      })
      .catch(function () {})
      .then(function () { busy = false; });
  }

  function jadwalkan() {
    if (timer) { clearInterval(timer); timer = null; }
    if (interval > 0) {
      timer = setInterval(function () { if (!document.hidden) cek(true); }, interval * 60000);
    }
  }

  // Tab/HP yang sempat di latar bisa menunda timer; begitu dibuka lagi dan
  // sudah lewat satu interval sejak pengecekan terakhir, langsung cek.
  document.addEventListener('visibilitychange', function () {
    if (!document.hidden && interval > 0 && Date.now() - lastCheck >= interval * 60000) cek(true);
  });

  // Dipanggil menu Pengingat di profil setelah pengguna menyimpan interval baru.
  window.cycloneSetPengingatInterval = function (menit) {
    var n = parseInt(menit, 10);
    interval = isNaN(n) || n < 0 ? 10 : n;
    wrap.dataset.interval = String(interval);
    lastCheck = Date.now();
    jadwalkan();
  };

  jadwalkan();
})();
</script>
