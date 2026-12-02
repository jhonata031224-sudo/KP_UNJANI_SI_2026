{{-- Pengingat surat yang BELUM DIBALAS.
     Surat turun dari Danpus yang sudah dikonfirmasi satuan ini tapi belum dikirim
     balik (kartunya masih di Surat Masuk dengan tombol "Kirim Surat").
     Ditampilkan di bagian atas dashboard satuan supaya tidak terlewat. Hilang
     otomatis begitu balasan dikirim. Dihitung saat halaman dimuat. --}}
@php
    $suratBelumDibalas = ($suratMasuk ?? collect())
        ->filter(fn ($s) => $s->isMenungguBalasanSatuan($satuan->id))
        ->sortBy(fn ($s) => $s->dikonfirmasi_at ?? $s->updated_at)
        ->values();
@endphp
@if($suratBelumDibalas->isNotEmpty())
<style>
.pengingat-surat{margin:0 0 16px;padding:14px 16px;border:1px solid var(--gold-solid,#d9920b);border-left-width:5px;border-radius:12px;background:color-mix(in srgb,var(--gold-solid,#d9920b) 12%,var(--panel,transparent))}
.pengingat-surat-head{display:flex;align-items:center;justify-content:space-between;gap:12px;flex-wrap:wrap}
.pengingat-surat-head strong{font-size:14px}
.pengingat-surat ul{margin:10px 0 0;padding:0;list-style:none;display:grid;gap:6px}
.pengingat-surat li{display:flex;justify-content:space-between;gap:10px;font-size:13px}
.pengingat-surat li span:last-child{white-space:nowrap;color:var(--text-muted)}
</style>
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
  @if($suratBelumDibalas->count() > 3)<div style="margin-top:6px;font-size:12px;color:var(--text-muted)">dan {{ $suratBelumDibalas->count() - 3 }} surat lainnya.</div>@endif
</div>
@endif
