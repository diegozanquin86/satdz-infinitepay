/* global jQuery, ajaxurl, satdpagaRefundAdmin */
(function ($) {
    'use strict';
    $(document).on('click', '.satdpaga-verify-refund', function () {
        var button = $(this), feedback = button.closest('td').find('.satdpaga-refund-feedback');
        var data = { order_id: button.attr('data-order-id'), nonce: button.attr('data-nonce') };
        function show(message) { feedback.text(message); }
        function failure(xhr) {
            var response = xhr && xhr.responseJSON;
            show(response && response.data && response.data.message ? response.data.message : satdpagaRefundAdmin.networkError);
            button.prop('disabled', false);
        }
        button.prop('disabled', true);
        show(satdpagaRefundAdmin.checking);
        $.post(ajaxurl, $.extend({}, data, { action: 'satdpaga_verify_refund' }))
            .done(function (response) {
                if (!response || !response.success || !response.data || !response.data.confirmation) {
                    failure({ responseJSON: response }); return;
                }
                if (!window.confirm(response.data.confirmation)) {
                    show(satdpagaRefundAdmin.cancelled);
                    button.prop('disabled', false);
                    return;
                }
                show(satdpagaRefundAdmin.recording);
                $.post(ajaxurl, $.extend({}, data, { action: 'satdpaga_confirm_refund', confirmed: '1' }))
                    .done(function (result) {
                        if (!result || !result.success) { failure({ responseJSON: result }); return; }
                        show(result.data.message);
                        window.location.reload();
                    }).fail(failure);
            }).fail(failure);
    });
}(jQuery));
