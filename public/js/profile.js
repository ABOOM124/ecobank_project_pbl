/**
 * Interaksi UI ringan halaman Profil (buka/tutup dialog edit profil).
 */
(() => {
    "use strict";

    const dialog = document.querySelector("[data-profile-edit-dialog]");
    const form = document.querySelector("[data-profile-form]");
    if (!dialog || !form) return;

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

    dialog.addEventListener("click", (event) => {
        if (event.target === dialog) dialog.close();
    });

    if (dialog.dataset.openOnLoad === "true") {
        dialog.showModal();
    }
})();
