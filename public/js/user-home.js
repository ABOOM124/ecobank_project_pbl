/**
 * Skrip halaman Beranda Pengguna.
 * Menampilkan saldo terbaru, podium 3 kontributor teratas, peringkat pengguna saat ini,
 * material terbanyak bulan ini, serta melakukan refresh saldo otomatis secara berkala.
 */
(() => {
    "use strict";

    const { apiRequest, escapeHtml, formatRupiah } = window.EcoBank;

    const status = document.querySelector("[data-user-status]");
    const tampilkanStatus = (pesan) => {
        if (!status) return;
        status.hidden = false;
        status.textContent = pesan;
    };

    // Mengambil saldo tersedia pengguna dari ringkasan GET /api/transactions.
    const muatSaldo = async () => {
        try {
            const hasil = await apiRequest("/api/transactions");
            const elSaldo = document.querySelector("[data-user-balance]");
            if (elSaldo) elSaldo.textContent = formatRupiah(hasil.summary.balance);
        } catch (error) {
            tampilkanStatus(error.message);
        }
    };

    // Mengambil dan merender podium, daftar 3 kontributor teratas, posisi user, serta material terpopuler.
    const muatPeringkat = async () => {
        const podium = document.querySelector("[data-ranking-podium]");
        const contributorList = document.querySelector("[data-top-contributors]");
        const wasteList = document.querySelector("[data-user-waste-rankings]");

        try {
            const hasil = await apiRequest("/api/rankings");
            const { rankings, wasteRankings, currentUser } = hasil.data;
            const tigaTeratas = rankings.slice(0, 3);
            // Urutan visual podium: kiri (#2), tengah (#1), kanan (#3).
            const kelasPodium = ["person-second", "person-first", "person-third"];
            const urutanPodium = [tigaTeratas[1], tigaTeratas[0], tigaTeratas[2]];

            if (podium) {
                podium.setAttribute(
                    "aria-label",
                    tigaTeratas.length
                        ? "Tiga kontributor teratas bulan ini; setoran menunggu verifikasi ditampilkan sementara"
                        : "Belum ada setoran disetujui bulan ini",
                );
                podium.innerHTML = tigaTeratas.length
                    ? urutanPodium
                          .map((entry, index) =>
                              entry
                                  ? `<span class="podium-person ${kelasPodium[index]}" title="${entry.has_pending ? "Termasuk setoran menunggu verifikasi" : "Setoran disetujui"}"><i>${escapeHtml(entry.initials)}</i><b>${entry.rank}</b></span>`
                                  : "",
                          )
                          .join("") +
                      '<span class="mini-podium-base base-second"></span><span class="mini-podium-base base-first"></span><span class="mini-podium-base base-third"></span>'
                    : '<span class="ranking-widget-empty">Belum ada setoran disetujui bulan ini.</span>';
            }

            const rankState = document.querySelector("[data-user-rank-state]");
            const rankPosition = document.querySelector("[data-user-rank-position]");
            const rankWeight = document.querySelector("[data-user-rank-weight]");
            if (rankState && rankPosition && rankWeight) {
                rankState.textContent = currentUser.hasPending
                    ? "Sementara"
                    : currentUser.hasContribution
                      ? currentUser.rank
                          ? "Anda"
                          : "Di luar 100 besar"
                      : "Belum setor";
                rankPosition.textContent = currentUser.rank ? `#${currentUser.rank}` : "—";
                rankWeight.textContent = `${currentUser.weight_label} kg`;
            }

            if (contributorList) {
                contributorList.innerHTML = tigaTeratas.length
                    ? tigaTeratas
                          .map(
                              (entry) =>
                                  `<li><span>#${entry.rank}</span><i class="leader-avatar">${escapeHtml(entry.initials)}</i><strong>${escapeHtml(entry.name)}${entry.has_pending ? '<small class="leaderboard-pending">Ada setoran menunggu</small>' : ""}</strong><b>${escapeHtml(entry.weight_label)} kg</b></li>`,
                          )
                          .join("")
                    : '<li class="ranking-widget-empty">Belum ada kontributor bulan ini.</li>';
            }

            if (wasteList) {
                wasteList.innerHTML = wasteRankings.length
                    ? wasteRankings
                          .map(
                              (item) =>
                                  `<li><span>${escapeHtml(item.name)}</span><b>${escapeHtml(item.weight_label)} <small>kg</small></b></li>`,
                          )
                          .join("")
                    : '<li class="ranking-widget-empty">Belum ada material terkumpul bulan ini.</li>';
            }
        } catch (error) {
            const pesan = error.message;
            if (podium) podium.innerHTML = `<span class="ranking-widget-empty">${escapeHtml(pesan)}</span>`;
            if (contributorList) contributorList.innerHTML = `<li class="ranking-widget-empty">${escapeHtml(pesan)}</li>`;
            if (wasteList) wasteList.innerHTML = `<li class="ranking-widget-empty">${escapeHtml(pesan)}</li>`;
            tampilkanStatus(pesan);
        }
    };

    // Muat data awal saat halaman dibuka.
    muatSaldo();
    muatPeringkat();

    // Refresh saldo otomatis setiap 30 detik atau saat tab kembali aktif (mencegah request bertumpuk).
    let sedangRefresh = false;
    const refreshOtomatis = async () => {
        if (document.hidden || sedangRefresh) return;
        sedangRefresh = true;
        try {
            await muatSaldo();
        } finally {
            sedangRefresh = false;
        }
    };

    window.addEventListener("focus", refreshOtomatis);
    document.addEventListener("visibilitychange", refreshOtomatis);
    window.setInterval(refreshOtomatis, 30000);
})();
