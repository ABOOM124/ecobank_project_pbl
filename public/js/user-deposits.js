/**
 * Interaksi UI ringan halaman Setor Sampah dan Riwayat Setoran Pengguna.
 * Tanpa fetch API maupun perakitan innerHTML: hanya menangani toggle alamat jemput,
 * pencarian pilihan jenis sampah, scroll tabel riwayat, serta modal rincian & edit setoran.
 */
(() => {
    "use strict";

    const { formatBerat, formatRupiah } = window.EcoBank;

    const historyBody = document.querySelector(".user-history-list");
    const wasteTypesDialog = document.querySelector("[data-user-waste-types-dialog]");
    const userEditDialog = document.querySelector("[data-user-edit-dialog]");
    const userEditForm = document.querySelector("[data-user-edit-form]");

    // Membatasi tinggi tabel riwayat penuh maksimal 5 baris agar tetap rapi dan dapat di-scroll.
    const aturScrollRiwayat = () => {
        const wrapper = document.querySelector("[data-deposit-history-scroll]");
        if (!wrapper || !historyBody?.hasAttribute("data-full-history")) return;

        const rows = Array.from(historyBody.querySelectorAll("tr"));
        if (rows.length <= 5) {
            wrapper.classList.remove("is-scrollable");
            wrapper.style.removeProperty("max-height");
            return;
        }

        wrapper.classList.add("is-scrollable");
        const tinggiHeader =
            wrapper.querySelector("thead")?.getBoundingClientRect().height || 0;
        const tinggiLimaBaris = rows
            .slice(0, 5)
            .reduce((total, row) => total + row.getBoundingClientRect().height, 0);
        wrapper.style.maxHeight = `${Math.ceil(tinggiHeader + tinggiLimaBaris)}px`;
    };

    // Interaksi form pengajuan setoran baru (halaman Setor Sampah).
    const depositForm = document.querySelector("[data-deposit-form]");
    if (depositForm) {
        const depositTypes = depositForm.querySelector("[data-deposit-types]");
        const selectedLabel = document.querySelector("[data-deposit-selected]");
        const pickupWrap = document.querySelector("[data-pickup-address-wrap]");
        const selfDeliveryInfo = document.querySelector("[data-self-delivery-info]");
        const pickupAddress = depositForm.elements.namedItem("pickupAddress");

        const perbaruiLabelPilihan = () => {
            if (!depositTypes || !selectedLabel) return;
            const jumlah = depositTypes.querySelectorAll('input[type="checkbox"]:checked').length;
            selectedLabel.textContent = jumlah ? `${jumlah} jenis dipilih` : "Pilih jenis sampah";
        };

        const perbaruiFieldJemput = () => {
            const metodeDipilih = depositForm.querySelector('[name="deliveryMethod"]:checked')?.value;
            const perluJemput = metodeDipilih === "pickup";
            if (pickupWrap) pickupWrap.hidden = !perluJemput;
            if (selfDeliveryInfo) selfDeliveryInfo.hidden = perluJemput;
            if (pickupAddress) pickupAddress.required = perluJemput;
        };

        depositTypes?.addEventListener("change", perbaruiLabelPilihan);

        document.querySelector("[data-waste-search]")?.addEventListener("input", (event) => {
            const kata = event.currentTarget.value.trim().toLocaleLowerCase("id");
            depositTypes?.querySelectorAll(".waste-type-option").forEach((opsi) => {
                opsi.hidden = !opsi.textContent.toLocaleLowerCase("id").includes(kata);
            });
        });

        depositForm.querySelectorAll('[name="deliveryMethod"]').forEach((radio) => {
            radio.addEventListener("change", perbaruiFieldJemput);
        });

        perbaruiLabelPilihan();
        perbaruiFieldJemput();
    }

    // Modal edit setoran.
    const perbaruiAlamatEdit = () => {
        if (!userEditForm) return;
        const metodeDipilih = userEditForm.querySelector('[name="deliveryMethod"]:checked')?.value;
        const alamat = userEditForm.elements.namedItem("pickupAddress");
        const alamatWrap = document.querySelector("[data-user-edit-address-wrap]");
        const infoAntarMandiri = document.querySelector("[data-user-edit-self-delivery-info]");
        const perluJemput = metodeDipilih === "pickup";
        if (alamatWrap) alamatWrap.hidden = !perluJemput;
        if (infoAntarMandiri) infoAntarMandiri.hidden = perluJemput;
        if (alamat) alamat.required = perluJemput;
    };

    userEditForm?.querySelectorAll('[name="deliveryMethod"]').forEach((radio) => {
        radio.addEventListener("change", perbaruiAlamatEdit);
    });

    document.querySelector("[data-user-edit-cancel]")?.addEventListener("click", () => {
        userEditDialog?.close();
    });

    userEditDialog?.addEventListener("click", (event) => {
        if (event.target === userEditDialog) userEditDialog.close();
    });

    if (userEditDialog?.dataset.openOnLoad === "true") {
        perbaruiAlamatEdit();
        userEditDialog.showModal();
    }

    // Membuat elemen daftar rincian jenis sampah secara aman tanpa innerHTML.
    const isiDaftarRincian = (list, items, status) => {
        list.replaceChildren();
        items.forEach((item) => {
            const li = document.createElement("li");
            const span = document.createElement("span");
            const strong = document.createElement("strong");
            strong.textContent = item.nama;

            const small = document.createElement("small");
            const berat = Number(item.berat) > 0 ? formatBerat(item.berat) : "Belum ditimbang";
            small.textContent = `${item.kategori} · ${berat} · ${formatRupiah(item.hargaSatuan)}/kg`;

            const nilai = document.createElement("b");
            if (status === "approved") {
                nilai.textContent = formatRupiah(item.nilai);
            } else if (status === "cancelled") {
                nilai.textContent = "—";
            } else if (Number(item.berat) > 0) {
                nilai.textContent = `Estimasi ${formatRupiah(item.nilai)}`;
            } else {
                nilai.textContent = "Menunggu timbang";
            }

            span.append(strong, small);
            li.append(span, nilai);
            list.append(li);
        });
    };

    // Event delegation untuk tombol lihat rincian jenis sampah dan edit setoran.
    document.addEventListener("click", (event) => {
        const tombolDetail = event.target.closest("[data-user-view-waste-types]");
        if (tombolDetail && wasteTypesDialog) {
            const summary = wasteTypesDialog.querySelector("[data-user-waste-types-summary]");
            const list = wasteTypesDialog.querySelector("[data-user-waste-types-list]");
            if (!summary || !list) return;

            try {
                const items = JSON.parse(tombolDetail.dataset.wasteTypesItems || "[]");
                summary.textContent = tombolDetail.dataset.wasteTypesSummary || `${items.length} jenis sampah`;
                isiDaftarRincian(list, Array.isArray(items) ? items : [], tombolDetail.dataset.wasteTypesStatus || "");
            } catch {
                summary.textContent = "Rincian jenis sampah tidak dapat dibaca.";
                list.replaceChildren();
            }

            wasteTypesDialog.showModal();
            return;
        }

        const tombolEdit = event.target.closest("[data-user-edit-open]");
        if (tombolEdit && userEditDialog && userEditForm) {
            const actionUrl = tombolEdit.dataset.actionUrl || "";
            userEditForm.action = actionUrl;
            const actionInput = userEditForm.querySelector("[data-user-edit-action-input]");
            if (actionInput) actionInput.value = actionUrl;

            userEditForm.elements.wasteTypeId.value = tombolEdit.dataset.wasteTypeId || "";
            const method = tombolEdit.dataset.deliveryMethod || "self_delivery";
            userEditForm.querySelectorAll('[name="deliveryMethod"]').forEach((radio) => {
                radio.checked = radio.value === method;
            });
            userEditForm.elements.pickupAddress.value = tombolEdit.dataset.pickupAddress || "";
            perbaruiAlamatEdit();
            userEditDialog.showModal();
        }
    });

    document
        .querySelector("[data-user-waste-types-close]")
        ?.addEventListener("click", () => wasteTypesDialog?.close());

    wasteTypesDialog?.addEventListener("click", (event) => {
        if (event.target === wasteTypesDialog) wasteTypesDialog.close();
    });

    if (historyBody) {
        aturScrollRiwayat();
        window.addEventListener("resize", aturScrollRiwayat);
    }
})();
