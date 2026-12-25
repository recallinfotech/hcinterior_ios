
<?php 
                            $user_id = $this->session->userdata('user_id');
                           $user_type          = $this->session->userdata('user_type'); 
                           $designation_id     = $this->session->userdata('designations_id');
                       //    echo  $designation_id ;
                           ?>
<?php



$payments = get_result(
    'tbl_client_payment_record',
    array(
        'client_id' => $client_details->client_id
    )
);

$url = $this->uri->segment(5);

if ($url == 'payment_record') {

    $id = $this->uri->segment(6);

    $payment_info = $this->db
        ->where('id', $id)
        ->get('tbl_client_payment_record')
        ->row();

} else {

    $id = null;
    $payment_info = null;
}

?>

<?php

$latest_proposal = $this->db
    ->where('client_id', $client_details->client_id)
    ->order_by('id', 'DESC') // ya created_date DESC
    ->limit(1)
    ->get('proposals')
    ->row();

    $total_amount = !empty($latest_proposal)
    ? (float)$latest_proposal->totalToBePaid
    : 0;

 

    $total_paid = $this->db
    ->select_sum('paid_amount')
    ->where('client_id', $client_details->client_id)
    ->get('tbl_client_payment_record')
    ->row()
    ->paid_amount;

    $total_paid = $total_paid ?: 0;

    $balance_amount = $total_amount - $total_paid;

    $received_percentage = 0;

    if ($total_amount > 0) {
        $received_percentage = ($total_paid / $total_amount) * 100;
    }

?>

<?php 
$can_generate_demand = (
    $user_type == 1 ||
    (function_exists('check_permission') && check_permission('generate_demand_action'))
);
$can_view_payment = (
    $user_type == 1 ||
    $this->session->userdata('user_id') == 86 ||
    check_permission('payment_record') ||
    check_permission('payment_records_only_view') ||
    check_permission('payment_records_edit') ||
    $can_generate_demand
);
if ($can_view_payment) { 
?>
<div class="row" style="margin-bottom: 22px;">

    <!-- Total Amount -->
    <div class="col-md-3 col-sm-6" style="margin-bottom: 12px;">
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-top: 3px solid #0284c7; border-radius: 8px; padding: 16px 18px; box-shadow: 0 1px 4px rgba(0,0,0,0.03); display: flex; align-items: center; justify-content: space-between;">
            <div>
                <span style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;">Total Proposal Value</span>
                <div style="font-size: 20px; font-weight: 800; color: #0f172a; margin-top: 4px;">₹<?= number_format($total_amount, 2) ?></div>
            </div>
            <div style="width: 42px; height: 42px; border-radius: 8px; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                <i class="fa fa-file-text-o"></i>
            </div>
        </div>
    </div>

    <!-- Total Paid -->
    <div class="col-md-3 col-sm-6" style="margin-bottom: 12px;">
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-top: 3px solid #10b981; border-radius: 8px; padding: 16px 18px; box-shadow: 0 1px 4px rgba(0,0,0,0.03); display: flex; align-items: center; justify-content: space-between;">
            <div>
                <span style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;">Total Paid</span>
                <div style="font-size: 20px; font-weight: 800; color: #15803d; margin-top: 4px;">₹<?= number_format($total_paid, 2) ?></div>
            </div>
            <div style="width: 42px; height: 42px; border-radius: 8px; background: #dcfce7; color: #16a34a; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                <i class="fa fa-check-circle-o"></i>
            </div>
        </div>
    </div>

    <!-- Balance Amount -->
    <div class="col-md-3 col-sm-6" style="margin-bottom: 12px;">
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-top: 3px solid #f43f5e; border-radius: 8px; padding: 16px 18px; box-shadow: 0 1px 4px rgba(0,0,0,0.03); display: flex; align-items: center; justify-content: space-between;">
            <div>
                <span style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;">Balance Remaining</span>
                <div style="font-size: 20px; font-weight: 800; color: #e11d48; margin-top: 4px;">₹<?= number_format($balance_amount, 2) ?></div>
            </div>
            <div style="width: 42px; height: 42px; border-radius: 8px; background: #ffe4e6; color: #e11d48; display: flex; align-items: center; justify-content: center; font-size: 18px;">
                <i class="fa fa-hourglass-half"></i>
            </div>
        </div>
    </div>

    <!-- Received % -->
    <div class="col-md-3 col-sm-6" style="margin-bottom: 12px;">
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-top: 3px solid #6366f1; border-radius: 8px; padding: 16px 18px; box-shadow: 0 1px 4px rgba(0,0,0,0.03); display: flex; align-items: center; justify-content: space-between;">
            <div style="width: 100%;">
                <div style="display: flex; justify-content: space-between; align-items: center;">
                    <span style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;">Received %</span>
                    <span style="font-size: 14px; font-weight: 800; color: #4f46e5;"><?= number_format($received_percentage, 2) ?>%</span>
                </div>
                <div class="progress" style="height: 6px; margin: 8px 0 0; background: #e2e8f0; border-radius: 4px; box-shadow: none;">
                    <div class="progress-bar" role="progressbar" style="width: <?= min(100, $received_percentage) ?>%; background: linear-gradient(90deg, #6366f1, #3b82f6); border-radius: 4px;"></div>
                </div>
            </div>
        </div>
    </div>

</div>

<?php if ($can_generate_demand) { ?>

<?php
$boqAmount = (float)$total_amount;
$demand_data = get_client_demand_milestones_data($client_details, false);
$plan = $demand_data['plan'];
$milestones = $demand_data['milestones'];
$requiredPercent = $demand_data['required_percent'];
$currentStage = $demand_data['current_stage'];
$first_pending_index = $demand_data['first_pending_index'];

$paidPercent = 0;
if ($total_amount > 0) {
    $paidPercent = ($total_paid / $total_amount) * 100;
}
?>
 
<?php 
if ($paidPercent < $requiredPercent) {
    $requiredAmount = ($total_amount * $requiredPercent) / 100;
    $shortAmount    = $requiredAmount - $total_paid;
?>
    <div style="background: #fff1f2; border: 1px solid #fecdd3; border-left: 4px solid #e11d48; border-radius: 8px; padding: 14px 18px; margin-bottom: 22px;">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px; flex-wrap: wrap; gap: 8px;">
            <div style="display: flex; align-items: center; gap: 8px;">
                <i class="fa fa-exclamation-triangle text-danger" style="font-size: 16px;"></i>
                <strong style="color: #9f1239; font-size: 13px; text-transform: uppercase; letter-spacing: 0.5px;">Milestone Payment Shortfall Alert</strong>
            </div>
            <span class="label label-danger" style="font-size: 11px; padding: 4px 8px; border-radius: 4px;">
                Active Stage: <?= htmlspecialchars($currentStage) ?>
            </span>
        </div>
        <div class="row" style="font-size: 12px; color: #475569;">
            <div class="col-sm-4" style="margin-bottom: 4px;">
                Required by Plan: <strong><?= $requiredPercent ?>% (₹<?= number_format($requiredAmount, 2) ?>)</strong>
            </div>
            <div class="col-sm-4" style="margin-bottom: 4px;">
                Received So Far: <strong class="text-success"><?= round($paidPercent, 2) ?>% (₹<?= number_format($total_paid, 2) ?>)</strong>
            </div>
            <div class="col-sm-4 text-right" style="margin-bottom: 4px;">
                Pending Shortfall: <strong class="text-danger" style="font-size: 14px; font-weight: 800;">₹<?= number_format($shortAmount, 2) ?></strong>
            </div>
        </div>
    </div>
<?php
}
?>

<?php if (!empty($milestones)) { ?>
<div class="panel panel-default" style="border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 1px 4px rgba(0,0,0,0.03); margin-bottom: 24px; overflow: hidden;">
    <div class="panel-heading" style="background: #ffffff; border-bottom: 1px solid #f1f5f9; padding: 14px 18px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
        <div style="font-size: 14px; font-weight: 700; color: #0f172a; display: flex; align-items: center; gap: 8px;">
            <i class="fa fa-calendar-check-o text-primary"></i> 
            <span>Project Payment Milestone Schedule (<?= htmlspecialchars($plan ?: 'Standard Plan') ?>)</span>
        </div>
        <div>
            <a href="<?= base_url('admin/client/payment_schedule_pdf/' . $client_details->client_id) ?>" 
               target="_blank" 
               class="btn btn-xs btn-default" 
               style="font-weight: 600; color: #475569; border-color: #cbd5e1; padding: 5px 12px; border-radius: 4px;">
                <i class="fa fa-file-pdf-o text-danger"></i> Download Payment Schedule
            </a>
        </div>
    </div>

    <div class="table-responsive" style="margin-bottom: 0;">
        <table class="table" style="margin-bottom: 0;">
            <thead>
                <tr style="background: #f8fafc; border-bottom: 1px solid #e2e8f0;">
                    <th style="padding: 12px 18px; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.5px;">STAGE</th>
                    <th style="padding: 12px 18px; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.5px; width: 90px;" class="text-center">%</th>
                    <th style="padding: 12px 18px; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.5px;">AMOUNT</th>
                    <th style="padding: 12px 18px; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.5px; width: 120px;" class="text-center">STATUS</th>
                    <th style="padding: 12px 18px; font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.5px; min-width: 350px;" class="text-center">ACTION / DEMAND LETTER</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($milestones as $index => $row): ?>
                <?php
                $stage_percent = (float)$row['percent'];
                $amount = round(($boqAmount * $stage_percent) / 100, 2);

                $prev_percent = 0;
                for ($j = 0; $j < $index; $j++) {
                    $prev_percent += (float)$milestones[$j]['percent'];
                }
                $prev_expected = round(($boqAmount * $prev_percent) / 100, 2);
                $diff_amount   = round($prev_expected - $total_paid, 2);
                $demand_amount = round($amount + $diff_amount, 2);
                if ($demand_amount < 0) {
                    $demand_amount = 0;
                }
                $is_active_pending = ($index === $first_pending_index);
                ?>
                <tr style="border-bottom: 1px solid #f1f5f9;">
                    <td style="vertical-align: middle; padding: 13px 18px; font-weight: 600; color: #0f172a;">
                        <?= $row['title'] ?>
                    </td>

                    <td style="vertical-align: middle; padding: 13px 18px;" class="text-center">
                        <span style="background: #f1f5f9; color: #334155; font-weight: 700; font-size: 11px; padding: 3px 8px; border-radius: 4px; border: 1px solid #e2e8f0;">
                            <?= $row['percent'] ?>%
                        </span>
                    </td>

                    <td style="vertical-align: middle; padding: 13px 18px; font-weight: 700; color: #0f172a;">
                        ₹ <?= number_format($amount, 2) ?>
                    </td>

                    <td style="vertical-align: middle; padding: 13px 18px;" class="text-center">
                        <?php if ($row['status'] == 'Done') { ?>
                            <span style="background: #dcfce7; color: #15803d; border: 1px solid #bbf7d0; font-size: 11px; font-weight: 700; padding: 4px 12px; border-radius: 20px; display: inline-block;">
                                <i class="fa fa-check"></i> Done
                            </span>
                        <?php } else { ?>
                            <span style="background: #fef3c7; color: #b45309; border: 1px solid #fde68a; font-size: 11px; font-weight: 700; padding: 4px 12px; border-radius: 20px; display: inline-block;">
                                Pending
                            </span>
                        <?php } ?>
                    </td>

                    <td style="vertical-align: middle; padding: 13px 18px;" class="text-center">
                        <?php
                        if (!isset($can_generate_demand)) {
                            $can_generate_demand = ($this->session->userdata('user_type') == 1 || (function_exists('check_permission') && check_permission('generate_demand_action')));
                        }
                        ?>
                        <?php if ($row['demand_status'] == 'Done') { ?>
                            <span style="background: #f8fafc; color: #64748b; border: 1px solid #e2e8f0; font-size: 11px; font-weight: 600; padding: 4px 12px; border-radius: 20px; display: inline-block;">
                                <i class="fa fa-check text-success"></i> Done
                            </span>
                        <?php } elseif (!$can_generate_demand) { ?>
                            <span class="text-muted" style="font-size: 11px;" title="No permission for Generate Demand Action">-</span>
                        <?php } elseif ($is_active_pending) { ?>
                            <div class="btn-group" style="box-shadow: 0 1px 3px rgba(0,0,0,0.06); border-radius: 4px;">
                                <button type="button" 
                                        class="btn btn-xs btn-primary btn-generate-demand"
                                        style="font-weight: 700; padding: 5px 12px; background-color: #2563eb; border-color: #1d4ed8;"
                                        data-stage-index="<?= $index ?>"
                                        data-stage-title="<?= htmlspecialchars($row['title']) ?>"
                                        data-stage-percent="<?= $row['percent'] ?>"
                                        data-stage-amount="<?= number_format($amount, 2, '.', '') ?>"
                                        data-prev-percent="<?= $prev_percent ?>"
                                        data-prev-expected="<?= number_format($prev_expected, 2, '.', '') ?>"
                                        data-total-paid="<?= number_format($total_paid, 2, '.', '') ?>"
                                        data-diff-amount="<?= number_format($diff_amount, 2, '.', '') ?>"
                                        data-demand-amount="<?= number_format($demand_amount, 2, '.', '') ?>"
                                        data-pdf-url="<?= base_url('admin/client/demand_letter_pdf/' . $client_details->client_id . '/' . $index) ?>"
                                        data-client-id="<?= $client_details->client_id ?>"
                                        data-client-name="<?= htmlspecialchars($client_details->name) ?>"
                                        data-client-email="<?= htmlspecialchars($client_details->email) ?>">
                                    <i class="fa fa-file-text-o"></i> Generate Demand Letter
                                </button>
                                <a href="<?= base_url('admin/client/demand_letter_pdf/' . $client_details->client_id . '/' . $index) ?>" 
                                   target="_blank" 
                                   class="btn btn-xs btn-danger" 
                                   style="font-weight: 700; padding: 5px 9px;"
                                   title="Download Demand Letter PDF">
                                    <i class="fa fa-file-pdf-o"></i> PDF
                                </a>
                                <button type="button" 
                                        class="btn btn-xs btn-warning btn-send-demand-email"
                                        style="font-weight: 700; padding: 5px 12px; background-color: #f59e0b; border-color: #d97706; color: #ffffff;"
                                        data-client-id="<?= $client_details->client_id ?>"
                                        data-stage-index="<?= $index ?>"
                                        data-client-name="<?= htmlspecialchars($client_details->name) ?>"
                                        data-client-email="<?= htmlspecialchars($client_details->email) ?>"
                                        data-stage-title="<?= htmlspecialchars($row['title']) ?>"
                                        data-demand-amount="<?= number_format($demand_amount, 2, '.', '') ?>"
                                        title="Send Demand Notice Email to Client">
                                    <i class="fa fa-envelope"></i> Send Mail
                                </button>
                                <button type="button"
                                        class="btn btn-xs btn-success btn-mark-demand-done"
                                        style="font-weight: 700; padding: 5px 12px; background-color: #16a34a; border-color: #15803d; color: #ffffff;"
                                        data-client-id="<?= $client_details->client_id ?>"
                                        data-stage-index="<?= $index ?>"
                                        data-stage-title="<?= htmlspecialchars($row['title']) ?>"
                                        title="Mark this milestone Done and move Demand Letter to next plan step">
                                    <i class="fa fa-check"></i> Done
                                </button>
                            </div>
                        <?php } else { ?>
                            <button type="button" 
                                    class="btn btn-xs btn-default text-muted btn-generate-demand"
                                    style="border: 1px dashed #cbd5e1; font-size: 11px; padding: 4px 10px; border-radius: 4px;"
                                    data-stage-index="<?= $index ?>"
                                    data-stage-title="<?= htmlspecialchars($row['title']) ?>"
                                    data-stage-percent="<?= $row['percent'] ?>"
                                    data-stage-amount="<?= number_format($amount, 2, '.', '') ?>"
                                    data-prev-percent="<?= $prev_percent ?>"
                                    data-prev-expected="<?= number_format($prev_expected, 2, '.', '') ?>"
                                    data-total-paid="<?= number_format($total_paid, 2, '.', '') ?>"
                                    data-diff-amount="<?= number_format($diff_amount, 2, '.', '') ?>"
                                    data-demand-amount="<?= number_format($demand_amount, 2, '.', '') ?>"
                                    data-pdf-url="<?= base_url('admin/client/demand_letter_pdf/' . $client_details->client_id . '/' . $index) ?>"
                                    data-client-id="<?= $client_details->client_id ?>"
                                    data-client-name="<?= htmlspecialchars($client_details->name) ?>"
                                    data-client-email="<?= htmlspecialchars($client_details->email) ?>">
                                <i class="fa fa-clock-o"></i> Generate (Upcoming)
                            </button>
                        <?php } ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php } ?>

<?php } ?>

<section class="panel panel-custom">

    <div class="payment_record">

        <div class="panel-heading">

            <div class="panel-title">

                <strong>
                    <?= lang('Payment Record') ?>
                </strong>

          <?php if($user_type == 1  || check_permission('payment_records_edit')) { ?>

                <button id="new_payment"
                        class="btn btn-xs btn-primary pull-right"
                        style="font-weight: 600; padding: 5px 12px; border-radius: 4px; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                    <i class="fa fa-plus"></i> Add Payment
                </button>
            <?php } ?>
            </div>

        </div>

        <div class="panel-body">

            <!-- PAYMENT FORM -->

            <div class="new_payment mb-lg"
                 style="display: <?= !empty($payment_info) ? 'block' : 'none' ?>">

                <form action="<?= base_url() ?>admin/client/add_payment_record/<?= $id ?>"
                      method="post"
                      enctype="multipart/form-data"
                      class="form-horizontal">

                    <input type="hidden"
                           name="client_id"
                           value="<?= $client_details->client_id ?>">

                    <!-- PAID AMOUNT -->

                    <div class="form-group">

                        <label class="col-lg-4 control-label">

                            Paid Amount
                            <span class="text-danger">*</span>

                        </label>

                        <div class="col-lg-8">

                            <input type="number"
                                   step="0.01"
                                   name="paid_amount"
                                   class="form-control"
                                   value="<?= !empty($payment_info->paid_amount) ? $payment_info->paid_amount : '' ?>"
                                   required>

                        </div>

                    </div>

                    <!-- PAYMENT MODE -->

                    <div class="form-group">

                        <label class="col-lg-4 control-label">

                            Payment Mode
                            <span class="text-danger">*</span>

                        </label>

                        <div class="col-lg-8">

                            <select name="payment_mode"
                                    class="form-control"
                                    required>

                                <option value="">Select Payment Mode</option>

                                <option value="Cash"
                                    <?= (!empty($payment_info->payment_mode) && $payment_info->payment_mode == 'Cash') ? 'selected' : '' ?>>

                                    Cash

                                </option>

                                <option value="UPI"
                                    <?= (!empty($payment_info->payment_mode) && $payment_info->payment_mode == 'UPI') ? 'selected' : '' ?>>

                                    UPI

                                </option>

                                <option value="Cheque"
                                    <?= (!empty($payment_info->payment_mode) && $payment_info->payment_mode == 'Cheque') ? 'selected' : '' ?>>

                                    Cheque

                                </option>

                                <option value="Bank Transfer"
                                    <?= (!empty($payment_info->payment_mode) && $payment_info->payment_mode == 'Bank Transfer') ? 'selected' : '' ?>>

                                    Bank Transfer

                                </option>

                                <option value="Card"
                                    <?= (!empty($payment_info->payment_mode) && $payment_info->payment_mode == 'Card') ? 'selected' : '' ?>>

                                    Card

                                </option>

                            </select>

                        </div>

                    </div>

                    <!-- PAYMENT DATE -->

                    <div class="form-group">

                        <label class="col-lg-4 control-label">

                            Payment Date
                            <span class="text-danger">*</span>

                        </label>

                        <div class="col-lg-8">

                            <input type="date"
                                   name="payment_date"
                                   class="form-control"
                                   value="<?= !empty($payment_info->payment_date) ? $payment_info->payment_date : date('Y-m-d') ?>"
                                   required>

                        </div>

                    </div>

                    <!-- TRANSACTION DETAIL -->

                    <div class="form-group">

                        <label class="col-lg-4 control-label">

                            Transaction Detail
                            <span class="text-danger">*</span>

                        </label>

                        <div class="col-lg-8">

                            <textarea name="transaction_detail"
                                      class="form-control"
                                      rows="3"
                                      required
                                      placeholder="Enter transaction details / UTR / Reference No / Cheque No"><?= !empty($payment_info->transaction_detail) ? $payment_info->transaction_detail : '' ?></textarea>

                        </div>

                    </div>

                    <!-- PAYMENT SCREENSHOT -->

                    <div class="form-group">

                        <label class="col-lg-4 control-label">

                            Payment Screenshot
                            <span class="text-danger">*</span>

                        </label>

                        <div class="col-lg-8">

                            <?php if (!empty($payment_info->payment_screenshot)): ?>
                                <div style="margin-bottom: 8px;">
                                    <?php 
                                        $file_info = json_decode($payment_info->payment_screenshot);
                                        $file_path = !empty($file_info->path) ? $file_info->path : $payment_info->payment_screenshot;
                                        $is_image = (!empty($file_info->is_image) || in_array(strtolower(pathinfo($file_path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp']));
                                    ?>
                                    <?php if ($is_image): ?>
                                        <a href="<?= base_url($file_path) ?>" target="_blank" title="View Current Screenshot">
                                            <img src="<?= base_url($file_path) ?>" style="max-width:120px;max-height:80px;border:1px solid #ccc;padding:3px;border-radius:4px;">
                                        </a>
                                    <?php else: ?>
                                        <a href="<?= base_url($file_path) ?>" target="_blank" class="btn btn-sm btn-info">
                                            <i class="fa fa-file"></i> View Current File
                                        </a>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <input type="file"
                                   name="payment_screenshot"
                                   class="form-control"
                                   accept="image/*,.pdf"
                                   <?= empty($payment_info->payment_screenshot) ? 'required' : '' ?>>

                        </div>

                    </div>

                    <!-- STATUS -->

                    <input type="hidden"
                           name="status"
                           value="Paid">

                    <!-- BUTTON -->

                    <div class="form-group">

                        <div class="col-lg-offset-4 col-lg-8">

                            <button class="btn btn-primary"
                                    type="submit">

                                <?= lang('save') ?>

                            </button>

                        </div>

                    </div>

                </form>

            </div>

            <!-- PAYMENT TABLE -->

            <table class="table table-striped"
                   cellspacing="0"
                   width="100%">

                <thead>

                    <tr>

                        <th>
                            Amount
                        </th>

                        <th>
                            Payment Mode
                        </th>

                        <th>
                            Payment Date
                        </th>

                        <th>
                            Transaction Detail
                        </th>

                        <th>
                            Screenshot
                        </th>

                        <th>
                            Status
                        </th>

                        <th>
                            Date
                        </th>

                        <th style="min-width: 180px; width: 180px; text-align: right;" class="text-right">
                            Action
                        </th>

                    </tr>

                </thead>

                <tbody>

                    <?php
                    if (!empty($payments)) {

                        foreach ($payments as $payment) {
                    ?>

                    <tr>

                        <!-- AMOUNT -->

                        <td>

                            ₹<?= number_format($payment->paid_amount, 2) ?>

                        </td>

                        <!-- MODE -->

                        <td>

                            <?= $payment->payment_mode ?>

                        </td>

                        <!-- PAYMENT DATE -->

                        <td>

                            <?= date(
                                'd M Y',
                                strtotime($payment->payment_date)
                            ) ?>

                        </td>

                        <!-- TRANSACTION -->

                        <td>

                            <?= !empty($payment->transaction_detail)
                                ? $payment->transaction_detail
                                : '-' ?>

                        </td>

                        <!-- SCREENSHOT -->

                        <td>

                            <?php if (!empty($payment->payment_screenshot)): ?>
                                <?php 
                                    $ps_data = json_decode($payment->payment_screenshot);
                                    $ps_path = !empty($ps_data->path) ? $ps_data->path : $payment->payment_screenshot;
                                    $is_img = (!empty($ps_data->is_image) || in_array(strtolower(pathinfo($ps_path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp']));
                                ?>
                                <?php if (!empty($ps_path)): ?>
                                    <?php if ($is_img): ?>
                                        <a href="<?= base_url($ps_path) ?>" target="_blank" title="View Screenshot">
                                            <img src="<?= base_url($ps_path) ?>" alt="Screenshot" style="width:45px;height:45px;object-fit:cover;border:1px solid #ccc;border-radius:4px;padding:2px;">
                                        </a>
                                    <?php else: ?>
                                        <a href="<?= base_url($ps_path) ?>" target="_blank" class="btn btn-xs btn-info" title="View Document">
                                            <i class="fa fa-file-pdf-o"></i> View
                                        </a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            <?php else: ?>
                                -
                            <?php endif; ?>

                        </td>

                        <!-- STATUS -->

                        <td>

                            <span class="label label-success">

                                <?= $payment->status ?>

                            </span>

                        </td>

                        <!-- CREATED DATE -->

                        <td>

                            <?= strftime(
                                config_item('date_format'),
                                strtotime($payment->created_date)
                            ) ?>

                        </td>

                        <!-- ACTION -->

                        <td style="white-space: nowrap; min-width: 180px; text-align: right; vertical-align: middle;">
                            <div style="display: inline-flex; align-items: center; justify-content: flex-end; gap: 6px;">
                                <?php if($user_type == 1  || check_permission('payment_records_edit')) { ?>
                                    <a href="<?= base_url('admin/client/details/' . $client_details->client_id . '/payment_record/' . $payment->id) ?>" 
                                       class="btn btn-xs btn-primary" 
                                       title="Edit Payment"
                                       style="border-radius: 4px; padding: 4px 8px; font-weight: 600;">
                                        <i class="fa fa-pencil-square-o"></i> Edit
                                    </a>
                                <?php } ?>
                                <a href="<?= base_url('admin/client/payment_receipt_pdf/' . $payment->id) ?>" 
                                   target="_blank" 
                                   class="btn btn-xs btn-success" 
                                   style="border-radius: 4px; padding: 4px 10px; font-weight: 600; white-space: nowrap; background-color: #10b981; border-color: #059669;" 
                                   title="Generate Payment Receipt PDF">
                                    <i class="fa fa-file-text-o"></i> Generate Receipt
                                </a>
                            </div>
                        </td>

                    </tr>

                    <?php
                        }
                    }
                    ?>

                </tbody>

            </table>

        </div>

    </div>

</section>

<?php } else { ?>
    <div class="alert alert-danger text-center" style="margin: 20px;">
        <i class="fa fa-lock fa-2x m-b-sm"></i>
        <p><strong>Access Denied</strong></p>
        <p class="text-muted">You do not have permission to view Payment Records.</p>
    </div>
<?php } ?>

<script>

$(document).ready(function () {

    $('#new_payment').click(function () {

        $('.new_payment').toggle('slow');

    });

    <?php if (!empty($can_generate_demand)) { ?>
    function formatInr(val) {
        var num = parseFloat(val);
        if (isNaN(num)) return '₹ 0.00';
        return '₹ ' + num.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    $('.btn-generate-demand').on('click', function () {
        var btn = $(this);
        var stageTitle   = btn.data('stage-title');
        var stagePercent = btn.data('stage-percent');
        var stageAmount  = parseFloat(btn.data('stage-amount')) || 0;
        var prevPercent  = btn.data('prev-percent');
        var prevExpected = parseFloat(btn.data('prev-expected')) || 0;
        var totalPaid    = parseFloat(btn.data('total-paid')) || 0;
        var diffAmount   = parseFloat(btn.data('diff-amount')) || 0;
        var demandAmount = parseFloat(btn.data('demand-amount')) || 0;
        var pdfUrl       = btn.data('pdf-url');
        var clientId     = btn.data('client-id');
        var stageIndex   = btn.data('stage-index');
        var clientEmail  = btn.data('client-email') || '';

        $('#dl_modal_stage_title').text(stageTitle + ' (' + stagePercent + '%)');
        $('#dl_stage_title_badge').text(stageTitle + ' - ' + stagePercent + '%');
        $('#dl_stage_amount').text(formatInr(stageAmount));
        $('#dl_prev_percent').text(prevPercent);
        $('#dl_prev_expected').text(formatInr(prevExpected));
        $('#dl_total_paid').text(formatInr(totalPaid));

        if (diffAmount < 0) {
            $('#dl_diff_label').html('4. Difference (Excess Paid by Client): <span class="label label-success" style="font-size:10px;">Deducted from Demand</span>');
            $('#dl_diff_amount').html('<span style="color: #15803d;">- ' + formatInr(Math.abs(diffAmount)) + '</span>');
        } else if (diffAmount > 0) {
            $('#dl_diff_label').html('4. Difference (Shortfall Unpaid): <span class="label label-danger" style="font-size:10px;">Added to Demand</span>');
            $('#dl_diff_amount').html('<span style="color: #b91c1c;">+ ' + formatInr(diffAmount) + '</span>');
        } else {
            $('#dl_diff_label').html('4. Difference (Previous Stage Balance):');
            $('#dl_diff_amount').html('<span style="color: #0f172a;">₹ 0.00 (Nil)</span>');
        }

        $('#dl_demand_amount').text(formatInr(demandAmount));
        $('#dl_btn_pdf').attr('href', pdfUrl);
        $('#dl_btn_print').attr('data-pdf-url', pdfUrl);

        // Populate email controls
        $('#dl_modal_recipient_email').val(clientEmail);
        $('#dl_modal_email_status').empty();
        $('#dl_btn_modal_send_email')
            .data('client-id', clientId)
            .data('stage-index', stageIndex)
            .prop('disabled', false)
            .html('<i class="fa fa-envelope"></i> Send Mail to Client');

        $('#modal_demand_letter').modal('show');
    });

    $('#dl_btn_print').on('click', function () {
        var url = $(this).attr('data-pdf-url');
        if (url) {
            window.open(url, '_blank');
        }
    });

    // Helper: Send Demand Notice Email via AJAX
    function executeDemandEmail(clientId, stageIndex, recipientEmail, triggerBtn) {
        if (!recipientEmail || recipientEmail.indexOf('@') === -1) {
            alert('Please enter a valid client recipient email address.');
            return;
        }

        if (!confirm('Are you sure you want to send the Payment Demand Notice email with PDF attachment to ' + recipientEmail + '?')) {
            return;
        }

        var origHtml = triggerBtn.html();
        triggerBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Sending Mail...');

        $.ajax({
            url: '<?= base_url() ?>admin/client/send_demand_letter_email/' + clientId + '/' + stageIndex,
            type: 'POST',
            data: { recipient_email: recipientEmail },
            dataType: 'json',
            success: function (res) {
                if (res && res.status === 'success') {
                    triggerBtn.removeClass('btn-warning').addClass('btn-success').html('<i class="fa fa-check"></i> Mail Sent');
                    if (typeof toastr !== 'undefined') {
                        toastr.success(res.message);
                    } else {
                        alert(res.message);
                    }
                    $('#dl_modal_email_status').html('<span class="text-success" style="font-size: 11px; font-weight: 700;"><i class="fa fa-check"></i> ' + res.message + '</span>');
                } else {
                    triggerBtn.prop('disabled', false).html(origHtml);
                    var msg = (res && res.message) ? res.message : 'Failed to deliver demand letter email.';
                    if (typeof toastr !== 'undefined') {
                        toastr.error(msg);
                    } else {
                        alert(msg);
                    }
                    $('#dl_modal_email_status').html('<span class="text-danger" style="font-size: 11px; font-weight: 700;"><i class="fa fa-times"></i> ' + msg + '</span>');
                }
            },
            error: function () {
                triggerBtn.prop('disabled', false).html(origHtml);
                var err = 'Server communication error while delivering email.';
                if (typeof toastr !== 'undefined') {
                    toastr.error(err);
                } else {
                    alert(err);
                }
                $('#dl_modal_email_status').html('<span class="text-danger" style="font-size: 11px; font-weight: 700;"><i class="fa fa-times"></i> ' + err + '</span>');
            }
        });
    }

    // Direct Send Mail button from milestone table row
    $(document).on('click', '.btn-send-demand-email', function (e) {
        e.preventDefault();
        var btn = $(this);
        var clientId = btn.data('client-id');
        var stageIndex = btn.data('stage-index');
        var clientEmail = btn.data('client-email');

        if (!clientEmail) {
            clientEmail = prompt('Client email is missing in profile. Please enter recipient email:', '');
        }

        if (clientEmail) {
            executeDemandEmail(clientId, stageIndex, clientEmail, btn);
        }
    });

    // Send Mail button inside the Demand Letter Preview Modal
    $('#dl_btn_modal_send_email').on('click', function (e) {
        e.preventDefault();
        var btn = $(this);
        var clientId = btn.data('client-id');
        var stageIndex = btn.data('stage-index');
        var recipientEmail = $.trim($('#dl_modal_recipient_email').val());

        executeDemandEmail(clientId, stageIndex, recipientEmail, btn);
    });

    // Mark Demand Milestone Stage as Done -> moves active Demand Letter to next plan stage
    $(document).on('click', '.btn-mark-demand-done', function (e) {
        e.preventDefault();
        var btn = $(this);
        var clientId = btn.data('client-id');
        var stageIndex = btn.data('stage-index');
        var stageTitle = btn.data('stage-title') || 'this stage';

        if (!confirm('Mark "' + stageTitle + '" as Done and move Demand Letter to the next milestone step?')) {
            return;
        }

        var origHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving...');

        $.ajax({
            url: '<?= base_url() ?>admin/client/mark_demand_milestone_done',
            type: 'POST',
            data: {
                client_id: clientId,
                stage_index: stageIndex
            },
            dataType: 'json',
            success: function (res) {
                if (res && res.status === 'success') {
                    if (typeof toastr !== 'undefined') {
                        toastr.success(res.message || 'Stage marked as Done.');
                    }
                    location.reload();
                } else {
                    btn.prop('disabled', false).html(origHtml);
                    var msg = (res && res.message) ? res.message : 'Unable to mark stage as Done.';
                    if (typeof toastr !== 'undefined') {
                        toastr.error(msg);
                    } else {
                        alert(msg);
                    }
                }
            },
            error: function () {
                btn.prop('disabled', false).html(origHtml);
                var err = 'Server communication error while updating stage status.';
                if (typeof toastr !== 'undefined') {
                    toastr.error(err);
                } else {
                    alert(err);
                }
            }
        });
    });
    <?php } ?>

});

</script>

<?php if (!empty($can_generate_demand)) { ?>
<!-- Demand Letter Generation Modal -->
<div class="modal fade" id="modal_demand_letter" tabindex="-1" role="dialog" aria-labelledby="demandLetterModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content" style="border-radius: 8px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.25);">
            <div class="modal-header" style="background: #0f172a; color: #ffffff; padding: 14px 20px;">
                <button type="button" class="close" data-dismiss="modal" style="color: #ffffff; opacity: 0.85;">&times;</button>
                <h4 class="modal-title" id="demandLetterModalLabel" style="font-weight: 700; font-size: 15px; display: flex; align-items: center; gap: 8px;">
                    <i class="fa fa-file-text-o text-primary"></i> 
                    <span>Generate Demand Letter - <span id="dl_modal_stage_title">Stage</span></span>
                </h4>
            </div>
            <div class="modal-body" style="padding: 20px; background: #f8fafc;">
                <!-- Recipient & Meta Summary -->
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px 16px; margin-bottom: 16px;">
                    <div class="row">
                        <div class="col-sm-6">
                            <span class="text-muted" style="font-size: 10px; font-weight: 700; text-transform: uppercase;">Customer Details</span>
                            <div style="font-size: 15px; font-weight: 700; color: #0f172a;"><?= htmlspecialchars($client_details->name) ?></div>
                            <div style="font-size: 11px; color: #64748b; margin-top: 2px;">
                                Client ID: <strong style="font-family: monospace; color: #0f172a;"><?= htmlspecialchars($client_details->client_sr_id ?: '#' . $client_details->client_id) ?></strong>
                                <?php if (!empty($client_details->mobile)) { ?> | Tel: <?= htmlspecialchars($client_details->mobile) ?><?php } ?>
                            </div>
                        </div>
                        <div class="col-sm-6 text-right">
                            <span class="text-muted" style="font-size: 10px; font-weight: 700; text-transform: uppercase;">Project Contract Value</span>
                            <div style="font-size: 16px; font-weight: 800; color: #0284c7;">₹ <?= number_format($total_amount, 2) ?></div>
                            <div style="font-size: 11px; color: #64748b; margin-top: 2px;">
                                Payment Plan: <strong><?= htmlspecialchars($client_details->payment_plan ?: 'Standard') ?></strong>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Mathematical Breakdown Card -->
                <div style="background: #ffffff; border: 1px solid #cbd5e1; border-radius: 6px; padding: 15px 18px; margin-bottom: 16px;">
                    <h5 style="margin-top: 0; margin-bottom: 12px; font-weight: 700; color: #0f172a; text-transform: uppercase; font-size: 11px; letter-spacing: 0.5px; border-bottom: 1px solid #f1f5f9; padding-bottom: 6px;">
                        <i class="fa fa-calculator text-primary"></i> Milestone Payment Assessment & Formula
                    </h5>
                    
                    <table class="table table-condensed" style="margin-bottom: 0; font-size: 12px;">
                        <tr>
                            <td style="border-top: none; width: 62%; color: #1e293b; font-weight: 600;">
                                1. Current Milestone Allocation: <span id="dl_stage_title_badge" class="label label-primary" style="margin-left: 6px;"></span>
                            </td>
                            <td style="border-top: none; width: 38%; text-align: right; font-weight: 700; color: #0f172a;" id="dl_stage_amount">
                                ₹ 0.00
                            </td>
                        </tr>
                        <tr>
                            <td style="color: #64748b;">
                                2. Expected Cumulative Amount up to Previous Stage (<span id="dl_prev_percent">0</span>%):
                            </td>
                            <td style="text-align: right; color: #475569;" id="dl_prev_expected">
                                ₹ 0.00
                            </td>
                        </tr>
                        <tr>
                            <td style="color: #64748b;">
                                3. Total Amount Paid by Customer So Far:
                            </td>
                            <td style="text-align: right; color: #15803d; font-weight: 700;" id="dl_total_paid">
                                ₹ 0.00
                            </td>
                        </tr>
                        <tr style="background: #f8fafc;">
                            <td id="dl_diff_label" style="font-weight: 600;">
                                4. Difference / Adjustment (Expected - Paid):
                            </td>
                            <td style="text-align: right; font-weight: 700;" id="dl_diff_amount">
                                ₹ 0.00
                            </td>
                        </tr>
                        <tr style="background: #eff6ff; border-top: 2px solid #2563eb; font-size: 14px;">
                            <td style="padding: 10px 8px; font-weight: 800; color: #1e3a8a; text-transform: uppercase;">
                                NET DEMAND AMOUNT DUE NOW:
                            </td>
                            <td style="padding: 10px 8px; text-align: right; font-weight: 800; font-size: 17px; color: #1e3a8a;" id="dl_demand_amount">
                                ₹ 0.00
                            </td>
                        </tr>
                    </table>
                </div>

                <!-- Recipient Email Notification Bar -->
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px 16px; margin-bottom: 16px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div style="width: 32px; height: 32px; border-radius: 6px; background: #fef3c7; color: #d97706; display: flex; align-items: center; justify-content: center; font-size: 14px;">
                            <i class="fa fa-envelope"></i>
                        </div>
                        <div>
                            <div style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">Client Email Notification</div>
                            <input type="email" id="dl_modal_recipient_email" value="<?= htmlspecialchars($client_details->email) ?>" class="form-control input-sm" style="width: 260px; font-size: 12px; margin-top: 3px; font-weight: 600; color: #0f172a;" placeholder="Enter client email address">
                        </div>
                    </div>
                    <div id="dl_modal_email_status" style="font-size: 11px;"></div>
                </div>

                <!-- Bank Details & Payment Remittance -->
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px 16px;">
                    <div style="font-weight: 700; font-size: 11px; text-transform: uppercase; color: #475569; margin-bottom: 6px;">
                        <i class="fa fa-university text-info"></i> Bank Details for Payment Remittance
                    </div>
                    <div class="row" style="font-size: 12px; color: #1e293b;">
                        <div class="col-sm-6">
                            <strong>Beneficiary:</strong> HIGH CREATION INTERIOR PROJECTS PVT LTD<br>
                            <strong>Bank Name:</strong> DEUTSCHE BANK
                        </div>
                        <div class="col-sm-6">
                            <strong>Account No:</strong> <span style="font-family: monospace; font-weight: 700;">CA / 100041280710028</span><br>
                            <strong>IFSC Code:</strong> <span style="font-family: monospace; font-weight: 700;">DEUT0784PBC</span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer" style="background: #ffffff; border-top: 1px solid #e2e8f0; padding: 12px 20px;">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                <button type="button" class="btn btn-info" id="dl_btn_print">
                    <i class="fa fa-print"></i> Print Demand Letter
                </button>
                <a href="#" target="_blank" class="btn btn-danger" id="dl_btn_pdf">
                    <i class="fa fa-file-pdf-o"></i> Download Official PDF
                </a>
                <button type="button" class="btn btn-warning" id="dl_btn_modal_send_email" style="font-weight: 700; background-color: #f59e0b; border-color: #d97706; color: #ffffff;">
                    <i class="fa fa-envelope"></i> Send Mail to Client
                </button>
            </div>
        </div>
    </div>
</div>
<?php } ?>