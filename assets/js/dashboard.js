/* global Chart */
$(function () {
    const canvas = document.getElementById('chartKelayakan');
    if (!canvas || typeof Chart === 'undefined') {
        return;
    }

    const layak = parseInt(canvas.getAttribute('data-layak') || '0', 10) || 0;
    const tidak = parseInt(canvas.getAttribute('data-tidak') || '0', 10) || 0;
    const belum = parseInt(canvas.getAttribute('data-belum') || '0', 10) || 0;

    const isDark = document.documentElement.getAttribute('data-bs-theme') === 'dark';
    const legendColor = isDark ? '#e8eef7' : '#0f172a';

    new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels: ['Layak', 'Tidak Layak', 'Belum Klasifikasi'],
            datasets: [{
                data: [layak, tidak, belum],
                backgroundColor: isDark
                    ? ['#4ade80', '#f87171', '#64748b']
                    : ['#198754', '#dc3545', '#adb5bd'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: legendColor
                    }
                }
            }
        }
    });
});
