import Chart from 'chart.js/auto';

window.Chart = Chart;

// Global helper for format currency
window.formatRupiah = function(number) {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0
    }).format(number);
};
