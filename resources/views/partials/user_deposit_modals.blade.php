{{-- Partial modal bersama halaman Setor Sampah & Riwayat Anggota: rincian jenis sampah. --}}
{{-- Modal detail jenis sampah; isinya diisi dari atribut `data-waste-types-items` oleh JS. --}}
<dialog class="confirm-dialog waste-types-dialog" data-user-waste-types-dialog aria-labelledby="user-waste-types-title">
    <span class="confirm-icon" aria-hidden="true">♻</span>
    <h2 id="user-waste-types-title">Jenis sampah</h2>
    <p data-user-waste-types-summary></p>
    <ul data-user-waste-types-list></ul>
    <div class="dialog-actions">
        <button class="button button-secondary" type="button" data-user-waste-types-close>Tutup</button>
    </div>
</dialog>
