/**
 * Interaksi UI ringan halaman Antrian Transaksi Admin.
 * Hanya mengelola buka/tutup modal pembatalan, modal input berat aktual,
 * dan modal rincian jenis sampah menggunakan DOM API tanpa fetch maupun innerHTML.
 */
(() => {
    "use strict";

    const { formatBerat, formatRupiah } = window.EcoBank;

    const confirmationDialog = document.querySelector("[data-confirm-dialog]");
    const confirmationForm = document.querySelector("[data-confirm-form]");
    const weighingDialog = document.querySelector("[data-weigh-dialog]");
    const weighingForm = document.querySelector("[data-weigh-form]");
    const wasteTypesDialog = document.querySelector("[data-waste-types-dialog]");

    // Membangun daftar input berat aktual untuk setiap jenis sampah dalam transaksi.
    const isiInputTimbang = (container, items) => {
        container.replaceChildren();
        items.forEach((item) => {
            const label = document.createElement("label");
            label.append(
                document.createTextNode(`${item.nama} · ${formatRupiah(item.hargaSatuan)}/kg`),
            );

            const input = document.createElement("input");
            input.type = "number";
            input.lang = "en";
            input.inputMode = "decimal";
            input.name = `actualWeights[${Number(item.idDetail)}]`;
            input.min = "1";
            input.max = "10000";
            input.step = "0.01";
            input.placeholder = "Min. 1 kg (contoh: 5.2 atau 3.9)";
            input.required = true;

            label.append(input);
            container.append(label);
        });
    };

    // Membangun daftar rincian jenis sampah pada modal detail.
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

    document.addEventListener("click", (event) => {
        const tombolLihat = event.target.closest("[data-view-waste-types]");
        if (tombolLihat && wasteTypesDialog) {
            const summary = wasteTypesDialog.querySelector("[data-waste-types-summary]");
            const list = wasteTypesDialog.querySelector("[data-waste-types-list]");
            if (!summary || !list) return;

            try {
                const items = JSON.parse(tombolLihat.dataset.wasteTypesItems || "[]");
                summary.textContent = tombolLihat.dataset.wasteTypesSummary || `${items.length} jenis sampah`;
                isiDaftarRincian(list, Array.isArray(items) ? items : [], tombolLihat.dataset.wasteTypesStatus || "");
            } catch {
                summary.textContent = "Rincian jenis sampah tidak dapat dibaca.";
                list.replaceChildren();
            }

            wasteTypesDialog.showModal();
            return;
        }

        const tombolTimbang = event.target.closest("[data-open-weigh]");
        if (tombolTimbang && weighingDialog && weighingForm) {
            weighingForm.action = tombolTimbang.dataset.actionUrl || "";
            const summary = weighingDialog.querySelector("[data-weigh-summary]");
            const container = weighingDialog.querySelector("[data-weigh-items]");
            if (summary) summary.textContent = tombolTimbang.dataset.weighSummary || "";

            try {
                const items = JSON.parse(tombolTimbang.dataset.weighItems || "[]");
                if (container) isiInputTimbang(container, Array.isArray(items) ? items : []);
            } catch {
                container?.replaceChildren();
            }

            weighingDialog.showModal();
            container?.querySelector("input")?.focus();
            return;
        }

        const tombolBatal = event.target.closest("[data-open-cancel]");
        if (tombolBatal && confirmationDialog && confirmationForm) {
            confirmationForm.action = tombolBatal.dataset.actionUrl || "";
            const copy = confirmationDialog.querySelector("[data-confirm-copy]");
            if (copy) copy.textContent = tombolBatal.dataset.confirmCopy || "";
            confirmationDialog.showModal();
        }
    });

    document.querySelector("[data-confirm-cancel]")?.addEventListener("click", () => {
        confirmationDialog?.close();
    });
    document.querySelector("[data-weigh-cancel]")?.addEventListener("click", () => {
        weighingDialog?.close();
    });
    document.querySelector("[data-waste-types-close]")?.addEventListener("click", () => {
        wasteTypesDialog?.close();
    });

    [confirmationDialog, weighingDialog, wasteTypesDialog].forEach((dialog) => {
        dialog?.addEventListener("click", (event) => {
            if (event.target === dialog) dialog.close();
        });
    });
})();
