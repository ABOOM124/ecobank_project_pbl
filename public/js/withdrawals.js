/**
 * Interaksi UI ringan halaman Penarikan Saldo (pengguna dan admin).
 * - Pengguna: tombol nominal cepat, pratinjau ringkasan penarikan, dan scroll riwayat.
 * - Admin: buka/tutup modal tolak penarikan dan modal tandai dana terkirim.
 * Tanpa fetch API maupun innerHTML.
 */
(() => {
    "use strict";

    const { formatRupiah } = window.EcoBank;

    // ===== MODE PENGGUNA =====
    if (document.body.dataset.page === "user-withdrawals") {
        const form = document.querySelector("[data-withdrawal-form]");
        const saldoTersedia = Number(form?.dataset.availableBalance) || 0;
        const amountInput = form?.elements.namedItem("amount");
        const bankInput = form?.elements.namedItem("payoutBank");
        const numberInput = form?.elements.namedItem("accountNumber");
        const nameInput = form?.elements.namedItem("accountName");

        const renderRingkasan = () => {
            const nominal = Math.max(0, Number(amountInput?.value) || 0);
            const elAmount = document.querySelector("[data-withdrawal-summary-amount]");
            const elTotal = document.querySelector("[data-withdrawal-summary-total]");
            const elRemaining = document.querySelector("[data-withdrawal-summary-remaining]");
            const elDest = document.querySelector("[data-withdrawal-destination]");
            const elDestName = document.querySelector("[data-withdrawal-destination-name]");

            if (elAmount) elAmount.textContent = formatRupiah(nominal);
            if (elTotal) elTotal.textContent = formatRupiah(nominal);
            if (elRemaining) {
                elRemaining.textContent = formatRupiah(Math.max(0, saldoTersedia - nominal));
            }

            const bank = bankInput?.value || "";
            const nomor = numberInput?.value.trim() || "";
            if (elDest) {
                elDest.textContent = bank
                    ? `${bank}${nomor ? ` · ${nomor}` : ""}`
                    : "Belum dipilih";
            }
            if (elDestName) elDestName.textContent = nameInput?.value.trim() || "";
        };

        [amountInput, bankInput, numberInput, nameInput].forEach((input) => {
            input?.addEventListener("input", renderRingkasan);
        });
        bankInput?.addEventListener("change", renderRingkasan);

        document.querySelectorAll("[data-withdrawal-quick]").forEach((btn) => {
            btn.addEventListener("click", () => {
                if (!amountInput) return;
                amountInput.value =
                    btn.dataset.withdrawalQuick === "all"
                        ? String(saldoTersedia)
                        : btn.dataset.withdrawalQuick;
                renderRingkasan();
            });
        });

        document.querySelector("[data-withdrawal-all]")?.addEventListener("click", () => {
            if (!amountInput) return;
            amountInput.value = String(saldoTersedia);
            renderRingkasan();
        });

        // Batasi tinggi scroll riwayat jika lebih dari 5 item.
        const list = document.querySelector("[data-withdrawal-history]");
        const aturScroll = () => {
            if (!list) return;
            const items = Array.from(list.querySelectorAll(".withdrawal-history-item"));
            list.classList.toggle("is-scrollable", items.length > 5);
            list.style.removeProperty("max-height");
            if (items.length > 5) {
                const tinggi = items
                    .slice(0, 5)
                    .reduce((total, el) => total + el.getBoundingClientRect().height, 0);
                list.style.maxHeight = `${Math.ceil(tinggi)}px`;
            }
        };

        renderRingkasan();
        aturScroll();
        window.addEventListener("resize", aturScroll);
    }

    // ===== MODE ADMIN =====
    if (document.body.dataset.page === "withdrawal-admin") {
        const rejectDialog = document.querySelector("[data-withdrawal-reject-dialog]");
        const rejectForm = rejectDialog?.querySelector("form");
        const paidDialog = document.querySelector("[data-withdrawal-paid-dialog]");
        const paidForm = paidDialog?.querySelector("form");

        document.addEventListener("click", (event) => {
            const rejectBtn = event.target.closest("[data-open-reject-withdrawal]");
            if (rejectBtn && rejectDialog && rejectForm) {
                rejectForm.action = rejectBtn.dataset.actionUrl || "";
                rejectForm.reset();
                const copy = rejectDialog.querySelector("[data-reject-copy]");
                if (copy) copy.textContent = rejectBtn.dataset.copy || "";
                rejectDialog.showModal();
                rejectForm.elements.reason?.focus();
                return;
            }

            const paidBtn = event.target.closest("[data-open-paid-withdrawal]");
            if (paidBtn && paidDialog && paidForm) {
                paidForm.action = paidBtn.dataset.actionUrl || "";
                paidForm.reset();
                const copy = paidDialog.querySelector("[data-paid-copy]");
                if (copy) copy.textContent = paidBtn.dataset.copy || "";
                paidDialog.showModal();
                paidForm.elements.reference?.focus();
            }
        });

        rejectDialog?.querySelector("[data-dialog-close]")?.addEventListener("click", () => {
            rejectDialog.close();
        });
        paidDialog?.querySelector("[data-dialog-close]")?.addEventListener("click", () => {
            paidDialog.close();
        });

        [rejectDialog, paidDialog].forEach((dialog) => {
            dialog?.addEventListener("click", (event) => {
                if (event.target === dialog) dialog.close();
            });
        });
    }
})();
