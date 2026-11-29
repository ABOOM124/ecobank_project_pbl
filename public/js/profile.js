/**
 * Skrip halaman Profil (digunakan baik oleh anggota maupun admin).
 * Mengelola modal edit profil, pembaruan data/password via PUT /api/profile,
 * serta memuat ringkasan statistik akun sesuai peran.
 */
(() => {
    "use strict";

    const { apiRequest, formatAngka, formatRupiah, inisial } = window.EcoBank;

    const form = document.querySelector("[data-profile-form]");
    const feedback = document.querySelector("[data-profile-status]");
    const dialog = document.querySelector("[data-profile-edit-dialog]");
    const dialogFeedback = document.querySelector("[data-profile-dialog-feedback]");
    if (!form || !feedback) return;

    const fields = form.elements;
    const role = document.body.dataset.accountRole || "pengguna";

    // Memperbarui textContent pada seluruh elemen yang cocok dengan selector.
    const setText = (selector, nilai) => {
        document.querySelectorAll(selector).forEach((el) => {
            el.textContent = nilai;
        });
    };

    // Menampilkan pesan error pada area status profil.
    const tampilkanError = (error) => {
        feedback.hidden = false;
        feedback.classList.remove("is-success");
        feedback.textContent = error.message;
    };

    // Membuka dialog edit profil dan memfokuskan input nama atau password sesuai tombol pemicu.
    document.querySelectorAll("[data-profile-edit-open]").forEach((button) => {
        button.addEventListener("click", () => {
            if (!dialog) return;
            dialog.showModal();
            if (button.hasAttribute("data-focus-password")) {
                document.querySelector("#profile-current-password")?.focus();
            } else {
                fields.name.focus();
            }
        });
    });

    // Tutup dialog saat pengguna mengklik area backdrop di luar kotak dialog.
    dialog?.addEventListener("click", (event) => {
        if (event.target === dialog) dialog.close();
    });

    // Memuat statistik ringkasan profil dari API sesuai peran (admin vs pengguna).
    const muatRingkasanPeran = async () => {
        try {
            if (role === "admin") {
                const hasil = await apiRequest("/api/dashboard");
                const summary = hasil.data;
                const jumlahPending = formatAngka(summary.pendingTransactions);

                setText("[data-admin-total-transactions]", formatAngka(summary.totalTransactions));
                setText("[data-admin-pending]", jumlahPending);
                setText("[data-pending-count]", jumlahPending);
                setText("[data-admin-weight]", Number(summary.totalWeight).toLocaleString("id-ID", { maximumFractionDigits: 2 }));
                setText("[data-admin-value]", formatRupiah(summary.totalValue));
                return;
            }

            const hasil = await apiRequest("/api/transactions");
            const saldo = Number(hasil.summary.balance);
            const berat = Number(hasil.summary.approvedWeight);
            const pending = Number(hasil.summary.pendingCount);

            setText("[data-user-profile-balance]", formatRupiah(saldo));
            setText("[data-user-profile-inline-balance]", formatRupiah(saldo));
            setText("[data-user-profile-weight]", Number(berat).toLocaleString("id-ID", { maximumFractionDigits: 2 }));
            setText("[data-user-profile-pending]", `${formatAngka(pending)} menunggu`);

            try {
                const ranking = await apiRequest("/api/rankings");
                const userSaatIni = ranking.data.currentUser;
                setText(
                    "[data-user-profile-rank]",
                    userSaatIni.rank ? `#${userSaatIni.rank}` : "—",
                );
            } catch {
                setText("[data-user-profile-rank]", "—");
            }
        } catch (error) {
            tampilkanError(error);
        }
    };

    // Handler submit form edit profil; menyertakan password hanya jika pengguna mengisinya.
    form.addEventListener("submit", async (event) => {
        event.preventDefault();
        const button = form.querySelector('[type="submit"]');
        const password = fields.password.value;

        button.disabled = true;
        button.textContent = "Menyimpan...";
        feedback.hidden = true;
        if (dialogFeedback) dialogFeedback.textContent = "";

        try {
            const hasil = await apiRequest("/api/profile", {
                method: "PUT",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    name: fields.name.value.trim(),
                    email: fields.email.value.trim(),
                    phone: fields.phone.value.trim(),
                    district: fields.district.value,
                    ...(password
                        ? {
                              password,
                              currentPassword: fields.currentPassword.value,
                          }
                        : {}),
                }),
            });

            // Sinkronkan tampilan profil dan header dengan data terbaru dari server.
            const user = hasil.data;
            setText("[data-profile-heading]", user.name);
            setText("[data-profile-email]", user.email);
            setText("[data-profile-avatar]", inisial(user.name));
            setText("[data-profile-district]", user.district);
            setText("[data-row-name]", `${user.name},`);
            setText("[data-row-email]", user.email);
            setText("[data-row-district]", user.district);
            setText("[data-profile-name]", user.name);
            setText("[data-profile-toggle]", inisial(user.name));

            fields.password.value = "";
            fields.currentPassword.value = "";
            feedback.hidden = false;
            feedback.classList.add("is-success");
            feedback.textContent = "Profil berhasil diperbarui.";
            dialog?.close();
        } catch (error) {
            tampilkanError(error);
            if (dialogFeedback) dialogFeedback.textContent = error.message;
        } finally {
            button.disabled = false;
            button.innerHTML = 'Simpan perubahan <span aria-hidden="true">→</span>';
        }
    });

    muatRingkasanPeran();
})();
