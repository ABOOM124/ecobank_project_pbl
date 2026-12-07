/**
 * Interaksi UI ringan halaman Profil (buka/tutup dialog edit profil).
 */
(() => {
    "use strict";

    const dialog = document.querySelector("[data-profile-edit-dialog]");
    const form = document.querySelector("[data-profile-form]");
    if (!dialog || !form) return;

    // Membuka dialog edit profil dan memfokuskan input nama atau password sesuai tombol pemicu.
    document.querySelectorAll("[data-profile-edit-open]").forEach((button) => {
        button.addEventListener("click", () => {
            dialog.showModal();
            if (button.hasAttribute("data-focus-password")) {
                document.querySelector("#profile-current-password")?.focus();
            } else {
                form.elements.name?.focus();
            }
        });
    });

    // Tutup dialog saat klik di luar kotak, dan buka kembali otomatis jika ada error validasi.
    dialog.addEventListener("click", (event) => {
        if (event.target === dialog) dialog.close();
    });

    if (dialog.dataset.openOnLoad === "true") {
        dialog.showModal();
    }
})();
