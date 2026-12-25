<?= message_box('success'); ?>
<?= message_box('error'); ?>

<?php
$user_id   = $this->session->userdata('user_id');
$user_type = $this->session->userdata('user_type');

$all_tabs_config = get_client_list_tabs_config();

$allowed_tabs = array_values(array_filter($all_tabs_config, function ($t) {
    return !empty($t['permission']);
}));

$total_tabs = count($allowed_tabs);
$limit = 8;
$visible_tabs = [];
$more_tabs = [];

if ($total_tabs > $limit) {
    $visible_tabs = array_slice($allowed_tabs, 0, $limit);
    $more_tabs    = array_slice($allowed_tabs, $limit);
} else {
    $visible_tabs = $allowed_tabs;
}

$active = 17;
$is_more_active = false;
$active_more_label = '';
if (!empty($more_tabs)) {
    foreach ($more_tabs as $mtab) {
        if ($active == $mtab['active_id']) {
            $is_more_active = true;
            $active_more_label = $mtab['label'];
            break;
        }
    }
}

// Fetch all invoices for job orders
$job_order_invoices = $this->db->select('inv.*, u.fullname as uploader_name, v.fullname as verifier_name, jo.job_order_no')
    ->from('tbl_job_order_invoices inv')
    ->join('tbl_account_details u', 'u.user_id = inv.user_id', 'left')
    ->join('tbl_account_details v', 'v.user_id = inv.verified_by', 'left')
    ->join('job_orders jo', 'jo.job_order_id = inv.job_order_id', 'left')
    ->order_by('inv.id', 'desc')
    ->get()
    ->result();

$jo_invoices_map = [];
$jo_invoices_json = [];
foreach ($job_order_invoices as $inv) {
    $jid = !empty($inv->job_order_id) ? (int)$inv->job_order_id : 0;
    if (!isset($jo_invoices_map[$jid])) {
        $jo_invoices_map[$jid] = [];
        $jo_invoices_json[$jid] = [];
    }
    $jo_invoices_map[$jid][] = $inv;
    $jo_invoices_json[$jid][] = [
        'id' => (int)$inv->id,
        'client_id' => (int)$inv->client_id,
        'job_order_id' => $jid,
        'invoice_no' => !empty($inv->invoice_no) ? $inv->invoice_no : 'N/A',
        'amount' => (float)$inv->amount,
        'amount_formatted' => number_format($inv->amount, 2),
        'file_url' => base_url($inv->invoice_file),
        'file_name' => !empty($inv->file_name) ? $inv->file_name : basename($inv->invoice_file),
        'file_ext' => strtolower(pathinfo($inv->invoice_file, PATHINFO_EXTENSION)),
        'notes' => $inv->notes ?? '',
        'status' => ucfirst(strtolower($inv->status)),
        'uploader_name' => !empty($inv->uploader_name) ? $inv->uploader_name : 'User #' . $inv->user_id,
        'created_at' => !empty($inv->created_at) ? date('d M Y, h:i A', strtotime($inv->created_at)) : '-',
        'verifier_name' => !empty($inv->verifier_name) ? $inv->verifier_name : '',
        'verified_at' => !empty($inv->verified_at) ? date('d M Y, h:i A', strtotime($inv->verified_at)) : '',
        'verification_notes' => $inv->verification_notes ?? ''
    ];
}
?>

<style>
    .job-kpi-grid {
        display: grid;
        grid-template-columns: repeat(6, 1fr);
        gap: 12px;
        margin-bottom: 15px;
    }
    @media (max-width: 1200px) {
        .job-kpi-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }
    @media (max-width: 768px) {
        .job-kpi-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    .kpi-job-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px 14px;
        cursor: pointer;
        position: relative;
        transition: all 0.2s ease;
        box-shadow: 0 1px 3px rgba(0,0,0,0.03);
    }
    .kpi-job-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(0,0,0,0.08);
    }
    .kpi-job-card .card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 6px;
    }
    .kpi-job-card .card-icon {
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
    }
    .kpi-job-card .card-count {
        font-size: 22px;
        font-weight: 700;
        color: #0f172a;
        line-height: 1.1;
    }
    .kpi-job-card .card-label {
        font-size: 11px;
        font-weight: 600;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-top: 4px;
        display: block;
    }
    .kpi-job-card .card-subtext {
        font-size: 10px;
        color: #94a3b8;
        margin-top: 2px;
    }
    
    .card-total { border-left: 4px solid #3b82f6; }
    .card-total .card-icon { background: #eff6ff; color: #2563eb; }
    
    .card-pending { border-left: 4px solid #f59e0b; }
    .card-pending .card-icon { background: #fffbeb; color: #d97706; }
    
    .card-completed { border-left: 4px solid #10b981; }
    .card-completed .card-icon { background: #ecfdf5; color: #059669; }
    
    .card-cancelled { border-left: 4px solid #ef4444; }
    .card-cancelled .card-icon { background: #fef2f2; color: #dc2626; }
    
    .card-vendors { border-left: 4px solid #8b5cf6; }
    .card-vendors .card-icon { background: #f5f3ff; color: #7c3aed; }
    
    .card-value { border-left: 4px solid #0d9488; }
    .card-value .card-icon { background: #f0fdfa; color: #0d9488; }

    .filter-panel-box {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 14px 16px;
        margin-bottom: 15px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.03);
    }
</style>

<!-- KPI DASHBOARD CARDS -->
<div class="job-kpi-grid">
    <!-- 1. Total Job Orders -->
    <div class="kpi-job-card card-total" onclick="filterByStatus('')">
        <div class="card-head">
            <span class="card-icon"><i class="fa fa-cogs"></i></span>
            <span class="badge" style="background:#eff6ff; color:#2563eb; font-weight:700;">ALL</span>
        </div>
        <div class="card-count"><?= number_format($kpi->total_orders ?? 0) ?></div>
        <span class="card-label">Total Job Orders</span>
        <div class="card-subtext">All generated orders</div>
    </div>

    <!-- 2. Pending Orders -->
    <div class="kpi-job-card card-pending" onclick="filterByStatus('pending')">
        <div class="card-head">
            <span class="card-icon"><i class="fa fa-clock-o"></i></span>
            <span class="badge" style="background:#fffbeb; color:#d97706; font-weight:700;">PENDING</span>
        </div>
        <div class="card-count"><?= number_format($kpi->pending_orders ?? 0) ?></div>
        <span class="card-label">Pending Orders</span>
        <div class="card-subtext">₹ <?= number_format($kpi->pending_value ?? 0, 2) ?></div>
    </div>

    <!-- 3. Completed Orders -->
    <div class="kpi-job-card card-completed" onclick="filterByStatus('completed')">
        <div class="card-head">
            <span class="card-icon"><i class="fa fa-check-circle"></i></span>
            <span class="badge" style="background:#ecfdf5; color:#059669; font-weight:700;">COMPLETED</span>
        </div>
        <div class="card-count"><?= number_format($kpi->completed_orders ?? 0) ?></div>
        <span class="card-label">Completed Orders</span>
        <div class="card-subtext">₹ <?= number_format($kpi->completed_value ?? 0, 2) ?></div>
    </div>

    <!-- 4. Cancelled Orders -->
    <div class="kpi-job-card card-cancelled" onclick="filterByStatus('cancelled')">
        <div class="card-head">
            <span class="card-icon"><i class="fa fa-times-circle"></i></span>
            <span class="badge" style="background:#fef2f2; color:#dc2626; font-weight:700;">CANCELLED</span>
        </div>
        <div class="card-count"><?= number_format($kpi->cancelled_orders ?? 0) ?></div>
        <span class="card-label">Cancelled Orders</span>
        <div class="card-subtext">Revoked / Discarded</div>
    </div>

    <!-- 5. Active Assigned Vendors -->
    <div class="kpi-job-card card-vendors">
        <div class="card-head">
            <span class="card-icon"><i class="fa fa-users"></i></span>
            <span class="badge" style="background:#f5f3ff; color:#7c3aed; font-weight:700;">VENDORS</span>
        </div>
        <div class="card-count"><?= number_format($kpi->distinct_vendors ?? 0) ?></div>
        <span class="card-label">Assigned Vendors</span>
        <div class="card-subtext">Active supplier partners</div>
    </div>

    <!-- 6. Total Order Value -->
    <div class="kpi-job-card card-value">
        <div class="card-head">
            <span class="card-icon"><i class="fa fa-inr"></i></span>
            <span class="badge" style="background:#f0fdfa; color:#0d9488; font-weight:700;">VALUE</span>
        </div>
        <div class="card-count" style="font-size: 19px;">₹ <?= number_format($kpi->total_value ?? 0, 2) ?></div>
        <span class="card-label">Total Order Value</span>
        <div class="card-subtext">Cumulative job expenditure</div>
    </div>
</div>

<!-- TOP TAB NAVIGATION BAR -->
<div class="nav-tabs-custom" style="margin-bottom: 15px;">
    <ul class="nav nav-tabs">
        <?php foreach ($visible_tabs as $tab): ?>
            <li class="<?= ($active == $tab['active_id']) ? 'active' : '' ?>">
                <a href="<?= $tab['url'] ?>"><?= $tab['label'] ?></a>
            </li>
        <?php endforeach; ?>

        <?php if (!empty($more_tabs)): ?>
            <li class="dropdown <?= $is_more_active ? 'active' : '' ?>">
                <a class="dropdown-toggle" data-toggle="dropdown" href="#" aria-expanded="false" style="font-weight: 600;">
                    More <?= $is_more_active ? '(' . $active_more_label . ')' : '' ?> <span class="caret"></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-right" role="menu">
                    <?php foreach ($more_tabs as $tab): ?>
                        <li class="<?= ($active == $tab['active_id']) ? 'active' : '' ?>">
                            <a href="<?= $tab['url'] ?>"><?= $tab['label'] ?></a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </li>
        <?php endif; ?>
    </ul>

    <div class="tab-content bg-white" style="padding: 15px 20px;">
        <!-- FILTER BAR -->
        <div class="filter-panel-box">
            <form method="get" action="<?= base_url('admin/client/job_order_list') ?>" id="filter_job_orders_form">
                <div class="row">
                    <!-- Vendor Filter -->
                    <div class="col-md-3 col-sm-6 mb-sm">
                        <label style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">
                            <i class="fa fa-truck text-muted"></i> Vendor Filter
                        </label>
                        <select name="vendor_id" id="filter_vendor" class="form-control select_box" style="width:100%;">
                            <option value="">-- All Vendors --</option>
                            <?php if (!empty($vendors)) {
                                foreach ($vendors as $v) { ?>
                                    <option value="<?= $v->Id ?>" <?= ($filter_vendor_id == $v->Id) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($v->vendor_name) ?> <?= !empty($v->phone) ? ' (' . htmlspecialchars($v->phone) . ')' : '' ?>
                                    </option>
                                <?php }
                            } ?>
                        </select>
                    </div>

                    <!-- Status Filter -->
                    <div class="col-md-2 col-sm-6 mb-sm">
                        <label style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">
                            <i class="fa fa-info-circle text-muted"></i> Status
                        </label>
                        <select name="status" id="filter_status" class="form-control">
                            <option value="">All Status</option>
                            <option value="pending" <?= ($filter_status == 'pending') ? 'selected' : '' ?>>Pending</option>
                            <option value="completed" <?= ($filter_status == 'completed') ? 'selected' : '' ?>>Completed</option>
                            <option value="cancelled" <?= ($filter_status == 'cancelled') ? 'selected' : '' ?>>Cancelled</option>
                        </select>
                    </div>

                    <!-- Client Keyword Filter -->
                    <div class="col-md-2 col-sm-6 mb-sm">
                        <label style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">
                            <i class="fa fa-user text-muted"></i> Client / Order #
                        </label>
                        <input type="text" name="client_kw" class="form-control" placeholder="Client ID / Name / JO #" value="<?= html_escape($filter_client_kw ?? '') ?>">
                    </div>

                    <!-- From Date -->
                    <div class="col-md-2 col-sm-6 mb-sm">
                        <label style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">
                            <i class="fa fa-calendar text-muted"></i> From Date
                        </label>
                        <input type="date" name="start_date" id="filter_start_date" class="form-control" value="<?= html_escape($filter_start_date ?? '') ?>">
                    </div>

                    <!-- To Date -->
                    <div class="col-md-3 col-sm-12 mb-sm">
                        <label style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">
                            <i class="fa fa-calendar text-muted"></i> To Date
                        </label>
                        <div class="input-group">
                            <input type="date" name="end_date" id="filter_end_date" class="form-control" value="<?= html_escape($filter_end_date ?? '') ?>">
                            <span class="input-group-btn">
                                <button type="submit" class="btn btn-primary" title="Apply Filters">
                                    <i class="fa fa-filter"></i> Apply
                                </button>
                                <a href="<?= base_url('admin/client/job_order_list') ?>" class="btn btn-default" title="Reset Filters">
                                    <i class="fa fa-refresh"></i>
                                </a>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Quick Date Pills & Action Buttons -->
                <div class="row" style="margin-top: 6px;">
                    <div class="col-md-8 col-sm-12">
                        <span style="font-size: 11px; font-weight: 600; color: #64748b; margin-right: 8px;">Quick Range:</span>
                        <button type="button" class="btn btn-xs btn-default quick-date" data-range="today">Today</button>
                        <button type="button" class="btn btn-xs btn-default quick-date" data-range="week">Last 7 Days</button>
                        <button type="button" class="btn btn-xs btn-default quick-date" data-range="month">This Month</button>
                        <button type="button" class="btn btn-xs btn-default quick-date" data-range="last30">Last 30 Days</button>
                        <button type="button" class="btn btn-xs btn-default quick-date" data-range="all">Clear Dates</button>
                    </div>
                    <div class="col-md-4 col-sm-12 text-right">
                        <?php if ($user_type == 1 || check_permission('job_order_create')) { ?>
                            <a href="<?= base_url('admin/job_order/select_boq') ?>" class="btn btn-sm btn-success" title="Create a new Job Order from Client BOQ">
                                <i class="fa fa-plus"></i> Create Job Order
                            </a>
                        <?php } ?>
                    </div>
                </div>
            </form>
        </div>

        <!-- JOB ORDERS DATA TABLE -->
        <div class="table-responsive">
            <table class="table table-striped table-bordered table-hover" id="job_orders_dashboard_table" width="100%">
                <thead>
                    <tr style="background-color: #f8fafc; color: #1e293b;">
                        <th width="120">Job Order #</th>
                        <th width="190">Client & Proposal</th>
                        <th>Vendor Details</th>
                        <th width="80" class="text-center">Items</th>
                        <th width="120" class="text-right">Order Amount</th>
                        <th width="100">Order Date</th>
                        <th width="100">Delivery</th>
                        <th width="100" class="text-center">Status</th>
                        <th width="125" class="text-center">Invoice</th>
                        <th width="110" class="text-center">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($job_orders)) {
                        foreach ($job_orders as $ord) {
                            $st = strtolower($ord->status);
                            if ($st == 'completed') {
                                $badge = 'label-success';
                            } elseif ($st == 'cancelled') {
                                $badge = 'label-danger';
                            } else {
                                $badge = 'label-warning';
                            }

                            $this_invoices = isset($jo_invoices_map[$ord->job_order_id]) ? $jo_invoices_map[$ord->job_order_id] : [];
                            $inv_count = count($this_invoices);
                            $inv_sum = 0;
                            foreach ($this_invoices as $ti) {
                                $inv_sum += (float)$ti->amount;
                            }

                            $cid = !empty($ord->client_sr_id) ? $ord->client_sr_id : (!empty($ord->client_id) ? '#' . $ord->client_id : '-');
                            ?>
                            <tr>
                                <!-- Job Order No -->
                                <td>
                                    <a href="<?= base_url('admin/job_order/view_order/' . $ord->job_order_id) ?>" 
                                       target="_blank" 
                                       class="text-bold text-info" 
                                       title="View Work Order Slip">
                                        <i class="fa fa-file-text-o"></i> <?= htmlspecialchars($ord->job_order_no) ?>
                                    </a>
                                    <?php if (strpos($ord->job_order_no, '/A') !== false) { ?>
                                        <br><span class="label" style="background:#7c3aed; color:#fff; font-size:10px; font-weight:700;"><i class="fa fa-plus-circle"></i> Additional</span>
                                    <?php } ?>
                                </td>

                                <!-- Client ID & Name, Proposal Ref (NO phone, NO address) -->
                                <td>
                                    <span class="label label-default" style="font-size:11px;"><?= htmlspecialchars($cid) ?></span>
                                    <strong style="color: #0f172a; margin-left: 3px;"><?= htmlspecialchars($ord->client_name ?? 'N/A') ?></strong>
                                    <?php if (!empty($ord->proposal_ref_no)) { ?>
                                        <br><small class="text-muted"><i class="fa fa-tag"></i> <?= htmlspecialchars($ord->proposal_ref_no) ?></small>
                                    <?php } ?>
                                </td>

                                <!-- Vendor -->
                                <td>
                                    <strong style="color: #1e293b;"><?= htmlspecialchars($ord->vendor_name ?? 'N/A') ?></strong>
                                    <?php if (!empty($ord->vendor_phone)) { ?>
                                        <br><small class="text-muted"><i class="fa fa-phone"></i> <?= htmlspecialchars($ord->vendor_phone) ?></small>
                                    <?php } ?>
                                </td>

                                <!-- Total Items -->
                                <td style="vertical-align: middle;">
                                    <div class="text-center">
                                        <span style="display: inline-block; padding: 3px 9px; font-size: 11px; font-weight: 700; border-radius: 12px; background-color: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd;">
                                            <?= intval($ord->total_items) ?> items
                                        </span>
                                    </div>
                                    <?php if (!empty($ord->items_list)) { ?>
                                        <div style="margin-top: 5px; font-size: 11px; line-height: 1.4; color: #1e293b;">
                                            <?php foreach (array_slice($ord->items_list, 0, 3) as $it) { ?>
                                                <div style="white-space: nowrap; overflow: hidden; text-overflow: ellipsis; max-width: 170px;" title="<?= htmlspecialchars($it->item_name) ?> (<?= rtrim(rtrim($it->qty, '0'), '.') ?> <?= htmlspecialchars($it->unit_type) ?>)">
                                                    <i class="fa fa-cube text-info" style="font-size: 10px;"></i> <?= htmlspecialchars($it->item_name) ?>
                                                </div>
                                            <?php } ?>
                                            <?php if (count($ord->items_list) > 3) { ?>
                                                <div style="font-size: 10px; color: #64748b; font-weight: 600;">+<?= (count($ord->items_list) - 3) ?> more...</div>
                                            <?php } ?>
                                        </div>
                                    <?php } ?>
                                </td>

                                <!-- Amount -->
                                <td class="text-right" style="font-weight: 700; color: #0f172a;">
                                    ₹ <?= number_format($ord->total_amount, 2) ?>
                                </td>

                                <!-- Dates -->
                                <td><?= !empty($ord->order_date) ? date('d-m-Y', strtotime($ord->order_date)) : '-' ?></td>
                                <td><?= !empty($ord->delivery_date) ? date('d-m-Y', strtotime($ord->delivery_date)) : '-' ?></td>

                                <!-- Status Badge -->
                                <td class="text-center">
                                    <span class="label <?= $badge ?>">
                                        <?= ucfirst(str_replace('_', ' ', $ord->status)) ?>
                                    </span>
                                </td>

                                <!-- Invoice Column -->
                                <td class="text-center" style="white-space: nowrap; vertical-align: middle;">
                                    <?php if ($inv_count > 0) { ?>
                                        <button type="button" class="btn btn-xs btn-open-jo-invoice"
                                            data-id="<?= $ord->job_order_id ?>"
                                            data-client="<?= $ord->client_id ?>"
                                            data-no="<?= htmlspecialchars($ord->job_order_no) ?>"
                                            data-vendor="<?= htmlspecialchars($ord->vendor_name ?? 'N/A') ?>"
                                            data-total="<?= number_format($ord->total_amount, 2) ?>"
                                            style="background: #ecfdf5; border: 1px solid #10b981; color: #047857; font-weight: 700; border-radius: 4px; padding: 4px 10px;"
                                            title="Click to view or upload invoices">
                                            <i class="fa fa-file-text-o text-success"></i> <?= $inv_count ?> Inv (₹ <?= number_format($inv_sum, 2) ?>)
                                        </button>
                                    <?php } else { ?>
                                        <button type="button" class="btn btn-xs btn-default btn-open-jo-invoice"
                                            data-id="<?= $ord->job_order_id ?>"
                                            data-client="<?= $ord->client_id ?>"
                                            data-no="<?= htmlspecialchars($ord->job_order_no) ?>"
                                            data-vendor="<?= htmlspecialchars($ord->vendor_name ?? 'N/A') ?>"
                                            data-total="<?= number_format($ord->total_amount, 2) ?>"
                                            style="border: 1px dashed #94a3b8; color: #475569; border-radius: 4px; padding: 4px 10px;"
                                            title="Click to upload invoice">
                                            <i class="fa fa-upload text-primary"></i> Upload Invoice
                                        </button>
                                    <?php } ?>
                                </td>

                                <!-- Actions -->
                                <td class="text-center" style="white-space: nowrap;">
                                    <a href="<?= base_url('admin/job_order/view_order/' . $ord->job_order_id) ?>" 
                                       target="_blank" 
                                       class="btn btn-info btn-xs mr-xs" 
                                       title="View / Print Job Order">
                                        <i class="fa fa-print"></i>
                                    </a>
                                    
                                    <?php if ($user_type == 1 || check_permission('job_order_status') || check_permission('job_order_create')) { ?>
                                        <a href="javascript:void(0)" 
                                           class="btn btn-primary btn-xs mr-xs btn-change-status" 
                                           data-id="<?= $ord->job_order_id ?>" 
                                           data-no="<?= htmlspecialchars($ord->job_order_no) ?>" 
                                           data-status="<?= $ord->status ?>" 
                                           title="Change Status">
                                            <i class="fa fa-pencil"></i>
                                        </a>
                                    <?php } ?>

                                    <?php if ($user_type == 1 || check_permission('update_qty_and_assign_vendor') || check_permission('job_order_create')) { ?>
                                        <a href="<?= base_url('admin/job_order/edit_order/' . $ord->job_order_id . '?return_url=' . urlencode(base_url('admin/client/job_order_list'))) ?>" 
                                           class="btn btn-warning btn-xs mr-xs" 
                                           title="Update Qty and Assign Vendor">
                                            <i class="fa fa-edit"></i>
                                        </a>
                                    <?php } ?>

                                    <?php if ($user_type == 1 || check_permission('job_order_delete')) { ?>
                                        <a href="<?= base_url('admin/job_order/delete_order/' . $ord->job_order_id) ?>" 
                                           class="btn btn-danger btn-xs" 
                                           onclick="return confirm('Are you sure you want to delete Job Order <?= htmlspecialchars($ord->job_order_no) ?>?');" 
                                           title="Delete Job Order">
                                            <i class="fa fa-trash-o"></i>
                                        </a>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php }
                    } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- MODAL: UPDATE JOB ORDER STATUS -->
<div class="modal fade" id="modalJobOrderStatus" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">
            <form action="<?= base_url('admin/job_order/update_status') ?>" method="post">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-pencil"></i> Update Status</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="job_order_id" id="modal_status_jo_id">
                    <div class="form-group">
                        <label>Job Order #</label>
                        <input type="text" class="form-control" id="modal_status_jo_no" readonly>
                    </div>
                    <div class="form-group">
                        <label>Select Status <span class="text-danger">*</span></label>
                        <select name="status" id="modal_status_select" class="form-control" required>
                            <option value="pending">Pending</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= MODAL: JOB ORDER INVOICES (UPLOAD & LIST) ================= -->
<div class="modal fade" id="modalJobOrderInvoices" tabindex="-1" role="dialog" aria-labelledby="modalJobOrderInvoicesTitle">
    <div class="modal-dialog modal-lg" role="document" style="max-width: 900px; width: 92%;">
        <div class="modal-content" style="border-radius: 8px; overflow: hidden; box-shadow: 0 10px 30px rgba(0,0,0,0.25);">
            <div class="modal-header" style="background: #1e293b; color: #fff; padding: 14px 20px;">
                <button type="button" class="close" data-dismiss="modal" style="color: #fff; opacity: 0.8; font-size: 24px;">&times;</button>
                <h4 class="modal-title" id="modalJobOrderInvoicesTitle" style="font-size: 16px; font-weight: 700; color: #fff;">
                    <i class="fa fa-file-text-o" style="color: #38bdf8; margin-right: 6px;"></i> Job Order Invoices: <span id="modal_jo_title_no" style="color: #38bdf8;"></span>
                </h4>
                <div style="font-size: 12px; color: #cbd5e1; margin-top: 5px; display: flex; gap: 15px; flex-wrap: wrap;">
                    <span><i class="fa fa-truck text-muted"></i> Vendor: <strong id="modal_jo_info_vendor" style="color:#fff;">-</strong></span>
                    <span><i class="fa fa-money text-muted"></i> Order Total: <strong id="modal_jo_info_order_total" style="color:#34d399;">₹ 0.00</strong></span>
                    <span><i class="fa fa-calculator text-muted"></i> Total Invoiced: <strong id="modal_jo_info_invoiced_total" style="color:#60a5fa;">₹ 0.00</strong></span>
                </div>
            </div>

            <div class="modal-body" style="padding: 20px; background: #fff;">
                <!-- Section 1: Upload Invoices Multi-Row Repeater -->
                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 15px; margin-bottom: 22px;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px;">
                        <h5 style="margin: 0; font-size: 14px; font-weight: 700; color: #1e293b;">
                            <i class="fa fa-cloud-upload text-info"></i> Upload Invoice(s) for this Job Order
                        </h5>
                        <span style="font-size: 11px; color: #64748b;">Supported: PDF, JPG, PNG, DOC, XLS</span>
                    </div>

                    <form action="<?= base_url('admin/job_order/upload_invoices') ?>" method="post" enctype="multipart/form-data" id="form_modal_upload_invoices">
                        <input type="hidden" name="return_url" value="<?= base_url('admin/client/job_order_list') ?>">
                        <input type="hidden" name="client_id" id="modal_upload_client_id" value="">
                        <input type="hidden" name="job_order_id" id="modal_upload_jo_id" value="">

                        <div class="table-responsive" style="margin-bottom: 10px;">
                            <table class="table table-bordered table-condensed" style="background: #fff; margin-bottom: 0;">
                                <thead>
                                    <tr style="background: #f1f5f9; color: #475569; font-size: 12px;">
                                        <th style="width: 35%;">Invoice File <span class="text-danger">*</span></th>
                                        <th style="width: 25%;">Amount (₹) <span class="text-danger">*</span></th>
                                        <th style="width: 18%;">Invoice #</th>
                                        <th style="width: 17%;">Notes</th>
                                        <th style="width: 5%; text-align: center;"></th>
                                    </tr>
                                </thead>
                                <tbody id="modal_invoice_rows_container">
                                    <tr class="modal-invoice-row">
                                        <td>
                                            <input type="file" name="invoice_file[]" class="form-control input-sm" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx,.webp" required>
                                        </td>
                                        <td>
                                            <div class="input-group input-group-sm">
                                                <span class="input-group-addon">₹</span>
                                                <input type="number" step="0.01" min="0" name="amount[]" class="form-control" placeholder="0.00" required>
                                            </div>
                                        </td>
                                        <td>
                                            <input type="text" name="invoice_no[]" class="form-control input-sm" placeholder="e.g. INV-101">
                                        </td>
                                        <td>
                                            <input type="text" name="notes[]" class="form-control input-sm" placeholder="Notes (Optional)">
                                        </td>
                                        <td style="text-align: center; vertical-align: middle;">
                                            <button type="button" class="btn btn-xs btn-default disabled btn-modal-remove-row" title="First row cannot be removed">
                                                <i class="fa fa-times text-muted"></i>
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <button type="button" class="btn btn-sm btn-info" id="btn_modal_add_row" style="font-weight: 600;">
                                <i class="fa fa-plus"></i> Add Row
                            </button>
                            <button type="submit" class="btn btn-sm btn-success" style="font-weight: 600; padding: 6px 18px;">
                                <i class="fa fa-upload"></i> Upload & Save Invoice
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Section 2: Uploaded Invoices List for this Job Order -->
                <div>
                    <h5 style="font-size: 14px; font-weight: 700; color: #1e293b; margin: 0 0 10px 0;">
                        <i class="fa fa-list text-muted"></i> Uploaded Invoices List (<span id="modal_jo_inv_count">0</span>)
                    </h5>
                    <div id="modal_jo_invoices_table_wrapper">
                        <!-- Dynamic content populated by JS -->
                    </div>
                </div>
            </div>

            <div class="modal-footer" style="background: #f8fafc; border-top: 1px solid #e2e8f0; padding: 10px 20px;">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- ================= MODAL: UPDATE INVOICE STATUS ================= -->
<div class="modal fade" id="modalInvoiceStatus" tabindex="-1" role="dialog" style="z-index: 1060;">
    <div class="modal-dialog modal-sm" role="document" style="max-width: 440px;">
        <div class="modal-content">
            <form id="form_update_invoice_status" action="<?= base_url('admin/job_order/update_invoice_status') ?>" method="post">
                <input type="hidden" name="return_url" value="<?= base_url('admin/client/job_order_list') ?>">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-check-square-o"></i> Verify / Update Status</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="invoice_id" id="modal_invoice_id">
                    <input type="hidden" name="client_id" id="modal_status_invoice_client_id" value="">
                    <input type="hidden" name="job_order_id" id="modal_status_invoice_jo_id" value="">

                    <div class="form-group">
                        <label>Invoice Details</label>
                        <div id="modal_invoice_details" style="font-weight: 700; color: #1e293b; background: #f8fafc; border: 1px solid #e2e8f0; padding: 8px 12px; border-radius: 4px;">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Select Status <span class="text-danger">*</span></label>
                        <select name="status" id="modal_invoice_status_select" class="form-control" required>
                            <option value="Pending">Pending</option>
                            <option value="Verified">Verified / Approved</option>
                            <option value="Rejected">Rejected</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Verification Notes / Remarks</label>
                        <textarea name="verification_notes" id="modal_invoice_notes" class="form-control" rows="3" placeholder="Optional remarks e.g. Verified with bills, approved for disbursement..."></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" id="btn_save_invoice_status" class="btn btn-primary"><i class="fa fa-save"></i> Save Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script type="text/javascript">
var joInvoicesData = <?= json_encode($jo_invoices_json) ?>;
var baseUrl = "<?= base_url() ?>";

function renderJobOrderInvoicesList(joId) {
    var list = joInvoicesData[joId] || [];
    var totalInvoiced = 0;
    list.forEach(function(item) {
        totalInvoiced += parseFloat(item.amount || 0);
    });

    $('#modal_jo_inv_count').text(list.length);
    $('#modal_jo_info_invoiced_total').text('₹ ' + totalInvoiced.toLocaleString('en-IN', {minimumFractionDigits: 2, maximumFractionDigits: 2}));

    if (list.length === 0) {
        var emptyHtml = '<div class="alert alert-info text-center" style="font-size:12px; margin-bottom:0; background:#f0fdf4; border-color:#bbf7d0; color:#166534;">' +
            '<i class="fa fa-info-circle"></i> No invoices uploaded for this Job Order yet. Fill in the form above to upload an invoice.' +
            '</div>';
        $('#modal_jo_invoices_table_wrapper').html(emptyHtml);
        return;
    }

    var html = '<div class="table-responsive"><table class="table table-striped table-bordered table-condensed table-hover" style="margin-bottom:0; font-size:12px;">' +
        '<thead><tr style="background:#f8fafc; color:#334155;">' +
        '<th style="width:30px;" class="text-center">#</th>' +
        '<th>Invoice #</th>' +
        '<th style="text-align:right;">Amount (₹)</th>' +
        '<th>Attachment</th>' +
        '<th>Uploaded By / Date</th>' +
        '<th class="text-center">Status</th>' +
        '<th>Verification Info</th>' +
        '<th style="width:110px;" class="text-center">Action</th>' +
        '</tr></thead><tbody>';

    list.forEach(function(item, idx) {
        var statusBadge = '';
        var st = (item.status || '').toLowerCase();
        if (st === 'verified') {
            statusBadge = '<span class="label" style="background:#22c55e; color:#fff; font-size:10px; padding:3px 6px; border-radius:3px;"><i class="fa fa-check"></i> Verified</span>';
        } else if (st === 'rejected') {
            statusBadge = '<span class="label" style="background:#ef4444; color:#fff; font-size:10px; padding:3px 6px; border-radius:3px;"><i class="fa fa-times"></i> Rejected</span>';
        } else {
            statusBadge = '<span class="label" style="background:#f59e0b; color:#fff; font-size:10px; padding:3px 6px; border-radius:3px;"><i class="fa fa-clock-o"></i> Pending</span>';
        }

        var fileIcon = 'fa-file-o';
        if (item.file_ext === 'pdf') fileIcon = 'fa-file-pdf-o text-danger';
        else if (['jpg', 'jpeg', 'png', 'webp'].indexOf(item.file_ext) !== -1) fileIcon = 'fa-file-image-o text-info';
        else if (['doc', 'docx'].indexOf(item.file_ext) !== -1) fileIcon = 'fa-file-word-o text-primary';
        else if (['xls', 'xlsx'].indexOf(item.file_ext) !== -1) fileIcon = 'fa-file-excel-o text-success';

        var verificationInfo = '<span class="text-muted">-</span>';
        if (item.verifier_name || item.verified_at) {
            verificationInfo = '<div style="font-weight:600; color:#1e293b;"><i class="fa fa-user-check text-muted"></i> ' + item.verifier_name + '</div>' +
                '<div style="color:#64748b; font-size:10px;"><i class="fa fa-calendar-check-o"></i> ' + item.verified_at + '</div>';
            if (item.verification_notes) {
                verificationInfo += '<div style="color:#475569; font-style:italic; font-size:10px; margin-top:2px;">"' + item.verification_notes + '"</div>';
            }
        }

        var notesHtml = '';
        if (item.notes) {
            notesHtml = '<div style="font-size:11px; color:#64748b; margin-top:2px;"><i class="fa fa-commenting-o"></i> ' + item.notes + '</div>';
        }

        html += '<tr>' +
            '<td class="text-center" style="vertical-align:middle; color:#64748b; font-weight:600;">' + (idx + 1) + '</td>' +
            '<td style="vertical-align:middle;"><strong style="color:#0f172a;">' + item.invoice_no + '</strong>' + notesHtml + '</td>' +
            '<td style="text-align:right; vertical-align:middle; font-weight:700; color:#047857;">₹ ' + item.amount_formatted + '</td>' +
            '<td style="vertical-align:middle;">' +
            '<a href="' + item.file_url + '" target="_blank" class="btn btn-xs btn-default" style="border:1px solid #cbd5e1; max-width:180px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; display:inline-block;" title="' + item.file_name + '">' +
            '<i class="fa ' + fileIcon + '"></i> ' + item.file_name +
            '</a>' +
            '</td>' +
            '<td style="vertical-align:middle; font-size:11px;">' +
            '<div style="font-weight:600; color:#1e293b;"><i class="fa fa-user text-muted"></i> ' + item.uploader_name + '</div>' +
            '<div style="color:#64748b; font-size:10px;"><i class="fa fa-calendar-o"></i> ' + item.created_at + '</div>' +
            '</td>' +
            '<td class="text-center" style="vertical-align:middle;">' + statusBadge + '</td>' +
            '<td style="vertical-align:middle; font-size:11px;">' + verificationInfo + '</td>' +
            '<td class="text-center" style="vertical-align:middle;">' +
            '<div class="btn-group">' +
            '<button type="button" class="btn btn-xs btn-primary btn-change-invoice-status" ' +
            'data-id="' + item.id + '" ' +
            'data-client="' + item.client_id + '" ' +
            'data-joid="' + item.job_order_id + '" ' +
            'data-no="' + item.invoice_no + '" ' +
            'data-amount="' + item.amount_formatted + '" ' +
            'data-status="' + item.status + '" ' +
            'data-notes="' + (item.verification_notes || '') + '" ' +
            'title="Verify / Change Status"><i class="fa fa-pencil"></i> Status</button>' +
            '<a href="' + baseUrl + 'admin/job_order/delete_invoice/' + item.id + '?return_url=' + encodeURIComponent(baseUrl + 'admin/client/job_order_list') + '" class="btn btn-xs btn-danger" onclick="return confirm(\'Are you sure you want to delete this invoice?\');" title="Delete"><i class="fa fa-trash-o"></i></a>' +
            '</div>' +
            '</td>' +
            '</tr>';
    });

    html += '</tbody></table></div>';
    $('#modal_jo_invoices_table_wrapper').html(html);
}

$(document).ready(function() {
    $('#job_orders_dashboard_table').DataTable({
        "order": [[ 5, "desc" ]],
        "pageLength": 25,
        "columnDefs": [
            { "orderable": false, "targets": [8, 9] }
        ],
        "language": {
            "search": "Search Table:",
            "emptyTable": "No Job Orders found matching the criteria"
        }
    });

    // Open change status modal (Job Order)
    $('.btn-change-status').on('click', function() {
        var id = $(this).data('id');
        var no = $(this).data('no');
        var status = $(this).data('status');

        $('#modal_status_jo_id').val(id);
        $('#modal_status_jo_no').val(no);
        $('#modal_status_select').val(status);
        $('#modalJobOrderStatus').modal('show');
    });

    // Open Job Order Invoices Modal
    $(document).on('click', '.btn-open-jo-invoice', function() {
        var joId = $(this).data('id');
        var clientId = $(this).data('client');
        var joNo = $(this).data('no');
        var vendor = $(this).data('vendor');
        var total = $(this).data('total');

        $('#modal_upload_jo_id').val(joId);
        $('#modal_upload_client_id').val(clientId);
        $('#modal_status_invoice_jo_id').val(joId);
        $('#modal_status_invoice_client_id').val(clientId);
        $('#modal_jo_title_no').text(joNo);
        $('#modal_jo_info_vendor').text(vendor || 'N/A');
        $('#modal_jo_info_order_total').text('₹ ' + total);

        // Reset upload repeater to a clean single row
        var cleanRow = '<tr class="modal-invoice-row">' +
            '<td><input type="file" name="invoice_file[]" class="form-control input-sm" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.xls,.xlsx,.webp" required></td>' +
            '<td><div class="input-group input-group-sm"><span class="input-group-addon">₹</span><input type="number" step="0.01" min="0" name="amount[]" class="form-control" placeholder="0.00" required></div></td>' +
            '<td><input type="text" name="invoice_no[]" class="form-control input-sm" placeholder="e.g. INV-101"></td>' +
            '<td><input type="text" name="notes[]" class="form-control input-sm" placeholder="Notes (Optional)"></td>' +
            '<td style="text-align: center; vertical-align: middle;"><button type="button" class="btn btn-xs btn-default disabled btn-modal-remove-row" title="First row cannot be removed"><i class="fa fa-times text-muted"></i></button></td>' +
            '</tr>';
        $('#modal_invoice_rows_container').html(cleanRow);

        // Render existing invoices for this Job Order
        renderJobOrderInvoicesList(joId);

        $('#modalJobOrderInvoices').modal('show');
    });

    // Add Row inside Modal
    $('#btn_modal_add_row').on('click', function() {
        var newRow = $('#modal_invoice_rows_container tr:first').clone();
        newRow.find('input[type="file"]').val('');
        newRow.find('input[type="number"]').val('');
        newRow.find('input[type="text"]').val('');
        newRow.find('.btn-modal-remove-row')
              .removeClass('disabled btn-default')
              .addClass('btn-danger')
              .prop('disabled', false)
              .attr('title', 'Remove this row')
              .html('<i class="fa fa-times"></i>');
        $('#modal_invoice_rows_container').append(newRow);
    });

    // Remove Row inside Modal
    $(document).on('click', '.btn-modal-remove-row', function() {
        if ($('#modal_invoice_rows_container tr').length > 1) {
            $(this).closest('tr').remove();
        }
    });

    // Trigger Invoice Status Modal
    $(document).on('click', '.btn-change-invoice-status', function() {
        var id = $(this).data('id');
        var clientId = $(this).data('client');
        var joid = $(this).data('joid');
        var no = $(this).data('no');
        var amount = $(this).data('amount');
        var status = $(this).data('status');
        var notes = $(this).data('notes');

        $('#modal_invoice_id').val(id);
        $('#modal_status_invoice_client_id').val(clientId);
        $('#modal_status_invoice_jo_id').val(joid);
        $('#modal_invoice_details').html('<strong>' + no + '</strong> &nbsp;|&nbsp; Amount: <span class="text-success" style="font-size:14px;">₹ ' + amount + '</span>');
        $('#modal_invoice_status_select').val(status);
        $('#modal_invoice_notes').val(notes);
        $('#modalInvoiceStatus').modal('show');
    });

    // Ensure modals are appended to body so they are not trapped in container stacking contexts
    $('#modalJobOrderStatus').appendTo('body');
    $('#modalJobOrderInvoices').appendTo('body');
    $('#modalInvoiceStatus').appendTo('body');

    // Keep body.modal-open active when stacked modal is closed
    $('#modalInvoiceStatus').on('hidden.bs.modal', function() {
        if ($('#modalJobOrderInvoices').hasClass('in') || $('#modalJobOrderInvoices').is(':visible')) {
            $('body').addClass('modal-open');
        }
    });

    // Clean up any stray backdrop on main invoices modal close
    $('#modalJobOrderInvoices').on('hidden.bs.modal', function() {
        $('.modal-backdrop').remove();
        $('body').removeClass('modal-open').css('padding-right', '');
    });

    // AJAX submit for Invoice Status update (No full page reload, no screen freezing)
    $('#form_update_invoice_status').on('submit', function(e) {
        e.preventDefault();
        var form = $(this);
        var submitBtn = $('#btn_save_invoice_status');
        var origHtml = submitBtn.html();
        submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving...');

        var postData = form.serialize() + '&is_ajax=1';
        $.ajax({
            url: form.attr('action'),
            type: 'POST',
            data: postData,
            dataType: 'json',
            success: function(resp) {
                submitBtn.prop('disabled', false).html(origHtml);
                if (resp && resp.success) {
                    var d = resp.data;
                    var joId = d.job_order_id;
                    var invId = d.invoice_id;

                    // Update memory array
                    if (joInvoicesData[joId]) {
                        for (var i = 0; i < joInvoicesData[joId].length; i++) {
                            if (joInvoicesData[joId][i].id == invId) {
                                joInvoicesData[joId][i].status = d.status;
                                joInvoicesData[joId][i].verification_notes = d.verification_notes;
                                joInvoicesData[joId][i].verifier_name = d.verifier_name;
                                joInvoicesData[joId][i].verified_at = d.verified_at;
                                break;
                            }
                        }
                    }

                    $('#modalInvoiceStatus').modal('hide');
                    renderJobOrderInvoicesList(joId);
                } else {
                    alert((resp && resp.message) ? resp.message : 'Error updating invoice status.');
                }
            },
            error: function() {
                submitBtn.prop('disabled', false).html(origHtml);
                form.off('submit').submit();
            }
        });
    });

    // Quick Date Range Buttons
    $('.quick-date').on('click', function() {
        var range = $(this).data('range');
        var today = new Date();
        var fromDate = '';
        var toDate = today.toISOString().split('T')[0];

        if (range === 'today') {
            fromDate = toDate;
        } else if (range === 'week') {
            var lastWeek = new Date();
            lastWeek.setDate(today.getDate() - 7);
            fromDate = lastWeek.toISOString().split('T')[0];
        } else if (range === 'month') {
            var firstDay = new Date(today.getFullYear(), today.getMonth(), 1);
            fromDate = firstDay.toISOString().split('T')[0];
        } else if (range === 'last30') {
            var last30 = new Date();
            last30.setDate(today.getDate() - 30);
            fromDate = last30.toISOString().split('T')[0];
        } else if (range === 'all') {
            fromDate = '';
            toDate = '';
        }

        $('#filter_start_date').val(fromDate);
        $('#filter_end_date').val(toDate);
        $('#filter_job_orders_form').submit();
    });

    // Auto-open modal if redirected with query param ?open_jo_invoice=ID
    var urlParams = new URLSearchParams(window.location.search);
    var autoOpenJo = urlParams.get('open_jo_invoice');
    if (autoOpenJo) {
        // Clean URL immediately so query string does not persist in browser history
        if (window.history.replaceState) {
            var cleanUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
            var searchParams = new URLSearchParams(window.location.search);
            searchParams.delete('open_jo_invoice');
            var qs = searchParams.toString();
            if (qs) {
                cleanUrl += '?' + qs;
            }
            window.history.replaceState(null, document.title, cleanUrl);
        }

        setTimeout(function() {
            var targetBtn = $('.btn-open-jo-invoice[data-id="' + autoOpenJo + '"]');
            if (targetBtn.length) {
                targetBtn.trigger('click');
            } else if (joInvoicesData[autoOpenJo]) {
                $('#modal_upload_jo_id').val(autoOpenJo);
                $('#modal_status_invoice_jo_id').val(autoOpenJo);
                $('#modal_jo_title_no').text('JO #' + autoOpenJo);
                renderJobOrderInvoicesList(autoOpenJo);
                $('#modalJobOrderInvoices').modal('show');
            }
        }, 150);
    }
});

function filterByStatus(st) {
    $('#filter_status').val(st);
    $('#filter_job_orders_form').submit();
}
</script>

