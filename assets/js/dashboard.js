/* global Chart */
$(function () {
    const canvas = document.getElementById('chartKelayakan');
    if (!canvas || typeof Chart === 'undefined') {
        return;
    }

    const layak = parseInt(canvas.getAttribute('data-layak') || '0', 10) || 0;
    const tidak = parseInt(canvas.getAttribute('data-tidak') || '0', 10) || 0;
    const belum = parseInt(canvas.getAttribute('data-belum') || '0', 10) || 0;

    new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels: ['Layak', 'Tidak Layak', 'Belum Klasifikasi'],
            datasets: [{
                data: [layak, tidak, belum],
                backgroundColor: ['#198754', '#dc3545', '#adb5bd'],
                borderWidth: 0
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });
});
