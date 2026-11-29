/**
 * Skrip halaman Antrian Transaksi & Laporan Bulanan (Admin).
 * Mengelola daftar antrian setoran pending (pencarian, filter tahap & kategori),
 * proses verifikasi bertahap (konfirmasi jemput -> mulai timbang -> simpan berat aktual -> selesai/batal),
 * serta ringkasan statistik dan peringkat material bulanan.
 */
(() => {
    "use strict";

    const {
        apiRequest,
        escapeHtml,
        formatAngka,
        formatBerat,
        formatRupiah,
        labelStatusTransaksi,
        perbaruiBadgePending,
    } = window.EcoBank;

    const transactionRows = document.querySelector("[data-transaction-rows]");
    const confirmationDialog = document.querySelector("[data-confirm-dialog]");
    const weighingDialog = document.querySelector("[data-weigh-dialog]");
    const weighingForm = document.querySelector("[data-weigh-form]");
    const wasteTypesDialog = document.querySelector("[data-waste-types-dialog]");
    const feedback = document.querySelector("[data-transaction-feedback]");

    let daftarTransaksi = [];
    // Menyimpan konteks transaksi & aksi yang sedang dikonfirmasi pada dialog modal.
    let aksiTertunda = null;

    const tampilkanFeedback = (pesan) => {
        if (!feedback) return;
        feedback.hidden = !pesan;
        feedback.textContent = pesan;
    };

    const bulanDipilih = () =>
        document.querySelector("[data-report-month]")?.value ?? "";

    // Menghitung dan memperbarui metrik ringkasan bulanan (total transaksi, pending, berat & nilai disetujui).
    const perbaruiRingkasanBulan = () => {
        const bulan = bulanDipilih();
        const transaksiBulan = bulan
            ? daftarTransaksi.filter((item) => item.month === bulan)
            : daftarTransaksi;

        const disetujui = transaksiBulan.filter((item) => item.status === "approved");
        const menunggu = transaksiBulan.filter((item) => item.status === "pending");

        const elCount = document.querySelector("[data-report-transaction-count]");
        const elPending = document.querySelector("[data-report-pending-count]");
        const elWeight = document.querySelector("[data-report-approved-weight]");
        const elValue = document.querySelector("[data-report-approved-value]");

        if (elCount) elCount.textContent = formatAngka(transaksiBulan.length);
        if (elPending) elPending.textContent = formatAngka(menunggu.length);
        if (elWeight) {
            const totalBerat = disetujui.reduce(
                (total, item) => total + Number(item.weight),
                0,
            );
            elWeight.textContent = totalBerat.toLocaleString("id-ID", {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
        }
        if (elValue) {
            const totalNilai = disetujui.reduce(
                (total, item) => total + Number(item.value),
                0,
            );
            elValue.textContent = formatRupiah(totalNilai);
        }
    };

    // Menampilkan 3 aktivitas transaksi terbaru pada bulan yang sedang dipilih.
    const renderAktivitasBulan = () => {
        const bulan = bulanDipilih();
        const transaksiBulan = bulan
            ? daftarTransaksi.filter((item) => item.month === bulan)
            : daftarTransaksi;

        document.querySelectorAll("[data-recent-transactions]").forEach((list) => {
            list.innerHTML = transaksiBulan.length
                ? transaksiBulan
                      .slice(0, 3)
                      .map((transaksi) => {
                          const disetujui = transaksi.status === "approved";
                          const teksBerat =
                              Number(transaksi.weight) > 0
                                  ? formatBerat(transaksi.weight)
                                  : "Belum ditimbang";
                          const teksNilai = disetujui
                              ? `<b class="amount-positive">+ ${formatRupiah(transaksi.value)}</b>`
                              : `<b>${escapeHtml(labelStatusTransaksi(transaksi))}</b>`;

                          return `<div class="recent-row">
                              <span class="recent-icon">♻</span>
                              <strong>${escapeHtml(transaksi.detail)}</strong>
                              <small>${escapeHtml(transaksi.name)} · ${teksBerat}</small>
                              <time>${escapeHtml(transaksi.date)}</time>
                              ${teksNilai}
                          </div>`;
                      })
                      .join("")
                : `<p class="inline-notice">${daftarTransaksi.length ? "Tidak ada transaksi pada bulan yang dipilih." : "Belum ada transaksi tercatat."}</p>`;
        });
    };

    // Merender tabel antrian transaksi pending sesuai kata kunci, tahap, dan kategori yang dipilih.
    const renderAntrian = () => {
        if (!transactionRows) return;

        const kataKunci = (
            document.querySelector("[data-transaction-search]")?.value ?? ""
        )
            .trim()
            .toLocaleLowerCase("id");
        const filterTahap =
            document.querySelector("[data-stage-filter]")?.value ?? "all";
        const filterKategori =
            document.querySelector("[data-type-filter]")?.value ?? "all";

        // Antrian admin menampilkan SEMUA setoran yang masih pending (lintas bulan agar tidak hilang di awal bulan baru).
        const antrianAktif = daftarTransaksi.filter(
            (transaksi) => transaksi.status === "pending",
        );

        const hasilFilter = antrianAktif.filter((transaksi) => {
            const cocokKata = `${transaksi.name} ${transaksi.id} ${transaksi.waste} ${transaksi.detail}`
                .toLocaleLowerCase("id")
                .includes(kataKunci);
            const cocokTahap =
                filterTahap === "all" || transaksi.stage === filterTahap;
            const cocokKategori =
                filterKategori === "all" ||
                transaksi.wasteCategories.includes(filterKategori);

            return cocokKata && cocokTahap && cocokKategori;
        });

        transactionRows.innerHTML = hasilFilter
            .map((transaksi) => {
                const tombolAksi =
                    transaksi.stage === "weighing"
                        ? ["finalize_weighing", "Konfirmasi berat"]
                        : transaksi.deliveryMethod === "pickup" &&
                            transaksi.stage === "requested"
                          ? ["confirm_pickup", "Konfirmasi jemput"]
                          : ["start_weighing", "Mulai timbang"];

                const infoMetode =
                    transaksi.deliveryMethod === "pickup"
                        ? `<strong>Jemput</strong><small>${escapeHtml(transaksi.pickupAddress || "Alamat belum diisi")}</small><small>${escapeHtml(transaksi.userPhone || transaksi.userDistrict || "")}</small>`
                        : "<strong>Antar mandiri</strong>";

                const teksBerat =
                    Number(transaksi.weight) > 0
                        ? formatBerat(transaksi.weight)
                        : "Belum ditimbang";

                const teksNilai =
                    Number(transaksi.weight) > 0
                        ? `Estimasi ${formatRupiah(transaksi.value)}`
                        : "Menunggu timbang";

                return `<tr>
                    <td>
                        <div class="user-cell">
                            <span class="user-avatar">${escapeHtml(transaksi.avatar || "♻")}</span>
                            <span>${escapeHtml(transaksi.name)}<small>${escapeHtml(transaksi.id)}</small></span>
                        </div>
                    </td>
                    <td><button class="table-action view-waste-types" type="button" data-view-waste-types="${Number(transaksi.dbId)}">Lihat jenis sampah</button></td>
                    <td class="transaction-service-cell">${infoMetode}</td>
                    <td>${teksBerat}</td>
                    <td>${teksNilai}</td>
                    <td>${escapeHtml(transaksi.date)}</td>
                    <td><span class="status-tag ${escapeHtml(transaksi.status)}">${escapeHtml(labelStatusTransaksi(transaksi))}</span></td>
                    <td>
                        <div class="table-actions">
                            <button class="table-action" type="button" data-transaction-action="${tombolAksi[0]}" data-transaction-id="${Number(transaksi.dbId)}">${tombolAksi[1]}</button>
                            <button class="table-action cancel" type="button" data-transaction-action="cancel" data-transaction-id="${Number(transaksi.dbId)}">Batalkan</button>
                        </div>
                    </td>
                </tr>`;
            })
            .join("");

        const emptyState = document.querySelector("[data-transactions-empty]");
        if (emptyState) emptyState.hidden = hasilFilter.length > 0;

        const count = document.querySelector("[data-transaction-count]");
        if (count) {
            count.textContent = `Menampilkan ${hasilFilter.length} dari ${antrianAktif.length} setoran yang belum selesai`;
        }

        perbaruiBadgePending(antrianAktif.length);
        perbaruiRingkasanBulan();
        renderAktivitasBulan();
    };

    // Mengirim aksi perubahan tahap/status transaksi ke PUT /api/transactions/{id} lalu memperbarui state lokal.
    const jalankanAksi = async (transaksi, action, actualWeights = null) => {
        const hasil = await apiRequest(`/api/transactions/${transaksi.dbId}`, {
            method: "PUT",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({
                action,
                ...(actualWeights ? { actualWeights } : {}),
            }),
        });

        const terbaru = hasil.data;
        const index = daftarTransaksi.findIndex(
            (item) => Number(item.dbId) === Number(terbaru.dbId),
        );
        if (index !== -1) {
            daftarTransaksi[index] = terbaru;
        }

        confirmationDialog?.close();
        weighingDialog?.close();
        aksiTertunda = null;

        const pesanSukses = {
            confirm_pickup: "Penjemputan dikonfirmasi. Setoran tetap berstatus pending.",
            start_weighing:
                "Penimbangan dimulai. Setoran tetap berstatus pending hingga berat aktual disimpan.",
            finalize_weighing:
                "Berat aktual tersimpan dan saldo pengguna sudah diperbarui.",
            cancel: "Setoran dibatalkan.",
        };
        tampilkanFeedback(pesanSukses[action] || "Status setoran diperbarui.");
        renderAntrian();
    };

    // Membuka dialog input berat aktual (finalize_weighing) atau dialog konfirmasi pembatalan (cancel).
    const bukaDialogAksi = (transaksi, action) => {
        aksiTertunda = { transaksi, action };

        if (action === "finalize_weighing") {
            document.querySelector("[data-weigh-summary]").textContent =
                `${transaksi.name} · timbang setiap jenis sampah secara terpisah.`;
            document.querySelector("[data-weigh-feedback]").textContent = "";

            const weighItems = document.querySelector("[data-weigh-items]");
            weighItems.innerHTML = transaksi.items
                .map(
                    (item) => `<label>${escapeHtml(item.name)} · ${formatRupiah(item.unitPrice)}/kg
                        <input type="number" min="0.01" max="10000" step="0.01" required data-actual-weight data-detail-id="${Number(item.detailId)}" />
                    </label>`,
                )
                .join("");

            weighingForm.reset();
            weighingDialog.showModal();
            weighItems.querySelector("input")?.focus();
            return;
        }

        if (!confirmationDialog) return;
        confirmationDialog.querySelector("[data-confirm-title]").textContent =
            "Batalkan setoran?";
        confirmationDialog.querySelector("[data-confirm-copy]").textContent =
            `Setoran ${transaksi.name} (${transaksi.code}) akan dibatalkan.`;
        confirmationDialog.showModal();
    };

    document.querySelector("[data-confirm-cancel]")?.addEventListener("click", () => {
        aksiTertunda = null;
        confirmationDialog?.close();
    });

    document
        .querySelector("[data-confirm-accept]")
        ?.addEventListener("click", async (event) => {
            if (!aksiTertunda) return;
            const tombol = event.currentTarget;
            tombol.disabled = true;
            try {
                await jalankanAksi(aksiTertunda.transaksi, aksiTertunda.action);
            } catch (error) {
                tampilkanFeedback(error.message);
            } finally {
                tombol.disabled = false;
            }
        });

    document.querySelector("[data-weigh-cancel]")?.addEventListener("click", () => {
        aksiTertunda = null;
        weighingDialog?.close();
    });

    weighingForm?.addEventListener("submit", async (event) => {
        event.preventDefault();
        if (!aksiTertunda) return;

        const tombol = weighingForm.querySelector('[type="submit"]');
        const pesanTimbang = document.querySelector("[data-weigh-feedback]");
        tombol.disabled = true;
        if (pesanTimbang) pesanTimbang.textContent = "";

        try {
            const actualWeights = Object.fromEntries(
                Array.from(
                    weighingForm.querySelectorAll("[data-actual-weight]"),
                    (input) => [input.dataset.detailId, input.value],
                ),
            );
            await jalankanAksi(
                aksiTertunda.transaksi,
                aksiTertunda.action,
                actualWeights,
            );
        } catch (error) {
            if (pesanTimbang) pesanTimbang.textContent = error.message;
        } finally {
            tombol.disabled = false;
        }
    });

    transactionRows?.addEventListener("click", (event) => {
        const tombolLihat = event.target.closest("[data-view-waste-types]");
        if (tombolLihat) {
            const transaksi = daftarTransaksi.find(
                (item) => Number(item.dbId) === Number(tombolLihat.dataset.viewWasteTypes),
            );
            if (!transaksi || !wasteTypesDialog) return;

            document.querySelector("[data-waste-types-summary]").textContent =
                `${transaksi.name} · ${transaksi.items.length} jenis sampah`;
            document.querySelector("[data-waste-types-list]").innerHTML = transaksi.items
                .map((item) => {
                    const berat =
                        Number(item.weight) > 0
                            ? formatBerat(item.weight)
                            : "Belum ditimbang";
                    const nilai =
                        transaksi.status === "approved"
                            ? formatRupiah(item.value)
                            : transaksi.status === "cancelled"
                              ? "—"
                              : Number(item.weight) > 0
                                ? `Estimasi ${formatRupiah(item.value)}`
                                : "Menunggu timbang";
                    return `<li>
                        <span><strong>${escapeHtml(item.name)}</strong><small>${escapeHtml(item.category)} · ${berat} · ${formatRupiah(item.unitPrice)}/kg</small></span>
                        <b>${nilai}</b>
                    </li>`;
                })
                .join("");

            wasteTypesDialog.showModal();
            return;
        }

        const tombol = event.target.closest("[data-transaction-action]");
        if (!tombol) return;

        const transaksi = daftarTransaksi.find(
            (item) => Number(item.dbId) === Number(tombol.dataset.transactionId),
        );
        if (!transaksi) return;

        const action = tombol.dataset.transactionAction;
        if (action === "finalize_weighing" || action === "cancel") {
            bukaDialogAksi(transaksi, action);
            return;
        }

        tombol.disabled = true;
        tombol.textContent = "Memproses...";
        jalankanAksi(transaksi, action)
            .catch((error) => tampilkanFeedback(error.message))
            .finally(() => {
                tombol.disabled = false;
            });
    });

    document
        .querySelector("[data-waste-types-close]")
        ?.addEventListener("click", () => wasteTypesDialog?.close());

    ["[data-transaction-search]", "[data-stage-filter]", "[data-type-filter]"].forEach(
        (selector) => {
            document
                .querySelector(selector)
                ?.addEventListener(
                    selector.includes("search") ? "input" : "change",
                    renderAntrian,
                );
        },
    );

    // Mengambil data seluruh transaksi saat halaman dimuat.
    const muatData = async () => {
        try {
            const hasil = await apiRequest("/api/transactions");
            daftarTransaksi = hasil.data;
            renderAntrian();
        } catch (error) {
            const count = document.querySelector("[data-transaction-count]");
            if (count) count.textContent = error.message;
        }
    };

    muatData();
})();
