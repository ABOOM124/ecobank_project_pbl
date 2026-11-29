<dialog class="confirm-dialog weigh-dialog user-edit-dialog" data-user-edit-dialog aria-labelledby="user-edit-title">
    <form data-user-edit-form>
        <span class="confirm-icon">✎</span>
        <h2 id="user-edit-title">Edit permintaan setoran</h2>
        <p>Perubahan hanya dapat dilakukan sebelum setoran diproses pengurus. Berat akan ditentukan saat penimbangan.</p>
        <label for="user-edit-waste-type">Jenis sampah
            <select id="user-edit-waste-type" name="wasteTypeId" data-user-edit-type required></select>
        </label>
        <fieldset class="delivery-method-choice">
            <legend>Metode setoran</legend>
            <label>
                <input type="radio" name="deliveryMethod" value="self_delivery" required />
                <span><strong>Antar mandiri</strong></span>
            </label>
            <label>
                <input type="radio" name="deliveryMethod" value="pickup" />
                <span><strong>Minta dijemput</strong></span>
            </label>
        </fieldset>
        <label class="pickup-address-field" data-user-edit-address-wrap for="user-edit-address" hidden>Alamat penjemputan
            <textarea id="user-edit-address" name="pickupAddress" maxlength="255" rows="2"></textarea>
        </label>
        <p class="weigh-feedback" data-user-edit-feedback role="status" aria-live="polite"></p>
        <div class="dialog-actions">
            <button class="button button-secondary" type="button" data-user-edit-cancel>Kembali</button>
            <button class="button button-primary" type="submit">Simpan perubahan</button>
        </div>
    </form>
</dialog>

<dialog class="confirm-dialog waste-types-dialog" data-user-waste-types-dialog aria-labelledby="user-waste-types-title">
    <span class="confirm-icon" aria-hidden="true">♻</span>
    <h2 id="user-waste-types-title">Jenis sampah</h2>
    <p data-user-waste-types-summary></p>
    <ul data-user-waste-types-list></ul>
    <div class="dialog-actions">
        <button class="button button-secondary" type="button" data-user-waste-types-close>Tutup</button>
    </div>
</dialog>
