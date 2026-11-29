/**
 * Modul utilitas global EcoBank (`window.EcoBank`).
 * Menyediakan helper URL, CSRF, formatting angka/tanggal, wrapper fetch API,
 * serta handler global untuk menu mobile, dropdown profil, dan dialog logout.
 */
(() => {
    "use strict";

    // Base URL dari <meta name="base-url"> agar request API dan redirect aman di semua subfolder/route.
    const baseUrl = (
        document.querySelector('meta[name="base-url"]')?.content ?? ""
    ).replace(/\/+$/, "");

    // Formatter angka standar lokal Indonesia (tanpa desimal untuk rupiah, maks 2 desimal untuk berat kg).
    const formatAngkaRupiah = new Intl.NumberFormat("id-ID", {
        maximumFractionDigits: 0,
    });
    const formatAngkaBerat = new Intl.NumberFormat("id-ID", {
        maximumFractionDigits: 2,
    });

    // Menggabungkan path relatif dengan baseUrl aplikasi (melewati URL penuh http/https).
    const url = (path) => {
        if (/^https?:\/\//i.test(path)) return path;
        const cleanPath = path.startsWith("/") ? path : `/${path}`;
        return `${baseUrl}${cleanPath}`;
    };

    // Membaca token CSRF Laravel dari tag <meta name="csrf-token">.
    const csrfToken = () =>
        document.querySelector('meta[name="csrf-token"]')?.content ?? "";

    // Mencegah XSS dengan meng-escape karakter HTML khusus sebelum disisipkan ke innerHTML.
    const escapeHtml = (nilai) =>
        String(nilai ?? "").replace(/[&<>"']/g, (karakter) => ({
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#39;",
        })[karakter]);

    // Memformat angka menjadi teks mata uang Rupiah, misal "Rp 15.000".
    const formatRupiah = (nilai) =>
        `Rp ${formatAngkaRupiah.format(Number(nilai) || 0)}`;

    // Memformat angka berat menjadi satuan kilogram, misal "2,5 kg".
    const formatBerat = (nilai) =>
        `${formatAngkaBerat.format(Number(nilai) || 0)} kg`;

    // Memformat angka bulat dengan pemisah ribuan lokal Indonesia.
    const formatAngka = (nilai) =>
        formatAngkaRupiah.format(Number(nilai) || 0);

    // Memformat timestamp ISO/SQL menjadi tanggal dan jam lokal Indonesia.
    const formatTanggalJam = (nilai) => {
        if (!nilai) return "—";
        return new Intl.DateTimeFormat("id-ID", {
            dateStyle: "medium",
            timeStyle: "short",
        }).format(new Date(nilai));
    };

    // Mengambil maksimal 2 huruf inisial dari nama pengguna untuk avatar.
    const inisial = (nama) =>
        String(nama ?? "")
            .trim()
            .split(/\s+/)
            .slice(0, 2)
            .map((bagian) => bagian[0] || "")
            .join("")
            .toUpperCase() || "U";

    /**
     * Pembungkus fetch() standar untuk seluruh aplikasi.
     * Menangani CSRF token, header JSON, serta error non-JSON (misal 419/500 HTML) agar tidak melempar SyntaxError.
     */
    const apiRequest = async (path, options = {}) => {
        const response = await fetch(url(path), {
            credentials: "same-origin",
            cache: "no-store",
            ...options,
            headers: {
                Accept: "application/json",
                "X-CSRF-TOKEN": csrfToken(),
                ...(options.headers ?? {}),
            },
        });

        const tipeKonten = response.headers.get("content-type") || "";
        let hasil = null;

        if (tipeKonten.includes("application/json")) {
            hasil = await response.json();
        } else {
            const teks = await response.text();
            hasil = {
                error:
                    response.status === 419
                        ? "Sesi halaman kedaluwarsa. Muat ulang halaman lalu coba lagi."
                        : teks && teks.length < 200
                          ? teks
                          : "Server mengembalikan respons yang tidak dikenali.",
            };
        }

        if (!response.ok) {
            const error = new Error(
                hasil?.error || "Permintaan ke server gagal diproses.",
            );
            error.status = response.status;
            throw error;
        }

        return hasil;
    };

    // Mengubah status dan tahap (stage) transaksi dari server menjadi label bahasa Indonesia.
    const labelStatusTransaksi = (transaksi) => {
        if (transaksi.status === "approved") return "Disetujui";
        if (transaksi.status === "cancelled") return "Dibatalkan";

        const labelTahap = {
            requested: "Menunggu proses",
            pickup_confirmed: "Jemput dikonfirmasi",
            weighing: "Menunggu penimbangan",
            completed: "Selesai ditimbang",
            cancelled: "Dibatalkan",
        };

        return `Pending · ${labelTahap[transaksi.stage] ?? "Menunggu proses"}`;
    };

    // Memperbarui semua elemen badge penghitung transaksi pending di halaman.
    const perbaruiBadgePending = (jumlah) => {
        document
            .querySelectorAll("[data-pending-count], [data-pending-total]")
            .forEach((node) => {
                node.textContent = String(jumlah);
            });
        document.querySelectorAll("[data-pending-label]").forEach((node) => {
            node.textContent = `${jumlah} menunggu`;
        });
    };

    // Navigasi mobile (hamburger menu).
    document.querySelectorAll(".menu-toggle").forEach((button) => {
        button.addEventListener("click", () => {
            const header = button.closest("header");
            const nav = header?.querySelector("nav");
            if (!nav) return;

            const terbuka = nav.classList.toggle("is-open");
            button.setAttribute("aria-expanded", String(terbuka));

            if (terbuka) {
                header?.querySelector(".profile-dropdown")?.setAttribute("hidden", "");
                header
                    ?.querySelector("[data-profile-toggle]")
                    ?.setAttribute("aria-expanded", "false");
            }
        });
    });

    // Dropdown profil di header.
    document.querySelectorAll("[data-profile-toggle]").forEach((button) => {
        button.addEventListener("click", () => {
            const control = button.closest("[data-profile-control]");
            const dropdown = control?.querySelector(".profile-dropdown");
            if (!control || !dropdown) return;

            const akanTerbuka = dropdown.hidden;
            dropdown.hidden = !akanTerbuka;
            button.setAttribute("aria-expanded", String(akanTerbuka));

            if (akanTerbuka) {
                const header = control.closest("header");
                header?.querySelector(".app-nav")?.classList.remove("is-open");
                header
                    ?.querySelector(".menu-toggle")
                    ?.setAttribute("aria-expanded", "false");
            }
        });
    });

    // Tutup dropdown profil saat pengguna mengklik area di luar kontrol profil.
    document.addEventListener("click", (event) => {
        document.querySelectorAll("[data-profile-control]").forEach((control) => {
            if (control.contains(event.target)) return;
            const dropdown = control.querySelector(".profile-dropdown");
            const toggle = control.querySelector("[data-profile-toggle]");
            if (!dropdown || !toggle) return;
            dropdown.hidden = true;
            toggle.setAttribute("aria-expanded", "false");
        });
    });

    // Tutup dropdown profil saat tombol Escape ditekan dan kembalikan fokus ke tombol toggle.
    document.addEventListener("keydown", (event) => {
        if (event.key !== "Escape") return;
        document.querySelectorAll("[data-profile-control]").forEach((control) => {
            const dropdown = control.querySelector(".profile-dropdown");
            const button = control.querySelector("[data-profile-toggle]");
            if (!dropdown || !button || dropdown.hidden) return;
            dropdown.hidden = true;
            button.setAttribute("aria-expanded", "false");
            button.focus();
        });
    });

    // Dialog konfirmasi keluar akun (dibuat dinamis dan dikirim ke POST /api/auth).
    const tombolLogout = document.querySelectorAll("[data-profile-logout]");
    if (tombolLogout.length) {
        const dialogLogout = document.createElement("dialog");
        dialogLogout.className = "confirm-dialog logout-confirm-dialog";
        dialogLogout.setAttribute("aria-labelledby", "logout-confirm-title");
        dialogLogout.innerHTML = `
            <span class="confirm-icon danger" aria-hidden="true">!</span>
            <h2 id="logout-confirm-title">Yakin ingin keluar?</h2>
            <p>Anda perlu masuk kembali untuk mengakses akun EcoBank.</p>
            <div class="dialog-actions">
                <button class="button button-secondary" type="button" data-logout-cancel>Batal</button>
                <button class="button button-cancel" type="button" data-logout-confirm>Ya, keluar</button>
            </div>
        `;
        document.body.append(dialogLogout);

        let tombolDipilih = null;
        tombolLogout.forEach((button) => {
            button.addEventListener("click", (event) => {
                event.preventDefault();
                tombolDipilih = button;
                dialogLogout.showModal();
                dialogLogout.querySelector("[data-logout-cancel]").focus();
            });
        });

        dialogLogout
            .querySelector("[data-logout-cancel]")
            .addEventListener("click", () => {
                tombolDipilih = null;
                dialogLogout.close();
            });

        dialogLogout
            .querySelector("[data-logout-confirm]")
            .addEventListener("click", async (event) => {
                if (!tombolDipilih) return;

                const tombol = tombolDipilih;
                const control = tombol.closest("[data-profile-control]");
                const feedback = control?.querySelector("[data-profile-feedback]");
                const tombolKonfirmasi = event.currentTarget;

                tombolKonfirmasi.disabled = true;
                tombol.disabled = true;

                try {
                    await apiRequest("/api/auth", {
                        method: "POST",
                        headers: { "Content-Type": "application/json" },
                        body: JSON.stringify({ action: "logout" }),
                    });
                    window.location.assign(
                        tombol.dataset.logoutTarget || url("/masuk"),
                    );
                } catch (error) {
                    if (feedback) {
                        feedback.hidden = false;
                        feedback.textContent = error.message;
                    }
                    tombol.disabled = false;
                    tombolKonfirmasi.disabled = false;
                    dialogLogout.close();
                    tombolDipilih = null;
                }
            });
    }

    // Ekspos utilitas ke global agar bisa digunakan oleh skrip halaman lain.
    window.EcoBank = {
        url,
        apiRequest,
        escapeHtml,
        formatRupiah,
        formatBerat,
        formatAngka,
        formatTanggalJam,
        inisial,
        labelStatusTransaksi,
        perbaruiBadgePending,
    };
})();
