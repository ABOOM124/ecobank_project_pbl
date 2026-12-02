/**
 * Interaksi UI ringan halaman Riwayat Transaksi Admin.
 * Membuka modal rincian jenis sampah berdasarkan data JSON pada atribut
 * `data-history-waste-types` menggunakan DOM API (tanpa innerHTML).
 */
(() => {
    "use strict";

    const { formatBerat, formatRupiah } = window.EcoBank;
    const dialog = document.querySelector("[data-history-waste-types-dialog]");
    if (!dialog) return;

    const summary = dialog.querySelector("[data-history-waste-types-summary]");
    const list = dialog.querySelector("[data-history-waste-types-list]");

    document.addEventListener("click", (event) => {
        const button = event.target.closest("[data-history-waste-types]");
        if (!button || !summary || !list) return;

        let items;
        try {
            items = JSON.parse(button.dataset.historyWasteTypes || "[]");
        } catch {
            summary.textContent = "Rincian jenis sampah tidak dapat dibaca.";
            list.replaceChildren();
            dialog.showModal();
            return;
        }

        if (!Array.isArray(items)) return;

        const kodeTransaksi =
            button.closest("tr")?.querySelector("td")?.textContent?.trim() ?? "";
        summary.textContent = `${kodeTransaksi} · ${items.length} jenis sampah`;

        list.replaceChildren();
        items.forEach((item) => {
            const li = document.createElement("li");
            const span = document.createElement("span");
            const strong = document.createElement("strong");
            strong.textContent = item.name;

            const small = document.createElement("small");
            const berat = Number(item.weight) > 0 ? formatBerat(item.weight) : "Belum ditimbang";
            small.textContent = `${item.category} · ${berat} · ${formatRupiah(item.unitPrice)}/kg`;

            const nilai = document.createElement("b");
            nilai.textContent = formatRupiah(item.value);

            span.append(strong, small);
            li.append(span, nilai);
            list.append(li);
        });

        dialog.showModal();
    });

    dialog
        .querySelector("[data-history-waste-types-close]")
        ?.addEventListener("click", () => dialog.close());

    dialog.addEventListener("click", (event) => {
        if (event.target === dialog) dialog.close();
    });
})();
