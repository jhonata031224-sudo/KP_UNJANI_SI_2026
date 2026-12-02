{{--
    profile-pengingat-view.blade.php
    Menu "Pengingat" di modal profil: pengguna mengatur sendiri seberapa sering
    pengingat surat yang belum dibalas muncul lagi selama dashboard terbuka.
    Disimpan di users.pengingat_surat_menit (0 = tidak diulang) lewat
    route('profil-pengingat.update'); penjadwalnya ada di
    surat-pengingat-balasan.blade.php (window.cycloneSetPengingatInterval).

    WAJIB di-include DI DALAM #profileModalCard (sejajar dengan
    #profileNotifView / #profileHelpView), karena openProfileModal(id) hanya
    menampilkan elemen .profile-dropdown-view di dalam #profileModalOverlay.
--}}
@php
    $pengMenitSekarang = (int) ($user->pengingat_surat_menit ?? 10);
    $pengPilihan = [
        ['v' => 5,   'num' => '5',  'unit' => 'menit'],
        ['v' => 10,  'num' => '10', 'unit' => 'menit'],
        ['v' => 15,  'num' => '15', 'unit' => 'menit'],
        ['v' => 30,  'num' => '30', 'unit' => 'menit'],
        ['v' => 60,  'num' => '1',  'unit' => 'jam'],
        ['v' => 120, 'num' => '2',  'unit' => 'jam'],
    ];
    $pengLabel = fn (int $m) => $m <= 0 ? 'Tidak diulang' : 'Setiap '.($m >= 60 && $m % 60 === 0 ? ($m / 60).' jam' : $m.' menit');
@endphp
<style>
#profilePengingatView .peng-status{display:flex;align-items:center;gap:14px;padding:14px 16px;background:var(--panel-alt);border:1px solid var(--border-soft);border-radius:14px;margin-bottom:16px}
#profilePengingatView .peng-status-icon{flex-shrink:0;width:38px;height:38px;border-radius:11px;display:flex;align-items:center;justify-content:center;background:var(--gold-dim);color:var(--gold-bright)}
#profilePengingatView .peng-status-icon svg{width:19px;height:19px}
#profilePengingatView .peng-status-body{flex:1;min-width:0}
#profilePengingatView .peng-status-label{font-size:11.5px;color:var(--text-muted)}
#profilePengingatView .peng-status-value{font-size:15px;font-weight:700;color:var(--text);margin-top:1px}
#profilePengingatView .peng-section-label{font-size:12px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:var(--text-muted);margin:0 0 10px}
#profilePengingatView .peng-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:10px}
#profilePengingatView .peng-opt{position:relative;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1px;min-height:72px;padding:12px 8px;background:var(--panel-alt);border:1.5px solid var(--border-soft);border-radius:14px;cursor:pointer;text-align:center;transition:border-color .15s ease,background .15s ease,transform .1s ease}
#profilePengingatView .peng-opt:hover{border-color:var(--gold-solid,#d9920b)}
#profilePengingatView .peng-opt:active{transform:scale(.98)}
#profilePengingatView .peng-opt input{position:absolute;inset:0;width:100%;height:100%;margin:0;opacity:0;cursor:pointer}
#profilePengingatView .peng-opt-num{font-size:24px;font-weight:800;line-height:1.1;color:var(--text)}
#profilePengingatView .peng-opt-unit{font-size:12px;color:var(--text-muted)}
#profilePengingatView .peng-opt.is-selected{border-color:var(--gold-solid,#d9920b);background:var(--gold-dim);box-shadow:0 0 0 3px color-mix(in srgb,var(--gold-solid,#d9920b) 22%,transparent)}
#profilePengingatView .peng-opt.is-selected .peng-opt-num{color:var(--gold-bright)}
#profilePengingatView .peng-opt:focus-within{outline:2px solid var(--gold-solid,#d9920b);outline-offset:2px}
#profilePengingatView .peng-opt.peng-off{flex-direction:row;justify-content:flex-start;gap:12px;min-height:60px;margin-top:10px;padding:12px 16px;text-align:left}
#profilePengingatView .peng-off-icon{flex-shrink:0;width:32px;height:32px;border-radius:9px;display:flex;align-items:center;justify-content:center;background:var(--border-soft);color:var(--text-muted)}
#profilePengingatView .peng-off-icon svg{width:17px;height:17px}
#profilePengingatView .peng-off-text{display:flex;flex-direction:column;gap:2px}
#profilePengingatView .peng-off-title{font-size:14px;font-weight:700;color:var(--text)}
#profilePengingatView .peng-off-desc{font-size:11.5px;line-height:1.45;color:var(--text-muted)}
#profilePengingatView .peng-help{margin:16px 0;padding:13px 16px;background:var(--panel-alt);border:1px solid var(--border-soft);border-radius:11px;font-size:12px;line-height:1.65;color:var(--text-muted)}
#profilePengingatView .peng-help b{color:var(--text)}
#profilePengingatView .peng-save{display:flex;justify-content:flex-end}
#profilePengingatView .peng-save .btn{min-height:46px;min-width:150px}
#profilePengingatView .peng-save .btn[disabled]{opacity:.5;cursor:not-allowed}
@media (min-width:560px){#profilePengingatView .peng-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media (max-width:559px){#profilePengingatView .peng-save .btn{width:100%}}
</style>

<div class="profile-dropdown-view" id="profilePengingatView" style="display:none;">
    <div class="profile-modal-title">Pengingat Surat</div>
    <p class="help-intro">Atur seberapa sering pengingat muncul lagi untuk surat yang sudah kamu konfirmasi tetapi belum dibalas.</p>

    <div class="peng-status">
        <div class="peng-status-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="13" r="8"/><path d="M12 9v4l2.5 2.5"/><path d="M5 3 2 6"/><path d="m22 6-3-3"/></svg>
        </div>
        <div class="peng-status-body">
            <div class="peng-status-label">Pengaturan saat ini</div>
            <div class="peng-status-value" id="pengStatusValue">{{ $pengLabel($pengMenitSekarang) }}</div>
        </div>
    </div>

    <form id="formPengingat" onsubmit="return false;">
        <div class="peng-section-label">Ulangi pengingat setiap</div>
        <div class="peng-grid" role="radiogroup" aria-label="Interval pengingat">
            @foreach($pengPilihan as $p)
            <label class="peng-opt {{ $pengMenitSekarang === $p['v'] ? 'is-selected' : '' }}">
                <input type="radio" name="pengingat_surat_menit" value="{{ $p['v'] }}" @checked($pengMenitSekarang === $p['v'])>
                <span class="peng-opt-num">{{ $p['num'] }}</span>
                <span class="peng-opt-unit">{{ $p['unit'] }}</span>
            </label>
            @endforeach
        </div>
        <label class="peng-opt peng-off {{ $pengMenitSekarang === 0 ? 'is-selected' : '' }}">
            <input type="radio" name="pengingat_surat_menit" value="0" @checked($pengMenitSekarang === 0)>
            <span class="peng-off-icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/><path d="m2 2 20 20"/></svg>
            </span>
            <span class="peng-off-text">
                <span class="peng-off-title">Matikan pengulangan</span>
                <span class="peng-off-desc">Tidak ada pengingat yang muncul berulang. Kotak pengingat di dashboard tetap tampil saat halaman dibuka.</span>
            </span>
        </label>

        <div class="peng-help">
            Pengingat <b>muncul sebagai pemberitahuan di layar</b> dan memperbarui kotak pengingat di dashboard. Pengingat hanya berjalan <b>selama {{ $pengaturan?->namaSistem() ?? 'Cyclone' }} terbuka</b> di browser atau aplikasi. Kalau halaman ditutup, pengingat berikutnya muncul begitu kamu membukanya lagi. Pengingat berhenti sendiri setelah semua surat dibalas.
        </div>

        <div class="peng-save">
            <button type="button" class="btn btn-primary" id="pengSimpanBtn" disabled>Simpan</button>
        </div>
    </form>
</div>

<script>
(function () {
    'use strict';
    var view = document.getElementById('profilePengingatView');
    if (!view || view.dataset.bound) return;
    view.dataset.bound = '1';

    var url = @json(route('profil-pengingat.update'));
    var tersimpan = {{ $pengMenitSekarang }};
    var radios = view.querySelectorAll('input[name="pengingat_surat_menit"]');
    var btn = document.getElementById('pengSimpanBtn');
    var statusEl = document.getElementById('pengStatusValue');

    function label(m) {
        if (m <= 0) return 'Tidak diulang';
        return 'Setiap ' + (m >= 60 && m % 60 === 0 ? (m / 60) + ' jam' : m + ' menit');
    }
    function terpilih() {
        var r = view.querySelector('input[name="pengingat_surat_menit"]:checked');
        return r ? parseInt(r.value, 10) : tersimpan;
    }
    function segarkan() {
        radios.forEach(function (r) { r.closest('.peng-opt').classList.toggle('is-selected', r.checked); });
        btn.disabled = terpilih() === tersimpan;
    }
    function toast(type, msg) { if (window.cycloneShowToast) window.cycloneShowToast(type, msg); }

    radios.forEach(function (r) { r.addEventListener('change', segarkan); });

    btn.addEventListener('click', function () {
        var nilai = terpilih();
        if (nilai === tersimpan) return;
        var tokenEl = document.querySelector('meta[name="csrf-token"]');
        btn.disabled = true;
        btn.textContent = 'Menyimpan...';
        fetch(url, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                'X-CSRF-TOKEN': tokenEl ? tokenEl.content : ''
            },
            credentials: 'same-origin',
            body: JSON.stringify({ pengingat_surat_menit: nilai })
        })
        .then(function (r) { return r.json().then(function (d) { return { ok: r.ok, d: d }; }); })
        .then(function (res) {
            if (!res.ok) {
                var errs = res.d && res.d.errors;
                var pesan = errs ? errs[Object.keys(errs)[0]][0] : ((res.d && res.d.message) || 'Gagal menyimpan pengaturan.');
                toast('error', pesan);
                return;
            }
            tersimpan = res.d.interval;
            statusEl.textContent = label(tersimpan);
            if (window.cycloneSetPengingatInterval) window.cycloneSetPengingatInterval(tersimpan);
            toast('success', res.d.message || 'Pengaturan pengingat disimpan.');
        })
        .catch(function () { toast('error', 'Gagal terhubung ke server. Coba lagi.'); })
        .then(function () { btn.textContent = 'Simpan'; segarkan(); });
    });

    segarkan();
})();
</script>
