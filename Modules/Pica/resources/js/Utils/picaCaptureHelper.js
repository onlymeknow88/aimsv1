import html2canvas from 'html2canvas-pro';

/**
 * Daftar konfigurasi kartu dan grafik pada Dashboard PICA yang dapat ditangkap.
 */
export const PICA_CHART_TARGETS = [
    {
        id: 'all_full',
        elementId: 'pica-dashboard-content',
        title: 'Seluruh Dashboard (Full View)',
        subtitle: 'Mengambil tangkapan layar seluruh tampilan dashboard PICA dalam 1 file JPG utuh',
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
        elementId: 'card-pica-summary',
        title: 'Ringkasan Indikator KPI',
        subtitle: 'Total Temuan, Open, Overdue, Closed, dan Tingkat Penyelesaian (Closure Rate)',
        category: 'Ringkasan',
    },
    {
        id: 'status_dist',
        elementId: 'card-pica-status-dist',
        title: 'Distribusi Status Temuan',
        subtitle: 'Proporsi temuan menurut status Open, Overdue, dan Closed',
        category: 'Grafik Visual',
    },
    {
        id: 'monthly_trend',
        elementId: 'card-pica-monthly-trend',
        title: 'Tren Bulanan PICA',
        subtitle: 'Tren temuan terdaftar vs terselesaikan dalam 12 bulan terakhir',
        category: 'Grafik Visual',
    },
    {
        id: 'subjects',
        elementId: 'card-pica-subjects',
        title: 'Sebaran Subjek Temuan',
        subtitle: 'Klasifikasi temuan berdasarkan kategori subjek/topik',
        category: 'Grafik Visual',
    },
    {
        id: 'top_companies',
        elementId: 'card-pica-top-companies',
        title: 'Top 10 Perusahaan',
        subtitle: 'Peringkat perusahaan dengan akumulasi temuan PICA terbanyak',
        category: 'Analitik Peringkat',
    },
    {
        id: 'top_departments',
        elementId: 'card-pica-top-departments',
        title: 'Top 10 Departemen',
        subtitle: 'Volume temuan PICA per divisi / departemen kerja',
        category: 'Analitik Peringkat',
    },
    {
        id: 'top_locations',
        elementId: 'card-pica-top-locations',
        title: 'Top 10 Lokasi Temuan',
        subtitle: 'Area lokasi akumulasi temuan ketidaksesuaian terbanyak',
        category: 'Analitik Peringkat',
    },
    {
        id: 'aging',
        elementId: 'card-pica-aging',
        title: 'Aging Analisis Ketidaksesuaian',
        subtitle: 'Distribusi durasi umur temuan yang belum terselesaikan',
        category: 'Manajemen Risiko',
    },
    {
        id: 'severity',
        elementId: 'card-pica-severity',
        title: 'Tingkat Keparahan Temuan',
        subtitle: 'Proporsi temuan berdasarkan severity (Critical, High, Medium, Low)',
        category: 'Manajemen Risiko',
    },
    {
        id: 'top_overdue',
        elementId: 'card-pica-top-overdue',
        title: 'Top 5 Dokumen Overdue',
        subtitle: 'Daftar dokumen keterlambatan penyelesaian tertinggi',
        category: 'Tindakan Mitigasi',
    },
];

/**
 * Format nama file JPG yang aman, informatif, dan menyertakan timestamp waktu unduh.
 * Contoh: PICA_Tren_Bulanan_20261127_0845.jpg
 */
export function formatCaptureFileName(title) {
    const now = new Date();
    const pad = (n) => String(n).padStart(2, '0');
    const timestamp = `${now.getFullYear()}${pad(now.getMonth() + 1)}${pad(now.getDate())}_${pad(now.getHours())}${pad(now.getMinutes())}`;
    const cleanTitle = (title || 'Dashboard')
        .replace(/[^A-Za-z0-9_-]+/g, '_')
        .replace(/^_+|_+$/g, '');
    return `PICA_${cleanTitle}_${timestamp}.jpg`;
}

/**
 * Menangkap satu elemen DOM dan menyimpannya sebagai file JPEG berkualitas tinggi.
 */
export async function captureElementAsJpg(elementOrId, fileName, options = {}) {
    const el = typeof elementOrId === 'string' ? document.getElementById(elementOrId) : elementOrId;
    if (!el) {
        throw new Error(`Elemen tidak ditemukan untuk ditangkap: ${elementOrId}`);
    }

    const isFullDashboard = el.id === 'pica-dashboard-content';
    const defaultPadding = options.padding || (isFullDashboard ? '24px' : '16px');

    const canvas = await html2canvas(el, {
        backgroundColor: '#ffffff',
        scale: options.scale || 2, // 2x scale untuk ketajaman retina/cetak
        useCORS: true,
        logging: false,
        onclone: (clonedDoc, clonedEl) => {
            if (defaultPadding) {
                clonedEl.style.padding = defaultPadding;
                clonedEl.style.backgroundColor = '#ffffff';
                clonedEl.style.boxSizing = 'border-box';
            }

            // Sembunyikan semua tombol capture/kamera di dalam hasil tangkapan agar bersih
            const captureButtons = clonedEl.querySelectorAll('[data-html2canvas-ignore="true"], .pica-capture-btn-hide');
            captureButtons.forEach((btn) => {
                btn.style.display = 'none';
            });

            // Buka batas scrollable containers agar daftar panjang tidak terpotong kursor scrollbar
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
 */
export async function captureSelectedChartsCombined(selectedTargetIds = [], fileName, options = {}) {
    const el = document.getElementById('pica-dashboard-content');
    if (!el) {
        throw new Error('Kontainer dashboard PICA tidak ditemukan');
    }

    const allIndividualTargets = PICA_CHART_TARGETS.filter((t) => !t.isAllFull && !t.isAllBatch);
    const validIds = selectedTargetIds.filter((id) => id !== 'all_full' && id !== 'all_batch');
    const isAllSelected = selectedTargetIds.includes('all_full') || validIds.length === allIndividualTargets.length;

    const canvas = await html2canvas(el, {
        backgroundColor: '#ffffff',
        scale: options.scale || 2,
        useCORS: true,
        logging: false,
        onclone: (clonedDoc, clonedEl) => {
            clonedEl.style.padding = '24px';
            clonedEl.style.backgroundColor = '#ffffff';
            clonedEl.style.boxSizing = 'border-box';

            const captureButtons = clonedEl.querySelectorAll('[data-html2canvas-ignore="true"], .pica-capture-btn-hide');
            captureButtons.forEach((btn) => {
                btn.style.display = 'none';
            });

            if (!isAllSelected) {
                const targetElementIds = validIds
                    .map((id) => PICA_CHART_TARGETS.find((t) => t.id === id)?.elementId)
                    .filter(Boolean);

                const allCardElements = clonedEl.querySelectorAll('[id^="card-pica-"]');
                allCardElements.forEach((card) => {
                    if (!targetElementIds.includes(card.id)) {
                        card.style.display = 'none';
                    }
                });
            }

            const scrollContainers = clonedEl.querySelectorAll('[style*="overflow-y: auto"], [style*="overflow: auto"], [style*="overflow-y: scroll"], [style*="overflow: scroll"]');
            scrollContainers.forEach((sc) => {
                sc.style.maxHeight = 'none';
                sc.style.overflow = 'visible';
            });
        },
        ...options,
    });

    const dataUrl = canvas.toDataURL('image/jpeg', options.quality || 0.95);
    const downloadName = fileName || formatCaptureFileName('Dashboard_Full_Report');

    const link = document.createElement('a');
    link.href = dataUrl;
    link.download = downloadName;
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);

    return dataUrl;
}

/**
 * Menangkap beberapa elemen satu per satu dan mengunduhnya secara berurutan.
 */
export async function batchCaptureElements(targetConfigs = [], onProgress = null) {
    const total = targetConfigs.length;
    let completed = 0;

    for (const target of targetConfigs) {
        if (!target.elementId) continue;
        const el = document.getElementById(target.elementId);
        if (!el) continue;

        if (typeof onProgress === 'function') {
            onProgress({
                current: completed + 1,
                total,
                target,
                percentage: Math.round(((completed + 1) / total) * 100),
            });
        }

        const fileName = formatCaptureFileName(target.title || target.id);
        await captureElementAsJpg(el, fileName);
        completed++;

        // Jeda 350ms agar antrean unduhan browser tidak diblokir
        await new Promise((resolve) => setTimeout(resolve, 350));
    }

    return completed;
}
