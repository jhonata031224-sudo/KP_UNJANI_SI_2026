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
    $pengMaks = \App\Http\Controllers\PengingatSuratController::MAKS_MENIT;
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
#profilePengingatView .peng-custom{padding:16px;background:var(--panel-alt);border:1.5px solid var(--border-soft);border-radius:14px;transition:opacity .15s ease}
#profilePengingatView .peng-custom.is-off{opacity:.45}
#profilePengingatView .peng-custom-row{display:flex;align-items:stretch;gap:10px}
#profilePengingatView .peng-input{flex:1;min-width:0;height:56px;padding:0 14px;font-family:inherit;font-size:24px;font-weight:800;text-align:center;color:var(--text);background:var(--panel);border:1.5px solid var(--border-soft);border-radius:12px;box-sizing:border-box}
#profilePengingatView .peng-input:focus{outline:none;border-color:var(--gold-solid,#d9920b);box-shadow:0 0 0 3px color-mix(in srgb,var(--gold-solid,#d9920b) 22%,transparent)}
#profilePengingatView .peng-input.is-invalid{border-color:#ef4444;box-shadow:0 0 0 3px rgba(239,68,68,.15)}
#profilePengingatView .peng-input:disabled{cursor:not-allowed}
#profilePengingatView .peng-unit{flex-shrink:0;display:flex;padding:4px;gap:4px;background:var(--panel);border:1.5px solid var(--border-soft);border-radius:12px;box-sizing:border-box}
#profilePengingatView .peng-unit button{min-width:68px;padding:0 14px;font-family:inherit;font-size:14px;font-weight:700;color:var(--text-muted);background:transparent;border:0;border-radius:8px;cursor:pointer;display:flex;align-items:center;justify-content:center;text-align:center;transition:background .15s ease,color .15s ease}
#profilePengingatView .peng-unit button.is-active{background:var(--gold-dim);color:var(--gold-bright)}
#profilePengingatView .peng-unit button:disabled{cursor:not-allowed}
#profilePengingatView .peng-hint{margin-top:10px;font-size:12px;line-height:1.5;color:var(--text-muted)}
#profilePengingatView .peng-hint.is-error{color:#ef4444;font-weight:600}
#profilePengingatView .peng-opt{position:relative;display:flex;align-items:center;gap:12px;min-height:60px;margin-top:10px;padding:12px 16px;background:var(--panel-alt);border:1.5px solid var(--border-soft);border-radius:14px;cursor:pointer;text-align:left;transition:border-color .15s ease,background .15s ease}
#profilePengingatView .peng-opt:hover{border-color:var(--gold-solid,#d9920b)}
#profilePengingatView .peng-opt input{position:absolute;inset:0;width:100%;height:100%;margin:0;opacity:0;cursor:pointer}
#profilePengingatView .peng-opt.is-selected{border-color:var(--gold-solid,#d9920b);background:var(--gold-dim)}
#profilePengingatView .peng-opt:focus-within{outline:2px solid var(--gold-solid,#d9920b);outline-offset:2px}
#profilePengingatView .peng-off-icon{flex-shrink:0;width:32px;height:32px;border-radius:9px;display:flex;align-items:center;justify-content:center;background:var(--border-soft);color:var(--text-muted)}
#profilePengingatView .peng-off-icon svg{width:17px;height:17px}
#profilePengingatView .peng-off-text{display:flex;flex-direction:column;gap:2px}
#profilePengingatView .peng-off-title{font-size:14px;font-weight:700;color:var(--text)}
#profilePengingatView .peng-off-desc{font-size:11.5px;line-height:1.45;color:var(--text-muted)}
#profilePengingatView .peng-help{margin:16px 0;padding:13px 16px;background:var(--panel-alt);border:1px solid var(--border-soft);border-radius:11px;font-size:12px;line-height:1.65;color:var(--text-muted)}
#profilePengingatView .peng-help b{color:var(--text)}
#profilePengingatView .peng-save{display:flex;justify-content:flex-end}
#profilePengingatView .peng-save .btn{min-height:46px;min-width:150px;display:inline-flex;align-items:center;justify-content:center;text-align:center}
#profilePengingatView .peng-save .btn[disabled]{opacity:.5;cursor:not-allowed}
@media (max-width:559px){#profilePengingatView .peng-save .btn{width:100%}#profilePengingatView .peng-unit button{min-width:60px;padding:0 10px}}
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
        <div class="peng-custom" id="pengCustom">
            <div class="peng-custom-row">
                <input type="text" class="peng-input" id="pengNilai" inputmode="numeric" pattern="[0-9]*" maxlength="4" autocomplete="off" aria-label="Interval pengingat" placeholder="10">
                <div class="peng-unit" role="radiogroup" aria-label="Satuan waktu">
                    <button type="button" data-unit="menit" role="radio">Menit</button>
                    <button type="button" data-unit="jam" role="radio">Jam</button>
                </div>
            </div>
            <div class="peng-hint" id="pengHint"></div>
        </div>
        <label class="peng-opt {{ $pengMenitSekarang === 0 ? 'is-selected' : '' }}" id="pengOffWrap">
            <input type="checkbox" id="pengOff" @checked($pengMenitSekarang === 0)>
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
    var MAKS = {{ $pengMaks }};
    var tersimpan = {{ $pengMenitSekarang }};
    var input = document.getElementById('pengNilai');
    var offCb = document.getElementById('pengOff');
    var offWrap = document.getElementById('pengOffWrap');
    var custom = document.getElementById('pengCustom');
    var hint = document.getElementById('pengHint');
    var btn = document.getElementById('pengSimpanBtn');
    var statusEl = document.getElementById('pengStatusValue');
    var unitBtns = view.querySelectorAll('.peng-unit button');
    var unit = 'menit';

    function label(m) {
        if (m <= 0) return 'Tidak diulang';
        return 'Setiap ' + (m >= 60 && m % 60 === 0 ? (m / 60) + ' jam' : m + ' menit');
    }
    function toast(type, msg) { if (window.cycloneShowToast) window.cycloneShowToast(type, msg); }

    // Isi kolom dari nilai tersimpan (menit). Nol = mati -> kolom diisi default 10 menit.
    function isiDari(m) {
        offCb.checked = m <= 0;
        if (m <= 0) { input.value = '10'; unit = 'menit'; }
        else if (m % 60 === 0) { input.value = String(m / 60); unit = 'jam'; }
        else { input.value = String(m); unit = 'menit'; }
    }

    // Hasil dalam menit; 0 = mati; null = isian belum valid.
    function hitung() {
        if (offCb.checked) return 0;
        var raw = input.value.trim();
        if (!/^\d+$/.test(raw)) return null;
        var n = parseInt(raw, 10) * (unit === 'jam' ? 60 : 1);
        return (n >= 1 && n <= MAKS) ? n : null;
    }
    function pesanRentang() {
        return 'Isi angka bulat dari 1 menit sampai ' + (MAKS / 60) + ' jam (' + MAKS + ' menit).';
    }

    function segarkan() {
        var mati = offCb.checked;
        offWrap.classList.toggle('is-selected', mati);
        custom.classList.toggle('is-off', mati);
        input.disabled = mati;
        unitBtns.forEach(function (b) {
            var aktif = b.dataset.unit === unit;
            b.classList.toggle('is-active', aktif);
            b.setAttribute('aria-checked', aktif ? 'true' : 'false');
            b.disabled = mati;
        });

        var menit = hitung();
        var kosong = input.value.trim() === '';
        var salah = !mati && menit === null;
        input.classList.toggle('is-invalid', salah && !kosong);
        hint.classList.toggle('is-error', salah && !kosong);

        if (mati) hint.textContent = 'Pengulangan dimatikan.';
        else if (salah) hint.textContent = kosong ? 'Isi interval pengingat, mis. 10 menit.' : pesanRentang();
        else hint.textContent = 'Pengingat akan muncul ' + label(menit).toLowerCase() + '. Rentang 1 menit sampai ' + (MAKS / 60) + ' jam.';

        btn.disabled = menit === null || menit === tersimpan;
    }

    input.addEventListener('input', function () {
        var bersih = input.value.replace(/\D+/g, '');
        if (bersih !== input.value) input.value = bersih;
        segarkan();
    });
    input.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); if (!btn.disabled) btn.click(); }
    });
    unitBtns.forEach(function (b) {
        b.addEventListener('click', function () { unit = b.dataset.unit; segarkan(); });
    });
    offCb.addEventListener('change', segarkan);

    btn.addEventListener('click', function () {
        var nilai = hitung();
        if (nilai === null || nilai === tersimpan) return;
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

    isiDari(tersimpan);
    segarkan();
})();
</script>
