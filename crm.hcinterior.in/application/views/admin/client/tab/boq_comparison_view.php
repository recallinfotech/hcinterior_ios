<?= message_box('success'); ?>
<?= message_box('error'); ?>

<?php
$user_type = (int)$this->session->userdata('user_type');
$all_tabs_config = get_client_list_tabs_config();
$allowed_tabs = array_values(array_filter($all_tabs_config, function ($t) {
    return !empty($t['permission']);
}));

$total_tabs   = count($allowed_tabs);
$limit        = 8;
$visible_tabs = ($total_tabs > $limit) ? array_slice($allowed_tabs, 0, $limit) : $allowed_tabs;
$more_tabs    = ($total_tabs > $limit) ? array_slice($allowed_tabs, $limit) : [];

$active = 21;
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
    'total_clients'      => 0,
    'increase_count'     => 0,
    'decrease_count'     => 0,
    'same_count'         => 0,
    'total_closed_boq'   => 0,
    'total_current_boq'  => 0,
    'total_increase_amt' => 0,
    'total_decrease_amt' => 0,
    'net_diff'           => 0,
    'net_pct'            => 0,
    'net_ratio'          => 1,
];
$status_counts = $status_counts ?? [
    'with_boq' => 0,
    'increase' => 0,
    'decrease' => 0,
    'same'     => 0,
    'all'      => 0,
];
$pagination = $pagination ?? [
    'current_page' => 1,
    'per_page'     => 20,
    'total_rows'   => !empty($rows) ? count($rows) : 0,
    'total_pages'  => 1,
    'offset'       => 0,
    'from_record'  => !empty($rows) ? 1 : 0,
    'to_record'    => !empty($rows) ? count($rows) : 0,
];

$export_params = array_filter([
    'search'        => $filters['search'] ?? '',
    'change_status' => ($filters['change_status'] ?? 'with_boq') !== 'with_boq' ? $filters['change_status'] : '',
    'region'        => $filters['region'] ?? '',
    'from_date'     => $filters['from_date'] ?? '',
    'to_date'       => $filters['to_date'] ?? '',
    'sort_by'       => ($filters['sort_by'] ?? 'latest') !== 'latest' ? $filters['sort_by'] : '',
], function ($val) {
    return $val !== '' && $val !== null;
});
$export_qs = !empty($export_params) ? '?' . http_build_query($export_params) : '';

$build_boq_url = function (array $overrides = []) use ($filters, $pagination) {
    $params = [
        'search'        => $filters['search'] ?? '',
        'change_status' => $filters['change_status'] ?? 'with_boq',
        'region'        => $filters['region'] ?? '',
        'from_date'     => $filters['from_date'] ?? '',
        'to_date'       => $filters['to_date'] ?? '',
        'sort_by'       => $filters['sort_by'] ?? 'latest',
        'per_page'      => $pagination['per_page'],
        'page'          => $pagination['current_page'],
    ];
    foreach ($overrides as $k => $v) {
        $params[$k] = $v;
    }
    if (($params['change_status'] ?? 'with_boq') === 'with_boq') {
        unset($params['change_status']);
    }
    if (($params['sort_by'] ?? 'latest') === 'latest') {
        unset($params['sort_by']);
    }
    if ((int)($params['per_page'] ?? 20) === 20) {
        unset($params['per_page']);
    }
    if ((int)($params['page'] ?? 1) <= 1) {
        unset($params['page']);
    }
    $params = array_filter($params, function ($v) {
        return $v !== '' && $v !== null;
    });
    return base_url('admin/client/boq_comparison') . (!empty($params) ? '?' . http_build_query($params) : '');
};
?>

<style>
    .boq-cmp-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
        margin-bottom: 16px;
    }
    @media (max-width: 992px) {
        .boq-cmp-kpi-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 576px) {
        .boq-cmp-kpi-grid {
            grid-template-columns: 1fr;
        }
    }
    .boq-cmp-kpi {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 13px 16px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.05);
        transition: all 0.2s ease;
    }
    .boq-cmp-kpi.is-clickable {
        cursor: pointer;
    }
    .boq-cmp-kpi.is-clickable:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(15, 23, 42, 0.08);
    }
    .boq-cmp-kpi-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 6px;
    }
    .boq-cmp-icon {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
    }
    .boq-cmp-val {
        font-size: 20px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.2;
    }
    .boq-cmp-lbl {
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-top: 4px;
        display: block;
    }
    .boq-cmp-sub {
        font-size: 11px;
        color: #64748b;
        margin-top: 3px;
    }
    .boq-cmp-filter-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 14px 16px;
        margin-bottom: 16px;
    }
    .boq-cmp-filter-box label {
        font-size: 11px;
        font-weight: 700;
        color: #475569;
        text-transform: uppercase;
        margin-bottom: 4px;
        display: block;
    }
    .boq-pill-inc {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #f0fdf4;
        color: #15803d;
        border: 1px solid #bbf7d0;
        padding: 3px 9px;
        border-radius: 999px;
        font-weight: 700;
        font-size: 12px;
        white-space: nowrap;
    }
    .boq-pill-dec {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #fef2f2;
        color: #dc2626;
        border: 1px solid #fecaca;
        padding: 3px 9px;
        border-radius: 999px;
        font-weight: 700;
        font-size: 12px;
        white-space: nowrap;
    }
    .boq-pill-same {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #cbd5e1;
        padding: 3px 9px;
        border-radius: 999px;
        font-weight: 600;
        font-size: 12px;
        white-space: nowrap;
    }
</style>

<div class="row">
    <div class="col-sm-12">
        <div class="nav-tabs-custom">
            <ul class="nav nav-tabs">
                <?php foreach ($visible_tabs as $tab): ?>
                    <li class="<?= ($active == $tab['active_id']) ? 'active' : '' ?>">
                        <a href="<?= $tab['url'] ?>"><?= $tab['label'] ?></a>
                    </li>
                <?php endforeach; ?>

                <?php if (!empty($more_tabs)): ?>
                    <li class="dropdown <?= $is_more_active ? 'active' : '' ?>">
                        <a class="dropdown-toggle" data-toggle="dropdown" href="#" aria-expanded="false" style="font-weight: 600;">
                            More <?= $is_more_active ? '(' . html_escape($active_more_label) . ')' : '' ?> <span class="caret"></span>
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

            <div class="tab-content bg-white" style="padding: 18px 20px;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; margin-bottom:14px;">
                    <div>
                        <h4 style="margin:0; font-weight:800; color:#0f172a; font-size:16px;">
                            <i class="fa fa-line-chart text-primary"></i> BOQ Comparison &mdash; Closed vs Current Value
                            <span class="label label-primary" style="margin-left:6px; font-size:10px;">ADMIN ONLY</span>
                        </h4>
                        <div style="font-size:12px; color:#64748b; margin-top:2px;">
                            Compare BOQ amount at lead conversion (Closed BOQ Value) against latest BOQ proposal (Current BOQ Value).
                        </div>
                    </div>
                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                        <a href="<?= base_url('admin/client/export_boq_comparison_excel' . $export_qs) ?>" class="btn btn-sm btn-success" style="font-weight:600;">
                            <i class="fa fa-file-excel-o"></i> Excel Export
                        </a>
                        <a href="<?= base_url('admin/client/export_boq_comparison_pdf' . $export_qs) ?>" target="_blank" class="btn btn-sm btn-danger" style="font-weight:600; background-color:#dc2626; border-color:#b91c1c;">
                            <i class="fa fa-file-pdf-o"></i> PDF Export
                        </a>
                    </div>
                </div>

                <!-- KPI SUMMARY CARDS -->
                <div class="boq-cmp-kpi-grid">
                    <div class="boq-cmp-kpi is-clickable" style="border-left:4px solid #3b82f6;" onclick="window.location='<?= $build_boq_url(['change_status' => 'with_boq', 'page' => 1]) ?>'">
                        <div class="boq-cmp-kpi-head">
                            <span class="boq-cmp-icon" style="background:#eff6ff; color:#2563eb;"><i class="fa fa-users"></i></span>
                            <span class="badge" style="background:#eff6ff; color:#2563eb;"><?= (int)$kpi['total_clients'] ?> Clients</span>
                        </div>
                        <div class="boq-cmp-val">&#8377; <?= number_format($kpi['total_current_boq'], 2) ?></div>
                        <span class="boq-cmp-lbl">Total Current BOQ Value</span>
                        <div class="boq-cmp-sub">Closed BOQ: &#8377; <?= number_format($kpi['total_closed_boq'], 2) ?></div>
                    </div>

                    <div class="boq-cmp-kpi is-clickable" style="border-left:4px solid #16a34a;" onclick="window.location='<?= $build_boq_url(['change_status' => 'increase', 'page' => 1]) ?>'">
                        <div class="boq-cmp-kpi-head">
                            <span class="boq-cmp-icon" style="background:#dcfce7; color:#15803d;"><i class="fa fa-arrow-up"></i></span>
                            <span class="badge" style="background:#dcfce7; color:#15803d;"><?= (int)$status_counts['increase'] ?> Increased</span>
                        </div>
                        <div class="boq-cmp-val" style="color:#15803d;">+ &#8377; <?= number_format($kpi['total_increase_amt'], 2) ?></div>
                        <span class="boq-cmp-lbl" style="color:#15803d;">Total BOQ Increase</span>
                        <div class="boq-cmp-sub">Click to view increased clients</div>
                    </div>

                    <div class="boq-cmp-kpi is-clickable" style="border-left:4px solid #dc2626;" onclick="window.location='<?= $build_boq_url(['change_status' => 'decrease', 'page' => 1]) ?>'">
                        <div class="boq-cmp-kpi-head">
                            <span class="boq-cmp-icon" style="background:#fee2e2; color:#dc2626;"><i class="fa fa-arrow-down"></i></span>
                            <span class="badge" style="background:#fee2e2; color:#dc2626;"><?= (int)$status_counts['decrease'] ?> Decreased</span>
                        </div>
                        <div class="boq-cmp-val" style="color:#dc2626;">- &#8377; <?= number_format($kpi['total_decrease_amt'], 2) ?></div>
                        <span class="boq-cmp-lbl" style="color:#dc2626;">Total BOQ Decrease</span>
                        <div class="boq-cmp-sub">Click to view decreased clients</div>
                    </div>

                    <?php
                    $net_is_inc = ($kpi['net_diff'] > 0.01);
                    $net_is_dec = ($kpi['net_diff'] < -0.01);
                    $net_clr    = $net_is_inc ? '#15803d' : ($net_is_dec ? '#dc2626' : '#334155');
                    $net_bg_ic  = $net_is_inc ? '#dcfce7' : ($net_is_dec ? '#fee2e2' : '#f1f5f9');
                    $net_sign   = $net_is_inc ? '+' : ($net_is_dec ? '-' : '');
                    ?>
                    <div class="boq-cmp-kpi" style="border-left:4px solid <?= $net_clr ?>;">
                        <div class="boq-cmp-kpi-head">
                            <span class="boq-cmp-icon" style="background:<?= $net_bg_ic ?>; color:<?= $net_clr ?>;"><i class="fa fa-balance-scale"></i></span>
                            <span class="badge" style="background:<?= $net_bg_ic ?>; color:<?= $net_clr ?>;">Ratio <?= number_format($kpi['net_ratio'], 2) ?>x</span>
                        </div>
                        <div class="boq-cmp-val" style="color:<?= $net_clr ?>;">
                            <?= ($kpi['net_pct'] > 0 ? '+' : '') . number_format($kpi['net_pct'], 2) ?>%
                        </div>
                        <span class="boq-cmp-lbl">Overall Net BOQ Variance</span>
                        <div class="boq-cmp-sub" style="color:<?= $net_clr ?>; font-weight:700;">
                            <?= $net_sign ?> &#8377; <?= number_format(abs($kpi['net_diff']), 2) ?>
                        </div>
                    </div>
                </div>

                <!-- FILTER BAR -->
                <div class="boq-cmp-filter-box">
                    <form method="get" action="<?= base_url('admin/client/boq_comparison') ?>">
                        <div class="row">
                            <div class="col-md-3 col-sm-6 mb-sm">
                                <label>Search Client</label>
                                <input type="text" name="search" class="form-control input-sm" placeholder="Client ID, Name, Mobile, Region..." value="<?= html_escape($filters['search'] ?? '') ?>">
                            </div>
                            <div class="col-md-2 col-sm-6 mb-sm">
                                <label>Change Status</label>
                                <select name="change_status" class="form-control input-sm">
                                    <option value="with_boq" <?= (($filters['change_status'] ?? 'with_boq') === 'with_boq') ? 'selected' : '' ?>>All With BOQ (<?= (int)$status_counts['with_boq'] ?>)</option>
                                    <option value="increase" <?= (($filters['change_status'] ?? '') === 'increase') ? 'selected' : '' ?>>Increased Only (<?= (int)$status_counts['increase'] ?>)</option>
                                    <option value="decrease" <?= (($filters['change_status'] ?? '') === 'decrease') ? 'selected' : '' ?>>Decreased Only (<?= (int)$status_counts['decrease'] ?>)</option>
                                    <option value="same" <?= (($filters['change_status'] ?? '') === 'same') ? 'selected' : '' ?>>Unchanged (<?= (int)$status_counts['same'] ?>)</option>
                                    <option value="all" <?= (($filters['change_status'] ?? '') === 'all') ? 'selected' : '' ?>>All Clients (<?= (int)$status_counts['all'] ?>)</option>
                                </select>
                            </div>
                            <div class="col-md-2 col-sm-6 mb-sm">
                                <label>Region</label>
                                <select name="region" class="form-control input-sm">
                                    <option value="">All Regions</option>
                                    <?php foreach ($regions_list as $reg): ?>
                                        <option value="<?= html_escape($reg) ?>" <?= (($filters['region'] ?? '') === $reg) ? 'selected' : '' ?>><?= html_escape($reg) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-2 col-sm-6 mb-sm">
                                <label>Converted From</label>
                                <input type="date" name="from_date" class="form-control input-sm" value="<?= html_escape($filters['from_date'] ?? '') ?>">
                            </div>
                            <div class="col-md-2 col-sm-6 mb-sm">
                                <label>Converted To</label>
                                <input type="date" name="to_date" class="form-control input-sm" value="<?= html_escape($filters['to_date'] ?? '') ?>">
                            </div>
                            <div class="col-md-1 col-sm-6 mb-sm">
                                <label>Sort</label>
                                <select name="sort_by" class="form-control input-sm">
                                    <option value="latest" <?= (($filters['sort_by'] ?? 'latest') === 'latest') ? 'selected' : '' ?>>Latest</option>
                                    <option value="pct_desc" <?= (($filters['sort_by'] ?? '') === 'pct_desc') ? 'selected' : '' ?>>% High</option>
                                    <option value="pct_asc" <?= (($filters['sort_by'] ?? '') === 'pct_asc') ? 'selected' : '' ?>>% Low</option>
                                    <option value="diff_desc" <?= (($filters['sort_by'] ?? '') === 'diff_desc') ? 'selected' : '' ?>>Diff +</option>
                                    <option value="diff_asc" <?= (($filters['sort_by'] ?? '') === 'diff_asc') ? 'selected' : '' ?>>Diff -</option>
                                    <option value="current_desc" <?= (($filters['sort_by'] ?? '') === 'current_desc') ? 'selected' : '' ?>>Current High</option>
                                    <option value="closed_desc" <?= (($filters['sort_by'] ?? '') === 'closed_desc') ? 'selected' : '' ?>>Closed High</option>
                                </select>
                            </div>
                        </div>
                        <div style="margin-top:10px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                            <div style="font-size:12px; color:#64748b;">
                                Showing <strong><?= (int)$pagination['from_record'] ?>&ndash;<?= (int)$pagination['to_record'] ?></strong> of <strong><?= (int)$pagination['total_rows'] ?></strong> clients
                            </div>
                            <div style="display:flex; gap:6px; align-items:center;">
                                <select name="per_page" class="form-control input-sm" style="width:auto;" onchange="this.form.submit();">
                                    <?php foreach ([20, 50, 100, 500] as $pp): ?>
                                        <option value="<?= $pp ?>" <?= ((int)$pagination['per_page'] === $pp) ? 'selected' : '' ?>><?= $pp ?> / page</option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-sm btn-primary"><i class="fa fa-filter"></i> Apply</button>
                                <a href="<?= base_url('admin/client/boq_comparison') ?>" class="btn btn-sm btn-default"><i class="fa fa-refresh"></i> Reset</a>
                            </div>
                        </div>
                    </form>
                </div>

                <!-- COMPARISON TABLE -->
                <div class="table-responsive">
                    <table class="table table-bordered table-striped table-hover">
                        <thead>
                            <tr>
                                <th style="width:45px;" class="text-center">#</th>
                                <th style="width:115px;">Client ID</th>
                                <th>Client Name</th>
                                <th class="text-right">Closed BOQ Value</th>
                                <th class="text-right">Current BOQ Value</th>
                                <th class="text-right">Amount Increase / Decrease</th>
                                <th class="text-right">% Increase &amp; Ratio</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($rows)): ?>
                                <?php foreach ($rows as $idx => $r): ?>
                                    <?php
                                    $sr_no     = $pagination['offset'] + $idx + 1;
                                    $pill_cls  = ($r->trend === 'increase') ? 'boq-pill-inc' : (($r->trend === 'decrease') ? 'boq-pill-dec' : 'boq-pill-same');
                                    $arrow_cls = ($r->trend === 'increase') ? 'fa-arrow-up' : (($r->trend === 'decrease') ? 'fa-arrow-down' : 'fa-minus');
                                    $diff_sign = ($r->diff_amount > 0.01) ? '+' : (($r->diff_amount < -0.01) ? '-' : '');
                                    $pct_sign  = ($r->pct_change > 0.01) ? '+' : '';
                                    $ratio_str = ($r->ratio !== null) ? number_format($r->ratio, 2) . 'x' : '-';
                                    ?>
                                    <tr>
                                        <td class="text-center"><?= $sr_no ?></td>
                                        <td>
                                            <a href="<?= base_url('admin/client/details/' . $r->client_id . '/boq') ?>" style="font-weight:700; color:#1d4ed8;">
                                                <?= html_escape($r->client_sr_id) ?>
                                            </a>
                                        </td>
                                        <td>
                                            <a href="<?= base_url('admin/client/details/' . $r->client_id . '/boq') ?>" style="font-weight:700; color:#0f172a;">
                                                <?= html_escape($r->name) ?>
                                            </a>
                                            <div style="font-size:11px; color:#64748b; margin-top:2px;">
                                                <i class="fa fa-map-marker"></i> <?= html_escape($r->client_region) ?>
                                                <?php if (!empty($r->date_added)): ?>
                                                    &bull; Converted: <?= date('d-m-Y', strtotime($r->date_added)) ?>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="text-right" style="font-weight:700; color:#334155;">
                                            &#8377; <?= number_format($r->closed_boq, 2) ?>
                                            <?php if (!empty($r->conv_ref_no)): ?>
                                                <div style="font-size:10.5px; color:#94a3b8; font-weight:500;">
                                                    Ref: <?= html_escape($r->conv_ref_no) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right" style="font-weight:700; color:#0f172a;">
                                            &#8377; <?= number_format($r->current_boq, 2) ?>
                                            <?php if (!empty($r->latest_pid)): ?>
                                                <div style="font-size:10.5px; margin-top:2px;">
                                                    <a href="<?= base_url('admin/proposals/createnewproposal/edit_proposals/' . $r->latest_pid) ?>" target="_blank" style="color:#0284c7; font-weight:600;">
                                                        <i class="fa fa-external-link"></i> Proposal #<?= (int)$r->latest_pid ?><?= !empty($r->latest_version) ? ' (v' . (int)$r->latest_version . ')' : '' ?>
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-right">
                                            <span class="<?= $pill_cls ?>">
                                                <i class="fa <?= $arrow_cls ?>"></i>
                                                <?= $diff_sign ?> &#8377; <?= number_format(abs($r->diff_amount), 2) ?>
                                            </span>
                                        </td>
                                        <td class="text-right">
                                            <span class="<?= $pill_cls ?>">
                                                <i class="fa <?= $arrow_cls ?>"></i>
                                                <?= $pct_sign . number_format($r->pct_change, 2) ?>%
                                                <small style="opacity:0.8; font-weight:600;">(Ratio: <?= $ratio_str ?>)</small>
                                            </span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" class="text-center text-muted" style="padding:24px;">
                                        No client BOQ comparison records found matching the selected filters.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                        <?php if (!empty($rows)): ?>
                            <tfoot>
                                <?php
                                $t_cls  = ($kpi['net_diff'] > 0.01) ? 'boq-pill-inc' : (($kpi['net_diff'] < -0.01) ? 'boq-pill-dec' : 'boq-pill-same');
                                $t_icon = ($kpi['net_diff'] > 0.01) ? 'fa-arrow-up' : (($kpi['net_diff'] < -0.01) ? 'fa-arrow-down' : 'fa-minus');
                                $t_sign = ($kpi['net_diff'] > 0.01) ? '+' : (($kpi['net_diff'] < -0.01) ? '-' : '');
                                ?>
                                <tr style="background:#f8fafc; font-weight:800;">
                                    <td colspan="3" class="text-right">GRAND TOTAL (All <?= (int)$kpi['total_clients'] ?> Filtered Clients):</td>
                                    <td class="text-right">&#8377; <?= number_format($kpi['total_closed_boq'], 2) ?></td>
                                    <td class="text-right">&#8377; <?= number_format($kpi['total_current_boq'], 2) ?></td>
                                    <td class="text-right">
                                        <span class="<?= $t_cls ?>">
                                            <i class="fa <?= $t_icon ?>"></i>
                                            <?= $t_sign ?> &#8377; <?= number_format(abs($kpi['net_diff']), 2) ?>
                                        </span>
                                    </td>
                                    <td class="text-right">
                                        <span class="<?= $t_cls ?>">
                                            <i class="fa <?= $t_icon ?>"></i>
                                            <?= ($kpi['net_pct'] > 0 ? '+' : '') . number_format($kpi['net_pct'], 2) ?>%
                                            <small style="opacity:0.8;">(Ratio: <?= number_format($kpi['net_ratio'], 2) ?>x)</small>
                                        </span>
                                    </td>
                                </tr>
                            </tfoot>
                        <?php endif; ?>
                    </table>
                </div>

                <!-- PAGINATION -->
                <?php if ($pagination['total_pages'] > 1): ?>
                    <div style="margin-top:12px; display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                        <div style="font-size:12px; color:#64748b;">
                            Page <strong><?= (int)$pagination['current_page'] ?></strong> of <strong><?= (int)$pagination['total_pages'] ?></strong>
                        </div>
                        <ul class="pagination pagination-sm" style="margin:0;">
                            <?php $cur_p = (int)$pagination['current_page']; $tot_p = (int)$pagination['total_pages']; ?>
                            <li class="<?= ($cur_p <= 1) ? 'disabled' : '' ?>">
                                <a href="<?= ($cur_p > 1) ? $build_boq_url(['page' => $cur_p - 1]) : 'javascript:void(0)' ?>">&laquo; Prev</a>
                            </li>
                            <?php
                            $start_p = max(1, $cur_p - 2);
                            $end_p   = min($tot_p, $cur_p + 2);
                            for ($p = $start_p; $p <= $end_p; $p++): ?>
                                <li class="<?= ($p === $cur_p) ? 'active' : '' ?>">
                                    <a href="<?= $build_boq_url(['page' => $p]) ?>"><?= $p ?></a>
                                </li>
                            <?php endfor; ?>
                            <li class="<?= ($cur_p >= $tot_p) ? 'disabled' : '' ?>">
                                <a href="<?= ($cur_p < $tot_p) ? $build_boq_url(['page' => $cur_p + 1]) : 'javascript:void(0)' ?>">Next &raquo;</a>
                            </li>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
