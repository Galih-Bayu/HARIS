import './bootstrap';

/**
 * Chart.js & FullCalendar dimuat on-demand (dynamic import) supaya halaman lain
 * tidak ikut mengunduh ~550 kB JavaScript yang hanya dipakai dashboard HRD.
 */
window.loadAnalytics = async function () {
    const [chart, fullcalendar, locales] = await Promise.all([
        import('chart.js/auto'),
        import('fullcalendar'),
        import('@fullcalendar/core/locales-all'),
    ]);

    fullcalendar.globalLocales.push(...locales.default);

    return { Chart: chart.default, Calendar: fullcalendar.Calendar };
};
