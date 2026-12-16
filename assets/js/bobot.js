/* global jQuery */
$(function () {
    function syncBobotField($select) {
        const bobot = $select.find('option:selected').data('bobot');
        const target = $select.data('bobot-target');
        if (!target) {
            return;
        }
        const $input = $(target);
        if (!$input.length) {
            return;
        }
        if (bobot === undefined || bobot === null || bobot === '') {
            $input.val('');
            return;
        }
        $input.val(bobot);
    }

    $(document).on('change', '.select-subkriteria', function () {
        syncBobotField($(this));
    });

    $('.select-subkriteria').each(function () {
        syncBobotField($(this));
    });
});
