<?php
$this->load->helper('permission_helper');
$user_id = $this->session->userdata('user_id');
$user_type = $this->session->userdata('user_type');
$client_id = !empty($client_details->client_id) ? (int)$client_details->client_id : 0;
$lead_id = !empty($client_details->leads_id) ? (int)$client_details->leads_id : 0;

$can_view = ($user_type == 1 || check_permission('job_order_view') || check_permission('job_order_create') || has_client_permission($client_id, 'job_order'));
$can_create = ($user_type == 1 || check_permission('job_order_create'));

if (!$can_view) {
    echo '<div class="alert alert-danger" style="margin:15px;"><i class="fa fa-lock"></i> Access Denied: You do not have permission to view Job Orders.</div>';
    return;
}

// 1. Fetch all proposals / BOQs for this client
$proposals = [];
if (!empty($client_id) || !empty($lead_id)) {
    $this->db->select('id, ref_no, proposal_date, grand_total, totalToBePaid, status');
    $this->db->from('proposals');
    $this->db->group_start();
    if (!empty($client_id)) {
        $this->db->where('client_id', $client_id);
    }
    if (!empty($lead_id)) {
        $this->db->or_where('lead_id', $lead_id);
    }
    $this->db->group_end();
    $this->db->order_by('id', 'desc');
    $proposals = $this->db->get()->result();
}

// 2. Fetch all Job Orders for this client
$job_orders = $this->db->select('jo.*, v.vendor_name, v.phone as vendor_phone, p.ref_no as proposal_ref_no')
    ->from('job_orders jo')
    ->join('vendor v', 'v.Id = jo.vendor_id', 'left')
    ->join('proposals p', 'p.id = jo.proposal_id', 'left')
    ->where('jo.client_id', $client_id)
    ->order_by('jo.job_order_id', 'desc')
    ->get()
    ->result();

// Fallback: If client_id was not set on older orders, fetch by proposal IDs
if (empty($job_orders) && !empty($proposals)) {
    $p_ids = array_column($proposals, 'id');
    if (!empty($p_ids)) {
        $job_orders = $this->db->select('jo.*, v.vendor_name, v.phone as vendor_phone, p.ref_no as proposal_ref_no')
            ->from('job_orders jo')
            ->join('vendor v', 'v.Id = jo.vendor_id', 'left')
            ->join('proposals p', 'p.id = jo.proposal_id', 'left')
            ->where_in('jo.proposal_id', $p_ids)
            ->order_by('jo.job_order_id', 'desc')
            ->get()
            ->result();
    }
}

// 3. Fetch all Invoices for this client
$job_order_invoices = $this->db->select('inv.*, u.fullname as uploader_name, v.fullname as verifier_name, jo.job_order_no')
    ->from('tbl_job_order_invoices inv')
    ->join('tbl_account_details u', 'u.user_id = inv.user_id', 'left')
    ->join('tbl_account_details v', 'v.user_id = inv.verified_by', 'left')
    ->join('job_orders jo', 'jo.job_order_id = inv.job_order_id', 'left')
    ->where('inv.client_id', $client_id)
    ->order_by('inv.id', 'desc')
    ->get()
    ->result();

// Calculate Invoice stats
$total_invoices_count = count($job_order_invoices);
$total_invoices_amount = 0;
$verified_invoices_amount = 0;
$pending_invoices_count = 0;
$verified_invoices_count = 0;
$rejected_invoices_count = 0;

foreach ($job_order_invoices as $inv_item) {
    $inv_amt = (float)$inv_item->amount;
    $total_invoices_amount += $inv_amt;
    $inv_st = strtolower($inv_item->status);
    if ($inv_st == 'verified') {
        $verified_invoices_count++;
        $verified_invoices_amount += $inv_amt;
    } elseif ($inv_st == 'rejected') {
        $rejected_invoices_count++;
    } else {
        $pending_invoices_count++;
    }
}

// Group invoices by job_order_id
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

// Calculate summary stats
$total_orders = count($job_orders);
$total_amount = 0;
$pending_count = 0;
$completed_count = 0;
$cancelled_count = 0;

foreach ($job_orders as $jo) {
    $total_amount += (float)$jo->total_amount;
    $st = strtolower($jo->status);
    if ($st == 'completed') {
        $completed_count++;
    } elseif ($st == 'cancelled') {
        $cancelled_count++;
    } else {
        $pending_count++;
    }
}
?>

<style>
    .jo-kpi-grid {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 12px;
        margin-bottom: 20px;
    }

    @media (max-width: 1200px) {
        .jo-kpi-grid {
            grid-template-columns: repeat(3, 1fr);
        }
    }

    @media (max-width: 768px) {
        .jo-kpi-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }

    .jo-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 14px 16px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
        display: flex;
        align-items: center;
        justify-content: space-between;
        transition: transform 0.15s ease, box-shadow 0.15s ease;
    }

    .jo-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
    }

    .jo-kpi-info h4 {
        margin: 0 0 3px 0;
        font-size: 19px;
        font-weight: 700;
        color: #0f172a;
    }

    .jo-kpi-info span {
        font-size: 11px;
        color: #64748b;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .jo-kpi-icon {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
    }

    .jo-kpi-blue {
        border-left: 4px solid #2563eb;
    }

    .jo-kpi-blue .jo-kpi-icon {
        background: #eff6ff;
        color: #2563eb;
    }

    .jo-kpi-teal {
        border-left: 4px solid #0d9488;
    }

    .jo-kpi-teal .jo-kpi-icon {
        background: #f0fdfa;
        color: #0d9488;
    }

    .jo-kpi-yellow {
        border-left: 4px solid #f59e0b;
    }

    .jo-kpi-yellow .jo-kpi-icon {
        background: #fffbeb;
        color: #d97706;
    }

    .jo-kpi-green {
        border-left: 4px solid #10b981;
    }

    .jo-kpi-green .jo-kpi-icon {
        background: #ecfdf5;
        color: #059669;
    }

    .jo-kpi-red {
        border-left: 4px solid #ef4444;
    }

    .jo-kpi-red .jo-kpi-icon {
        background: #fef2f2;
        color: #dc2626;
    }

    /* Panel Header styling */
    .jo-panel-heading {
        background: #1e293b !important;
        color: #ffffff !important;
        padding: 12px 18px !important;
        border-radius: 6px 6px 0 0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        border: none !important;
    }

    .jo-panel-heading .panel-title {
        margin: 0;
        font-size: 15px;
        font-weight: 700;
        color: #ffffff !important;
    }

    .jo-btn-create {
        background: #0284c7 !important;
        color: #ffffff !important;
        border: none !important;
        font-weight: 600 !important;
        padding: 6px 14px !important;
        border-radius: 4px !important;
        text-decoration: none !important;
        display: inline-flex !important;
        align-items: center !important;
        gap: 6px !important;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.15);
        transition: all 0.15s ease;
    }

    .jo-btn-create:hover {
        background: #0369a1 !important;
        color: #ffffff !important;
    }

    /* Table styling */
    .jo-table thead th {
        background-color: #f8fafc !important;
        color: #334155 !important;
        font-size: 11px !important;
        font-weight: 700 !important;
        border-bottom: 2px solid #cbd5e1 !important;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 10px 10px !important;
    }

    .jo-table tbody tr:hover {
        background-color: #f8fafc !important;
    }

    .jo-table tbody td {
        vertical-align: middle !important;
        font-size: 13px !important;
        color: #1e293b;
        padding: 10px 10px !important;
        border-top: 1px solid #e2e8f0 !important;
    }

    .jo-items-badge {
        display: inline-block;
        padding: 3px 10px;
        font-size: 11px;
        font-weight: 700;
        border-radius: 12px;
        background-color: #e0f2fe;
        color: #0369a1;
        border: 1px solid #bae6fd;
    }

    .jo-prop-badge {
        display: inline-block;
        padding: 3px 8px;
        font-size: 11px;
        font-weight: 600;
        color: #334155;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
        border-radius: 4px;
    }

    .jo-status-pill {
        display: inline-block;
        padding: 4px 10px;
        font-size: 11px;
        font-weight: 700;
        border-radius: 12px;
        text-transform: capitalize;
    }

    .jo-status-pending {
        background-color: #fef3c7;
        color: #92400e;
        border: 1px solid #fde68a;
    }

    .jo-status-completed {
        background-color: #dcfce7;
        color: #166534;
        border: 1px solid #bbf7d0;
    }

    .jo-status-cancelled {
        background-color: #fee2e2;
        color: #991b1b;
        border: 1px solid #fecaca;
    }
</style>

<!-- ================= SUMMARY KPI CARDS ================= -->
<div class="jo-kpi-grid">
    <div class="jo-kpi-card jo-kpi-blue">
        <div class="jo-kpi-info">
            <h4><?= $total_orders ?></h4>
            <span>Total Orders</span>
        </div>
        <div class="jo-kpi-icon"><i class="fa fa-cogs"></i></div>
    </div>

    <div class="jo-kpi-card jo-kpi-teal">
        <div class="jo-kpi-info">
            <h4>₹ <?= number_format($total_amount, 2) ?></h4>
            <span>Total Value</span>
        </div>
        <div class="jo-kpi-icon"><i class="fa fa-inr"></i></div>
    </div>

    <div class="jo-kpi-card jo-kpi-yellow">
        <div class="jo-kpi-info">
            <h4><?= $pending_count ?></h4>
            <span>Pending</span>
        </div>
        <div class="jo-kpi-icon"><i class="fa fa-clock-o"></i></div>
    </div>

    <div class="jo-kpi-card jo-kpi-green">
        <div class="jo-kpi-info">
            <h4><?= $completed_count ?></h4>
            <span>Completed</span>
        </div>
        <div class="jo-kpi-icon"><i class="fa fa-check-circle"></i></div>
    </div>

    <div class="jo-kpi-card jo-kpi-red">
        <div class="jo-kpi-info">
            <h4><?= $cancelled_count ?></h4>
            <span>Cancelled</span>
        </div>
        <div class="jo-kpi-icon"><i class="fa fa-times-circle"></i></div>
    </div>
</div>

<!-- ================= PANEL CONTAINER ================= -->
<div class="panel panel-custom" style="border: 1px solid #cbd5e1; border-radius: 6px; box-shadow: 0 2px 6px rgba(0,0,0,0.04);">
    <div class="panel-heading jo-panel-heading">
        <div class="panel-title">
            <i class="fa fa-cogs" style="color:#38bdf8; margin-right:6px;"></i> Job Orders (<?= $total_orders ?>)
        </div>

        <div style="display:flex; align-items:center; gap:8px;">
            <?php if ($can_create) { ?>
                <?php if (empty($proposals)) { ?>
                    <button type="button" class="btn btn-sm" disabled style="background:#64748b; color:#ffffff; opacity:0.6; cursor:not-allowed;">
                        <i class="fa fa-plus"></i> Create Job Order
                    </button>
                <?php } else {
                    $latest_proposal = $proposals[0];
                ?>
                    <a href="<?= base_url('admin/job_order/create/' . $latest_proposal->id) ?>" class="jo-btn-create" title="Create Job Order from Latest BOQ (<?= htmlspecialchars($latest_proposal->ref_no) ?>)">
                        <i class="fa fa-plus"></i> Create Job Order
                    </a>
                <?php } ?>
            <?php } ?>
        </div>
    </div>

    <div class="panel-body" style="padding: 15px;">
        <?php if (empty($job_orders)) { ?>
            <div class="text-center" style="padding: 40px 20px;">
                <i class="fa fa-cogs fa-4x" style="color: #cbd5e1; margin-bottom: 15px;"></i>
                <h4 style="color: #475569; font-weight: 600;">No Job Orders Created Yet</h4>
                <p style="color: #94a3b8; max-width: 480px; margin: 0 auto 20px auto;">
                    You can generate vendor-specific Job Orders directly from this client's latest approved BOQ / Proposal with custom quantities and rates.
                </p>
                <?php if ($can_create && !empty($proposals)) {
                    $latest_proposal = $proposals[0];
                ?>
                    <a href="<?= base_url('admin/job_order/create/' . $latest_proposal->id) ?>" class="jo-btn-create">
                        <i class="fa fa-plus"></i> Create First Job Order (Latest BOQ)
                    </a>
                <?php } ?>
            </div>
        <?php } else { ?>
            <div class="table-responsive">
                <table class="table table-striped table-hover jo-table" id="job_orders_client_table" width="100%">
                    <thead>
                        <tr>
                            <th style="width:40px;" class="text-center">#</th>
                            <th>Job Order #</th>
                            <th>Proposal / BOQ</th>
                            <th>Vendor</th>
                            <th class="text-center">Items</th>
                            <th class="text-right">Total Amount</th>
                            <th>Order Date</th>
                            <th>Delivery Date</th>
                            <th class="text-center">Status</th>
                            <th class="text-center" style="min-width:130px;">Invoice</th>
                            <th class="text-center" style="width:110px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($job_orders as $index => $order) {
                            $st = strtolower($order->status);
                            if ($st == 'completed') {
                                $status_cls = 'jo-status-completed';
                            } elseif ($st == 'cancelled') {
                                $status_cls = 'jo-status-cancelled';
                            } else {
                                $status_cls = 'jo-status-pending';
                            }

                            $this_invoices = isset($jo_invoices_map[$order->job_order_id]) ? $jo_invoices_map[$order->job_order_id] : [];
                            $inv_count = count($this_invoices);
                            $inv_sum = 0;
                            foreach ($this_invoices as $ti) {
                                $inv_sum += (float)$ti->amount;
                            }
                        ?>
                            <tr>
                                <td class="text-center" style="color:#64748b; font-weight:600;"><?= $index + 1 ?></td>
                                <td>
                                    <a href="<?= base_url('admin/job_order/view_order/' . $order->job_order_id) ?>"
                                        target="_blank"
                                        style="font-weight:700; color:#0284c7; text-decoration:none;"
                                        title="View Work Order Slip">
                                        <i class="fa fa-file-text-o"></i> <?= htmlspecialchars($order->job_order_no) ?>
                                    </a>
                                    <?php if (strpos($order->job_order_no, '/A') !== false) { ?>
                                        <br><span class="label" style="background:#7c3aed; color:#fff; font-size:10px; font-weight:700; padding:2px 7px; border-radius:10px; display:inline-block; margin-top:3px;"><i class="fa fa-plus-circle"></i> Additional</span>
                                    <?php } ?>
                                </td>
                                <td>
                                    <?php if (!empty($order->proposal_ref_no)) { ?>
                                        <span class="jo-prop-badge">
                                            <i class="fa fa-file-text-o text-muted"></i> <?= htmlspecialchars($order->proposal_ref_no) ?>
                                        </span>
                                    <?php } else { ?>
                                        <span class="text-muted">-</span>
                                    <?php } ?>
                                </td>
                                <td>
                                    <strong style="color:#0f172a;"><?= htmlspecialchars($order->vendor_name ?? 'N/A') ?></strong>
                                    <?php if (!empty($order->vendor_phone)) { ?>
                                        <br><small class="text-muted"><i class="fa fa-phone"></i> <?= htmlspecialchars($order->vendor_phone) ?></small>
                                    <?php } ?>
                                </td>
                                <td class="text-center">
                                    <span class="jo-items-badge"><?= intval($order->total_items) ?> items</span>
                                </td>
                                <td class="text-right" style="font-weight:700; color:#0f172a; font-size:13px;">
                                    ₹ <?= number_format($order->total_amount, 2) ?>
                                </td>
                                <td>
                                    <?= !empty($order->order_date) ? date('d-m-Y', strtotime($order->order_date)) : '-' ?>
                                </td>
                                <td>
                                    <?= !empty($order->delivery_date) ? date('d-m-Y', strtotime($order->delivery_date)) : '-' ?>
                                </td>
                                <td class="text-center">
                                    <span class="jo-status-pill <?= $status_cls ?>">
                                        <?= ucfirst(str_replace('_', ' ', $order->status)) ?>
                                    </span>
                                </td>
                                <td class="text-center" style="white-space:nowrap; vertical-align:middle;">
                                    <?php if ($inv_count > 0) { ?>
                                        <button type="button" class="btn btn-xs btn-open-jo-invoice"
                                            data-id="<?= $order->job_order_id ?>"
                                            data-no="<?= htmlspecialchars($order->job_order_no) ?>"
                                            data-vendor="<?= htmlspecialchars($order->vendor_name ?? 'N/A') ?>"
                                            data-total="<?= number_format($order->total_amount, 2) ?>"
                                            style="background: #ecfdf5; border: 1px solid #10b981; color: #047857; font-weight: 700; border-radius: 4px; padding: 4px 10px;"
                                            title="Click to view or upload invoices">
                                            <i class="fa fa-file-text-o text-success"></i> <?= $inv_count ?> Inv (₹ <?= number_format($inv_sum, 2) ?>)
                                        </button>
                                    <?php } else { ?>
                                        <button type="button" class="btn btn-xs btn-default btn-open-jo-invoice"
                                            data-id="<?= $order->job_order_id ?>"
                                            data-no="<?= htmlspecialchars($order->job_order_no) ?>"
                                            data-vendor="<?= htmlspecialchars($order->vendor_name ?? 'N/A') ?>"
                                            data-total="<?= number_format($order->total_amount, 2) ?>"
                                            style="border: 1px dashed #94a3b8; color: #475569; border-radius: 4px; padding: 4px 10px;"
                                            title="Click to upload invoice">
                                            <i class="fa fa-upload text-primary"></i> Upload Invoice
                                        </button>
                                    <?php } ?>
                                </td>
                                <td class="text-center" style="white-space:nowrap;">
                                    <!-- View/Print Button -->
                                    <a href="<?= base_url('admin/job_order/view_order/' . $order->job_order_id) ?>"
                                        target="_blank"
                                        class="btn btn-info btn-xs"
                                        style="margin-right:2px; border-radius:3px;"
                                        title="View / Print Job Order">
                                        <i class="fa fa-print"></i>
                                    </a>

                                    <?php 
                                    $can_status_jo = ($user_type == 1 || check_permission('job_order_status') || check_permission('job_order_create'));
                                    $can_edit_jo   = ($user_type == 1 || check_permission('update_qty_and_assign_vendor') || check_permission('job_order_create'));
                                    $can_delete_jo = ($user_type == 1 || check_permission('job_order_delete') || check_permission('job_order_create'));
                                    ?>

                                    <?php if ($can_status_jo) { ?>
                                        <!-- Update Status Button -->
                                        <button type="button"
                                            class="btn btn-primary btn-xs btn-change-status"
                                            style="margin-right:2px; border-radius:3px;"
                                            data-id="<?= $order->job_order_id ?>"
                                            data-no="<?= htmlspecialchars($order->job_order_no) ?>"
                                            data-status="<?= $order->status ?>"
                                            title="Change Status">
                                            <i class="fa fa-pencil"></i>
                                        </button>
                                    <?php } ?>

                                    <?php if ($can_edit_jo) { ?>
                                        <!-- Edit Order: Update Qty and Assign Vendor Button -->
                                        <a href="<?= base_url('admin/job_order/edit_order/' . $order->job_order_id . '?return_client_id=' . $client_id) ?>"
                                            class="btn btn-warning btn-xs"
                                            style="margin-right:2px; border-radius:3px;"
                                            title="Update Qty and Assign Vendor">
                                            <i class="fa fa-edit"></i>
                                        </a>
                                    <?php } ?>

                                    <?php if ($can_delete_jo) { ?>
                                        <!-- Delete Button -->
                                        <a href="<?= base_url('admin/job_order/delete_order/' . $order->job_order_id) ?>"
                                            class="btn btn-danger btn-xs"
                                            style="border-radius:3px;"
                                            onclick="return confirm('Are you sure you want to delete Job Order <?= htmlspecialchars($order->job_order_no) ?>?');"
                                            title="Delete Job Order">
                                            <i class="fa fa-trash-o"></i>
                                        </a>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } ?>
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
                        <input type="hidden" name="client_id" value="<?= $client_id ?>">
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

<!-- ================= MODAL: UPDATE JOB ORDER STATUS ================= -->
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

<!-- ================= MODAL: UPDATE INVOICE STATUS ================= -->
<div class="modal fade" id="modalInvoiceStatus" tabindex="-1" role="dialog" style="z-index: 1060;">
    <div class="modal-dialog modal-sm" role="document" style="max-width: 440px;">
        <div class="modal-content">
            <form id="form_update_invoice_status" action="<?= base_url('admin/job_order/update_invoice_status') ?>" method="post">
                <input type="hidden" name="return_url" value="<?= base_url('admin/client/details/' . $client_id . '/job_order') ?>">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title"><i class="fa fa-check-square-o"></i> Verify / Update Status</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="invoice_id" id="modal_invoice_id">
                    <input type="hidden" name="client_id" value="<?= $client_id ?>">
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

<script>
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
                'data-joid="' + item.job_order_id + '" ' +
                'data-no="' + item.invoice_no + '" ' +
                'data-amount="' + item.amount_formatted + '" ' +
                'data-status="' + item.status + '" ' +
                'data-notes="' + (item.verification_notes || '') + '" ' +
                'title="Verify / Change Status"><i class="fa fa-pencil"></i> Status</button>' +
                '<a href="' + baseUrl + 'admin/job_order/delete_invoice/' + item.id + '" class="btn btn-xs btn-danger" onclick="return confirm(\'Are you sure you want to delete this invoice?\');" title="Delete"><i class="fa fa-trash-o"></i></a>' +
                '</div>' +
                '</td>' +
                '</tr>';
        });

        html += '</tbody></table></div>';
        $('#modal_jo_invoices_table_wrapper').html(html);
    }

    $(document).ready(function() {
        // Job Order Status Modal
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
            var joNo = $(this).data('no');
            var vendor = $(this).data('vendor');
            var total = $(this).data('total');

            $('#modal_upload_jo_id').val(joId);
            $('#modal_status_invoice_jo_id').val(joId);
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
            var joid = $(this).data('joid');
            var no = $(this).data('no');
            var amount = $(this).data('amount');
            var status = $(this).data('status');
            var notes = $(this).data('notes');

            $('#modal_invoice_id').val(id);
            $('#modal_status_invoice_jo_id').val(joid);
            $('#modal_invoice_details').html('<strong>' + no + '</strong> &nbsp;|&nbsp; Amount: <span class="text-success" style="font-size:14px;">₹ ' + amount + '</span>');
            $('#modal_invoice_status_select').val(status);
            $('#modal_invoice_notes').val(notes);
            $('#modalInvoiceStatus').modal('show');
        });

        // Ensure modals are appended to body
        $('#modalJobOrderStatus').appendTo('body');
        $('#modalJobOrderInvoices').appendTo('body');
        $('#modalInvoiceStatus').appendTo('body');

        $('#modalInvoiceStatus').on('hidden.bs.modal', function() {
            if ($('#modalJobOrderInvoices').hasClass('in') || $('#modalJobOrderInvoices').is(':visible')) {
                $('body').addClass('modal-open');
            }
        });

        $('#modalJobOrderInvoices').on('hidden.bs.modal', function() {
            $('.modal-backdrop').remove();
            $('body').removeClass('modal-open').css('padding-right', '');
        });

        // AJAX submit for Invoice Status update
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

        // Auto-open modal if redirected with query param ?open_jo_invoice=ID
        var urlParams = new URLSearchParams(window.location.search);
        var autoOpenJo = urlParams.get('open_jo_invoice');
        if (autoOpenJo) {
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
</script>