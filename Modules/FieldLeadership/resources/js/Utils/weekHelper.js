/**
 * Utilitas penanggalan minggu berbasis konvensi kalender kerja/cetak umum Indonesia (Minggu–Sabtu).
 *
 * Konvensi Minggu–Sabtu:
 * - Setiap pekan baru dimulai pada hari Minggu dan berakhir pada hari Sabtu.
 * - Week 1: Tanggal 01 Januari s/d Sabtu pertama tahun berjalan.
 * - Week 2 s.d. 53: Setiap hari Minggu memulai pekan baru dan berakhir pada hari Sabtu.
 * - Week terakhir: Hari Minggu terakhir s/d 31 Desember tahun berjalan.
 */

const MONTHS_SHORT = [
    'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
    'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'
];

export const MONTH_KEYS = [
    'january', 'february', 'march', 'april', 'may', 'june',
    'july', 'august', 'september', 'october', 'november', 'december'
];

const pad = (n) => String(n).padStart(2, '0');

/**
 * Menghasilkan daftar minggu berbasis Minggu–Sabtu untuk satu tahun kalender.
 *
 * @param {number} year
 * @returns {Array<{week: number, startLabel: string, endLabel: string, startDate: string, endDate: string, startMonthIndex: number, endMonthIndex: number}>}
 */
export function getIsoWeeksOfYear(year) {
    const weeks = [];
    const jan1 = new Date(Date.UTC(year, 0, 1));
    const jan1Day = jan1.getUTCDay(); // 0 (Sun) .. 6 (Sat)
    const firstSat = new Date(Date.UTC(year, 0, 1 + (6 - jan1Day)));

    const fmt = (d) => `${d.getUTCFullYear()}-${pad(d.getUTCMonth() + 1)}-${pad(d.getUTCDate())}`;

    // Week 1: 01 Januari s/d Sabtu pertama
    weeks.push({
        week: 1,
        startDate: fmt(jan1),
        endDate: fmt(firstSat),
        startLabel: `Week 1 - (${pad(jan1.getUTCDate())} ${MONTHS_SHORT[jan1.getUTCMonth()]} ${year})`,
        endLabel: `Week 1 - (${pad(firstSat.getUTCDate())} ${MONTHS_SHORT[firstSat.getUTCMonth()]} ${year})`,
        startMonthIndex: 0,
        endMonthIndex: firstSat.getUTCMonth(),
    });

    let currentSun = new Date(Date.UTC(year, 0, firstSat.getUTCDate() + 1));
    let w = 2;
    const dec31 = new Date(Date.UTC(year, 11, 31));

    while (currentSun <= dec31) {
        let nextSat = new Date(currentSun);
        nextSat.setUTCDate(currentSun.getUTCDate() + 6);
        if (nextSat > dec31) {
            nextSat = dec31;
        }

        weeks.push({
            week: w,
            startDate: fmt(currentSun),
            endDate: fmt(nextSat),
            startLabel: `Week ${w} - (${pad(currentSun.getUTCDate())} ${MONTHS_SHORT[currentSun.getUTCMonth()]} ${year})`,
            endLabel: `Week ${w} - (${pad(nextSat.getUTCDate())} ${MONTHS_SHORT[nextSat.getUTCMonth()]} ${year})`,
            startMonthIndex: currentSun.getUTCMonth(),
            endMonthIndex: nextSat.getUTCMonth(),
        });

        currentSun = new Date(currentSun);
        currentSun.setUTCDate(currentSun.getUTCDate() + 7);
        w++;
    }

    return weeks;
}

// Alias fungsi
export const getSundayBasedWeeksOfYear = getIsoWeeksOfYear;

/**
 * Mencari nomor minggu yang mencakup tanggal hari ini.
 *
 * @param {number} year
 * @returns {number}
 */
export function getCurrentIsoWeek(year) {
    const now = new Date();
    const currentYear = now.getFullYear();

    if (year < currentYear) {
        const pastWeeks = getIsoWeeksOfYear(year);
        return pastWeeks.length > 0 ? pastWeeks[pastWeeks.length - 1].week : 52;
    }
    if (year > currentYear) return 1;

    const weeks = getIsoWeeksOfYear(year);
    const todayFmt = `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;

    for (const w of weeks) {
        if (todayFmt >= w.startDate && todayFmt <= w.endDate) {
            return w.week;
        }
    }

    if (todayFmt < weeks[0]?.startDate) return 1;
    return weeks.length > 0 ? weeks[weeks.length - 1].week : 52;
}

/**
 * Mengembalikan array kunci bulan ('january', ...) yang aktif dalam rentang week.
 *
 * @param {Array} weeks
 * @param {number} startWeekNum
 * @param {number} endWeekNum
 * @returns {string[]}
 */
export function getActiveMonthKeys(weeks, startWeekNum, endWeekNum) {
    if (!weeks || weeks.length === 0) return MONTH_KEYS;

    const sWeek = weeks.find((w) => w.week === startWeekNum) || weeks[0];
    const eWeek = weeks.find((w) => w.week === endWeekNum) || weeks[weeks.length - 1];

    const minMonth = Math.min(sWeek.startMonthIndex, eWeek.startMonthIndex);
    const maxMonth = Math.max(sWeek.endMonthIndex, eWeek.endMonthIndex);

    return MONTH_KEYS.slice(minMonth, maxMonth + 1);
}

/**
 * Mengelompokkan minggu ke bulan berdasarkan hari pertengahan pekan.
 * Mengembalikan array 12 elemen (indeks 0..11) masing-masing berisi daftar minggu continue.
 *
 * @param {number} year
 * @returns {Array<Array<{week: number, startLabel: string, endLabel: string, startDate: string, endDate: string}>>}
 */
export function getWeeksGroupedByMonth(year) {
    const weeks = getIsoWeeksOfYear(year);
    const groups = Array.from({ length: 12 }, () => []);

    weeks.forEach((w) => {
        const s = new Date(w.startDate + 'T00:00:00Z');
        const e = new Date(w.endDate + 'T00:00:00Z');
        const midTime = s.getTime() + (e.getTime() - s.getTime()) / 2;
        const midDate = new Date(midTime);
        const mIndex = Math.min(11, Math.max(0, midDate.getUTCMonth()));
        groups[mIndex].push(w);
    });

    return groups;
}

/**
 * Mengembalikan rentang startWeek dan endWeek untuk suatu bulan (1..12).
 *
 * @param {number} year
 * @param {number} monthNum 1..12 (0 untuk setahun penuh)
 * @returns {{startWeek: number, endWeek: number}}
 */
export function getWeeksForMonth(year, monthNum) {
    const allWeeks = getIsoWeeksOfYear(year);
    const maxWeek = allWeeks.length > 0 ? allWeeks[allWeeks.length - 1].week : 52;

    if (!monthNum || monthNum < 1 || monthNum > 12) {
        return { startWeek: 1, endWeek: maxWeek };
    }

    const groups = getWeeksGroupedByMonth(year);
    const mWeeks = groups[monthNum - 1] || [];

    if (mWeeks.length === 0) {
        return { startWeek: 1, endWeek: 1 };
    }

    return {
        startWeek: mWeeks[0].week,
        endWeek: mWeeks[mWeeks.length - 1].week,
    };
}
