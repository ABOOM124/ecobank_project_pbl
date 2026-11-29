/**
 * Skrip halaman Penarikan Saldo (digunakan oleh pengguna dan admin).
 * - Mode pengguna (`user-withdrawals`): form pengajuan penarikan, ringkasan saldo real-time,
 *   tombol nominal cepat, pembatalan permintaan pending, dan auto-refresh.
 * - Mode admin (`withdrawal-admin`): tabel permintaan penarikan, filter status,
 *   serta aksi setujui, tolak, dan tandai dana sudah dikirim.
 */
(() => {
    "use strict";

    const { apiRequest, escapeHtml, formatRupiah, formatTanggalJam } = window.EcoBank;

    const feedback = document.querySelector("[data-withdrawal-feedback]");
    // Menampilkan atau menyembunyikan pesan umpan balik (sukses/error).
    const setFeedback = (pesan, sukses = false) => {
        if (!feedback) return;
        feedback.hidden = !pesan;
        feedback.textContent = pesan;
        feedback.classList.toggle("is-success", sukses);
    };

    // Pemetaan kode status penarikan dari API ke label bahasa Indonesia.
    const labelStatus = {
        pending: "Menunggu pemeriksaan",
        approved: "Disetujui · menunggu transfer",
        paid: "Dana sudah dikirim",
        rejected: "Ditolak",
        cancelled: "Dibatalkan",
    };

    // Merender daftar riwayat penarikan pada tampilan pengguna dan membatasi tinggi scroll 5 item.
    const renderRiwayat = (daftar) => {
        const list = document.querySelector("[data-withdrawal-history]");
        if (!list) return;

        list.classList.toggle("is-scrollable", daftar.length > 5);
        list.style.removeProperty("max-height");
        list.innerHTML = daftar.length
            ? daftar
                  .map(
                      (item) => `<article class="withdrawal-history-item">
                          <div class="withdrawal-history-main">
                              <strong>${escapeHtml(item.code)} · ${formatRupiah(item.amount)}</strong>
                              <small>${escapeHtml(item.payoutBank)} · ${escapeHtml(item.accountNumber)} · ${escapeHtml(item.accountName)}</small>
                              <time>${escapeHtml(formatTanggalJam(item.createdAt))}</time>
                              ${item.rejectionReason ? `<small class="withdrawal-reason">Alasan: ${escapeHtml(item.rejectionReason)}</small>` : ""}
                              ${item.transferReference ? `<small>Referensi transfer: ${escapeHtml(item.transferReference)}</small>` : ""}
                          </div>
                          <div class="withdrawal-history-status">
                              <span class="withdrawal-status status-${escapeHtml(item.status)}">${escapeHtml(labelStatus[item.status] || item.status)}</span>
                              ${item.status === "pending" && document.body.dataset.page === "user-withdrawals" ? `<button class="text-link" type="button" data-cancel-withdrawal="${Number(item.id)}">Batalkan permintaan</button>` : ""}
                          </div>
                      </article>`,
                  )
                  .join("")
            : '<p class="inline-notice">Belum ada permintaan penarikan.</p>';

        if (list.classList.contains("is-scrollable")) {
            const limaItem = Array.from(list.querySelectorAll(".withdrawal-history-item")).slice(0, 5);
            const tinggi = limaItem.reduce((total, el) => total + el.getBoundingClientRect().height, 0);
            list.style.maxHeight = `${Math.ceil(tinggi)}px`;
        }
    };

    // ===== MODE PENGGUNA: Pengajuan & Riwayat Penarikan =====
    if (document.body.dataset.page === "user-withdrawals") {
        const form = document.querySelector("[data-withdrawal-form]");
        const amountInput = form?.elements.namedItem("amount");
        const bankInput = form?.elements.namedItem("payoutBank");
        const numberInput = form?.elements.namedItem("accountNumber");
        const nameInput = form?.elements.namedItem("accountName");
        const availableEl = document.querySelector("[data-withdrawal-balance]");
        const minimumEl = document.querySelector("[data-withdrawal-minimum]");

        let saldoTersedia = 0;
        let nominalMinimal = 5000;
        let sedangMemuat = false;

        // Memperbarui panel ringkasan (nominal, sisa saldo, rekening tujuan) secara langsung saat user mengetik.
        const renderRingkasan = () => {
            const nominal = Math.max(0, Number(amountInput?.value) || 0);
            document.querySelector("[data-withdrawal-summary-amount]").textContent = formatRupiah(nominal);
            document.querySelector("[data-withdrawal-summary-total]").textContent = formatRupiah(nominal);
            document.querySelector("[data-withdrawal-summary-remaining]").textContent = formatRupiah(
                Math.max(0, saldoTersedia - nominal),
            );

            const bank = bankInput?.value || "";
            const nomor = numberInput?.value.trim() || "";
            document.querySelector("[data-withdrawal-destination]").textContent = bank
                ? `${bank}${nomor ? ` · ${nomor}` : ""}`
                : "Belum dipilih";
            document.querySelector("[data-withdrawal-destination-name]").textContent =
                nameInput?.value.trim() || "";
        };

        // Memuat saldo tersedia, rekening tersimpan, dan daftar riwayat penarikan dari GET /api/withdrawals.
        const muatDataPengguna = async () => {
            if (sedangMemuat) return;
            sedangMemuat = true;

            try {
                const hasil = await apiRequest("/api/withdrawals");
                saldoTersedia = Number(hasil.summary.availableBalance) || 0;
                nominalMinimal = Number(hasil.summary.minimumAmount) || 5000;

                availableEl.textContent = formatRupiah(saldoTersedia);
                minimumEl.textContent = formatRupiah(nominalMinimal);
                amountInput.min = String(nominalMinimal);
                amountInput.max = String(saldoTersedia);

                const tersimpan = hasil.savedAccount;
                if (tersimpan?.bank && !bankInput.value) bankInput.value = tersimpan.bank;
                if (tersimpan?.accountNumber && !numberInput.value) numberInput.value = tersimpan.accountNumber;
                if (tersimpan?.accountName && !nameInput.value) nameInput.value = tersimpan.accountName;

                document.querySelectorAll("[data-withdrawal-quick]").forEach((btn) => {
                    if (btn.dataset.withdrawalQuick !== "all") {
                        btn.disabled = Number(btn.dataset.withdrawalQuick) > saldoTersedia;
                    }
                });
                document
                    .querySelectorAll("[data-withdrawal-all], [data-withdrawal-quick='all']")
                    .forEach((btn) => {
                        btn.disabled = saldoTersedia < nominalMinimal;
                    });

                const tombolSubmit = document.querySelector("[data-withdrawal-submit]");
                if (tombolSubmit) tombolSubmit.disabled = saldoTersedia < nominalMinimal;

                const hint = document.querySelector("[data-withdrawal-hint]");
                if (hint && saldoTersedia < nominalMinimal) {
                    hint.textContent = `Saldo tersedia belum mencapai minimal penarikan ${formatRupiah(nominalMinimal)}.`;
                }

                renderRiwayat(hasil.data);
                renderRingkasan();
            } catch (error) {
                setFeedback(error.message);
                const list = document.querySelector("[data-withdrawal-history]");
                if (list) list.innerHTML = `<p class="inline-notice">${escapeHtml(error.message)}</p>`;
                if (availableEl) availableEl.textContent = "Saldo tidak tersedia";
            } finally {
                sedangMemuat = false;
            }
        };

        [amountInput, bankInput, numberInput, nameInput].forEach((input) => {
            input?.addEventListener("input", renderRingkasan);
        });
        bankInput?.addEventListener("change", renderRingkasan);

        document.querySelectorAll("[data-withdrawal-quick]").forEach((btn) => {
            btn.addEventListener("click", () => {
                amountInput.value =
                    btn.dataset.withdrawalQuick === "all"
                        ? String(saldoTersedia)
                        : btn.dataset.withdrawalQuick;
                renderRingkasan();
            });
        });

        document.querySelector("[data-withdrawal-all]")?.addEventListener("click", () => {
            amountInput.value = String(saldoTersedia);
            renderRingkasan();
        });

        form?.addEventListener("submit", async (event) => {
            event.preventDefault();
            setFeedback("");
            const tombol = document.querySelector("[data-withdrawal-submit]");
            tombol.disabled = true;
            tombol.textContent = "Mengirim permintaan...";

            try {
                await apiRequest("/api/withdrawals", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({
                        amount: Number(amountInput.value),
                        payoutBank: bankInput.value,
                        accountNumber: numberInput.value.trim(),
                        accountName: nameInput.value.trim(),
                        saveAccount: form.elements.namedItem("saveAccount").checked,
                    }),
                });
                setFeedback(
                    "Permintaan penarikan terkirim. Saldo sudah ditahan sementara menunggu pemeriksaan admin.",
                    true,
                );
                amountInput.value = "";
                await muatDataPengguna();
            } catch (error) {
                setFeedback(error.message);
            } finally {
                tombol.textContent = "Ajukan penarikan";
                tombol.disabled = saldoTersedia < nominalMinimal;
            }
        });

        document
            .querySelector("[data-withdrawal-history]")
            ?.addEventListener("click", async (event) => {
                const btn = event.target.closest("[data-cancel-withdrawal]");
                if (!btn) return;
                if (!window.confirm("Batalkan permintaan penarikan ini? Saldo akan tersedia kembali.")) return;

                btn.disabled = true;
                try {
                    await apiRequest(
                        `/api/withdrawals/${Number(btn.dataset.cancelWithdrawal)}/cancel`,
                        { method: "POST" },
                    );
                    setFeedback("Permintaan dibatalkan. Saldo kembali tersedia.", true);
                    await muatDataPengguna();
                } catch (error) {
                    setFeedback(error.message);
                    btn.disabled = false;
                }
            });

        muatDataPengguna();
        window.addEventListener("focus", muatDataPengguna);
        document.addEventListener("visibilitychange", () => {
            if (!document.hidden) muatDataPengguna();
        });
        window.setInterval(() => {
            if (!document.hidden) muatDataPengguna();
        }, 30000);
    }

    // ===== MODE ADMIN: Verifikasi & Pencairan Penarikan =====
    if (document.body.dataset.page === "withdrawal-admin") {
        let daftarPenarikan = [];
        const filter = document.querySelector("[data-withdrawal-admin-filter]");
        const list = document.querySelector("[data-withdrawal-admin-list]");
        const count = document.querySelector("[data-withdrawal-admin-count]");
        let sedangMemuat = false;

        // Merender tabel penarikan admin sesuai status yang dipilih pada dropdown filter.
        const renderAdmin = () => {
            const statusDipilih = filter.value;
            const tampil = daftarPenarikan.filter(
                (item) => statusDipilih === "all" || item.status === statusDipilih,
            );
            count.textContent = `${tampil.length} dari ${daftarPenarikan.length} permintaan`;

            list.innerHTML = tampil.length
                ? tampil
                      .map(
                          (item) => `<tr>
                              <td><strong>${escapeHtml(item.code)}</strong><small>${escapeHtml(formatTanggalJam(item.createdAt))}</small></td>
                              <td>${escapeHtml(item.userName || "Anggota")}</td>
                              <td><strong>${formatRupiah(item.amount)}</strong></td>
                              <td><strong>${escapeHtml(item.payoutBank)} · ${escapeHtml(item.accountNumber)}</strong><small>${escapeHtml(item.accountName)}</small></td>
                              <td>
                                  <span class="withdrawal-status status-${escapeHtml(item.status)}">${escapeHtml(labelStatus[item.status] || item.status)}</span>
                                  ${item.rejectionReason ? `<small class="withdrawal-reason">${escapeHtml(item.rejectionReason)}</small>` : ""}
                                  ${item.transferReference ? `<small>Ref: ${escapeHtml(item.transferReference)}</small>` : ""}
                              </td>
                              <td class="withdrawal-admin-actions">
                                  ${item.status === "pending" ? `<button class="table-action" type="button" data-withdrawal-action="approve" data-withdrawal-id="${Number(item.id)}">Setujui</button><button class="table-action cancel" type="button" data-withdrawal-action="reject" data-withdrawal-id="${Number(item.id)}">Tolak</button>` : ""}
                                  ${item.status === "approved" ? `<button class="table-action" type="button" data-withdrawal-action="mark_paid" data-withdrawal-id="${Number(item.id)}">Tandai terkirim</button>` : ""}
                                  ${["paid", "rejected", "cancelled"].includes(item.status) ? "—" : ""}
                              </td>
                          </tr>`,
                      )
                      .join("")
                : '<tr><td colspan="6">Tidak ada permintaan dengan status ini.</td></tr>';
        };

        // Memuat seluruh permintaan penarikan anggota untuk dikelola admin.
        const muatDataAdmin = async () => {
            if (sedangMemuat) return;
            sedangMemuat = true;
            try {
                const hasil = await apiRequest("/api/withdrawals");
                daftarPenarikan = hasil.data;
                renderAdmin();
            } catch (error) {
                setFeedback(error.message);
                list.innerHTML = `<tr><td colspan="6">${escapeHtml(error.message)}</td></tr>`;
            } finally {
                sedangMemuat = false;
            }
        };

        filter?.addEventListener("change", renderAdmin);
        list?.addEventListener("click", async (event) => {
            const btn = event.target.closest("[data-withdrawal-action]");
            if (!btn) return;

            const action = btn.dataset.withdrawalAction;
            let reason;
            let reference;

            if (action === "reject") {
                reason = window.prompt("Masukkan alasan penolakan:");
                if (!reason?.trim()) return;
            }
            if (action === "mark_paid") {
                if (!window.confirm("Pastikan transfer sudah benar-benar dilakukan. Tandai dana sudah dikirim?")) return;
                reference = window.prompt("Nomor referensi transfer (opsional):") || "";
            }
            if (
                action === "approve" &&
                !window.confirm("Setujui penarikan ini? Saldo anggota tetap ditahan sampai transfer dikirim.")
            ) {
                return;
            }

            btn.disabled = true;
            try {
                await apiRequest(`/api/withdrawals/${Number(btn.dataset.withdrawalId)}`, {
                    method: "PUT",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({ action, reason, reference }),
                });
                setFeedback("Status penarikan berhasil diperbarui.", true);
                await muatDataAdmin();
            } catch (error) {
                setFeedback(error.message);
                btn.disabled = false;
            }
        });

        muatDataAdmin();
        window.addEventListener("focus", muatDataAdmin);
        document.addEventListener("visibilitychange", () => {
            if (!document.hidden) muatDataAdmin();
        });
        window.setInterval(() => {
            if (!document.hidden) muatDataAdmin();
        }, 30000);
    }
})();
