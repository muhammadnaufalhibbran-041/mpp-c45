/* global jQuery, bootstrap */
$(function () {
    function setSidebarOpen(isOpen) {
        $('#sidebar').toggleClass('is-open', isOpen);
        $('#sidebarBackdrop').toggleClass('is-visible', isOpen).attr('aria-hidden', isOpen ? 'false' : 'true');
        $('body').toggleClass('overflow-hidden', isOpen && window.matchMedia('(max-width: 991.98px)').matches);
    }

    $('#sidebarToggle').on('click', function () {
        setSidebarOpen(true);
    });

    $('#sidebarClose, #sidebarBackdrop').on('click', function () {
        setSidebarOpen(false);
    });

    $(window).on('resize', function () {
        if (window.matchMedia('(min-width: 992px)').matches) {
            setSidebarOpen(false);
        }
    });

    $('.alert[data-autohide="true"]').each(function () {
        const alertEl = this;
        window.setTimeout(function () {
            const instance = bootstrap.Alert.getOrCreateInstance(alertEl);
            instance.close();
        }, 4500);
    });

    $('#formProsesC45').on('submit', function (event) {
        if (!window.confirm('Jalankan perhitungan Decision Tree C4.5 pada data terfilter? Halaman mungkin sebentar tidak responsif.')) {
            event.preventDefault();
            return;
        }
        const $btn = $('#btnProsesC45');
        $btn.prop('disabled', true).addClass('btn-loading');
        $btn.html('<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Memproses…');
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
        if (!window.confirm('Yakin hapus barang "' + nama + '" (' + kode + ')? Data terkait bobot/transformasi ikut terhapus.')) {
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
        if (!window.confirm('Yakin hapus kriteria ' + kode + ' beserta seluruh subkriterianya?')) {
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
        if (!window.confirm('Yakin hapus subkriteria "' + nama + '"?')) {
            return;
        }
        $('#hapusSubId').val(id);
        $('#formHapusSub').trigger('submit');
    });
});
