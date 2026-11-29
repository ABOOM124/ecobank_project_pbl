/**
 * Skrip halaman Dashboard Admin.
 * Memuat statistik ringkasan (anggota, transaksi, berat, nilai, pending),
 * merender grafik batang berat setoran berdasarkan periode (7d/30d/12m),
 * serta menampilkan 3 transaksi terbaru.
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

    const chartPeriodSelect = document.querySelector("[data-chart-period]");
    const chartDescription = document.querySelector("[data-chart-description]");
    const chartFeedback = document.querySelector("[data-chart-feedback]");
    const chart = document.querySelector("[data-weekly-chart]");
    const recentList = document.querySelector("[data-recent-transactions]");

    const deskripsiPeriode = {
        "7d": "Berat setoran yang disetujui dalam 7 hari terakhir",
        "30d": "Berat setoran yang disetujui dalam 30 hari terakhir",
        "12m": "Berat setoran yang disetujui dalam 12 bulan terakhir",
    };

    // Penanda request agar respon periode lama tidak menimpa periode yang baru dipilih.
    let nomorRequestGrafik = 0;

    // Mengambil data ringkasan dan series grafik dari GET /api/dashboard lalu merender ke DOM.
    const muatRingkasanDashboard = async (periode = "7d") => {
        const requestId = ++nomorRequestGrafik;
        if (chartFeedback) {
            chartFeedback.hidden = false;
            chartFeedback.textContent = "Memuat data grafik...";
        }

        try {
            const hasil = await apiRequest(
                `/api/dashboard?period=${encodeURIComponent(periode)}`,
            );
            if (requestId !== nomorRequestGrafik) return;

            const summary = hasil.data;

            document.querySelectorAll("[data-total-members]").forEach((node) => {
                node.textContent = formatAngka(summary.totalMembers);
            });
            document.querySelectorAll("[data-total-transactions]").forEach((node) => {
                node.textContent = formatAngka(summary.totalTransactions);
            });
            document.querySelectorAll("[data-total-weight]").forEach((node) => {
                node.textContent = formatBerat(summary.totalWeight);
            });
            document.querySelectorAll("[data-total-value]").forEach((node) => {
                node.textContent = formatRupiah(summary.totalValue);
            });
            document.querySelectorAll("[data-month-weight]").forEach((node) => {
                node.textContent = formatBerat(summary.monthlyWeight);
            });
            document.querySelectorAll("[data-month-transactions]").forEach((node) => {
                node.textContent = formatAngka(summary.monthlyTransactions);
            });

            perbaruiBadgePending(summary.pendingTransactions);

            if (chart) {
                const beratTertinggi = Math.max(
                    ...summary.chartWeights.map((hari) => Number(hari.weight) || 0),
                    0,
                );
                chart.dataset.chartPeriod = summary.chartPeriod;
                chart.innerHTML = beratTertinggi > 0
                    ? summary.chartWeights
                          .map((hari) => {
                              const berat = Number(hari.weight) || 0;
                              const tinggiPersen = berat
                                  ? Math.max((berat / beratTertinggi) * 100, 8)
                                  : 0;
                              return `<div class="chart-column">
                                  <span class="${berat === 0 ? "bar-empty" : ""}" style="--bar: ${tinggiPersen}%" title="${escapeHtml(hari.date || hari.label)}: ${formatBerat(berat)}"></span>
                                  <small>${escapeHtml(hari.label)}</small>
                              </div>`;
                          })
                          .join("")
                    : '<p class="chart-empty-state">Belum ada setoran disetujui pada periode ini.</p>';
            }

            if (chartDescription) {
                chartDescription.textContent =
                    deskripsiPeriode[summary.chartPeriod] ?? "Berat setoran yang disetujui";
            }
            if (chartFeedback) {
                chartFeedback.hidden = true;
                chartFeedback.textContent = "";
            }
        } catch (error) {
            if (requestId !== nomorRequestGrafik) return;
            if (chart) {
                chart.innerHTML = `<p class="chart-empty-state">${escapeHtml(error.message)}</p>`;
            }
            if (chartFeedback) {
                chartFeedback.hidden = false;
                chartFeedback.textContent = "Grafik gagal dimuat.";
            }
        }
    };

    // Mengambil 3 transaksi terakhir untuk widget aktivitas terbaru di dashboard.
    const muatTransaksiTerbaru = async () => {
        if (!recentList) return;

        try {
            const hasil = await apiRequest("/api/transactions");
            const daftar = hasil.data;

            recentList.innerHTML = daftar.length
                ? daftar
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
                : '<p class="inline-notice">Belum ada transaksi tercatat.</p>';
        } catch (error) {
            recentList.innerHTML = `<p class="inline-notice">${escapeHtml(error.message)}</p>`;
        }
    };

    chartPeriodSelect?.addEventListener("change", () => {
        muatRingkasanDashboard(chartPeriodSelect.value);
    });

    muatRingkasanDashboard(chartPeriodSelect?.value || "7d");
    muatTransaksiTerbaru();
})();
