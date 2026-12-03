{{--
    Filter untuk kartu "Arsip Kendala" (Kasansi): #arsip-kendala-kasansi >
    #kcard-grid-arsip-kasansi. Bar dibuat dengan pola .rpt-filter-* yang sama
    dengan Arsip Surat (surat-card-styles.blade.php): Cari, Kategori,
    Lampiran, Tanggal dari/sampai, Urutan, plus hitungan "N dari M kendala".

    Dasar filter = atribut data-* di kendala-terkirim-row.blade.php
    (data-search, data-kategori, data-ada-lampiran, data-created-at).

    PENTING: kendala-terkirim-realtime.blade.php mengosongkan lalu mengisi
    ulang grid tiap polling (container.innerHTML=''), sehingga style inline
    kartu ikut hilang. Karena itu filter dijalankan ulang dari
    MutationObserver SECARA SINKRON (microtask, sebelum browser menggambar)
    supaya kartu yang difilter tidak sempat berkedip muncul. Urutan memakai
    CSS `order` (tidak memindahkan elemen), jadi tidak berebut urutan DOM
    dengan polling realtime.
--}}
<style>
/* Tata letak bar filter dibuat GRID tetap (bukan flex-wrap) supaya rapi di semua
   lebar layar dan tidak ada kontrol yang menggantung sendirian di baris baru.
   Semua aturan dibatasi #arsip-kendala-kasansi, tidak memengaruhi bagian lain. */
#arsip-kendala-kasansi .rpt-filter-date-wrap{display:flex;align-items:center;gap:6px;min-width:0}
#arsip-kendala-kasansi .rpt-filter-date-wrap label{font-size:11px;color:var(--text-muted);white-space:nowrap;flex:0 0 auto}
#arsip-kendala-kasansi .rpt-filter-date-wrap input[type="date"]{box-sizing:border-box;flex:1 1 0;width:0;min-width:0;height:38px;border:1px solid var(--border-soft);border-radius:9px;background:var(--panel-alt);color:var(--text);font:inherit;font-size:11px;padding:8px 3px 8px 7px}
#arsip-kendala-kasansi .rpt-filter-date-wrap input[type="date"]::-webkit-calendar-picker-indicator{margin:0 0 0 2px;padding:0;width:13px;height:13px}
#arsip-kendala-kasansi .rpt-filter-date-wrap input[type="date"]:focus{outline:0;border-color:var(--gold-bright);box-shadow:0 0 0 3px rgba(201,122,0,.10)}
#arsip-kendala-kasansi .kcard-filter-empty{margin-top:12px}
#arsip-kendala-kasansi .rpt-filter-bar{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:8px;align-items:center}
#arsip-kendala-kasansi .rpt-filter-bar>*{min-width:0}
#arsip-kendala-kasansi .rpt-filter-bar .styled-select-wrap,#arsip-kendala-kasansi .rpt-filter-bar>select{width:100%;min-width:0;max-width:100%}
#arsip-kendala-kasansi .rpt-filter-search{width:100%;grid-column:1/-1;order:1}
#arsip-kendala-kasansi .rpt-filter-bar .kf-kategori{order:2}
#arsip-kendala-kasansi .rpt-filter-bar .kf-lampiran{order:3}
#arsip-kendala-kasansi .rpt-filter-bar .kf-dari{order:4}
#arsip-kendala-kasansi .rpt-filter-bar .kf-sampai{order:5}
#arsip-kendala-kasansi .rpt-filter-bar .kf-urut{order:6;grid-column:1/-1}
#arsip-kendala-kasansi .rpt-filter-count{order:7;grid-column:1/-1;width:auto;margin-left:0}
/* HP sangat kecil (<=380px): satu kolom penuh supaya teks dropdown & tanggal tidak terpotong. */
@media(max-width:380px){
  #arsip-kendala-kasansi .rpt-filter-bar{grid-template-columns:minmax(0,1fr)}
  #arsip-kendala-kasansi .rpt-filter-bar>*{grid-column:1/-1}
  #arsip-kendala-kasansi .rpt-filter-date-wrap input[type="date"]{font-size:13px;padding:8px 10px}
  #arsip-kendala-kasansi .rpt-filter-date-wrap label{min-width:48px}
}
@media(min-width:701px){
  /* Desktop/tablet: baris 1 = Cari | Kategori | Lampiran | Urutan,
     baris 2 = Dari | Sampai | (hitungan di kanan). */
  #arsip-kendala-kasansi .rpt-filter-bar{grid-template-columns:minmax(200px,1.6fr) repeat(3,minmax(130px,1fr))}
  #arsip-kendala-kasansi .rpt-filter-search{grid-column:auto;order:1}
  #arsip-kendala-kasansi .rpt-filter-bar .kf-kategori{order:2}
  #arsip-kendala-kasansi .rpt-filter-bar .kf-lampiran{order:3}
  #arsip-kendala-kasansi .rpt-filter-bar .kf-urut{order:4;grid-column:auto}
  #arsip-kendala-kasansi .rpt-filter-bar .kf-dari{order:5}
  #arsip-kendala-kasansi .rpt-filter-bar .kf-sampai{order:6}
  #arsip-kendala-kasansi .rpt-filter-count{order:7;grid-column:span 2;justify-self:end;text-align:right}
  #arsip-kendala-kasansi .rpt-filter-date-wrap input[type="date"]{font-size:12px;padding:8px 10px}
  #arsip-kendala-kasansi .rpt-filter-date-wrap input[type="date"]::-webkit-calendar-picker-indicator{margin:0;width:auto;height:auto}
}
</style>
<script>
(function(){
  function esc(s){return String(s).replace(/[&<>"']/g,function(c){return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c];});}

  function init(){
    var section=document.getElementById('arsip-kendala-kasansi');
    var grid=document.getElementById('kcard-grid-arsip-kasansi');
    if(!section||!grid||section.dataset.filterReady==='1')return;
    var panel=section.querySelector('.report-card');
    if(!panel)return;
    section.dataset.filterReady='1';

    var bar=document.createElement('div');
    bar.className='rpt-filter-bar';
    bar.innerHTML=
      '<div class="rpt-filter-search"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg><input type="search" autocomplete="off" placeholder="Cari perihal atau kategori..." aria-label="Cari kendala"></div>'+
      '<div class="kf-cell kf-kategori"><select class="rpt-filter-select" aria-label="Filter kategori"><option value="all">Semua Kategori</option></select></div>'+
      '<div class="kf-cell kf-lampiran"><select class="rpt-filter-select" aria-label="Filter lampiran"><option value="all">Semua Lampiran</option><option value="ada">Ada lampiran</option><option value="tidak">Tanpa lampiran</option></select></div>'+
      '<div class="rpt-filter-date-wrap kf-dari"><label for="kendalaArsipDari">Dari</label><input type="date" id="kendalaArsipDari" aria-label="Tanggal kendala dikirim dari"></div>'+
      '<div class="rpt-filter-date-wrap kf-sampai"><label for="kendalaArsipSampai">Sampai</label><input type="date" id="kendalaArsipSampai" aria-label="Tanggal kendala dikirim sampai"></div>'+
      '<div class="kf-cell kf-urut"><select class="rpt-filter-select" aria-label="Urutkan"><option value="newest">Terbaru</option><option value="oldest">Terlama</option></select></div>'+
      '<span class="rpt-filter-count"></span>';
    panel.appendChild(bar);

    var kosong=document.createElement('div');
    kosong.className='empty-state kcard-filter-empty';
    kosong.style.display='none';
    kosong.innerHTML='<svg viewBox="0 0 24 24" width="34" height="34" fill="none" stroke="var(--text-dim)" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg><div>Tidak ada kendala yang cocok dengan pencarian atau filter.</div>';
    grid.parentNode.insertBefore(kosong,grid.nextSibling);

    var input=bar.querySelector('input[type="search"]');
    var kategoriSel=bar.querySelector('select[aria-label="Filter kategori"]');
    var lampiranSel=bar.querySelector('select[aria-label="Filter lampiran"]');
    var sortSel=bar.querySelector('select[aria-label="Urutkan"]');
    var dari=bar.querySelector('#kendalaArsipDari');
    var sampai=bar.querySelector('#kendalaArsipSampai');
    var count=bar.querySelector('.rpt-filter-count');
    var sigKategori='\u0000';
    var adaKategori=false;

    // Tanggal "sampai" dihitung sampai akhir hari itu supaya kendala yang
    // dikirim siang/sore di tanggal tsb tetap ikut.
    function awalHari(v){return Math.floor(new Date(v+'T00:00:00').getTime()/1000);}
    function akhirHari(v){return Math.floor(new Date(v+'T23:59:59').getTime()/1000);}

    // Opsi Kategori dibangun dari kartu yang ADA (bukan hardcode) karena
    // Kategori di form Kirim Kendala berupa isian bebas. Pilihan aktif
    // dipertahankan; kalau sudah tak ada, balik ke "Semua".
    function segarkanKategori(items){
      var map={};
      items.forEach(function(c){
        var k=(c.dataset.kategori||'').trim();
        if(k) map[k.toLowerCase()]=map[k.toLowerCase()]||k;
      });
      var keys=Object.keys(map).sort();
      var sig=keys.join('|');
      if(sig===sigKategori) return;
      sigKategori=sig;
      var cur=kategoriSel.value;
      kategoriSel.innerHTML='<option value="all">Semua Kategori</option>'+keys.map(function(k){return '<option value="'+esc(k)+'">'+esc(map[k])+'</option>';}).join('');
      kategoriSel.value=keys.indexOf(cur)!==-1?cur:'all';
      var wrap=kategoriSel.closest('.styled-select-wrap');
      if(wrap&&wrap.__syncStyledSelect)wrap.__syncStyledSelect();
      adaKategori=keys.length>0;
    }

    var applying=false;
    function apply(){
      applying=true;
      var items=Array.prototype.slice.call(grid.querySelectorAll(':scope > .kcard'));
      if(items.length===0){
        bar.style.display='none';
        kosong.style.display='none';
        applying=false;
        return;
      }
      bar.style.display='';
      segarkanKategori(items);
      // Tidak ada kendala berkategori: dropdown Kategori tidak berguna, sembunyikan.
      kategoriSel.closest('.kf-cell').style.display=adaKategori?'':'none';

      var q=(input.value||'').trim().toLowerCase();
      var kat=kategoriSel.value;
      var lamp=lampiranSel.value;
      var dariSec=dari.value?awalHari(dari.value):null;
      var sampaiSec=sampai.value?akhirHari(sampai.value):null;
      var urut=items.slice().sort(function(a,b){
        var d=Number(a.dataset.createdAt)-Number(b.dataset.createdAt);
        return sortSel.value==='oldest'?d:-d;
      });
      urut.forEach(function(item,i){ item.style.order=String(i); });

      var tampil=0;
      items.forEach(function(item){
        var cocok=!q||(item.dataset.search||'').indexOf(q)!==-1;
        if(cocok&&kat!=='all') cocok=(item.dataset.kategori||'').trim().toLowerCase()===kat;
        if(cocok&&lamp!=='all') cocok=(item.dataset.adaLampiran==='1')===(lamp==='ada');
        if(cocok&&(dariSec!==null||sampaiSec!==null)){
          var t=Number(item.dataset.createdAt);
          if(dariSec!==null&&t<dariSec) cocok=false;
          if(cocok&&sampaiSec!==null&&t>sampaiSec) cocok=false;
        }
        item.style.display=cocok?'':'none';
        if(cocok) tampil++;
      });
      count.textContent=tampil+' dari '+items.length+' kendala';
      kosong.style.display=tampil===0?'':'none';
      applying=false;
    }

    input.addEventListener('input',apply);
    [kategoriSel,lampiranSel,sortSel].forEach(function(s){s.addEventListener('change',apply);});
    dari.addEventListener('change',apply);
    sampai.addEventListener('change',apply);

    // Dijalankan sinkron (microtask) begitu polling realtime mengganti
    // kartu, supaya hasil filter langsung terpasang sebelum layar digambar.
    new MutationObserver(function(){ if(!applying) apply(); }).observe(grid,{childList:true});

    apply();
    setTimeout(apply,400);
  }

  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',init);else init();
})();
</script>
