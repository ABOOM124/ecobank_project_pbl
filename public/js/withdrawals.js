/**
 * Interaksi UI ringan halaman Penarikan Saldo (pengguna dan admin).
 * - Pengguna: tombol nominal cepat, toggle opsi tunai (Cash) vs transfer,
 *   pratinjau ringkasan penarikan, dan scroll riwayat.
 * - Admin: buka/tutup modal tolak penarikan dan modal tandai dana terkirim/diserahkan tunai.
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
        const saveCheckbox = form?.elements.namedItem("saveAccount");

        const cashInfo = document.querySelector("[data-withdrawal-cash-info]");
        const accountWrap = document.querySelector("[data-withdrawal-account-wrap]");
        const saveWrap = document.querySelector("[data-withdrawal-save-wrap]");
        const nameLabel = document.querySelector("[data-account-name-label]");
        const nameHint = document.querySelector("[data-account-name-hint]");
        const noticeCopy = document.querySelector("[data-withdrawal-notice-copy]");
        const destLabel = document.querySelector("[data-withdrawal-destination-label]");

        const isCash = () => bankInput?.value === "Cash";

        // Menyesuaikan tampilan field nomor rekening dan label saat memilih Cash vs Bank/E-wallet.
        const perbaruiModeMetode = () => {
            const modeTunai = isCash();

            if (cashInfo) cashInfo.hidden = !modeTunai;
            if (accountWrap) accountWrap.hidden = modeTunai;
            if (saveWrap) saveWrap.hidden = modeTunai;

            if (numberInput) {
                numberInput.required = !modeTunai;
                if (!modeTunai && !numberInput.value && form?.dataset.savedAccountNumber) {
                    numberInput.value = form.dataset.savedAccountNumber;
                }
            }

            if (saveCheckbox && modeTunai) {
                saveCheckbox.checked = false;
            }

            if (nameLabel) {
                nameLabel.textContent = modeTunai
                    ? "Nama penerima tunai"
                    : "Nama pemilik rekening";
            }
            if (nameInput) {
                nameInput.placeholder = modeTunai
                    ? "Nama penerima saat mengambil tunai"
                    : "Nama sesuai rekening";
                if (modeTunai && !nameInput.value && form?.dataset.userName) {
                    nameInput.value = form.dataset.userName;
                } else if (!modeTunai && !nameInput.value && form?.dataset.savedAccountName) {
                    nameInput.value = form.dataset.savedAccountName;
                }
            }
            if (nameHint) {
                nameHint.textContent = modeTunai
                    ? "Pastikan nama sesuai dengan penerima yang akan mengambil dana tunai di Bank Sampah."
                    : "Pastikan nama sesuai dengan pemilik rekening agar penarikan tidak ditolak.";
            }
            if (noticeCopy) {
                noticeCopy.textContent = modeTunai
                    ? "Dana tunai dapat diambil di Bank Sampah setelah admin menyetujui permintaan penarikanmu."
                    : "Dana dikirim setelah admin menyetujui, maksimal 1×24 jam kerja. Kami kabari lewat status penarikan.";
            }
            if (destLabel) {
                destLabel.textContent = modeTunai ? "Metode pengambilan" : "Rekening tujuan";
            }
        };

        // Memperbarui pratinjau nominal, sisa saldo, dan tujuan pencairan di panel ringkasan kanan.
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
            const nama = nameInput?.value.trim() || "";

            if (isCash()) {
                if (elDest) elDest.textContent = "Cash · Ambil tunai di Bank Sampah";
                if (elDestName) elDestName.textContent = nama ? `Penerima: ${nama}` : "";
                return;
            }

            if (elDest) {
                elDest.textContent = bank
                    ? `${bank}${nomor ? ` · ${nomor}` : ""}`
                    : "Belum dipilih";
            }
            if (elDestName) elDestName.textContent = nama;
        };

        [amountInput, numberInput, nameInput].forEach((input) => {
            input?.addEventListener("input", renderRingkasan);
        });
        bankInput?.addEventListener("change", () => {
            perbaruiModeMetode();
            renderRingkasan();
        });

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

        perbaruiModeMetode();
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

        // Mengisi action dan keterangan modal Tolak atau Tandai Terkirim/Tunai sesuai baris yang diklik.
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
                const title = paidDialog.querySelector("[data-paid-title]");
                const copy = paidDialog.querySelector("[data-paid-copy]");
                const refLabel = paidDialog.querySelector("[data-paid-ref-label]");
                const submitBtn = paidDialog.querySelector("[data-paid-submit]");

                if (title && paidBtn.dataset.modalTitle) {
                    title.textContent = paidBtn.dataset.modalTitle;
                }
                if (copy) copy.textContent = paidBtn.dataset.copy || "";
                if (refLabel && paidBtn.dataset.referenceLabel) {
                    refLabel.textContent = paidBtn.dataset.referenceLabel;
                }
                if (paidForm.elements.reference && paidBtn.dataset.referencePlaceholder) {
                    paidForm.elements.reference.placeholder = paidBtn.dataset.referencePlaceholder;
                }
                if (submitBtn && paidBtn.dataset.submitLabel) {
                    submitBtn.textContent = paidBtn.dataset.submitLabel;
                }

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
