/* global jQuery */
$(function () {
    $('#btnPrintLaporan').on('click', function () {
        window.print();
    });

    if (!$.fn.DataTable) {
        return;
    }

    $('.datatable-export').each(function () {
        if ($.fn.DataTable.isDataTable(this)) {
            return;
        }

        const title = $(this).data('export-title') || 'Laporan MPP C4.5';
        $(this).DataTable({
            pageLength: 10,
            order: [],
            dom: 'Bfrtip',
            buttons: [
                { extend: 'excelHtml5', title: title, className: 'btn btn-sm btn-outline-success' },
                { extend: 'pdfHtml5', title: title, className: 'btn btn-sm btn-outline-danger', orientation: 'landscape' },
                { extend: 'print', title: title, className: 'btn btn-sm btn-outline-secondary' }
            ],
            language: {
                url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/id.json'
            }
        });
    });
});
