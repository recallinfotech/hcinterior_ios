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

$active = 16;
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

$filters = $filters ?? [];
$kpi = $kpi ?? [
    'total_clients'         => 0,
    'total_payments'        => 0,
    'multi_payment_clients' => 0,
    'total_received'        => 0,
    'total_boq'             => 0,
];

$export_params = array_filter([
    'search'         => $filters['search'] ?? '',
    'from_date'      => $filters['from_date'] ?? '',
    'to_date'        => $filters['to_date'] ?? '',
    'payment_mode'   => $filters['payment_mode'] ?? '',
    'region'         => $filters['region'] ?? '',
    'payment_status' => $filters['payment_status'] ?? '',
], function ($val) {
    return $val !== '' && $val !== null;
});
$export_qs = !empty($export_params) ? '?' . http_build_query($export_params) : '';

$pagination = $pagination ?? [
    'current_page'  => 1,
    'per_page'      => 20,
    'total_clients' => !empty($clients) ? count($clients) : 0,
    'total_pages'   => 1,
    'offset'        => 0,
    'from_record'   => !empty($clients) ? 1 : 0,
    'to_record'     => !empty($clients) ? count($clients) : 0,
];
$status_counts = $status_counts ?? [
    'all'     => $pagination['total_clients'],
    'multi'   => 0,
    'full'    => 0,
    'partial' => 0,
];

$build_ps_url = function (array $overrides = []) use ($filters, $pagination) {
    $params = [
        'search'         => $filters['search'] ?? '',
        'from_date'      => $filters['from_date'] ?? '',
        'to_date'        => $filters['to_date'] ?? '',
        'payment_mode'   => $filters['payment_mode'] ?? '',
        'region'         => $filters['region'] ?? '',
        'payment_status' => $filters['payment_status'] ?? '',
        'per_page'       => $pagination['per_page'],
        'page'           => $pagination['current_page'],
    ];
    foreach ($overrides as $k => $v) {
        $params[$k] = $v;
    }
    if ((int) ($params['per_page'] ?? 20) === 20) {
        unset($params['per_page']);
    }
    if ((int) ($params['page'] ?? 1) <= 1) {
        unset($params['page']);
    }
    $params = array_filter($params, function ($v) {
        return $v !== '' && $v !== null;
    });
    return base_url('admin/client/payment_section') . (!empty($params) ? '?' . http_build_query($params) : '');
};
?>

<style>
    .ps-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
        margin-bottom: 16px;
    }
    @media (max-width: 992px) {
        .ps-kpi-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 576px) {
        .ps-kpi-grid {
            grid-template-columns: 1fr;
        }
    }
    .ps-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 13px 16px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
        transition: all 0.2s ease;
    }
    .ps-kpi-card.clickable {
        cursor: pointer;
    }
    .ps-kpi-card.clickable:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
    }
    .ps-kpi-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 6px;
    }
    .ps-kpi-icon {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
    }
    .ps-kpi-value {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.15;
    }
    .ps-kpi-label {
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-top: 4px;
        display: block;
    }
    .ps-kpi-sub {
        font-size: 11px;
        color: #94a3b8;
        margin-top: 2px;
    }
    .ps-card-clients { border-left: 4px solid #10b981; }
    .ps-card-clients .ps-kpi-icon { background: #ecfdf5; color: #059669; }
    .ps-card-txns { border-left: 4px solid #3b82f6; }
    .ps-card-txns .ps-kpi-icon { background: #eff6ff; color: #2563eb; }
    .ps-card-multi { border-left: 4px solid #8b5cf6; }
    .ps-card-multi .ps-kpi-icon { background: #f5f3ff; color: #7c3aed; }
    .ps-card-amount { border-left: 4px solid #059669; }
    .ps-card-amount .ps-kpi-icon { background: #dcfce7; color: #15803d; }

    .ps-panel-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }
    .ps-export-group {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-wrap: wrap;
    }
    .ps-filter-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 14px 16px;
        margin-bottom: 16px;
    }
    .ps-filter-box label {
        font-size: 11px;
        font-weight: 700;
        color: #475569;
        text-transform: uppercase;
        margin-bottom: 4px;
        display: block;
    }
    .ps-quick-dates {
        margin-top: 10px;
        padding-top: 10px;
        border-top: 1px dashed #cbd5e1;
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }
    .ps-toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 14px;
        padding-bottom: 10px;
        border-bottom: 1px solid #e2e8f0;
    }

    .ps-client-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-left: 4px solid #10b981;
        border-radius: 10px;
        margin-bottom: 16px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.05);
        overflow: hidden;
    }
    .ps-client-card.is-multi {
        border-left-color: #6366f1;
    }
    .ps-client-header {
        background: #f1f5f9;
        padding: 11px 16px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }
    .ps-client-title {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }
    .ps-index-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 26px;
        height: 26px;
        padding: 0 8px;
        border-radius: 999px;
        background: #0f172a;
        color: #ffffff;
        font-size: 11px;
        font-weight: 700;
    }
    .ps-header-badges {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 6px;
    }
    .ps-badge-date {
        background: #e0f2fe;
        color: #0369a1;
        border: 1px solid #bae6fd;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
    }
    .ps-badge-multi {
        background: #ede9fe;
        color: #6d28d9;
        border: 1px solid #c4b5fd;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
    }
    .ps-badge-single {
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #cbd5e1;
        padding: 3px 9px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 600;
    }
    .ps-summary-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 10px;
        padding: 12px 16px;
        background: #ffffff;
    }
    @media (max-width: 992px) {
        .ps-summary-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 576px) {
        .ps-summary-grid {
            grid-template-columns: 1fr;
        }
    }
    .ps-summary-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        padding: 8px 12px;
    }
    .ps-summary-label {
        font-size: 10px;
        font-weight: 700;
        text-transform: uppercase;
        color: #64748b;
        letter-spacing: 0.4px;
        margin-bottom: 3px;
    }
    .ps-summary-val {
        font-size: 14px;
        font-weight: 700;
        color: #0f172a;
    }
    .ps-payments-panel {
        background: #f8fafc;
        border-top: 1px dashed #cbd5e1;
        padding: 12px 16px 14px 16px;
    }
    .ps-payments-panel-head {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 8px;
    }
    .ps-mode-badge {
        display: inline-block;
        padding: 2px 8px;
        border-radius: 4px;
        font-size: 11px;
        font-weight: 600;
        background: #e2e8f0;
        color: #1e293b;
    }
</style>

<!-- Tab Navigation Bar -->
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
</div>

<!-- KPI SUMMARY CARDS -->
<div class="ps-kpi-grid">
    <div class="ps-kpi-card ps-card-clients clickable" onclick="window.location='<?= base_url('admin/client/payment_section') ?>'">
        <div class="ps-kpi-head">
            <span class="ps-kpi-icon"><i class="fa fa-users"></i></span>
            <span class="badge" style="background:#ecfdf5; color:#059669; font-weight:700;">PAID CLIENTS</span>
        </div>
        <div class="ps-kpi-value"><?= number_format((int) $kpi['total_clients']) ?></div>
        <span class="ps-kpi-label">Clients With Received Payments</span>
        <div class="ps-kpi-sub">Only clients with payment &gt; ₹0</div>
    </div>

    <div class="ps-kpi-card ps-card-txns">
        <div class="ps-kpi-head">
            <span class="ps-kpi-icon"><i class="fa fa-list-ol"></i></span>
            <span class="badge" style="background:#eff6ff; color:#2563eb; font-weight:700;">ENTRIES</span>
        </div>
        <div class="ps-kpi-value"><?= number_format((int) $kpi['total_payments']) ?></div>
        <span class="ps-kpi-label">Total Payment Records</span>
        <div class="ps-kpi-sub">Sorted by payment date</div>
    </div>

    <div class="ps-kpi-card ps-card-multi clickable" onclick="window.location='<?= $build_ps_url(['payment_status' => 'multi', 'page' => 1]) ?>'">
        <div class="ps-kpi-head">
            <span class="ps-kpi-icon"><i class="fa fa-cubes"></i></span>
            <span class="badge" style="background:#f5f3ff; color:#7c3aed; font-weight:700;">MULTIPLE</span>
        </div>
        <div class="ps-kpi-value"><?= number_format((int) $kpi['multi_payment_clients']) ?></div>
        <span class="ps-kpi-label">Multiple Payment Clients</span>
        <div class="ps-kpi-sub">Clients with 2+ installments</div>
    </div>

    <div class="ps-kpi-card ps-card-amount">
        <div class="ps-kpi-head">
            <span class="ps-kpi-icon"><i class="fa fa-inr"></i></span>
            <span class="badge" style="background:#dcfce7; color:#15803d; font-weight:700;">RECEIVED</span>
        </div>
        <div class="ps-kpi-value" style="color: #15803d;">₹ <?= number_format((float) $kpi['total_received'], 2) ?></div>
        <span class="ps-kpi-label">Total Amount Received</span>
        <div class="ps-kpi-sub">BOQ Total (Listed): ₹ <?= number_format((float) $kpi['total_boq'], 2) ?></div>
    </div>
</div>

<!-- Main Panel -->
<div class="panel panel-custom">
    <div class="panel-heading">
        <div class="ps-panel-header">
            <div class="panel-title">
                <strong><i class="fa fa-credit-card text-success"></i> Payment Section (Received Payments — Date Wise)</strong>
            </div>
            <div class="ps-export-group">
                <a href="<?= base_url('admin/client/export_payment_section_excel') . $export_qs ?>"
                   data-base-url="<?= base_url('admin/client/export_payment_section_excel') ?>"
                   class="btn btn-success btn-sm ps-export-btn"
                   title="Export Filtered Payments to Excel">
                    <i class="fa fa-file-excel-o"></i> Export Excel
                </a>
                <a href="<?= base_url('admin/client/export_payment_section_pdf') . $export_qs ?>"
                   data-base-url="<?= base_url('admin/client/export_payment_section_pdf') ?>"
                   target="_blank"
                   class="btn btn-danger btn-sm ps-export-btn"
                   title="Export Filtered Payments to PDF">
                    <i class="fa fa-file-pdf-o"></i> Export PDF
                </a>
            </div>
        </div>
    </div>

    <div class="panel-body">

        <!-- Search & Filter Bar -->
        <div class="ps-filter-box">
            <form method="get" action="<?= base_url('admin/client/payment_section') ?>" id="psFilterForm">
                <input type="hidden" name="per_page" value="<?= (int) $pagination['per_page'] ?>">
                <div class="row">
                    <div class="col-md-3 col-sm-6 mb-sm">
                        <label>Search Client / Transaction</label>
                        <input type="text" name="search" class="form-control" placeholder="ID, Name, Txn..." value="<?= html_escape($filters['search'] ?? '') ?>">
                    </div>

                    <div class="col-md-2 col-sm-6 mb-sm">
                        <label>From Payment Date</label>
                        <input type="date" name="from_date" class="form-control" value="<?= html_escape($filters['from_date'] ?? '') ?>">
                    </div>

                    <div class="col-md-2 col-sm-6 mb-sm">
                        <label>To Payment Date</label>
                        <input type="date" name="to_date" class="form-control" value="<?= html_escape($filters['to_date'] ?? '') ?>">
                    </div>

                    <div class="col-md-2 col-sm-6 mb-sm">
                        <label>Payment Mode</label>
                        <select name="payment_mode" class="form-control">
                            <option value="">All Modes</option>
                            <?php if (!empty($modes_list)): ?>
                                <?php foreach ($modes_list as $mode): ?>
                                    <option value="<?= html_escape($mode) ?>" <?= (($filters['payment_mode'] ?? '') === $mode) ? 'selected' : '' ?>>
                                        <?= html_escape($mode) ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="col-md-3 col-sm-12 mb-sm">
                        <label>Region &amp; Status</label>
                        <div style="display: flex; gap: 6px;">
                            <select name="region" class="form-control" style="flex: 1;">
                                <option value="">All Regions</option>
                                <?php if (!empty($regions_list)): ?>
                                    <?php foreach ($regions_list as $reg): ?>
                                        <option value="<?= html_escape($reg) ?>" <?= (($filters['region'] ?? '') === $reg) ? 'selected' : '' ?>>
                                            <?= html_escape($reg) ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>

                            <select name="payment_status" class="form-control" style="flex: 1;">
                                <option value="">All Paid</option>
                                <option value="full" <?= (($filters['payment_status'] ?? '') === 'full') ? 'selected' : '' ?>>100% Paid</option>
                                <option value="partial" <?= (($filters['payment_status'] ?? '') === 'partial') ? 'selected' : '' ?>>Partial Paid</option>
                                <option value="multi" <?= (($filters['payment_status'] ?? '') === 'multi') ? 'selected' : '' ?>>Multiple Payments (2+)</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="ps-quick-dates">
                    <span style="font-size: 11px; font-weight: 700; color: #475569; margin-right: 4px;">
                        <i class="fa fa-calendar text-primary"></i> Quick Date:
                    </span>
                    <a href="<?= $build_ps_url(['from_date' => date('Y-m-d'), 'to_date' => date('Y-m-d'), 'page' => 1]) ?>" class="btn btn-xs btn-default">Today</a>
                    <a href="<?= $build_ps_url(['from_date' => date('Y-m-01'), 'to_date' => date('Y-m-t'), 'page' => 1]) ?>" class="btn btn-xs btn-default">This Month</a>
                    <a href="<?= $build_ps_url(['from_date' => date('Y-m-d', strtotime('-30 days')), 'to_date' => date('Y-m-d'), 'page' => 1]) ?>" class="btn btn-xs btn-default">Last 30 Days</a>

                    <div style="margin-left: auto; display: flex; gap: 6px;">
                        <button type="submit" class="btn btn-primary btn-sm">
                            <i class="fa fa-filter"></i> Filter
                        </button>
                        <a href="<?= base_url('admin/client/payment_section') ?>" class="btn btn-default btn-sm">
                            <i class="fa fa-refresh"></i> Reset
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Client Toolbar -->
        <?php
        $active_status_filter = $filters['payment_status'] ?? '';
        $shown_clients_count  = !empty($clients) ? count($clients) : 0;
        ?>
        <div class="ps-toolbar">
            <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 6px;">
                <span style="font-size: 12px; font-weight: 700; color: #334155; margin-right: 4px;">
                    <i class="fa fa-eye text-primary"></i> View:
                </span>
                <a href="<?= $build_ps_url(['payment_status' => '', 'page' => 1]) ?>"
                   class="btn btn-xs <?= ($active_status_filter === '') ? 'btn-primary active' : 'btn-default' ?>">
                    All (<?= (int) $status_counts['all'] ?>)
                </a>
                <a href="<?= $build_ps_url(['payment_status' => 'multi', 'page' => 1]) ?>"
                   class="btn btn-xs <?= ($active_status_filter === 'multi') ? 'btn-primary active' : 'btn-default' ?>">
                    Multiple Payments (<?= (int) $status_counts['multi'] ?>)
                </a>
                <a href="<?= $build_ps_url(['payment_status' => 'full', 'page' => 1]) ?>"
                   class="btn btn-xs <?= ($active_status_filter === 'full') ? 'btn-primary active' : 'btn-default' ?>">
                    100% Paid (<?= (int) $status_counts['full'] ?>)
                </a>
                <a href="<?= $build_ps_url(['payment_status' => 'partial', 'page' => 1]) ?>"
                   class="btn btn-xs <?= ($active_status_filter === 'partial') ? 'btn-primary active' : 'btn-default' ?>">
                    Balance Pending (<?= (int) $status_counts['partial'] ?>)
                </a>
            </div>
            <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 8px;">
                <div style="display: inline-flex; align-items: center; gap: 5px; font-size: 12px; color: #475569;">
                    <span>Per page:</span>
                    <select id="ps_per_page_select" class="form-control input-sm" style="width: auto; height: 26px; padding: 2px 6px; font-size: 12px;">
                        <?php foreach ([10, 20, 50, 100] as $pp_opt): ?>
                            <option value="<?= $pp_opt ?>" data-url="<?= $build_ps_url(['per_page' => $pp_opt, 'page' => 1]) ?>" <?= ((int) $pagination['per_page'] === $pp_opt) ? 'selected' : '' ?>>
                                <?= $pp_opt ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if ($shown_clients_count > 0): ?>
                    <div class="btn-group btn-group-xs">
                        <button type="button" class="btn btn-default" id="ps_expand_all">
                            <i class="fa fa-plus-square-o"></i> Expand All Payments
                        </button>
                        <button type="button" class="btn btn-default" id="ps_collapse_all">
                            <i class="fa fa-minus-square-o"></i> Collapse All Payments
                        </button>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Grouped Client Cards -->
        <div id="payment_section_cards_container">
            <?php if (!empty($clients)): ?>
                <?php $sno = (int) $pagination['offset'] + 1; foreach ($clients as $client): ?>
                    <?php
                    $client_code   = !empty($client->client_sr_id) ? $client->client_sr_id : ('#' . $client->client_id);
                    $txn_count     = count($client->payments);
                    $last_date_str = !empty($client->last_payment_date) ? date('d M Y', strtotime($client->last_payment_date)) : '-';
                    $pct           = (float) $client->payment_percentage;
                    $pct_badge_cls = ($pct >= 100) ? 'success' : (($pct >= 50) ? 'info' : (($pct > 0) ? 'warning' : 'danger'));
                    $card_cls      = $client->is_multi ? 'is-multi' : '';
                    ?>
                    <div class="ps-client-card <?= $card_cls ?>"
                         data-multi="<?= $client->is_multi ? '1' : '0' ?>"
                         data-full="<?= $client->is_full_paid ? '1' : '0' ?>">

                        <!-- Card Header -->
                        <div class="ps-client-header">
                            <div class="ps-client-title">
                                <span class="ps-index-pill">#<?= $sno++ ?></span>
                                <div>
                                    <div style="display: flex; align-items: center; flex-wrap: wrap; gap: 6px;">
                                        <a href="<?= base_url('admin/client/details/' . $client->client_id . '/payment_record') ?>" target="_blank" style="font-weight: 800; color: #1d4ed8; font-size: 14px;">
                                            <?= html_escape($client_code) ?>
                                        </a>
                                        <span style="font-weight: 700; color: #0f172a; font-size: 14px;">
                                            — <?= html_escape($client->name ?: '-') ?>
                                        </span>
                                        <?php if (!empty($client->client_region) && $client->client_region !== '-'): ?>
                                            <span class="label label-default" style="font-size: 11px;">
                                                <i class="fa fa-map-marker"></i> <?= html_escape($client->client_region) ?><?= !empty($client->city) ? ' (' . html_escape($client->city) . ')' : '' ?>
                                            </span>
                                        <?php endif; ?>
                                        <?php if (!empty($client->payment_plan)): ?>
                                            <span class="label label-info" style="font-size: 10px;">
                                                <?= html_escape($client->payment_plan) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="ps-header-badges">
                                <span class="ps-badge-date">
                                    <i class="fa fa-calendar"></i> Last Paid: <?= html_escape($last_date_str) ?>
                                </span>

                                <span class="<?= $client->is_multi ? 'ps-badge-multi' : 'ps-badge-single' ?>">
                                    <i class="fa fa-credit-card"></i> <?= $txn_count ?> Payment<?= $txn_count > 1 ? 's' : '' ?>
                                </span>

                                <span class="label label-<?= $pct_badge_cls ?>" style="font-size: 11px; padding: 4px 8px;">
                                    <?= number_format($pct, 2) ?>% Paid
                                </span>

                                <button type="button" class="btn btn-xs btn-default ps-toggle-btn" data-target="#ps_txns_<?= (int) $client->client_id ?>">
                                    <i class="fa fa-chevron-up"></i> Payments
                                </button>

                                <a href="<?= base_url('admin/client/details/' . $client->client_id . '/payment_record') ?>" target="_blank" class="btn btn-xs btn-primary" title="Open Client Payment Record Tab">
                                    <i class="fa fa-external-link"></i> Open Client
                                </a>
                            </div>
                        </div>

                        <!-- Financial Summary Strip -->
                        <div class="ps-summary-grid">
                            <div class="ps-summary-box">
                                <div class="ps-summary-label"><i class="fa fa-file-text-o"></i> Freeze BOQ Amount</div>
                                <div class="ps-summary-val">₹ <?= number_format((float) $client->freeze_numeric, 2) ?></div>
                            </div>

                            <div class="ps-summary-box">
                                <div class="ps-summary-label"><i class="fa fa-check-circle-o text-success"></i> Total Received</div>
                                <div class="ps-summary-val" style="color: #15803d;">
                                    ₹ <?= number_format((float) $client->total_paid, 2) ?>
                                    <?php if (!empty($has_txn_filter) && abs((float) $client->filtered_paid - (float) $client->total_paid) > 0.01): ?>
                                        <div style="font-size: 11px; font-weight: 600; color: #0369a1;">
                                            Filtered: ₹ <?= number_format((float) $client->filtered_paid, 2) ?> (<?= $txn_count ?>/<?= (int) $client->overall_count ?>)
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="ps-summary-box">
                                <div class="ps-summary-label"><i class="fa fa-hourglass-half"></i> Balance Remaining</div>
                                <div class="ps-summary-val">
                                    <?php if ($client->is_full_paid): ?>
                                        <span class="label label-success" style="font-size: 11px;"><i class="fa fa-check"></i> 100% Settled</span>
                                    <?php else: ?>
                                        <span style="color: #b91c1c;">₹ <?= number_format((float) $client->balance_amount, 2) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="ps-summary-box">
                                <div class="ps-summary-label"><i class="fa fa-percent"></i> Completion Progress</div>
                                <div style="display: flex; align-items: center; gap: 8px; margin-top: 2px;">
                                    <div class="progress" style="flex: 1; height: 8px; margin: 0; background: #e2e8f0; border-radius: 4px; box-shadow: none;">
                                        <div class="progress-bar progress-bar-<?= $pct_badge_cls ?>" style="width: <?= min(100, max(0, $pct)) ?>%;"></div>
                                    </div>
                                    <span style="font-size: 12px; font-weight: 800; color: #0f172a;"><?= number_format($pct, 2) ?>%</span>
                                </div>
                            </div>
                        </div>

                        <!-- Grouped Payments Table Under This Client (Date-Wise DESC) -->
                        <div id="ps_txns_<?= (int) $client->client_id ?>" class="ps-payments-panel">
                            <div class="ps-payments-panel-head">
                                <div style="font-size: 12px; font-weight: 700; color: #1e293b;">
                                    <i class="fa fa-inr text-success"></i> Received Payments History (<?= $txn_count ?>)
                                    <span class="text-muted" style="font-weight: 400; font-size: 11px;">— Ordered by Payment Date (Latest First)</span>
                                </div>
                                <?php if ($txn_count > 1): ?>
                                    <span class="label label-primary" style="font-size: 10px;">
                                        Subtotal Shown: ₹ <?= number_format((float) $client->filtered_paid, 2) ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-bordered table-condensed table-hover" style="background: #ffffff; margin-bottom: 0; font-size: 12px;">
                                    <thead>
                                        <tr style="background: #eff6ff; color: #1e293b;">
                                            <th width="36" class="text-center">#</th>
                                            <th width="120">Payment Date</th>
                                            <th width="130" class="text-right">Paid Amount</th>
                                            <th width="130">Payment Mode</th>
                                            <th>Transaction / Reference Detail</th>
                                            <th width="90" class="text-center">Proof</th>
                                            <th width="80" class="text-center">Status</th>
                                            <th width="120">Recorded By</th>
                                            <th width="105" class="text-center">Receipt</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($client->payments as $p_idx => $p): ?>
                                            <?php
                                            $p_date_fmt = !empty($p->payment_date) ? date('d M Y', strtotime($p->payment_date)) : '-';
                                            $ps_path = '';
                                            $ps_is_img = false;
                                            if (!empty($p->payment_screenshot)) {
                                                $ps_data = json_decode($p->payment_screenshot);
                                                $ps_raw  = (!empty($ps_data) && !empty($ps_data->path)) ? $ps_data->path : $p->payment_screenshot;
                                                if (!empty($ps_raw) && is_string($ps_raw)) {
                                                    $ps_path   = base_url($ps_raw);
                                                    $ps_ext    = strtolower(pathinfo($ps_raw, PATHINFO_EXTENSION));
                                                    $ps_is_img = (!empty($ps_data->is_image) || in_array($ps_ext, ['jpg', 'jpeg', 'png', 'gif', 'webp']));
                                                }
                                            }
                                            ?>
                                            <tr>
                                                <td class="text-center"><?= $p_idx + 1 ?></td>
                                                <td>
                                                    <strong><i class="fa fa-calendar-o text-primary"></i> <?= html_escape($p_date_fmt) ?></strong>
                                                </td>
                                                <td class="text-right">
                                                    <strong style="color: #15803d;">₹ <?= number_format((float) $p->paid_amount, 2) ?></strong>
                                                </td>
                                                <td>
                                                    <span class="ps-mode-badge"><?= html_escape($p->payment_mode) ?></span>
                                                </td>
                                                <td><?= html_escape($p->transaction_detail) ?></td>
                                                <td class="text-center">
                                                    <?php if ($ps_path !== ''): ?>
                                                        <?php if ($ps_is_img): ?>
                                                            <a href="javascript:void(0)" class="ps-preview-proof label label-info" data-path="<?= html_escape($ps_path) ?>" data-type="image" title="Preview Screenshot">
                                                                <i class="fa fa-picture-o"></i> View
                                                            </a>
                                                        <?php else: ?>
                                                            <a href="javascript:void(0)" class="ps-preview-proof label label-info" data-path="<?= html_escape($ps_path) ?>" data-type="file" title="Preview Document">
                                                                <i class="fa fa-file-pdf-o"></i> File
                                                            </a>
                                                        <?php endif; ?>
                                                    <?php else: ?>
                                                        <span class="text-muted">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td class="text-center">
                                                    <span class="label label-success"><?= html_escape($p->status) ?></span>
                                                </td>
                                                <td><?= html_escape($p->recorded_by_name) ?></td>
                                                <td class="text-center">
                                                    <a href="<?= base_url('admin/client/payment_receipt_pdf/' . (int) $p->id) ?>" target="_blank" class="btn btn-xs btn-success" title="Download Payment Receipt PDF">
                                                        <i class="fa fa-file-text-o"></i> Receipt
                                                    </a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="text-center" style="padding: 40px; color: #64748b; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px;">
                    <i class="fa fa-credit-card fa-2x" style="opacity: 0.4; margin-bottom: 8px; display: block;"></i>
                    <strong>No Received Payments Found</strong>
                    <div style="font-size: 12px; margin-top: 4px;">
                        Only clients who have at least one received payment (&gt; ₹0) matching your current filter appear here.
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Pagination Bar -->
        <?php if ($pagination['total_clients'] > 0): ?>
            <?php
            $cur_p   = (int) $pagination['current_page'];
            $tot_p   = (int) $pagination['total_pages'];
            $win_st  = max(1, $cur_p - 2);
            $win_end = min($tot_p, $cur_p + 2);
            ?>
            <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-top: 14px; padding-top: 12px; border-top: 1px solid #e2e8f0;">
                <div style="font-size: 12px; color: #475569; font-weight: 600;">
                    Showing <strong><?= (int) $pagination['from_record'] ?></strong> to <strong><?= (int) $pagination['to_record'] ?></strong>
                    of <strong><?= number_format((int) $pagination['total_clients']) ?></strong> clients
                    (Page <strong><?= $cur_p ?></strong> of <strong><?= $tot_p ?></strong>)
                </div>

                <?php if ($tot_p > 1): ?>
                    <ul class="pagination pagination-sm" style="margin: 0;">
                        <li class="<?= ($cur_p <= 1) ? 'disabled' : '' ?>">
                            <a href="<?= ($cur_p > 1) ? $build_ps_url(['page' => 1]) : 'javascript:void(0)' ?>" title="First">&laquo;</a>
                        </li>
                        <li class="<?= ($cur_p <= 1) ? 'disabled' : '' ?>">
                            <a href="<?= ($cur_p > 1) ? $build_ps_url(['page' => $cur_p - 1]) : 'javascript:void(0)' ?>" title="Previous">&lsaquo; Prev</a>
                        </li>

                        <?php if ($win_st > 1): ?>
                            <li><a href="<?= $build_ps_url(['page' => 1]) ?>">1</a></li>
                            <?php if ($win_st > 2): ?>
                                <li class="disabled"><span>&hellip;</span></li>
                            <?php endif; ?>
                        <?php endif; ?>

                        <?php for ($p_num = $win_st; $p_num <= $win_end; $p_num++): ?>
                            <li class="<?= ($p_num === $cur_p) ? 'active' : '' ?>">
                                <a href="<?= $build_ps_url(['page' => $p_num]) ?>"><?= $p_num ?></a>
                            </li>
                        <?php endfor; ?>

                        <?php if ($win_end < $tot_p): ?>
                            <?php if ($win_end < $tot_p - 1): ?>
                                <li class="disabled"><span>&hellip;</span></li>
                            <?php endif; ?>
                            <li><a href="<?= $build_ps_url(['page' => $tot_p]) ?>"><?= $tot_p ?></a></li>
                        <?php endif; ?>

                        <li class="<?= ($cur_p >= $tot_p) ? 'disabled' : '' ?>">
                            <a href="<?= ($cur_p < $tot_p) ? $build_ps_url(['page' => $cur_p + 1]) : 'javascript:void(0)' ?>" title="Next">Next &rsaquo;</a>
                        </li>
                        <li class="<?= ($cur_p >= $tot_p) ? 'disabled' : '' ?>">
                            <a href="<?= ($cur_p < $tot_p) ? $build_ps_url(['page' => $tot_p]) : 'javascript:void(0)' ?>" title="Last">&raquo;</a>
                        </li>
                    </ul>
                <?php endif; ?>
            </div>
        <?php endif; ?>

    </div>
</div>

<!-- Payment Proof / Screenshot Preview Modal -->
<div class="modal fade" id="paymentProofModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background: #0f172a; color: #ffffff;">
                <button type="button" class="close" data-dismiss="modal" style="color: #ffffff; opacity: 0.85;"><span>&times;</span></button>
                <h4 class="modal-title"><i class="fa fa-eye"></i> Payment Proof Preview</h4>
            </div>
            <div class="modal-body text-center" id="paymentProofModalBody" style="background: #f8fafc;"></div>
            <div class="modal-footer">
                <a href="#" target="_blank" rel="noopener noreferrer" id="paymentProofOpenLink" class="btn btn-primary btn-sm">
                    <i class="fa fa-external-link"></i> Open in New Tab
                </a>
                <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
$(document).on('click', '.ps-toggle-btn', function() {
    var $btn = $(this);
    var target = $btn.data('target');
    var $panel = $(target);
    $panel.slideToggle(150, function() {
        var isVisible = $panel.is(':visible');
        $btn.find('i').toggleClass('fa-chevron-up', isVisible).toggleClass('fa-chevron-down', !isVisible);
    });
});

$(document).on('click', '#ps_expand_all', function() {
    $('.ps-payments-panel').slideDown(150);
    $('.ps-toggle-btn i').removeClass('fa-chevron-down').addClass('fa-chevron-up');
});

$(document).on('click', '#ps_collapse_all', function() {
    $('.ps-payments-panel').slideUp(150);
    $('.ps-toggle-btn i').removeClass('fa-chevron-up').addClass('fa-chevron-down');
});

function getPsFilterQueryString() {
    var params = [];
    var fields = ['search', 'from_date', 'to_date', 'payment_mode', 'region', 'payment_status'];
    fields.forEach(function(name) {
        var $el = $('#psFilterForm [name="' + name + '"]');
        if ($el.length) {
            var val = $.trim($el.val() || '');
            if (val !== '') {
                params.push(encodeURIComponent(name) + '=' + encodeURIComponent(val));
            }
        }
    });
    return params.length ? '?' + params.join('&') : '';
}

function syncPsExportLinks() {
    var qs = getPsFilterQueryString();
    $('.ps-export-btn').each(function() {
        $(this).attr('href', $(this).data('base-url') + qs);
    });
}

$(document).on('input change', '#psFilterForm input, #psFilterForm select', syncPsExportLinks);

$(document).on('click', '.ps-export-btn', function(e) {
    syncPsExportLinks();
    var targetUrl = $(this).attr('href');
    if ($(this).attr('target') === '_blank') {
        e.preventDefault();
        window.open(targetUrl, '_blank', 'noopener');
    }
});

$(document).on('change', '#ps_per_page_select', function() {
    var targetUrl = $(this).find('option:selected').data('url');
    if (targetUrl) {
        window.location.href = targetUrl;
    }
});

$(document).on('click', '.ps-preview-proof', function() {
    var filePath = String($(this).data('path') || '');
    var fileType = $(this).data('type');
    var $body = $('#paymentProofModalBody').empty();

    $('#paymentProofOpenLink').attr('href', filePath);

    if (fileType === 'image') {
        $body.append($('<img>', {
            src: filePath,
            alt: 'Payment Screenshot',
            style: 'max-width:100%; max-height:72vh; border-radius:6px; border:1px solid #cbd5e1;'
        }));
    } else if (filePath.toLowerCase().split('?')[0].endsWith('.pdf')) {
        $body.append($('<iframe>', {
            src: filePath,
            style: 'width:100%; height:70vh; border:none;'
        }));
    } else {
        $body.append($('<p>', { text: 'Preview is unavailable for this file type. Click "Open in New Tab" below.' }));
    }

    $('#paymentProofModal').modal('show');
});

$('#paymentProofModal').on('hidden.bs.modal', function() {
    $('#paymentProofModalBody').empty();
});
</script>
