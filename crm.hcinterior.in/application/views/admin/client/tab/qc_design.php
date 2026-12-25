

<!-- QC DESIGN DASHBOARD HEADER & STATS -->
<div class="row" style="margin-top: 10px; margin-bottom: 20px;">
    <!-- Card 1: Pre-Validation Pending -->
    <div class="col-md-3 col-sm-6 col-xs-12 m-b-sm">
        <a href="<?= base_url('admin/client/qc_design?tab=pre_validation&status=Pending') ?>" style="text-decoration: none;">
            <div class="panel qc-stat-card" style="border: 1px solid #fef3c7; border-left: 5px solid #f59e0b; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); background: #ffffff; transition: all 0.2s ease-in-out; margin-bottom: 0;">
                <div class="panel-body" style="padding: 16px 18px;">
                    <div class="pull-right" style="width: 48px; height: 48px; line-height: 48px; text-align: center; border-radius: 50%; background: #fef3c7; color: #d97706; font-size: 22px;">
                        <i class="fa fa-clock-o"></i>
                    </div>
                    <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #b45309; margin-bottom: 4px;">
                        Pre-Validation Pending
                    </div>
                    <div style="font-size: 28px; font-weight: 800; color: #1e293b; line-height: 1.1;">
                        <?= number_format($pre_pending_count ?? 0) ?>
                    </div>
                    <div style="font-size: 12px; color: #64748b; margin-top: 6px;">
                        <span class="label label-warning" style="background-color: #f59e0b; font-size: 10px;">Pending QC</span> Requires Initial Review
                    </div>
                </div>
            </div>
        </a>
    </div>

    <!-- Card 2: Post-Validation Pending -->
    <div class="col-md-3 col-sm-6 col-xs-12 m-b-sm">
        <a href="<?= base_url('admin/client/qc_design?tab=post_validation&status=Pending') ?>" style="text-decoration: none;">
            <div class="panel qc-stat-card" style="border: 1px solid #fee2e2; border-left: 5px solid #ef4444; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); background: #ffffff; transition: all 0.2s ease-in-out; margin-bottom: 0;">
                <div class="panel-body" style="padding: 16px 18px;">
                    <div class="pull-right" style="width: 48px; height: 48px; line-height: 48px; text-align: center; border-radius: 50%; background: #fee2e2; color: #dc2626; font-size: 22px;">
                        <i class="fa fa-hourglass-half"></i>
                    </div>
                    <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #b91c1c; margin-bottom: 4px;">
                        Post-Validation Pending
                    </div>
                    <div style="font-size: 28px; font-weight: 800; color: #1e293b; line-height: 1.1;">
                        <?= number_format($post_pending_count ?? 0) ?>
                    </div>
                    <div style="font-size: 12px; color: #64748b; margin-top: 6px;">
                        <span class="label label-danger" style="background-color: #ef4444; font-size: 10px;">Pending QC</span> Requires Final Validation
                    </div>
                </div>
            </div>
        </a>
    </div>

    <!-- Card 3: Push to Production (Is Final: Yes) -->
    <div class="col-md-3 col-sm-6 col-xs-12 m-b-sm">
        <a href="<?= base_url('admin/client/qc_design?tab=push_to_production') ?>" style="text-decoration: none;">
            <div class="panel qc-stat-card" style="border: 1px solid #d1fae5; border-left: 5px solid #10b981; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); background: #ffffff; transition: all 0.2s ease-in-out; margin-bottom: 0;">
                <div class="panel-body" style="padding: 16px 18px;">
                    <div class="pull-right" style="width: 48px; height: 48px; line-height: 48px; text-align: center; border-radius: 50%; background: #d1fae5; color: #059669; font-size: 22px;">
                        <i class="fa fa-check-circle"></i>
                    </div>
                    <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #047857; margin-bottom: 4px;">
                        Push to Production
                    </div>
                    <div style="font-size: 28px; font-weight: 800; color: #1e293b; line-height: 1.1;">
                        <?= number_format($push_to_prod_count ?? 0) ?>
                    </div>
                    <div style="font-size: 12px; color: #64748b; margin-top: 6px;">
                        <span class="label label-success" style="background-color: #10b981; font-size: 10px;">Is Final: Yes</span> Approved For Production
                    </div>
                </div>
            </div>
        </a>
    </div>

    <!-- Card 4: Total Modular Active QC Clients -->
    <div class="col-md-3 col-sm-6 col-xs-12 m-b-sm">
        <a href="<?= base_url('admin/client/qc_design') ?>" style="text-decoration: none;">
            <div class="panel qc-stat-card" style="border: 1px solid #dbeafe; border-left: 5px solid #3b82f6; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.05); background: #ffffff; transition: all 0.2s ease-in-out; margin-bottom: 0;">
                <div class="panel-body" style="padding: 16px 18px;">
                    <div class="pull-right" style="width: 48px; height: 48px; line-height: 48px; text-align: center; border-radius: 50%; background: #dbeafe; color: #2563eb; font-size: 22px;">
                        <i class="fa fa-cubes"></i>
                    </div>
                    <div style="font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #1d4ed8; margin-bottom: 4px;">
                        Total Active Clients
                    </div>
                    <div style="font-size: 28px; font-weight: 800; color: #1e293b; line-height: 1.1;">
                        <?= number_format($total_active_clients_count ?? (($pre_total_count ?? 0) + ($post_total_count ?? 0))) ?>
                    </div>
                    <div style="font-size: 12px; color: #64748b; margin-top: 6px;">
                        Pre: <strong><?= number_format($pre_total_count ?? 0) ?></strong> &bull; Post: <strong><?= number_format($post_total_count ?? 0) ?></strong>
                    </div>
                </div>
            </div>
        </a>
    </div>
</div>

<!-- 3 TABS PANEL -->
<div class="nav-tabs-custom" style="box-shadow: 0 2px 8px rgba(0,0,0,0.06); border-radius: 8px; overflow: hidden; background: #ffffff;">
    <ul class="nav nav-tabs" style="background: #f8fafc; border-bottom: 2px solid #e2e8f0; padding: 6px 12px 0 12px;">
        <!-- Tab 1: Pre Validation design -->
        <li class="<?= (empty($active_tab) || $active_tab == 'pre_validation') ? 'active' : '' ?>">
            <a href="<?= base_url('admin/client/qc_design?tab=pre_validation') ?>" style="font-weight: 600; font-size: 14px; padding: 12px 18px;">
                <i class="fa fa-pencil-square-o text-warning mr-xs"></i> Pre Validation design
                <span class="badge" style="background: #f59e0b; color: #ffffff; margin-left: 6px; font-weight: 600; font-size: 11px;"><?= $pre_pending_count ?? 0 ?> Pending</span>
            </a>
        </li>

        <!-- Tab 2: Post Validation design -->
        <li class="<?= ($active_tab == 'post_validation') ? 'active' : '' ?>">
            <a href="<?= base_url('admin/client/qc_design?tab=post_validation') ?>" style="font-weight: 600; font-size: 14px; padding: 12px 18px;">
                <i class="fa fa-check-square-o text-danger mr-xs"></i> Post Validation design
                <span class="badge" style="background: #ef4444; color: #ffffff; margin-left: 6px; font-weight: 600; font-size: 11px;"><?= $post_pending_count ?? 0 ?> Pending</span>
            </a>
        </li>

        <!-- Tab 3: Push to production Design (Is final Yes) -->
        <li class="<?= ($active_tab == 'push_to_production') ? 'active' : '' ?>">
            <a href="<?= base_url('admin/client/qc_design?tab=push_to_production') ?>" style="font-weight: 600; font-size: 14px; padding: 12px 18px;">
                <i class="fa fa-rocket text-success mr-xs"></i> Push to production Design (Is final Yes)
                <span class="badge" style="background: #10b981; color: #ffffff; margin-left: 6px; font-weight: 600; font-size: 11px;"><?= $push_to_prod_count ?? 0 ?></span>
            </a>
        </li>
    </ul>

    <div class="tab-content" style="background: #ffffff; padding: 20px 20px 25px 20px; border-radius: 0 0 8px 8px;">

        <?php if ($active_tab == 'pre_validation' || $active_tab == 'post_validation'): ?>
            <!-- NOTICE & SEARCH / STATUS BAR FOR PRE & POST VALIDATION TABS -->
            <div class="well well-sm" style="background: #fffbeb; border: 1px solid #fef3c7; border-left: 4px solid <?= ($active_tab == 'pre_validation') ? '#f59e0b' : '#ef4444' ?>; border-radius: 6px; padding: 12px 18px; margin-bottom: 20px;">
                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 10px;">
                    <div>
                        <span class="label <?= ($status_filter == 'Approved') ? 'label-success' : (($status_filter == 'Reject') ? 'label-danger' : (($status_filter == 'All') ? 'label-info' : (($active_tab == 'pre_validation') ? 'label-warning' : 'label-danger'))) ?>" style="font-size: 12px; padding: 6px 12px; border-radius: 4px; display: inline-block;">
                            <i class="fa fa-clock-o mr-xs"></i> <?= (!empty($status_filter) && $status_filter != 'Pending') ? htmlspecialchars($status_filter) : 'Only Pending Status' ?>
                        </span>
                        <strong style="margin-left: 10px; color: #92400e; font-size: 13px;">
                            <?= ($active_tab == 'pre_validation') ? 'Pre Validation' : 'Post Validation' ?> designs awaiting review & approval
                        </strong>
                    </div>

                    <form method="GET" action="<?= base_url('admin/client/qc_design') ?>" class="form-inline" style="margin: 0; display: flex; align-items: center; gap: 6px;">
                        <input type="hidden" name="tab" value="<?= htmlspecialchars($active_tab) ?>">
                        <select name="status" class="form-control input-sm" style="border-radius: 4px; height: 32px; font-weight: 600;">
                            <option value="Pending" <?= ($status_filter == 'Pending' || empty($status_filter)) ? 'selected' : '' ?>>Pending QC</option>
                            <option value="Approved" <?= ($status_filter == 'Approved') ? 'selected' : '' ?>>Approved</option>
                            <option value="Reject" <?= ($status_filter == 'Reject') ? 'selected' : '' ?>>Reject</option>
                            <option value="All" <?= ($status_filter == 'All') ? 'selected' : '' ?>>All Statuses</option>
                        </select>
                        <div class="input-group">
                            <input type="text" name="search" class="form-control input-sm" placeholder="Search Client Name / ID..." value="<?= htmlspecialchars($search_term ?? '') ?>" style="min-width: 220px; border-radius: 4px 0 0 4px; height: 32px;">
                            <span class="input-group-btn">
                                <button type="submit" class="btn btn-sm btn-primary" style="height: 32px; padding: 0 14px;" title="Search">
                                    <i class="fa fa-search"></i>
                                </button>
                                <?php if (!empty($search_term) || (!empty($status_filter) && $status_filter != 'Pending')): ?>
                                    <a href="<?= base_url('admin/client/qc_design?tab=' . $active_tab) ?>" class="btn btn-sm btn-default" title="Clear Filters" style="height: 32px; padding: 0 10px; line-height: 30px;">
                                        <i class="fa fa-times"></i>
                                    </a>
                                <?php endif; ?>
                            </span>
                        </div>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <!-- FILTER FORM FOR ALL CLIENTS & PUSH TO PRODUCTION TABS (STATUS & SEARCH) -->
            <div class="well well-sm" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 14px 18px; margin-bottom: 20px;">
                <form method="GET" action="<?= base_url('admin/client/qc_design') ?>" class="form-inline" style="margin: 0;">
                    <input type="hidden" name="tab" value="<?= htmlspecialchars($active_tab) ?>">

                    <div class="form-group" style="margin-right: 15px; margin-bottom: 0;">
                        <label style="font-weight: 600; color: #334155; margin-right: 8px;">
                            <i class="fa fa-search text-muted"></i> Search:
                        </label>
                        <input type="text" name="search" class="form-control" placeholder="Client Name or ID (e.g. Upendra Rai, HC101827)..." value="<?= htmlspecialchars($search_term ?? '') ?>" style="border-radius: 6px; min-width: 280px; height: 36px;">
                    </div>

                    <div class="form-group" style="margin-right: 15px; margin-bottom: 0;">
                        <label style="font-weight: 600; color: #334155; margin-right: 8px;">
                            <i class="fa fa-filter text-muted"></i> Status:
                        </label>
                        <select name="status" class="form-control" style="border-radius: 6px; min-width: 150px; height: 36px;">
                            <option value="">All Statuses</option>
                            <option value="Approved" <?= ($status_filter == 'Approved') ? 'selected' : '' ?>>Approved</option>
                            <option value="Pending" <?= ($status_filter == 'Pending') ? 'selected' : '' ?>>Pending</option>
                            <option value="Reject" <?= ($status_filter == 'Reject') ? 'selected' : '' ?>>Reject</option>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <button type="submit" class="btn btn-primary" style="height: 36px; padding: 0 18px; border-radius: 6px; font-weight: 600;">
                            <i class="fa fa-filter"></i> Filter
                        </button>
                        <a href="<?= base_url('admin/client/qc_design?tab=' . $active_tab) ?>" class="btn btn-default" style="height: 36px; padding: 7px 16px; border-radius: 6px; font-weight: 600; margin-left: 6px;">
                            <i class="fa fa-refresh"></i> Reset
                        </a>
                    </div>

                    <?php if (!empty($status_filter)): ?>
                        <span class="label label-info" style="font-size: 12px; margin-left: 12px; padding: 6px 12px; border-radius: 4px; display: inline-block;">
                            Status: <strong><?= htmlspecialchars($status_filter) ?></strong>
                        </span>
                    <?php endif; ?>
                    <?php if (!empty($search_term)): ?>
                        <span class="label label-success" style="font-size: 12px; margin-left: 8px; padding: 6px 12px; border-radius: 4px; display: inline-block;">
                            Search: <strong><?= htmlspecialchars($search_term) ?></strong>
                        </span>
                    <?php endif; ?>
                </form>
            </div>
        <?php endif; ?>

        <!-- QC DESIGNS TABLE -->
        <div class="table-responsive">
            <table class="table table-bordered table-striped table-hover" id="qc_designs_table" style="margin-bottom: 0; width: 100%;">
                <thead>
                    <tr style="background: #f1f5f9; color: #334155;">
                        <th style="font-weight: 700;">CLIENT</th>
                        <th style="font-weight: 700;">FILE NAME</th>
                        <th style="font-weight: 700;">FILE</th>
                        <th style="font-weight: 700;">IS FINAL</th>
                        <th style="font-weight: 700;">DESIGN</th>
                        <th width="10%" style="font-weight: 700;">URL</th>
                        <th style="font-weight: 700;">STATUS</th>
                        <th style="font-weight: 700;">UPLOADED BY</th>
                        <th style="font-weight: 700;">DATE</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (!empty($two_d_design)): ?>
                        <?php foreach ($two_d_design as $design): ?>
                            <tr>
                                <td>
                                    <a href="<?= base_url('admin/client/details/' . $design->client_id) ?>" target="_blank" style="font-weight: 600; color: #0284c7;">
                                        <?= htmlspecialchars($design->client_name ?? 'Client') ?>
                                        (<?= htmlspecialchars($design->client_sr_id ?? 'N/A') ?>)
                                    </a>
                                </td>

                                <td style="font-weight: 500;">
                                    <?= htmlspecialchars($design->file_name ?? '-') ?>
                                </td>

                                <td>
                                    <?php
                                    $files = !empty($design->upload_file) ? json_decode($design->upload_file) : [];
                                    if (!empty($files) && is_array($files)) {
                                        foreach ($files as $file) {
                                            $filePath = base_url($file->path);
                                            $fileName = !empty($file->fileName) ? $file->fileName : 'File';
                                            $isImage = !empty($file->is_image);

                                            if ($isImage) {
                                                echo '<img src="' . $filePath . '" 
                                                           width="55" 
                                                           class="preview-design img-thumbnail" 
                                                           data-path="' . $filePath . '" 
                                                           data-type="image" 
                                                           title="' . htmlspecialchars($fileName) . '" 
                                                           style="cursor: pointer; margin-right: 5px; margin-bottom: 3px; max-height: 45px; object-fit: cover;">';
                                            } else {
                                                echo '<a href="' . $filePath . '" 
                                                         class="preview-design label label-default" 
                                                         data-path="' . $filePath . '" 
                                                         data-type="pdf" 
                                                         target="_blank" 
                                                         style="display: inline-block; margin-bottom: 3px; padding: 4px 8px; font-size: 11px;">
                                                         <i class="fa fa-file-text-o mr-xs"></i> ' . htmlspecialchars($fileName) . '
                                                      </a><br>';
                                            }
                                        }
                                    } else {
                                        echo '<span class="text-muted">-</span>';
                                    }
                                    ?>
                                </td>

                                <td>
                                    <span class="label label-<?= ($design->is_final == 1) ? 'success' : 'warning' ?>" style="font-weight: 600; font-size: 11px;">
                                        <?= ($design->is_final == 1) ? 'Yes' : 'No' ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="label label-default" style="font-weight: 500; font-size: 11px; background: #e2e8f0; color: #334155;">
                                        <?= htmlspecialchars($design->design_style ?? 'Modular Design') ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if (!empty($design->upload_url)): 
                                        $url = trim($design->upload_url);
                                        $href = (preg_match('#^https?://#i', $url)) ? $url : 'http://' . $url;
                                    ?>
                                        <a class="btn btn-xs btn-primary" target="_blank" href="<?= htmlspecialchars($href) ?>" title="<?= htmlspecialchars($url) ?>" style="font-weight: 600;">
                                            <i class="fa fa-external-link mr-xs"></i> View
                                        </a>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <span class="label label-<?=
                                        ($design->status == 'Approved')
                                            ? 'success'
                                            : (($design->status == 'Pending') ? 'warning' : 'danger')
                                    ?>" style="font-weight: 600; font-size: 11px;">
                                        <?= htmlspecialchars($design->status ?? '-') ?>
                                    </span>
                                </td>

                                <td>
                                    <?= !empty($design->fullname) ? htmlspecialchars($design->fullname) : '<span class="text-muted">-</span>' ?>
                                </td>

                                <td style="white-space: nowrap; font-size: 12px; color: #64748b;">
                                    <?= !empty($design->created_date) ? date('d M Y h:i A', strtotime($design->created_date)) : '-' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="9" class="text-center" style="padding: 40px 20px; color: #94a3b8;">
                                <i class="fa fa-folder-open-o fa-3x" style="margin-bottom: 10px; display: block; opacity: 0.5;"></i>
                                <strong style="font-size: 15px; color: #475569;">No Designs Found</strong>
                                <p style="margin-top: 5px; margin-bottom: 0;">There are no designs available in this tab matching the selected criteria.</p>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

<!-- DESIGN PREVIEW MODAL -->
<div class="modal fade" id="designPreviewModal" tabindex="-1" role="dialog" aria-labelledby="designPreviewModalLabel">
    <div class="modal-dialog modal-lg" role="document" style="width: 92%; max-width: 1400px; margin: 25px auto;">
        <div class="modal-content" style="border-radius: 6px; overflow: hidden; box-shadow: 0 5px 25px rgba(0,0,0,0.5);">
            <div class="modal-header" style="background: #232733; color: #ffffff; padding: 12px 20px;">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color: #ffffff; opacity: 0.8; font-size: 24px; margin-top: -2px;">
                    <span aria-hidden="true">&times;</span>
                </button>
                <a href="#" target="_blank" class="btn btn-xs btn-primary pull-right previewModalFullBtn" style="margin-right: 15px; font-weight: 600; padding: 4px 12px; display: none;">
                    <i class="fa fa-external-link"></i> View Full File
                </a>
                <h4 class="modal-title" id="designPreviewModalLabel" style="color: #ffffff; font-weight: 600; font-size: 16px; margin: 0;">
                    <i class="fa fa-file-text-o mr-sm"></i> Design Preview
                </h4>
            </div>
            <div class="modal-body text-center" id="designPreviewContent" style="padding: 10px; background: #525659; min-height: 400px;">
                <!-- Dynamic content -->
            </div>
            <div class="modal-footer" style="padding: 10px 20px; background: #f8fafc; margin-top: 0; border-top: 1px solid #e2e8f0;">
                <a href="#" target="_blank" class="btn btn-sm btn-info pull-left previewModalFullBtn" style="display: none;">
                    <i class="fa fa-external-link"></i> Open in New Tab
                </a>
                <button type="button" class="btn btn-sm btn-default" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
$(document).on('click', '.preview-design', function(e) {
    var filePath = $(this).data('path') || $(this).attr('src');
    if (!filePath) return;

    var fileType = $(this).data('type') || '';
    var cleanPath = (filePath || '').split('?')[0].toLowerCase();
    var isPdf = cleanPath.endsWith('.pdf') || fileType === 'pdf';
    var isImage = fileType === 'image' || cleanPath.endsWith('.jpg') || cleanPath.endsWith('.jpeg') || cleanPath.endsWith('.png') || cleanPath.endsWith('.gif') || cleanPath.endsWith('.webp');

    if (isImage || isPdf) {
        e.preventDefault();
        var fileName = $(this).attr('title') || $(this).text().trim() || 'File Preview';
        $('#designPreviewModalLabel').html('<i class="fa fa-file-text-o mr-sm"></i> ' + $('<div>').text(fileName).html());

        var html = '';
        if (isPdf) {
            var pdfViewerUrl = filePath + (filePath.indexOf('#') === -1 ? '#toolbar=1' : '');
            $('.previewModalFullBtn').attr('href', filePath).html('<i class="fa fa-external-link"></i> View Full PDF').show();
            html = '<iframe src="' + pdfViewerUrl + '" width="100%" style="width:100%; height:82vh; min-height:680px; border:none; display:block; background:#525659;"></iframe>';
        } else {
            $('.previewModalFullBtn').attr('href', filePath).html('<i class="fa fa-external-link"></i> View Full Image').show();
            html = '<div style="background:#fff; padding:15px; border-radius:4px;"><img src="' + filePath + '" class="img-responsive" style="max-height:80vh; margin:0 auto; box-shadow:0 2px 10px rgba(0,0,0,0.15);"></div>';
        }

        $('#designPreviewContent').html(html);
        $('#designPreviewModal').modal('show');
    }
});

// Initialize DataTables for Pagination and Live Search
$(document).ready(function() {
    if ($.fn.DataTable) {
        if ($.fn.DataTable.isDataTable('#qc_designs_table')) {
            $('#qc_designs_table').DataTable().destroy();
        }
        $('#qc_designs_table').DataTable({
            "order": [],
            "pageLength": 10,
            "lengthMenu": [[10, 25, 50, 100, -1], [10, 25, 50, 100, "All"]],
            "language": {
                "search": "<span style='font-weight:600; color:#334155; margin-right:5px;'><i class='fa fa-search text-muted'></i> Live Filter:</span>",
                "searchPlaceholder": "Search (e.g. Upendra Rai, HC101827)...",
                "lengthMenu": "Show _MENU_ entries",
                "info": "Showing <strong>_START_</strong> to <strong>_END_</strong> of <strong>_TOTAL_</strong> entries",
                "infoEmpty": "Showing 0 to 0 of 0 entries",
                "infoFiltered": "(filtered from _MAX_ total entries)",
                "emptyTable": "No designs found matching the criteria",
                "paginate": {
                    "first": "<i class='fa fa-angle-double-left'></i>",
                    "last": "<i class='fa fa-angle-double-right'></i>",
                    "next": "<i class='fa fa-angle-right'></i>",
                    "previous": "<i class='fa fa-angle-left'></i>"
                }
            },
            "dom": "<'row'<'col-sm-6'l><'col-sm-6'f>>" +
                   "<'row'<'col-sm-12'tr>>" +
                   "<'row'<'col-sm-5'i><'col-sm-7'p>>"
        });
    }
});
</script>

<style>
#qc_designs_table_wrapper {
    margin-top: 5px;
}
#qc_designs_table_wrapper .dataTables_length {
    margin-bottom: 12px;
}
#qc_designs_table_wrapper .dataTables_length select {
    border-radius: 4px;
    height: 32px;
    padding: 2px 8px;
    margin: 0 4px;
    border: 1px solid #cbd5e1;
}
#qc_designs_table_wrapper .dataTables_filter {
    margin-bottom: 12px;
    text-align: right;
}
#qc_designs_table_wrapper .dataTables_filter input {
    border-radius: 6px;
    height: 34px;
    padding: 6px 12px;
    min-width: 250px;
    border: 1px solid #cbd5e1;
    margin-left: 4px;
    display: inline-block;
}
#qc_designs_table_wrapper .dataTables_filter input:focus {
    border-color: #0284c7;
    outline: none;
    box-shadow: 0 0 0 2px rgba(2, 132, 199, 0.2);
}
#qc_designs_table_wrapper .dataTables_paginate {
    text-align: right;
}
#qc_designs_table_wrapper .dataTables_paginate .pagination {
    margin: 8px 0;
}
#qc_designs_table_wrapper .dataTables_info {
    padding-top: 14px;
    font-size: 13px;
    color: #64748b;
}
.qc-stat-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 14px rgba(0,0,0,0.08) !important;
}
.nav-tabs-custom > .nav-tabs > li.active {
    border-top: 3px solid #23b7e5;
    margin-bottom: -2px;
}
.nav-tabs-custom > .nav-tabs > li.active > a {
    border-top: none;
    background-color: #ffffff;
    color: #0f172a;
    font-weight: 700;
}
.nav-tabs-custom > .nav-tabs > li > a {
    color: #64748b;
    border-radius: 6px 6px 0 0;
    transition: all 0.15s ease;
}
.nav-tabs-custom > .nav-tabs > li > a:hover {
    color: #0f172a;
    background: #f1f5f9;
}
.mr-xs {
    margin-right: 5px;
}
.mr-sm {
    margin-right: 8px;
}
.m-b-sm {
    margin-bottom: 12px;
}
</style>
