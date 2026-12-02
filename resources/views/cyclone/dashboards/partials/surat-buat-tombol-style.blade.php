{{-- Memperjelas tombol "Buat Surat" di tab Surat Keluar, khususnya di HP
     (sebelumnya kecil & mudah terlewat). Dipakai semua tampilan yang punya
     tombol #kirimSuratOpen: satuan non-pimpinan, Danpus, dan Wadan. --}}
<style>
#kirimSuratOpen{font-weight:700}
#kirimSuratOpen::before{content:"+";font-size:1.3em;line-height:1;margin-right:8px;font-weight:700}
@media(max-width:640px){
  #kirimSuratOpen{display:flex;align-items:center;justify-content:center;width:100%;min-height:52px;padding:0 20px;font-size:15px;letter-spacing:.02em}
}
</style>
