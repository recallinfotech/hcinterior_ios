<?php
$CI = &get_instance();
$leads_id = $leads_details->leads_id;

$is_dm_manager = ($this->session->userdata('designations_id') == 158);
$can_record_payment = (!empty(can_action('55', 'edited')) && !$is_dm_manager);
$can_delete_payment = (!empty(can_action('55', 'deleted')) && !$is_dm_manager);

// Check if editing a payment record
$sub_active = 1;
$payment_id = $this->uri->segment(6);
$payment_info = null;
if (!empty($payment_id)) {
    $payment_info = get_row('tbl_client_lead_payment', array('id' => $payment_id, 'lead_id' => $leads_id));
    if (!empty($payment_info) && $can_record_payment) {
        $sub_active = 2;
    }
}

// Fetch latest associated quotation (from proposals table)
$CI->db->select('*');
$CI->db->from('proposals');
$CI->db->group_start();
$CI->db->where('lead_id', $leads_id);
if (!empty($leads_details->converted_client_id)) {
    $CI->db->or_where('client_id', $leads_details->converted_client_id);
}
$CI->db->group_end();
$CI->db->order_by('id', 'DESC');
$latest_proposal = $CI->db->get()->row();

$latest_boq_amount = 0.00;
$latest_proposal_id = null;
$latest_proposal_ref = '';
if (!empty($latest_proposal)) {
    $latest_proposal_id = $latest_proposal->id;
    $latest_proposal_ref = $latest_proposal->ref_no;
    if (!empty($latest_proposal->totalToBePaid) && floatval($latest_proposal->totalToBePaid) > 0) {
        $latest_boq_amount = floatval($latest_proposal->totalToBePaid);
    } elseif (!empty($latest_proposal->grand_total) && floatval($latest_proposal->grand_total) > 0) {
        $latest_boq_amount = floatval($latest_proposal->grand_total);
    }
}

// Fetch all payment records for this lead
$CI->db->select('*');
$CI->db->from('tbl_client_lead_payment');
$CI->db->where('lead_id', $leads_id);
$CI->db->order_by('payment_date', 'DESC');
$CI->db->order_by('id', 'DESC');
$all_payments = $CI->db->get()->result();

// Summary calculations
$total_advance_collected = 0.00;
if (!empty($all_payments)) {
    foreach ($all_payments as $p) {
        $total_advance_collected += floatval($p->advance_payment);
    }
}

// Display BOQ Amount (from latest quotation or fallback to latest payment record)
$display_boq_amount = $latest_boq_amount;
if ($display_boq_amount <= 0 && !empty($all_payments)) {
    $display_boq_amount = floatval($all_payments[0]->boq_amount);
}
$pending_balance = max(0, $display_boq_amount - $total_advance_collected);
$advance_percentage = ($display_boq_amount > 0) ? min(100, round(($total_advance_collected / $display_boq_amount) * 100, 1)) : 0;
$lead_display_name = !empty($leads_details->contact_name) ? $leads_details->contact_name : (!empty($leads_details->lead_name) ? $leads_details->lead_name : 'Lead #' . $leads_id);
$lead_email_addr = trim((string)($leads_details->email ?? ''));
?>

<!-- KPI / Metric Cards -->
<div class="row" style="margin-bottom: 20px;">
    <div class="col-md-3 col-sm-6">
        <div class="panel widget" style="border-left: 4px solid #3c8dbc; box-shadow: 0 1px 3px rgba(0,0,0,0.08);">
            <div class="panel-body" style="padding: 15px;">
                <div class="text-muted text-uppercase" style="font-size: 11px; font-weight: 600; letter-spacing: .5px;">
                    <?= lang('boq_amount') ?>
                </div>
                <div style="font-size: 22px; font-weight: 700; color: #3c8dbc; margin-top: 5px;">
                    ₹ <?= number_format($display_boq_amount, 2) ?>
                </div>
                <div style="font-size: 11px; color: #777; margin-top: 4px;">
                    <?php if (!empty($latest_proposal_ref)) { ?>
                        <i class="fa fa-file-text-o"></i> <?= htmlspecialchars($latest_proposal_ref) ?>
                    <?php } else { ?>
                        <span class="text-muted">No quotation linked</span>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-sm-6">
        <div class="panel widget" style="border-left: 4px solid #00a65a; box-shadow: 0 1px 3px rgba(0,0,0,0.08);">
            <div class="panel-body" style="padding: 15px;">
                <div class="text-muted text-uppercase" style="font-size: 11px; font-weight: 600; letter-spacing: .5px;">
                    Total Advance Received
                </div>
                <div style="font-size: 22px; font-weight: 700; color: #00a65a; margin-top: 5px;">
                    ₹ <?= number_format($total_advance_collected, 2) ?>
                </div>
                <div style="font-size: 11px; color: #777; margin-top: 4px;">
                    <?php if ($display_boq_amount > 0) { ?>
                        <span class="label label-success" style="font-size: 10px;"><?= $advance_percentage ?>% of BOQ</span>
                    <?php } else { ?>
                        <span class="text-muted"><?= count($all_payments) ?> transaction(s)</span>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-sm-6">
        <div class="panel widget" style="border-left: 4px solid #f39c12; box-shadow: 0 1px 3px rgba(0,0,0,0.08);">
            <div class="panel-body" style="padding: 15px;">
                <div class="text-muted text-uppercase" style="font-size: 11px; font-weight: 600; letter-spacing: .5px;">
                    Pending Balance
                </div>
                <div style="font-size: 22px; font-weight: 700; color: #f39c12; margin-top: 5px;">
                    ₹ <?= number_format($pending_balance, 2) ?>
                </div>
                <div style="font-size: 11px; color: #777; margin-top: 4px;">
                    <?php if ($display_boq_amount > 0 && $pending_balance == 0 && $total_advance_collected > 0) { ?>
                        <span class="label label-primary" style="font-size: 10px;">Fully Paid</span>
                    <?php } else { ?>
                        <span class="text-muted">Remaining to be collected</span>
                    <?php } ?>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-3 col-sm-6">
        <div class="panel widget" style="border-left: 4px solid #605ca8; box-shadow: 0 1px 3px rgba(0,0,0,0.08);">
            <div class="panel-body" style="padding: 15px;">
                <div class="text-muted text-uppercase" style="font-size: 11px; font-weight: 600; letter-spacing: .5px;">
                    Total Entries
                </div>
                <div style="font-size: 22px; font-weight: 700; color: #605ca8; margin-top: 5px;">
                    <?= count($all_payments) ?>
                </div>
                <div style="font-size: 11px; color: #777; margin-top: 4px;">
                    <span class="text-muted">Recorded payments</span>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($all_payments)) { ?>
    <!-- Invoice PDF & Receipt Email Section -->
    <div class="panel panel-default" style="border: 1px solid #cbd5e1; border-left: 4px solid #1d4ed8; border-radius: 6px; margin-bottom: 18px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
        <div class="panel-body" style="padding: 14px 18px;">
            <div class="row" style="display: flex; align-items: center; flex-wrap: wrap;">
                <div class="col-md-7 col-sm-12">
                    <div style="font-size: 14px; font-weight: 700; color: #0f172a;">
                        <i class="fa fa-file-pdf-o text-danger" style="margin-right: 6px;"></i>
                        Lead Payment Invoice &amp; Receipt Actions
                    </div>
                    <div style="font-size: 12px; color: #475569; margin-top: 3px;">
                        Invoice Ref: <strong>HCIP/INV/LD-<?= intval($leads_id) ?></strong>
                        &nbsp;|&nbsp; Client: <strong><?= htmlspecialchars($lead_display_name) ?></strong>
                        &nbsp;|&nbsp; Email:
                        <strong><?= !empty($lead_email_addr) ? htmlspecialchars($lead_email_addr) : '<span class="text-danger">Not set on lead</span>' ?></strong>
                    </div>
                </div>
                <div class="col-md-5 col-sm-12 text-right" style="margin-top: 6px;">
                    <a href="<?= base_url('admin/lead_payments/lead_invoice_pdf/' . $leads_id) ?>" target="_blank" class="btn btn-sm btn-danger" style="font-weight: 600;">
                        <i class="fa fa-file-pdf-o"></i> View Invoice PDF
                    </a>
                    <button type="button"
                        class="btn btn-sm btn-primary btn-send-receipt-email"
                        data-lead-id="<?= intval($leads_id) ?>"
                        data-email="<?= htmlspecialchars($lead_email_addr) ?>"
                        data-name="<?= htmlspecialchars($lead_display_name) ?>"
                        data-amount="₹ <?= number_format($total_advance_collected, 2) ?>"
                        style="margin-left: 6px; font-weight: 600;">
                        <i class="fa fa-envelope"></i> Send Receipt Email
                    </button>
                </div>
            </div>
        </div>
    </div>
<?php } ?>

<div class="nav-tabs-custom">
    <!-- Tabs within a box -->
    <ul class="nav nav-tabs">
        <li class="<?= $sub_active == 1 ? 'active' : ''; ?>">
            <a href="#all_payments" data-toggle="tab">
                <i class="fa fa-list"></i> <?= lang('all_payments') ?> (<?= count($all_payments) ?>)
            </a>
        </li>
        <?php if ($can_record_payment) { ?>
            <li class="<?= $sub_active == 2 ? 'active' : ''; ?>">
                <a href="#record_payment" data-toggle="tab">
                    <i class="fa fa-plus-circle"></i> <?= !empty($payment_info) ? 'Edit Payment' : lang('record_payment') ?>
                </a>
            </li>
        <?php } ?>
        <li class="pull-right">
            <a href="<?= base_url('admin/lead_payments?lead_id=' . $leads_id) ?>" target="_blank" class="text-primary font-bold" style="background: #eff6ff; border-radius: 4px;">
                <i class="fa fa-inr"></i> View In Lead Payments List <i class="fa fa-external-link" style="font-size: 10px;"></i>
            </a>
        </li>
    </ul>

    <div class="tab-content bg-white" style="padding: 20px;">
        <!-- TAB 1: ALL PAYMENTS TABLE -->
        <div class="tab-pane <?= $sub_active == 1 ? 'active' : ''; ?>" id="all_payments">
            <div class="table-responsive">
                <table class="table table-striped table-hover dataTable" cellspacing="0" width="100%">
                    <thead>
                        <tr style="background: #f8fafc; color: #475569;">
                            <th style="width: 30px;">#</th>
                            <th><?= lang('payment_date') ?></th>
                            <th><?= lang('advance_payment') ?></th>
                            <th><?= lang('boq_amount') ?></th>
                            <th>Quotation Ref</th>
                            <th><?= lang('payment_method') ?></th>
                            <th>Transaction / UTR #</th>
                            <th>Payment Screenshot</th>
                            <th>Notes</th>
                            <th>Status</th>
                            <th>Recorded By & On</th>
                            <th class="col-options no-sort text-right"><?= lang('action') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($all_payments)) {
                            $sn = 1;
                            foreach ($all_payments as $v_payment) {
                                $created_user = $this->items_model->check_by(array('user_id' => $v_payment->created_by), 'tbl_users');
                                $file_data = null;
                                if (!empty($v_payment->payment_file)) {
                                    $file_data = json_decode($v_payment->payment_file, true);
                                    if (!is_array($file_data)) {
                                        $file_data = array('path' => $v_payment->payment_file, 'fileName' => basename($v_payment->payment_file));
                                    }
                                }
                        ?>
                                <tr id="leads_payment_<?= $v_payment->id ?>">
                                    <td><?= $sn++ ?></td>
                                    <td>
                                        <i class="fa fa-calendar text-muted"></i>
                                        <?= !empty($v_payment->payment_date) ? date('d M Y', strtotime($v_payment->payment_date)) : '-' ?>
                                    </td>
                                    <td>
                                        <span class="label label-success" style="font-size: 13px; font-weight: 600; padding: 4px 8px;">
                                            ₹ <?= number_format($v_payment->advance_payment, 2) ?>
                                        </span>
                                    </td>
                                    <td>
                                        ₹ <?= number_format($v_payment->boq_amount, 2) ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($v_payment->proposal_ref_no)) { ?>
                                            <?php if (!empty($v_payment->proposal_id)) { ?>
                                                <a href="<?= base_url('admin/proposals/createnewproposal/edit_proposals/' . $v_payment->proposal_id) ?>" target="_blank" class="text-primary font-bold">
                                                    <i class="fa fa-file-text-o"></i> <?= htmlspecialchars($v_payment->proposal_ref_no) ?>
                                                </a>
                                            <?php } else { ?>
                                                <span class="text-muted"><i class="fa fa-file-text-o"></i> <?= htmlspecialchars($v_payment->proposal_ref_no) ?></span>
                                            <?php } ?>
                                        <?php } else { ?>
                                            <span class="text-muted">-</span>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-gray" style="font-weight: 500;">
                                            <?= htmlspecialchars(!empty($v_payment->payment_method) ? $v_payment->payment_method : 'N/A') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?= !empty($v_payment->transaction_id) ? htmlspecialchars($v_payment->transaction_id) : '<span class="text-muted">-</span>' ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($file_data) && !empty($file_data['path'])) { ?>
                                            <a href="<?= base_url($file_data['path']) ?>" target="_blank" class="btn btn-xs btn-default text-primary" title="View / Download Payment Screenshot">
                                                <i class="fa fa-paperclip"></i> <?= htmlspecialchars($file_data['fileName'] ?? 'View File') ?>
                                            </a>
                                        <?php } else { ?>
                                            <span class="text-muted">-</span>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($v_payment->payment_notes)) { ?>
                                            <span title="<?= htmlspecialchars($v_payment->payment_notes) ?>">
                                                <?= htmlspecialchars(substr($v_payment->payment_notes, 0, 50)) ?><?= strlen($v_payment->payment_notes) > 50 ? '...' : '' ?>
                                            </span>
                                        <?php } else { ?>
                                            <span class="text-muted">-</span>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <?php if (!empty($v_payment->status) && $v_payment->status === 'approved') { ?>
                                            <span class="label label-success" style="font-size: 11px;"><i class="fa fa-check-circle"></i> Approved</span>
                                        <?php } elseif (!empty($v_payment->status) && $v_payment->status === 'rejected') { ?>
                                            <span class="label label-danger" style="font-size: 11px;" title="Reason: <?= htmlspecialchars($v_payment->rejection_reason ?? '') ?>"><i class="fa fa-times-circle"></i> Rejected</span>
                                        <?php } else { ?>
                                            <span class="label label-warning" style="font-size: 11px;"><i class="fa fa-clock-o"></i> Pending</span>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <small class="text-muted">
                                            <i class="fa fa-user"></i> <?= !empty($created_user) ? htmlspecialchars($created_user->username) : 'System' ?><br>
                                            <i class="fa fa-clock-o"></i> <?= !empty($v_payment->createdate) ? date('d M Y, h:i A', strtotime($v_payment->createdate)) : '-' ?>
                                        </small>
                                    </td>
                                    <td class="text-right" style="white-space: nowrap;">
                                        <a href="<?= base_url('admin/lead_payments/invoice_pdf/' . $v_payment->id) ?>" target="_blank" class="btn btn-xs btn-danger" title="View Simple Invoice PDF">
                                            <i class="fa fa-file-pdf-o"></i> Invoice PDF
                                        </a>
                                        <button type="button"
                                            class="btn btn-xs btn-info btn-send-receipt-email"
                                            data-payment-id="<?= $v_payment->id ?>"
                                            data-lead-id="<?= intval($leads_id) ?>"
                                            data-email="<?= htmlspecialchars($lead_email_addr) ?>"
                                            data-name="<?= htmlspecialchars($lead_display_name) ?>"
                                            data-amount="₹ <?= number_format($v_payment->advance_payment, 2) ?>"
                                            title="Email Payment Receipt PDF">
                                            <i class="fa fa-envelope"></i> Email
                                        </button>
                                        <?php if (!$is_dm_manager && $can_record_payment) { ?>
                                            <a href="<?= base_url('admin/leads/leads_details/' . $leads_id . '/payment/' . $v_payment->id) ?>" class="btn btn-xs btn-primary" title="Edit">
                                                <i class="fa fa-pencil"></i>
                                            </a>
                                        <?php } ?>
                                        <?php if (!$is_dm_manager && $can_delete_payment) { ?>
                                            <?php echo ajax_anchor(
                                                base_url("admin/leads/delete_lead_payment/" . $leads_id . '/' . $v_payment->id),
                                                "<i class='btn btn-xs btn-danger fa fa-trash-o'></i>",
                                                array("class" => "", "title" => lang('delete'), "data-fade-out-on-success" => "#leads_payment_" . $v_payment->id)
                                            ); ?>
                                        <?php } ?>
                                    </td>
                                </tr>
                        <?php }
                        } else { ?>
                            <tr>
                                <td colspan="12" class="text-center text-muted" style="padding: 30px;">
                                    <i class="fa fa-info-circle fa-2x"></i><br>
                                    No payment records found for this lead.
                                    <?php if ($can_record_payment) { ?>
                                        <br><br>
                                        <a href="#record_payment" data-toggle="tab" class="btn btn-sm btn-primary">
                                            <i class="fa fa-plus"></i> Record Advance Payment
                                        </a>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TAB 2: RECORD / EDIT PAYMENT FORM -->
        <?php if ($can_record_payment) { ?>
            <div class="tab-pane <?= $sub_active == 2 ? 'active' : ''; ?>" id="record_payment">
                <?php
                $form_action = base_url('admin/leads/save_lead_payment/' . $leads_id . (!empty($payment_info) ? '/' . $payment_info->id : ''));
                $boq_val = !empty($payment_info) ? $payment_info->boq_amount : $latest_boq_amount;
                $advance_val = !empty($payment_info) ? $payment_info->advance_payment : '';
                $p_date_val = !empty($payment_info->payment_date) ? $payment_info->payment_date : date('Y-m-d');
                $p_method_val = !empty($payment_info->payment_method) ? $payment_info->payment_method : '';
                $notes_val = !empty($payment_info->payment_notes) ? $payment_info->payment_notes : '';
                $prop_id_val = !empty($payment_info->proposal_id) ? $payment_info->proposal_id : $latest_proposal_id;
                $prop_ref_val = !empty($payment_info->proposal_ref_no) ? $payment_info->proposal_ref_no : $latest_proposal_ref;
                ?>

                <div class="panel panel-default" style="border: 1px solid #e2e8f0; border-radius: 6px;">
                    <div class="panel-heading" style="background: #f8fafc; font-weight: 600; padding: 12px 20px;">
                        <i class="fa fa-credit-card text-primary"></i>
                        <?= !empty($payment_info) ? 'Edit Advance Payment Entry' : 'Record New Advance Payment' ?>
                    </div>
                    <div class="panel-body" style="padding: 25px;">
                        <!-- Quotation Context Alert -->
                        <div class="alert alert-info" style="border-radius: 4px; padding: 12px 18px; margin-bottom: 25px;">
                            <div class="row">
                                <div class="col-md-7">
                                    <strong><i class="fa fa-info-circle"></i> Associated Quotation:</strong>
                                    <?php if (!empty($prop_ref_val)) { ?>
                                        <span class="label label-primary" style="font-size: 11px;"><?= htmlspecialchars($prop_ref_val) ?></span>
                                        <?php if (!empty($prop_id_val)) { ?>
                                            &nbsp;<a href="<?= base_url('admin/proposals/createnewproposal/edit_proposals/' . $prop_id_val) ?>" target="_blank" style="text-decoration: underline; color: #fff;">(View Quotation)</a>
                                        <?php } ?>
                                    <?php } else { ?>
                                        <span class="text-white">No quotation currently associated with this lead.</span>
                                    <?php } ?>
                                </div>
                                <div class="col-md-5 text-right">
                                    <strong>Latest BOQ Amount:</strong> ₹ <?= number_format($latest_boq_amount, 2) ?>
                                </div>
                            </div>
                        </div>

                        <form role="form" id="lead_payment_form" action="<?= $form_action ?>" method="post" enctype="multipart/form-data" class="form-horizontal">
                            <!-- Hidden Quotation Fields -->
                            <input type="hidden" name="proposal_id" value="<?= htmlspecialchars($prop_id_val ?? '') ?>">
                            <input type="hidden" name="proposal_ref_no" value="<?= htmlspecialchars($prop_ref_val ?? '') ?>">

                            <!-- BOQ Amount -->
                            <div class="form-group">
                                <label class="col-lg-3 control-label font-bold">
                                    <?= lang('boq_amount') ?> (₹) <span class="text-danger">*</span>
                                </label>
                                <div class="col-lg-6">
                                    <div class="input-group">
                                        <div class="input-group-addon">₹</div>
                                        <input type="number" step="0.01" min="0" required name="boq_amount" class="form-control" value="<?= htmlspecialchars($boq_val) ?>" placeholder="e.g. 150000.00">
                                    </div>
                                    <span class="help-block text-muted" style="margin-bottom: 0; font-size: 12px;">
                                        <i class="fa fa-info-circle"></i> Auto-collected from latest quotation. Can be modified if needed.
                                    </span>
                                </div>
                            </div>

                            <!-- Advance Payment Amount -->
                            <div class="form-group">
                                <label class="col-lg-3 control-label font-bold">
                                    <?= lang('advance_payment') ?> (₹) <span class="text-danger">*</span>
                                </label>
                                <div class="col-lg-6">
                                    <div class="input-group">
                                        <div class="input-group-addon">₹</div>
                                        <input type="number" step="0.01" min="0.01" required name="advance_payment" class="form-control" value="<?= htmlspecialchars($advance_val) ?>" placeholder="e.g. 50000.00">
                                    </div>
                                    <span class="help-block text-muted" style="margin-bottom: 0; font-size: 12px;">
                                        Enter the advance amount received from the client for this lead.
                                    </span>
                                </div>
                            </div>

                            <!-- Payment Date -->
                            <div class="form-group">
                                <label class="col-lg-3 control-label font-bold">
                                    <?= lang('payment_date') ?> <span class="text-danger">*</span>
                                </label>
                                <div class="col-lg-6">
                                    <div class="input-group">
                                        <input type="text" required name="payment_date" class="form-control datepicker" value="<?= htmlspecialchars($p_date_val) ?>" data-date-format="<?= config_item('date_picker_format') ?? 'yyyy-mm-dd'; ?>">
                                        <div class="input-group-addon">
                                            <i class="fa fa-calendar"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Payment Method -->
                            <div class="form-group">
                                <label class="col-lg-3 control-label font-bold">
                                    <?= lang('payment_method') ?> <span class="text-danger">*</span>
                                </label>
                                <div class="col-lg-6">
                                    <select name="payment_method" id="lead_payment_method" class="form-control select_box" style="width: 100%;">
                                        <option value="">-- Select Payment Method --</option>
                                        <?php
                                        $methods = array(
                                            'Bank Transfer (NEFT/RTGS/IMPS)',
                                            'UPI (GPay / PhonePe / Paytm)',
                                            'Cheque',
                                            'Cash',
                                            'Credit / Debit Card',
                                            'Online Payment Gateway',
                                            'Other'
                                        );
                                        foreach ($methods as $m) {
                                            $selected = ($p_method_val == $m || ($p_method_val == 'Bank Transfer' && strpos($m, 'Bank Transfer') !== false)) ? 'selected' : '';
                                            echo '<option value="' . htmlspecialchars($m) . '" ' . $selected . '>' . htmlspecialchars($m) . '</option>';
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>

                            <!-- Payment Screenshot File -->
                            <div class="form-group">
                                <label class="col-lg-3 control-label font-bold">
                                    Payment Screenshot <span class="text-danger">*</span>
                                </label>
                                <div class="col-lg-6">
                                    <input type="file" name="payment_file" id="lead_payment_file" class="form-control" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx" <?= empty($payment_info->payment_file) ? 'required' : '' ?>>
                                    <span class="help-block text-muted" style="margin-bottom: 0; font-size: 12px;">
                                        Allowed types: JPG, PNG, PDF, DOC, DOCX.
                                        <?php if (!empty($payment_info->payment_file)) {
                                            $curr_file = json_decode($payment_info->payment_file, true);
                                            $curr_path = !empty($curr_file['path']) ? $curr_file['path'] : $payment_info->payment_file;
                                        ?>
                                            <br>Current File: <a href="<?= base_url($curr_path) ?>" target="_blank" class="text-primary font-bold"><i class="fa fa-paperclip"></i> View uploaded payment screenshot</a>
                                        <?php } ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Payment Notes -->
                            <div class="form-group">
                                <label class="col-lg-3 control-label font-bold">
                                    Payment Notes / Remarks
                                </label>
                                <div class="col-lg-6">
                                    <textarea name="payment_notes" rows="3" class="form-control" placeholder="Enter any notes, bank details, branch, or remarks..."><?= htmlspecialchars($notes_val) ?></textarea>
                                </div>
                            </div>

                            <!-- Submit / Cancel -->
                            <div class="form-group" style="margin-top: 30px;">
                                <div class="col-lg-offset-3 col-lg-6">
                                    <button type="submit" class="btn btn-primary btn-lg" style="padding: 8px 24px; font-weight: 600;">
                                        <i class="fa fa-save"></i> <?= !empty($payment_info) ? 'Update Payment' : 'Save Payment' ?>
                                    </button>
                                    <?php if (!empty($payment_info)) { ?>
                                        <a href="<?= base_url('admin/leads/leads_details/' . $leads_id . '/payment') ?>" class="btn btn-default btn-lg" style="margin-left: 10px;">
                                            Cancel
                                        </a>
                                    <?php } ?>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        <?php } ?>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var form = document.getElementById('lead_payment_form');
    if (!form) return;
    var hasExistingFile = <?= !empty($payment_info->payment_file) ? 'true' : 'false' ?>;
    form.addEventListener('submit', function(e) {
        var methodEl = document.getElementById('lead_payment_method');
        var fileEl = document.getElementById('lead_payment_file');
        if (methodEl && (!methodEl.value || methodEl.value.trim() === '')) {
            e.preventDefault();
            alert('Please select Payment Method.');
            if (window.jQuery && jQuery(methodEl).data('select2')) {
                jQuery(methodEl).select2('open');
            } else {
                methodEl.focus();
            }
            return false;
        }
        if (!hasExistingFile && fileEl && (!fileEl.files || fileEl.files.length === 0)) {
            e.preventDefault();
            alert('Please upload Payment Screenshot.');
            fileEl.focus();
            return false;
        }
    });
});
</script>

<?php $this->load->view('admin/lead_payments/_send_receipt_email_modal'); ?>

