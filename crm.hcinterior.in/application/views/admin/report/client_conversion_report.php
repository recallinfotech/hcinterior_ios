<?= message_box('success'); ?>
<?= message_box('error'); ?>

<?php
$user_type       = (int)$this->session->userdata('user_type');
$access_ctx      = $access_ctx ?? [];
$filters         = $filters ?? [];
$active_tab      = $filters['tab'] ?? 'user';
if (!in_array($active_tab, ['user', 'team', 'region', 'clients'], true)) {
    $active_tab = 'user';
}
$regions_summary = $regions_summary ?? [];

$kpi           = $kpi ?? [
    'total_clients'    => 0,
    'total_closed_boq' => 0,
    'avg_deal_boq'     => 0,
    'total_advance'    => 0,
    'active_users'     => 0,
    'active_teams'     => 0,
    'top_user_name'    => '-',
    'top_user_count'   => 0,
    'top_team_name'    => '-',
    'top_team_count'   => 0,
];
$teams_list    = $teams_list ?? [];
$users_options = $users_options ?? [];
$regions_list  = $regions_list ?? [];
$users_summary = $users_summary ?? [];
$teams_summary = $teams_summary ?? [];
$client_rows   = $client_rows ?? [];
$pagination    = $pagination ?? [
    'current_page' => 1,
    'per_page'     => 25,
    'total_rows'   => count($client_rows),
    'total_pages'  => 1,
    'offset'       => 0,
    'from_record'  => !empty($client_rows) ? 1 : 0,
    'to_record'    => count($client_rows),
];

$export_params = array_filter([
    'tab'          => $active_tab !== 'user' ? $active_tab : '',
    'search'       => $filters['search'] ?? '',
    'team'         => $filters['team'] ?? '',
    'user_key'     => $filters['user_key'] ?? '',
    'region'       => $filters['region'] ?? '',
    'dept_head_id' => !empty($filters['dept_head_id']) ? (int)$filters['dept_head_id'] : '',
    'rm_id'        => !empty($filters['rm_id']) ? (int)$filters['rm_id'] : '',
    'from_date'    => $filters['from_date'] ?? '',
    'to_date'      => $filters['to_date'] ?? '',
], function ($v) {
    return $v !== '' && $v !== null;
});
$export_qs = !empty($export_params) ? ('?' . http_build_query($export_params)) : '';

$build_conv_url = function (array $overrides = []) use ($filters, $pagination) {
    $params = [
        'tab'          => $filters['tab'] ?? 'user',
        'search'       => $filters['search'] ?? '',
        'team'         => $filters['team'] ?? '',
        'user_key'     => $filters['user_key'] ?? '',
        'region'       => $filters['region'] ?? '',
        'dept_head_id' => !empty($filters['dept_head_id']) ? (int)$filters['dept_head_id'] : '',
        'rm_id'        => !empty($filters['rm_id']) ? (int)$filters['rm_id'] : '',
        'from_date'    => $filters['from_date'] ?? '',
        'to_date'      => $filters['to_date'] ?? '',
        'per_page'     => $pagination['per_page'],
        'page'         => $pagination['current_page'],
    ];
    foreach ($overrides as $k => $v) {
        $params[$k] = $v;
    }
    if (($params['tab'] ?? 'user') === 'user') {
        unset($params['tab']);
    }
    if ((int)($params['per_page'] ?? 25) === 25) {
        unset($params['per_page']);
    }
    if ((int)($params['page'] ?? 1) <= 1) {
        unset($params['page']);
    }
    $params = array_filter($params, function ($v) {
        return $v !== '' && $v !== null;
    });
    return base_url('admin/report/client_conversion') . (!empty($params) ? ('?' . http_build_query($params)) : '');
};
?>

<style>
    .conv-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
        margin-bottom: 16px;
    }
    @media (max-width: 992px) {
        .conv-kpi-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 576px) {
        .conv-kpi-grid {
            grid-template-columns: 1fr;
        }
    }
    .conv-kpi {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 13px 16px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
    }
    .conv-kpi-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 6px;
    }
    .conv-kpi-icon {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
    }
    .conv-kpi-val {
        font-size: 20px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
    }
    .conv-kpi-lbl {
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-top: 4px;
        display: block;
    }
    .conv-kpi-sub {
        font-size: 11px;
        color: #64748b;
        margin-top: 3px;
    }
    .conv-filter-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 14px 16px;
        margin-bottom: 16px;
    }
    .conv-filter-box label {
        font-size: 11px;
        font-weight: 700;
        color: #475569;
        text-transform: uppercase;
        margin-bottom: 4px;
        display: block;
    }
    .conv-subtabs {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-bottom: 14px;
        border-bottom: 2px solid #e2e8f0;
        padding-bottom: 10px;
    }
    .conv-subtab-btn {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        padding: 9px 15px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.18s ease;
    }
    .conv-subtab-btn:hover {
        background: #eff6ff;
        border-color: #93c5fd;
        color: #1d4ed8;
    }
    .conv-subtab-btn.is-active {
        background: #0f172a;
        border-color: #0f172a;
        color: #ffffff;
        box-shadow: 0 4px 10px rgba(15, 23, 42, 0.14);
    }
    .conv-subtab-btn .cnt-pill {
        background: #e2e8f0;
        color: #0f172a;
        border-radius: 999px;
        padding: 1px 8px;
        font-size: 11px;
        font-weight: 700;
    }
    .conv-subtab-btn.is-active .cnt-pill {
        background: rgba(255, 255, 255, 0.2);
        color: #ffffff;
    }
    .conv-pane {
        display: none;
    }
    .conv-pane.is-active {
        display: block;
    }
    .conv-bar-track {
        height: 6px;
        background: #e2e8f0;
        border-radius: 999px;
        overflow: hidden;
        margin-top: 4px;
        min-width: 85px;
    }
    .conv-bar-fill {
        height: 100%;
        background: #2563eb;
        border-radius: 999px;
    }
    .conv-detail-row {
        display: none;
        background: #f8fafc !important;
    }
    .conv-detail-row.is-open {
        display: table-row;
    }
</style>

<div class="row">
    <div class="col-sm-12">
        <div class="nav-tabs-custom">
            <!-- REPORTS SECTION NAVIGATION TABS -->
            <?php
            $can_tab_conv = function_exists('can_access_report_item') ? can_access_report_item('client_conversion') : true;
            $can_tab_trc  = function_exists('can_access_report_item') ? can_access_report_item('team_region_conversion') : true;
            $can_tab_boq  = function_exists('can_access_report_item') ? can_access_report_item('boq_comparison') : ($user_type === 1);
            $is_pure_dept_head = !empty($is_pure_dept_head);
            ?>
            <ul class="nav nav-tabs">
                <?php if ($can_tab_conv): ?>
                    <li class="active">
                        <a href="<?= base_url('admin/report/client_conversion') ?>">
                            <i class="fa fa-exchange"></i> Client Conversion Report
                        </a>
                    </li>
                <?php endif; ?>
                <?php if ($can_tab_trc): ?>
                    <li>
                        <a href="<?= base_url('admin/report/team_region_conversion') ?>">
                            <i class="fa fa-sitemap"></i> Team &amp; Region Conversion
                        </a>
                    </li>
                <?php endif; ?>
                <?php if ($can_tab_boq): ?>
                    <li>
                        <a href="<?= base_url('admin/report/boq_comparison') ?>">
                            <i class="fa fa-line-chart"></i> BOQ Comparison
                        </a>
                    </li>
                <?php endif; ?>
            </ul>

            <div class="tab-content bg-white" style="padding: 18px 20px;">
                <?php if (($access_ctx['scope_mode'] ?? '') === 'scoped'): ?>
                    <div class="alert alert-info" style="margin-bottom:14px; border-left:4px solid #2563eb;">
                        <i class="fa fa-shield"></i>
                        <strong>Scoped View Active:</strong> <?= $access_ctx['scope_label'] ?>
                        <?php if (!empty($access_ctx['rm_needs_region_setup'])): ?>
                            &mdash; <span class="text-danger">No User Region is configured on your profile yet; showing managed team conversions until Admin assigns your Region.</span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
                <!-- HEADER & EXPORTS -->
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
                    <div>
                        <h4 style="margin:0; font-weight:800; color:#0f172a; font-size:16px;">
                            <i class="fa fa-bar-chart text-primary"></i> Client Conversion Report &mdash; User Wise &amp; Team Wise
                        </h4>
                        <div style="font-size:12px; color:#64748b; margin-top:2px;">
                            Track converted client counts, deal values, and performance breakdowns by user and sales team.
                        </div>
                    </div>
                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                        <a href="<?= base_url('admin/report/export_client_conversion_excel' . $export_qs) ?>" id="conv_excel_btn" class="btn btn-sm btn-success" style="font-weight:600;">
                            <i class="fa fa-file-excel-o"></i> Excel Export
                        </a>
                        <a href="<?= base_url('admin/report/export_client_conversion_pdf' . $export_qs) ?>" id="conv_pdf_btn" target="_blank" class="btn btn-sm btn-danger" style="font-weight:600; background-color:#dc2626; border-color:#b91c1c;">
                            <i class="fa fa-file-pdf-o"></i> PDF Export
                        </a>
                    </div>
                </div>

                <!-- TOP KPI CARDS -->
                <div class="conv-kpi-grid">
                    <div class="conv-kpi" style="border-left:4px solid #2563eb;">
                        <div class="conv-kpi-head">
                            <span class="conv-kpi-icon" style="background:#eff6ff; color:#2563eb;"><i class="fa fa-users"></i></span>
                            <span class="badge" style="background:#eff6ff; color:#2563eb;">CONVERTED</span>
                        </div>
                        <div class="conv-kpi-val"><?= number_format((int)$kpi['total_clients']) ?></div>
                        <span class="conv-kpi-lbl">Total Converted Clients</span>
                        <div class="conv-kpi-sub">Avg Deal: &#8377; <?= number_format((float)$kpi['avg_deal_boq'], 0) ?></div>
                    </div>

                    <div class="conv-kpi" style="border-left:4px solid #16a34a;">
                        <div class="conv-kpi-head">
                            <span class="conv-kpi-icon" style="background:#dcfce7; color:#15803d;"><i class="fa fa-inr"></i></span>
                            <span class="badge" style="background:#dcfce7; color:#15803d;">CLOSED BOQ</span>
                        </div>
                        <div class="conv-kpi-val" style="color:#15803d;">&#8377; <?= number_format((float)$kpi['total_closed_boq'], 0) ?></div>
                        <span class="conv-kpi-lbl">Total Closed BOQ Value</span>
                        <div class="conv-kpi-sub">Advance Collected: &#8377; <?= number_format((float)$kpi['total_advance'], 0) ?></div>
                    </div>

                    <div class="conv-kpi" style="border-left:4px solid #d97706;">
                        <div class="conv-kpi-head">
                            <span class="conv-kpi-icon" style="background:#fffbeb; color:#d97706;"><i class="fa fa-user"></i></span>
                            <span class="badge" style="background:#fffbeb; color:#d97706;"><?= (int)$kpi['active_users'] ?> Users</span>
                        </div>
                        <div class="conv-kpi-val" style="font-size:16px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="<?= html_escape($kpi['top_user_name']) ?>">
                            <?= html_escape($kpi['top_user_name']) ?>
                        </div>
                        <span class="conv-kpi-lbl">Top Converting User</span>
                        <div class="conv-kpi-sub"><strong><?= (int)$kpi['top_user_count'] ?></strong> Client<?= ((int)$kpi['top_user_count'] === 1) ? '' : 's' ?> Converted</div>
                    </div>

                    <div class="conv-kpi" style="border-left:4px solid #7c3aed;">
                        <div class="conv-kpi-head">
                            <span class="conv-kpi-icon" style="background:#f5f3ff; color:#7c3aed;"><i class="fa fa-sitemap"></i></span>
                            <span class="badge" style="background:#f5f3ff; color:#7c3aed;"><?= (int)$kpi['active_teams'] ?> Teams</span>
                        </div>
                        <div class="conv-kpi-val" style="font-size:15px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="<?= html_escape($kpi['top_team_name']) ?>">
                            <?= html_escape($kpi['top_team_name']) ?>
                        </div>
                        <span class="conv-kpi-lbl">Top Performing Team</span>
                        <div class="conv-kpi-sub"><strong><?= (int)$kpi['top_team_count'] ?></strong> Client<?= ((int)$kpi['top_team_count'] === 1) ? '' : 's' ?> Converted</div>
                    </div>
                </div>

                <!-- FILTER BAR -->
                <div class="conv-filter-box">
                    <form method="get" action="<?= base_url('admin/report/client_conversion') ?>" id="conv_filter_form">
                        <input type="hidden" name="tab" id="conv_active_tab_input" value="<?= html_escape($active_tab) ?>">
                        <div class="row">
                            <div class="col-md-2 col-sm-6 mb-sm">
                                <label>Converted From</label>
                                <input type="date" name="from_date" class="form-control input-sm" value="<?= html_escape($filters['from_date'] ?? '') ?>">
                            </div>
                            <div class="col-md-2 col-sm-6 mb-sm">
                                <label>Converted To</label>
                                <input type="date" name="to_date" class="form-control input-sm" value="<?= html_escape($filters['to_date'] ?? '') ?>">
                            </div>
                            <div class="col-md-2 col-sm-6 mb-sm">
                                <label>Team / Department</label>
                                <select name="team" class="form-control input-sm">
                                    <?php if (!$is_pure_dept_head || count($teams_list) > 1): ?>
                                        <option value="">All Teams</option>
                                    <?php endif; ?>
                                    <?php foreach ($teams_list as $tOpt): ?>
                                        <option value="<?= html_escape($tOpt) ?>" <?= (($filters['team'] ?? '') === $tOpt || ($is_pure_dept_head && count($teams_list) === 1)) ? 'selected' : '' ?>>
                                            <?= html_escape($tOpt) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2 col-sm-6 mb-sm">
                                <label>Converted By (User)</label>
                                <select name="user_key" class="form-control input-sm">
                                    <option value="">All Users</option>
                                    <?php foreach ($users_options as $uk => $uLabel): ?>
                                        <option value="<?= html_escape($uk) ?>" <?= (($filters['user_key'] ?? '') === $uk) ? 'selected' : '' ?>>
                                            <?= html_escape($uLabel) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2 col-sm-6 mb-sm">
                                <label>Region</label>
                                <select name="region" class="form-control input-sm">
                                    <option value="">All Regions</option>
                                    <?php foreach ($regions_list as $rOpt): ?>
                                        <option value="<?= html_escape($rOpt) ?>" <?= (($filters['region'] ?? '') === $rOpt) ? 'selected' : '' ?>>
                                            <?= html_escape($rOpt) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2 col-sm-6 mb-sm">
                                <label>Search</label>
                                <input type="text" name="search" class="form-control input-sm" placeholder="Name, ID, Mobile..." value="<?= html_escape($filters['search'] ?? '') ?>">
                            </div>
                        </div>
                        <div style="margin-top:10px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                            <div style="font-size:12px; color:#64748b;">
                                Filter Scope: <strong><?= html_escape($filter_desc ?? 'All Converted Clients') ?></strong>
                            </div>
                            <div style="display:flex; gap:6px; align-items:center;">
                                <button type="submit" class="btn btn-sm btn-primary" style="font-weight:600;">
                                    <i class="fa fa-filter"></i> Apply Filters
                                </button>
                                <a href="<?= base_url('admin/report/client_conversion?tab=' . urlencode($active_tab)) ?>" id="conv_reset_btn" class="btn btn-sm btn-default">
                                    <i class="fa fa-refresh"></i> Reset
                                </a>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- INNER REPORT VIEW TABS -->
                <div class="conv-subtabs" role="tablist">
                    <button type="button" class="conv-subtab-btn <?= ($active_tab === 'user') ? 'is-active' : '' ?>" data-tab="user" role="tab">
                        <i class="fa fa-user"></i> User Wise Summary
                        <span class="cnt-pill"><?= count($users_summary) ?></span>
                    </button>
                    <button type="button" class="conv-subtab-btn <?= ($active_tab === 'team') ? 'is-active' : '' ?>" data-tab="team" role="tab">
                        <i class="fa fa-users"></i> Team Wise Summary
                        <span class="cnt-pill"><?= count($teams_summary) ?></span>
                    </button>
                    <?php if (!$is_pure_dept_head): ?>
                        <button type="button" class="conv-subtab-btn <?= ($active_tab === 'region') ? 'is-active' : '' ?>" data-tab="region" role="tab">
                            <i class="fa fa-map-marker"></i> Region Wise Summary
                            <span class="cnt-pill"><?= count($regions_summary) ?></span>
                        </button>
                    <?php endif; ?>
                    <button type="button" class="conv-subtab-btn <?= ($active_tab === 'clients') ? 'is-active' : '' ?>" data-tab="clients" role="tab">
                        <i class="fa fa-list-alt"></i> Converted Client List
                        <span class="cnt-pill"><?= count($client_rows) ?></span>
                    </button>
                </div>

                <!-- TAB 1: USER WISE CONVERSION REPORT -->
                <div class="conv-pane <?= ($active_tab === 'user') ? 'is-active' : '' ?>" id="conv_pane_user">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead style="background:#f8fafc;">
                                <tr>
                                    <th style="width:45px;" class="text-center">#</th>
                                    <th>User Name</th>
                                    <th>Designation</th>
                                    <th>Team / Department</th>
                                    <th>Manager / TL</th>
                                    <th class="text-center">Clients Converted</th>
                                    <th style="width:125px;">Contribution</th>
                                    <th class="text-right">Closed BOQ Value</th>
                                    <th class="text-right">Avg Deal Value</th>
                                    <th class="text-right">Advance Received</th>
                                    <th>Latest Conversion</th>
                                    <th style="width:120px;" class="text-center">Clients</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($users_summary)): ?>
                                    <?php foreach ($users_summary as $uIdx => $ua): ?>
                                        <?php $uRowId = 'u_det_' . $uIdx; ?>
                                        <tr>
                                            <td class="text-center"><strong><?= $uIdx + 1 ?></strong></td>
                                            <td>
                                                <strong style="color:#0f172a;"><?= html_escape($ua->user_name) ?></strong>
                                                <?php if ((int)$ua->user_id > 0): ?>
                                                    <div style="font-size:10.5px; color:#94a3b8;">User ID: #<?= (int)$ua->user_id ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td><span style="font-size:12px; color:#475569;"><?= html_escape($ua->designation) ?></span></td>
                                            <td>
                                                <span class="label label-info" style="font-size:11px;"><?= html_escape($ua->team_name) ?></span>
                                            </td>
                                            <td><span style="font-size:12px; color:#334155;"><?= html_escape($ua->manager_name) ?></span></td>
                                            <td class="text-center">
                                                <span class="badge" style="background:#0f172a; font-size:13px; padding:5px 10px;">
                                                    <?= (int)$ua->clients_converted ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div style="font-size:11.5px; font-weight:700; color:#1e293b;">
                                                    <?= number_format((float)$ua->share_pct, 1) ?>%
                                                </div>
                                                <div class="conv-bar-track">
                                                    <div class="conv-bar-fill" style="width:<?= min(100, max(2, round((float)$ua->share_pct, 1))) ?>%;"></div>
                                                </div>
                                            </td>
                                            <td class="text-right" style="font-weight:700; color:#0f172a;">
                                                &#8377; <?= number_format((float)$ua->total_closed_boq, 2) ?>
                                            </td>
                                            <td class="text-right" style="color:#475569;">
                                                &#8377; <?= number_format((float)$ua->avg_boq, 2) ?>
                                            </td>
                                            <td class="text-right" style="color:#15803d; font-weight:600;">
                                                &#8377; <?= number_format((float)$ua->total_advance, 2) ?>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?= !empty($ua->latest_converted_at) ? date('d-m-Y', strtotime($ua->latest_converted_at)) : '-' ?>
                                                </small>
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-xs btn-primary conv-toggle-detail" data-target="#<?= $uRowId ?>">
                                                    <i class="fa fa-list"></i> View (<?= (int)$ua->clients_converted ?>)
                                                </button>
                                            </td>
                                        </tr>
                                        <tr class="conv-detail-row" id="<?= $uRowId ?>">
                                            <td colspan="12" style="padding:12px 16px;">
                                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                                                    <strong style="font-size:12.5px; color:#0f172a;">
                                                        <i class="fa fa-users text-primary"></i> Clients Converted by <?= html_escape($ua->user_name) ?> (<?= (int)$ua->clients_converted ?>)
                                                    </strong>
                                                    <a href="<?= html_escape($build_conv_url(['tab' => 'clients', 'user_key' => $ua->user_key, 'page' => 1])) ?>" class="btn btn-xs btn-default">
                                                        Open in Client List Tab <i class="fa fa-arrow-right"></i>
                                                    </a>
                                                </div>
                                                <table class="table table-condensed table-bordered" style="background:#ffffff; margin-bottom:0; font-size:12px;">
                                                    <thead>
                                                        <tr style="background:#f1f5f9;">
                                                            <th style="width:45px;">#</th>
                                                            <th>Client ID</th>
                                                            <th>Client Name</th>
                                                            <th>Region</th>
                                                            <th>Team</th>
                                                            <th>Converted Date</th>
                                                            <th class="text-right">Closed BOQ</th>
                                                            <th class="text-right">Advance</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($ua->clients as $cIdx => $uc): ?>
                                                            <tr>
                                                                <td><?= $cIdx + 1 ?></td>
                                                                <td>
                                                                    <a href="<?= base_url('admin/client/details/' . $uc->client_id) ?>" target="_blank" style="font-weight:700;">
                                                                        <?= html_escape($uc->client_sr_id) ?>
                                                                    </a>
                                                                </td>
                                                                <td><?= html_escape($uc->client_name) ?></td>
                                                                <td><?= html_escape($uc->region) ?></td>
                                                                <td><?= html_escape($uc->team_name) ?></td>
                                                                <td><?= !empty($uc->date_added) ? date('d-m-Y h:i A', strtotime($uc->date_added)) : '-' ?></td>
                                                                <td class="text-right">&#8377; <?= number_format($uc->closed_boq, 2) ?></td>
                                                                <td class="text-right">&#8377; <?= number_format($uc->advance, 2) ?></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="12" class="text-center text-muted" style="padding:24px;">No converted client records match the current filters.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                            <?php if (!empty($users_summary)): ?>
                                <tfoot>
                                    <tr style="background:#f8fafc; font-weight:800;">
                                        <td colspan="5" class="text-right">GRAND TOTAL (<?= count($users_summary) ?> Users):</td>
                                        <td class="text-center"><?= number_format((int)$kpi['total_clients']) ?></td>
                                        <td>100.0%</td>
                                        <td class="text-right">&#8377; <?= number_format((float)$kpi['total_closed_boq'], 2) ?></td>
                                        <td class="text-right">&#8377; <?= number_format((float)$kpi['avg_deal_boq'], 2) ?></td>
                                        <td class="text-right" style="color:#15803d;">&#8377; <?= number_format((float)$kpi['total_advance'], 2) ?></td>
                                        <td colspan="2"></td>
                                    </tr>
                                </tfoot>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>

                <!-- TAB 2: TEAM WISE CONVERSION REPORT -->
                <div class="conv-pane <?= ($active_tab === 'team') ? 'is-active' : '' ?>" id="conv_pane_team">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead style="background:#f8fafc;">
                                <tr>
                                    <th style="width:45px;" class="text-center">#</th>
                                    <th>Team / Department</th>
                                    <th>Manager / Lead</th>
                                    <th class="text-center">Converters</th>
                                    <th class="text-center">Clients Converted</th>
                                    <th style="width:130px;">Team Share</th>
                                    <th class="text-right">Closed BOQ Value</th>
                                    <th class="text-right">Avg Deal Value</th>
                                    <th class="text-right">Advance Received</th>
                                    <th>Top Performer</th>
                                    <th style="width:135px;" class="text-center">Breakdown</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($teams_summary)): ?>
                                    <?php foreach ($teams_summary as $tIdx => $ta): ?>
                                        <?php $tRowId = 't_det_' . $tIdx; ?>
                                        <tr>
                                            <td class="text-center"><strong><?= $tIdx + 1 ?></strong></td>
                                            <td><strong style="color:#0f172a;"><?= html_escape($ta->team_name) ?></strong></td>
                                            <td><span style="font-size:12px; color:#334155;"><?= html_escape($ta->manager_name) ?></span></td>
                                            <td class="text-center">
                                                <span class="badge" style="background:#64748b;"><?= (int)$ta->active_members ?></span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge" style="background:#0f172a; font-size:13px; padding:5px 10px;">
                                                    <?= (int)$ta->clients_converted ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div style="font-size:11.5px; font-weight:700; color:#1e293b;">
                                                    <?= number_format((float)$ta->share_pct, 1) ?>%
                                                </div>
                                                <div class="conv-bar-track">
                                                    <div class="conv-bar-fill" style="background:#7c3aed; width:<?= min(100, max(2, round((float)$ta->share_pct, 1))) ?>%;"></div>
                                                </div>
                                            </td>
                                            <td class="text-right" style="font-weight:700; color:#0f172a;">
                                                &#8377; <?= number_format((float)$ta->total_closed_boq, 2) ?>
                                            </td>
                                            <td class="text-right" style="color:#475569;">
                                                &#8377; <?= number_format((float)$ta->avg_boq, 2) ?>
                                            </td>
                                            <td class="text-right" style="color:#15803d; font-weight:600;">
                                                &#8377; <?= number_format((float)$ta->total_advance, 2) ?>
                                            </td>
                                            <td>
                                                <span style="font-weight:600; color:#1e293b;"><?= html_escape($ta->top_user_name) ?></span>
                                                <small class="text-muted">(<?= (int)$ta->top_user_count ?>)</small>
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-xs btn-info conv-toggle-detail" data-target="#<?= $tRowId ?>">
                                                    <i class="fa fa-sitemap"></i> Members (<?= (int)$ta->active_members ?>)
                                                </button>
                                            </td>
                                        </tr>
                                        <tr class="conv-detail-row" id="<?= $tRowId ?>">
                                            <td colspan="11" style="padding:12px 16px;">
                                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                                                    <strong style="font-size:12.5px; color:#0f172a;">
                                                        <i class="fa fa-sitemap text-primary"></i> Member Breakdown &mdash; <?= html_escape($ta->team_name) ?>
                                                    </strong>
                                                    <a href="<?= html_escape($build_conv_url(['tab' => 'clients', 'team' => $ta->team_name, 'page' => 1])) ?>" class="btn btn-xs btn-default">
                                                        View Team Clients (<?= (int)$ta->clients_converted ?>) <i class="fa fa-arrow-right"></i>
                                                    </a>
                                                </div>
                                                <table class="table table-condensed table-bordered" style="background:#ffffff; margin-bottom:0; font-size:12px;">
                                                    <thead>
                                                        <tr style="background:#f1f5f9;">
                                                            <th style="width:45px;">#</th>
                                                            <th>Member Name</th>
                                                            <th class="text-center">Clients Converted</th>
                                                            <th class="text-right">Team Share %</th>
                                                            <th class="text-right">Closed BOQ</th>
                                                            <th class="text-right">Advance</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($ta->members as $mIdx => $tm): ?>
                                                            <?php $mShare = $ta->clients_converted > 0 ? ($tm['count'] / $ta->clients_converted) * 100.0 : 0.0; ?>
                                                            <tr>
                                                                <td><?= $mIdx + 1 ?></td>
                                                                <td><strong><?= html_escape($tm['user_name']) ?></strong></td>
                                                                <td class="text-center"><span class="badge" style="background:#2563eb;"><?= (int)$tm['count'] ?></span></td>
                                                                <td class="text-right"><?= number_format($mShare, 1) ?>%</td>
                                                                <td class="text-right">&#8377; <?= number_format((float)$tm['closed_boq'], 2) ?></td>
                                                                <td class="text-right">&#8377; <?= number_format((float)$tm['advance'], 2) ?></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="11" class="text-center text-muted" style="padding:24px;">No team conversion records match the current filters.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                            <?php if (!empty($teams_summary)): ?>
                                <tfoot>
                                    <tr style="background:#f8fafc; font-weight:800;">
                                        <td colspan="4" class="text-right">GRAND TOTAL (<?= count($teams_summary) ?> Teams):</td>
                                        <td class="text-center"><?= number_format((int)$kpi['total_clients']) ?></td>
                                        <td>100.0%</td>
                                        <td class="text-right">&#8377; <?= number_format((float)$kpi['total_closed_boq'], 2) ?></td>
                                        <td class="text-right">&#8377; <?= number_format((float)$kpi['avg_deal_boq'], 2) ?></td>
                                        <td class="text-right" style="color:#15803d;">&#8377; <?= number_format((float)$kpi['total_advance'], 2) ?></td>
                                        <td colspan="2"></td>
                                    </tr>
                                </tfoot>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>

                <?php if (!$is_pure_dept_head): ?>
                <!-- TAB 2B: REGION WISE CONVERSION REPORT -->
                <div class="conv-pane <?= ($active_tab === 'region') ? 'is-active' : '' ?>" id="conv_pane_region">
                    <div class="table-responsive">
                        <table class="table table-bordered table-hover">
                            <thead style="background:#f8fafc;">
                                <tr>
                                    <th style="width:45px;" class="text-center">#</th>
                                    <th>Region / Area</th>
                                    <th>Regional Manager(s)</th>
                                    <th class="text-center">Teams</th>
                                    <th class="text-center">Converters</th>
                                    <th class="text-center">Clients Converted</th>
                                    <th style="width:130px;">Region Share</th>
                                    <th class="text-right">Closed BOQ Value</th>
                                    <th class="text-right">Avg Deal Value</th>
                                    <th class="text-right">Advance Received</th>
                                    <th style="width:135px;" class="text-center">Breakdown</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($regions_summary)): ?>
                                    <?php foreach ($regions_summary as $rIdx => $ra): ?>
                                        <?php $rRowId = 'r_det_' . $rIdx; ?>
                                        <tr>
                                            <td class="text-center"><strong><?= $rIdx + 1 ?></strong></td>
                                            <td><strong style="color:#0f172a;"><i class="fa fa-map-marker text-primary"></i> <?= html_escape($ra->region_name) ?></strong></td>
                                            <td><span style="font-size:12px; color:#334155;"><?= html_escape($ra->regional_managers) ?></span></td>
                                            <td class="text-center"><span class="badge" style="background:#64748b;"><?= (int)$ra->active_teams ?></span></td>
                                            <td class="text-center"><span class="badge" style="background:#475569;"><?= (int)$ra->active_users ?></span></td>
                                            <td class="text-center">
                                                <span class="badge" style="background:#0f172a; font-size:13px; padding:5px 10px;">
                                                    <?= (int)$ra->clients_converted ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div style="font-size:11.5px; font-weight:700; color:#1e293b;">
                                                    <?= number_format((float)$ra->share_pct, 1) ?>%
                                                </div>
                                                <div class="conv-bar-track">
                                                    <div class="conv-bar-fill" style="background:#0284c7; width:<?= min(100, max(2, round((float)$ra->share_pct, 1))) ?>%;"></div>
                                                </div>
                                            </td>
                                            <td class="text-right" style="font-weight:700; color:#0f172a;">
                                                &#8377; <?= number_format((float)$ra->total_closed_boq, 2) ?>
                                            </td>
                                            <td class="text-right" style="color:#475569;">
                                                &#8377; <?= number_format((float)$ra->avg_boq, 2) ?>
                                            </td>
                                            <td class="text-right" style="color:#15803d; font-weight:600;">
                                                &#8377; <?= number_format((float)$ra->total_advance, 2) ?>
                                            </td>
                                            <td class="text-center">
                                                <button type="button" class="btn btn-xs btn-info conv-toggle-detail" data-target="#<?= $rRowId ?>">
                                                    <i class="fa fa-sitemap"></i> Teams (<?= (int)$ra->active_teams ?>)
                                                </button>
                                            </td>
                                        </tr>
                                        <tr class="conv-detail-row" id="<?= $rRowId ?>">
                                            <td colspan="11" style="padding:12px 16px;">
                                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                                                    <strong style="font-size:12.5px; color:#0f172a;">
                                                        <i class="fa fa-map-marker text-primary"></i> Team Breakdown in <?= html_escape($ra->region_name) ?>
                                                    </strong>
                                                    <?php if ($ra->region_name !== 'Unassigned / Other'): ?>
                                                        <a href="<?= html_escape($build_conv_url(['tab' => 'clients', 'region' => $ra->region_name, 'page' => 1])) ?>" class="btn btn-xs btn-default">
                                                            View Region Clients (<?= (int)$ra->clients_converted ?>) <i class="fa fa-arrow-right"></i>
                                                        </a>
                                                    <?php endif; ?>
                                                </div>
                                                <table class="table table-condensed table-bordered" style="background:#ffffff; margin-bottom:0; font-size:12px;">
                                                    <thead>
                                                        <tr style="background:#f1f5f9;">
                                                            <th style="width:45px;">#</th>
                                                            <th>Team / Department</th>
                                                            <th>Department Head</th>
                                                            <th class="text-center">Clients Converted</th>
                                                            <th class="text-right">Region Share %</th>
                                                            <th class="text-right">Closed BOQ</th>
                                                            <th class="text-right">Advance</th>
                                                        </tr>
                                                    </thead>
                                                    <tbody>
                                                        <?php foreach ($ra->teams as $rtIdx => $rt): ?>
                                                            <?php $rShare = $ra->clients_converted > 0 ? ($rt['count'] / $ra->clients_converted) * 100.0 : 0.0; ?>
                                                            <tr>
                                                                <td><?= $rtIdx + 1 ?></td>
                                                                <td><strong><?= html_escape($rt['team_name']) ?></strong></td>
                                                                <td><?= html_escape($rt['dept_head_name'] ?: '-') ?></td>
                                                                <td class="text-center"><span class="badge" style="background:#0284c7;"><?= (int)$rt['count'] ?></span></td>
                                                                <td class="text-right"><?= number_format($rShare, 1) ?>%</td>
                                                                <td class="text-right">&#8377; <?= number_format((float)$rt['closed_boq'], 2) ?></td>
                                                                <td class="text-right">&#8377; <?= number_format((float)$rt['advance'], 2) ?></td>
                                                            </tr>
                                                        <?php endforeach; ?>
                                                    </tbody>
                                                </table>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="11" class="text-center text-muted" style="padding:24px;">No region conversion records match the current filters.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                            <?php if (!empty($regions_summary)): ?>
                                <tfoot>
                                    <tr style="background:#f8fafc; font-weight:800;">
                                        <td colspan="5" class="text-right">GRAND TOTAL (<?= count($regions_summary) ?> Regions):</td>
                                        <td class="text-center"><?= number_format((int)$kpi['total_clients']) ?></td>
                                        <td>100.0%</td>
                                        <td class="text-right">&#8377; <?= number_format((float)$kpi['total_closed_boq'], 2) ?></td>
                                        <td class="text-right">&#8377; <?= number_format((float)$kpi['avg_deal_boq'], 2) ?></td>
                                        <td class="text-right" style="color:#15803d;">&#8377; <?= number_format((float)$kpi['total_advance'], 2) ?></td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            <?php endif; ?>
                        </table>
                    </div>
                </div>
                <?php endif; ?>

                <!-- TAB 3: PAGINATED CONVERTED CLIENT LIST -->
                <div class="conv-pane <?= ($active_tab === 'clients') ? 'is-active' : '' ?>" id="conv_pane_clients">
                    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px; margin-bottom:10px;">
                        <div style="font-size:12px; color:#64748b;">
                            Showing <strong><?= (int)$pagination['from_record'] ?>&ndash;<?= (int)$pagination['to_record'] ?></strong> of <strong><?= (int)$pagination['total_rows'] ?></strong> converted clients
                        </div>
                        <div style="display:flex; align-items:center; gap:6px;">
                            <select class="form-control input-sm" style="width:auto;" onchange="window.location='<?= html_escape($build_conv_url(['tab' => 'clients', 'page' => 1, 'per_page' => '__PP__'])) ?>'.replace('__PP__', this.value);">
                                <?php foreach ([25, 50, 100, 500] as $pp): ?>
                                    <option value="<?= $pp ?>" <?= ((int)$pagination['per_page'] === $pp) ? 'selected' : '' ?>><?= $pp ?> / page</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped table-hover">
                            <thead style="background:#f8fafc;">
                                <tr>
                                    <th style="width:45px;" class="text-center">#</th>
                                    <th>Client ID</th>
                                    <th>Client Name</th>
                                    <th>Region</th>
                                    <th>Converted Date</th>
                                    <th>Converted By (User)</th>
                                    <th>Team / Department</th>
                                    <th>Manager</th>
                                    <th class="text-right">Closed BOQ Value</th>
                                    <th class="text-right">Advance Received</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($paged_clients)): ?>
                                    <?php foreach ($paged_clients as $cIdx => $cr): ?>
                                        <tr>
                                            <td class="text-center"><?= (int)$pagination['offset'] + $cIdx + 1 ?></td>
                                            <td>
                                                <a href="<?= base_url('admin/client/details/' . $cr->client_id) ?>" target="_blank" style="font-weight:700; color:#1d4ed8;">
                                                    <?= html_escape($cr->client_sr_id) ?>
                                                </a>
                                            </td>
                                            <td>
                                                <strong><?= html_escape($cr->client_name) ?></strong>
                                                <?php if (!empty($cr->mobile)): ?>
                                                    <div style="font-size:11px; color:#64748b;"><?= html_escape($cr->mobile) ?></div>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= html_escape($cr->region) ?></td>
                                            <td><?= !empty($cr->date_added) ? date('d-m-Y h:i A', strtotime($cr->date_added)) : '-' ?></td>
                                            <td>
                                                <span class="label label-primary" style="font-size:11px;"><?= html_escape($cr->user_name) ?></span>
                                            </td>
                                            <td>
                                                <span class="label label-info" style="font-size:11px;"><?= html_escape($cr->team_name) ?></span>
                                            </td>
                                            <td><?= html_escape($cr->manager_name) ?></td>
                                            <td class="text-right" style="font-weight:700;">&#8377; <?= number_format((float)$cr->closed_boq, 2) ?></td>
                                            <td class="text-right" style="color:#15803d; font-weight:600;">&#8377; <?= number_format((float)$cr->advance, 2) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="10" class="text-center text-muted" style="padding:24px;">No converted clients match the current filters.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <?php if ($pagination['total_pages'] > 1): ?>
                        <div style="margin-top:12px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                            <div style="font-size:12px; color:#64748b;">
                                Page <strong><?= (int)$pagination['current_page'] ?></strong> of <strong><?= (int)$pagination['total_pages'] ?></strong>
                            </div>
                            <ul class="pagination pagination-sm" style="margin:0;">
                                <?php $cur_p = (int)$pagination['current_page']; $tot_p = (int)$pagination['total_pages']; ?>
                                <li class="<?= ($cur_p <= 1) ? 'disabled' : '' ?>">
                                    <a href="<?= ($cur_p > 1) ? html_escape($build_conv_url(['tab' => 'clients', 'page' => $cur_p - 1])) : 'javascript:void(0)' ?>">&laquo; Prev</a>
                                </li>
                                <?php for ($p = max(1, $cur_p - 2); $p <= min($tot_p, $cur_p + 2); $p++): ?>
                                    <li class="<?= ($p === $cur_p) ? 'active' : '' ?>">
                                        <a href="<?= html_escape($build_conv_url(['tab' => 'clients', 'page' => $p])) ?>"><?= $p ?></a>
                                    </li>
                                <?php endfor; ?>
                                <li class="<?= ($cur_p >= $tot_p) ? 'disabled' : '' ?>">
                                    <a href="<?= ($cur_p < $tot_p) ? html_escape($build_conv_url(['tab' => 'clients', 'page' => $cur_p + 1])) : 'javascript:void(0)' ?>">Next &raquo;</a>
                                </li>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).on('click', '.conv-subtab-btn', function() {
    var tabKey = $(this).data('tab');
    if (!tabKey) return;

    $('.conv-subtab-btn').removeClass('is-active');
    $(this).addClass('is-active');
    $('.conv-pane').removeClass('is-active');
    $('#conv_pane_' + tabKey).addClass('is-active');
    $('#conv_active_tab_input').val(tabKey);

    try {
        var u = new URL(window.location.href);
        if (tabKey === 'user') {
            u.searchParams.delete('tab');
        } else {
            u.searchParams.set('tab', tabKey);
        }
        window.history.replaceState(null, '', u.toString());

        var exUrl = new URL($('#conv_excel_btn').attr('href'), window.location.origin);
        var pdfUrl = new URL($('#conv_pdf_btn').attr('href'), window.location.origin);
        if (tabKey === 'user') {
            exUrl.searchParams.delete('tab');
            pdfUrl.searchParams.delete('tab');
        } else {
            exUrl.searchParams.set('tab', tabKey);
            pdfUrl.searchParams.set('tab', tabKey);
        }
        $('#conv_excel_btn').attr('href', exUrl.toString());
        $('#conv_pdf_btn').attr('href', pdfUrl.toString());
    } catch (e) {}
});

$(document).on('click', '.conv-toggle-detail', function() {
    var target = $(this).data('target');
    if (!target) return;
    $(target).toggleClass('is-open');
});
</script>
