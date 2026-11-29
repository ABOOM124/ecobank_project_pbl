/**
 * Skrip halaman Kelola Harga Sampah (Admin).
 * Mengelola CRUD jenis sampah dan harga per kg melalui /api/prices,
 * termasuk pencarian real-time, pengelompokan per kategori, serta dialog tambah/ubah.
 */
(() => {
    "use strict";

    const { apiRequest, escapeHtml, formatRupiah } = window.EcoBank;

    const priceDialog = document.querySelector("[data-price-dialog]");
    const priceForm = document.querySelector("[data-price-form]");
    const priceNotice = document.querySelector("[data-price-notice]");
    const searchInput = document.querySelector("[data-price-search]");
    if (!priceDialog || !priceForm) return;

    let daftarHarga = [];

    // Merender kartu daftar harga per kategori dengan filter kata kunci pencarian.
    const renderHarga = (kataKunci = "") => {
        const query = kataKunci.trim().toLocaleLowerCase("id");

        document.querySelectorAll("[data-waste-list]").forEach((list) => {
            const kategori = list.dataset.wasteList;
            const itemKategori = daftarHarga.filter((item) => item.category === kategori);
            const itemTersaring = itemKategori.filter((item) =>
                `${item.name} ${item.category}`.toLocaleLowerCase("id").includes(query),
            );

            const kartu = list.closest(".price-category");
            kartu.classList.toggle("is-empty", itemTersaring.length === 0);
            kartu.querySelector(".category-total").textContent = `${itemKategori.length} jenis`;

            list.innerHTML = itemTersaring
                .map(
                    (item) => `<div class="waste-row">
                        <strong title="${escapeHtml(item.name)}">${escapeHtml(item.name)}</strong>
                        <span>${formatRupiah(item.price)}<small> /kg</small></span>
                        <div class="waste-actions">
                            <button class="icon-action" type="button" data-edit-price="${Number(item.id)}" aria-label="Ubah ${escapeHtml(item.name)}" title="Ubah harga">✎</button>
                            <button class="icon-action delete" type="button" data-delete-price="${Number(item.id)}" aria-label="Hapus ${escapeHtml(item.name)}" title="Hapus jenis sampah">×</button>
                        </div>
                    </div>`,
                )
                .join("");
        });

        const total = document.querySelector("[data-price-count]");
        if (total) total.textContent = `${daftarHarga.length} jenis sampah`;
    };

    // Membuka dialog tambah jenis sampah (item = null) atau ubah harga (item terisi).
    const bukaDialogHarga = (item = null) => {
        priceForm.reset();
        priceForm.elements.id.value = item?.id ?? "";
        priceForm.elements.name.value = item?.name ?? "";
        priceForm.elements.category.value = item?.category ?? "Plastik";
        priceForm.elements.price.value = item?.price ?? "";
        priceDialog.querySelector("[data-dialog-title]").textContent = item
            ? "Ubah jenis sampah"
            : "Tambah jenis sampah";
        priceDialog.showModal();
        priceForm.elements.name.focus();
    };

    // Mengambil daftar jenis sampah aktif dari GET /api/prices.
    const muatHarga = async () => {
        priceNotice.textContent = "Memuat daftar harga...";
        try {
            const hasil = await apiRequest("/api/prices");
            daftarHarga = hasil.data;
            renderHarga(searchInput?.value ?? "");
            priceNotice.textContent = "";
        } catch (error) {
            daftarHarga = [];
            renderHarga();
            priceNotice.textContent = error.message;
        }
    };

    document
        .querySelector("[data-add-waste]")
        ?.addEventListener("click", () => bukaDialogHarga());

    searchInput?.addEventListener("input", (event) => renderHarga(event.target.value));

    // Event delegation untuk tombol ubah dan hapus pada setiap baris jenis sampah.
    document.querySelector(".price-grid")?.addEventListener("click", async (event) => {
        const tombolEdit = event.target.closest("[data-edit-price]");
        if (tombolEdit) {
            const item = daftarHarga.find(
                (entry) => Number(entry.id) === Number(tombolEdit.dataset.editPrice),
            );
            if (item) bukaDialogHarga(item);
            return;
        }

        const tombolHapus = event.target.closest("[data-delete-price]");
        if (!tombolHapus) return;

        const item = daftarHarga.find(
            (entry) => Number(entry.id) === Number(tombolHapus.dataset.deletePrice),
        );
        if (!item || !window.confirm(`Hapus ${item.name} dari daftar harga?`)) return;

        tombolHapus.disabled = true;
        try {
            await apiRequest(`/api/prices/${encodeURIComponent(item.id)}`, {
                method: "DELETE",
            });
            daftarHarga = daftarHarga.filter((entry) => Number(entry.id) !== Number(item.id));
            renderHarga(searchInput?.value ?? "");
            priceNotice.textContent = `${item.name} berhasil dihapus.`;
        } catch (error) {
            priceNotice.textContent = error.message;
            tombolHapus.disabled = false;
        }
    });

    document
        .querySelector("[data-dialog-cancel]")
        ?.addEventListener("click", () => priceDialog.close());

    // Handler submit form tambah (POST) atau ubah (PUT) harga jenis sampah.
    priceForm.addEventListener("submit", async (event) => {
        event.preventDefault();
        if (!priceForm.reportValidity()) return;

        const payload = {
            name: priceForm.elements.name.value.trim(),
            category: priceForm.elements.category.value,
            price: Number(priceForm.elements.price.value),
        };
        const id = priceForm.elements.id.value;
        const tombolSubmit = priceForm.querySelector('[type="submit"]');
        tombolSubmit.disabled = true;
        tombolSubmit.textContent = "Menyimpan...";

        try {
            const hasil = await apiRequest(
                id ? `/api/prices/${encodeURIComponent(id)}` : "/api/prices",
                {
                    method: id ? "PUT" : "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify(payload),
                },
            );
            const itemTersimpan = {
                ...hasil.data,
                id: Number(hasil.data.id),
                price: Number(hasil.data.price),
            };

            if (id) {
                daftarHarga = daftarHarga.map((entry) =>
                    Number(entry.id) === Number(id) ? itemTersimpan : entry,
                );
            } else {
                daftarHarga.push(itemTersimpan);
            }

            renderHarga(searchInput?.value ?? "");
            priceNotice.textContent = `${itemTersimpan.name} disimpan dengan harga ${formatRupiah(itemTersimpan.price)}/kg.`;
            priceDialog.close();
        } catch (error) {
            priceNotice.textContent = error.message;
        } finally {
            tombolSubmit.disabled = false;
            tombolSubmit.textContent = "Simpan perubahan";
        }
    });

    muatHarga();
})();
