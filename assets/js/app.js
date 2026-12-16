/* global jQuery, bootstrap */
$(function () {
    $('#sidebarToggle').on('click', function () {
        $('#sidebar').toggleClass('is-open');
    });

    if ($.fn.DataTable) {
        $('.datatable').each(function () {
            if (!$.fn.DataTable.isDataTable(this)) {
                $(this).DataTable({
                    pageLength: 10,
                    order: [],
                    language: {
                        url: 'https://cdn.datatables.net/plug-ins/1.13.8/i18n/id.json'
                    }
                });
            }
        });
    }

    $(document).on('click', '.btn-edit-barang', function () {
        const button = $(this);
        $('#formBarangAction').val('update');
        $('#barangId').val(button.data('id'));
        $('#kodeBrg').val(button.data('kode')).prop('readonly', true);
        $('#nmBrg').val(button.data('nama'));
        $('#satuan').val(button.data('satuan'));
        $('#stok').val(button.data('stok'));
        $('#modalBarangLabel').text('Edit Barang');
    });

    $('#modalBarang').on('hidden.bs.modal', function () {
        const form = $('#formBarang')[0];
        if (form) {
            form.reset();
        }
        $('#formBarangAction').val('create');
        $('#barangId').val('');
        $('#kodeBrg').prop('readonly', false);
        $('#modalBarangLabel').text('Tambah Barang');
    });

    $(document).on('click', '.btn-hapus-barang', function () {
        const kode = String($(this).data('kode') || '');
        const nama = String($(this).data('nama') || '');
        if (!window.confirm('Hapus barang "' + nama + '" (' + kode + ')?')) {
            return;
        }
        $('#hapusKodeBrg').val(kode);
        $('#formHapusBarang').trigger('submit');
    });

    $(document).on('click', '.btn-edit-kriteria', function () {
        const button = $(this);
        $('#formKriteriaAction').val('update_kriteria');
        $('#kriteriaId').val(button.data('id'));
        $('#kodeKriteria').val(button.data('kode')).prop('readonly', true);
        $('#namaKriteria').val(button.data('nama'));
        $('#modalKriteriaLabel').text('Edit Kriteria');
    });

    $('#modalKriteria').on('hidden.bs.modal', function () {
        const form = $('#formKriteria')[0];
        if (form) {
            form.reset();
        }
        $('#formKriteriaAction').val('create_kriteria');
        $('#kriteriaId').val('');
        $('#kodeKriteria').prop('readonly', false);
        $('#modalKriteriaLabel').text('Tambah Kriteria');
    });

    $(document).on('click', '.btn-hapus-kriteria', function () {
        const kode = String($(this).data('kode') || '');
        if (!window.confirm('Hapus kriteria ' + kode + ' beserta seluruh subkriterianya?')) {
            return;
        }
        $('#hapusKodeKriteria').val(kode);
        $('#formHapusKriteria').trigger('submit');
    });

    $(document).on('click', '.btn-edit-subkriteria', function () {
        const button = $(this);
        $('#formSubAction').val('update_subkriteria');
        $('#subId').val(button.data('id'));
        $('#subKodeKriteria').val(button.data('kode'));
        $('#namaSubkriteria').val(button.data('nama'));
        $('#nilaiBobot').val(button.data('bobot'));
        $('#modalSubLabel').text('Edit Subkriteria');
    });

    $('#modalSubkriteria').on('show.bs.modal', function (event) {
        const trigger = $(event.relatedTarget);
        if (trigger.hasClass('btn-add-sub')) {
            $('#formSubAction').val('create_subkriteria');
            $('#subId').val('');
            $('#subKodeKriteria').val(trigger.data('kode'));
            $('#namaSubkriteria').val('');
            $('#nilaiBobot').val('0.5');
            $('#modalSubLabel').text('Tambah Subkriteria');
        }
    });

    $(document).on('click', '.btn-hapus-subkriteria', function () {
        const id = String($(this).data('id') || '');
        const nama = String($(this).data('nama') || '');
        if (!window.confirm('Hapus subkriteria "' + nama + '"?')) {
            return;
        }
        $('#hapusSubId').val(id);
        $('#formHapusSub').trigger('submit');
    });
});
