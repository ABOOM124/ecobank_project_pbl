(() => {
    "use strict";

    const { escapeHtml, formatBerat, formatRupiah } = window.EcoBank;
    const dialog = document.querySelector("[data-history-waste-types-dialog]");
    if (!dialog) return;

    const summary = dialog.querySelector("[data-history-waste-types-summary]");
    const list = dialog.querySelector("[data-history-waste-types-list]");

    document.addEventListener("click", (event) => {
        const button = event.target.closest("[data-history-waste-types]");
        if (!button || !summary || !list) return;

        let items;
        try {
            items = JSON.parse(button.dataset.historyWasteTypes);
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

        list.innerHTML = items
            .map(
                (item) => `<li>
                    <span><strong>${escapeHtml(item.name)}</strong><small>${escapeHtml(item.category)} · ${Number(item.weight) > 0 ? formatBerat(item.weight) : "Belum ditimbang"} · ${formatRupiah(item.unitPrice)}/kg</small></span>
                    <b>${formatRupiah(item.value)}</b>
                </li>`,
            )
            .join("");

        dialog.showModal();
    });

    dialog
        .querySelector("[data-history-waste-types-close]")
        ?.addEventListener("click", () => dialog.close());
})();
