<?php
$get_client_id  = $this->input->get('client_id', true);
$get_status     = $this->input->get('status', true);
$get_is_recived = $this->input->get('is_recived', true);
$get_start_date = $this->input->get('start_date', true);
$get_end_date   = $this->input->get('end_date', true);
?>

<div class="panel panel-custom" style="margin-top:10px">
    <div class="panel-heading">
        <div class="panel-title">
            <strong>Modular Dispatch List</strong>
        </div>
    </div>

    <div class="panel-body">

        <!-- Filter Bar -->
        <form method="get" action="" class="form-horizontal mb-lg">
            <div class="row" style="margin-bottom: 15px;">

                <div class="col-md-2">
                    <label>Client ID</label>
                    <input type="text" name="client_id" class="form-control" placeholder="Search Client ID" value="<?= html_escape($get_client_id) ?>">
                </div>

                <div class="col-md-2">
                    <label>Status</label>
                    <select name="status" class="form-control">
                        <option value="">All Status</option>
                        <option value="Approved" <?= ($get_status == 'Approved') ? 'selected' : '' ?>>Accepted</option>
                        <option value="Pending" <?= ($get_status == 'Pending') ? 'selected' : '' ?>>Pending</option>
                        <option value="Reject" <?= ($get_status == 'Reject') ? 'selected' : '' ?>>Reject</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label>Received Status</label>
                    <select name="is_recived" class="form-control">
                        <option value="">All</option>
                        <option value="1" <?= ($get_is_recived === '1') ? 'selected' : '' ?>>Received</option>
                        <option value="0" <?= ($get_is_recived === '0') ? 'selected' : '' ?>>Not Received</option>
                    </select>
                </div>

                <div class="col-md-2">
                    <label>From Date</label>
                    <input type="date" name="start_date" class="form-control" value="<?= html_escape($get_start_date) ?>">
                </div>

                <div class="col-md-2">
                    <label>To Date</label>
                    <input type="date" name="end_date" class="form-control" value="<?= html_escape($get_end_date) ?>">
                </div>

                <div class="col-md-2" style="margin-top: 24px;">
                    <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                    <a href="<?= current_url(); ?>" class="btn btn-default btn-sm">Reset</a>
                </div>

            </div>
        </form>

        <!-- Dispatch List Table -->
        <div class="table-responsive">
            <table class="table table-striped table-bordered" cellspacing="0" width="100%">
                <thead>
                    <tr>
                        <th>Client</th>
                        <th>Lot Type</th>
                        <th>Images / Files</th>
                        <th>Status</th>
                        <th>Received Status</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($dispatch_list)): ?>
                        <?php foreach ($dispatch_list as $item): ?>
                            <?php $full_addr = format_client_full_address($item, 'client_'); ?>
                            <tr>
                                <td style="max-width: 280px;">
                                    <a href="<?= base_url('admin/client/details/' . (int)$item->client_id . '/dispatch') ?>" target="_blank" style="font-weight: 600;">
                                        <?= html_escape($item->client_name) ?><?= !empty($item->client_sr_id) ? ' (' . html_escape($item->client_sr_id) . ')' : '' ?>
                                    </a>
                                    <?php if (!empty($full_addr)): ?>
                                        <div style="font-size: 11.5px; color: #475569; margin-top: 3px; line-height: 1.35;">
                                            <i class="fa fa-map-marker text-primary"></i> <?= html_escape($full_addr) ?>
                                        </div>
                                    <?php endif; ?>
                                    <div style="font-size: 11px; color: #334155; margin-top: 4px; line-height: 1.4;">
                                        <div>
                                            <i class="fa fa-user-secret text-info"></i> <strong>Project Manager:</strong>
                                            <?= !empty($item->assigned_pm) ? html_escape($item->assigned_pm) : '<span class="text-muted">-</span>' ?>
                                        </div>
                                        <div>
                                            <i class="fa fa-user text-success"></i> <strong>Supervisor:</strong>
                                            <?= !empty($item->assigned_supervisor) ? html_escape($item->assigned_supervisor) : '<span class="text-muted">-</span>' ?>
                                        </div>
                                    </div>
                                </td>



                                <td>
                                    <strong><?= !empty($item->file_name) ? html_escape($item->file_name) : '-' ?></strong>
                                    <?php if (!empty($item->modular_type)): ?>
                                        <span class="label label-<?= ($item->modular_type === 'Full') ? 'success' : 'info' ?>" style="margin-left:5px; font-size:10px;">
                                            <?= html_escape($item->modular_type) ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php
                                    $files = json_decode($item->upload_file);
                                    if (!empty($files)) {
                                        foreach ($files as $file) {
                                            $filePath = base_url($file->path);
                                            $fExt = strtolower(pathinfo((string)$file->path, PATHINFO_EXTENSION));
                                            $fIsVid = !empty($file->is_video) || in_array($fExt, ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'], true);
                                            if (!empty($file->is_image) || in_array($fExt, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
                                                echo '<img src="' . $filePath . '" width="50" height="40" class="preview-design" data-path="' . $filePath . '" data-type="image" style="cursor:pointer; object-fit:cover; margin-right:5px; border:1px solid #ccc;">';
                                            } elseif ($fIsVid) {
                                                echo '<a href="javascript:void(0)" class="preview-design label label-primary" data-path="' . $filePath . '" data-type="video" style="margin-right:5px; background:#7c3aed;"><i class="fa fa-video-camera"></i> Video</a>';
                                            } else {
                                                echo '<a href="javascript:void(0)" class="preview-design label label-info" data-path="' . $filePath . '" data-type="pdf" style="margin-right:5px;">' . $file->fileName . '</a>';
                                            }
                                        }
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <span class="label label-<?= ($item->status == 'Approved') ? 'success' : (($item->status == 'Reject') ? 'danger' : 'warning') ?>">
                                        <?= ($item->status == 'Approved') ? 'Accepted' : (!empty($item->status) ? html_escape($item->status) : 'Pending') ?>
                                    </span>

                                    <?php if ($item->status == 'Reject' && !empty($item->remark)): ?>
                                        <p class="text-danger small" style="margin-top:4px; margin-bottom:0;"><?= $item->remark ?></p>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($item->is_recived == 1): ?>
                                        <span class="label label-success">Received</span>
                                        <?php if (!empty($item->recived_date)): ?>
                                            <br><small><?= date('d-m-Y', strtotime($item->recived_date)) ?></small>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <span class="label label-default">Not Received</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= !empty($item->created_date) ? date('d M Y h:i A', strtotime($item->created_date)) : '-' ?></td>
                            </tr>

                            <!-- Item Query Logs (If exists) -->
                            <?php if (!empty($item->queries)): ?>
                                <tr>
                                    <td colspan="6" style="padding: 5px 15px; background: #fafafa;">
                                        <small><strong>Queries / Remarks History:</strong></small>
                                        <?php foreach ($item->queries as $q): ?>
                                            <?php
                                            $qcode = !empty($q->query_code) ? $q->query_code : ('MOD-QRY-' . str_pad((string)(int)$q->id, 5, '0', STR_PAD_LEFT));
                                            $q_status = !empty($q->status) ? $q->status : 'Pending';
                                            $q_is_resolved = ($q_status === 'Resolved');
                                            $q_is_rd_req   = ($q_status === 'Re-Dispatch Required');
                                            $q_is_rd_rec   = ($q_status === 'Re-Dispatch Received');
                                            ?>
                                            <div style="background:<?= $q_is_resolved ? '#ecfdf5' : ($q_is_rd_req ? '#f5f3ff' : ($q_is_rd_rec ? '#eff6ff' : '#ffebdf')) ?>; padding:6px 10px; border-radius:4px; margin-top:4px; font-size:12px; border:1px solid <?= $q_is_resolved ? '#bbf7d0' : ($q_is_rd_req ? '#ddd6fe' : ($q_is_rd_rec ? '#bfdbfe' : '#fed7aa')) ?>;">
                                                <span class="label" style="background:#0f172a; color:#fff; margin-right:6px;"><?= html_escape($qcode) ?></span>
                                                <?php if (!empty($q->query_type)): ?>
                                                    <span class="label label-danger" style="margin-right:6px;"><?= html_escape($q->query_type) ?></span>
                                                <?php endif; ?>
                                                <?php if ($q_is_resolved): ?>
                                                    <span class="label label-success" style="margin-right:6px;">Final Resolved</span>
                                                <?php elseif ($q_is_rd_rec): ?>
                                                    <span class="label label-primary" style="margin-right:6px;">Re-Dispatch Received</span>
                                                <?php elseif ($q_is_rd_req): ?>
                                                    <span class="label" style="background:#7c3aed; color:#fff; margin-right:6px;">Re-Dispatch Required</span>
                                                <?php else: ?>
                                                    <span class="label label-warning" style="margin-right:6px;">Pending</span>
                                                <?php endif; ?>
                                                <?php if (!empty($q->box_no)): ?>
                                                    <span style="margin-right:8px;"><strong><?= ($q->query_type === 'Validation Error / Additional Requirement') ? 'Box No / Area' : 'Box No' ?>:</strong> <?= html_escape($q->box_no) ?></span>
                                                <?php endif; ?>
                                                <?php if (!empty($q->received_size)): ?>
                                                    <span style="margin-right:8px;"><strong>Received Size:</strong> <?= html_escape($q->received_size) ?></span>
                                                <?php endif; ?>
                                                <?php if (!empty($q->required_size)): ?>
                                                    <span style="margin-right:8px;"><strong>Required Size:</strong> <?= html_escape($q->required_size) ?></span>
                                                <?php endif; ?>
                                                <?php if (!empty($q->reason_of_requirement)): ?>
                                                    <div><strong>Reason:</strong> <?= html_escape($q->reason_of_requirement) ?></div>
                                                <?php endif; ?>
                                                <strong>Query:</strong> <?= html_escape($q->remarks) ?> |
                                                <small>By: <?= html_escape($q->fullname ?? 'N/A') ?> (<?= date('d-m-Y h:i A', strtotime($q->created_date)) ?>)</small>

                                                <?php if (!empty($q->file_name)): ?>
                                                    <?php
                                                    $q_filePath = base_url('uploads/' . $q->file_name);
                                                    $ext = strtolower(pathinfo($q->file_name, PATHINFO_EXTENSION));
                                                    $is_img = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
                                                    $is_vid = in_array($ext, ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'], true);
                                                    ?>
                                                    <span style="margin-left: 10px;">
                                                        <a href="javascript:void(0)" class="preview-design label <?= $is_vid ? 'label-info' : 'label-primary' ?>" data-path="<?= $q_filePath ?>" data-type="<?= $is_img ? 'image' : ($is_vid ? 'video' : 'pdf') ?>"><?= $is_vid ? 'View Video' : 'View Attachment' ?></a>
                                                    </span>
                                                <?php endif; ?>
                                                <?php if ($q_is_resolved && !empty($q->resolve_remarks)): ?>
                                                    <div style="margin-top:4px; padding-top:4px; border-top:1px dashed #86efac; color:#14532d;">
                                                        <strong>Resolution:</strong> <?= html_escape($q->resolve_remarks) ?>
                                                        <small>(By: <?= html_escape($q->resolved_by_name ?? 'N/A') ?><?= !empty($q->resolved_at) ? ' | ' . date('d-m-Y h:i A', strtotime($q->resolved_at)) : '' ?>)</small>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php endforeach; ?>
                                    </td>
                                </tr>
                            <?php endif; ?>

                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center">No Dispatch Items Found</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>
</div>

<!-- Preview Modal -->
<div class="modal fade" id="designPreviewModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Dispatch Image/File Preview</h4>
            </div>
            <div class="modal-body text-center" id="designPreviewContent"></div>
        </div>
    </div>
</div>

<script>
    $(document).on('click', '.preview-design', function() {
        var filePath = $(this).data('path');
        var fileType = $(this).data('type');
        var html = '';

        if (fileType === 'image') {
            html = '<img src="' + filePath + '" class="img-responsive" style="margin:0 auto; max-height: 500px;">';
        } else if (fileType === 'video' || /\.(mp4|mov|webm|avi|mkv|m4v|3gp)(\?|$)/i.test(filePath || '')) {
            html = '<video src="' + filePath + '" controls autoplay style="width:100%; max-height: 500px; background:#000; border-radius:6px;"></video>';
        } else if (filePath.toLowerCase().endsWith('.pdf')) {
            html = '<iframe src="' + filePath + '" width="100%" height="500px"></iframe>';
        } else {
            html = '<a href="' + filePath + '" target="_blank" class="btn btn-primary">Download File</a>';
        }

        $('#designPreviewContent').html(html);
        $('#designPreviewModal').modal('show');
    });
</script>