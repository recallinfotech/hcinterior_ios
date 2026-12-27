<?= message_box('success'); ?>
<?= message_box('error'); ?>

<?php
$user_id   = $this->session->userdata('user_id');
$user_type = $this->session->userdata('user_type');

$all_tabs_config = get_client_list_tabs_config();
$allowed_tabs = array_values(array_filter($all_tabs_config, function ($t) {
    return !empty($t['permission']);
}));

$total_tabs   = count($allowed_tabs);
$limit        = 8;
$visible_tabs = ($total_tabs > $limit) ? array_slice($allowed_tabs, 0, $limit) : $allowed_tabs;
$more_tabs    = ($total_tabs > $limit) ? array_slice($allowed_tabs, $limit) : [];

$active = 20;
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

$filters       = $filters ?? [];
$active_module = $active_module ?? ($filters['module'] ?? 'modular');
$modules_data  = $modules_data ?? [];
if (!in_array($active_module, ['modular', 'bom3'], true)) {
    $active_module = 'modular';
}

$query_type_options = [
    'Size Issue — Cut list Error',
    'Validation Error / Additional Requirement',
    'Material missing / damaged',
    'Scratch Issue',
];

if (!function_exists('scr_render_media_json')) {
    /**
     * Render JSON array of media attachments (images, videos, PDFs) as preview triggers.
     */
    function scr_render_media_json($json_str, $thumb_width = 40, $thumb_height = 32)
    {
        $items = !empty($json_str) ? json_decode($json_str) : [];
        if (empty($items) || !is_array($items)) {
            return '';
        }
        $html = '<div style="display:inline-flex; align-items:center; flex-wrap:wrap; gap:6px;">';
        foreach ($items as $item) {
            $rawPath = is_object($item) ? ($item->path ?? '') : ($item['path'] ?? '');
            if ($rawPath === '') {
                continue;
            }
            $fileUrl  = base_url($rawPath);
            $ext      = strtolower(pathinfo((string)$rawPath, PATHINFO_EXTENSION));
            $flagImg  = is_object($item) ? !empty($item->is_image) : !empty($item['is_image']);
            $flagVid  = is_object($item) ? !empty($item->is_video) : !empty($item['is_video']);
            $isImg    = $flagImg || in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
            $isVid    = $flagVid || in_array($ext, ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'], true);
            $rawName  = is_object($item) ? ($item->fileName ?? '') : ($item['fileName'] ?? '');
            $fileName = $rawName !== '' ? $rawName : ($isVid ? 'Video' : ($ext === 'pdf' ? 'View PDF' : 'Attachment'));

            if ($isImg) {
                $html .= '<img src="' . html_escape($fileUrl) . '" width="' . (int)$thumb_width . '" height="' . (int)$thumb_height . '" '
                    . 'class="scr-preview-trigger" data-path="' . html_escape($fileUrl) . '" data-type="image" '
                    . 'style="cursor:pointer; object-fit:cover; border-radius:4px; border:1px solid #cbd5e1;" '
                    . 'title="' . html_escape($fileName) . '">';
            } elseif ($isVid) {
                $html .= '<a href="javascript:void(0)" class="btn btn-xs btn-warning scr-preview-trigger" '
                    . 'data-path="' . html_escape($fileUrl) . '" data-type="video" '
                    . 'style="background:#7c3aed; border-color:#6d28d9; color:#fff;">'
                    . '<i class="fa fa-video-camera"></i> ' . html_escape($fileName) . '</a>';
            } else {
                $html .= '<a href="javascript:void(0)" class="btn btn-xs btn-primary scr-preview-trigger" '
                    . 'data-path="' . html_escape($fileUrl) . '" data-type="pdf">'
                    . '<i class="fa fa-file-o"></i> ' . html_escape($fileName) . '</a>';
            }
        }
        $html .= '</div>';
        return $html;
    }
}

if (!function_exists('scr_render_single_attachment')) {
    /**
     * Render a single attachment path (e.g. uploads/<file_name> or uploads/bom3_dispatch/<file>).
     */
    function scr_render_single_attachment($relative_path, $thumb_width = 64, $pdf_label = 'View Attachment')
    {
        if (empty($relative_path)) {
            return '';
        }
        $fileUrl = base_url($relative_path);
        $ext     = strtolower(pathinfo((string)$relative_path, PATHINFO_EXTENSION));
        $isImg   = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
        $isVid   = in_array($ext, ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'], true);

        if ($isImg) {
            return '<img src="' . html_escape($fileUrl) . '" width="' . (int)$thumb_width . '" '
                . 'class="scr-preview-trigger" data-path="' . html_escape($fileUrl) . '" data-type="image" '
                . 'style="cursor:pointer; border-radius:4px; border:1px solid #cbd5e1;" title="Click to preview image">';
        }
        if ($isVid) {
            return '<button type="button" class="btn btn-xs btn-info scr-preview-trigger" '
                . 'data-path="' . html_escape($fileUrl) . '" data-type="video" '
                . 'style="background:#7c3aed; border-color:#6d28d9; color:#fff;">'
                . '<i class="fa fa-video-camera"></i> View Video Proof</button>';
        }
        return '<button type="button" class="btn btn-xs btn-primary scr-preview-trigger" '
            . 'data-path="' . html_escape($fileUrl) . '" data-type="pdf">'
            . '<i class="fa fa-file-pdf-o"></i> ' . html_escape($pdf_label) . '</button>';
    }
}

if (!function_exists('scr_build_filter_url')) {
    function scr_build_filter_url($module_key, array $filters, $override_type = null)
    {
        $params = ['module' => $module_key];
        if (!empty($filters['search'])) {
            $params['search'] = $filters['search'];
        }
        if (!empty($filters['status'])) {
            $params['status'] = $filters['status'];
        }
        if (!empty($filters['region'])) {
            $params['region'] = $filters['region'];
        }
        $qType = ($override_type !== null) ? $override_type : ($filters['query_type'] ?? '');
        if ($qType !== '') {
            $params['query_type'] = $qType;
        }
        return base_url('admin/client/site_challenge_response?' . http_build_query($params));
    }
}

if (!function_exists('scr_render_module_kpi')) {
    function scr_render_module_kpi($module_key, array $kpi, array $filters)
    {
        $type_counts = $kpi['type_counts'] ?? [];
        $allUrl      = scr_build_filter_url($module_key, $filters, '');
        $sizeUrl     = scr_build_filter_url($module_key, $filters, 'Size Issue — Cut list Error');
        $valUrl      = scr_build_filter_url($module_key, $filters, 'Validation Error / Additional Requirement');
        $dmgUrl      = scr_build_filter_url($module_key, $filters, 'Material missing / damaged');
        $itemTerm    = ($module_key === 'bom3') ? 'BOM 3 Files' : 'Dispatch Items';
        ?>
        <div class="scr-kpi-grid">
            <div class="scr-kpi-card" onclick="window.location='<?= html_escape($allUrl) ?>'">
                <div class="card-head">
                    <span class="card-icon" style="background:#eff6ff; color:#2563eb;"><i class="fa fa-users"></i></span>
                    <span class="badge" style="background:#eff6ff; color:#2563eb; font-weight:700;">CLIENTS</span>
                </div>
                <div class="card-count"><?= number_format((int)($kpi['total_clients'] ?? 0)) ?></div>
                <span class="card-label">Clients with Queries</span>
                <div class="card-sub">
                    <?= number_format((int)($kpi['total_items'] ?? 0)) ?> <?= $itemTerm ?> &bull;
                    <?= number_format((int)($kpi['total_queries'] ?? 0)) ?> Total
                    (<?= number_format((int)($kpi['pending_queries'] ?? 0)) ?> Pending / <?= number_format((int)($kpi['resolved_queries'] ?? 0)) ?> Resolved)
                </div>
            </div>

            <div class="scr-kpi-card" onclick="window.location='<?= html_escape($sizeUrl) ?>'">
                <div class="card-head">
                    <span class="card-icon" style="background:#fef2f2; color:#dc2626;"><i class="fa fa-scissors"></i></span>
                    <span class="badge" style="background:#fef2f2; color:#dc2626; font-weight:700;">SIZE ISSUE</span>
                </div>
                <div class="card-count"><?= number_format((int)($type_counts['Size Issue — Cut list Error'] ?? 0)) ?></div>
                <span class="card-label">Size Issue &mdash; Cut list Error</span>
                <div class="card-sub">Click to filter Cut List size challenges</div>
            </div>

            <div class="scr-kpi-card" onclick="window.location='<?= html_escape($valUrl) ?>'">
                <div class="card-head">
                    <span class="card-icon" style="background:#fffbeb; color:#d97706;"><i class="fa fa-exclamation-triangle"></i></span>
                    <span class="badge" style="background:#fffbeb; color:#d97706; font-weight:700;">VALIDATION</span>
                </div>
                <div class="card-count"><?= number_format((int)($type_counts['Validation Error / Additional Requirement'] ?? 0)) ?></div>
                <span class="card-label">Validation / Additional Req.</span>
                <div class="card-sub">Click to filter Validation queries</div>
            </div>

            <div class="scr-kpi-card" onclick="window.location='<?= html_escape($dmgUrl) ?>'">
                <div class="card-head">
                    <span class="card-icon" style="background:#fdf4ff; color:#9333ea;"><i class="fa fa-cube"></i></span>
                    <span class="badge" style="background:#fdf4ff; color:#9333ea; font-weight:700;">DAMAGE / SCRATCH</span>
                </div>
                <div class="card-count"><?= number_format((int)($type_counts['Material missing / damaged'] ?? 0) + (int)($type_counts['Scratch Issue'] ?? 0)) ?></div>
                <span class="card-label">Missing / Damaged / Scratch</span>
                <div class="card-sub">
                    Missing/Damaged: <?= (int)($type_counts['Material missing / damaged'] ?? 0) ?> &bull;
                    Scratch: <?= (int)($type_counts['Scratch Issue'] ?? 0) ?>
                </div>
            </div>
        </div>
        <?php
    }
}

if (!function_exists('scr_render_module_accordions')) {
    function scr_render_module_accordions(array $mod_res)
    {
        $mKey              = $mod_res['key'];
        $mLabel            = $mod_res['label'];
        $detailsTab        = $mod_res['details_tab'];
        $challenge_clients = $mod_res['clients'] ?? [];
        $isBom3            = ($mKey === 'bom3');
        $btnTabLabel       = $isBom3 ? 'BOM 3 Tab' : 'Dispatch Tab';

        if (empty($challenge_clients)) {
            ?>
            <div class="text-center" style="padding: 40px; color: #64748b; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 8px;">
                <i class="fa fa-check-circle fa-2x" style="color: #94a3b8; margin-bottom: 10px;"></i>
                <div style="font-size: 14px; font-weight: 700; color: #334155;">No <?= html_escape($mLabel) ?> Queries Found</div>
                <p style="font-size: 12px; margin-top: 4px;">Only clients with raised queries in <?= html_escape($mLabel) ?> appear in this tab.</p>
            </div>
            <?php
            return;
        }

        foreach ($challenge_clients as $cc) {
            $pendingCnt  = (int)($cc['pending_queries'] ?? 0);
            $resolvedCnt = (int)($cc['resolved_queries'] ?? 0);
            $itemLabel   = $isBom3 ? 'BOM 3 File' : 'Dispatch Item';
            ?>
            <div class="scr-client-accordion" id="scr_client_acc_<?= html_escape($mKey) ?>_<?= (int)$cc['client_id'] ?>">
                <div class="scr-client-header" role="button" tabindex="0" aria-expanded="false">
                    <div style="display:flex; align-items:center; flex-wrap:wrap; gap:8px;">
                        <span class="scr-chevron"><i class="fa fa-chevron-right"></i></span>
                        <span class="label label-primary" style="font-size:11px;"><?= html_escape($cc['client_sr_id']) ?></span>
                        <strong style="font-size:14px; color:#0f172a;"><?= html_escape($cc['client_name']) ?></strong>
                        <?php if (!empty($cc['client_region']) && $cc['client_region'] !== '-'): ?>
                            <span class="label label-default" style="background:#e2e8f0; color:#334155;">
                                <i class="fa fa-map-marker"></i> <?= html_escape($cc['client_region']) ?>
                            </span>
                        <?php endif; ?>
                        <?php if (!empty($cc['client_city'])): ?>
                            <small class="text-muted">(<?= html_escape($cc['client_city']) ?>)</small>
                        <?php endif; ?>
                    </div>

                    <div style="display:flex; align-items:center; flex-wrap:wrap; gap:6px;">
                        <span class="label label-info" style="font-size:11px; padding:4px 8px;">
                            <?= (int)$cc['item_count'] ?> <?= $itemLabel ?><?= ($cc['item_count'] > 1) ? 's' : '' ?>
                        </span>
                        <?php if ($pendingCnt > 0): ?>
                            <span class="label label-warning" style="font-size:11px; padding:4px 8px;">
                                <i class="fa fa-clock-o"></i> <?= $pendingCnt ?> Pending
                            </span>
                        <?php endif; ?>
                        <?php if ($resolvedCnt > 0): ?>
                            <span class="label label-success" style="font-size:11px; padding:4px 8px;">
                                <i class="fa fa-check-circle"></i> <?= $resolvedCnt ?> Resolved
                            </span>
                        <?php endif; ?>
                        <span class="label label-danger" style="font-size:11px; padding:4px 8px;">
                            <i class="fa fa-comment"></i> <?= (int)$cc['total_queries'] ?> Total
                        </span>
                        <small class="text-muted" style="margin-left:4px;">
                            Latest: <?= !empty($cc['latest_at']) ? html_escape(date('d-m-Y h:i A', strtotime($cc['latest_at']))) : '-' ?>
                        </small>
                        <a href="<?= base_url('admin/client/details/' . (int)$cc['client_id'] . '/' . $detailsTab) ?>"
                           class="btn btn-xs btn-default scr-stop-toggle"
                           target="_blank"
                           title="Open Client <?= html_escape($btnTabLabel) ?>">
                            <i class="fa fa-external-link"></i> <?= html_escape($btnTabLabel) ?>
                        </a>
                    </div>
                </div>

                <div class="scr-client-body">
                    <?php foreach ($cc['items'] as $dItem): ?>
                        <?php
                        $dStatus = !empty($dItem['status']) ? $dItem['status'] : 'Pending';
                        if ($dStatus === 'Pendency Reported') {
                            $dStatus = 'Short Material Request';
                        }
                        if (in_array($dStatus, ['Approved', 'Received'], true)) {
                            $dBadgeCls = 'label-success';
                        } elseif (in_array($dStatus, ['Reject', 'Rejected', 'Short Material Request'], true)) {
                            $dBadgeCls = 'label-danger';
                        } elseif (in_array($dStatus, ['Factory Dispatched', 'Field Dispatched'], true)) {
                            $dBadgeCls = 'label-info';
                        } else {
                            $dBadgeCls = 'label-warning';
                        }
                        $dStatusText = ($dStatus === 'Approved') ? 'Accepted' : $dStatus;
                        ?>
                        <div class="scr-dispatch-card">
                            <div class="scr-dispatch-head">
                                <div style="display:flex; align-items:center; flex-wrap:wrap; gap:8px;">
                                    <span class="label label-default" style="background:<?= $isBom3 ? '#0369a1' : '#1e293b' ?>; color:#fff;">
                                        <i class="fa <?= $isBom3 ? 'fa-cubes' : 'fa-truck' ?>"></i> <?= html_escape($itemLabel) ?>
                                    </span>
                                    <strong style="font-size:13px; color:#0f172a;"><?= html_escape($dItem['file_name']) ?></strong>
                                    <?php if (!empty($dItem['no_of_box'])): ?>
                                        <span class="badge" style="background:#334155; font-size:10.5px;"><?= html_escape($dItem['no_of_box']) ?> Packets</span>
                                    <?php endif; ?>
                                    <?php if (!empty($dItem['bom_file_name'])): ?>
                                        <span class="label label-info" style="background:#0284c7; font-size:10.5px;">
                                            <i class="fa fa-sitemap"></i> BOM 3: <?= html_escape($dItem['bom_file_name']) ?>
                                        </span>
                                    <?php endif; ?>
                                    <?php if (!empty($dItem['modular_type'])): ?>
                                        <span class="label label-<?= ($dItem['modular_type'] === 'Full') ? 'success' : 'info' ?>" style="font-size:10px;">
                                            <?= html_escape($dItem['modular_type']) ?>
                                        </span>
                                    <?php endif; ?>
                                    <span class="label <?= $dBadgeCls ?>"><?= html_escape($dStatusText) ?></span>
                                    <?php if (!$isBom3 && !empty($dItem['is_recived']) && (int)$dItem['is_recived'] === 1): ?>
                                        <span class="label label-success">Received<?= !empty($dItem['recived_date']) ? ' (' . html_escape(date('d-m-Y', strtotime($dItem['recived_date']))) . ')' : '' ?></span>
                                    <?php endif; ?>
                                </div>

                                <div style="display:flex; align-items:center; flex-wrap:wrap; gap:6px;">
                                    <?php if (!empty($dItem['upload_file'])): ?>
                                        <?= scr_render_media_json($dItem['upload_file'], 40, 32) ?>
                                    <?php endif; ?>
                                    <?php if (!empty($dItem['pdf_file'])): ?>
                                        <?= scr_render_single_attachment($dItem['pdf_file'], 42, 'View File') ?>
                                    <?php endif; ?>
                                    <?php if (!empty($dItem['upload_url'])): ?>
                                        <a href="<?= html_escape($dItem['upload_url']) ?>" target="_blank" class="label label-info">
                                            <i class="fa fa-link"></i> File URL
                                        </a>
                                    <?php endif; ?>

                                    <small class="text-muted">
                                        Uploaded by <?= html_escape($dItem['uploaded_by_name']) ?>
                                        <?= !empty($dItem['created_date']) ? '&bull; ' . html_escape(date('d-m-Y h:i A', strtotime($dItem['created_date']))) : '' ?>
                                    </small>
                                </div>
                            </div>

                            <div class="scr-queries-wrap">
                                <?php foreach ($dItem['queries'] as $q): ?>
                                    <?php
                                    $qcode = !empty($q->query_code) ? $q->query_code : (($isBom3 ? 'BOM3-QRY-' : 'MOD-QRY-') . str_pad((string)(int)$q->id, 5, '0', STR_PAD_LEFT));
                                    $q_status = !empty($q->status) ? $q->status : 'Pending';
                                    $q_is_resolved = (strtolower($q_status) === 'resolved');
                                    ?>
                                    <div class="scr-query-item <?= $q_is_resolved ? 'is-resolved' : '' ?>">
                                        <div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:6px; margin-bottom:4px;">
                                            <div>
                                                <span class="label" style="background:#0f172a; color:#fff; font-size:11px; margin-right:5px;"><?= html_escape($qcode) ?></span>
                                                <span class="label label-danger" style="font-size:11px;">
                                                    <?= html_escape(!empty($q->query_type) ? $q->query_type : 'General Query') ?>
                                                </span>
                                                <?php if ($q_is_resolved): ?>
                                                    <span class="label label-success" style="font-size:10.5px; margin-left:4px;"><i class="fa fa-check-circle"></i> Final Resolved</span>
                                                <?php elseif ($q_status === 'Re-Dispatch Received'): ?>
                                                    <span class="label label-primary" style="font-size:10.5px; margin-left:4px;">Re-Dispatch Received</span>
                                                <?php elseif ($q_status === 'Re-Dispatch Required'): ?>
                                                    <span class="label" style="background:#7c3aed; color:#fff; font-size:10.5px; margin-left:4px;">Re-Dispatch Required</span>
                                                <?php else: ?>
                                                    <span class="label label-warning" style="font-size:10.5px; margin-left:4px;">Pending</span>
                                                <?php endif; ?>
                                            </div>
                                            <small class="text-muted">
                                                <strong>By:</strong> <?= html_escape($q->query_user_name ?: 'N/A') ?> |
                                                <strong>Date:</strong> <?= !empty($q->created_date) ? html_escape(date('d-m-Y h:i A', strtotime($q->created_date))) : '-' ?>
                                            </small>
                                        </div>

                                        <?php if (!empty($q->box_no) || !empty($q->received_size) || !empty($q->required_size) || !empty($q->reason_of_requirement)): ?>
                                            <div class="scr-meta-grid">
                                                <?php if (!empty($q->box_no)): ?>
                                                    <span><strong><?= ($q->query_type === 'Validation Error / Additional Requirement') ? 'Box No / Area' : 'Box No' ?>:</strong> <?= html_escape($q->box_no) ?></span>
                                                <?php endif; ?>
                                                <?php if (!empty($q->received_size)): ?>
                                                    <span><strong>Received Size:</strong> <?= html_escape($q->received_size) ?></span>
                                                <?php endif; ?>
                                                <?php if (!empty($q->required_size)): ?>
                                                    <span><strong>Required Size:</strong> <?= html_escape($q->required_size) ?></span>
                                                <?php endif; ?>
                                                <?php if (!empty($q->reason_of_requirement)): ?>
                                                    <span><strong>Reason of Requirement:</strong> <?= html_escape($q->reason_of_requirement) ?></span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>

                                        <div style="font-size:13px; color:#1e293b; margin-top:4px;">
                                            <strong>Remarks:</strong> <?= nl2br(html_escape($q->remarks)) ?>
                                        </div>

                                        <?php if (!empty($q->file_name)): ?>
                                            <div style="margin-top:8px;">
                                                <?= scr_render_single_attachment('uploads/' . $q->file_name, 68, 'View Attachment') ?>
                                            </div>
                                        <?php endif; ?>

                                        <?php if ($q_is_resolved): ?>
                                            <div style="margin-top:8px; padding:8px 10px; background:#ecfdf5; border:1px solid #bbf7d0; border-radius:6px; font-size:12px; color:#14532d;">
                                                <div><strong><i class="fa fa-check-circle"></i> Resolution:</strong> <?= !empty($q->resolve_remarks) ? nl2br(html_escape($q->resolve_remarks)) : 'Marked Resolved' ?></div>
                                                <div style="font-size:11px; color:#166534; margin-top:2px;">
                                                    <strong>Resolved By:</strong> <?= html_escape($q->resolved_by_name ?? 'N/A') ?>
                                                    <?php if (!empty($q->resolved_at)): ?>
                                                        | <strong>Date:</strong> <?= html_escape(date('d-m-Y h:i A', strtotime($q->resolved_at))) ?>
                                                    <?php endif; ?>
                                                </div>
                                                <?php if (!empty($q->resolve_media)): ?>
                                                    <div style="margin-top:6px;">
                                                        <?= scr_render_media_json($q->resolve_media, 48, 38) ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php
        }
    }
}
?>

<style>
    .scr-module-tabs {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 16px;
        border-bottom: 2px solid #e2e8f0;
        padding-bottom: 12px;
    }
    .scr-module-tab-btn {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        padding: 10px 16px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
        background: #f8fafc;
        color: #334155;
        font-size: 13px;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.18s ease;
    }
    .scr-module-tab-btn:hover {
        background: #eff6ff;
        border-color: #93c5fd;
        color: #1d4ed8;
    }
    .scr-module-tab-btn.is-active {
        background: #0f172a;
        border-color: #0f172a;
        color: #ffffff;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.14);
    }
    .scr-module-tab-btn .scr-tab-badge {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        background: #e2e8f0;
        color: #0f172a;
    }
    .scr-module-tab-btn.is-active .scr-tab-badge {
        background: rgba(255, 255, 255, 0.18);
        color: #ffffff;
    }
    .scr-module-tab-btn .scr-tab-pending {
        display: inline-flex;
        align-items: center;
        padding: 2px 8px;
        border-radius: 999px;
        font-size: 11px;
        font-weight: 700;
        background: #fef3c7;
        color: #b45309;
    }
    .scr-module-tab-btn.is-active .scr-tab-pending {
        background: #f59e0b;
        color: #ffffff;
    }
    .scr-module-pane {
        display: none;
    }
    .scr-module-pane.is-active {
        display: block;
    }
    .scr-kpi-grid {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 12px;
        margin-bottom: 15px;
    }
    @media (max-width: 992px) {
        .scr-kpi-grid {
            grid-template-columns: repeat(2, 1fr);
        }
    }
    @media (max-width: 576px) {
        .scr-kpi-grid {
            grid-template-columns: 1fr;
        }
    }
    .scr-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 13px 15px;
        cursor: pointer;
        transition: all 0.2s ease;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
    }
    .scr-kpi-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 16px rgba(0, 0, 0, 0.08);
    }
    .scr-kpi-card .card-head {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 6px;
    }
    .scr-kpi-card .card-icon {
        width: 34px;
        height: 34px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 16px;
    }
    .scr-kpi-card .card-count {
        font-size: 22px;
        font-weight: 800;
        color: #0f172a;
        line-height: 1.1;
    }
    .scr-kpi-card .card-label {
        display: block;
        font-size: 12px;
        font-weight: 700;
        color: #334155;
        margin-top: 3px;
    }
    .scr-kpi-card .card-sub {
        font-size: 11px;
        color: #64748b;
        margin-top: 2px;
    }
    .scr-filter-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        padding: 12px 15px;
        margin-bottom: 16px;
    }
    .scr-client-accordion {
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        background: #ffffff;
        margin-bottom: 12px;
        overflow: hidden;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04);
    }
    .scr-client-header {
        background: #f8fafc;
        padding: 12px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
        cursor: pointer;
        user-select: none;
        transition: background-color 0.15s ease;
        border-bottom: 1px solid transparent;
    }
    .scr-client-header:hover {
        background: #eff6ff;
    }
    .scr-client-accordion.is-open .scr-client-header {
        background: #eff6ff;
        border-bottom-color: #dbeafe;
    }
    .scr-chevron {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 24px;
        height: 24px;
        border-radius: 6px;
        background: #e2e8f0;
        color: #334155;
        font-size: 12px;
        transition: transform 0.2s ease, background-color 0.2s ease;
        margin-right: 10px;
        flex-shrink: 0;
    }
    .scr-client-accordion.is-open .scr-chevron {
        background: #2563eb;
        color: #ffffff;
        transform: rotate(90deg);
    }
    .scr-client-body {
        display: none;
        padding: 14px 16px;
        background: #ffffff;
    }
    .scr-dispatch-card {
        border: 1px solid #e2e8f0;
        border-radius: 8px;
        margin-bottom: 12px;
        overflow: hidden;
        background: #ffffff;
    }
    .scr-dispatch-card:last-child {
        margin-bottom: 0;
    }
    .scr-dispatch-head {
        background: #f1f5f9;
        padding: 10px 14px;
        border-bottom: 1px solid #e2e8f0;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 10px;
    }
    .scr-queries-wrap {
        padding: 12px 14px;
        background: #fffdfb;
    }
    .scr-query-item {
        background: #fff7ed;
        border: 1px solid #fed7aa;
        border-left: 4px solid #ef4444;
        border-radius: 6px;
        padding: 10px 12px;
        margin-bottom: 8px;
    }
    .scr-query-item.is-resolved {
        background: #f0fdf4;
        border-color: #bbf7d0;
        border-left-color: #16a34a;
    }
    .scr-query-item:last-child {
        margin-bottom: 0;
    }
    .scr-meta-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        font-size: 12px;
        color: #334155;
        margin: 6px 0;
        background: #ffffff;
        border: 1px solid #ffedd5;
        border-radius: 4px;
        padding: 6px 10px;
    }
</style>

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
        <!-- MODULE QUERY TABS (Modular Dispatch | BOM 3 Dispatch) -->
        <div class="scr-module-tabs" role="tablist">
            <?php foreach ($modules_data as $mKey => $modRes): ?>
                <?php
                $isActiveMod = ($active_module === $mKey);
                $mKpi        = $modRes['kpi'] ?? [];
                $mTotal      = (int)($mKpi['total_queries'] ?? 0);
                $mPending    = (int)($mKpi['pending_queries'] ?? 0);
                $mIcon       = ($mKey === 'bom3') ? 'fa-cubes' : 'fa-truck';
                ?>
                <button type="button"
                        class="scr-module-tab-btn <?= $isActiveMod ? 'is-active' : '' ?>"
                        data-module="<?= html_escape($mKey) ?>"
                        role="tab"
                        aria-selected="<?= $isActiveMod ? 'true' : 'false' ?>">
                    <i class="fa <?= $mIcon ?>"></i>
                    <span><?= html_escape($modRes['label']) ?> Queries</span>
                    <span class="scr-tab-badge"><?= number_format($mTotal) ?></span>
                    <?php if ($mPending > 0): ?>
                        <span class="scr-tab-pending"><?= number_format($mPending) ?> Pending</span>
                    <?php endif; ?>
                </button>
            <?php endforeach; ?>
        </div>

        <!-- SHARED FILTER & TOOLBAR -->
        <div class="scr-filter-box">
            <form method="get" action="<?= base_url('admin/client/site_challenge_response') ?>" id="scr_filter_form">
                <input type="hidden" name="module" id="scr_active_module_input" value="<?= html_escape($active_module) ?>">
                <div class="row">
                    <div class="col-md-3 col-sm-6 mb-sm">
                        <label style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">Search Client / File / Query</label>
                        <input type="text" name="search" class="form-control" placeholder="Client ID, Name, Region, File, Box No, Remark..." value="<?= html_escape($filters['search'] ?? '') ?>">
                    </div>

                    <div class="col-md-3 col-sm-6 mb-sm">
                        <label style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">Query Type</label>
                        <select name="query_type" class="form-control">
                            <option value="">All Query Types</option>
                            <?php foreach ($query_type_options as $qOpt): ?>
                                <option value="<?= html_escape($qOpt) ?>" <?= (($filters['query_type'] ?? '') === $qOpt) ? 'selected' : '' ?>>
                                    <?= html_escape($qOpt) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-2 col-sm-6 mb-sm">
                        <label style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">Status</label>
                        <select name="status" class="form-control">
                            <option value="">All Status</option>
                            <option value="Pending" <?= (($filters['status'] ?? '') === 'Pending') ? 'selected' : '' ?>>Pending</option>
                            <option value="Re-Dispatch Required" <?= (($filters['status'] ?? '') === 'Re-Dispatch Required') ? 'selected' : '' ?>>Re-Dispatch Required</option>
                            <option value="Re-Dispatch Received" <?= (($filters['status'] ?? '') === 'Re-Dispatch Received') ? 'selected' : '' ?>>Re-Dispatch Received</option>
                            <option value="Resolved" <?= (($filters['status'] ?? '') === 'Resolved') ? 'selected' : '' ?>>Resolved</option>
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
                        <label style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">Actions</label>
                        <div style="display:flex; gap:5px; flex-wrap:wrap;">
                            <button type="submit" class="btn btn-primary" style="font-weight: 600;" title="Apply Filters">
                                <i class="fa fa-filter"></i> Filter
                            </button>
                            <a href="<?= base_url('admin/client/site_challenge_response?module=' . urlencode($active_module)) ?>" id="scr_reset_btn" class="btn btn-default" title="Reset Filters">
                                <i class="fa fa-refresh"></i>
                            </a>
                            <button type="button" id="scr_expand_all" class="btn btn-info" title="Expand All Clients in Current Tab">
                                <i class="fa fa-expand"></i>
                            </button>
                            <button type="button" id="scr_collapse_all" class="btn btn-default" title="Collapse All Clients in Current Tab">
                                <i class="fa fa-compress"></i>
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- MODULE TAB PANES (Each module keeps its own KPI strip + Client Query Accordions) -->
        <?php foreach ($modules_data as $mKey => $modRes): ?>
            <?php $isActivePane = ($active_module === $mKey); ?>
            <div class="scr-module-pane <?= $isActivePane ? 'is-active' : '' ?>" id="scr_pane_<?= html_escape($mKey) ?>" role="tabpanel">
                <?php scr_render_module_kpi($mKey, $modRes['kpi'] ?? [], $filters); ?>
                <?php scr_render_module_accordions($modRes); ?>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- PREVIEW MODAL -->
<div class="modal fade" id="scrPreviewModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Attachment Preview</h4>
            </div>
            <div class="modal-body text-center" id="scrPreviewBody"></div>
            <div class="modal-footer">
                <a href="#" id="scrPreviewDownload" target="_blank" class="btn btn-primary btn-sm">
                    <i class="fa fa-external-link"></i> Open / Download
                </a>
                <button type="button" class="btn btn-default btn-sm" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).on('click', '.scr-module-tab-btn', function() {
    var modKey = $(this).data('module');
    if (!modKey) return;

    $('.scr-module-tab-btn').removeClass('is-active').attr('aria-selected', 'false');
    $(this).addClass('is-active').attr('aria-selected', 'true');

    $('.scr-module-pane').removeClass('is-active');
    $('#scr_pane_' + modKey).addClass('is-active');

    $('#scr_active_module_input').val(modKey);
    $('#scr_reset_btn').attr('href', '<?= base_url('admin/client/site_challenge_response') ?>?module=' + encodeURIComponent(modKey));

    if (window.history && window.history.replaceState) {
        try {
            var u = new URL(window.location.href);
            u.searchParams.set('module', modKey);
            window.history.replaceState(null, '', u.toString());
        } catch (e) {}
    }
});

$(document).on('click', '.scr-stop-toggle', function(e) {
    e.stopPropagation();
});

$(document).on('click', '.scr-client-header', function() {
    var $acc = $(this).closest('.scr-client-accordion');
    var $body = $acc.children('.scr-client-body');
    var isOpen = $acc.hasClass('is-open');

    if (isOpen) {
        $acc.removeClass('is-open');
        $(this).attr('aria-expanded', 'false');
        $body.slideUp(180);
    } else {
        $acc.addClass('is-open');
        $(this).attr('aria-expanded', 'true');
        $body.slideDown(180);
    }
});

$(document).on('keydown', '.scr-client-header', function(e) {
    if (e.key === 'Enter' || e.key === ' ') {
        e.preventDefault();
        $(this).trigger('click');
    }
});

$(document).on('click', '#scr_expand_all', function() {
    var $scope = $('.scr-module-pane.is-active');
    $scope.find('.scr-client-accordion').addClass('is-open');
    $scope.find('.scr-client-header').attr('aria-expanded', 'true');
    $scope.find('.scr-client-body').slideDown(150);
});

$(document).on('click', '#scr_collapse_all', function() {
    var $scope = $('.scr-module-pane.is-active');
    $scope.find('.scr-client-accordion').removeClass('is-open');
    $scope.find('.scr-client-header').attr('aria-expanded', 'false');
    $scope.find('.scr-client-body').slideUp(150);
});

$(document).on('click', '.scr-preview-trigger', function() {
    var filePath = $(this).data('path');
    var fileType = $(this).data('type');
    var $body = $('#scrPreviewBody').empty();
    $('#scrPreviewDownload').attr('href', filePath);

    if (fileType === 'image') {
        $body.append($('<img>', {
            src: filePath,
            alt: 'Query Attachment',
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
        $body.append($('<p>', { text: 'Preview is unavailable for this file type. Use Open / Download below.' }));
    }

    $('#scrPreviewModal').modal('show');
});

$('#scrPreviewModal').on('hidden.bs.modal', function() {
    $('#scrPreviewBody').empty();
});
</script>
