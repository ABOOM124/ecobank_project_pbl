/**
 * Skrip halaman autentikasi (Masuk & Daftar).
 * Mengatur perpindahan mode form login/register, validasi konfirmasi password,
 * pengiriman kredensial ke POST /api/auth, dan redirect sesuai peran akun.
 */
(() => {
    "use strict";

    const { apiRequest, url } = window.EcoBank;
    const shell = document.querySelector("[data-auth-shell]");
    if (!shell) return;

    const loginForm = document.querySelector('[data-auth-form="login"]');
    const registerForm = document.querySelector('[data-auth-form="register"]');
    const title = document.querySelector("[data-auth-title]");
    const subtitle = document.querySelector("[data-auth-subtitle]");
    const feedback = document.querySelector("[data-auth-feedback]");
    const switchCopy = document.querySelector("[data-auth-switch-copy]");

    // Mengarahkan pengguna ke dashboard admin atau beranda anggota setelah autentikasi berhasil.
    const arahkanSesuaiPeran = (user) => {
        window.location.assign(
            user.role === "admin" ? url("/admin/dashboard") : url("/beranda"),
        );
    };

    // Menampilkan pesan error jaringan atau pesan error validasi dari server.
    const tampilkanError = (error) => {
        feedback.classList.remove("is-success");
        feedback.textContent =
            error instanceof TypeError
                ? "Tidak dapat mengakses server EcoBank. Periksa koneksi server dan database."
                : error.message;
    };

    // Mengganti tampilan antara mode "login" dan "register" tanpa memuat ulang halaman.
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
        (modeDaftar ? registerForm : loginForm).querySelector("input")?.focus();
    };

    // Tombol ganti mode antara Masuk dan Daftar.
    document.querySelectorAll("[data-auth-switch]").forEach((button) => {
        button.addEventListener("click", () => aturMode(button.dataset.authSwitch));
    });

    // Handler submit form login.
    loginForm.addEventListener("submit", async (event) => {
        event.preventDefault();
        feedback.classList.remove("is-success");
        feedback.textContent = "";

        const tombolSubmit = loginForm.querySelector('[type="submit"]');
        tombolSubmit.disabled = true;
        tombolSubmit.textContent = "Memeriksa...";

        try {
            const hasil = await apiRequest("/api/auth", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    action: "login",
                    email: loginForm.elements.email.value.trim(),
                    password: loginForm.elements.password.value,
                    remember: Boolean(loginForm.elements.remember?.checked),
                }),
            });
            arahkanSesuaiPeran(hasil.data);
        } catch (error) {
            tampilkanError(error);
        } finally {
            tombolSubmit.disabled = false;
            tombolSubmit.textContent = "Masuk ke EcoBank";
        }
    });

    // Handler submit form pendaftaran akun baru (termasuk validasi kecocokan password).
    registerForm.addEventListener("submit", async (event) => {
        event.preventDefault();
        feedback.classList.remove("is-success");
        feedback.textContent = "";

        const password = registerForm.elements.password.value;
        const konfirmasi = registerForm.elements.confirmPassword.value;
        if (password !== konfirmasi) {
            registerForm.elements.confirmPassword.setCustomValidity("Password belum sama.");
            registerForm.reportValidity();
            registerForm.elements.confirmPassword.addEventListener(
                "input",
                () => registerForm.elements.confirmPassword.setCustomValidity(""),
                { once: true },
            );
            return;
        }

        const tombolSubmit = registerForm.querySelector('[type="submit"]');
        tombolSubmit.disabled = true;
        tombolSubmit.textContent = "Mendaftarkan...";

        try {
            const hasil = await apiRequest("/api/auth", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify({
                    action: "register",
                    name: registerForm.elements.name.value.trim(),
                    email: registerForm.elements.email.value.trim(),
                    phone: registerForm.elements.phone.value.trim(),
                    district: registerForm.elements.district.value,
                    password,
                }),
            });
            arahkanSesuaiPeran(hasil.data);
        } catch (error) {
            tampilkanError(error);
        } finally {
            tombolSubmit.disabled = false;
            tombolSubmit.textContent = "Daftar ke EcoBank";
        }
    });

    // Informasi saat pengguna menekan tautan "Lupa password".
    document.querySelector("[data-forgot-password]")?.addEventListener("click", () => {
        feedback.textContent =
            "Pemulihan password belum tersedia. Silakan hubungi pengelola EcoBank.";
    });
})();
