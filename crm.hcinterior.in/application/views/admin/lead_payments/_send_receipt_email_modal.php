<!-- Shared Modal: Send Lead Payment Receipt / Invoice Email -->
<div class="modal fade" id="sendLeadReceiptEmailModal" tabindex="-1" role="dialog" aria-labelledby="sendLeadReceiptEmailModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content" style="border-radius: 8px; overflow: hidden; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.22);">
            <div class="modal-header" style="background: #1e293b; color: #fff; padding: 14px 20px;">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #fff; opacity: 0.85; font-size: 24px;">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="sendLeadReceiptEmailModalLabel" style="font-weight: 700;">
                    <i class="fa fa-envelope text-info" style="margin-right: 6px;"></i> Send Payment Invoice / Receipt Email
                </h4>
            </div>
            <form id="send_lead_receipt_email_form">
                <input type="hidden" name="payment_id" id="email_modal_payment_id" value="">
                <input type="hidden" name="lead_id" id="email_modal_lead_id" value="">
                <div class="modal-body" style="padding: 20px; background: #ffffff;">
                    <div class="alert alert-info" style="font-size: 12px; margin-bottom: 16px; border-radius: 6px;">
                        <i class="fa fa-file-pdf-o"></i>
                        Sending <strong id="email_modal_scope_label">Payment Receipt PDF</strong> for
                        <strong id="email_modal_lead_name">Client</strong>
                        (<strong id="email_modal_amount">₹ 0.00</strong>).
                    </div>

                    <div class="form-group">
                        <label style="font-weight: 600; color: #1e293b; font-size: 13px;">
                            Client Recipient Email <span class="text-danger">*</span>
                        </label>
                        <input type="email" name="recipient_email" id="email_modal_recipient" class="form-control" required placeholder="client@example.com" style="border-radius: 6px;">
                        <span class="help-block text-muted" style="font-size: 11px; margin-bottom: 0;">
                            Pre-filled from lead profile when available; edit if sending to another address.
                        </span>
                    </div>

                    <div class="form-group">
                        <label style="font-weight: 600; color: #1e293b; font-size: 13px;">
                            CC Email (Optional)
                        </label>
                        <input type="email" name="cc_email" id="email_modal_cc" class="form-control" placeholder="optional-cc@example.com" style="border-radius: 6px;">
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-weight: 600; color: #1e293b; font-size: 13px;">
                            Message / Note (Optional)
                        </label>
                        <textarea name="custom_message" id="email_modal_message" class="form-control" rows="3" placeholder="Optional note to include in the email body along with the attached Invoice PDF..." style="border-radius: 6px; font-size: 13px;"></textarea>
                    </div>

                    <div id="email_modal_feedback" style="margin-top: 12px; display: none;"></div>
                </div>
                <div class="modal-footer" style="padding: 13px 20px; background: #f8fafc; border-top: 1px solid #e2e8f0;">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="btn_confirm_send_receipt_email" style="font-weight: 600;">
                        <i class="fa fa-paper-plane"></i> Send Receipt Email
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script type="text/javascript">
(function() {
    if (window._hcLeadReceiptEmailBound) return;
    window._hcLeadReceiptEmailBound = true;

    function initLeadReceiptEmailModal() {
        var $ = window.jQuery;
        if (!$) return;
        var baseUrl = '<?= base_url() ?>';

        $(document).on('click', '.btn-send-receipt-email', function(e) {
            e.preventDefault();
            e.stopPropagation();

            var $btn = $(this);
            var paymentId = $btn.attr('data-payment-id') || '';
            var leadId = $btn.attr('data-lead-id') || '';
            var email = $btn.attr('data-email') || '';
            var clientName = $btn.attr('data-name') || ('Lead #' + leadId);
            var amount = $btn.attr('data-amount') || '';
            var scopeLabel = paymentId ? ('Receipt #' + paymentId + ' Invoice PDF') : ('Consolidated Lead #' + leadId + ' Invoice PDF');

            $('#email_modal_payment_id').val(paymentId);
            $('#email_modal_lead_id').val(leadId);
            $('#email_modal_recipient').val(email);
            $('#email_modal_cc').val('');
            $('#email_modal_message').val('');
            $('#email_modal_lead_name').text(clientName);
            $('#email_modal_amount').text(amount || 'Payment Summary');
            $('#email_modal_scope_label').text(scopeLabel);
            $('#email_modal_feedback').hide().html('');

            $('#sendLeadReceiptEmailModal').modal('show');
        });

        $(document).on('submit', '#send_lead_receipt_email_form', function(e) {
            e.preventDefault();
            var $btn = $('#btn_confirm_send_receipt_email');
            var recipient = $.trim($('#email_modal_recipient').val());
            if (!recipient) {
                alert('Please enter a valid recipient email address.');
                return;
            }

            $btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Sending...');
            $('#email_modal_feedback').hide().html('');

            $.ajax({
                url: baseUrl + 'admin/lead_payments/send_receipt_email',
                type: 'POST',
                dataType: 'json',
                data: {
                    payment_id: $('#email_modal_payment_id').val(),
                    lead_id: $('#email_modal_lead_id').val(),
                    recipient_email: recipient,
                    cc_email: $.trim($('#email_modal_cc').val()),
                    custom_message: $.trim($('#email_modal_message').val())
                },
                success: function(res) {
                    $btn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> Send Receipt Email');
                    if (res && res.status === 'success') {
                        $('#email_modal_feedback')
                            .html('<div class="alert alert-success" style="margin-bottom:0; font-size:12px;"><i class="fa fa-check-circle"></i> ' + $('<div>').text(res.message).html() + '</div>')
                            .show();
                        if (typeof toastr !== 'undefined') {
                            toastr.success(res.message);
                        }
                        setTimeout(function() {
                            $('#sendLeadReceiptEmailModal').modal('hide');
                        }, 900);
                    } else {
                        var errMsg = (res && res.message) ? res.message : 'Unable to send receipt email.';
                        $('#email_modal_feedback')
                            .html('<div class="alert alert-danger" style="margin-bottom:0; font-size:12px;"><i class="fa fa-exclamation-triangle"></i> ' + $('<div>').text(errMsg).html() + '</div>')
                            .show();
                        if (typeof toastr !== 'undefined') {
                            toastr.error(errMsg);
                        }
                    }
                },
                error: function() {
                    $btn.prop('disabled', false).html('<i class="fa fa-paper-plane"></i> Send Receipt Email');
                    $('#email_modal_feedback')
                        .html('<div class="alert alert-danger" style="margin-bottom:0; font-size:12px;">Server error while sending receipt email.</div>')
                        .show();
                }
            });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initLeadReceiptEmailModal);
    } else {
        initLeadReceiptEmailModal();
    }
})();
</script>
