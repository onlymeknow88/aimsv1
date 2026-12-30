import html2canvas from 'html2canvas-pro';

/**
 * Daftar konfigurasi kartu dan grafik pada Dashboard Field Leadership yang dapat ditangkap.
 */
export const DASHBOARD_CHART_TARGETS = [
    {
        id: 'all_full',
        elementId: 'fls-dashboard-content',
        title: 'Seluruh Dashboard (Full View)',
        subtitle: 'Mengambil tangkapan layar seluruh tampilan dashboard dalam 1 file JPG utuh',
        category: 'Semua',
        badge: 'Rekomendasi',
        isAllFull: true,
    },
    {
        id: 'all_batch',
        elementId: 'all_batch',
        title: 'Semua Grafik Terpisah (Batch)',
        subtitle: 'Mengunduh seluruh 10 kartu grafik secara berurutan satu per satu',
        category: 'Semua',
        badge: 'Batch Download',
        isAllBatch: true,
    },
    {
        id: 'kpi_summary',
        elementId: 'card-kpi-summary',
        title: 'Ringkasan Indikator KPI',
        subtitle: 'Total Aktivitas, PTO, TTT, HR, KTA, dan TTA',
        category: 'Ringkasan',
    },
    {
        id: 'activity_dist',
        elementId: 'card-activity-dist',
        title: 'Distribusi Aktivitas',
        subtitle: 'Proporsi observasi menurut program PTO, TTT, dan HR',
        category: 'Grafik Visual',
    },
    {
        id: 'monthly_trend',
        elementId: 'card-monthly-trend',
        title: 'Tren Aktivitas & Temuan',
        subtitle: 'Aktivitas bulanan vs jumlah temuan KTA & TTA 12 bulan',
        category: 'Grafik Visual',
    },
    {
        id: 'findings_status',
        elementId: 'card-findings-status',
        title: 'Status Tindak Lanjut',
        subtitle: 'Penyelesaian temuan risiko lapangan (Closed, Open, Overdue)',
        category: 'Grafik Visual',
    },
    {
        id: 'top_companies',
        elementId: 'card-top-companies',
        title: 'Top 10 Perusahaan',
        subtitle: 'Peringkat volume observasi lapangan per perusahaan',
        category: 'Analitik Peringkat',
    },
    {
        id: 'top_locations',
        elementId: 'card-top-locations',
        title: 'Top 10 Lokasi Temuan',
        subtitle: 'Area akumulasi observasi dan temuan bahaya terbanyak',
        category: 'Analitik Peringkat',
    },
    {
        id: 'top_departments',
        elementId: 'card-top-departments',
        title: 'Top 10 Departemen',
        subtitle: 'Volume kegiatan observasi per divisi kerja',
        category: 'Analitik Peringkat',
    },
    {
        id: 'top_personnel',
        elementId: 'card-top-personnel',
        title: 'Top 10 Personel',
        subtitle: 'Pelapor & observer lapangan paling aktif',
        category: 'Analitik Peringkat',
    },
    {
        id: 'risk_levels',
        elementId: 'card-risk-levels',
        title: 'Tingkat Risiko Temuan',
        subtitle: 'Distribusi temuan (Rendah, Menengah, Tinggi, Kritis)',
        category: 'Manajemen Risiko',
    },
    {
        id: 'top_kta',
        elementId: 'card-top-kta',
        title: 'Top 10 Jenis KTA',
        subtitle: 'Jenis Kondisi Tidak Aman paling sering dilaporkan',
        category: 'Manajemen Risiko',
    },
    {
        id: 'top_tta',
        elementId: 'card-top-tta',
        title: 'Top 10 Jenis TTA',
        subtitle: 'Jenis Tindakan Tidak Aman paling sering diamati',
        category: 'Manajemen Risiko',
    },
];

/**
 * Format nama file JPG yang aman, informatif, dan menyertakan timestamp waktu unduh.
 * Contoh: FLS_Tren_Aktivitas_Temuan_20261125_2130.jpg
 */
export function formatCaptureFileName(title) {
    const now = new Date();
    const pad = (n) => String(n).padStart(2, '0');
    const timestamp = `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}_${pad(now.getHours())}${pad(now.getMinutes())}`;
    const cleanTitle = (title || 'Chart')
        .replace(/[^A-Za-z0-9_-]+/g, '_')
        .replace(/^_+|_+$/g, '');
    return `FLS_${cleanTitle}_${timestamp}.jpg`;
}

/**
 * Menangkap satu elemen DOM dan menyimpannya sebagai file JPEG berkualitas tinggi.
 */
export async function captureElementAsJpg(elementOrId, fileName, options = {}) {
    const el = typeof elementOrId === 'string' ? document.getElementById(elementOrId) : elementOrId;
    if (!el) {
        throw new Error(`Elemen tidak ditemukan untuk ditangkap: ${elementOrId}`);
    }

    // Sembunyikan portal tooltip hover Chart.js jika ada
    const tooltip = document.getElementById('fls-donut-portal-tooltip');
    if (tooltip) tooltip.style.opacity = '0';

    const isFullDashboard = el.id === 'fls-dashboard-content';
    const isKpiSummary = el.id === 'card-kpi-summary';
    const defaultPadding = options.padding || (isFullDashboard ? '28px 28px 16px 28px' : (isKpiSummary ? '20px' : null));

    const canvas = await html2canvas(el, {
        backgroundColor: '#ffffff',
        scale: options.scale || 2, // 2x scale untuk ketajaman retina/cetak
        useCORS: true,
        logging: false,
        onclone: (clonedDoc, clonedEl) => {
            // Berikan padding yang lega dan proporsional untuk tangkapan seluruh dashboard
            if (defaultPadding) {
                clonedEl.style.padding = defaultPadding;
                clonedEl.style.backgroundColor = '#ffffff';
                clonedEl.style.boxSizing = 'border-box';
            }

            // Sembunyikan semua tombol capture/kamera di dalam hasil tangkapan agar bersih
            const captureButtons = clonedEl.querySelectorAll('[data-html2canvas-ignore="true"], .fls-capture-btn-hide');
            captureButtons.forEach((btn) => {
                btn.style.display = 'none';
            });

            // Buka batas scrollable containers agar daftar panjang tidak terpotong kursor scrollbar (tidak mengubah overflow: hidden pada kartu)
            const scrollContainers = clonedEl.querySelectorAll('[style*="overflow-y: auto"], [style*="overflow: auto"], [style*="overflow-y: scroll"], [style*="overflow: scroll"]');
            scrollContainers.forEach((sc) => {
                sc.style.maxHeight = 'none';
                sc.style.overflow = 'visible';
            });

            if (typeof options.onclone === 'function') {
                options.onclone(clonedDoc, clonedEl);
            }
        },
        ...options,
    });

    const dataUrl = canvas.toDataURL('image/jpeg', options.quality || 0.95);
    const downloadName = fileName || formatCaptureFileName('Dashboard');

    const link = document.createElement('a');
    link.href = dataUrl;
    link.download = downloadName;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);

    return dataUrl;
}

/**
 * Menangkap kumpulan grafik yang dipilih dan menyusunnya ke dalam 1 file JPG utuh (1 halaman/gambar).
 *
 * @param {string[]} selectedTargetIds Array ID target yang dipilih
 * @param {string} fileName Nama file JPG keluaran
 * @param {object} options Konfigurasi tambahan untuk html2canvas
 */
export async function captureSelectedChartsCombined(selectedTargetIds = [], fileName, options = {}) {
    const el = document.getElementById('fls-dashboard-content');
    if (!el) {
        throw new Error('Kontainer dashboard tidak ditemukan');
    }

    const allIndividualTargets = DASHBOARD_CHART_TARGETS.filter((t) => !t.isAllFull && !t.isAllBatch);
    const validIds = selectedTargetIds.filter((id) => id !== 'all_full' && id !== 'all_batch');
    const isAllSelected = selectedTargetIds.includes('all_full') || validIds.length === allIndividualTargets.length;

    // Sembunyikan portal tooltip hover Chart.js jika ada
    const tooltip = document.getElementById('fls-donut-portal-tooltip');
    if (tooltip) tooltip.style.opacity = '0';

    const downloadFileName = fileName || formatCaptureFileName(isAllSelected ? 'Dashboard_Full_Report' : 'Dashboard_Custom_Report');

    return await captureElementAsJpg('fls-dashboard-content', downloadFileName, {
        ...options,
        onclone: (clonedDoc, clonedEl) => {
            // Sembunyikan tombol capture kamera di gambar export
            const captureButtons = clonedEl.querySelectorAll('[data-html2canvas-ignore="true"], .fls-capture-btn-hide');
            captureButtons.forEach((btn) => {
                btn.style.display = 'none';
            });

            // Buka batas scrollable containers agar daftar panjang tidak terpotong kursor scrollbar
            const scrollContainers = clonedEl.querySelectorAll('[style*="overflow-y: auto"], [style*="overflow: auto"], [style*="overflow-y: scroll"], [style*="overflow: scroll"]');
            scrollContainers.forEach((sc) => {
                sc.style.maxHeight = 'none';
                sc.style.overflow = 'visible';
            });

            // Jika semua grafik dipilih, gunakan layout bawaan dashboard yang sudah proporsional
            if (isAllSelected) {
                clonedEl.style.padding = '28px 28px 16px 28px';
                clonedEl.style.backgroundColor = '#ffffff';
                clonedEl.style.boxSizing = 'border-box';
                return;
            }

            // Jika hanya subset grafik yang dipilih, kumpulkan elemen kartu terpilih
            const selectedCards = [];
            validIds.forEach((id) => {
                const targetObj = DASHBOARD_CHART_TARGETS.find((t) => t.id === id);
                if (targetObj) {
                    const cardNode = clonedDoc.getElementById(targetObj.elementId);
                    if (cardNode) {
                        selectedCards.push({ target: targetObj, node: cardNode });
                    }
                }
            });

            if (selectedCards.length === 0) return;

            // Bersihkan kontainer utama dan susun ulang kartu terpilih dalam 1 halaman rapi
            clonedEl.innerHTML = '';
            clonedEl.style.padding = '28px 28px 28px 28px';
            clonedEl.style.backgroundColor = '#ffffff';
            clonedEl.style.boxSizing = 'border-box';
            clonedEl.style.width = '100%';

            // 1. Jika Ringkasan KPI terpilih, letakkan di bagian paling atas
            const kpiItem = selectedCards.find((c) => c.target.id === 'kpi_summary');
            if (kpiItem) {
                kpiItem.node.style.marginBottom = '20px';
                clonedEl.appendChild(kpiItem.node);
            }

            // 2. Kartu-kartu visual/grafik lainnya disusun dalam grid 2 kolom rapi
            const remainingCharts = selectedCards.filter((c) => c.target.id !== 'kpi_summary');
            if (remainingCharts.length > 0) {
                const grid = clonedDoc.createElement('div');
                grid.style.display = 'grid';
                grid.style.gap = '16px';

                if (remainingCharts.length === 1) {
                    grid.style.gridTemplateColumns = '1fr';
                    remainingCharts[0].node.style.margin = '0';
                    grid.appendChild(remainingCharts[0].node);
                } else {
                    grid.style.gridTemplateColumns = '1fr 1fr';
                    remainingCharts.forEach((item) => {
                        item.node.style.margin = '0';
                        // Grafik tren bulanan diberi span 2 kolom jika terdapat lebih dari 2 kartu
                        if (item.target.id === 'monthly_trend' && remainingCharts.length > 2) {
                            item.node.style.gridColumn = 'span 2';
                        }
                        grid.appendChild(item.node);
                    });
                }

                clonedEl.appendChild(grid);
            }

            if (typeof options.onclone === 'function') {
                options.onclone(clonedDoc, clonedEl);
            }
        },
    });
}

/**
 * Menjalankan capture batch untuk daftar target terpilih secara berurutan.
 */
export async function batchCaptureElements(targets, onProgress, delayMs = 350) {
    const validTargets = targets.filter((t) => !t.isAllBatch);
    const total = validTargets.length;

    for (let i = 0; i < total; i++) {
        const item = validTargets[i];
        if (onProgress) {
            onProgress({ current: i + 1, total, item });
        }

        try {
            const fileName = item.isAllFull
                ? formatCaptureFileName('Dashboard_Full_Report')
                : formatCaptureFileName(item.title);
            await captureElementAsJpg(item.elementId, fileName);
        } catch (err) {
            console.warn(`Gagal capture elemen ${item.title}:`, err);
        }

        // Delay singkat antar unduhan agar tidak diblokir peramban sebagai spam pop-up
        if (i < total - 1) {
            await new Promise((resolve) => setTimeout(resolve, delayMs));
        }
    }
}
