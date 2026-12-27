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

$active = 18;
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
?>

<style>
    .dispatch-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
        margin-bottom: 15px;
    }
    @media (max-width: 992px) {
        .dispatch-kpi-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 576px) {
        .dispatch-kpi-grid {
            grid-template-columns: 1fr;
        }
    }
    .kpi-dispatch-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 13px 15px;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
    }
    .kpi-dispatch-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.08);
    }
    .kpi-dispatch-card .card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 6px;
    }
    .kpi-dispatch-card .card-icon {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
    }
    .kpi-dispatch-card .card-count {
        font-size: 24px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.1;
    }
    .kpi-dispatch-card .card-label {
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-top: 4px;
        display: block;
    }
    .kpi-dispatch-card .card-subtext {
        font-size: 11px;
        color: #94a3b8;
        margin-top: 2px;
    }
    .card-approved { border-left: 4px solid #10b981; }
    .card-approved .card-icon { background: #ecfdf5; color: #059669; }
    .card-full { border-left: 4px solid #3b82f6; }
    .card-full .card-icon { background: #eff6ff; color: #2563eb; }
    .card-partial { border-left: 4px solid #f59e0b; }
    .card-partial .card-icon { background: #fffbeb; color: #d97706; }
    .card-month { border-left: 4px solid #8b5cf6; }
    .card-month .card-icon { background: #f5f3ff; color: #7c3aed; }

    .dispatch-filter-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 14px 16px;
        margin-bottom: 16px;
    }
    .badge-approved-dispatch {
        display: inline-block;
        background: #dcfce7;
        color: #166534;
        border: 1px solid #86efac;
        padding: 3px 10px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
    }
    .badge-full-dispatch {
        display: inline-block;
        background: #dbeafe;
        color: #1e40af;
        border: 1px solid #93c5fd;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
    }
    .badge-partial-dispatch {
        display: inline-block;
        background: #fef3c7;
        color: #92400e;
        border: 1px solid #fcd34d;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
    }

    /* Separated Client Cards UI */
    .dispatch-list-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 14px;
        padding-bottom: 10px;
        border-bottom: 1px solid #e2e8f0;
    }
    .dispatch-client-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        margin-bottom: 16px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.05);
        overflow: hidden;
        transition: box-shadow 0.2s ease;
    }
    .dispatch-client-card:hover {
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.09);
    }
    .dispatch-client-card.has-items {
        border-left: 4px solid #10b981;
    }
    .dispatch-client-card.no-items {
        border-left: 4px solid #94a3b8;
    }
    .dispatch-card-header {
        background: #f1f5f9;
        padding: 11px 16px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }
    .dispatch-card-title-group {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }
    .dispatch-index-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 26px;
        height: 26px;
        padding: 0 7px;
        border-radius: 999px;
        background: #0f172a;
        color: #ffffff;
        font-size: 11px;
        font-weight: 700;
    }
    .dispatch-card-actions {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }
    .dispatch-meta-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
        padding: 12px 16px;
        background: #ffffff;
    }
    @media (max-width: 992px) {
        .dispatch-meta-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 576px) {
        .dispatch-meta-grid {
            grid-template-columns: 1fr;
        }
    }
    .dispatch-meta-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 8px 11px;
    }
    .dispatch-meta-label {
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        color: #64748b;
        letter-spacing: 0.4px;
        margin-bottom: 3px;
    }
    .dispatch-meta-val {
        font-size: 12px;
        color: #0f172a;
        line-height: 1.35;
    }
    .dispatch-items-panel {
        background: #f8fafc;
        border-top: 1px dashed #cbd5e1;
        padding: 12px 16px 14px 16px;
    }
    .dispatch-items-panel-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 8px;
    }
    .dispatch-empty-strip {
        background: #fafafa;
        border-top: 1px dashed #e2e8f0;
        padding: 8px 16px;
        font-size: 12px;
        color: #64748b;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
    }
</style>

<!-- KPI SUMMARY CARDS -->
<div class="dispatch-kpi-grid">
    <div class="kpi-dispatch-card card-approved" onclick="window.location='<?= base_url('admin/client/modular_dispatch_list') ?>'">
        <div class="card-head">
            <span class="card-icon"><i class="fa fa-check-circle"></i></span>
            <span class="badge" style="background:#ecfdf5; color:#059669; font-weight:700;">APPROVED</span>
        </div>
        <div class="card-count"><?= number_format((int)($kpi->total_approved ?? 0)) ?></div>
        <span class="card-label">Modular Dispatch Approved</span>
        <div class="card-subtext">Clients ready for dispatch</div>
    </div>

    <div class="kpi-dispatch-card card-full" onclick="window.location='<?= base_url('admin/client/modular_dispatch_list?dispatch_type=Full') ?>'">
        <div class="card-head">
            <span class="card-icon"><i class="fa fa-truck"></i></span>
            <span class="badge" style="background:#eff6ff; color:#2563eb; font-weight:700;">FULL</span>
        </div>
        <div class="card-count"><?= number_format((int)($kpi->full_count ?? 0)) ?></div>
        <span class="card-label">Full Dispatch</span>
        <div class="card-subtext">Complete modular dispatch</div>
    </div>

    <div class="kpi-dispatch-card card-partial" onclick="window.location='<?= base_url('admin/client/modular_dispatch_list?dispatch_type=Partial') ?>'">
        <div class="card-head">
            <span class="card-icon"><i class="fa fa-cubes"></i></span>
            <span class="badge" style="background:#fffbeb; color:#d97706; font-weight:700;">PARTIAL</span>
        </div>
        <div class="card-count"><?= number_format((int)($kpi->partial_count ?? 0)) ?></div>
        <span class="card-label">Partial Dispatch</span>
        <div class="card-subtext">Partial dispatch approved</div>
    </div>

    <div class="kpi-dispatch-card card-month" onclick="window.location='<?= base_url('admin/client/modular_dispatch_list?start_date=' . date('Y-m-01') . '&end_date=' . date('Y-m-t')) ?>'">
        <div class="card-head">
            <span class="card-icon"><i class="fa fa-calendar-check-o"></i></span>
            <span class="badge" style="background:#f5f3ff; color:#7c3aed; font-weight:700;">THIS MONTH</span>
        </div>
        <div class="card-count"><?= number_format((int)($kpi->this_month_count ?? 0)) ?></div>
        <span class="card-label">Approved This Month</span>
        <div class="card-subtext"><?= date('F Y') ?></div>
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

    <div class="tab-content bg-white" style="padding: 16px 20px;">
        <!-- FILTER BAR -->
        <div class="dispatch-filter-box">
            <form method="get" action="<?= base_url('admin/client/modular_dispatch_list') ?>">
                <div class="row">
                    <div class="col-md-3 col-sm-6 mb-sm">
                        <label style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">Search Client</label>
                        <input type="text" name="search" class="form-control" placeholder="Client ID, Name, Phone, City..." value="<?= html_escape($filters['search'] ?? '') ?>">
                    </div>

                    <div class="col-md-2 col-sm-6 mb-sm">
                        <label style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">Dispatch Type</label>
                        <select name="dispatch_type" class="form-control">
                            <option value="">All Types</option>
                            <option value="Full" <?= (($filters['dispatch_type'] ?? '') === 'Full') ? 'selected' : '' ?>>Full</option>
                            <option value="Partial" <?= (($filters['dispatch_type'] ?? '') === 'Partial') ? 'selected' : '' ?>>Partial</option>
                        </select>
                    </div>

                    <div class="col-md-2 col-sm-6 mb-sm">
                        <label style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">Region</label>
                        <select name="region" class="form-control">
                            <option value="">All Regions</option>
                            <?php if (!empty($regions_list)): ?>
                                <?php foreach ($regions_list as $reg): ?>
                                    <option value="<?= html_escape($reg) ?>" <?= (($filters['region'] ?? '') === $reg) ? 'selected' : '' ?>>
                                        <?= html_escape($reg) ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="col-md-2 col-sm-6 mb-sm">
                        <label style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">From Date</label>
                        <input type="date" name="start_date" class="form-control" value="<?= html_escape($filters['start_date'] ?? '') ?>">
                    </div>

                    <div class="col-md-3 col-sm-12 mb-sm">
                        <label style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">To Date</label>
                        <div class="input-group">
                            <input type="date" name="end_date" class="form-control" value="<?= html_escape($filters['end_date'] ?? '') ?>">
                            <span class="input-group-btn">
                                <button type="submit" class="btn btn-primary" title="Filter">
                                    <i class="fa fa-filter"></i> Filter
                                </button>
                                <a href="<?= base_url('admin/client/modular_dispatch_list') ?>" class="btn btn-default" title="Reset Filters">
                                    <i class="fa fa-refresh"></i>
                                </a>
                            </span>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- CLIENT TOOLBAR & SEPARATED CARDS -->
        <?php
        $total_clients_shown = !empty($dispatch_clients) ? count($dispatch_clients) : 0;
        $with_items_count = 0;
        $without_items_count = 0;
        if (!empty($dispatch_clients)) {
            foreach ($dispatch_clients as $dc_cnt) {
                if (!empty($dc_cnt->dispatch_items)) {
                    $with_items_count++;
                } else {
                    $without_items_count++;
                }
            }
        }
        ?>
        <div class="dispatch-list-toolbar">
            <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 6px;">
                <span style="font-size: 12px; font-weight: 700; color: #334155; margin-right: 4px;">
                    <i class="fa fa-filter text-primary"></i> View:
                </span>
                <button type="button" class="btn btn-xs btn-primary dispatch-view-filter active" data-filter="all">
                    All Clients (<?= $total_clients_shown ?>)
                </button>
                <button type="button" class="btn btn-xs btn-default dispatch-view-filter" data-filter="with-items">
                    With Dispatch Items (<?= $with_items_count ?>)
                </button>
                <button type="button" class="btn btn-xs btn-default dispatch-view-filter" data-filter="no-items">
                    No Items Uploaded (<?= $without_items_count ?>)
                </button>
            </div>
            <?php if ($with_items_count > 0): ?>
                <div class="btn-group btn-group-xs">
                    <button type="button" class="btn btn-default" id="btn_expand_all_items">
                        <i class="fa fa-plus-square-o"></i> Expand All Items
                    </button>
                    <button type="button" class="btn btn-default" id="btn_collapse_all_items">
                        <i class="fa fa-minus-square-o"></i> Collapse All Items
                    </button>
                </div>
            <?php endif; ?>
        </div>

        <div id="modular_dispatch_cards_container">
            <?php if (!empty($dispatch_clients)): ?>
                <?php $sno = 1; foreach ($dispatch_clients as $dc): ?>
                    <?php
                    $client_code  = !empty($dc->client_sr_id) ? $dc->client_sr_id : ('#' . $dc->client_id);
                    $contact_no   = !empty($dc->client_phone) ? $dc->client_phone : ($dc->client_mobile ?? '');
                    $sched_date   = '-';
                    if (!empty($dc->scheduled_dispatch_date) && $dc->scheduled_dispatch_date != '00-00-0000' && $dc->scheduled_dispatch_date != '0000-00-00') {
                        $ts = strtotime($dc->scheduled_dispatch_date);
                        if ($ts) {
                            $sched_date = date('d M Y', $ts);
                        }
                    }
                    $req_date_str = !empty($dc->request_date) ? date('d M Y, h:i A', strtotime($dc->request_date)) : '-';
                    $app_date_str = !empty($dc->status_approve_date) ? date('d M Y, h:i A', strtotime($dc->status_approve_date)) : '-';
                    $is_full_paid = ($dc->total_boq_amount > 0 && $dc->balance_amount <= 1.0);
                    $items_list   = !empty($dc->dispatch_items) ? $dc->dispatch_items : [];
                    $items_count  = count($items_list);
                    $has_items_cls = $items_count > 0 ? 'has-items' : 'no-items';

                    // Quick item status counts
                    $items_approved_cnt = 0;
                    $items_pending_cnt  = 0;
                    $items_received_cnt = 0;
                    foreach ($items_list as $it_sum) {
                        $st = !empty($it_sum->status) ? $it_sum->status : 'Pending';
                        if ($st === 'Approved') {
                            $items_approved_cnt++;
                        } elseif ($st !== 'Reject') {
                            $items_pending_cnt++;
                        }
                        if (!empty($it_sum->is_recived) && $it_sum->is_recived == 1) {
                            $items_received_cnt++;
                        }
                    }
                    ?>
                    <div class="dispatch-client-card <?= $has_items_cls ?>" data-has-items="<?= $items_count > 0 ? '1' : '0' ?>">
                        <!-- Card Header: Client Identity + Status + Actions -->
                        <div class="dispatch-card-header">
                            <div class="dispatch-card-title-group">
                                <span class="dispatch-index-pill">#<?= $sno++ ?></span>
                                <div>
                                    <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 6px;">
                                        <a href="<?= base_url('admin/client/details/' . $dc->client_id . '/dispatch') ?>" target="_blank" style="font-weight: 800; color: #1d4ed8; font-size: 14px;">
                                            <?= html_escape($client_code) ?>
                                        </a>
                                        <span style="font-weight: 700; color: #0f172a; font-size: 14px;">
                                            — <?= html_escape($dc->client_name ?: '-') ?>
                                        </span>
                                        <span class="label label-default" style="font-size: 11px;">
                                            <i class="fa fa-map-marker"></i> <?= html_escape($dc->client_region) ?><?= !empty($dc->client_city) ? ' (' . html_escape($dc->client_city) . ')' : '' ?>
                                        </span>
                                        <?php if (!empty($dc->operation_status)): ?>
                                            <span class="label <?= ($dc->operation_status == 'Hold' || $dc->operation_status == 'Cancelled') ? 'label-danger' : 'label-info' ?>" style="font-size: 10px;">
                                                <?= html_escape($dc->operation_status) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                    <?php $full_addr = format_client_full_address($dc, 'client_'); ?>
                                    <?php if (!empty($contact_no) || !empty($full_addr)): ?>
                                        <div style="font-size: 11.5px; color: #475569; margin-top: 3px; display: flex; align-items: center; flex-wrap: wrap; gap: 12px;">
                                            <?php if (!empty($contact_no)): ?>
                                                <span><i class="fa fa-phone"></i> <?= html_escape($contact_no) ?></span>
                                            <?php endif; ?>
                                            <?php if (!empty($full_addr)): ?>
                                                <span><i class="fa fa-home text-primary"></i> <strong>Address:</strong> <?= html_escape($full_addr) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                    <div style="font-size: 11.5px; color: #334155; margin-top: 3px; display: flex; align-items: center; flex-wrap: wrap; gap: 12px;">
                                        <span>
                                            <i class="fa fa-user-secret text-info"></i> <strong>Project Manager:</strong>
                                            <?= !empty($dc->assigned_pm) ? html_escape($dc->assigned_pm) : '<span class="text-muted">-</span>' ?>
                                        </span>
                                        <span>
                                            <i class="fa fa-user text-success"></i> <strong>Supervisor:</strong>
                                            <?= !empty($dc->assigned_supervisor) ? html_escape($dc->assigned_supervisor) : '<span class="text-muted">-</span>' ?>
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <div class="dispatch-card-actions">
                                <?php if (strcasecmp(trim($dc->dispatch_type ?? ''), 'Full') === 0): ?>
                                    <span class="badge-full-dispatch">Full Dispatch</span>
                                <?php elseif (!empty(trim($dc->dispatch_type ?? ''))): ?>
                                    <span class="badge-partial-dispatch"><?= html_escape($dc->dispatch_type) ?> Dispatch</span>
                                <?php endif; ?>

                                <span class="badge-approved-dispatch">
                                    <i class="fa fa-check-circle"></i> Modular: <?= html_escape($dc->modular_dispatch_status) ?>
                                </span>

                                <?php if ($items_count > 0): ?>
                                    <button type="button" class="btn btn-xs btn-primary toggle-items-btn" data-target="#dispatch_items_panel_<?= (int)$dc->client_id ?>">
                                        <i class="fa fa-cubes"></i> <?= $items_count ?> Item<?= $items_count > 1 ? 's' : '' ?> <i class="fa fa-caret-down"></i>
                                    </button>
                                <?php endif; ?>

                                <a href="<?= base_url('admin/client/details/' . $dc->client_id . '/dispatch') ?>" target="_blank" class="btn btn-xs btn-success" title="Open Modular Dispatch Tab">
                                    <i class="fa fa-truck"></i> Open Dispatch
                                </a>
                                <a href="<?= base_url('admin/client/details/' . $dc->client_id) ?>" target="_blank" class="btn btn-xs btn-info" title="View Client Profile">
                                    <i class="fa fa-eye"></i> Profile
                                </a>
                            </div>
                        </div>

                        <!-- Card Middle Summary Strip -->
                        <div class="dispatch-meta-grid">
                            <div class="dispatch-meta-box">
                                <div class="dispatch-meta-label"><i class="fa fa-calendar"></i> Timeline Dispatch Date</div>
                                <div class="dispatch-meta-val">
                                    <strong><?= html_escape($sched_date) ?></strong>
                                </div>
                            </div>

                            <div class="dispatch-meta-box">
                                <div class="dispatch-meta-label"><i class="fa fa-paper-plane-o"></i> Requested By</div>
                                <div class="dispatch-meta-val">
                                    <strong><?= html_escape($dc->requested_by_name ?: 'System') ?></strong>
                                    <div class="text-muted" style="font-size: 11px;"><?= $req_date_str ?></div>
                                </div>
                            </div>

                            <div class="dispatch-meta-box">
                                <div class="dispatch-meta-label"><i class="fa fa-check-square-o"></i> Approved By</div>
                                <div class="dispatch-meta-val">
                                    <strong><?= html_escape($dc->approved_by_name ?: 'Admin') ?></strong>
                                    <div class="text-muted" style="font-size: 11px;"><?= $app_date_str ?></div>
                                </div>
                            </div>

                            <div class="dispatch-meta-box">
                                <div class="dispatch-meta-label"><i class="fa fa-inr"></i> Payment Summary</div>
                                <div class="dispatch-meta-val">
                                    <span>BOQ: <strong>₹<?= number_format($dc->total_boq_amount, 2) ?></strong></span>
                                    &nbsp;|&nbsp;
                                    <span>Paid: <strong>₹<?= number_format($dc->total_paid_amount, 2) ?></strong></span>
                                    <div style="margin-top: 3px;">
                                        <?php if ($is_full_paid): ?>
                                            <span class="label label-success" style="font-size: 10px;">100% Paid</span>
                                        <?php else: ?>
                                            <span class="label label-danger" style="font-size: 10px;">Bal: ₹<?= number_format(max(0, $dc->balance_amount), 2) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Separated Modular Dispatch Item List Panel -->
                        <?php if ($items_count > 0): ?>
                            <div id="dispatch_items_panel_<?= (int)$dc->client_id ?>" class="dispatch-items-panel">
                                <div class="dispatch-items-panel-head">
                                    <div style="font-size: 12px; font-weight: 700; color: #1e293b;">
                                        <i class="fa fa-cubes text-primary"></i> Modular Dispatch Item List (<?= $items_count ?>)
                                    </div>
                                    <div style="display: flex; gap: 6px; flex-wrap: wrap;">
                                        <span class="label label-success" style="font-size: 10px;"><?= $items_approved_cnt ?> Approved</span>
                                        <?php if ($items_pending_cnt > 0): ?>
                                            <span class="label label-warning" style="font-size: 10px;"><?= $items_pending_cnt ?> Pending</span>
                                        <?php endif; ?>
                                        <span class="label label-info" style="font-size: 10px;"><?= $items_received_cnt ?>/<?= $items_count ?> Received</span>
                                    </div>
                                </div>

                                <div class="table-responsive">
                                    <table class="table table-bordered table-condensed" style="background: #ffffff; margin-bottom: 0; font-size: 12px;">
                                        <thead>
                                            <tr style="background: #eff6ff; color: #1e293b;">
                                                <th width="40" class="text-center">#</th>
                                                <th>Lot Type</th>
                                                <th>Photos / Files</th>
                                                <th width="120" class="text-center">Item Status</th>
                                                <th width="130" class="text-center">Received Status</th>
                                                <th width="170">Uploaded By & Date</th>
                                                <th>Queries / Remarks</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php $ino = 1; foreach ($items_list as $item): ?>
                                                <?php
                                                $item_status = !empty($item->status) ? $item->status : 'Pending';
                                                $item_files  = !empty($item->upload_file) ? json_decode($item->upload_file) : [];
                                                ?>
                                                <tr>
                                                    <td class="text-center"><?= $ino++ ?></td>
                                                    <td>
                                                        <strong><?= html_escape(!empty($item->file_name) ? $item->file_name : '-') ?></strong>
                                                        <?php if (!empty($item->modular_type)): ?>
                                                            <span class="label label-<?= ($item->modular_type === 'Full') ? 'success' : 'info' ?>" style="margin-left:5px; font-size:10px;">
                                                                <?= html_escape($item->modular_type) ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td>
                                                        <?php if (!empty($item_files) && is_array($item_files)): ?>
                                                            <?php foreach ($item_files as $f): ?>
                                                                <?php
                                                                $fPath = !empty($f->path) ? base_url($f->path) : '';
                                                                if ($fPath === '') continue;
                                                                $fExt = strtolower(pathinfo((string)$f->path, PATHINFO_EXTENSION));
                                                                $isImg = !empty($f->is_image) || in_array($fExt, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
                                                                $isVid = !empty($f->is_video) || in_array($fExt, ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'], true);
                                                                ?>
                                                                <?php if ($isImg): ?>
                                                                    <img src="<?= html_escape($fPath) ?>" width="48" height="38" class="preview-dispatch-file" data-path="<?= html_escape($fPath) ?>" data-type="image" style="cursor:pointer; object-fit:cover; margin:2px 4px 2px 0; border:1px solid #cbd5e1; border-radius:4px;" title="Click to preview image">
                                                                <?php elseif ($isVid): ?>
                                                                    <a href="javascript:void(0)" class="preview-dispatch-file label label-primary" data-path="<?= html_escape($fPath) ?>" data-type="video" style="margin-right:4px; display:inline-block; background:#7c3aed;">
                                                                        <i class="fa fa-video-camera"></i> Video
                                                                    </a>
                                                                <?php else: ?>
                                                                    <a href="javascript:void(0)" class="preview-dispatch-file label label-info" data-path="<?= html_escape($fPath) ?>" data-type="pdf" style="margin-right:4px; display:inline-block;">
                                                                        <i class="fa fa-file-pdf-o"></i> <?= html_escape($f->fileName ?? 'View File') ?>
                                                                    </a>
                                                                <?php endif; ?>
                                                            <?php endforeach; ?>
                                                        <?php else: ?>
                                                            <span class="text-muted">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="label label-<?= ($item_status == 'Approved') ? 'success' : (($item_status == 'Reject') ? 'danger' : 'warning') ?>">
                                                            <?= html_escape($item_status) ?>
                                                        </span>
                                                        <?php if ($item_status == 'Reject' && !empty($item->remark)): ?>
                                                            <div class="text-danger" style="font-size: 11px; margin-top: 3px;"><?= html_escape($item->remark) ?></div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-center">
                                                        <?php if (!empty($item->is_recived) && $item->is_recived == 1): ?>
                                                            <span class="label label-success">Received</span>
                                                            <?php if (!empty($item->recived_date)): ?>
                                                                <div style="font-size: 10px; color: #64748b; margin-top: 2px;"><?= html_escape(date('d-m-Y', strtotime($item->recived_date))) ?></div>
                                                            <?php endif; ?>
                                                        <?php else: ?>
                                                            <span class="label label-default">Not Received</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td style="font-size: 11px; color: #475569;">
                                                        <div><?= html_escape($item->uploaded_by_name ?: 'User') ?></div>
                                                        <div class="text-muted"><?= !empty($item->created_date) ? html_escape(date('d M Y, h:i A', strtotime($item->created_date))) : '-' ?></div>
                                                    </td>
                                                    <td>
                                                        <?php if (!empty($item->queries)): ?>
                                                            <?php foreach ($item->queries as $q): ?>
                                                                <?php
                                                                $qcode = !empty($q->query_code) ? $q->query_code : ('MOD-QRY-' . str_pad((string)(int)$q->id, 5, '0', STR_PAD_LEFT));
                                                                $q_status = !empty($q->status) ? $q->status : 'Pending';
                                                                ?>
                                                                <div style="background:#fff7ed; border:1px solid #fed7aa; padding:4px 8px; border-radius:4px; margin-bottom:4px; font-size:11px;">
                                                                    <div style="display:flex; flex-wrap:wrap; gap:4px; margin-bottom:2px;">
                                                                        <span class="label" style="background:#0f172a; color:#fff; font-size:10px;"><?= html_escape($qcode) ?></span>
                                                                        <?php if (!empty($q->query_type)): ?>
                                                                            <span class="label label-danger" style="font-size:10px;"><?= html_escape($q->query_type) ?></span>
                                                                        <?php endif; ?>
                                                                        <span class="label label-<?= ($q_status === 'Resolved') ? 'success' : (($q_status === 'Re-Dispatch Received') ? 'primary' : 'warning') ?>" style="font-size:10px;"><?= html_escape($q_status) ?></span>
                                                                    </div>
                                                                    <?php if (!empty($q->box_no) || !empty($q->received_size) || !empty($q->required_size) || !empty($q->reason_of_requirement)): ?>
                                                                        <div style="color:#334155; margin:2px 0;">
                                                                            <?php if (!empty($q->box_no)): ?><span><strong><?= ($q->query_type === 'Validation Error / Additional Requirement') ? 'Box/Area' : 'Box' ?>:</strong> <?= html_escape($q->box_no) ?></span> <?php endif; ?>
                                                                            <?php if (!empty($q->received_size)): ?><span><strong>Recv:</strong> <?= html_escape($q->received_size) ?></span> <?php endif; ?>
                                                                            <?php if (!empty($q->required_size)): ?><span><strong>Req:</strong> <?= html_escape($q->required_size) ?></span> <?php endif; ?>
                                                                            <?php if (!empty($q->reason_of_requirement)): ?><div><strong>Reason:</strong> <?= html_escape($q->reason_of_requirement) ?></div><?php endif; ?>
                                                                        </div>
                                                                    <?php endif; ?>
                                                                    <strong><?= html_escape($q->fullname ?: 'User') ?>:</strong> <?= html_escape($q->remarks) ?>
                                                                    <span class="text-muted">(<?= !empty($q->created_date) ? date('d-m-Y h:i A', strtotime($q->created_date)) : '-' ?>)</span>
                                                                    <?php if (!empty($q->file_name)): ?>
                                                                        <?php
                                                                        $qPath = base_url('uploads/' . $q->file_name);
                                                                        $qExt = strtolower(pathinfo($q->file_name, PATHINFO_EXTENSION));
                                                                        $qIsImg = in_array($qExt, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
                                                                        $qIsVid = in_array($qExt, ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'], true);
                                                                        ?>
                                                                        <a href="javascript:void(0)" class="preview-dispatch-file label <?= $qIsVid ? 'label-info' : 'label-primary' ?>" data-path="<?= html_escape($qPath) ?>" data-type="<?= $qIsImg ? 'image' : ($qIsVid ? 'video' : 'pdf') ?>" style="margin-left:5px;"><?= $qIsVid ? 'Video' : 'Attachment' ?></a>
                                                                    <?php endif; ?>
                                                                </div>
                                                            <?php endforeach; ?>
                                                        <?php else: ?>
                                                            <span class="text-muted">-</span>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="dispatch-empty-strip">
                                <span><i class="fa fa-info-circle"></i> No dispatch items uploaded yet for this client.</span>
                                <a href="<?= base_url('admin/client/details/' . $dc->client_id . '/dispatch') ?>" target="_blank" style="font-weight: 600;">
                                    + Go to Dispatch Tab to Upload Items
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center" style="padding: 40px; color: #64748b; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px;">
                    <i class="fa fa-truck fa-2x" style="opacity: 0.4; margin-bottom: 8px; display: block;"></i>
                    <strong>No Approved Modular Dispatch Clients Found</strong>
                    <div style="font-size: 12px; margin-top: 4px;">
                        Only clients whose Modular Dispatch status is <strong>Approved</strong> appear in this tab.
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Preview Modal for Dispatch Photos / Files -->
<div class="modal fade" id="dispatchItemPreviewModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background: #0f172a; color: #ffffff;">
                <button type="button" class="close" data-dismiss="modal" style="color: #ffffff; opacity: 0.85;"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-eye"></i> Dispatch Item Preview</h4>
            </div>
            <div class="modal-body text-center" id="dispatchItemPreviewBody" style="background: #f8fafc;"></div>
            <div class="modal-footer">
                <a href="#" target="_blank" id="dispatchItemDownloadLink" class="btn btn-primary btn-sm"><i class="fa fa-external-link"></i> Open in New Tab</a>
                <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
$(document).on('click', '.toggle-items-btn', function() {
    var target = $(this).data('target');
    $(target).slideToggle(150);
});

$(document).on('click', '#btn_expand_all_items', function() {
    $('.dispatch-items-panel').slideDown(150);
});

$(document).on('click', '#btn_collapse_all_items', function() {
    $('.dispatch-items-panel').slideUp(150);
});

$(document).on('click', '.dispatch-view-filter', function() {
    var filter = $(this).data('filter');
    $('.dispatch-view-filter').removeClass('btn-primary active').addClass('btn-default');
    $(this).removeClass('btn-default').addClass('btn-primary active');

    $('.dispatch-client-card').each(function() {
        var hasItems = $(this).data('has-items') === 1 || $(this).data('has-items') === '1';
        if (filter === 'all') {
            $(this).show();
        } else if (filter === 'with-items') {
            hasItems ? $(this).show() : $(this).hide();
        } else if (filter === 'no-items') {
            !hasItems ? $(this).show() : $(this).hide();
        }
    });
});

$(document).on('click', '.preview-dispatch-file', function() {
    var filePath = $(this).data('path');
    var fileType = $(this).data('type');
    var $body = $('#dispatchItemPreviewBody').empty();

    $('#dispatchItemDownloadLink').attr('href', filePath);

    if (fileType === 'image') {
        $body.append($('<img>', {
            src: filePath,
            alt: 'Dispatch Item Preview',
            style: 'max-width:100%; max-height:70vh; border-radius:6px; border:1px solid #cbd5e1;'
        }));
    } else if (fileType === 'video' || (typeof filePath === 'string' && /\.(mp4|mov|webm|avi|mkv|m4v|3gp)(\?|$)/i.test(filePath))) {
        $body.append($('<video>', {
            src: filePath,
            controls: true,
            autoplay: true,
            style: 'width:100%; max-height:70vh; background:#000; border-radius:6px;'
        }));
    } else if (typeof filePath === 'string' && filePath.toLowerCase().indexOf('.pdf') !== -1) {
        $body.append($('<iframe>', {
            src: filePath,
            style: 'width:100%; height:550px; border:none;'
        }));
    } else {
        $body.append($('<p>', { text: 'Preview is unavailable for this file type. Use the Open button below.' }));
    }

    $('#dispatchItemPreviewModal').modal('show');
});
</script>
