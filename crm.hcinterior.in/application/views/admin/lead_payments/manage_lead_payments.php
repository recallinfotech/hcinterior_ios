<?= message_box('messages'); ?>
<?= message_box('errors'); ?>

<style>
.lp-kpi-card {
    background: #fff;
    border-radius: 8px;
    padding: 16px 20px;
    margin-bottom: 20px;
    box-shadow: 0 1px 4px rgba(0,0,0,0.06);
    border: 1px solid #e9ecef;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
    position: relative;
    overflow: hidden;
}
.lp-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.09);
}
.lp-kpi-card .kpi-icon {
    position: absolute;
    right: 15px;
    top: 15px;
    font-size: 38px;
    opacity: 0.15;
}
.lp-kpi-card .kpi-label {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .5px;
    color: #64748b;
    margin-bottom: 5px;
}
.lp-kpi-card .kpi-value {
    font-size: 24px;
    font-weight: 800;
    line-height: 1.2;
}
.lp-kpi-card .kpi-subtext {
    font-size: 11px;
    color: #94a3b8;
    margin-top: 5px;
}

.lp-filter-panel {
    background: #ffffff;
    border-radius: 8px;
    padding: 18px 20px 14px 20px;
    margin-bottom: 22px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 1px 3px rgba(0,0,0,0.04);
}

.lp-table {
    table-layout: auto;
    width: 100% !important;
}
.lp-table thead th {
    background: #f8fafc;
    color: #334155;
    font-weight: 700;
    font-size: 12px;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    border-bottom: 2px solid #e2e8f0 !important;
    vertical-align: middle;
}
.lp-table tbody td {
    vertical-align: middle !important;
    font-size: 13px;
}
.lp-table tbody tr:hover {
    background-color: #f8fafc !important;
}
.lp-table th.no-sort, .lp-table td:last-child {
    white-space: nowrap !important;
}
.lp-lead-row {
    cursor: pointer;
    transition: background-color 0.15s ease;
    border-top: 1px solid #e2e8f0;
}
.lp-lead-row:hover {
    background-color: #f1f5f9 !important;
}
.lp-lead-row.is-expanded {
    background-color: #eff6ff !important;
}
.lp-chevron {
    transition: transform 0.2s ease;
    display: inline-block;
}
.lp-lead-row.is-expanded .lp-chevron {
    transform: rotate(90deg);
}
.lp-accordion-detail-row > td {
    padding: 0 !important;
    background: #f8fafc !important;
    border-top: none !important;
    border-bottom: 2px solid #cbd5e1 !important;
}
.lp-subtable-wrap {
    padding: 12px 16px 14px 44px;
    background: #f8fafc;
}
.lp-subtable {
    margin-bottom: 0 !important;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
}
.lp-subtable thead th {
    background: #f1f5f9 !important;
    color: #475569 !important;
    font-size: 11px !important;
    text-transform: uppercase;
    padding: 8px 10px !important;
    border-bottom: 1px solid #e2e8f0 !important;
}
.lp-subtable tbody td {
    font-size: 12px !important;
    padding: 9px 10px !important;
    vertical-align: middle !important;
}

.lead-avatar-circle {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: linear-gradient(135deg, #3b82f6, #1d4ed8);
    color: #fff;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 14px;
    margin-right: 10px;
    flex-shrink: 0;
    box-shadow: 0 2px 4px rgba(59,130,246,0.3);
}

.status-badge-pending {
    background-color: #fef3c7;
    color: #b45309;
    border: 1px solid #fde68a;
    font-size: 11px;
    font-weight: 600;
    padding: 4px 8px;
    border-radius: 4px;
    display: inline-block;
}
.status-badge-approved {
    background-color: #d1fae5;
    color: #065f46;
    border: 1px solid #a7f3d0;
    font-size: 11px;
    font-weight: 600;
    padding: 4px 8px;
    border-radius: 4px;
    display: inline-block;
}
.status-badge-rejected {
    background-color: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
    font-size: 11px;
    font-weight: 600;
    padding: 4px 8px;
    border-radius: 4px;
    display: inline-block;
}

.modal-header-lp {
    background: linear-gradient(135deg, #1e293b, #0f172a);
    color: #fff;
    padding: 16px 22px;
    border-top-left-radius: 6px;
    border-top-right-radius: 6px;
}
.modal-header-lp .close {
    color: #fff;
    opacity: 0.8;
}
</style>

<!-- Page Header -->
<div class="row" style="margin-bottom: 15px;">
    <div class="col-md-8 col-sm-8">
        <h3 class="text-dark" style="margin: 0; font-weight: 700;">
            <i class="fa fa-inr text-primary" style="margin-right: 8px;"></i> Lead Advance Payments
        </h3>
        <p class="text-muted" style="margin-top: 5px; margin-bottom: 0; font-size: 13px;">
            Manage, verify, search and approve all advance payments received across leads.
        </p>
    </div>
    <div class="col-md-4 col-sm-4 text-right" style="padding-top: 5px;">
        <?php
        $scope_mode = $scope_ctx['scope_mode'] ?? (!empty($is_scoped_user) ? 'self' : 'all');
        $scope_label = $scope_ctx['scope_label'] ?? ($scope_mode === 'all' ? 'All Leads' : 'My Added Payments Only');
        ?>
        <?php if ($scope_mode === 'dept_head') { ?>
            <span class="badge bg-purple" style="font-size: 11px; padding: 6px 10px; border-radius: 12px; margin-right: 4px; background-color: #7c3aed;" title="Department Head: Showing payments entered by your department team">
                <i class="fa fa-sitemap"></i> <?= htmlspecialchars($scope_label) ?>
            </span>
        <?php } elseif ($scope_mode !== 'all') { ?>
            <span class="badge bg-info" style="font-size: 11px; padding: 6px 10px; border-radius: 12px; margin-right: 4px;" title="Showing only payment records added by you">
                <i class="fa fa-user"></i> <?= htmlspecialchars($scope_label) ?>
            </span>
        <?php } else { ?>
            <span class="badge bg-gray" style="font-size: 11px; padding: 6px 10px; border-radius: 12px; margin-right: 4px;">
                <i class="fa fa-globe"></i> All Payments
            </span>
        <?php } ?>
        <span class="badge bg-primary" style="font-size: 12px; padding: 6px 12px; border-radius: 12px;">
            <i class="fa fa-users"></i> <?= count($leads_with_payments) ?> Leads With Payments
        </span>
    </div>
</div>

<!-- KPI Cards Summary -->
<div class="row">
    <!-- Total Collected -->
    <div class="col-md-3 col-sm-6">
        <div class="lp-kpi-card" style="border-left: 4px solid #10b981;">
            <i class="fa fa-inr kpi-icon text-success"></i>
            <div class="kpi-label">Total Advance Received</div>
            <div class="kpi-value text-success">
                ₹ <?= number_format($kpi->total_collected ?? 0, 2) ?>
            </div>
            <div class="kpi-subtext">
                <i class="fa fa-check-circle text-success"></i> <?= $kpi->total_payments ?? 0 ?> total transaction(s)
            </div>
        </div>
    </div>

    <!-- Pending Verification -->
    <div class="col-md-3 col-sm-6">
        <div class="lp-kpi-card" style="border-left: 4px solid #f59e0b;">
            <i class="fa fa-clock-o kpi-icon text-warning"></i>
            <div class="kpi-label">Pending Approval</div>
            <div class="kpi-value text-warning">
                <?= $kpi->total_pending_count ?? 0 ?>
                <span style="font-size: 13px; font-weight: 600; color: #92400e;">(₹ <?= number_format($kpi->total_pending_amount ?? 0, 2) ?>)</span>
            </div>
            <div class="kpi-subtext">
                Awaiting admin/manager approval
            </div>
        </div>
    </div>

    <!-- Approved Payments -->
    <div class="col-md-3 col-sm-6">
        <div class="lp-kpi-card" style="border-left: 4px solid #3b82f6;">
            <i class="fa fa-check-square-o kpi-icon text-primary"></i>
            <div class="kpi-label">Approved Payments</div>
            <div class="kpi-value text-primary">
                <?= $kpi->total_approved_count ?? 0 ?>
                <span style="font-size: 13px; font-weight: 600; color: #1e40af;">(₹ <?= number_format($kpi->total_approved_amount ?? 0, 2) ?>)</span>
            </div>
            <div class="kpi-subtext">
                Verified and approved records
            </div>
        </div>
    </div>

    <!-- Leads With Payments -->
    <div class="col-md-3 col-sm-6">
        <div class="lp-kpi-card" style="border-left: 4px solid #8b5cf6;">
            <i class="fa fa-user-circle-o kpi-icon" style="color: #8b5cf6;"></i>
            <div class="kpi-label">Paying Leads</div>
            <div class="kpi-value" style="color: #8b5cf6;">
                <?= $kpi->total_leads_count ?? 0 ?>
            </div>
            <div class="kpi-subtext">
                Unique leads with recorded payments
            </div>
        </div>
    </div>
</div>

<!-- Filter Bar -->
<div class="lp-filter-panel">
    <form method="get" action="<?= base_url('admin/lead_payments') ?>" id="lead_payments_filter_form" class="form-inline">
        <div class="row">
            <!-- Filter by Lead (ONLY leads that have payments) -->
            <div class="col-md-4 col-sm-6 form-group" style="margin-bottom: 8px;">
                <label style="display: block; margin-bottom: 4px; font-size: 12px; font-weight: 600; color: #475569;">
                    <i class="fa fa-filter text-primary"></i> Filter by Lead:
                </label>
                <select name="lead_id" class="form-control select_box" style="width: 100%;">
                    <option value="">-- All Leads With Payments (<?= count($leads_with_payments) ?>) --</option>
                    <?php if (!empty($leads_with_payments)) {
                        foreach ($leads_with_payments as $lead_opt) {
                            $opt_name = !empty($lead_opt->contact_name) ? $lead_opt->contact_name : $lead_opt->lead_name;
                            $selected = (!empty($filters['lead_id']) && $filters['lead_id'] == $lead_opt->leads_id) ? 'selected' : '';
                    ?>
                        <option value="<?= $lead_opt->leads_id ?>" <?= $selected ?>>
                            <?= htmlspecialchars($opt_name) ?> (Lead #<?= $lead_opt->leads_id ?><?= !empty($lead_opt->mobile) ? ' • ' . $lead_opt->mobile : '' ?>) - <?= $lead_opt->payment_count ?> payment(s) - ₹ <?= number_format($lead_opt->total_advance_received, 2) ?>
                        </option>
                    <?php }
                    } ?>
                </select>
            </div>

            <!-- Filter by Status -->
            <div class="col-md-2 col-sm-6 form-group" style="margin-bottom: 8px;">
                <label style="display: block; margin-bottom: 4px; font-size: 12px; font-weight: 600; color: #475569;">
                    <i class="fa fa-tag text-primary"></i> Approval Status:
                </label>
                <select name="status" class="form-control" style="width: 100%;">
                    <option value="all" <?= ($filters['status'] === 'all') ? 'selected' : '' ?>>All Statuses</option>
                    <option value="pending" <?= ($filters['status'] === 'pending') ? 'selected' : '' ?>>Pending (<?= $global_kpi->total_pending_count ?? 0 ?>)</option>
                    <option value="approved" <?= ($filters['status'] === 'approved') ? 'selected' : '' ?>>Approved (<?= $global_kpi->total_approved_count ?? 0 ?>)</option>
                    <option value="rejected" <?= ($filters['status'] === 'rejected') ? 'selected' : '' ?>>Rejected (<?= $global_kpi->total_rejected_count ?? 0 ?>)</option>
                </select>
            </div>

            <!-- Search Input -->
            <div class="col-md-3 col-sm-6 form-group" style="margin-bottom: 8px;">
                <label style="display: block; margin-bottom: 4px; font-size: 12px; font-weight: 600; color: #475569;">
                    <i class="fa fa-search text-primary"></i> Search:
                </label>
                <input type="text" name="search" class="form-control" style="width: 100%;" placeholder="Lead name, mobile, UTR #..." value="<?= htmlspecialchars($filters['search'] ?? '') ?>">
            </div>

            <!-- Actions: Submit & Reset -->
            <div class="col-md-3 col-sm-6 form-group" style="margin-bottom: 8px; padding-top: 23px;">
                <button type="submit" class="btn btn-primary" style="font-weight: 600;">
                    <i class="fa fa-filter"></i> Apply Filter
                </button>
                <a href="<?= base_url('admin/lead_payments') ?>" class="btn btn-default" style="margin-left: 5px;">
                    <i class="fa fa-refresh"></i> Reset
                </a>
            </div>
        </div>
    </form>
</div>

<!-- Main Payments Table Panel -->
<div class="panel panel-custom" style="border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 1px 4px rgba(0,0,0,0.05);">
    <div class="panel-heading" style="border-bottom: 1px solid #e2e8f0; background: #ffffff; padding: 16px 20px;">
        <div class="row">
            <div class="col-md-6">
                <h4 class="panel-title" style="font-weight: 700; color: #1e293b; margin: 0; display: inline-block;">
                    <i class="fa fa-list-alt text-primary" style="margin-right: 6px;"></i> All Lead Payments
                </h4>
                <span class="text-muted" style="font-size: 12px; margin-left: 10px;">
                    Showing <?= count($grouped_leads ?? array()) ?> lead(s) (<?= count($payments) ?> payment record(s))
                </span>
            </div>
            <div class="col-md-6 text-right">
                <?php if (!empty($grouped_leads) && count($grouped_leads) > 0) { ?>
                    <button type="button" class="btn btn-xs btn-default" id="btn_toggle_all_lead_accordions" data-expanded="<?= count($grouped_leads) === 1 ? '1' : '0' ?>" style="font-size: 11px; font-weight: 600; padding: 4px 10px; border-radius: 12px; margin-right: 6px;">
                        <i class="fa <?= count($grouped_leads) === 1 ? 'fa-compress' : 'fa-expand' ?>"></i>
                        <span><?= count($grouped_leads) === 1 ? 'Collapse All' : 'Expand All' ?></span>
                    </button>
                <?php } ?>
                <!-- Status pill indicators -->
                <a href="<?= base_url('admin/lead_payments?status=all') ?>" class="btn btn-xs <?= $filters['status'] == 'all' ? 'btn-primary' : 'btn-default' ?>" style="font-size: 11px; font-weight: 600; padding: 4px 10px; border-radius: 12px;">All</a>
                <a href="<?= base_url('admin/lead_payments?status=pending') ?>" class="btn btn-xs <?= $filters['status'] == 'pending' ? 'btn-warning' : 'btn-default' ?>" style="font-size: 11px; font-weight: 600; padding: 4px 10px; border-radius: 12px;">Pending (<?= $global_kpi->total_pending_count ?? 0 ?>)</a>
                <a href="<?= base_url('admin/lead_payments?status=approved') ?>" class="btn btn-xs <?= $filters['status'] == 'approved' ? 'btn-success' : 'btn-default' ?>" style="font-size: 11px; font-weight: 600; padding: 4px 10px; border-radius: 12px;">Approved (<?= $global_kpi->total_approved_count ?? 0 ?>)</a>
                <a href="<?= base_url('admin/lead_payments?status=rejected') ?>" class="btn btn-xs <?= $filters['status'] == 'rejected' ? 'btn-danger' : 'btn-default' ?>" style="font-size: 11px; font-weight: 600; padding: 4px 10px; border-radius: 12px;">Rejected (<?= $global_kpi->total_rejected_count ?? 0 ?>)</a>
            </div>
        </div>
    </div>

    <div class="panel-body" style="padding: 0;">
        <div class="table-responsive">
            <table class="table table-hover lp-table" id="lead_payments_table" style="width: 100%; margin: 0;">
                <thead>
                    <tr>
                        <th style="width: 48px;" class="text-center">#</th>
                        <th>Lead / Client Details</th>
                        <th style="width: 200px;">Total Advance &amp; BOQ</th>
                        <th style="width: 130px;" class="text-center">Payments</th>
                        <th style="width: 160px;" class="text-center">Status Summary</th>
                        <th style="width: 140px;">Latest Activity</th>
                        <th style="width: 220px;" class="text-right no-sort">Invoice &amp; Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($grouped_leads)) {
                        $sn = 1;
                        $auto_expand_single = (count($grouped_leads) === 1 || !empty($filters['lead_id']));
                        foreach ($grouped_leads as $g) {
                            $initial = strtoupper(substr($g->display_name, 0, 1));
                            $summary_advance = ($g->total_active_advance > 0 || ($g->approved_count + $g->pending_count) > 0)
                                ? $g->total_active_advance
                                : $g->total_all_advance;
                            $percent = ($g->boq_amount > 0) ? round(($summary_advance / $g->boq_amount) * 100, 1) : 0;
                            $acc_id = 'lead_payments_acc_' . $g->lead_id;
                    ?>
                        <tr id="lead_group_<?= $g->lead_id ?>" class="lp-lead-row <?= $auto_expand_single ? 'is-expanded' : '' ?>" data-target="#<?= $acc_id ?>">
                            <!-- Expand Chevron + Serial -->
                            <td class="text-center">
                                <button type="button" class="btn btn-xs btn-default lp-accordion-toggle" data-target="#<?= $acc_id ?>" title="Expand / Collapse Payments" style="border-radius: 50%; width: 24px; height: 24px; padding: 0; line-height: 22px;">
                                    <i class="fa fa-chevron-right lp-chevron" style="font-size: 10px;"></i>
                                </button>
                                <div class="text-muted" style="font-size: 10px; margin-top: 2px;">#<?= $sn++ ?></div>
                            </td>

                            <!-- Lead & Client Details -->
                            <td>
                                <div style="display: flex; align-items: center;">
                                    <div class="lead-avatar-circle"><?= $initial ?></div>
                                    <div>
                                        <div style="font-weight: 700; color: #0f172a; font-size: 14px;">
                                            <?= htmlspecialchars($g->display_name) ?>
                                        </div>
                                        <div style="margin-top: 2px;">
                                            <a href="<?= base_url('admin/leads/leads_details/' . $g->lead_id . '/payment') ?>" target="_blank" class="badge bg-primary" title="Open Lead Payment Tab" style="font-size: 10px; font-weight: 600; text-decoration: none;">
                                                <i class="fa fa-rocket"></i> Lead #<?= $g->lead_id ?>
                                            </a>
                                            <?php if (!empty($g->lead_status)) { ?>
                                                <span class="badge bg-gray" style="font-size: 10px;"><?= htmlspecialchars($g->lead_status) ?></span>
                                            <?php } ?>
                                        </div>
                                        <div style="font-size: 11px; color: #64748b; margin-top: 3px;">
                                            <?php if (!empty($g->mobile) || !empty($g->phone)) { ?>
                                                <i class="fa fa-phone text-muted"></i> <?= htmlspecialchars($g->mobile ?: $g->phone) ?>
                                            <?php } ?>
                                            <?php if (!empty($g->city)) { ?>
                                                &nbsp;&bull;&nbsp;<i class="fa fa-map-marker text-muted"></i> <?= htmlspecialchars($g->city) ?>
                                            <?php } ?>
                                            <?php if (!empty($g->email)) { ?>
                                                <div style="font-size: 10.5px; color: #475569; margin-top: 1px;">
                                                    <i class="fa fa-envelope-o text-muted"></i> <?= htmlspecialchars($g->email) ?>
                                                </div>
                                            <?php } ?>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Total Advance & BOQ -->
                            <td>
                                <div style="font-size: 15px; font-weight: 800; color: #059669;">
                                    ₹ <?= number_format($summary_advance, 2) ?>
                                </div>
                                <div style="font-size: 11px; color: #64748b; margin-top: 2px;">
                                    BOQ: ₹ <?= number_format($g->boq_amount, 2) ?>
                                </div>
                                <?php if ($percent > 0) { ?>
                                    <div class="progress" style="height: 5px; margin: 4px 0 2px 0; background: #e2e8f0; border-radius: 3px;">
                                        <div class="progress-bar progress-bar-success" role="progressbar" style="width: <?= min(100, $percent) ?>%;"></div>
                                    </div>
                                    <span style="font-size: 10px; color: #059669; font-weight: 600;"><?= $percent ?>% of BOQ</span>
                                <?php } ?>
                            </td>

                            <!-- Payment Count Pill -->
                            <td class="text-center">
                                <button type="button" class="btn btn-xs btn-primary lp-accordion-toggle" data-target="#<?= $acc_id ?>" style="border-radius: 12px; font-weight: 600; padding: 3px 10px;">
                                    <i class="fa fa-list-ul"></i> <?= $g->payment_count ?> <?= $g->payment_count === 1 ? 'Payment' : 'Payments' ?>
                                </button>
                            </td>

                            <!-- Status Summary -->
                            <td class="text-center">
                                <?php if ($g->approved_count > 0) { ?>
                                    <span class="status-badge-approved" style="margin: 1px;">
                                        <i class="fa fa-check-circle"></i> <?= $g->approved_count ?> Approved
                                    </span>
                                <?php } ?>
                                <?php if ($g->pending_count > 0) { ?>
                                    <span class="status-badge-pending" style="margin: 1px;">
                                        <i class="fa fa-clock-o"></i> <?= $g->pending_count ?> Pending
                                    </span>
                                <?php } ?>
                                <?php if ($g->rejected_count > 0) { ?>
                                    <span class="status-badge-rejected" style="margin: 1px;">
                                        <i class="fa fa-times-circle"></i> <?= $g->rejected_count ?> Rejected
                                    </span>
                                <?php } ?>
                            </td>

                            <!-- Latest Activity Date -->
                            <td>
                                <div style="font-size: 11px; color: #334155;">
                                    <i class="fa fa-calendar text-muted"></i>
                                    <?= !empty($g->latest_payment_date) ? date('d M Y', strtotime($g->latest_payment_date)) : '-' ?>
                                </div>
                                <div style="font-size: 10px; color: #94a3b8; margin-top: 2px;">
                                    <i class="fa fa-clock-o"></i>
                                    <?= !empty($g->latest_createdate) ? date('d M Y, h:i A', strtotime($g->latest_createdate)) : '-' ?>
                                </div>
                            </td>

                            <!-- Lead Header Actions (Expand, Invoice PDF, Email, Jump to Lead) -->
                            <td class="text-right" style="white-space: nowrap;">
                                <a href="<?= base_url('admin/lead_payments/lead_invoice_pdf/' . $g->lead_id) ?>" target="_blank" class="btn btn-xs btn-danger" title="View Consolidated Lead Invoice PDF">
                                    <i class="fa fa-file-pdf-o"></i> Invoice PDF
                                </a>
                                <button type="button"
                                    class="btn btn-xs btn-primary btn-send-receipt-email"
                                    data-lead-id="<?= $g->lead_id ?>"
                                    data-email="<?= htmlspecialchars($g->email ?? '') ?>"
                                    data-name="<?= htmlspecialchars($g->display_name) ?>"
                                    data-amount="₹ <?= number_format($summary_advance, 2) ?>"
                                    title="Send Lead Invoice Receipt Email">
                                    <i class="fa fa-envelope"></i> Email
                                </button>
                                <a href="<?= base_url('admin/leads/leads_details/' . $g->lead_id . '/payment') ?>" target="_blank" class="btn btn-xs btn-default text-muted" title="Open Lead Payment Tab">
                                    <i class="fa fa-external-link"></i>
                                </a>
                            </td>
                        </tr>

                        <!-- ACCORDION CHILD ROW: ALL PAYMENTS FOR THIS LEAD -->
                        <tr id="<?= $acc_id ?>" class="lp-accordion-detail-row" style="<?= $auto_expand_single ? '' : 'display: none;' ?>">
                            <td colspan="7">
                                <div class="lp-subtable-wrap">
                                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
                                        <div style="font-size: 12px; font-weight: 700; color: #1e293b;">
                                            <i class="fa fa-credit-card text-primary"></i>
                                            Payment History for <?= htmlspecialchars($g->display_name) ?> (Lead #<?= $g->lead_id ?>)
                                        </div>
                                        <div style="font-size: 11px; color: #64748b;">
                                            Approved: <strong class="text-success">₹ <?= number_format($g->total_approved_advance, 2) ?></strong>
                                            &nbsp;|&nbsp; Pending: <strong class="text-warning">₹ <?= number_format($g->total_pending_advance, 2) ?></strong>
                                        </div>
                                    </div>
                                    <table class="table table-bordered table-condensed lp-subtable">
                                        <thead>
                                            <tr>
                                                <th style="width: 35px;" class="text-center">#</th>
                                                <th>Date &amp; Entry</th>
                                                <th>Advance Amount</th>
                                                <th>BOQ / Quotation</th>
                                                <th>Method &amp; UTR #</th>
                                                <th class="text-center">Slip</th>
                                                <th class="text-center">Status</th>
                                                <th>Recorded By</th>
                                                <th class="text-right">Actions</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $p_sn = 1;
                                            foreach ($g->payments as $p) {
                                                $client_display = $g->display_name;
                                                $percent_row = ($p->boq_amount > 0) ? round(($p->advance_payment / $p->boq_amount) * 100, 1) : 0;

                                                $receipt_data = null;
                                                if (!empty($p->payment_file)) {
                                                    $receipt_data = json_decode($p->payment_file, true);
                                                    if (!is_array($receipt_data)) {
                                                        $receipt_data = array('path' => $p->payment_file, 'fileName' => basename($p->payment_file));
                                                    }
                                                }
                                                $is_approved = ($p->status === 'approved');
                                                $is_rejected = ($p->status === 'rejected');
                                                $row_style = $is_approved ? '' : ($is_rejected ? 'background-color: #fef2f2;' : 'background-color: #fffdf5;');
                                            ?>
                                                <tr id="payment_row_<?= $p->id ?>" style="<?= $row_style ?>">
                                                    <td class="text-center text-muted font-bold"><?= $p_sn++ ?></td>
                                                    <td>
                                                        <div style="font-weight: 600; color: #0f172a;">
                                                            <i class="fa fa-calendar text-muted"></i>
                                                            <?= !empty($p->payment_date) ? date('d M Y', strtotime($p->payment_date)) : '-' ?>
                                                        </div>
                                                        <div style="font-size: 10.5px; color: #64748b;">Entry #<?= $p->id ?></div>
                                                    </td>
                                                    <td>
                                                        <div style="font-weight: 800; font-size: 13.5px; color: <?= $is_rejected ? '#dc2626' : '#059669' ?>;">
                                                            ₹ <?= number_format($p->advance_payment, 2) ?>
                                                        </div>
                                                        <?php if ($percent_row > 0) { ?>
                                                            <span style="font-size: 10px; color: <?= $is_rejected ? '#dc2626' : '#059669' ?>;"><?= $percent_row ?>% of BOQ</span>
                                                        <?php } ?>
                                                    </td>
                                                    <td>
                                                        <div>₹ <?= number_format($p->boq_amount, 2) ?></div>
                                                        <?php if (!empty($p->proposal_ref_no)) { ?>
                                                            <div style="font-size: 10px; color: #3b82f6;"><?= htmlspecialchars($p->proposal_ref_no) ?></div>
                                                        <?php } ?>
                                                    </td>
                                                    <td>
                                                        <div><span class="badge bg-gray" style="font-weight: 500;"><?= htmlspecialchars(!empty($p->payment_method) ? $p->payment_method : 'N/A') ?></span></div>
                                                        <div style="font-size: 10.5px; color: #475569; margin-top: 2px;">
                                                            <?= !empty($p->transaction_id) ? 'UTR: ' . htmlspecialchars($p->transaction_id) : '<span class="text-muted">-</span>' ?>
                                                        </div>
                                                    </td>
                                                    <td class="text-center">
                                                        <?php if (!empty($receipt_data) && !empty($receipt_data['path'])) {
                                                            $file_ext = strtolower(pathinfo($receipt_data['path'], PATHINFO_EXTENSION));
                                                            $is_img = in_array($file_ext, array('jpg', 'jpeg', 'png', 'gif', 'webp'));
                                                        ?>
                                                            <a href="<?= base_url($receipt_data['path']) ?>" target="_blank" class="btn btn-xs btn-default text-primary" title="<?= htmlspecialchars($receipt_data['fileName'] ?? 'View Receipt') ?>">
                                                                <i class="fa <?= $is_img ? 'fa-image' : 'fa-file-pdf-o' ?>"></i> Slip
                                                            </a>
                                                        <?php } else { ?>
                                                            <span class="text-muted">-</span>
                                                        <?php } ?>
                                                    </td>
                                                    <td class="text-center" id="status_cell_<?= $p->id ?>">
                                                        <?php if ($is_approved) { ?>
                                                            <span class="status-badge-approved" title="Approved by <?= htmlspecialchars($p->approved_by_username ?? 'Admin') ?> on <?= !empty($p->approved_date) ? date('d M Y, h:i A', strtotime($p->approved_date)) : '' ?>">
                                                                <i class="fa fa-check-circle"></i> Approved
                                                            </span>
                                                            <?php if (!empty($p->approved_by_username)) { ?>
                                                                <div style="font-size: 10px; color: #64748b; margin-top: 2px;">
                                                                    by <?= htmlspecialchars($p->approved_by_username) ?>
                                                                </div>
                                                            <?php } ?>
                                                        <?php } elseif ($is_rejected) { ?>
                                                            <span class="status-badge-rejected" title="Reason: <?= htmlspecialchars($p->rejection_reason ?? '') ?>">
                                                                <i class="fa fa-times-circle"></i> Rejected
                                                            </span>
                                                            <?php if (!empty($p->rejected_by_username)) { ?>
                                                                <div style="font-size: 10px; color: #dc2626; margin-top: 2px;">
                                                                    by <?= htmlspecialchars($p->rejected_by_username) ?>
                                                                </div>
                                                            <?php } ?>
                                                        <?php } else { ?>
                                                            <span class="status-badge-pending">
                                                                <i class="fa fa-clock-o"></i> Pending
                                                            </span>
                                                        <?php } ?>
                                                    </td>
                                                    <td>
                                                        <div style="font-size: 11px; color: #334155;">
                                                            <i class="fa fa-user text-muted"></i> <?= htmlspecialchars(!empty($p->created_by_username) ? $p->created_by_username : 'System') ?>
                                                        </div>
                                                        <div style="font-size: 10px; color: #94a3b8; margin-top: 2px;">
                                                            <?= !empty($p->createdate) ? date('d M Y, h:i A', strtotime($p->createdate)) : '-' ?>
                                                        </div>
                                                    </td>
                                                    <td class="text-right" style="white-space: nowrap;">
                                                        <button type="button" class="btn btn-xs btn-info btn-view-payment" data-id="<?= $p->id ?>" title="View Complete Details">
                                                            <i class="fa fa-eye"></i> View
                                                        </button>
                                                        <a href="<?= base_url('admin/lead_payments/invoice_pdf/' . $p->id) ?>" target="_blank" class="btn btn-xs btn-danger" title="View Simple Invoice PDF">
                                                            <i class="fa fa-file-pdf-o"></i> PDF
                                                        </a>
                                                        <button type="button"
                                                            class="btn btn-xs btn-primary btn-send-receipt-email"
                                                            data-payment-id="<?= $p->id ?>"
                                                            data-lead-id="<?= $p->lead_id ?>"
                                                            data-email="<?= htmlspecialchars($g->email ?? '') ?>"
                                                            data-name="<?= htmlspecialchars($client_display) ?>"
                                                            data-amount="₹ <?= number_format($p->advance_payment, 2) ?>"
                                                            title="Send Receipt Email to Client">
                                                            <i class="fa fa-envelope"></i> Email
                                                        </button>
                                                        <?php if ($can_approve) { ?>
                                                            <?php if ($p->status === 'pending') { ?>
                                                                <button type="button" class="btn btn-xs btn-success btn-approve-payment" data-id="<?= $p->id ?>" data-amount="₹ <?= number_format($p->advance_payment, 2) ?>" data-lead="<?= htmlspecialchars($client_display) ?>" title="Approve Payment">
                                                                    <i class="fa fa-check"></i> Approve
                                                                </button>
                                                                <button type="button" class="btn btn-xs btn-danger btn-open-reject-modal" data-id="<?= $p->id ?>" data-amount="₹ <?= number_format($p->advance_payment, 2) ?>" data-lead="<?= htmlspecialchars($client_display) ?>" title="Reject Payment">
                                                                    <i class="fa fa-times"></i> Reject
                                                                </button>
                                                            <?php } elseif ($is_approved) { ?>
                                                                <button type="button" class="btn btn-xs btn-default text-warning btn-unapprove-payment" data-id="<?= $p->id ?>" title="Revert to Pending">
                                                                    <i class="fa fa-undo"></i>
                                                                </button>
                                                                <button type="button" class="btn btn-xs btn-danger btn-open-reject-modal" data-id="<?= $p->id ?>" data-amount="₹ <?= number_format($p->advance_payment, 2) ?>" data-lead="<?= htmlspecialchars($client_display) ?>" title="Reject Payment">
                                                                    <i class="fa fa-times"></i> Reject
                                                                </button>
                                                            <?php } elseif ($is_rejected) { ?>
                                                                <button type="button" class="btn btn-xs btn-default text-warning btn-unapprove-payment" data-id="<?= $p->id ?>" title="Revert to Pending">
                                                                    <i class="fa fa-undo"></i> Revert
                                                                </button>
                                                                <button type="button" class="btn btn-xs btn-success btn-approve-payment" data-id="<?= $p->id ?>" data-amount="₹ <?= number_format($p->advance_payment, 2) ?>" data-lead="<?= htmlspecialchars($client_display) ?>" title="Approve Payment">
                                                                    <i class="fa fa-check"></i> Approve
                                                                </button>
                                                            <?php } ?>
                                                        <?php } ?>
                                                    </td>
                                                </tr>
                                            <?php } ?>
                                        </tbody>
                                    </table>
                                </div>
                            </td>
                        </tr>
                    <?php }
                    } else { ?>
                        <tr>
                            <td colspan="7" class="text-center" style="padding: 40px; color: #64748b;">
                                <i class="fa fa-folder-open-o fa-3x" style="opacity: 0.5; margin-bottom: 10px;"></i>
                                <div style="font-size: 16px; font-weight: 600;">No Lead Payments Found</div>
                                <div style="font-size: 13px; margin-top: 5px;">
                                    <?= (!empty($filters['lead_id']) || !empty($filters['search']) || $filters['status'] !== 'all') ? 'Try clearing or adjusting your search / filter criteria.' : 'No advance payments have been recorded for leads yet.' ?>
                                </div>
                                <?php if (!empty($filters['lead_id']) || !empty($filters['search']) || $filters['status'] !== 'all') { ?>
                                    <a href="<?= base_url('admin/lead_payments') ?>" class="btn btn-sm btn-primary" style="margin-top: 15px;">
                                        <i class="fa fa-refresh"></i> Clear All Filters
                                    </a>
                                <?php } ?>
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: VIEW LEAD PAYMENT DETAILS -->
<!-- ======================================================== -->
<div class="modal fade" id="viewPaymentModal" tabindex="-1" role="dialog" aria-labelledby="viewPaymentModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content" style="border-radius: 8px; overflow: hidden; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
            <div class="modal-header modal-header-lp">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #fff; font-size: 24px;">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="viewPaymentModalLabel" style="font-weight: 700;">
                    <i class="fa fa-credit-card text-success" style="margin-right: 8px;"></i> Lead Advance Payment Details
                </h4>
            </div>
            <div class="modal-body" style="padding: 24px; background: #f8fafc;" id="view_modal_body">
                <div class="text-center" style="padding: 40px;">
                    <i class="fa fa-spinner fa-spin fa-2x text-primary"></i>
                    <p class="text-muted" style="margin-top: 10px;">Loading payment details...</p>
                </div>
            </div>
            <div class="modal-footer" style="background: #fff; border-top: 1px solid #e2e8f0; padding: 14px 22px;">
                <div class="pull-left" id="modal_status_badge_footer">
                    <!-- Dynamic status badge -->
                </div>
                <div class="pull-right">
                    <span id="modal_approve_action_container">
                        <!-- Dynamic Approve button if pending -->
                    </span>
                    <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- MODAL: REJECT LEAD PAYMENT -->
<!-- ======================================================== -->
<div class="modal fade" id="rejectPaymentModal" tabindex="-1" role="dialog" aria-labelledby="rejectPaymentModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content" style="border-radius: 8px; overflow: hidden; border: none; box-shadow: 0 10px 30px rgba(0,0,0,0.25);">
            <div class="modal-header" style="background: #dc2626; color: #fff; padding: 14px 20px;">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #fff; opacity: 0.8; font-size: 24px;">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="rejectPaymentModalLabel" style="font-weight: 700;">
                    <i class="fa fa-times-circle" style="margin-right: 6px;"></i> Reject Lead Advance Payment
                </h4>
            </div>
            <form id="reject_payment_form">
                <input type="hidden" name="id" id="reject_payment_id" value="">
                <div class="modal-body" style="padding: 22px; background: #fff;">
                    <div class="alert alert-warning" style="font-size: 13px; margin-bottom: 18px; border-radius: 6px;">
                        <i class="fa fa-exclamation-triangle"></i> You are rejecting payment of <strong id="reject_modal_amount" style="font-size: 14px;"></strong> for <strong id="reject_modal_lead"></strong>.
                    </div>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label style="font-weight: 700; color: #1e293b; font-size: 13px; margin-bottom: 6px;">
                            Reason for Rejection <span class="text-danger">*</span>
                        </label>
                        <textarea name="reason" id="reject_reason" class="form-control" rows="4" required placeholder="Please provide the specific reason for rejecting this payment (e.g. Payment not credited in bank, UTR mismatch, wrong client account, unverified slip, etc.)..." style="border-radius: 6px; font-size: 13px;"></textarea>
                        <span class="help-block text-muted" style="margin-top: 6px; margin-bottom: 0; font-size: 11px;">
                            <i class="fa fa-info-circle"></i> This reason will be recorded and visible to all managers & accountants.
                        </span>
                    </div>
                </div>
                <div class="modal-footer" style="padding: 14px 22px; background: #f8fafc; border-top: 1px solid #e2e8f0;">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger" id="btn_confirm_reject" style="font-weight: 600;">
                        <i class="fa fa-times"></i> Confirm Reject Payment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- SCRIPT: INTERACTION & AJAX APPROVAL -->
<!-- ======================================================== -->
<script type="text/javascript">
$(document).ready(function() {
    var baseUrl = '<?= base_url() ?>';
    var canApprove = <?= !empty($can_approve) ? 'true' : 'false' ?>;

    // 1. View Lead Payment Modal
    $(document).on('click', '.btn-view-payment', function() {
        var paymentId = $(this).data('id');
        $('#viewPaymentModal').modal('show');
        $('#view_modal_body').html('<div class="text-center" style="padding: 40px;"><i class="fa fa-spinner fa-spin fa-2x text-primary"></i><p class="text-muted" style="margin-top: 10px;">Loading details...</p></div>');
        $('#modal_approve_action_container').html('');
        $('#modal_status_badge_footer').html('');

        $.ajax({
            url: baseUrl + 'admin/lead_payments/get_details/' + paymentId,
            type: 'GET',
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    var d = res.data;
                    var isApproved = (d.payment_status === 'approved');
                    var isRejected = (d.payment_status === 'rejected');

                    var statusBadge = '';
                    if (isApproved) {
                        statusBadge = '<span class="status-badge-approved"><i class="fa fa-check-circle"></i> Approved</span>';
                    } else if (isRejected) {
                        statusBadge = '<span class="status-badge-rejected"><i class="fa fa-times-circle"></i> Rejected</span>';
                    } else {
                        statusBadge = '<span class="status-badge-pending"><i class="fa fa-clock-o"></i> Pending Verification</span>';
                    }
                    $('#modal_status_badge_footer').html(statusBadge);

                    var modalActions = '';
                    modalActions += '<a href="' + d.invoice_pdf_url + '" target="_blank" class="btn btn-danger" style="margin-right: 5px;"><i class="fa fa-file-pdf-o"></i> Invoice PDF</a>';
                    modalActions += '<button type="button" class="btn btn-primary btn-send-receipt-email" data-payment-id="' + d.id + '" data-lead-id="' + d.lead_id + '" data-email="' + $('<div>').text(d.raw_email || '').html() + '" data-name="' + $('<div>').text(d.display_name).html() + '" data-amount="₹ ' + d.advance_payment + '" style="margin-right: 5px;"><i class="fa fa-envelope"></i> Send Email</button>';
                    if (canApprove) {
                        if (!isApproved && !isRejected) {
                            modalActions += '<button type="button" class="btn btn-success btn-approve-modal-action" data-id="' + d.id + '" style="margin-right: 5px;"><i class="fa fa-check"></i> Approve Payment</button>';
                            modalActions += '<button type="button" class="btn btn-danger btn-open-reject-modal" data-id="' + d.id + '" data-amount="₹ ' + d.advance_payment + '" data-lead="' + $('<div>').text(d.display_name).html() + '" style="margin-right: 5px;"><i class="fa fa-times"></i> Reject Payment</button>';
                        } else if (isApproved) {
                            modalActions += '<button type="button" class="btn btn-default text-warning btn-unapprove-modal-action" data-id="' + d.id + '" style="margin-right: 5px;"><i class="fa fa-undo"></i> Revert to Pending</button>';
                            modalActions += '<button type="button" class="btn btn-danger btn-open-reject-modal" data-id="' + d.id + '" data-amount="₹ ' + d.advance_payment + '" data-lead="' + $('<div>').text(d.display_name).html() + '" style="margin-right: 5px;"><i class="fa fa-times"></i> Reject</button>';
                        } else if (isRejected) {
                            modalActions += '<button type="button" class="btn btn-default text-warning btn-unapprove-modal-action" data-id="' + d.id + '" style="margin-right: 5px;"><i class="fa fa-undo"></i> Revert to Pending</button>';
                            modalActions += '<button type="button" class="btn btn-success btn-approve-modal-action" data-id="' + d.id + '" style="margin-right: 5px;"><i class="fa fa-check"></i> Approve Payment</button>';
                        }
                    }
                    $('#modal_approve_action_container').html(modalActions);

                    var html = '';
                    html += '<div class="row">';

                    // Left Column: Lead & Client Card
                    html += '<div class="col-md-5">';
                    html += '  <div class="panel panel-default" style="border: 1px solid #e2e8f0; border-radius: 6px; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">';
                    html += '    <div class="panel-heading" style="background: #ffffff; font-weight: 700; color: #1e293b; padding: 12px 16px;">';
                    html += '      <i class="fa fa-user-circle text-primary"></i> Lead / Customer Details';
                    html += '    </div>';
                    html += '    <div class="panel-body" style="padding: 16px;">';
                    html += '      <div style="font-size: 18px; font-weight: 800; color: #0f172a;">' + $('<div>').text(d.display_name).html() + '</div>';
                    html += '      <div style="margin-top: 4px; margin-bottom: 12px;">';
                    html += '        <a href="' + d.lead_url + '" target="_blank" class="badge bg-primary"><i class="fa fa-rocket"></i> Lead #' + d.lead_id + '</a> ';
                    html += '        <span class="badge bg-gray">' + $('<div>').text(d.lead_status).html() + '</span>';
                    html += '      </div>';
                    html += '      <table class="table table-condensed" style="margin-bottom: 0; font-size: 12px;">';
                    html += '        <tr><td class="text-muted" style="width: 70px;">Mobile:</td><td class="font-bold">' + $('<div>').text(d.mobile).html() + '</td></tr>';
                    html += '        <tr><td class="text-muted">Email:</td><td>' + $('<div>').text(d.email).html() + '</td></tr>';
                    html += '        <tr><td class="text-muted">City:</td><td>' + $('<div>').text(d.city).html() + '</td></tr>';
                    html += '      </table>';
                    html += '      <div style="margin-top: 15px;">';
                    html += '        <a href="' + d.lead_url + '" target="_blank" class="btn btn-sm btn-block btn-default text-primary" style="font-weight: 600;">';
                    html += '          <i class="fa fa-external-link"></i> Open Lead Profile & Payments';
                    html += '        </a>';
                    html += '      </div>';
                    html += '    </div>';
                    html += '  </div>';

                    // Audit info box
                    html += '  <div class="panel panel-default" style="border: 1px solid #e2e8f0; border-radius: 6px;">';
                    html += '    <div class="panel-body" style="padding: 12px 16px; font-size: 11px; color: #64748b;">';
                    html += '      <div><strong>Recorded By:</strong> ' + $('<div>').text(d.created_by).html() + '</div>';
                    html += '      <div><strong>Recorded Date:</strong> ' + d.createdate + '</div>';
                    if (isApproved) {
                        html += '      <hr style="margin: 8px 0;">';
                        html += '      <div><strong class="text-success"><i class="fa fa-check"></i> Approved By:</strong> ' + $('<div>').text(d.approved_by).html() + '</div>';
                        html += '      <div><strong>Approved Date:</strong> ' + d.approved_date + '</div>';
                        if (d.approval_remarks) {
                            html += '      <div style="margin-top: 4px;"><strong>Remarks:</strong> ' + $('<div>').text(d.approval_remarks).html() + '</div>';
                        }
                    } else if (isRejected) {
                        html += '      <hr style="margin: 8px 0;">';
                        html += '      <div><strong class="text-danger"><i class="fa fa-times-circle"></i> Rejected By:</strong> ' + $('<div>').text(d.rejected_by).html() + '</div>';
                        html += '      <div><strong>Rejected Date:</strong> ' + d.rejected_date + '</div>';
                        if (d.rejection_reason) {
                            html += '      <div style="margin-top: 6px; padding: 8px; background: #fee2e2; border-radius: 4px; color: #991b1b; font-size: 12px;"><strong>Rejection Reason:</strong><br>' + $('<div>').text(d.rejection_reason).html() + '</div>';
                        }
                    }
                    html += '    </div>';
                    html += '  </div>';
                    html += '</div>';

                    // Right Column: Payment Details Card
                    html += '<div class="col-md-7">';
                    html += '  <div class="panel panel-default" style="border: 1px solid #e2e8f0; border-radius: 6px; box-shadow: 0 1px 3px rgba(0,0,0,0.04);">';
                    html += '    <div class="panel-heading" style="background: #ffffff; font-weight: 700; color: #1e293b; padding: 12px 16px;">';
                    html += '      <i class="fa fa-money text-success"></i> Payment Summary';
                    html += '    </div>';
                    html += '    <div class="panel-body" style="padding: 18px;">';

                    // Big Amount Callout
                    html += '      <div style="background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 6px; padding: 14px 18px; margin-bottom: 16px;">';
                    html += '        <div class="text-uppercase" style="font-size: 11px; font-weight: 700; color: #047857;">Advance Amount Received</div>';
                    html += '        <div style="font-size: 26px; font-weight: 800; color: #065f46; margin-top: 3px;">₹ ' + d.advance_payment + '</div>';
                    html += '        <div style="font-size: 11px; color: #059669; margin-top: 3px;">';
                    html += '          Total BOQ: ₹ ' + d.boq_amount + ' (' + d.percentage + '% collected)';
                    html += '        </div>';
                    html += '      </div>';

                    html += '      <table class="table table-bordered table-striped" style="font-size: 12px; margin-bottom: 15px;">';
                    html += '        <tr><td style="width: 140px; font-weight: 600;">Payment Date:</td><td>' + d.payment_date + '</td></tr>';
                    html += '        <tr><td style="font-weight: 600;">Payment Mode:</td><td><span class="label label-default">' + $('<div>').text(d.payment_method).html() + '</span></td></tr>';
                    html += '        <tr><td style="font-weight: 600;">Transaction / UTR:</td><td><code>' + $('<div>').text(d.transaction_id).html() + '</code></td></tr>';
                    html += '        <tr><td style="font-weight: 600;">Quotation Ref:</td><td>';
                    if (d.proposal_url) {
                        html += '          <a href="' + d.proposal_url + '" target="_blank" class="text-primary font-bold"><i class="fa fa-file-text-o"></i> ' + $('<div>').text(d.proposal_ref_no).html() + '</a>';
                    } else {
                        html += $('<div>').text(d.proposal_ref_no).html();
                    }
                    html += '        </td></tr>';
                    html += '        <tr><td style="font-weight: 600;">Notes / Remarks:</td><td>' + $('<div>').text(d.payment_notes).html() + '</td></tr>';
                    html += '      </table>';

                    // Receipt Section
                    if (d.file && d.file.path) {
                        html += '    <div style="border-top: 1px solid #e2e8f0; padding-top: 12px;">';
                        html += '      <strong style="font-size: 12px;"><i class="fa fa-paperclip text-primary"></i> Receipt / Slip Attachment:</strong>';
                        var isImg = ['jpg', 'jpeg', 'png', 'gif', 'webp'].indexOf(d.file.ext) !== -1;
                        if (isImg) {
                            html += '      <div style="margin-top: 8px;">';
                            html += '        <a href="' + d.file.path + '" target="_blank">';
                            html += '          <img src="' + d.file.path + '" alt="Receipt" style="max-height: 180px; max-width: 100%; border: 1px solid #e2e8f0; border-radius: 4px; padding: 4px; background: #fff;">';
                            html += '        </a>';
                            html += '      </div>';
                        }
                        html += '      <div style="margin-top: 8px;">';
                        html += '        <a href="' + d.file.path + '" target="_blank" class="btn btn-xs btn-primary">';
                        html += '          <i class="fa fa-download"></i> View / Download ' + $('<div>').text(d.file.name).html();
                        html += '        </a>';
                        html += '      </div>';
                        html += '    </div>';
                    } else {
                        html += '    <div class="text-muted" style="font-size: 11px; border-top: 1px solid #e2e8f0; padding-top: 10px;">';
                        html += '      <i class="fa fa-info-circle"></i> No receipt file attached for this transaction.';
                        html += '    </div>';
                    }

                    html += '    </div>';
                    html += '  </div>';
                    html += '</div>';

                    html += '</div>'; // end row

                    $('#view_modal_body').html(html);
                } else {
                    $('#view_modal_body').html('<div class="alert alert-danger">' + res.message + '</div>');
                }
            },
            error: function() {
                $('#view_modal_body').html('<div class="alert alert-danger">Error loading payment details.</div>');
            }
        });
    });

    // 2. Approve Payment Action (from table or modal)
    function executeApproval(paymentId, customRemarks) {
        $.ajax({
            url: baseUrl + 'admin/lead_payments/approve_payment/' + paymentId,
            type: 'POST',
            data: { remarks: customRemarks || 'Approved via Lead Payments module' },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    // Update table row live
                    var approvedBadge = '<span class="status-badge-approved" title="Approved by ' + res.approved_by + ' on ' + res.approved_date + '"><i class="fa fa-check-circle"></i> Approved</span><div style="font-size: 10px; color: #64748b; margin-top: 2px;">by ' + res.approved_by + '</div>';
                    $('#status_cell_' + paymentId).html(approvedBadge);
                    $('#payment_row_' + paymentId).removeClass('warning').css('background-color', '');

                    // Replace approve button with revert button
                    var rowActions = $('#payment_row_' + paymentId).find('td:last');
                    rowActions.find('.btn-approve-payment').replaceWith(
                        '<button type="button" class="btn btn-xs btn-default text-warning btn-unapprove-payment" data-id="' + paymentId + '" title="Revert to Pending"><i class="fa fa-undo"></i></button>'
                    );

                    $('#viewPaymentModal').modal('hide');
                    if (typeof toastr !== 'undefined') {
                        toastr.success(res.message);
                    } else {
                        alert(res.message);
                    }
                    setTimeout(function() {
                        window.location.reload();
                    }, 800);
                } else {
                    alert(res.message || 'Failed to approve payment.');
                }
            },
            error: function() {
                alert('Server error while approving payment.');
            }
        });
    }

    $(document).on('click', '.btn-approve-payment', function() {
        var id = $(this).data('id');
        var amount = $(this).data('amount');
        var lead = $(this).data('lead');
        if (confirm('Are you sure you want to approve this payment of ' + amount + ' for ' + lead + '?')) {
            executeApproval(id);
        }
    });

    $(document).on('click', '.btn-approve-modal-action', function() {
        var id = $(this).data('id');
        executeApproval(id);
    });

    // 3. Revert / Unapprove Action
    function executeUnapproval(paymentId) {
        if (!confirm('Revert this payment approval back to Pending?')) return;
        $.ajax({
            url: baseUrl + 'admin/lead_payments/unapprove_payment/' + paymentId,
            type: 'POST',
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    if (typeof toastr !== 'undefined') {
                        toastr.info(res.message);
                    } else {
                        alert(res.message);
                    }
                    setTimeout(function() {
                        window.location.reload();
                    }, 500);
                } else {
                    alert(res.message || 'Failed to revert payment.');
                }
            },
            error: function() {
                alert('Server error.');
            }
        });
    }

    $(document).on('click', '.btn-unapprove-payment', function() {
        var id = $(this).data('id');
        executeUnapproval(id);
    });

    $(document).on('click', '.btn-unapprove-modal-action', function() {
        var id = $(this).data('id');
        executeUnapproval(id);
    });

    // 4. Reject Payment Modal & Action
    $(document).on('click', '.btn-open-reject-modal', function() {
        var id = $(this).data('id');
        var amount = $(this).data('amount') || '';
        var lead = $(this).data('lead') || '';
        $('#reject_payment_id').val(id);
        $('#reject_modal_amount').text(amount);
        $('#reject_modal_lead').text(lead);
        $('#reject_reason').val('');
        $('#rejectPaymentModal').modal('show');
    });

    $('#reject_payment_form').on('submit', function(e) {
        e.preventDefault();
        var id = $('#reject_payment_id').val();
        var reason = $.trim($('#reject_reason').val());
        if (!reason) {
            alert('Please enter a rejection reason.');
            return;
        }
        var btn = $('#btn_confirm_reject');
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Rejecting...');

        $.ajax({
            url: baseUrl + 'admin/lead_payments/reject_payment/' + id,
            type: 'POST',
            data: { reason: reason },
            dataType: 'json',
            success: function(res) {
                btn.prop('disabled', false).html('<i class="fa fa-times"></i> Confirm Reject Payment');
                if (res.status === 'success') {
                    $('#rejectPaymentModal').modal('hide');
                    $('#viewPaymentModal').modal('hide');
                    if (typeof toastr !== 'undefined') {
                        toastr.warning(res.message);
                    } else {
                        alert(res.message);
                    }
                    setTimeout(function() {
                        window.location.reload();
                    }, 600);
                } else {
                    alert(res.message || 'Error rejecting payment.');
                }
            },
            error: function() {
                btn.prop('disabled', false).html('<i class="fa fa-times"></i> Confirm Reject Payment');
                alert('Server error while rejecting payment.');
            }
        });
    });

    // 5. Accordion Expand / Collapse per Lead Group
    function setAccordionState($leadRow, $detailRow, expand) {
        if (expand) {
            $detailRow.show();
            $leadRow.addClass('is-expanded');
        } else {
            $detailRow.hide();
            $leadRow.removeClass('is-expanded');
        }
    }

    $(document).on('click', '.lp-accordion-toggle', function(e) {
        e.preventDefault();
        e.stopPropagation();
        var targetSel = $(this).attr('data-target');
        var $detailRow = $(targetSel);
        var $leadRow = $(this).closest('tr.lp-lead-row');
        setAccordionState($leadRow, $detailRow, !$detailRow.is(':visible'));
    });

    $(document).on('click', 'tr.lp-lead-row', function(e) {
        if ($(e.target).closest('a, button, input, select').length) {
            return;
        }
        var targetSel = $(this).attr('data-target');
        var $detailRow = $(targetSel);
        setAccordionState($(this), $detailRow, !$detailRow.is(':visible'));
    });

    $(document).on('click', '#btn_toggle_all_lead_accordions', function() {
        var $btn = $(this);
        var currentlyExpanded = $btn.attr('data-expanded') === '1';
        var nextExpand = !currentlyExpanded;
        $('tr.lp-lead-row').each(function() {
            var $row = $(this);
            var $detail = $($row.attr('data-target'));
            setAccordionState($row, $detail, nextExpand);
        });
        $btn.attr('data-expanded', nextExpand ? '1' : '0');
        $btn.find('i').removeClass('fa-expand fa-compress').addClass(nextExpand ? 'fa-compress' : 'fa-expand');
        $btn.find('span').text(nextExpand ? 'Collapse All' : 'Expand All');
    });
});
</script>

<?php $this->load->view('admin/lead_payments/_send_receipt_email_modal'); ?>
