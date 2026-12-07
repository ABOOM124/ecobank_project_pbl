/**
 * Interaksi UI ringan halaman Kelola Harga Sampah Admin.
 * Hanya mengelola buka/tutup modal tambah dan ubah harga jenis sampah tanpa fetch API.
 */
(() => {
    "use strict";

    const priceDialog = document.querySelector("[data-price-dialog]");
    const priceForm = document.querySelector("[data-price-form]");
    if (!priceDialog || !priceForm) return;

    const methodInput = priceForm.querySelector("[data-price-method]");
    const formActionInput = priceForm.querySelector("[data-price-form-action]");
    const dialogTitleInput = priceForm.querySelector("[data-price-dialog-title-input]");
    const dialogTitle = priceDialog.querySelector("[data-dialog-title]");
    const storeUrl = priceForm.dataset.storeUrl || "";

    // Mengisi action, method spoofing (_method), dan nilai awal modal untuk tambah atau ubah harga.
    const bukaDialogHarga = (item = null) => {
        const isEdit = Boolean(item);
        const actionUrl = isEdit ? item.actionUrl : storeUrl;
        const title = isEdit ? "Ubah jenis sampah" : "Tambah jenis sampah";

        priceForm.action = actionUrl;
        if (methodInput) methodInput.value = isEdit ? "PUT" : "POST";
        if (formActionInput) formActionInput.value = actionUrl;
        if (dialogTitleInput) dialogTitleInput.value = title;
        if (dialogTitle) dialogTitle.textContent = title;

        priceForm.elements.name.value = item?.name ?? "";
        priceForm.elements.category.value = item?.category ?? "Plastik";
        priceForm.elements.price.value = item?.price ?? "";

        priceDialog.showModal();
        priceForm.elements.name.focus();
    };

    document
        .querySelector("[data-add-waste]")
        ?.addEventListener("click", () => bukaDialogHarga());

    // Membuka modal edit sambil menyalin data jenis sampah dari atribut tombol baris terkait.
    document.querySelector(".price-grid")?.addEventListener("click", (event) => {
        const tombolEdit = event.target.closest("[data-edit-price]");
        if (!tombolEdit) return;

        bukaDialogHarga({
            actionUrl: tombolEdit.dataset.actionUrl || "",
            name: tombolEdit.dataset.name || "",
            category: tombolEdit.dataset.category || "Plastik",
            price: tombolEdit.dataset.price || "",
        });
    });

    document
        .querySelector("[data-dialog-cancel]")
        ?.addEventListener("click", () => priceDialog.close());

    priceDialog.addEventListener("click", (event) => {
        if (event.target === priceDialog) priceDialog.close();
    });

    // Buka modal kembali secara otomatis bila validasi tambah/ubah gagal di server.
    if (priceDialog.dataset.openOnLoad === "true") {
        priceDialog.showModal();
    }
})();
