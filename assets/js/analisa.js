/* global jQuery */
$(function () {
    $('#checkAll').on('change', function () {
        $('.check-item').prop('checked', $(this).is(':checked'));
    });

    $(document).on('change', '.check-item', function () {
        const total = $('.check-item').length;
        const checked = $('.check-item:checked').length;
        $('#checkAll').prop('checked', total > 0 && total === checked);
    });
});
