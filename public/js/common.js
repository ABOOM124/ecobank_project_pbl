/**
 * Utilitas UI global EcoBank (`window.EcoBank`).
 * Hanya menangani interaksi antarmuka ringan: menu mobile, dropdown profil,
 * dialog konfirmasi keluar akun, konfirmasi submit form, dan format angka lokal.
 */
(() => {
    "use strict";

    const formatAngkaRupiah = new Intl.NumberFormat("id-ID", {
        maximumFractionDigits: 0,
    });
    const formatAngkaBerat = new Intl.NumberFormat("id-ID", {
        maximumFractionDigits: 2,
    });

    const formatRupiah = (nilai) =>
        `Rp ${formatAngkaRupiah.format(Number(nilai) || 0)}`;

    const formatBerat = (nilai) =>
        `${formatAngkaBerat.format(Number(nilai) || 0)} kg`;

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

    // Tutup dropdown profil saat mengklik di luar kontrol profil.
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

    // Tutup dropdown profil saat tombol Escape ditekan.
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

    // Dialog konfirmasi keluar akun (form POST /keluar standar di layouts/app.blade.php).
    const dialogLogout = document.querySelector("[data-logout-dialog]");
    if (dialogLogout) {
        document.querySelectorAll("[data-profile-logout]").forEach((button) => {
            button.addEventListener("click", (event) => {
                event.preventDefault();
                dialogLogout.showModal();
                dialogLogout.querySelector("[data-logout-cancel]")?.focus();
            });
        });

        dialogLogout
            .querySelector("[data-logout-cancel]")
            ?.addEventListener("click", () => dialogLogout.close());

        dialogLogout.addEventListener("click", (event) => {
            if (event.target === dialogLogout) dialogLogout.close();
        });
    }

    // Konfirmasi ringan untuk form HTML standar yang memiliki atribut `data-confirm-message`.
    document.addEventListener("submit", (event) => {
        const form = event.target.closest("form[data-confirm-message]");
        if (!form) return;

        const message = form.dataset.confirmMessage;
        if (message && !window.confirm(message)) {
            event.preventDefault();
        }
    });

    window.EcoBank = {
        formatRupiah,
        formatBerat,
    };
})();
