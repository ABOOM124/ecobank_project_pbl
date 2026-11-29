/**
 * Skrip halaman Setor Sampah dan Riwayat Setoran Pengguna.
 * Mengelola daftar harga sampah, form pengajuan setoran baru (jemput/antar mandiri),
 * tabel riwayat setoran, modal rincian jenis sampah, serta aksi edit dan batalkan setoran.
 */
(() => {
    "use strict";

    const { apiRequest, escapeHtml, formatBerat, formatRupiah } = window.EcoBank;

    const statusEl = document.querySelector("[data-user-status]");
    const historyBody = document.querySelector(".user-history-list");
    const wasteTypesDialog = document.querySelector("[data-user-waste-types-dialog]");
    const userEditDialog = document.querySelector("[data-user-edit-dialog]");
    const userEditForm = document.querySelector("[data-user-edit-form]");

    // Cache daftar transaksi pengguna dan transaksi yang sedang dibuka pada modal edit.
    let transaksiPengguna = [];
    let transaksiDiedit = null;

    // Menampilkan notifikasi status di bagian atas halaman.
    const tampilkanStatus = (pesan) => {
        if (!statusEl) return;
        statusEl.hidden = false;
        statusEl.textContent = pesan;
    };

    // Mengubah status dan tahap (stage) setoran menjadi teks yang mudah dipahami pengguna.
    const labelStatus = (transaksi) => {
        if (transaksi.status === "approved") return "Selesai";
        if (transaksi.status === "cancelled") return "Dibatalkan";

        const labelTahap = {
            requested:
                transaksi.deliveryMethod === "pickup"
                    ? "Menunggu konfirmasi penjemputan"
                    : "Menunggu sampah diantar",
            pickup_confirmed: "Penjemputan dikonfirmasi",
            weighing: "Menunggu penimbangan",
        };

        return labelTahap[transaksi.stage] || "Menunggu proses";
    };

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

    // Merender tabel riwayat (atau daftar permintaan menunggu) beserta ringkasan berat, saldo, dan pending.
    const renderRiwayat = (daftar, ringkasan) => {
        if (historyBody) {
            const hanyaMenunggu = historyBody.hasAttribute("data-deposit-requests");
            const daftarTampil = hanyaMenunggu
                ? daftar.filter(
                      (t) =>
                          t.status === "pending" &&
                          (t.stage === "requested" ||
                              (t.deliveryMethod === "self_delivery" &&
                                  t.stage === "weighing")),
                  )
                : daftar;

            historyBody.innerHTML = daftarTampil.length
                ? daftarTampil
                      .map((transaksi) => {
                          const sudahDitimbang = Number(transaksi.weight) > 0;
                          const teksBerat = sudahDitimbang
                              ? formatBerat(transaksi.weight)
                              : "Belum ditimbang";
                          const teksNilai =
                              transaksi.status === "approved"
                                  ? formatRupiah(transaksi.value)
                                  : transaksi.status === "cancelled"
                                    ? "—"
                                    : sudahDitimbang
                                      ? `Estimasi ${formatRupiah(transaksi.value)}`
                                      : "Menunggu timbang";

                          const bisaEdit =
                              transaksi.items.length === 1 &&
                              transaksi.status === "pending" &&
                              transaksi.stage === "requested";
                          const bisaBatal =
                              transaksi.status === "pending" &&
                              (transaksi.stage === "requested" ||
                                  (transaksi.deliveryMethod === "self_delivery" &&
                                      transaksi.stage === "weighing"));

                          const tombolAksi = [
                              bisaEdit
                                  ? `<button class="table-action" type="button" data-user-transaction-action="edit" data-transaction-id="${Number(transaksi.dbId)}">Edit</button>`
                                  : "",
                              bisaBatal
                                  ? `<button class="table-action cancel" type="button" data-user-transaction-action="cancel" data-transaction-id="${Number(transaksi.dbId)}">Batal</button>`
                                  : "",
                          ].filter(Boolean);

                          return `<tr>
                              <td>${escapeHtml(transaksi.date)}</td>
                              <td><button class="table-action view-waste-types" type="button" data-user-view-waste-types="${Number(transaksi.dbId)}">Lihat jenis sampah</button><small>${escapeHtml(transaksi.id)}</small></td>
                              <td>${teksBerat}</td>
                              <td><span class="history-status status-${escapeHtml(transaksi.status)}">${labelStatus(transaksi)}</span></td>
                              <td>${teksNilai}</td>
                              <td>${tombolAksi.length ? `<div class="table-actions">${tombolAksi.join("")}</div>` : "—"}</td>
                          </tr>`;
                      })
                      .join("")
                : `<tr><td colspan="6">${hanyaMenunggu ? "Tidak ada setoran yang menunggu diproses." : "Belum ada setoran. Ajukan setoran pertamamu."}</td></tr>`;

            aturScrollRiwayat();
        }

        const elBerat = document.querySelector("[data-history-weight]");
        const elNilai = document.querySelector("[data-history-value]");
        const elPending = document.querySelector("[data-history-pending]");
        if (elBerat) elBerat.textContent = Number(ringkasan.approvedWeight).toLocaleString("id-ID", { maximumFractionDigits: 2 });
        if (elNilai) elNilai.textContent = formatRupiah(ringkasan.balance);
        if (elPending) elPending.textContent = `${Number(ringkasan.pendingCount)} setoran`;
    };

    // Mengambil daftar transaksi pengguna dari GET /api/transactions.
    const muatRiwayat = async () => {
        try {
            const hasil = await apiRequest("/api/transactions");
            transaksiPengguna = hasil.data;
            renderRiwayat(hasil.data, hasil.summary);
        } catch (error) {
            tampilkanStatus(error.message);
        }
    };

    // Mengambil daftar harga sampah aktif dari GET /api/prices untuk tabel harga, checkbox setor, dan dropdown edit.
    const muatHarga = async () => {
        const pesanHarga = document.querySelector("[data-user-price-status]");
        try {
            const hasil = await apiRequest("/api/prices");
            const daftarHarga = hasil.data;

            document.querySelectorAll("[data-user-price-list]").forEach((list) => {
                const items = daftarHarga.filter(
                    (item) => item.category === list.dataset.userPriceList,
                );
                list.innerHTML = items.length
                    ? items
                          .map(
                              (item) =>
                                  `<tr><td>${escapeHtml(item.name)}</td><td>${formatRupiah(item.price)}</td></tr>`,
                          )
                          .join("")
                    : '<tr><td colspan="2">Belum ada harga aktif.</td></tr>';
            });

            const depositTypes = document.querySelector("[data-deposit-types]");
            if (depositTypes) {
                depositTypes.innerHTML = daftarHarga
                    .map(
                        (item) =>
                            `<label class="waste-type-option"><input type="checkbox" name="wasteTypeIds" value="${Number(item.id)}" /><span><strong>${escapeHtml(item.name)}</strong><small>${formatRupiah(item.price)}/kg</small></span></label>`,
                    )
                    .join("");
            }

            const editSelect = document.querySelector("[data-user-edit-type]");
            if (editSelect) {
                editSelect.innerHTML = daftarHarga
                    .map(
                        (item) =>
                            `<option value="${Number(item.id)}">${escapeHtml(item.name)} · ${formatRupiah(item.price)}/kg</option>`,
                    )
                    .join("");
            }
        } catch (error) {
            if (pesanHarga) {
                pesanHarga.hidden = false;
                pesanHarga.textContent = error.message;
            }
        }
    };

    // Form pengajuan setoran baru (halaman Setor Sampah).
    const depositForm = document.querySelector("[data-deposit-form]");
    if (depositForm) {
        const depositTypes = depositForm.querySelector("[data-deposit-types]");
        const selectedLabel = document.querySelector("[data-deposit-selected]");
        const pickupWrap = document.querySelector("[data-pickup-address-wrap]");
        const pickupAddress = depositForm.elements.namedItem("pickupAddress");
        const deliveryMethod = depositForm.elements.namedItem("deliveryMethod");

        const perbaruiLabelPilihan = () => {
            const jumlah = depositTypes.querySelectorAll('[name="wasteTypeIds"]:checked').length;
            selectedLabel.textContent = jumlah ? `${jumlah} jenis dipilih` : "Pilih jenis sampah";
        };

        const perbaruiFieldJemput = () => {
            const perluJemput = deliveryMethod?.value === "pickup";
            if (pickupWrap) pickupWrap.hidden = !perluJemput;
            if (pickupAddress) pickupAddress.required = perluJemput;
        };

        depositTypes?.addEventListener("change", perbaruiLabelPilihan);

        document.querySelector("[data-waste-search]")?.addEventListener("input", (event) => {
            const kata = event.currentTarget.value.trim().toLocaleLowerCase("id");
            depositTypes.querySelectorAll(".waste-type-option").forEach((opsi) => {
                opsi.hidden = !opsi.textContent.toLocaleLowerCase("id").includes(kata);
            });
        });

        depositForm.querySelectorAll('[name="deliveryMethod"]').forEach((radio) => {
            radio.addEventListener("change", perbaruiFieldJemput);
        });
        perbaruiFieldJemput();

        depositForm.addEventListener("submit", async (event) => {
            event.preventDefault();
            const statusForm = document.querySelector("[data-deposit-status]");
            const tombol = depositForm.querySelector('[type="submit"]');
            const wasteTypeIds = Array.from(
                depositForm.querySelectorAll('[name="wasteTypeIds"]:checked'),
                (checkbox) => Number(checkbox.value),
            );

            if (!wasteTypeIds.length) {
                statusForm.textContent = "Pilih setidaknya satu jenis sampah.";
                return;
            }

            tombol.disabled = true;
            tombol.textContent = "Mengirim...";

            try {
                const hasil = await apiRequest("/api/transactions", {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify({
                        wasteTypeIds,
                        deliveryMethod: deliveryMethod?.value ?? "self_delivery",
                        pickupAddress: pickupAddress?.value.trim() ?? "",
                    }),
                });

                const transaksi = hasil.data;
                statusForm.textContent =
                    transaksi.deliveryMethod === "pickup"
                        ? `Permintaan ${transaksi.detail} tersimpan. Tunggu konfirmasi penjemputan dari pengurus.`
                        : `Permintaan ${transaksi.detail} tersimpan. Bawa sampah ke bank untuk penimbangan.`;

                depositForm.reset();
                perbaruiLabelPilihan();
                document.querySelector(".waste-type-picker").open = false;
                document.querySelector("[data-waste-search]").value = "";
                depositTypes.querySelectorAll(".waste-type-option").forEach((opsi) => {
                    opsi.hidden = false;
                });
                perbaruiFieldJemput();
                await muatRiwayat();
            } catch (error) {
                statusForm.textContent = error.message;
            } finally {
                tombol.disabled = false;
                tombol.innerHTML = 'Kirim permintaan <span aria-hidden="true">→</span>';
            }
        });
    }

    // Modal edit & batal setoran.
    const perbaruiAlamatEdit = () => {
        const metode = userEditForm?.elements.namedItem("deliveryMethod");
        const alamat = userEditForm?.elements.namedItem("pickupAddress");
        const alamatWrap = document.querySelector("[data-user-edit-address-wrap]");
        const perluJemput = metode?.value === "pickup";
        if (alamatWrap) alamatWrap.hidden = !perluJemput;
        if (alamat) alamat.required = perluJemput;
    };

    userEditForm?.querySelectorAll('[name="deliveryMethod"]').forEach((radio) => {
        radio.addEventListener("change", perbaruiAlamatEdit);
    });

    userEditForm?.addEventListener("submit", async (event) => {
        event.preventDefault();
        if (!transaksiDiedit) return;

        const tombol = userEditForm.querySelector('[type="submit"]');
        const feedbackEdit = document.querySelector("[data-user-edit-feedback]");
        tombol.disabled = true;
        if (feedbackEdit) feedbackEdit.textContent = "";

        try {
            await apiRequest(`/api/transactions/${transaksiDiedit.dbId}`, {
                method: "PUT",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    action: "edit",
                    wasteTypeId: Number(userEditForm.elements.wasteTypeId.value),
                    deliveryMethod: userEditForm.elements.deliveryMethod.value,
                    pickupAddress: userEditForm.elements.pickupAddress.value.trim(),
                }),
            });
            userEditDialog.close();
            transaksiDiedit = null;
            await muatRiwayat();
            tampilkanStatus("Perubahan setoran berhasil disimpan.");
        } catch (error) {
            if (feedbackEdit) feedbackEdit.textContent = error.message;
        } finally {
            tombol.disabled = false;
        }
    });

    document.querySelector("[data-user-edit-cancel]")?.addEventListener("click", () => {
        transaksiDiedit = null;
        userEditDialog?.close();
    });

    // Event delegation untuk tombol lihat rincian sampah, edit setoran, dan batalkan setoran.
    document.addEventListener("click", async (event) => {
        const tombolDetail = event.target.closest("[data-user-view-waste-types]");
        if (tombolDetail && wasteTypesDialog) {
            const transaksi = transaksiPengguna.find(
                (item) => Number(item.dbId) === Number(tombolDetail.dataset.userViewWasteTypes),
            );
            if (!transaksi) return;

            wasteTypesDialog.querySelector("[data-user-waste-types-summary]").textContent =
                `${transaksi.items.length} jenis sampah`;
            wasteTypesDialog.querySelector("[data-user-waste-types-list]").innerHTML =
                transaksi.items
                    .map(
                        (item) => `<li>
                            <span><strong>${escapeHtml(item.name)}</strong><small>${escapeHtml(item.category)} · ${Number(item.weight) > 0 ? formatBerat(item.weight) : "Belum ditimbang"} · ${formatRupiah(item.unitPrice)}/kg</small></span>
                            <b>${transaksi.status === "approved" ? formatRupiah(item.value) : transaksi.status === "cancelled" ? "—" : Number(item.weight) > 0 ? `Estimasi ${formatRupiah(item.value)}` : "Menunggu timbang"}</b>
                        </li>`,
                    )
                    .join("");
            wasteTypesDialog.showModal();
            return;
        }

        const tombolAksi = event.target.closest("[data-user-transaction-action]");
        if (!tombolAksi) return;

        const transaksi = transaksiPengguna.find(
            (item) => Number(item.dbId) === Number(tombolAksi.dataset.transactionId),
        );
        if (!transaksi) return;

        if (tombolAksi.dataset.userTransactionAction === "edit") {
            if (!userEditDialog || !userEditForm) return;
            transaksiDiedit = transaksi;
            userEditForm.elements.wasteTypeId.value = String(transaksi.wasteTypeId);
            userEditForm.elements.deliveryMethod.value = transaksi.deliveryMethod;
            userEditForm.elements.pickupAddress.value = transaksi.pickupAddress || "";
            perbaruiAlamatEdit();
            userEditDialog.showModal();
            return;
        }

        if (!window.confirm(`Batalkan setoran ${transaksi.id}?`)) return;
        tombolAksi.disabled = true;
        try {
            await apiRequest(`/api/transactions/${transaksi.dbId}`, {
                method: "PUT",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({ action: "cancel" }),
            });
            await muatRiwayat();
            tampilkanStatus("Setoran berhasil dibatalkan.");
        } catch (error) {
            tampilkanStatus(error.message);
            tombolAksi.disabled = false;
        }
    });

    document
        .querySelector("[data-user-waste-types-close]")
        ?.addEventListener("click", () => wasteTypesDialog?.close());

    // Inisialisasi pemuatan harga dan riwayat hanya jika elemen terkait ada di halaman saat ini.
    if (document.querySelector("[data-user-price-list], [data-deposit-types], [data-user-edit-type]")) {
        muatHarga();
    }
    if (historyBody) {
        muatRiwayat();
        window.addEventListener("resize", aturScrollRiwayat);
    }
})();
