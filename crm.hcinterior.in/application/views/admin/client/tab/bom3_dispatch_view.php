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

$active = 19;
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

$filters      = $filters ?? [];
$kpi          = $kpi ?? [];
$bom3_clients = $bom3_clients ?? [];

if (!function_exists('bom3_list_status_badge')) {
    function bom3_list_status_badge($status) {
        if ($status === 'Pendency Reported') {
            $status = 'Short Material Request';
        }
        $map = [
            'Pending'                => 'label-warning',
            'Factory Dispatched'     => 'label-primary',
            'Field Dispatched'       => 'label-info',
            'Received'               => 'label-success',
            'Short Material Request' => 'label-danger',
            'Rejected'               => 'label-danger',
        ];
        $cls = isset($map[$status]) ? $map[$status] : 'label-default';
        return '<span class="label ' . $cls . '" style="font-size:11px; padding:4px 9px; display:inline-block;">' . html_escape($status) . '</span>';
    }
}
?>

<style>
    .bom3-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
        margin-bottom: 15px;
    }
    @media (max-width: 992px) {
        .bom3-kpi-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 576px) {
        .bom3-kpi-grid {
            grid-template-columns: 1fr;
        }
    }
    .bom3-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 13px 15px;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
    }
    .bom3-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.08);
    }
    .bom3-kpi-card .card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 6px;
    }
    .bom3-kpi-card .card-icon {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 15px;
    }
    .bom3-kpi-card .card-count {
        font-size: 24px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.1;
    }
    .bom3-kpi-card .card-label {
        font-size: 11px;
        font-weight: 700;
        color: #64748b;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        margin-top: 4px;
        display: block;
    }
    .bom3-kpi-card .card-subtext {
        font-size: 11px;
        color: #94a3b8;
        margin-top: 2px;
    }
    .kpi-clients { border-left: 4px solid #3b82f6; }
    .kpi-clients .card-icon { background: #eff6ff; color: #2563eb; }
    .kpi-factory { border-left: 4px solid #6366f1; }
    .kpi-factory .card-icon { background: #eef2ff; color: #4f46e5; }
    .kpi-field { border-left: 4px solid #10b981; }
    .kpi-field .card-icon { background: #ecfdf5; color: #059669; }
    .kpi-pendency { border-left: 4px solid #f59e0b; }
    .kpi-pendency .card-icon { background: #fffbeb; color: #d97706; }

    .bom3-filter-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 14px 16px;
        margin-bottom: 16px;
    }
    .bom3-client-card {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 10px;
        margin-bottom: 16px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        overflow: hidden;
    }
    .bom3-client-card.has-pendency {
        border-left: 4px solid #f59e0b;
    }
    .bom3-client-card.normal-card {
        border-left: 4px solid #3b82f6;
    }
    .bom3-client-head {
        background: #f1f5f9;
        padding: 11px 16px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }
    .bom3-client-title-group {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
    }
    .bom3-index-pill {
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
    tr.bom3-list-row-warn > td {
        background-color: #fffbeb !important;
    }
    .bom3-list-table {
        margin-bottom: 0;
    }
    .bom3-list-table thead th {
        background: #f8fafc;
        color: #334155;
        font-size: 11px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }
    .bom3-list-table td {
        vertical-align: middle !important;
        font-size: 12.5px;
    }
</style>

<!-- TOP KPI SUMMARY -->
<div class="bom3-kpi-grid">
    <div class="bom3-kpi-card kpi-clients" onclick="window.location='<?= base_url('admin/client/bom3_dispatch_list') ?>'">
        <div class="card-head">
            <span class="card-icon"><i class="fa fa-files-o"></i></span>
            <span class="badge" style="background:#eff6ff; color:#2563eb; font-weight:700;">TOTAL</span>
        </div>
        <div class="card-count"><?= number_format((int)($kpi['total_clients'] ?? 0)) ?></div>
        <span class="card-label">Clients (<?= number_format((int)($kpi['total_files'] ?? 0)) ?> Files)</span>
        <div class="card-subtext">BOM 3 Dispatch uploaded</div>
    </div>

    <div class="bom3-kpi-card kpi-factory" onclick="window.location='<?= base_url('admin/client/bom3_dispatch_list?status=' . urlencode('Factory Dispatched')) ?>'">
        <div class="card-head">
            <span class="card-icon"><i class="fa fa-check-square-o"></i></span>
            <span class="badge" style="background:#eef2ff; color:#4f46e5; font-weight:700;">FACTORY</span>
        </div>
        <div class="card-count"><?= number_format((int)($kpi['factory_dispatched'] ?? 0)) ?></div>
        <span class="card-label">Factory Dispatched</span>
        <div class="card-subtext">Verified by Factory Dispatcher</div>
    </div>

    <div class="bom3-kpi-card kpi-field" onclick="window.location='<?= base_url('admin/client/bom3_dispatch_list?status=' . urlencode('Field Dispatched')) ?>'">
        <div class="card-head">
            <span class="card-icon"><i class="fa fa-truck"></i></span>
            <span class="badge" style="background:#ecfdf5; color:#059669; font-weight:700;">FIELD</span>
        </div>
        <div class="card-count"><?= number_format((int)($kpi['field_dispatched'] ?? 0)) ?></div>
        <span class="card-label">Field Dispatched</span>
        <div class="card-subtext">Checked by Field Dispatch</div>
    </div>

    <div class="bom3-kpi-card kpi-pendency" onclick="window.location='<?= base_url('admin/client/bom3_dispatch_list?pendency_only=1') ?>'">
        <div class="card-head">
            <span class="card-icon"><i class="fa fa-exclamation-triangle"></i></span>
            <span class="badge" style="background:#fffbeb; color:#d97706; font-weight:700;">SHORT MATERIAL</span>
        </div>
        <div class="card-count"><?= number_format((int)($kpi['pendency_files'] ?? 0)) ?></div>
        <span class="card-label">Short Material Requests (<?= number_format((int)($kpi['open_pendency_items'] ?? 0)) ?> Items)</span>
        <div class="card-subtext">Click to filter short material requests</div>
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
        <div class="bom3-filter-box">
            <form method="get" action="<?= base_url('admin/client/bom3_dispatch_list') ?>">
                <div class="row">
                    <div class="col-md-4 col-sm-6 mb-sm">
                        <label style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">Search Client / File</label>
                        <input type="text" name="search" class="form-control" placeholder="Client ID, Name, Region, File Name..." value="<?= html_escape($filters['search'] ?? '') ?>">
                    </div>

                    <div class="col-md-3 col-sm-6 mb-sm">
                        <label style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">Status</label>
                        <select name="status" class="form-control">
                            <option value="">All Status</option>
                            <?php
                            $status_opts = ['Pending', 'Factory Dispatched', 'Field Dispatched', 'Received', 'Short Material Request', 'Rejected'];
                            foreach ($status_opts as $st) { ?>
                                <option value="<?= html_escape($st) ?>" <?= (($filters['status'] ?? '') === $st) ? 'selected' : '' ?>>
                                    <?= html_escape($st) ?>
                                </option>
                            <?php } ?>
                        </select>
                    </div>

                    <div class="col-md-2 col-sm-6 mb-sm">
                        <label style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">Region</label>
                        <select name="region" class="form-control">
                            <option value="">All Regions</option>
                            <?php if (!empty($regions_list)) {
                                foreach ($regions_list as $reg) { ?>
                                    <option value="<?= html_escape($reg) ?>" <?= (($filters['region'] ?? '') === $reg) ? 'selected' : '' ?>>
                                        <?= html_escape($reg) ?>
                                    </option>
                                <?php }
                            } ?>
                        </select>
                    </div>

                    <div class="col-md-3 col-sm-6 mb-sm">
                        <label style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">Short Material Filter</label>
                        <div style="display:flex; gap:6px;">
                            <select name="pendency_only" class="form-control">
                                <option value="">All Records</option>
                                <option value="1" <?= (($filters['pendency_only'] ?? '') === '1') ? 'selected' : '' ?>>Only Short Material Request</option>
                            </select>
                            <button type="submit" class="btn btn-primary" style="font-weight: 600;">
                                <i class="fa fa-filter"></i> Filter
                            </button>
                            <a href="<?= base_url('admin/client/bom3_dispatch_list') ?>" class="btn btn-default" title="Reset Filters">
                                <i class="fa fa-refresh"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- CLIENT-WISE LISTING -->
        <?php if (!empty($bom3_clients)) {
            $sr = 1;
            foreach ($bom3_clients as $client_group) {
                $client_has_open = ((int)$client_group->open_pendency_count > 0);
                ?>
                <div class="bom3-client-card <?= $client_has_open ? 'has-pendency' : 'normal-card' ?>">
                    <div class="bom3-client-head">
                        <div class="bom3-client-title-group">
                            <span class="bom3-index-pill">#<?= $sr++ ?></span>
                            <div>
                                <div style="display:flex; align-items:center; flex-wrap:wrap; gap:8px;">
                                    <a href="<?= base_url('admin/client/details/' . (int)$client_group->client_id . '/bom3_dispatch') ?>"
                                       target="_blank"
                                       title="Open BOM 3 Dispatch Section"
                                       style="font-size:14px; font-weight:700; color:#1d4ed8; text-decoration:none;">
                                        <?= html_escape($client_group->client_sr_id ?: ('#' . $client_group->client_id)) ?>
                                        — <?= html_escape($client_group->client_name) ?>
                                    </a>
                                    <span class="label label-default" style="background:#ffffff; color:#334155; border:1px solid #cbd5e1; font-weight:600;">
                                        <i class="fa fa-map-marker text-primary"></i>
                                        <?= html_escape($client_group->client_region) ?><?= !empty($client_group->client_city) ? ' / ' . html_escape($client_group->client_city) : '' ?>
                                    </span>
                                    <span class="badge" style="background:#334155; font-size:11px;">
                                        <?= count($client_group->files) ?> File<?= count($client_group->files) > 1 ? 's' : '' ?>
                                    </span>
                                </div>
                                <?php if (!empty($client_group->client_full_address)) { ?>
                                    <div style="font-size: 11.5px; color: #475569; margin-top: 3px;">
                                        <i class="fa fa-home text-primary"></i>
                                        <strong>Address:</strong> <?= html_escape($client_group->client_full_address) ?>
                                    </div>
                                <?php } ?>
                                <div style="font-size: 11.5px; color: #334155; margin-top: 3px; display: flex; align-items: center; flex-wrap: wrap; gap: 12px;">
                                    <span>
                                        <i class="fa fa-user-secret text-info"></i> <strong>Project Manager:</strong>
                                        <?= !empty($client_group->assigned_pm) ? html_escape($client_group->assigned_pm) : '<span class="text-muted">-</span>' ?>
                                    </span>
                                    <span>
                                        <i class="fa fa-user text-success"></i> <strong>Supervisor:</strong>
                                        <?= !empty($client_group->assigned_supervisor) ? html_escape($client_group->assigned_supervisor) : '<span class="text-muted">-</span>' ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                        <div>
                            <?php if ($client_has_open) { ?>
                                <span class="label label-warning" style="background:#f59e0b; color:#fff; font-size:11px; padding:4px 9px;">
                                    <i class="fa fa-exclamation-triangle"></i>
                                    Short Material Warning (<?= (int)$client_group->open_pendency_count ?> Short Material Item<?= (int)$client_group->open_pendency_count > 1 ? 's' : '' ?>)
                                </span>
                            <?php } ?>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table table-bordered table-striped bom3-list-table">
                            <thead>
                                <tr>
                                    <th style="width:45px;">#</th>
                                    <th>BOM 3 Dispatch File</th>
                                    <th style="width:120px;">No of Packets</th>
                                    <th>Uploaded By &amp; Date</th>
                                    <th>Status &amp; Timeline</th>
                                    <th style="width:190px;" class="text-center">Short Material Request</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $f_idx = 1;
                                foreach ($client_group->files as $file) {
                                    $pendency_json = htmlspecialchars(json_encode(array_map(function ($it) {
                                        return [
                                            'item_name'        => $it->item_name,
                                            'qty'              => $it->qty,
                                            'remark'           => $it->remark,
                                            'media_files'      => !empty($it->media_files) ? json_decode($it->media_files, true) : [],
                                            'status'           => $it->status,
                                            'reported_by_name' => $it->reported_by_name ?: '-',
                                            'reported_at'      => !empty($it->reported_at) ? date('d-m-Y h:i A', strtotime($it->reported_at)) : '-',
                                            'resolved_by_name' => $it->resolved_by_name ?: '',
                                            'resolved_at'      => !empty($it->resolved_at) ? date('d-m-Y h:i A', strtotime($it->resolved_at)) : '',
                                        ];
                                    }, $file->pendency_items)), ENT_QUOTES, 'UTF-8');
                                    ?>
                                    <tr class="<?= $file->has_open_pendency ? 'bom3-list-row-warn' : '' ?>">
                                        <td><?= $f_idx++ ?></td>
                                        <td>
                                            <strong><?= html_escape($file->file_name) ?></strong>
                                            <?php if (!empty($file->parent_query_id)) { ?>
                                                <div style="margin-top:4px;">
                                                    <span class="label" style="background:#7c3aed; color:#fff; font-size:10.5px; padding:2px 6px; display:inline-block;">
                                                        <i class="fa fa-repeat"></i> Re-Dispatch
                                                    </span>
                                                </div>
                                            <?php } ?>
                                            <?php if (!empty($file->bom_file_name)) { ?>
                                                <div style="margin-top:4px;">
                                                    <span class="label label-info" style="background:#0284c7; color:#fff; font-size:10.5px; padding:2px 6px; display:inline-block;">
                                                        <i class="fa fa-sitemap"></i> BOM 3: <?= html_escape($file->bom_file_name) ?>
                                                    </span>
                                                </div>
                                            <?php } ?>
                                            <?php if ($file->has_open_pendency) { ?>
                                                <div style="margin-top:4px;">
                                                    <span class="label label-warning" style="background:#f59e0b; color:#fff; font-size:10.5px; padding:2px 6px;">
                                                        <i class="fa fa-exclamation-triangle"></i> Short Material Warning (<?= (int)$file->open_pendency_count ?> Short Material Item<?= (int)$file->open_pendency_count > 1 ? 's' : '' ?>)
                                                    </span>
                                                </div>
                                            <?php } ?>
                                        </td>
                                        <td>
                                            <span class="badge" style="background:#334155;"><?= html_escape($file->no_of_box) ?></span>
                                        </td>
                                        <td>
                                            <?= html_escape($file->uploaded_by_name ?: '-') ?><br>
                                            <small class="text-muted"><?= !empty($file->created_at) ? date('d-m-Y h:i A', strtotime($file->created_at)) : '-' ?></small>
                                        </td>
                                        <td>
                                            <?= bom3_list_status_badge($file->status) ?>
                                            <?php if (!empty($file->factory_verified_by_name)) { ?>
                                                <div style="font-size:11px; color:#475569; margin-top:3px;">
                                                    <strong>Factory:</strong> <?= html_escape($file->factory_verified_by_name) ?>
                                                    (<?= !empty($file->factory_verified_at) ? date('d-m-Y h:i A', strtotime($file->factory_verified_at)) : '' ?>)
                                                </div>
                                            <?php } ?>
                                            <?php if ($file->status === 'Rejected' && !empty($file->factory_remark)) { ?>
                                                <div class="text-danger" style="font-size:11px; margin-top:2px;">
                                                    <strong>Reason:</strong> <?= html_escape($file->factory_remark) ?>
                                                </div>
                                            <?php } ?>
                                            <?php if ($file->status === 'Rejected' && !empty($file->factory_reject_media)) {
                                                $rej_media = json_decode($file->factory_reject_media, true);
                                                if (!empty($rej_media) && is_array($rej_media)) { ?>
                                                    <div style="margin-top:3px; display:flex; flex-wrap:wrap; gap:4px;">
                                                        <?php foreach ($rej_media as $idx_rm => $rm) {
                                                            if (empty($rm['path'])) { continue; }
                                                            $rm_url = base_url($rm['path']);
                                                            $rm_ext = strtolower(pathinfo((string)$rm['path'], PATHINFO_EXTENSION));
                                                            $rm_vid = !empty($rm['is_video']) || in_array($rm_ext, ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'], true); ?>
                                                            <a href="<?= html_escape($rm_url) ?>" target="_blank" class="btn btn-xs <?= $rm_vid ? 'btn-warning' : 'btn-info' ?>" style="font-size:10px; padding:1px 5px;">
                                                                <i class="fa <?= $rm_vid ? 'fa-video-camera' : 'fa-image' ?>"></i>
                                                                <?= $rm_vid ? 'Video' : 'Photo' ?> <?= count($rej_media) > 1 ? ($idx_rm + 1) : '' ?>
                                                            </a>
                                                        <?php } ?>
                                                    </div>
                                                <?php }
                                            } ?>
                                            <?php if (!empty($file->field_dispatched_by_name)) { ?>
                                                <div style="font-size:11px; color:#475569; margin-top:2px;">
                                                    <strong>Field:</strong> <?= html_escape($file->field_dispatched_by_name) ?>
                                                    (<?= !empty($file->field_dispatched_at) ? date('d-m-Y h:i A', strtotime($file->field_dispatched_at)) : '' ?>)
                                                </div>
                                            <?php } ?>
                                            <?php if (!empty($file->received_by_name)) { ?>
                                                <div style="font-size:11px; color:#475569; margin-top:2px;">
                                                    <strong>Site:</strong> <?= html_escape($file->received_by_name) ?>
                                                    (<?= !empty($file->received_at) ? date('d-m-Y h:i A', strtotime($file->received_at)) : '' ?>)
                                                </div>
                                            <?php } ?>
                                        </td>
                                        <td class="text-center">
                                            <?php if ($file->total_pendency_count > 0) { ?>
                                                <button type="button"
                                                        class="btn btn-xs <?= ($file->open_pendency_count > 0) ? 'btn-warning' : 'btn-default' ?> btn-view-bom3-pendency"
                                                        style="<?= ($file->open_pendency_count > 0) ? 'background-color:#f59e0b; border-color:#d97706; color:#fff; font-weight:600;' : 'font-weight:600;' ?>"
                                                        data-client="<?= html_escape(($client_group->client_sr_id ? $client_group->client_sr_id . ' — ' : '') . $client_group->client_name) ?>"
                                                        data-file="<?= html_escape($file->file_name . (!empty($file->bom_file_name) ? ' (BOM 3: ' . $file->bom_file_name . ')' : '')) ?>"
                                                        data-items='<?= $pendency_json ?>'>
                                                    <i class="fa <?= ($file->open_pendency_count > 0) ? 'fa-exclamation-triangle' : 'fa-list' ?>"></i>
                                                    Short Material Item List (<?= (int)$file->total_pendency_count ?>)
                                                </button>
                                            <?php } else { ?>
                                                <span class="text-muted" style="font-size:11.5px;">-</span>
                                            <?php } ?>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php }
        } else { ?>
            <div class="alert alert-info text-center" style="margin: 10px 0;">
                <i class="fa fa-info-circle"></i> No BOM 3 Dispatch File records found.
            </div>
        <?php } ?>
    </div>
</div>

<!-- Read-Only Popup Modal for Short Material Item List -->
<div class="modal fade" id="bom3ListPendencyModal" tabindex="-1" role="dialog" aria-labelledby="bom3ListPendencyModalLabel">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content" style="border-radius: 8px; overflow: hidden;">
            <div class="modal-header" style="background: #0f172a; color: #ffffff;">
                <button type="button" class="close" data-dismiss="modal" style="color: #ffffff; opacity: 0.85;">&times;</button>
                <h4 class="modal-title" id="bom3ListPendencyModalLabel" style="font-weight: 700;">
                    <i class="fa fa-exclamation-triangle text-warning"></i> &nbsp;Short Material Item List
                </h4>
            </div>
            <div class="modal-body">
                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 14px; margin-bottom:12px;">
                    <div><strong>Client:</strong> <span id="bom3_modal_client_name"></span></div>
                    <div style="margin-top:3px;"><strong>BOM 3 Dispatch File:</strong> <span id="bom3_modal_file_name"></span></div>
                </div>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped" style="margin-bottom:0;">
                        <thead>
                            <tr style="background:#f8fafc;">
                                <th style="width:45px;">#</th>
                                <th>Short Material Item</th>
                                <th style="width:110px;">Qty</th>
                                <th>Remarks</th>
                                <th>Photos / Videos</th>
                                <th>Reported By &amp; Date</th>
                                <th style="width:110px;">Status</th>
                            </tr>
                        </thead>
                        <tbody id="bom3_modal_pendency_tbody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function () {
    $(document).on('click', '.btn-view-bom3-pendency', function () {
        var clientName = $(this).data('client') || '';
        var fileName   = $(this).data('file') || '';
        var items      = $(this).data('items');
        if (typeof items === 'string') {
            try { items = JSON.parse(items); } catch (e) { items = []; }
        }
        if (!Array.isArray(items)) {
            items = [];
        }

        $('#bom3_modal_client_name').text(clientName);
        $('#bom3_modal_file_name').text(fileName);

        var $tbody = $('#bom3_modal_pendency_tbody');
        $tbody.empty();

        if (!items.length) {
            $tbody.append('<tr><td colspan="7" class="text-center text-muted">No short material items found.</td></tr>');
        } else {
            items.forEach(function (it, idx) {
                var $tr = $('<tr>');
                if (it.status === 'Pending') {
                    $tr.addClass('bom3-list-row-warn');
                }
                $tr.append($('<td>').text(idx + 1));
                $tr.append($('<td>').append($('<strong>').text(it.item_name || '-')));
                $tr.append($('<td>').append($('<span class="label label-default">').text(it.qty || '-')));
                $tr.append($('<td>').text(it.remark || '-'));

                var $mediaTd = $('<td>');
                if (Array.isArray(it.media_files) && it.media_files.length) {
                    var $wrap = $('<div style="display:flex; flex-wrap:wrap; gap:4px;">');
                    it.media_files.forEach(function (mf, mfIdx) {
                        if (!mf || !mf.path) return;
                        var mUrl = '<?= rtrim(base_url(), '/') . '/' ?>' + String(mf.path).replace(/^\/+/, '');
                        var isVid = !!mf.is_video || /\.(mp4|mov|webm|avi|mkv|m4v|3gp)$/i.test(mf.path);
                        $wrap.append(
                            $('<a target="_blank" class="btn btn-xs ' + (isVid ? 'btn-warning' : 'btn-info') + '" style="font-size:10px; padding:2px 6px;">')
                                .attr('href', mUrl)
                                .html('<i class="fa ' + (isVid ? 'fa-video-camera' : 'fa-image') + '"></i> ' + (isVid ? 'Video' : 'Photo') + (it.media_files.length > 1 ? ' ' + (mfIdx + 1) : ''))
                        );
                    });
                    $mediaTd.append($wrap);
                } else {
                    $mediaTd.append($('<span class="text-muted">').text('-'));
                }
                $tr.append($mediaTd);

                var $rep = $('<td>').text(it.reported_by_name || '-');
                $rep.append('<br>').append($('<small class="text-muted">').text(it.reported_at || '-'));
                $tr.append($rep);

                var $st = $('<td>');
                if (it.status === 'Resolved') {
                    $st.append($('<span class="label label-success">').text('Resolved'));
                    if (it.resolved_by_name) {
                        $st.append('<br>').append($('<small class="text-muted">').text('By: ' + it.resolved_by_name));
                    }
                } else {
                    $st.append($('<span class="label label-danger">').text('Pending'));
                }
                $tr.append($st);

                $tbody.append($tr);
            });
        }

        $('#bom3ListPendencyModal').modal('show');
    });
});
</script>
