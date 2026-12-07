/**
 * Interaksi UI ringan halaman autentikasi (Masuk & Daftar).
 * Mengatur perpindahan tab form login/register, validasi kecocokan konfirmasi password,
 * dan pesan bantuan lupa password tanpa memanggil API.
 */
(() => {
    "use strict";

    const shell = document.querySelector("[data-auth-shell]");
    if (!shell) return;

    const loginForm = document.querySelector('[data-auth-form="login"]');
    const registerForm = document.querySelector('[data-auth-form="register"]');
    const title = document.querySelector("[data-auth-title]");
    const subtitle = document.querySelector("[data-auth-subtitle]");
    const feedback = document.querySelector("[data-auth-feedback]");
    const switchCopy = document.querySelector("[data-auth-switch-copy]");

    // Mengganti tampilan antara tab form Masuk dan Daftar tanpa reload halaman.
    const aturMode = (mode) => {
        const modeDaftar = mode === "register";
        shell.dataset.mode = mode;
        loginForm.hidden = modeDaftar;
        registerForm.hidden = !modeDaftar;

        title.textContent = modeDaftar ? "Buat Akun EcoBank" : "Selamat Datang";
        subtitle.textContent = modeDaftar
            ? "Daftar untuk mulai mengelola setoranmu"
            : "Masuk ke akun EcoBank kamu";
        switchCopy.firstChild.textContent = modeDaftar
            ? "Sudah punya akun? "
            : "Belum punya akun? ";

        const tombolGanti = switchCopy.querySelector("[data-auth-switch]");
        tombolGanti.dataset.authSwitch = modeDaftar ? "login" : "register";
        tombolGanti.textContent = modeDaftar ? "Masuk sekarang" : "Daftar sekarang";

        feedback.textContent = "";
        feedback.classList.remove("is-success");
        document.title = `${modeDaftar ? "Daftar" : "Masuk"} — EcoBank`;
        (modeDaftar ? registerForm : loginForm)
            .querySelector('input:not([type="hidden"])')
            ?.focus();
    };

    document.querySelectorAll("[data-auth-switch]").forEach((button) => {
        button.addEventListener("click", () => aturMode(button.dataset.authSwitch));
    });

    // Memastikan konfirmasi password cocok di sisi browser sebelum form dikirim ke server.
    registerForm?.addEventListener("submit", (event) => {
        const password = registerForm.elements.password?.value ?? "";
        const konfirmasi = registerForm.elements.password_confirmation?.value ?? "";
        if (password !== konfirmasi) {
            event.preventDefault();
            registerForm.elements.password_confirmation.setCustomValidity("Password belum sama.");
            registerForm.reportValidity();
            registerForm.elements.password_confirmation.addEventListener(
                "input",
                () => registerForm.elements.password_confirmation.setCustomValidity(""),
                { once: true },
            );
        }
    });

    // Menampilkan informasi bantuan ketika pengguna menekan tombol lupa password.
    document.querySelector("[data-forgot-password]")?.addEventListener("click", () => {
        feedback.classList.remove("is-success");
        feedback.textContent =
            "Pemulihan password belum tersedia. Silakan hubungi pengelola EcoBank.";
    });
})();
