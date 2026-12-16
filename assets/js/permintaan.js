/* global jQuery */
$(function () {
    function syncMaxStok() {
        const $option = $('#kodeBrg option:selected');
        const stok = parseInt(String($option.data('stok') || 0), 10) || 0;
        $('#maxStok').text(stok);
        $('#jumlah').attr('max', stok > 0 ? stok : 1);
        const current = parseInt(String($('#jumlah').val() || '1'), 10) || 1;
        if (stok > 0 && current > stok) {
            $('#jumlah').val(stok);
        }
    }

    $('#kodeBrg').on('change', syncMaxStok);
    syncMaxStok();

    $('#formPermintaan').on('submit', function (event) {
        const stok = parseInt(String($('#kodeBrg option:selected').data('stok') || 0), 10) || 0;
        const jumlah = parseInt(String($('#jumlah').val() || '0'), 10) || 0;
        if (stok <= 0) {
            event.preventDefault();
            window.alert('Pilih barang dengan stok tersedia.');
            return;
        }
        if (jumlah <= 0 || jumlah > stok) {
            event.preventDefault();
            window.alert('Jumlah harus antara 1 dan stok tersedia (' + stok + ').');
        }
    });
});
