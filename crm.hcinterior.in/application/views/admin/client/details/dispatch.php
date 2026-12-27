
<?php
                           $url = $this->uri->segment(5);
                           $kt_request = $this->db
                            ->where('client_id', $client_details->client_id)
                            ->where('request_type', 'dispatch')
                            ->order_by('id', 'DESC')
                            ->get('tbl_client_service_request')
                            ->row();   // sirf ek record

                           $user_id = $this->session->userdata('user_id');
                           $user_type          = $this->session->userdata('user_type'); 
                           $designation_id     = $this->session->userdata('designations_id');
                           $assign_team = $this->db->where('user_id', $user_id)->get('tbl_client_assign_team')->row();  



//     $dispatchRequest = $this->db
//     ->select('dispatch_date')
//     ->where('client_id', $client_details->client_id)
//     ->limit(1)
//     ->get('timeline_manual_dates')
//     ->row();
// print_r( $dispatchRequest );
// $dispatch_request_date = '-';

// if (!empty($dispatchRequest->request_date) && $dispatchRequest->request_date != '00-00-0000') {
//     $dispatch_request_date = $dispatchRequest;
// }


$dispatchRequest = $this->db
    ->select('dispatch_date')
    ->where('client_id', $client_details->client_id)
    ->limit(1)
    ->get('timeline_manual_dates')
    ->row();

$dispatch_request_date = '-';

if (
    !empty($dispatchRequest->dispatch_date) &&
    $dispatchRequest->dispatch_date != '00-00-0000' &&
    $dispatchRequest->dispatch_date != '0000-00-00'
) {
    $dispatch_request_date = date(
        'd-m-Y',
        strtotime($dispatchRequest->dispatch_date)
    );
}

// Payment calculation for Dispatch Approval Gate
$dispatch_payment         = get_client_dispatch_payment_summary($client_details->client_id, $client_details);
$is_full_payment_received = !empty($dispatch_payment['is_full_payment_received']);
?>
 

<section class="panel panel-custom">
    <div class="request">
    <div class="panel-heading">
        <div class="panel-title">
            <strong>
                <?= lang('Request Dispatch') ?> | <b class="blink-green"><?php echo $dispatch_request_date;?></b>
            </strong>


        </div>
    </div>

    <div class="panel-body">
 
        <!-- Payment Verification Banner for Dispatch (No amounts displayed) -->
        <div class="alert <?= $is_full_payment_received ? 'alert-success' : 'alert-danger' ?>" style="margin-bottom: 15px; border-left: 4px solid <?= $is_full_payment_received ? '#10b981' : '#ef4444' ?>; border-radius: 4px; padding: 12px 16px;">
            <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                <div>
                    <i class="fa <?= $is_full_payment_received ? 'fa-check-circle' : 'fa-lock' ?>" style="font-size:16px; margin-right:6px; color:<?= $is_full_payment_received ? '#10b981' : '#ef4444' ?>;"></i>
                    <strong>Payment Status (Dispatch):</strong>
                    <?php if (!$is_full_payment_received) { ?>
                        Payment is pending. Full payment is required before dispatch acceptance.
                    <?php } else { ?>
                        Full payment completed. Dispatch request is eligible for acceptance.
                    <?php } ?>
                </div>
                <?php if (!$is_full_payment_received) { ?>
                    <span class="label label-danger" style="font-size:11px; padding:4px 9px;"><i class="fa fa-lock"></i> Acceptance Locked (Payment Pending)</span>
                <?php } else { ?>
                    <span class="label label-success" style="font-size:11px; padding:4px 9px;"><i class="fa fa-check"></i> Payment Verified</span>
                <?php } ?>
            </div>
        </div>

        <div class="request_box">
            <?php if (empty($kt_request)) { ?>
            <div class="panel panel-default" style="margin-bottom: 10px;">
                <div class="panel-body">
                    <form action="<?= base_url('admin/client/new_client_request') ?>" method="post"
                        class="form-horizontal">

                        <input type="hidden" name="client_id" value="<?= $client_details->client_id ?>">
                        <input type="hidden" name="request_type" value="dispatch">

                        <?php $can_ready_for_dispatch = ($user_type == 1 || check_permission('ready_for_dispatch')); ?>
                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                            <div>
                                <strong>Dispatch Request</strong>
                                <?php if ($can_ready_for_dispatch) { ?>
                                    <span class="text-muted" style="margin-left:8px; font-size:12px;">Click to submit Ready for Dispatch request.</span>
                                <?php } else { ?>
                                    <span class="text-muted" style="margin-left:8px; font-size:12px;">Pending dispatch request submission.</span>
                                <?php } ?>
                            </div>

                            <div>
                                <?php if ($can_ready_for_dispatch) { ?>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-paper-plane"></i> Ready for Dispatch
                                </button>
                                <?php } ?>
                            </div>
                        </div>

                    </form>
                </div>
            </div>
            <?php } ?>


            <?php if (!empty($kt_request)) { ?>


            <div class="row" style="display:flex; align-items:center; flex-wrap:wrap;">
                <div class="col-sm-3">
                    <strong>Request Type</strong> :
                    <span class="text-primary"><?php echo $kt_request->request_type;?></span>
                </div>

                <div class="col-sm-4">
                    <strong>Status</strong> :
                    <span class="label label-<?= 
                    $kt_request->status == 'Approved' ? 'success' :
                    ($kt_request->status == 'Reject' ? 'danger' : 'warning')
                ?>">
                        <?= ($kt_request->status == 'Approved') ? 'Accepted' : html_escape($kt_request->status) ?> 
                    </span>

                    <?php if (!$is_full_payment_received && $kt_request->status == 'Approved') { ?>
                        <span class="label label-danger" title="Full payment is pending" style="margin-left:4px; font-size:10px;">
                            <i class="fa fa-exclamation-triangle"></i> Unpaid
                        </span>
                    <?php } ?>

                    <?php if($kt_request->status == 'Reject') { ?>
                    <p> <?php echo $kt_request->remark;?>
                    </p>
                    <?php } ?>
                </div>

                <div class="col-sm-5 text-right" style="display:flex; align-items:center; justify-content:flex-end; gap:8px; flex-wrap:wrap;">
                    <?php
                    $disabled = ($kt_request->status == 'Approved') ? 'disabled' : '';
                    if ($user_type == 1 || check_permission('dispatch_date_approval')) {  
                    ?>
                        <?php if (!$is_full_payment_received) { ?>
                            <?php if ($kt_request->status == 'Approved') { ?>
                                <button class="btn btn-warning approve_request_btn" data-toggle="modal"
                                    data-target="#approveHandOverModal" data-design_id="<?= $kt_request->id ?>"
                                    data-client_id="<?= $kt_request->client_id ?>" title="Payment is pending! Change status or Hold">
                                    <i class="fa fa-warning"></i> Change Status
                                </button>
                            <?php } else { ?>
                                <button type="button" class="btn btn-danger disabled" style="cursor:not-allowed;"
                                    onclick="alert('Cannot accept dispatch request!\n\nFull payment is required before dispatch can be accepted.\nPlease verify payment status in the Payment Record tab.');"
                                    title="Full payment is pending. Acceptance is locked.">
                                    <i class="fa fa-lock"></i> Payment Pending
                                </button>
                            <?php } ?>
                        <?php } else { ?>
                            <button class="btn btn-success approve_request_btn" data-toggle="modal"
                                data-target="#approveHandOverModal" data-design_id="<?= $kt_request->id ?>"
                                data-client_id="<?= $kt_request->client_id ?>" <?= $disabled ?>>
                                <i class="fa fa-check"></i>
                                <?= ($kt_request->status == 'Approved') ? 'Accepted Request' : 'Accept Request' ?>
                            </button>
                        <?php } ?>
                    <?php } ?>

                    <?php if (!empty($kt_request->status) && $user_type == 1) { ?>
                        <a href="<?= base_url('admin/client/reset_dispatch_request_status/' . $kt_request->id . '/' . $client_details->client_id) ?>" 
                           class="btn btn-default btn-sm" 
                           title="Reset status to Pending" 
                           onclick="return confirm('Are you sure you want to reset this dispatch request status to Pending?');">
                            <i class="fa fa-refresh"></i> Reset
                        </a>
                    <?php } ?>
                </div>

            </div>




            <?php } ?>
        </div>

    

    </div>
    </div>

    

<div class="modal fade" id="approveHandOverModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-sm" role="document">
        <div class="modal-content">

            <div class="modal-header <?= $is_full_payment_received ? 'bg-success' : 'bg-warning' ?>">
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
                <h4 class="modal-title"><?= $is_full_payment_received ? 'Accept Dispatch Request' : 'Dispatch Request Status' ?></h4>
            </div>

            <form action="<?= base_url('admin/client/client_request_status') ?>" method="post">

                <div class="modal-body text-center">

                    <input type="hidden" name="design_id" id="approve_design_id">
                    <input type="hidden" name="client_id" id="status_client_id">
                    
                    <?php if (!$is_full_payment_received) { ?>
                        <div class="alert alert-danger text-left" style="font-size:12px; margin-bottom:12px; padding:8px 10px;">
                            <i class="fa fa-lock"></i> <strong>Acceptance Locked:</strong><br>
                            Payment is pending. Dispatch cannot be accepted until full payment is received.
                        </div>
                    <?php } ?>

                    <div class="form-group text-left">
                        <label>Select Status <span class="text-danger">*</span></label>
                        <select class="form-control" name="status" id="request_status" required>
                            <?php if ($is_full_payment_received) { ?>
                                <option value="Approved">Accepted</option>
                            <?php } else { ?>
                                <option value="Approved" disabled style="color:#a1a1aa;">Accepted (Locked - Payment Pending)</option>
                            <?php } ?>
                            <option value="Reject">Hold</option>
                            <?php if ($user_type == 1) { ?>
                                <option value="Reset">Reset (Set to Pending)</option>
                            <?php } ?>
                        </select>
                    </div>

                    <!-- Remarks Field -->
                    <div class="form-group" id="remarks_box" style="display:none;">
                        <textarea name="remark" id="remarks_text" class="form-control"
                            placeholder="Enter remarks"></textarea>
                    </div>

                    <p>
                        Are you sure you want to <strong>Update</strong><br>
                        this request?
                    </p>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">
                        Cancel
                    </button>
                    <button type="submit" class="btn btn-primary">
                        Submit
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>


<script>
$(document).on('click', '.approve_request_btn', function() {
    var design_id = $(this).data('design_id');
    var client_id = $(this).data('client_id');
    $('#approve_design_id').val(design_id);
    $('#status_client_id').val(client_id);
});


$(document).on('change', '#request_status', function() {

    var status = $(this).val();

    if (status === 'Reject') {
        $('#remarks_box').show();
        $('#remarks_text').prop('required', true);
    } else {
        $('#remarks_box').hide();
        $('#remarks_text').prop('required', false);
        $('#remarks_text').val('');
    }

});
</script>
</section>







    <?php if (!empty($kt_request) && $kt_request->status == 'Approved') { ?>
<?php
$can_dispatch_item_photos_add_edit = ($user_type == 1 || check_permission('dispatch_item_photos_add_edit'));
$can_dispatch_item_approve_request = ($user_type == 1 || check_permission('dispatch_item_approve_request'));
$can_dispatch_item_field_check     = ($user_type == 1 || check_permission('dispatch_item_field_check'));
$can_dispatch_item_status          = ($user_type == 1 || check_permission('dispatch_item_status'));
$can_dispatch_item_query_add       = ($user_type == 1 || check_permission('dispatch_item_query_add'));
$can_dispatch_item_query_resolve   = ($user_type == 1 || check_permission('dispatch_item_query_resolve'));

if (!function_exists('dispatch_item_is_edit_locked')) {
    function dispatch_item_is_edit_locked($design, $dispatch_queries_map = []) {
        if (empty($design)) {
            return false;
        }
        $st = !empty($design->status) ? $design->status : '';
        if (in_array($st, ['Approved', 'Reject'], true)) {
            return true;
        }
        if (!empty($design->field_dispatch_status) && $design->field_dispatch_status === 'Field Dispatched') {
            return true;
        }
        if (!empty($design->is_recived) && (int)$design->is_recived === 1) {
            return true;
        }
        if (!empty($dispatch_queries_map[(int)$design->id])) {
            return true;
        }
        return false;
    }
}

if (!function_exists('dispatch_item_format_query_code')) {
    function dispatch_item_format_query_code($q)
    {
        if (is_object($q) && !empty($q->query_code)) {
            return (string)$q->query_code;
        }
        $qid = is_object($q) ? (int)($q->id ?? 0) : (int)$q;
        return 'MOD-QRY-' . str_pad((string)$qid, 5, '0', STR_PAD_LEFT);
    }
}

if (!function_exists('dispatch_item_render_lot_label')) {
    function dispatch_item_render_lot_label($design_obj)
    {
        $name      = !empty($design_obj->file_name) ? html_escape($design_obj->file_name) : '-';
        $mtype     = !empty($design_obj->modular_type) ? trim((string)$design_obj->modular_type) : '';
        $parent_q  = !empty($design_obj->parent_query_id) ? (int)$design_obj->parent_query_id : 0;
        $html      = '';
        if ($parent_q > 0 || $mtype === 'Re-Dispatch') {
            $html .= '<span class="label" style="background:#7c3aed; color:#fff; margin-right:5px; font-size:10px; vertical-align:middle;"><i class="fa fa-retweet"></i> Re-Dispatch</span> ';
        }
        $html .= '<strong>' . $name . '</strong>';
        if ($mtype === 'Full') {
            $html .= ' <span class="label label-success" style="margin-left:5px; font-size:10px; vertical-align:middle;"><i class="fa fa-check-circle"></i> Full</span>';
        } elseif ($mtype === 'Partial') {
            $html .= ' <span class="label label-info" style="margin-left:5px; font-size:10px; vertical-align:middle;">Partial</span>';
        }
        return $html;
    }
}

if (!function_exists('dispatch_item_redispatch_step_summary')) {
    function dispatch_item_redispatch_step_summary($rd_item)
    {
        if (empty($rd_item)) {
            return ['label' => 'Waiting for Step 1 Re-Dispatch Upload', 'cls' => 'warning', 'in_progress' => false];
        }
        $st = !empty($rd_item->status) ? $rd_item->status : 'Pending';
        if ($st === 'Reject') {
            return ['label' => 'Re-Dispatch Rejected (Re-upload in Step 1)', 'cls' => 'danger', 'in_progress' => false];
        }
        if ($st !== 'Approved') {
            return ['label' => 'Step 1 Uploaded — Awaiting Step 2 Acceptance', 'cls' => 'info', 'in_progress' => true];
        }
        $fst = !empty($rd_item->field_dispatch_status) ? $rd_item->field_dispatch_status : 'Pending';
        if ($fst !== 'Field Dispatched') {
            return ['label' => 'Step 2 Accepted — Awaiting Step 3 Field Check', 'cls' => 'info', 'in_progress' => true];
        }
        if (empty($rd_item->is_recived) || (int)$rd_item->is_recived !== 1) {
            return ['label' => 'Step 3 Field Dispatched — Awaiting Step 4 Receive', 'cls' => 'primary', 'in_progress' => true];
        }
        return ['label' => 'Step 4 Received at Site — Ready for Final Resolve', 'cls' => 'success', 'in_progress' => false];
    }
}

$three_d_design = get_result('tbl_client_dispatch', array('client_id' => $client_details->client_id));

$dispatch_client_lot_row = $this->db->select('allow_extended_dispatch_lots')
    ->where('client_id', (int)$client_details->client_id)
    ->get('tbl_client')
    ->row();
$allow_extended_lots = !empty($dispatch_client_lot_row) && (int)$dispatch_client_lot_row->allow_extended_dispatch_lots === 1;

$standard_lots = ['Lot 1', 'Lot 2', 'Lot 3', 'Lot 4', 'Lot 5'];
$used_lots_map = [];
$full_dispatch_row = null;
$editing_id = !empty($design_info) ? (int)$design_info->id : 0;

if (!empty($three_d_design)) {
    foreach ($three_d_design as $d_chk) {
        $is_rd_row = (!empty($d_chk->parent_query_id) && (int)$d_chk->parent_query_id > 0) || (isset($d_chk->modular_type) && $d_chk->modular_type === 'Re-Dispatch');
        if ($is_rd_row) {
            continue;
        }
        $d_status = isset($d_chk->status) ? $d_chk->status : '';
        if (!empty($d_chk->modular_type) && $d_chk->modular_type === 'Full' && $d_status !== 'Reject') {
            $full_dispatch_row = $d_chk;
        }
        if ($d_status !== 'Reject' && (int)$d_chk->id !== $editing_id) {
            $chk_lot_name = trim((string)($d_chk->file_name ?? ''));
            if (in_array($chk_lot_name, $standard_lots, true)) {
                $used_lots_map[$chk_lot_name] = true;
            }
        }
    }
}

$expected_next_lot = null;
foreach ($standard_lots as $cand_lot) {
    if (!isset($used_lots_map[$cand_lot])) {
        $expected_next_lot = $cand_lot;
        break;
    }
}

$is_editing_full_row = !empty($design_info) && !empty($full_dispatch_row) && (int)$design_info->id === (int)$full_dispatch_row->id;
$is_full_dispatch_locked = !empty($full_dispatch_row) && !$is_editing_full_row;
$is_extended_lot_gate_blocked = empty($design_info)
    && !$is_full_dispatch_locked
    && $expected_next_lot !== null
    && in_array($expected_next_lot, ['Lot 4', 'Lot 5'], true)
    && !$allow_extended_lots;
$is_all_lots_completed_lock = empty($design_info) && !$is_full_dispatch_locked && ($expected_next_lot === null);
$is_lot_creation_blocked = $is_full_dispatch_locked || $is_extended_lot_gate_blocked || $is_all_lots_completed_lock;

// Batch-fetch queries & comments across all dispatch items of this client (avoid N+1 queries)
$dispatch_queries_map        = [];
$dispatch_items_by_id        = [];
$all_client_queries          = [];
$dispatch_query_comments_map = [];
$pending_redispatch_queries  = [];
if (!empty($three_d_design)) {
    foreach ($three_d_design as $d_map_row) {
        $dispatch_items_by_id[(int)$d_map_row->id] = $d_map_row;
    }
    $dispatch_ids = array_keys($dispatch_items_by_id);
    if (!empty($dispatch_ids)) {
        $all_q = $this->db
            ->select('q.*, a.fullname, ru.fullname as resolved_by_name')
            ->from('tbl_client_dispatch_item_query q')
            ->join('tbl_account_details a', 'a.user_id = q.uploaded_by', 'left')
            ->join('tbl_account_details ru', 'ru.user_id = q.resolved_by', 'left')
            ->where_in('q.dispatch_id', $dispatch_ids)
            ->order_by('q.id', 'DESC')
            ->get()
            ->result();

        $all_qids = [];
        foreach ($all_q as $qr) {
            if (empty($qr->query_code)) {
                $qr->query_code = dispatch_item_format_query_code($qr->id);
            }
            $all_qids[] = (int)$qr->id;
            $dispatch_queries_map[(int)$qr->dispatch_id][] = $qr;
            $all_client_queries[] = $qr;

            // Collect queries waiting for Step 1 Re-Dispatch upload
            if (in_array($qr->status ?? 'Pending', ['Re-Dispatch Required', 'Re-Dispatch Received'], true)) {
                $active_rd_id = !empty($qr->active_redispatch_id) ? (int)$qr->active_redispatch_id : 0;
                $active_rd = ($active_rd_id > 0 && isset($dispatch_items_by_id[$active_rd_id])) ? $dispatch_items_by_id[$active_rd_id] : null;
                $rd_summary = dispatch_item_redispatch_step_summary($active_rd);
                if (($qr->status === 'Re-Dispatch Required' || $qr->status === 'Re-Dispatch Received') && !$rd_summary['in_progress'] && $qr->status === 'Re-Dispatch Required') {
                    $pending_redispatch_queries[] = $qr;
                }
            }
        }

        if (!empty($all_qids) && $this->db->table_exists('tbl_client_dispatch_query_comments')) {
            $cmt_rows = $this->db
                ->select('c.*, u.fullname as comment_by_name')
                ->from('tbl_client_dispatch_query_comments c')
                ->join('tbl_account_details u', 'u.user_id = c.created_by', 'left')
                ->where_in('c.query_id', $all_qids)
                ->order_by('c.id', 'ASC')
                ->get()
                ->result();
            foreach ($cmt_rows as $cr) {
                $dispatch_query_comments_map[(int)$cr->query_id][] = $cr;
            }
        }
    }
}

if ($url == 'dispatch' && $can_dispatch_item_photos_add_edit) {
    $id = $this->uri->segment(6);
    $design_info = !empty($id) ? $this->db->where('id', $id)->get('tbl_client_dispatch')->row() : null;
    if (!empty($design_info) && dispatch_item_is_edit_locked($design_info, $dispatch_queries_map)) {
        $id = null;
        $design_info = null;
    }
} else {
    $id = null;
    $design_info = null;
}

if (!function_exists('dispatch_item_render_media')) {
    function dispatch_item_render_media($upload_file_json) {
        $files = !empty($upload_file_json) ? json_decode($upload_file_json) : [];
        if (empty($files) || !is_array($files)) {
            return '<span class="text-muted">-</span>';
        }
        $out = '<div style="display:flex; flex-wrap:wrap; gap:6px; align-items:center;">';
        foreach ($files as $file) {
            if (empty($file->path)) {
                continue;
            }
            $furl = base_url($file->path);
            $ext  = strtolower(pathinfo($file->path, PATHINFO_EXTENSION));
            $is_video = !empty($file->is_video) || in_array($ext, ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'], true);
            if (!empty($file->is_image) || in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true)) {
                $out .= '<img src="' . html_escape($furl) . '" width="56" height="44" class="preview-design" '
                      . 'data-path="' . html_escape($furl) . '" data-type="image" '
                      . 'style="cursor:pointer; object-fit:cover; border-radius:4px; border:1px solid #cbd5e1;">';
            } elseif ($is_video) {
                $fname = !empty($file->fileName) ? $file->fileName : 'Video';
                $out .= '<a href="javascript:void(0)" class="btn btn-xs btn-primary preview-design" '
                      . 'data-path="' . html_escape($furl) . '" data-type="video" title="' . html_escape($fname) . '">'
                      . '<i class="fa fa-video-camera"></i> Video</a>';
            } else {
                $fname = !empty($file->fileName) ? $file->fileName : 'View File';
                $out .= '<a href="javascript:void(0)" class="btn btn-xs btn-info preview-design" '
                      . 'data-path="' . html_escape($furl) . '" data-type="pdf">'
                      . '<i class="fa fa-file-pdf-o"></i> ' . html_escape($fname) . '</a>';
            }
        }
        $out .= '</div>';
        return $out;
    }
}

if (!function_exists('dispatch_item_render_status')) {
    function dispatch_item_render_status($design, $show_received = true, $show_field_check = true) {
        $st = !empty($design->status) ? $design->status : 'Pending';
        $st_label = ($st === 'Approved') ? 'Accepted' : $st;
        $cls = ($st == 'Approved') ? 'success' : (($st == 'Reject') ? 'danger' : 'warning');
        $html = '<div><strong>Status:</strong> <span class="label label-' . $cls . '">' . html_escape($st_label) . '</span></div>';
        if ($st == 'Reject' && !empty($design->remark)) {
            $html .= '<div class="text-danger" style="font-size:11px; margin-top:3px;"><strong>Remark:</strong> ' . html_escape($design->remark) . '</div>';
        }
        if ($show_field_check && $st == 'Approved') {
            $fst = !empty($design->field_dispatch_status) ? $design->field_dispatch_status : 'Pending';
            if ($fst === 'Field Dispatched') {
                $html .= '<div style="margin-top:4px;"><span class="label label-info"><i class="fa fa-truck"></i> Field Dispatched</span></div>';
            } else {
                $html .= '<div style="margin-top:4px;"><span class="label label-warning">Field Check Pending</span></div>';
            }
        }
        if ($show_received) {
            if (!empty($design->is_recived) && (int)$design->is_recived === 1) {
                $html .= '<div style="margin-top:4px;"><span class="label label-success">Received</span>';
                if (!empty($design->recived_date)) {
                    $html .= ' <small class="text-muted">' . date('d-m-Y', strtotime($design->recived_date)) . '</small>';
                }
                $html .= '</div>';
            } else {
                $html .= '<div style="margin-top:4px;"><span class="label label-default">Not Received</span></div>';
            }
        }
        return $html;
    }
}

if (!function_exists('dispatch_item_render_query_comments')) {
    function dispatch_item_render_query_comments($comments)
    {
        if (empty($comments)) {
            return '';
        }
        $html = '<div style="margin-top:8px; padding-top:6px; border-top:1px dashed #cbd5e1;">';
        $html .= '<div style="font-size:11px; font-weight:700; color:#334155; margin-bottom:5px;"><i class="fa fa-comments-o"></i> Query Comments &amp; Activity (' . count($comments) . ')</div>';
        foreach ($comments as $cm) {
            $act = !empty($cm->action_type) ? $cm->action_type : 'Comment';
            $badge_cls = 'default';
            if ($act === 'Resolved') {
                $badge_cls = 'success';
            } elseif ($act === 'Re-Dispatch Required') {
                $badge_cls = 'warning';
            } elseif ($act === 'Re-Dispatch Created' || $act === 'Field Dispatched') {
                $badge_cls = 'info';
            } elseif ($act === 'Re-Dispatch Received') {
                $badge_cls = 'primary';
            }
            $html .= '<div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:5px; padding:6px 8px; margin-bottom:5px; font-size:11.5px;">';
            $html .= '<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:4px; margin-bottom:3px;">';
            $html .= '<div><span class="label label-' . $badge_cls . '" style="font-size:10px; margin-right:5px;">' . html_escape($act) . '</span><strong>' . html_escape($cm->comment_by_name ?? 'User') . '</strong></div>';
            $html .= '<span class="text-muted" style="font-size:10.5px;">' . (!empty($cm->created_at) ? date('d-m-Y h:i A', strtotime($cm->created_at)) : '-') . '</span>';
            $html .= '</div>';
            $html .= '<div style="color:#1e293b;">' . nl2br(html_escape($cm->comment_text ?? '')) . '</div>';
            if (!empty($cm->media)) {
                $html .= '<div style="margin-top:4px;">' . dispatch_item_render_media($cm->media) . '</div>';
            }
            $html .= '</div>';
        }
        $html .= '</div>';
        return $html;
    }
}

if (!function_exists('dispatch_item_render_queries')) {
    function dispatch_item_render_queries($queries, $comments_map = [], $dispatch_items_by_id = [], $can_comment = false, $client_id = 0) {
        if (empty($queries)) {
            return '<span class="text-muted" style="font-size:12px;">No queries raised yet.</span>';
        }
        $html = '';
        foreach ($queries as $q) {
            $q_id        = (int)$q->id;
            $qcode       = dispatch_item_format_query_code($q);
            $q_status    = !empty($q->status) ? $q->status : 'Pending';
            $is_resolved = ($q_status === 'Resolved');
            $is_rd_req   = ($q_status === 'Re-Dispatch Required');
            $is_rd_rec   = ($q_status === 'Re-Dispatch Received');
            $q_comments  = isset($comments_map[$q_id]) ? $comments_map[$q_id] : [];

            $box_bg = $is_resolved ? '#ecfdf5' : ($is_rd_req ? '#f5f3ff' : ($is_rd_rec ? '#eff6ff' : '#ffebdf'));
            $box_bd = $is_resolved ? '#bbf7d0' : ($is_rd_req ? '#ddd6fe' : ($is_rd_rec ? '#bfdbfe' : '#fed7aa'));

            $html .= '<div style="background:' . $box_bg . '; padding:8px 10px; border-radius:6px; margin-bottom:6px; border:1px solid ' . $box_bd . ';">';
            $html .= '<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:6px; margin-bottom:4px;">';
            $html .= '<div>';
            $html .= '<span class="label" style="background:#0f172a; color:#ffffff; font-size:11px; margin-right:5px;">' . html_escape($qcode) . '</span>';
            if (!empty($q->query_type)) {
                $html .= '<span class="label label-danger" style="font-size:11px;">' . html_escape($q->query_type) . '</span>';
            }
            $html .= '</div>';
            if ($is_resolved) {
                $html .= '<span class="label label-success" style="font-size:10.5px;"><i class="fa fa-check-circle"></i> Final Resolved</span>';
            } elseif ($is_rd_rec) {
                $html .= '<span class="label label-primary" style="font-size:10.5px;"><i class="fa fa-check"></i> Re-Dispatch Received</span>';
            } elseif ($is_rd_req) {
                $html .= '<span class="label" style="background:#7c3aed; color:#fff; font-size:10.5px;"><i class="fa fa-retweet"></i> Re-Dispatch Required</span>';
            } else {
                $html .= '<span class="label label-warning" style="font-size:10.5px;">Pending</span>';
            }
            $html .= '</div>';
            if (!empty($q->box_no) || !empty($q->received_size) || !empty($q->required_size) || !empty($q->reason_of_requirement)) {
                $html .= '<div style="font-size:12px; color:#334155; margin-bottom:4px; line-height:1.5;">';
                if (!empty($q->box_no)) {
                    $lbl = ($q->query_type === 'Validation Error / Additional Requirement') ? 'Box No / Area' : 'Box No';
                    $html .= '<span style="margin-right:10px;"><strong>' . $lbl . ':</strong> ' . html_escape($q->box_no) . '</span>';
                }
                if (!empty($q->received_size)) {
                    $html .= '<span style="margin-right:10px;"><strong>Received Size:</strong> ' . html_escape($q->received_size) . '</span>';
                }
                if (!empty($q->required_size)) {
                    $html .= '<span style="margin-right:10px;"><strong>Required Size:</strong> ' . html_escape($q->required_size) . '</span>';
                }
                if (!empty($q->reason_of_requirement)) {
                    $html .= '<div><strong>Reason of Requirement:</strong> ' . html_escape($q->reason_of_requirement) . '</div>';
                }
                $html .= '</div>';
            }
            $html .= '<strong>Query / Remarks:</strong> ' . html_escape($q->remarks) . '<br>';
            $html .= '<small><strong>By:</strong> ' . html_escape($q->fullname ?? 'N/A') . ' | <strong>Date:</strong> ' . date('d-m-Y h:i A', strtotime($q->created_date)) . '</small>';
            if (!empty($q->file_name)) {
                $filePath = base_url('uploads/' . $q->file_name);
                $ext = strtolower(pathinfo($q->file_name, PATHINFO_EXTENSION));
                $is_image = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
                $is_video = in_array($ext, ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'], true);
                $html .= '<div style="margin-top:4px;">';
                if ($is_image) {
                    $html .= '<img src="' . html_escape($filePath) . '" width="60" class="preview-design" data-path="' . html_escape($filePath) . '" data-type="image" style="cursor:pointer; border-radius:4px; border:1px solid #cbd5e1;">';
                } elseif ($is_video) {
                    $html .= '<button type="button" class="btn btn-xs btn-info preview-design" data-path="' . html_escape($filePath) . '" data-type="video" style="background:#7c3aed; border-color:#6d28d9;"><i class="fa fa-video-camera"></i> View Video</button>';
                } else {
                    $html .= '<a href="javascript:void(0)" class="btn btn-xs btn-primary preview-design" data-path="' . html_escape($filePath) . '" data-type="pdf"><i class="fa fa-file-o"></i> View File</a>';
                }
                $html .= '</div>';
            }

            if ($is_rd_req || $is_rd_rec || !empty($q->active_redispatch_id)) {
                $rd_id = !empty($q->active_redispatch_id) ? (int)$q->active_redispatch_id : 0;
                $rd_obj = ($rd_id > 0 && isset($dispatch_items_by_id[$rd_id])) ? $dispatch_items_by_id[$rd_id] : null;
                $rd_sum = dispatch_item_redispatch_step_summary($rd_obj);
                $html .= '<div style="margin-top:6px; font-size:11.5px;">';
                $html .= '<span class="label label-' . $rd_sum['cls'] . '"><i class="fa fa-retweet"></i> ' . html_escape($rd_sum['label']) . '</span>';
                $html .= '</div>';
            }

            $html .= dispatch_item_render_query_comments($q_comments);

            if ($is_resolved) {
                $html .= '<div style="margin-top:6px; padding-top:6px; border-top:1px dashed #86efac; font-size:12px; color:#14532d;">';
                if (!empty($q->resolve_remarks)) {
                    $html .= '<div><strong>Final Resolution Comment:</strong> ' . nl2br(html_escape($q->resolve_remarks)) . '</div>';
                }
                $r_by = !empty($q->resolved_by_name) ? $q->resolved_by_name : 'N/A';
                $r_at = !empty($q->resolved_at) ? date('d-m-Y h:i A', strtotime($q->resolved_at)) : '-';
                $html .= '<small><strong>Resolved By:</strong> ' . html_escape($r_by) . ' | <strong>Date:</strong> ' . $r_at . '</small>';
                if (!empty($q->resolve_media)) {
                    $html .= '<div style="margin-top:4px;">' . dispatch_item_render_media($q->resolve_media) . '</div>';
                }
                $html .= '</div>';
            } elseif ($can_comment) {
                $html .= '<div style="margin-top:6px; text-align:right;">';
                $html .= '<button type="button" class="btn btn-xs btn-default add-query-comment-btn" '
                    . 'data-toggle="modal" data-target="#dispatchQueryCommentModal" '
                    . 'data-query-id="' . $q_id . '" '
                    . 'data-client-id="' . (int)($client_id > 0 ? $client_id : ($q->client_id ?? 0)) . '" '
                    . 'data-query-code="' . html_escape($qcode) . '" '
                    . 'data-query-type="' . html_escape(!empty($q->query_type) ? $q->query_type : 'General Query') . '" '
                    . 'data-query-remarks="' . html_escape($q->remarks) . '">'
                    . '<i class="fa fa-comment-o"></i> Add Comment</button>';
                $html .= '</div>';
            }
            $html .= '</div>';
        }
        return $html;
    }
}
?>

<style>
    .dispatch-card {
        border: 1px solid #e2e8f0;
        border-radius: 6px;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        margin-bottom: 20px;
        background: #ffffff;
        overflow: hidden;
    }
    .dispatch-card > .panel-heading {
        background: #0f172a;
        color: #ffffff;
        border-bottom: 1px solid #1e293b;
        padding: 12px 18px;
    }
    .dispatch-card > .panel-heading .panel-title {
        color: #ffffff;
        font-size: 14px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
    }
    .dispatch-step-pill {
        background: rgba(56, 189, 248, 0.18);
        color: #38bdf8;
        border: 1px solid rgba(56, 189, 248, 0.35);
        padding: 2px 9px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 600;
    }
    .dispatch-table th {
        background: #f8fafc;
        color: #334155;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }
    .dispatch-table td {
        vertical-align: middle !important;
        font-size: 12.5px;
    }
</style>

<!-- =========================================================
     PANEL 1: ADD / EDIT DISPATCH ITEM PHOTOS
     ========================================================= -->
<?php if ($can_dispatch_item_photos_add_edit) { ?>
<style>
    .dispatch-modular-fieldset {
        border: 0;
        padding: 0;
        margin: 0;
    }
    .dispatch-modular-options {
        display: flex;
        flex-wrap: wrap;
        gap: 12px;
        align-items: stretch;
    }
    .dispatch-modular-card {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        min-height: 44px;
        padding: 8px 16px;
        border: 1.5px solid #cbd5e1;
        border-radius: 6px;
        background: #f8fafc;
        color: #1e293b;
        font-weight: 600;
        font-size: 13px;
        cursor: pointer;
        margin: 0;
        transition: border-color 0.15s ease, background-color 0.15s ease, box-shadow 0.15s ease;
    }
    .dispatch-modular-card:hover {
        border-color: #64748b;
        background: #ffffff;
    }
    .dispatch-modular-card input[type="checkbox"] {
        width: 17px;
        height: 17px;
        margin: 0;
        cursor: pointer;
        accent-color: #0284c7;
    }
    .dispatch-modular-card.is-selected-partial {
        border-color: #0284c7;
        background: #e0f2fe;
        color: #0c4a6e;
    }
    .dispatch-modular-card.is-selected-full {
        border-color: #16a34a;
        background: #dcfce7;
        color: #14532d;
    }
    .dispatch-modular-card input[type="checkbox"]:focus-visible {
        outline: 2px solid #0b57d0;
        outline-offset: 2px;
    }
</style>
<section class="panel panel-custom dispatch-card">
    <div class="panel-heading">
        <div class="panel-title">
            <span><i class="fa fa-camera text-info"></i> &nbsp;<?= lang('Dispatch Item List Photos') ?> (Add / Edit)</span>
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                <?php if ((int)$user_type === 1) { ?>
                    <form action="<?= base_url('admin/client/toggle_dispatch_extended_lots/' . (int)$client_details->client_id) ?>" method="post" style="display:inline; margin:0;">
                        <input type="hidden" name="client_id" value="<?= (int)$client_details->client_id ?>">
                        <?php if ($allow_extended_lots) { ?>
                            <button type="submit" class="btn btn-xs btn-warning" style="font-weight:600;" title="Lot 4 &amp; Lot 5 are currently enabled for this client. Click to lock.">
                                <i class="fa fa-unlock"></i> Lot 4 &amp; 5 Allowed (Lock)
                            </button>
                        <?php } else { ?>
                            <button type="submit" class="btn btn-xs btn-default" style="font-weight:600; background:#1e293b; color:#f8fafc; border-color:#475569;" title="Lot 4 &amp; Lot 5 are locked by default. Click to allow for this client.">
                                <i class="fa fa-lock"></i> Allow Lot 4 &amp; 5
                            </button>
                        <?php } ?>
                    </form>
                <?php } elseif ($allow_extended_lots) { ?>
                    <span class="label label-info" style="font-size:11px; padding:4px 8px;">
                        <i class="fa fa-unlock"></i> Lot 4 &amp; 5 Enabled
                    </span>
                <?php } ?>

                <?php if (!empty($pending_redispatch_queries)) { ?>
                    <button type="button" id="open_redispatch_form_btn" class="btn btn-xs" style="background:#7c3aed; color:#fff; font-weight:600; border:1px solid #6d28d9;">
                        <i class="fa fa-retweet"></i> Re-Dispatch Against Query (<?= count($pending_redispatch_queries) ?>)
                    </button>
                <?php } ?>
                <?php if ($is_full_dispatch_locked) { ?>
                    <button type="button" class="btn btn-xs btn-default" disabled style="font-weight:600; opacity:0.75; cursor:not-allowed;" title="Full modular dispatch already submitted for this client.">
                        <i class="fa fa-lock"></i> Lots Locked (Full Dispatch)
                    </button>
                <?php } elseif ($is_all_lots_completed_lock) { ?>
                    <button type="button" class="btn btn-xs btn-default" disabled style="font-weight:600; opacity:0.75; cursor:not-allowed;" title="All 5 lots have already been created for this client.">
                        <i class="fa fa-check-circle"></i> All 5 Lots Created
                    </button>
                <?php } elseif ($is_extended_lot_gate_blocked) { ?>
                    <button type="button" class="btn btn-xs btn-default" disabled style="font-weight:600; opacity:0.75; cursor:not-allowed;" title="Lot 4 &amp; Lot 5 require Admin approval.">
                        <i class="fa fa-lock"></i> <?= html_escape($expected_next_lot) ?> Requires Admin Approval
                    </button>
                <?php } else { ?>
                    <button type="button" id="new_design" class="btn btn-xs btn-info" style="font-weight:600;">
                        <i class="fa fa-plus"></i> Add Dispatch Items Photos
                    </button>
                <?php } ?>
                <span class="dispatch-step-pill">Step 1: Add / Edit Photos</span>
            </div>
        </div>
    </div>
    <div class="panel-body">
        <?php if (!empty($pending_redispatch_queries)) { ?>
            <div class="alert" style="background:#f5f3ff; border:1px solid #c4b5fd; border-left:4px solid #7c3aed; color:#3b0764; margin-bottom:15px;">
                <div style="font-weight:700; margin-bottom:6px;">
                    <i class="fa fa-retweet"></i> Pending Query Re-Dispatch (<?= count($pending_redispatch_queries) ?>):
                </div>
                <div style="display:flex; flex-wrap:wrap; gap:8px; align-items:center;">
                    <?php foreach ($pending_redispatch_queries as $prq) {
                        $pq_code = dispatch_item_format_query_code($prq);
                        $pq_parent_item = isset($dispatch_items_by_id[(int)$prq->dispatch_id]) ? $dispatch_items_by_id[(int)$prq->dispatch_id]->file_name : ''; ?>
                        <button
                            type="button"
                            class="btn btn-xs trigger-query-redispatch-btn"
                            data-query-id="<?= (int)$prq->id ?>"
                            data-query-code="<?= html_escape($pq_code) ?>"
                            style="background:#7c3aed; color:#fff; font-weight:600; border-radius:4px;"
                        >
                            <i class="fa fa-upload"></i> Upload Re-Dispatch for <?= html_escape($pq_code) ?><?= $pq_parent_item ? (' (' . html_escape($pq_parent_item) . ')') : '' ?>
                        </button>
                    <?php } ?>
                </div>
            </div>
        <?php } ?>
        <?php if ($is_full_dispatch_locked) { ?>
            <div class="alert alert-success" style="margin-bottom:15px; display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px;">
                <div>
                    <i class="fa fa-lock"></i>
                    <strong>Full Modular Dispatch Completed (<?= html_escape($full_dispatch_row->file_name) ?>):</strong>
                    Additional lots are locked for this client.
                </div>
                <span class="label label-success" style="font-size:11px;">Full Modular Dispatch</span>
            </div>
        <?php } elseif ($is_all_lots_completed_lock) { ?>
            <div class="alert alert-info" style="margin-bottom:15px; padding:10px 14px; font-size:12.5px;">
                <i class="fa fa-check-circle"></i>
                <strong>All Dispatch Lots Completed (Lot 1 to Lot 5):</strong> All 5 sequential lots have already been created for this client.
            </div>
        <?php } elseif ($is_extended_lot_gate_blocked) { ?>
            <div class="alert alert-warning" style="margin-bottom:15px; padding:10px 14px; font-size:12.5px;">
                <i class="fa fa-lock"></i>
                <strong>Lot 1 to Lot 3 Already Created:</strong> Admin approval is required to unlock <strong>Lot 4</strong> and <strong>Lot 5</strong> for this client.
            </div>
        <?php } elseif ($allow_extended_lots) { ?>
            <div class="alert alert-info" style="margin-bottom:15px; padding:8px 14px; font-size:12.5px;">
                <i class="fa fa-unlock-alt"></i>
                <strong>Extended Lots Enabled:</strong> Admin has unlocked <strong>Lot 4</strong> and <strong>Lot 5</strong> for this client.
            </div>
        <?php } ?>

        <?php
        $editing_parent_query_id = !empty($design_info->parent_query_id) ? (int)$design_info->parent_query_id : 0;
        $show_dispatch_form = !empty($design_info) && (!$is_full_dispatch_locked || $editing_parent_query_id > 0);
        $selected_lot_val = !empty($design_info->file_name)
            ? trim((string)$design_info->file_name)
            : ($expected_next_lot ?: '');
        $is_legacy_lot = (!empty($design_info->file_name) && !in_array(trim((string)$design_info->file_name), $standard_lots, true));
        $selected_modular_type = !empty($design_info->modular_type) ? trim((string)$design_info->modular_type) : '';
        ?>
        <div class="new_design mb-lg" style="display: <?= $show_dispatch_form ? 'block' : 'none' ?>">
            <form id="dispatchLotForm" action="<?php echo base_url() ?>admin/client/new_dispatch/<?= $id ?>" method="post"
                enctype="multipart/form-data" class="form-horizontal">

                <input type="hidden" name="client_id" value="<?= $client_details->client_id ?>">

                <?php if (!empty($pending_redispatch_queries) || $editing_parent_query_id > 0) { ?>
                    <div class="form-group">
                        <label for="dispatch_parent_query_id" class="col-sm-3 control-label">Dispatch Mode / Against Query</label>
                        <div class="col-sm-6">
                            <select name="parent_query_id" id="dispatch_parent_query_id" class="form-control">
                                <?php if (!$is_lot_creation_blocked || ($editing_id > 0 && $editing_parent_query_id === 0)) { ?>
                                    <option value="">Standard Dispatch Lot (Lot 1 – Lot 5)</option>
                                <?php } ?>
                                <?php if ($editing_parent_query_id > 0) { ?>
                                    <option value="<?= $editing_parent_query_id ?>" selected>
                                        Re-Dispatch for <?= html_escape(dispatch_item_format_query_code($editing_parent_query_id)) ?> (Editing)
                                    </option>
                                <?php } ?>
                                <?php foreach ($pending_redispatch_queries as $prq) {
                                    $pq_code = dispatch_item_format_query_code($prq);
                                    $pq_parent_item = isset($dispatch_items_by_id[(int)$prq->dispatch_id]) ? $dispatch_items_by_id[(int)$prq->dispatch_id]->file_name : ''; ?>
                                    <option value="<?= (int)$prq->id ?>" <?= ($editing_parent_query_id === (int)$prq->id) ? 'selected' : '' ?>>
                                        Re-Dispatch for <?= html_escape($pq_code) ?><?= $pq_parent_item ? (' — ' . html_escape($pq_parent_item)) : '' ?><?= !empty($prq->query_type) ? (' [' . html_escape($prq->query_type) . ']') : '' ?>
                                    </option>
                                <?php } ?>
                            </select>
                            <small class="text-muted" style="display:block; margin-top:4px;">
                                Select a pending Query ID to run Re-Dispatch through the complete Step 1 &rarr; Step 2 &rarr; Step 3 &rarr; Step 4 workflow.
                            </small>
                        </div>
                    </div>
                <?php } else { ?>
                    <input type="hidden" name="parent_query_id" id="dispatch_parent_query_id" value="0">
                <?php } ?>

                <div class="form-group" id="dispatch_lot_type_group">
                    <label for="dispatch_lot_type" class="col-sm-3 control-label">Lot Type
                        <span class="text-danger">*</span>
                    </label>
                    <div class="col-sm-6">
                        <select name="file_name" id="dispatch_lot_type" class="form-control" required <?= $is_lot_creation_blocked ? 'disabled' : '' ?>>
                            <option value="">Select Lot Type</option>
                            <?php if ($is_legacy_lot) { ?>
                                <option value="<?= html_escape($selected_lot_val) ?>" selected><?= html_escape($selected_lot_val) ?></option>
                            <?php } ?>
                            <?php foreach ($standard_lots as $idx => $lot_label) {
                                $is_used_lot = isset($used_lots_map[$lot_label]);
                                $is_ext_lot = in_array($lot_label, ['Lot 4', 'Lot 5'], true);
                                $is_same_edit_lot = !empty($design_info) && trim((string)$design_info->file_name) === $lot_label;
                                $is_next_allowed = ($lot_label === $expected_next_lot) && (!$is_ext_lot || $allow_extended_lots);
                                $can_select_lot = $is_next_allowed || $is_same_edit_lot;
                                $suffix = '';
                                if ($is_used_lot) {
                                    $suffix = ' (Already Created)';
                                } elseif ($is_ext_lot && !$allow_extended_lots && !$is_same_edit_lot) {
                                    $suffix = ' (Admin Approval Required)';
                                } elseif (!$can_select_lot && $idx > 0) {
                                    $suffix = ' (Complete ' . $standard_lots[$idx - 1] . ' First)';
                                }
                            ?>
                                <option value="<?= html_escape($lot_label) ?>" <?= ($selected_lot_val === $lot_label) ? 'selected' : '' ?> <?= $can_select_lot ? '' : 'disabled' ?>>
                                    <?= html_escape($lot_label . $suffix) ?>
                                </option>
                            <?php } ?>
                        </select>
                        <small class="text-muted" style="display:block; margin-top:4px;">
                            <i class="fa fa-info-circle"></i>
                            Lots are created sequentially one by one (Lot 1 &rarr; Lot 2 &rarr; Lot 3<?= $allow_extended_lots ? ' &rarr; Lot 4 &rarr; Lot 5' : '; Lot 4 &amp; Lot 5 require Admin approval' ?>).
                        </small>
                    </div>
                </div>


                <div class="form-group" style="margin-bottom: 0px">
                    <label for="field-1" class="col-sm-3 control-label"><?= lang('attachment') ?></label>

                    <div class="col-sm-5">
                        <div id="comments_file-dropzone" class="dropzone mb15">

                        </div>
                        <div id="comments_file-dropzone-scrollbar">
                            <div id="comments_file-previews">
                                <div id="file-upload-row" class="mt pull-left">

                                    <div class="preview box-content pr-lg" style="width:100px;">
                                        <span data-dz-remove class="pull-right" style="cursor: pointer">
                                            <i class="fa fa-times"></i>
                                        </span>
                                        <img data-dz-thumbnail class="upload-thumbnail-sm" />
                                        <input class="file-count-field" type="hidden" name="files[]" value="" />
                                        <div class="mb progress progress-striped upload-progress-sm active mt-sm"
                                            role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                                            <div class="progress-bar progress-bar-success" style="width:0%;"
                                                data-dz-uploadprogress></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php
            if (!empty($design_info->upload_file)) {
                $uploaded_file = json_decode($design_info->upload_file);
            }
           if (!empty($uploaded_file)) {
    foreach ($uploaded_file as $v_files_image) { ?>
                        <div class="pull-left mt pr-lg mb" style="width:100px;">
                            <span data-dz-remove class="pull-right existing_image" style="cursor:pointer">
                                <i class="fa fa-times"></i>
                            </span>

                            <?php
                            $existing_ext = !empty($v_files_image->path) ? strtolower(pathinfo($v_files_image->path, PATHINFO_EXTENSION)) : '';
                            $existing_is_vid = !empty($v_files_image->is_video) || in_array($existing_ext, ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'], true);
                            if ($v_files_image->is_image == 1) { ?>
                            <img src="<?= base_url($v_files_image->path) ?>" class="upload-thumbnail-sm" />
                            <?php } elseif ($existing_is_vid) { ?>
                            <span class="mailbox-attachment-icon text-primary" title="<?= html_escape($v_files_image->fileName ?? 'Video') ?>">
                                <i class="fa fa-video-camera"></i>
                            </span>
                            <?php } else { ?>
                            <span class="mailbox-attachment-icon">
                                <i class="fa fa-file-text-o"></i>
                            </span>
                            <?php } ?>

                            <input type="hidden" name="path[]" value="<?= $v_files_image->path ?>">
                            <input type="hidden" name="fileName[]" value="<?= $v_files_image->fileName ?>">
                            <input type="hidden" name="fullPath[]" value="<?= $v_files_image->fullPath ?>">
                            <input type="hidden" name="size[]" value="<?= $v_files_image->size ?>">
                            <input type="hidden" name="is_image[]" value="<?= $v_files_image->is_image ?>">
                            <input type="hidden" name="is_video[]" value="<?= $existing_is_vid ? 1 : 0 ?>">
                        </div>
                        <?php } } ?>

                        <script type="text/javascript">
                        $(document).ready(function() {
                            $(".existing_image").on("click", function() {
                                $(this).parent().remove();
                            });

                            fileSerial = 0;
                            // Get the template HTML and remove it from the doumenthe template HTML and remove it from the doument
                            var previewNode = document.querySelector("#file-upload-row");
                            previewNode.id = "";
                            var previewTemplate = previewNode.parentNode.innerHTML;
                            previewNode.parentNode.removeChild(previewNode);
                            Dropzone.autoDiscover = false;
                            var projectFilesDropzone = new Dropzone("#comments_file-dropzone", {
                                url: "<?= base_url()?>admin/client/upload_dispatch_step1_file",
                                thumbnailWidth: 80,
                                thumbnailHeight: 80,
                                parallelUploads: 20,
                                maxFilesize: 256,
                                acceptedFiles: ".jpg,.jpeg,.png,.gif,.webp,.bmp,.pdf,.mp4,.mov,.webm,.avi,.mkv,.m4v,.3gp,image/*,video/*,application/pdf",
                                previewTemplate: previewTemplate,
                                dictDefaultMessage: 'Drag files (Photos / Videos / PDF) to upload (or click)',
                                autoQueue: true,
                                previewsContainer: "#comments_file-previews",
                                clickable: true,
                                accept: function(file, done) {
                                    if (file.name.length > 200) {
                                        done("Filename is too long.");
                                        $(file.previewTemplate).find(".description-field").remove();
                                    }
                                    if ((file.type && file.type.indexOf('video/') === 0) || /\.(mp4|mov|webm|avi|mkv|m4v|3gp)$/i.test(file.name)) {
                                        $(file.previewTemplate).find('[data-dz-thumbnail]').replaceWith(
                                            '<div class="text-center" style="padding:14px 4px; background:#f5f3ff; border:1px solid #ddd6fe; border-radius:4px; color:#6d28d9; font-size:11px; font-weight:600;"><i class="fa fa-video-camera fa-lg"></i><div style="overflow:hidden; text-overflow:ellipsis; white-space:nowrap; margin-top:4px;">' + $('<div>').text(file.name).html() + '</div></div>'
                                        );
                                    }
                                    //validate the file
                                    $.ajax({
                                        url: "<?= base_url()?>admin/client/validate_dispatch_step1_file",
                                        data: {
                                            file_name: file.name,
                                            file_size: file.size
                                        },
                                        cache: false,
                                        type: 'POST',
                                        dataType: "json",
                                        success: function(response) {
                                            if (response.success) {
                                                fileSerial++;
                                                $(file.previewTemplate).find(
                                                    ".description-field").attr(
                                                    "name", "comment_" + fileSerial);
                                                $(file.previewTemplate).append(
                                                    "<input type='hidden' name='file_name_" +
                                                    fileSerial + "' value='" + file
                                                    .name + "' />\n\
                                                                        <input type='hidden' name='file_size_" +
                                                    fileSerial + "' value='" + file
                                                    .size + "' />");
                                                $(file.previewTemplate).find(
                                                    ".file-count-field").val(
                                                    fileSerial);
                                                done();
                                            } else {
                                                $(file.previewTemplate).find("input")
                                                    .remove();
                                                done(response.message);
                                            }
                                        }
                                    });
                                },
                                processing: function() {
                                    $("#file-save-button").prop("disabled", true);
                                },
                                queuecomplete: function() {
                                    $("#file-save-button").prop("disabled", false);
                                },
                                fallback: function() {
                                    //add custom fallback;
                                    $("body").addClass("dropzone-disabled");
                                    $('.modal-dialog').find('[type="submit"]').removeAttr(
                                        'disabled');

                                    $("#comments_file-dropzone").hide();

                                    $("#file-modal-footer").prepend(
                                        "<button id='add-more-file-button' type='button' class='btn  btn-default pull-left'><i class='fa fa-plus-circle'></i> " +
                                        "<?php echo lang("add_more"); ?>" + "</button>");

                                    $("#file-modal-footer").on("click", "#add-more-file-button",
                                        function() {
                                            var newFileRow =
                                                "<div class='file-row pb pt10 b-b mb10'>" +
                                                "<div class='pb clearfix '><button type='button' class='btn btn-xs btn-danger pull-left mr remove-file'><i class='fa fa-times'></i></button> <input class='pull-left' type='file' name='manualFiles[]' accept='image/*,video/*,.pdf,.jpg,.jpeg,.png,.gif,.webp,.mp4,.mov,.webm,.avi,.mkv,.m4v,.3gp' /></div>" +
                                                "<div class='mb5 pb5'><input class='form-control description-field'  name='comment[]'  type='text' style='cursor: auto;' placeholder='<?php echo lang("comment") ?>' /></div>" +
                                                "</div>";
                                            $("#comments_file-previews").prepend(newFileRow);
                                        });
                                    $("#add-more-file-button").trigger("click");
                                    $("#comments_file-previews").on("click", ".remove-file",
                                        function() {
                                            $(this).closest(".file-row").remove();
                                        });
                                },
                                success: function(file) {
                                    setTimeout(function() {
                                        $(file.previewElement).find(".progress-striped")
                                            .removeClass("progress-striped").addClass(
                                                "progress-bar-success");
                                    }, 1000);
                                }
                            });

                        })
                        </script>
                    </div>
                </div>

                <div class="form-group" id="dispatch_modular_type_group" style="margin-top: 15px;">
                    <label class="col-sm-3 control-label">Modular Type
                        <span class="text-danger">*</span>
                    </label>
                    <div class="col-sm-7">
                        <fieldset class="dispatch-modular-fieldset" aria-describedby="modular_type_help">
                            <legend class="sr-only">Select Modular Type</legend>
                            <div class="dispatch-modular-options">
                                <label class="dispatch-modular-card <?= ($selected_modular_type === 'Partial') ? 'is-selected-partial' : '' ?>" for="modular_type_partial">
                                    <input
                                        type="checkbox"
                                        id="modular_type_partial"
                                        name="modular_type"
                                        value="Partial"
                                        class="modular-type-checkbox"
                                        <?= ($selected_modular_type === 'Partial') ? 'checked' : '' ?>
                                    >
                                    <span>Partial</span>
                                </label>
                                <label class="dispatch-modular-card <?= ($selected_modular_type === 'Full') ? 'is-selected-full' : '' ?>" for="modular_type_full">
                                    <input
                                        type="checkbox"
                                        id="modular_type_full"
                                        name="modular_type"
                                        value="Full"
                                        class="modular-type-checkbox"
                                        <?= ($selected_modular_type === 'Full') ? 'checked' : '' ?>
                                    >
                                    <span>Full</span>
                                </label>
                            </div>
                        </fieldset>
                        <small id="modular_type_help" class="text-muted" style="display:block; margin-top:6px;">
                            Select <strong>Partial</strong> to continue creating additional lots later, or <strong>Full</strong> to mark this as the final Full Modular Dispatch (locks remaining lots for this client).
                        </small>
                        <div id="modular_type_error" class="text-danger" role="alert" style="display:none; font-size:12px; font-weight:600; margin-top:4px;">
                            <i class="fa fa-exclamation-circle"></i> Please select Modular Type (Partial or Full).
                        </div>
                    </div>
                </div>

                <div class="clearfix">
                    <button id="file-save-button" class="btn btn-primary pull-right mt-lg mb-lg" type="submit" <?= ($is_lot_creation_blocked && empty($pending_redispatch_queries) && $editing_parent_query_id <= 0) ? 'disabled' : '' ?>><?= lang('save') ?></button>
                </div>

            </form>
        </div>
        <script>
        $(document).ready(function() {
            var isStandardLotBlocked = <?= $is_lot_creation_blocked ? 'true' : 'false' ?>;

            function syncDispatchModeFields() {
                var pqId = parseInt($('#dispatch_parent_query_id').val() || '0', 10) || 0;
                if (pqId > 0) {
                    $('#dispatch_lot_type_group').hide();
                    $('#dispatch_modular_type_group').hide();
                    $('#dispatch_lot_type').prop('required', false);
                    $('#file-save-button').prop('disabled', false);
                } else {
                    $('#dispatch_lot_type_group').show();
                    $('#dispatch_modular_type_group').show();
                    $('#dispatch_lot_type').prop('required', !isStandardLotBlocked).prop('disabled', isStandardLotBlocked);
                    $('#file-save-button').prop('disabled', isStandardLotBlocked);
                }
            }

            $('#new_design').click(function() {
                $('.new_design').toggle('slow');
            });

            $('#open_redispatch_form_btn').on('click', function() {
                var $sel = $('#dispatch_parent_query_id');
                var firstQ = $sel.find('option[value!=""]').first().val();
                if (firstQ) {
                    $sel.val(firstQ);
                }
                syncDispatchModeFields();
                $('.new_design').slideDown('fast');
            });

            $(document).on('click', '.trigger-query-redispatch-btn', function() {
                var qid = $(this).data('query-id');
                if (qid) {
                    $('#dispatch_parent_query_id').val(String(qid));
                    syncDispatchModeFields();
                    $('.new_design').slideDown('fast');
                    $('html, body').animate({ scrollTop: $('.new_design').offset().top - 80 }, 300);
                }
            });

            $('#dispatch_parent_query_id').on('change', function() {
                syncDispatchModeFields();
            });

            function syncModularCardStyles() {
                $('.modular-type-checkbox').each(function() {
                    var $cb = $(this);
                    var $card = $cb.closest('.dispatch-modular-card');
                    $card.removeClass('is-selected-partial is-selected-full');
                    if ($cb.is(':checked')) {
                        if ($cb.val() === 'Full') {
                            $card.addClass('is-selected-full');
                        } else {
                            $card.addClass('is-selected-partial');
                        }
                    }
                });
            }

            $('.modular-type-checkbox').on('change', function() {
                if ($(this).is(':checked')) {
                    $('.modular-type-checkbox').not(this).prop('checked', false);
                    $('#modular_type_error').hide();
                }
                syncModularCardStyles();
            });

            $('#dispatchLotForm').on('submit', function(e) {
                var pqId = parseInt($('#dispatch_parent_query_id').val() || '0', 10) || 0;
                if (pqId > 0) {
                    return true;
                }
                var lotVal = $.trim($('#dispatch_lot_type').val() || '');
                var checkedCount = $('.modular-type-checkbox:checked').length;

                if (!lotVal) {
                    e.preventDefault();
                    $('#dispatch_lot_type').focus();
                    return false;
                }

                if (checkedCount === 0) {
                    e.preventDefault();
                    $('#modular_type_error').show();
                    $('#modular_type_partial').focus();
                    return false;
                }

                return true;
            });

            syncModularCardStyles();
            syncDispatchModeFields();
        });
        </script>
        <div class="table-responsive">
            <table class="table table-bordered table-striped dispatch-table" cellspacing="0" width="100%">
                <thead>
                    <tr>
                        <th style="width:45px;">#</th>
                        <th>Lot Type</th>
                        <th><?= lang('Image') ?></th>
                        <th><?= lang('date') ?></th>
                        <th><?= lang('Status') ?></th>
                        <th style="width:110px;" class="text-center"><?= lang('action') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($three_d_design)) {
                        $sr1 = 1;
                        foreach ($three_d_design as $design) { ?>
                            <tr>
                                <td><?= $sr1++ ?></td>
                                <td><?= dispatch_item_render_lot_label($design) ?></td>
                                <td><?= dispatch_item_render_media($design->upload_file) ?></td>
                                <td><?= !empty($design->created_date) ? date('Y-m-d', strtotime($design->created_date)) . ' ' . display_time($design->created_date) : '-' ?></td>
                                <td><?= dispatch_item_render_status($design, true) ?></td>
                                <td class="text-center">
                                    <?php if (dispatch_item_is_edit_locked($design, $dispatch_queries_map)) { ?>
                                        <button type="button" class="btn btn-primary btn-xs" disabled style="opacity:0.55; cursor:not-allowed;" title="Edit locked: Action already performed on this item">
                                            <i class="fa fa-pencil-square-o"></i>
                                        </button>
                                    <?php } else { ?>
                                        <?= btn_edit('admin/client/details/' . $client_details->client_id . '/dispatch/' . $design->id) ?>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php }
                    } else { ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">No Dispatch Item Photos added yet.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php } ?>

<!-- =========================================================
     PANEL 2: ACCEPT REQUEST
     ========================================================= -->
<?php if ($can_dispatch_item_approve_request) { ?>
<section class="panel panel-custom dispatch-card">
    <div class="panel-heading">
        <div class="panel-title">
            <span><i class="fa fa-check-square-o text-success"></i> &nbsp;Dispatch Item Acceptance (Accept Request)</span>
            <span class="dispatch-step-pill">Step 2: Accept Request</span>
        </div>
    </div>
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped dispatch-table" cellspacing="0" width="100%">
                <thead>
                    <tr>
                        <th style="width:45px;">#</th>
                        <th>Lot Type</th>
                        <th><?= lang('Image') ?></th>
                        <th><?= lang('date') ?></th>
                        <th>Acceptance Proof &amp; Status</th>
                        <th style="width:150px;" class="text-center">Action (Accept)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($three_d_design)) {
                        $sr2 = 1;
                        foreach ($three_d_design as $design) {
                            $is_step2_done = !empty($design->status) && in_array($design->status, ['Approved', 'Reject'], true);
                            $disabled = $is_step2_done ? 'disabled' : ''; ?>
                            <tr>
                                <td><?= $sr2++ ?></td>
                                <td><?= dispatch_item_render_lot_label($design) ?></td>
                                <td><?= dispatch_item_render_media($design->upload_file) ?></td>
                                <td><?= !empty($design->created_date) ? date('Y-m-d', strtotime($design->created_date)) . ' ' . display_time($design->created_date) : '-' ?></td>
                                <td>
                                    <?= dispatch_item_render_status($design, false, false) ?>
                                    <?php if (!empty($design->approve_media)) { ?>
                                        <div style="margin-top:6px;">
                                            <div style="font-size:11px; font-weight:600; color:#475569; margin-bottom:3px;">Acceptance Proof:</div>
                                            <?= dispatch_item_render_media($design->approve_media) ?>
                                        </div>
                                    <?php } ?>
                                </td>
                                <td class="text-center">
                                    <button
                                        type="button"
                                        class="btn btn-xs <?= ($design->status == 'Reject') ? 'btn-danger' : 'btn-success' ?> approve_request_btn"
                                        title="<?= $is_step2_done ? 'Action already performed' : 'Accept Request' ?>"
                                        data-toggle="modal"
                                        data-target="#three_d_design_approve_modal"
                                        data-three_design_id="<?= (int)$design->id ?>"
                                        data-three_client_id="<?= (int)$design->client_id ?>"
                                        data-item_name="<?= html_escape($design->file_name) ?>"
                                        <?= $disabled ?>
                                    >
                                        <span class="fa <?= ($design->status == 'Reject') ? 'fa-times' : 'fa-check' ?>"></span>
                                        <?= ($design->status == 'Approved') ? 'Accepted' : (($design->status == 'Reject') ? 'Rejected' : 'Accept / Reject') ?>
                                    </button>
                                </td>
                            </tr>
                        <?php }
                    } else { ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">No Dispatch Items available for acceptance.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php } ?>

<!-- =========================================================
     PANEL 3: FIELD DISPATCHER CHECK (Photo/Video + Remarks -> Forward to Dispatch Status)
     ========================================================= -->
<?php if ($can_dispatch_item_field_check) {
    $approved_dispatch_items = [];
    if (!empty($three_d_design)) {
        foreach ($three_d_design as $d_row) {
            if ($d_row->status === 'Approved') {
                $approved_dispatch_items[] = $d_row;
            }
        }
    } ?>
<section class="panel panel-custom dispatch-card">
    <div class="panel-heading">
        <div class="panel-title">
            <span><i class="fa fa-truck text-warning"></i> &nbsp;Field Dispatcher Check</span>
            <span class="dispatch-step-pill">Step 3: Field Dispatcher Check</span>
        </div>
    </div>
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped dispatch-table" cellspacing="0" width="100%">
                <thead>
                    <tr>
                        <th style="width:45px;">#</th>
                        <th>Lot Type</th>
                        <th>Item &amp; Acceptance Proof</th>
                        <th>Field Check Proof &amp; Remarks</th>
                        <th><?= lang('Status') ?></th>
                        <th style="width:170px;" class="text-center">Action (Field Check)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($approved_dispatch_items)) {
                        $sr_fc = 1;
                        foreach ($approved_dispatch_items as $design) {
                            $is_field_checked = (!empty($design->field_dispatch_status) && $design->field_dispatch_status === 'Field Dispatched');
                            $fc_user_name = !empty($design->field_dispatch_by) ? get_any_field('tbl_account_details', ['user_id' => $design->field_dispatch_by], 'fullname') : ''; ?>
                            <tr>
                                <td><?= $sr_fc++ ?></td>
                                <td>
                                    <?= dispatch_item_render_lot_label($design) ?>
                                    <div style="margin-top:3px;"><small class="text-muted"><?= !empty($design->created_date) ? date('Y-m-d', strtotime($design->created_date)) . ' ' . display_time($design->created_date) : '-' ?></small></div>
                                </td>
                                <td>
                                    <?= dispatch_item_render_media($design->upload_file) ?>
                                    <?php if (!empty($design->approve_media)) { ?>
                                        <div style="margin-top:6px;">
                                            <div style="font-size:11px; font-weight:600; color:#475569; margin-bottom:3px;">Acceptance Proof:</div>
                                            <?= dispatch_item_render_media($design->approve_media) ?>
                                        </div>
                                    <?php } ?>
                                </td>
                                <td>
                                    <?php if (!empty($design->field_dispatch_media)) { ?>
                                        <?= dispatch_item_render_media($design->field_dispatch_media) ?>
                                    <?php } else { ?>
                                        <span class="text-muted">-</span>
                                    <?php } ?>
                                    <?php if (!empty($design->field_dispatch_remark)) { ?>
                                        <div style="margin-top:5px; font-size:12px; color:#1e293b;">
                                            <strong>Remark:</strong> <?= nl2br(html_escape($design->field_dispatch_remark)) ?>
                                        </div>
                                    <?php } ?>
                                    <?php if (!empty($fc_user_name) || !empty($design->field_dispatch_at)) { ?>
                                        <small class="text-muted">
                                            Checked by: <?= html_escape($fc_user_name ?: 'User') ?>
                                            <?= !empty($design->field_dispatch_at) ? '(' . date('d-m-Y h:i A', strtotime($design->field_dispatch_at)) . ')' : '' ?>
                                        </small>
                                    <?php } ?>
                                </td>
                                <td><?= dispatch_item_render_status($design, false, true) ?></td>
                                <td class="text-center">
                                    <?php if (!$is_field_checked) { ?>
                                        <button
                                            type="button"
                                            class="btn btn-xs btn-primary open_field_check_btn"
                                            data-toggle="modal"
                                            data-target="#dispatchFieldCheckModal"
                                            data-id="<?= (int)$design->id ?>"
                                            data-client-id="<?= (int)$design->client_id ?>"
                                            data-name="<?= html_escape($design->file_name) ?>"
                                        >
                                            <i class="fa fa-camera"></i> Field Dispatch Check
                                        </button>
                                    <?php } else { ?>
                                        <span class="text-info" style="font-size:12px; font-weight:600;">
                                            <i class="fa fa-check-circle"></i> Field Dispatched
                                        </span>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php }
                    } else { ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">No accepted dispatch items waiting for Field Dispatcher check.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php } ?>

<!-- =========================================================
     PANEL 4: DISPATCH STATUS (ITEM RECEIVED)
     ========================================================= -->
<?php if ($can_dispatch_item_status) { ?>
<section class="panel panel-custom dispatch-card">
    <div class="panel-heading">
        <div class="panel-title">
            <span><i class="fa fa-undo text-warning"></i> &nbsp;Dispatch Status (Item Received)</span>
            <span class="dispatch-step-pill">Step 4: Dispatch Status</span>
        </div>
    </div>
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped dispatch-table" cellspacing="0" width="100%">
                <thead>
                    <tr>
                        <th style="width:45px;">#</th>
                        <th>Lot Type</th>
                        <th><?= lang('Image') ?> &amp; Field Proof</th>
                        <th>Received Proof &amp; <?= lang('date') ?></th>
                        <th>Received &amp; Workflow Status</th>
                        <th style="width:160px;" class="text-center">Action (Dispatch Status)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($three_d_design)) {
                        $sr3 = 1;
                        foreach ($three_d_design as $design) {
                            $is_approved = ($design->status === 'Approved');
                            $is_field_checked = (!empty($design->field_dispatch_status) && $design->field_dispatch_status === 'Field Dispatched'); ?>
                            <tr>
                                <td><?= $sr3++ ?></td>
                                <td><?= dispatch_item_render_lot_label($design) ?></td>
                                <td>
                                    <?= dispatch_item_render_media($design->upload_file) ?>
                                    <?php if (!empty($design->field_dispatch_media)) { ?>
                                        <div style="margin-top:6px;">
                                            <div style="font-size:11px; font-weight:600; color:#475569; margin-bottom:3px;">Field Check Proof:</div>
                                            <?= dispatch_item_render_media($design->field_dispatch_media) ?>
                                        </div>
                                    <?php } ?>
                                </td>
                                <td>
                                    <?php if (!empty($design->received_media)) { ?>
                                        <div style="margin-bottom:5px;">
                                            <div style="font-size:11px; font-weight:600; color:#475569; margin-bottom:3px;">Received Proof:</div>
                                            <?= dispatch_item_render_media($design->received_media) ?>
                                        </div>
                                    <?php } ?>
                                    <small class="text-muted"><?= !empty($design->created_date) ? date('Y-m-d', strtotime($design->created_date)) . ' ' . display_time($design->created_date) : '-' ?></small>
                                </td>
                                <td><?= dispatch_item_render_status($design, true, true) ?></td>
                                <td class="text-center">
                                    <?php $is_received_done = (!empty($design->is_recived) && (int)$design->is_recived === 1); ?>
                                    <?php if ($is_approved && $is_field_checked && $is_received_done) { ?>
                                        <button
                                            type="button"
                                            class="btn btn-xs btn-success"
                                            disabled
                                            style="opacity:0.75; cursor:not-allowed;"
                                            title="Locked: Item already marked Received"
                                        >
                                            <i class="fa fa-check-circle"></i> Received
                                        </button>
                                    <?php } elseif ($is_approved && $is_field_checked) { ?>
                                        <button
                                            type="button"
                                            class="btn btn-xs btn-warning dispatch_return_btn"
                                            title="Dispatch Status"
                                            data-toggle="modal"
                                            data-target="#dispatchReturnModal"
                                            data-id="<?= (int)$design->id ?>"
                                            data-name="<?= html_escape($design->file_name) ?>"
                                        >
                                            <i class="fa fa-undo"></i> Dispatch Status
                                        </button>
                                    <?php } elseif (!$is_approved) { ?>
                                        <span class="label label-warning" title="Accept Request required first">Waiting Acceptance</span>
                                    <?php } else { ?>
                                        <span class="label label-default" title="Field Dispatcher Check required before Dispatch Status">Pending Field Check</span>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php }
                    } else { ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted">No Dispatch Items available for Dispatch Status update.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php } ?>

<!-- =========================================================
     PANEL 5: ADD / RAISE ITEM QUERY
     ========================================================= -->
<?php
$query_ready_items = [];
if ($can_dispatch_item_query_add && !empty($three_d_design)) {
    foreach ($three_d_design as $d_row) {
        $has_existing_queries = !empty($dispatch_queries_map[(int)$d_row->id]);
        $is_received_from_prev = ($d_row->status === 'Approved' && !empty($d_row->is_recived) && (int)$d_row->is_recived === 1);
        if ($is_received_from_prev || $has_existing_queries) {
            $query_ready_items[] = $d_row;
        }
    }
}
if ($can_dispatch_item_query_add && !empty($query_ready_items)) { ?>
<section class="panel panel-custom dispatch-card">
    <div class="panel-heading">
        <div class="panel-title">
            <span><i class="fa fa-comment text-danger"></i> &nbsp;Item Query (Add / Raise Item Query)</span>
            <span class="dispatch-step-pill">Step 5: Item Query</span>
        </div>
    </div>
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped dispatch-table" cellspacing="0" width="100%">
                <thead>
                    <tr>
                        <th style="width:45px;">#</th>
                        <th>Lot Type</th>
                        <th><?= lang('Image') ?></th>
                        <th><?= lang('Status') ?></th>
                        <th style="width:42%;">Queries / Remarks History</th>
                        <th style="width:150px;" class="text-center">Action (Item Query)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                        $sr4 = 1;
                        foreach ($query_ready_items as $design) {
                            $item_queries = isset($dispatch_queries_map[(int)$design->id]) ? $dispatch_queries_map[(int)$design->id] : [];
                            $can_raise_item_query = ($design->status === 'Approved' && !empty($design->is_recived) && (int)$design->is_recived === 1); ?>
                            <tr>
                                <td><?= $sr4++ ?></td>
                                <td>
                                    <?= dispatch_item_render_lot_label($design) ?>
                                    <div style="margin-top:3px;"><small class="text-muted"><?= !empty($design->created_date) ? date('Y-m-d', strtotime($design->created_date)) : '-' ?></small></div>
                                </td>
                                <td><?= dispatch_item_render_media($design->upload_file) ?></td>
                                <td><?= dispatch_item_render_status($design, true) ?></td>
                                <td><?= dispatch_item_render_queries($item_queries, $dispatch_query_comments_map, $dispatch_items_by_id, ($can_dispatch_item_query_add || $can_dispatch_item_query_resolve), (int)$client_details->client_id) ?></td>
                                <td class="text-center">
                                    <?php if ($can_raise_item_query) {
                                        $dq_item_label = !empty($design->lot_type) ? $design->lot_type : ($design->item_name ?? 'Dispatch Item');
                                    ?>
                                        <button
                                            type="button"
                                            class="btn btn-xs btn-danger add-query-btn"
                                            title="Add / Raise Item Query"
                                            data-id="<?= (int)$design->id ?>"
                                            data-filename="<?= html_escape($dq_item_label) ?>"
                                        >
                                            <i class="fa fa-comment"></i> Raise Query
                                        </button>
                                    <?php } else { ?>
                                        <span class="label label-default">Pending Acceptance / Receive</span>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php } ?>

<!-- =========================================================
     PANEL 6: RESOLVE ITEM QUERY
     ========================================================= -->
<?php if ($can_dispatch_item_query_resolve) {
    $pending_queries_count      = 0;
    $redispatch_queries_count   = 0;
    $ready_resolve_count        = 0;
    $resolved_queries_count     = 0;
    foreach ($all_client_queries as $qc) {
        $qcs = !empty($qc->status) ? $qc->status : 'Pending';
        if ($qcs === 'Resolved') {
            $resolved_queries_count++;
        } elseif ($qcs === 'Re-Dispatch Received') {
            $ready_resolve_count++;
        } elseif ($qcs === 'Re-Dispatch Required') {
            $redispatch_queries_count++;
        } else {
            $pending_queries_count++;
        }
    } ?>
<section class="panel panel-custom dispatch-card" id="dispatch_resolve_query_panel">
    <div class="panel-heading">
        <div class="panel-title">
            <span><i class="fa fa-check-square-o text-success"></i> &nbsp;Resolve Item Query</span>
            <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                <?php if (!empty($all_client_queries)) { ?>
                    <span class="label label-warning" style="font-size:11px;"><?= $pending_queries_count ?> Pending</span>
                    <?php if ($redispatch_queries_count > 0) { ?>
                        <span class="label" style="background:#7c3aed; color:#fff; font-size:11px;"><?= $redispatch_queries_count ?> Re-Dispatch</span>
                    <?php } ?>
                    <?php if ($ready_resolve_count > 0) { ?>
                        <span class="label label-primary" style="font-size:11px;"><?= $ready_resolve_count ?> Re-Dispatch Received</span>
                    <?php } ?>
                    <span class="label label-success" style="font-size:11px;"><?= $resolved_queries_count ?> Resolved</span>
                <?php } ?>
                <span class="dispatch-step-pill">Step 6: Resolve Item Query</span>
            </div>
        </div>
    </div>
    <div class="panel-body">
        <div class="table-responsive">
            <table class="table table-bordered table-striped dispatch-table" cellspacing="0" width="100%">
                <thead>
                    <tr>
                        <th style="width:45px;">#</th>
                        <th>Query ID &amp; Lot</th>
                        <th style="width:34%;">Raised Query Details &amp; Comments</th>
                        <th style="width:28%;">Resolution / Re-Dispatch Status</th>
                        <th style="width:170px;" class="text-center">Action (Resolve)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($all_client_queries)) {
                        $sr6 = 1;
                        foreach ($all_client_queries as $q) {
                            $q_id        = (int)$q->id;
                            $qcode       = dispatch_item_format_query_code($q);
                            $q_item      = isset($dispatch_items_by_id[(int)$q->dispatch_id]) ? $dispatch_items_by_id[(int)$q->dispatch_id] : null;
                            $q_item_name = !empty($q_item->file_name) ? $q_item->file_name : ('Item #' . (int)$q->dispatch_id);
                            $q_status    = !empty($q->status) ? $q->status : 'Pending';
                            $is_resolved = ($q_status === 'Resolved');
                            $is_rd_req   = ($q_status === 'Re-Dispatch Required');
                            $is_rd_rec   = ($q_status === 'Re-Dispatch Received');
                            $rd_id       = !empty($q->active_redispatch_id) ? (int)$q->active_redispatch_id : 0;
                            $rd_item     = ($rd_id > 0 && isset($dispatch_items_by_id[$rd_id])) ? $dispatch_items_by_id[$rd_id] : null;
                            $rd_sum      = dispatch_item_redispatch_step_summary($rd_item);
                            $q_comments  = isset($dispatch_query_comments_map[$q_id]) ? $dispatch_query_comments_map[$q_id] : [];
                            $q_file_url  = !empty($q->file_name) ? base_url('uploads/' . $q->file_name) : '';
                            $q_ext       = !empty($q->file_name) ? strtolower(pathinfo($q->file_name, PATHINFO_EXTENSION)) : '';
                            $q_is_img    = in_array($q_ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
                            $q_is_vid    = in_array($q_ext, ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'], true); ?>
                            <tr>
                                <td><?= $sr6++ ?></td>
                                <td>
                                    <div style="margin-bottom:5px;">
                                        <span class="label" style="background:#0f172a; color:#fff; font-size:11px;"><?= html_escape($qcode) ?></span>
                                    </div>
                                    <strong><?= html_escape($q_item_name) ?></strong>
                                    <?php if (!empty($q_item->modular_type)) { ?>
                                        <span class="label label-<?= ($q_item->modular_type === 'Full') ? 'success' : 'info' ?>" style="margin-left:5px; font-size:10px;"><?= html_escape($q_item->modular_type) ?></span>
                                    <?php } ?>
                                    <?php if (!empty($q_item->upload_file)) { ?>
                                        <div style="margin-top:5px;"><?= dispatch_item_render_media($q_item->upload_file) ?></div>
                                    <?php } ?>
                                    <?php if (!empty($rd_item)) { ?>
                                        <div style="margin-top:6px; padding:5px 7px; background:#f5f3ff; border:1px solid #ddd6fe; border-radius:4px; font-size:11px;">
                                            <strong style="color:#5b21b6;"><i class="fa fa-retweet"></i> <?= html_escape($rd_item->file_name) ?></strong>
                                        </div>
                                    <?php } ?>
                                </td>
                                <td>
                                    <?php if (!empty($q->query_type)) { ?>
                                        <div style="margin-bottom:4px;"><span class="label label-danger" style="font-size:11px;"><?= html_escape($q->query_type) ?></span></div>
                                    <?php } ?>
                                    <?php if (!empty($q->box_no) || !empty($q->received_size) || !empty($q->required_size) || !empty($q->reason_of_requirement)) { ?>
                                        <div style="font-size:12px; color:#334155; margin-bottom:4px; line-height:1.45;">
                                            <?php if (!empty($q->box_no)) { ?>
                                                <div><strong><?= ($q->query_type === 'Validation Error / Additional Requirement') ? 'Box No / Area' : 'Box No' ?>:</strong> <?= html_escape($q->box_no) ?></div>
                                            <?php } ?>
                                            <?php if (!empty($q->received_size)) { ?>
                                                <div><strong>Received Size:</strong> <?= html_escape($q->received_size) ?></div>
                                            <?php } ?>
                                            <?php if (!empty($q->required_size)) { ?>
                                                <div><strong>Required Size:</strong> <?= html_escape($q->required_size) ?></div>
                                            <?php } ?>
                                            <?php if (!empty($q->reason_of_requirement)) { ?>
                                                <div><strong>Reason:</strong> <?= html_escape($q->reason_of_requirement) ?></div>
                                            <?php } ?>
                                        </div>
                                    <?php } ?>
                                    <div style="font-size:12.5px; color:#0f172a; margin-bottom:4px;">
                                        <strong>Remarks:</strong> <?= nl2br(html_escape($q->remarks)) ?>
                                    </div>
                                    <div style="font-size:11px; color:#64748b;">
                                        <strong>Raised By:</strong> <?= html_escape($q->fullname ?? 'N/A') ?> |
                                        <?= !empty($q->created_date) ? date('d-m-Y h:i A', strtotime($q->created_date)) : '-' ?>
                                    </div>
                                    <?php if ($q_file_url !== '') { ?>
                                        <div style="margin-top:6px;">
                                            <?php if ($q_is_img) { ?>
                                                <img src="<?= html_escape($q_file_url) ?>" width="58" class="preview-design" data-path="<?= html_escape($q_file_url) ?>" data-type="image" style="cursor:pointer; border-radius:4px; border:1px solid #cbd5e1;">
                                            <?php } elseif ($q_is_vid) { ?>
                                                <button type="button" class="btn btn-xs btn-info preview-design" data-path="<?= html_escape($q_file_url) ?>" data-type="video" style="background:#7c3aed; border-color:#6d28d9;">
                                                    <i class="fa fa-video-camera"></i> View Video
                                                </button>
                                            <?php } else { ?>
                                                <a href="javascript:void(0)" class="btn btn-xs btn-primary preview-design" data-path="<?= html_escape($q_file_url) ?>" data-type="pdf">
                                                    <i class="fa fa-file-o"></i> View File
                                                </a>
                                            <?php } ?>
                                        </div>
                                    <?php } ?>
                                    <?= dispatch_item_render_query_comments($q_comments) ?>
                                </td>
                                <td>
                                    <?php if ($is_resolved) { ?>
                                        <div><span class="label label-success"><i class="fa fa-check-circle"></i> Final Resolved</span></div>
                                        <?php if (!empty($q->resolve_remarks)) { ?>
                                            <div style="font-size:12px; color:#14532d; margin-top:5px;">
                                                <strong>Final Comment:</strong> <?= nl2br(html_escape($q->resolve_remarks)) ?>
                                            </div>
                                        <?php } ?>
                                        <div style="font-size:11px; color:#475569; margin-top:4px;">
                                            <strong>By:</strong> <?= html_escape($q->resolved_by_name ?? 'N/A') ?><br>
                                            <strong>On:</strong> <?= !empty($q->resolved_at) ? date('d-m-Y h:i A', strtotime($q->resolved_at)) : '-' ?>
                                        </div>
                                        <?php if (!empty($q->resolve_media)) { ?>
                                            <div style="margin-top:6px;">
                                                <?= dispatch_item_render_media($q->resolve_media) ?>
                                            </div>
                                        <?php } ?>
                                    <?php } elseif ($is_rd_rec) { ?>
                                        <span class="label label-primary"><i class="fa fa-check"></i> Re-Dispatch Received</span>
                                        <div style="margin-top:5px; font-size:11px; color:#1e40af;">
                                            Re-Dispatch item arrived at site. Add final comment to mark <strong>Final Resolved</strong> (or initiate another Re-Dispatch if issue remains).
                                        </div>
                                    <?php } elseif ($is_rd_req) { ?>
                                        <span class="label" style="background:#7c3aed; color:#fff;"><i class="fa fa-retweet"></i> Re-Dispatch Required</span>
                                        <div style="margin-top:5px;">
                                            <span class="label label-<?= $rd_sum['cls'] ?>" style="font-size:10.5px;"><?= html_escape($rd_sum['label']) ?></span>
                                        </div>
                                    <?php } else { ?>
                                        <span class="label label-warning">Pending Resolution</span>
                                        <div class="text-muted" style="font-size:11px; margin-top:4px;">Add comment &amp; Final Resolve or Initiate Re-Dispatch.</div>
                                    <?php } ?>
                                </td>
                                <td class="text-center">
                                    <?php if (!$is_resolved) { ?>
                                        <div style="display:flex; flex-direction:column; gap:5px; align-items:center;">
                                            <button
                                                type="button"
                                                class="btn btn-xs btn-default add-query-comment-btn"
                                                data-toggle="modal"
                                                data-target="#dispatchQueryCommentModal"
                                                data-query-id="<?= $q_id ?>"
                                                data-client-id="<?= (int)$q->client_id ?>"
                                                data-query-code="<?= html_escape($qcode) ?>"
                                                data-query-type="<?= html_escape(!empty($q->query_type) ? $q->query_type : 'General Query') ?>"
                                                data-query-remarks="<?= html_escape($q->remarks) ?>"
                                            >
                                                <i class="fa fa-comment-o"></i> Add Comment
                                            </button>
                                            <button
                                                type="button"
                                                class="btn btn-xs <?= $is_rd_rec ? 'btn-primary' : 'btn-success' ?> resolve-query-btn"
                                                data-toggle="modal"
                                                data-target="#dispatchQueryResolveModal"
                                                data-query-id="<?= $q_id ?>"
                                                data-client-id="<?= (int)$q->client_id ?>"
                                                data-query-code="<?= html_escape($qcode) ?>"
                                                data-query-status="<?= html_escape($q_status) ?>"
                                                data-redispatch-in-progress="<?= $rd_sum['in_progress'] ? '1' : '0' ?>"
                                                data-item-name="<?= html_escape($q_item_name) ?>"
                                                data-query-type="<?= html_escape(!empty($q->query_type) ? $q->query_type : 'General Query') ?>"
                                                data-query-remarks="<?= html_escape($q->remarks) ?>"
                                            >
                                                <i class="fa fa-check"></i> <?= $is_rd_rec ? 'Final Resolve' : 'Resolve / Re-Dispatch' ?>
                                            </button>
                                        </div>
                                    <?php } else { ?>
                                        <span class="text-success" style="font-size:12px; font-weight:600;">
                                            <i class="fa fa-check-circle"></i> Final Resolved
                                        </span>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php }
                    } else { ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted">No raised dispatch item queries to resolve yet.</td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php } ?>

<div class="remark_section">
        <?php 
$module = $this->uri->segment(5) ?: 'details';

$data['remarks'] = get_module_remarks($client_details->client_id, $module);

$this->load->view('admin/client/details/remarks_component', [
    'remarks'   => $data['remarks'],
    'client_id' => $client_details->client_id,
    'module'    => $module,
]);
?>
</div>



<div class="modal fade" id="dispatchQueryModal" tabindex="-1" role="dialog" aria-labelledby="dispatchQueryModalTitle">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">

            <div class="modal-header bg-danger">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title" id="dispatchQueryModalTitle"><i class="fa fa-comment"></i> Add Item Queries (Batch)</h4>
            </div>

            <form id="dispatchQueryForm" action="<?= base_url('admin/client/add_dispatch_query') ?>" method="post" enctype="multipart/form-data">

                <div id="dq_close_confirm_bar" role="alertdialog" aria-labelledby="dq_close_confirm_title"
                     style="display:none; background:#fff7ed; border-bottom:2px solid #f97316; padding:12px 15px;">
                    <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px; flex-wrap:wrap;">
                        <div style="flex:1; min-width:220px;">
                            <div id="dq_close_confirm_title" style="font-weight:700; color:#9a3412; font-size:13px; margin-bottom:4px;">
                                <i class="fa fa-exclamation-triangle"></i> Are you sure you want to discard and close?
                            </div>
                            <div id="dq_close_confirm_desc" style="font-size:12px; color:#7c2d12;">
                                You have unsaved or unsubmitted query items. Closing now will lose your changes.
                            </div>
                        </div>
                        <div style="display:flex; gap:8px; align-items:center;">
                            <button type="button" id="dq_confirm_keep_btn" class="btn btn-sm btn-default" style="font-weight:600;">
                                Keep Editing
                            </button>
                            <button type="button" id="dq_confirm_discard_btn" class="btn btn-sm btn-danger" style="font-weight:600;">
                                Yes, Discard &amp; Close
                            </button>
                        </div>
                    </div>
                </div>

                <div class="modal-body" style="max-height:70vh; overflow-y:auto;">

                    <input type="hidden" name="dispatch_id" id="dispatch_query_id">
                    <input type="hidden" name="client_id" value="<?= $client_details->client_id ?>">
                    <input type="hidden" name="uploaded_file_name" id="dispatch_query_uploaded_file" value="">
                    <input type="hidden" name="queries_json" id="dq_queries_json_input" value="">

                    <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:9px 12px; margin-bottom:12px;">
                        <div style="font-size:13px; color:#334155;">
                            Dispatch Item / Lot: <strong id="dq_query_item_label">Selected Item</strong>
                        </div>
                        <button type="button" id="dq_add_new_query_btn" class="btn btn-xs btn-primary" style="font-weight:600; padding:5px 10px;">
                            <i class="fa fa-plus"></i> Add New Query
                        </button>
                    </div>

                    <div id="dq_saved_queries_wrap" style="margin-bottom:14px;">
                        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:6px;">
                            <span style="font-size:12px; font-weight:700; color:#1e293b; text-transform:uppercase; letter-spacing:0.3px;">
                                <i class="fa fa-list-alt"></i> Saved Queries Ready to Submit (<span id="dq_saved_queries_count">0</span>)
                            </span>
                            <span style="font-size:11px; color:#64748b;">
                                Save each query below, then submit all together.
                            </span>
                        </div>
                        <div id="dq_saved_queries_empty" style="font-size:12px; color:#64748b; background:#f8fafc; border:1px dashed #cbd5e1; border-radius:6px; padding:10px 12px; text-align:center;">
                            No queries saved yet. Fill the query form below and click <strong>Save Query</strong>.
                        </div>
                        <div id="dq_saved_queries_list" style="display:none;"></div>
                    </div>

                    <div id="dq_submit_warning_bar" role="alert" style="display:none; background:#fef2f2; border:1px solid #fecaca; color:#991b1b; border-radius:6px; padding:9px 12px; margin-bottom:12px; font-size:12px; font-weight:600;"></div>

                    <div id="dq_query_editor_card" style="background:#ffffff; border:1px solid #cbd5e1; border-radius:6px; padding:14px;">
                        <div style="display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid #e2e8f0; padding-bottom:8px; margin-bottom:12px;">
                            <strong id="dq_query_editor_heading" style="font-size:13px; color:#0f172a;">
                                <i class="fa fa-plus-circle text-danger"></i> Query Entry #1
                            </strong>
                            <span id="dq_query_editor_mode_badge" class="label label-info" style="display:none;">Editing Saved Entry</span>
                        </div>

                        <div id="dq_query_form_alert" role="alert" style="display:none; background:#fef2f2; border:1px solid #fecaca; color:#991b1b; border-radius:5px; padding:8px 10px; margin-bottom:10px; font-size:12px;"></div>

                        <!-- Query Type (Above Remark) -->
                        <div class="form-group">
                            <label for="dispatch_query_type">Query Type <span class="text-danger">*</span></label>
                            <select name="query_type" id="dispatch_query_type" class="form-control">
                                <option value="">-- Select Query Type --</option>
                                <option value="Size Issue — Cut list Error">1. Size Issue — Cut list Error</option>
                                <option value="Validation Error / Additional Requirement">2. Validation Error / Additional Requirement</option>
                                <option value="Material missing / damaged">3. Material missing / damaged</option>
                                <option value="Scratch Issue">4. Scratch Issue</option>
                            </select>
                        </div>

                        <!-- Option 1: Size Issue — Cut list Error -->
                        <div id="dq_opt1_fields" style="display:none; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 12px; margin-bottom:12px;">
                            <div class="form-group">
                                <label for="dq_opt1_box_no">Box No <span class="text-danger">*</span></label>
                                <input type="text" name="box_no" id="dq_opt1_box_no" class="form-control" placeholder="Enter Box No">
                            </div>
                            <div class="row">
                                <div class="col-sm-6">
                                    <div class="form-group" style="margin-bottom:0;">
                                        <label for="dq_opt1_received_size">Received Size <span class="text-danger">*</span></label>
                                        <input type="text" name="received_size" id="dq_opt1_received_size" class="form-control" placeholder="Enter Received Size">
                                    </div>
                                </div>
                                <div class="col-sm-6">
                                    <div class="form-group" style="margin-bottom:0;">
                                        <label for="dq_opt1_required_size">Required Size <span class="text-danger">*</span></label>
                                        <input type="text" name="required_size" id="dq_opt1_required_size" class="form-control" placeholder="Enter Required Size">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Option 2: Validation Error / Additional Requirement -->
                        <div id="dq_opt2_fields" style="display:none; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 12px; margin-bottom:12px;">
                            <div class="form-group">
                                <label for="dq_opt2_box_no_area">Box No or Area <span class="text-danger">*</span></label>
                                <input type="text" name="box_no_or_area" id="dq_opt2_box_no_area" class="form-control" placeholder="Enter Box No or Area">
                            </div>
                            <div class="form-group">
                                <label for="dq_opt2_reason">Reason of Requirement <span class="text-danger">*</span></label>
                                <input type="text" name="reason_of_requirement" id="dq_opt2_reason" class="form-control" placeholder="Enter Reason of Requirement">
                            </div>
                            <div class="form-group" style="margin-bottom:0;">
                                <label for="dq_opt2_required_size">Required Size <span class="text-danger">*</span></label>
                                <input type="text" name="required_size" id="dq_opt2_required_size" class="form-control" placeholder="Enter Required Size">
                            </div>
                        </div>

                        <!-- Remark -->
                        <div class="form-group">
                            <label for="dispatch_query_remarks">Remark <span class="text-danger">*</span></label>
                            <textarea name="remarks" id="dispatch_query_remarks" class="form-control" rows="2" placeholder="Enter remarks..."></textarea>
                        </div>

                        <!-- File Upload (Mandatory, Supports Images, Videos, PDF with Upload Progress Bar) -->
                        <div class="form-group" style="margin-bottom:8px;">
                            <label for="dispatch_query_file_input">Upload File (Image / Video / PDF) <span class="text-danger">*</span></label>
                            <input type="file" id="dispatch_query_file_input" class="form-control" accept="image/*,video/*,.pdf,.jpg,.jpeg,.png,.gif,.webp,.mp4,.mov,.webm,.avi,.mkv,.m4v,.3gp">
                            <small class="text-muted">Upload is mandatory for each query entry. Select an Image, Video (MP4, MOV, WEBM, AVI, MKV), or PDF — Save Query enables once upload completes.</small>
                        </div>

                        <!-- Upload Progress Indicator -->
                        <div id="dq_upload_progress_wrap" style="display:none; background:#f8fafc; border:1px solid #cbd5e1; border-radius:6px; padding:10px 12px; margin-bottom:10px;">
                            <div style="display:flex; justify-content:space-between; font-size:12px; font-weight:600; margin-bottom:5px; color:#334155;">
                                <span id="dq_progress_label"><i class="fa fa-spinner fa-spin"></i> Uploading...</span>
                                <span id="dq_progress_stats">0%</span>
                            </div>
                            <div class="progress" style="height:20px; margin-bottom:6px; border-radius:4px; background:#e2e8f0;">
                                <div id="dq_progress_bar" class="progress-bar progress-bar-primary progress-bar-striped active" role="progressbar"
                                     aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"
                                     style="width:0%; min-width:2.5em; line-height:20px; font-weight:700;">
                                    0%
                                </div>
                            </div>
                            <div id="dq_upload_msg" style="font-size:12px;"></div>
                            <div id="dq_media_preview" style="margin-top:8px;"></div>
                        </div>

                        <div style="display:flex; align-items:center; justify-content:flex-end; gap:8px; padding-top:8px; border-top:1px solid #f1f5f9;">
                            <button type="button" id="dq_cancel_entry_btn" class="btn btn-default btn-sm">
                                Discard Draft
                            </button>
                            <button type="button" id="dq_save_query_item_btn" class="btn btn-primary btn-sm" disabled style="font-weight:600;">
                                <i class="fa fa-save"></i> Save Query
                            </button>
                        </div>
                    </div>

                </div>

                <div class="modal-footer" style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:8px;">
                    <span style="font-size:12px; color:#64748b;">
                        You can add multiple queries (even same Query Type) before submitting.
                    </span>
                    <div>
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" id="dispatch_query_submit_btn" class="btn btn-success" disabled style="font-weight:600;">
                            <i class="fa fa-check-circle"></i> Submit All Queries (0)
                        </button>
                    </div>
                </div>

            </form>

        </div>
    </div>
</div>


<!-- =========================================================
     MODAL: ADD COMMENT ON ITEM QUERY
     ========================================================= -->
<div class="modal fade" id="dispatchQueryCommentModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <div class="modal-header" style="background:#0f172a; color:#fff;">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff; opacity:0.85;">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title"><i class="fa fa-comment-o"></i> Add Query Comment</h4>
            </div>
            <form id="dispatchQueryCommentForm" action="<?= base_url('admin/client/add_dispatch_query_comment') ?>" method="post" enctype="multipart/form-data">
                <div class="modal-body">
                    <input type="hidden" name="query_id" id="comment_query_id">
                    <input type="hidden" name="client_id" id="comment_query_client_id" value="<?= (int)$client_details->client_id ?>">
                    <input type="hidden" name="comment_media" id="comment_query_media_json" value="">

                    <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 12px; margin-bottom:12px; font-size:12.5px;">
                        <div>
                            <span class="label" id="comment_query_code_badge" style="background:#0f172a; color:#fff; margin-right:6px;">MOD-QRY-</span>
                            <span class="label label-danger" id="comment_query_type_badge">-</span>
                        </div>
                        <div style="margin-top:5px; color:#334155;"><strong>Raised Query:</strong> <span id="comment_query_raised_text">-</span></div>
                    </div>

                    <div class="form-group">
                        <label>Comment <span class="text-danger">*</span></label>
                        <textarea name="comment_text" id="comment_query_text" class="form-control" rows="3" required placeholder="Enter update / comment on this query..."></textarea>
                    </div>

                    <div class="form-group" style="margin-bottom:8px;">
                        <label>Attach Proof / File (Optional — Photo / Video / PDF)</label>
                        <input type="file" id="comment_query_media_input" name="comment_media_files[]" class="form-control" multiple accept="image/*,video/*,.pdf,.jpg,.jpeg,.png,.gif,.webp,.pdf,.mp4,.mov,.webm,.avi,.mkv,.m4v,.3gp">
                    </div>

                    <div id="comment_query_progress_wrap" style="display:none; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 12px;">
                        <div style="display:flex; justify-content:space-between; font-size:12px; font-weight:600; margin-bottom:5px; color:#334155;">
                            <span id="comment_query_progress_label">Uploading...</span>
                            <span id="comment_query_progress_stats">0%</span>
                        </div>
                        <div class="progress" style="height:20px; margin-bottom:6px; border-radius:4px; background:#e2e8f0;">
                            <div id="comment_query_progress_bar" class="progress-bar progress-bar-primary progress-bar-striped active" role="progressbar" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" style="width:0%; min-width:2.5em; line-height:20px; font-weight:700;">0%</div>
                        </div>
                        <div id="comment_query_upload_msg" style="font-size:12px;"></div>
                        <div id="comment_query_media_preview" style="margin-top:8px; display:flex; flex-wrap:wrap; gap:6px;"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" id="comment_query_submit_btn" class="btn btn-primary" disabled>
                        <i class="fa fa-paper-plane"></i> Save Comment
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- =========================================================
     MODAL: RESOLVE / RE-DISPATCH ITEM QUERY (Action Choice + Mandatory Comment + Optional Proof Media)
     ========================================================= -->
<div class="modal fade" id="dispatchQueryResolveModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">

            <div class="modal-header bg-success">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
                <h4 class="modal-title"><i class="fa fa-check-square-o"></i> Resolve / Re-Dispatch Item Query</h4>
            </div>

            <form id="dispatchQueryResolveForm" action="<?= base_url('admin/client/resolve_dispatch_query') ?>" method="post" enctype="multipart/form-data">

                <div class="modal-body">

                    <input type="hidden" name="query_id" id="resolve_query_id">
                    <input type="hidden" name="client_id" id="resolve_query_client_id" value="<?= (int)$client_details->client_id ?>">
                    <input type="hidden" name="resolve_media" id="resolve_query_media_json" value="">

                    <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 12px; margin-bottom:12px; font-size:12.5px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:6px;">
                            <div>
                                <span class="label" id="resolve_query_code_badge" style="background:#0f172a; color:#fff; margin-right:6px;">MOD-QRY-</span>
                                <strong>Item:</strong> <span id="resolve_query_item_name">-</span>
                            </div>
                            <span class="label label-danger" id="resolve_query_type_badge">-</span>
                        </div>
                        <div style="margin-top:5px; color:#334155;"><strong>Raised Query:</strong> <span id="resolve_query_raised_text">-</span></div>
                    </div>

                    <div class="form-group">
                        <label>Resolution Outcome <span class="text-danger">*</span></label>
                        <div style="display:flex; flex-direction:column; gap:8px;">
                            <label style="display:flex; align-items:flex-start; gap:8px; padding:9px 11px; border:1.5px solid #16a34a; background:#ecfdf5; border-radius:6px; cursor:pointer; margin:0;">
                                <input type="radio" name="resolution_action" id="resolution_action_resolve" value="resolve" checked style="margin-top:3px;">
                                <span>
                                    <strong style="color:#14532d;">Final Resolve (Close Query with Comment)</strong><br>
                                    <small style="color:#166534;">Mark this query permanently Resolved with your closing comment (+ optional proof).</small>
                                </span>
                            </label>
                            <label id="resolution_action_redispatch_card" style="display:flex; align-items:flex-start; gap:8px; padding:9px 11px; border:1.5px solid #7c3aed; background:#f5f3ff; border-radius:6px; cursor:pointer; margin:0;">
                                <input type="radio" name="resolution_action" id="resolution_action_redispatch" value="redispatch" style="margin-top:3px;">
                                <span>
                                    <strong style="color:#4c1d95;"><i class="fa fa-retweet"></i> Not Resolved — Initiate Re-Dispatch Against Query</strong><br>
                                    <small id="resolution_action_redispatch_help" style="color:#5b21b6;">Opens a linked Re-Dispatch in Step 1 against this Query ID &rarr; runs Step 1 &rarr; Step 2 &rarr; Step 3 &rarr; Step 4 Received before Final Resolve.</small>
                                </span>
                            </label>
                        </div>
                    </div>

                    <div class="form-group">
                        <label id="resolve_query_remarks_label">Final Resolution Comment <span class="text-danger">*</span></label>
                        <textarea name="resolve_remarks" id="resolve_query_remarks" class="form-control" rows="3" required placeholder="Enter comment / action details..."></textarea>
                    </div>

                    <div class="form-group" style="margin-bottom:8px;">
                        <label>Upload Proof / Attachment (Optional — Photo / Video / PDF)</label>
                        <input type="file" id="resolve_query_media_input" name="resolve_media_files[]" class="form-control" multiple accept="image/*,video/*,.pdf,.jpg,.jpeg,.png,.gif,.webp,.pdf,.mp4,.mov,.webm,.avi,.mkv,.m4v,.3gp">
                        <small class="text-muted">You can attach Photo, Video, or PDF proof if available. If attaching a file, submit enables once upload completes.</small>
                    </div>

                    <div id="resolve_query_progress_wrap" style="display:none; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 12px;">
                        <div style="display:flex; justify-content:space-between; font-size:12px; font-weight:600; margin-bottom:5px; color:#334155;">
                            <span id="resolve_query_progress_label">Uploading...</span>
                            <span id="resolve_query_progress_stats">0%</span>
                        </div>
                        <div class="progress" style="height:20px; margin-bottom:6px; border-radius:4px; background:#e2e8f0;">
                            <div id="resolve_query_progress_bar" class="progress-bar progress-bar-primary progress-bar-striped active" role="progressbar"
                                aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"
                                style="width:0%; min-width:2.5em; line-height:20px; font-weight:700;">
                                0%
                            </div>
                        </div>
                        <div id="resolve_query_upload_msg" style="font-size:12px;"></div>
                        <div id="resolve_query_media_preview" style="margin-top:8px; display:flex; flex-wrap:wrap; gap:6px;"></div>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" id="resolve_query_submit_btn" class="btn btn-success" disabled>
                        <i class="fa fa-check-circle"></i> Mark Final Resolved
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>


<!-- 2D Design Preview Modal -->
<div class="modal fade" id="designPreviewModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Dispatch Preview</h5>
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
            </div>
            <div class="modal-body text-center" id="designPreviewContent">
                <!-- Dynamic content -->
            </div>
        </div>
    </div>
</div>

<script>
$(document).on('click', '.preview-design', function() {

    var filePath = $(this).data('path');
    var fileType = $(this).data('type');
    var html = '';

    if (fileType === 'image') {
        html = '<img src="' + filePath + '" class="img-fluid" style="max-width:100%; max-height:70vh; border-radius:6px;">';
    } else if (fileType === 'video' || /\.(mp4|mov|webm|avi|mkv|m4v|3gp)(\?|$)/i.test(filePath || '')) {
        html = '<video src="' + filePath + '" controls autoplay style="width:100%; max-height:520px; background:#000; border-radius:6px;"></video>';
    } else if (filePath.toLowerCase().endsWith('.pdf')) {
        html = '<iframe src="' + filePath + '" width="100%" height="600px"></iframe>';
    } else {
        html = '<a href="' + filePath + '" target="_blank" class="btn btn-primary">Download File</a>';
    }

    $('#designPreviewContent').html(html);
    $('#designPreviewModal').modal('show');
});
</script>




<div class="modal fade" id="three_d_design_approve_modal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">

            <div class="modal-header bg-success">
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
                <h4 class="modal-title"><i class="fa fa-check-square-o"></i> Dispatch Item Acceptance</h4>
            </div>

            <form id="three_d_approve_form" action="<?= base_url('admin/client/dispatch_request_status') ?>" method="post">

                <div class="modal-body">

                    <input type="hidden" name="design_id" id="approve_three_design_id">
                    <input type="hidden" name="client_id" id="status_three_client_id">
                    <input type="hidden" name="approve_media" id="approve_step_media_json" value="">

                    <p style="font-size:13px;">Item: <strong id="approve_step_item_name">-</strong></p>

                    <div class="form-group">
                        <label>Decision <span class="text-danger">*</span></label>
                        <select class="form-control" name="status" id="three_d_request_status" required>
                            <option value="Approved">Accepted</option>
                            <option value="Reject">Reject</option>
                        </select>
                    </div>

                    <!-- Remarks Field (for Reject) -->
                    <div class="form-group" id="three_d_remarks_box" style="display:none;">
                        <label>Rejection Remarks <span class="text-danger">*</span></label>
                        <textarea name="remark" id="three_d_remarks_text" class="form-control" rows="3"
                            placeholder="Enter rejection remarks"></textarea>
                    </div>

                    <!-- Upload Proof Photo/Video -->
                    <div class="form-group">
                        <label>Upload Proof (Photo / Video) <span id="approve_step_media_req_star" class="text-danger">*</span></label>
                        <input type="file" id="approve_step_media_input" class="form-control" multiple accept="image/*,video/*,.jpg,.jpeg,.png,.gif,.webp,.mp4,.mov,.webm,.avi,.mkv,.m4v,.3gp">
                        <small class="text-muted">Upload Photo (JPG, PNG, WEBP) or Video (MP4, MOV, WEBM). Submit enables after upload completes.</small>
                    </div>

                    <div id="approve_step_progress_wrap" style="display:none; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 12px; margin-bottom:8px;">
                        <div style="display:flex; justify-content:space-between; font-size:12px; font-weight:600; margin-bottom:5px; color:#334155;">
                            <span id="approve_step_progress_label">Uploading...</span>
                            <span id="approve_step_progress_stats">0%</span>
                        </div>
                        <div class="progress" style="height:20px; margin-bottom:6px; border-radius:4px; background:#e2e8f0;">
                            <div id="approve_step_progress_bar" class="progress-bar progress-bar-primary progress-bar-striped active" role="progressbar"
                                aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"
                                style="width:0%; min-width:2.5em; line-height:20px; font-weight:700;">
                                0%
                            </div>
                        </div>
                        <div id="approve_step_upload_msg" style="font-size:12px;"></div>
                        <div id="approve_step_media_preview" style="margin-top:8px; display:flex; flex-wrap:wrap; gap:6px;"></div>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">
                        Cancel
                    </button>
                    <button type="submit" id="approve_step_submit_btn" class="btn btn-success" disabled>
                        <i class="fa fa-check"></i> Submit
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>

<!-- =========================================================
     MODAL: FIELD DISPATCHER CHECK (Photo/Video + Remarks)
     ========================================================= -->
<div class="modal fade" id="dispatchFieldCheckModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">

            <div class="modal-header" style="background:#0f172a; color:#fff;">
                <button type="button" class="close" data-dismiss="modal" style="color:#fff;">
                    <span>&times;</span>
                </button>
                <h4 class="modal-title"><i class="fa fa-truck"></i> Field Dispatcher Check</h4>
            </div>

            <form id="dispatch_field_check_form" action="<?= base_url('admin/client/dispatch_item_field_check') ?>" method="post">

                <div class="modal-body">

                    <input type="hidden" name="design_id" id="field_check_design_id">
                    <input type="hidden" name="client_id" id="field_check_client_id" value="<?= (int)$client_details->client_id ?>">
                    <input type="hidden" name="field_dispatch_media" id="field_check_media_json" value="">

                    <p style="font-size:13px;">Item: <strong id="field_check_item_name">-</strong></p>

                    <div class="form-group">
                        <label>Upload Field Check Photo / Video <span class="text-danger">*</span></label>
                        <input type="file" id="field_check_media_input" class="form-control" multiple accept="image/*,video/*,.jpg,.jpeg,.png,.gif,.webp,.mp4,.mov,.webm,.avi,.mkv,.m4v,.3gp">
                        <small class="text-muted">Upload Photo (JPG, PNG, WEBP) or Video (MP4, MOV, WEBM). Button enables after upload completes.</small>
                    </div>

                    <div id="field_check_progress_wrap" style="display:none; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 12px; margin-bottom:10px;">
                        <div style="display:flex; justify-content:space-between; font-size:12px; font-weight:600; margin-bottom:5px; color:#334155;">
                            <span id="field_check_progress_label">Uploading...</span>
                            <span id="field_check_progress_stats">0%</span>
                        </div>
                        <div class="progress" style="height:20px; margin-bottom:6px; border-radius:4px; background:#e2e8f0;">
                            <div id="field_check_progress_bar" class="progress-bar progress-bar-primary progress-bar-striped active" role="progressbar"
                                aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"
                                style="width:0%; min-width:2.5em; line-height:20px; font-weight:700;">
                                0%
                            </div>
                        </div>
                        <div id="field_check_upload_msg" style="font-size:12px;"></div>
                        <div id="field_check_media_preview" style="margin-top:8px; display:flex; flex-wrap:wrap; gap:6px;"></div>
                    </div>

                    <div class="form-group">
                        <label>Field Dispatch Remarks <span class="text-danger">*</span></label>
                        <textarea name="field_dispatch_remark" id="field_check_remark_text" class="form-control" rows="3" required placeholder="Enter Field Dispatcher check remarks..."></textarea>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" id="field_check_submit_btn" class="btn btn-primary" disabled>
                        <i class="fa fa-check-circle"></i> Submit Field Dispatch Check
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>


 <div class="modal fade" id="dispatchReturnModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">

            <div class="modal-header bg-warning">
                <button type="button" class="close" data-dismiss="modal">
                    <span>&times;</span>
                </button>
                <h4 class="modal-title"><i class="fa fa-undo"></i> Dispatch Status (Item Received)</h4>
            </div>

            <form id="dispatch_status_form" action="<?= base_url('admin/client/dispatch_request_status') ?>" method="post">

                <div class="modal-body">

                    <input type="hidden" name="design_id" id="dispatch_return_id">
                    <input type="hidden" name="client_id" value="<?= (int)$client_details->client_id ?>">
                    <input type="hidden" name="received_media" id="status_step_media_json" value="">

                    <p style="font-size:13px;">Item: <strong id="status_step_item_name">-</strong></p>

                    <!-- RECEIVE OPTION -->
                    <div class="form-group">
                        <label>Item Received ? <span class="text-danger">*</span></label>
                        <select name="is_recived" id="is_recived" class="form-control" required>
                            <option value="">Select</option>
                            <option value="1">Yes</option>
                            <option value="0">No</option>
                        </select>
                    </div>

                    <!-- RECEIVE DATE -->
                    <div class="form-group" id="receive_date_box" style="display:none;">
                        <label>Received Date</label>
                        <input type="date" name="recived_date" id="status_received_date" class="form-control">
                    </div>

                    <!-- Upload Proof Photo/Video -->
                    <div class="form-group">
                        <label>Upload Item Received Proof (Photo / Video) <span id="status_step_media_req_star" class="text-danger" style="display:none;">*</span></label>
                        <input type="file" id="status_step_media_input" class="form-control" multiple accept="image/*,video/*,.jpg,.jpeg,.png,.gif,.webp,.mp4,.mov,.webm,.avi,.mkv,.m4v,.3gp">
                        <small class="text-muted">Upload Photo (JPG, PNG, WEBP) or Video (MP4, MOV, WEBM). Mandatory when Item Received is Yes.</small>
                    </div>

                    <div id="status_step_progress_wrap" style="display:none; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 12px; margin-bottom:8px;">
                        <div style="display:flex; justify-content:space-between; font-size:12px; font-weight:600; margin-bottom:5px; color:#334155;">
                            <span id="status_step_progress_label">Uploading...</span>
                            <span id="status_step_progress_stats">0%</span>
                        </div>
                        <div class="progress" style="height:20px; margin-bottom:6px; border-radius:4px; background:#e2e8f0;">
                            <div id="status_step_progress_bar" class="progress-bar progress-bar-primary progress-bar-striped active" role="progressbar"
                                aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"
                                style="width:0%; min-width:2.5em; line-height:20px; font-weight:700;">
                                0%
                            </div>
                        </div>
                        <div id="status_step_upload_msg" style="font-size:12px;"></div>
                        <div id="status_step_media_preview" style="margin-top:8px; display:flex; flex-wrap:wrap; gap:6px;"></div>
                    </div>

                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-default"
                        data-dismiss="modal">Cancel</button>

                    <button type="submit" id="status_step_submit_btn" class="btn btn-success" disabled>
                        <i class="fa fa-check"></i> Update
                    </button>
                </div>

            </form>

        </div>
    </div>
</div>


<script>
// Shared real-time XHR uploader for Dispatch Item workflow steps (Approve, Field Check, Dispatch Status)
function initDispatchStepMediaUploader(cfg) {
    var xhr = null;
    var isUploading = false;

    function refreshSubmit() {
        var hasFiles = !!$(cfg.hiddenJson).val();
        var allow = !isUploading && cfg.canSubmit(hasFiles);
        $(cfg.submitBtn).prop('disabled', !allow);
    }

    function resetState() {
        if (xhr && xhr.readyState !== 4) {
            try { xhr.abort(); } catch (e) {}
        }
        xhr = null;
        isUploading = false;
        $(cfg.fileInput).val('');
        $(cfg.hiddenJson).val('');
        $(cfg.progressWrap).hide();
        $(cfg.progressBar)
            .removeClass('progress-bar-success progress-bar-danger')
            .addClass('progress-bar-primary progress-bar-striped active')
            .css('width', '0%').attr('aria-valuenow', 0).text('0%');
        $(cfg.progressLabel).text('Uploading...');
        $(cfg.progressStats).text('0%');
        $(cfg.uploadMsg).html('');
        $(cfg.previewBox).html('');
        refreshSubmit();
    }

    $(document).on('change', cfg.fileInput, function() {
        var files = this.files;
        if (!files || files.length === 0) {
            resetState();
            return;
        }
        if (xhr && xhr.readyState !== 4) {
            try { xhr.abort(); } catch (e) {}
        }

        var ids = cfg.getIds();
        var fd = new FormData();
        fd.append('client_id', ids.clientId || '');
        if (ids.designId !== undefined) {
            fd.append('design_id', ids.designId || '');
        }
        if (ids.queryId !== undefined) {
            fd.append('query_id', ids.queryId || '');
        }
        if (cfg.step) {
            fd.append('step', cfg.step);
        }
        for (var i = 0; i < files.length; i++) {
            fd.append('step_media[]', files[i]);
        }

        isUploading = true;
        $(cfg.hiddenJson).val('');
        $(cfg.previewBox).html('');
        $(cfg.uploadMsg).html('<span class="text-info"><i class="fa fa-spinner fa-spin"></i> Uploading selected file(s)...</span>');
        $(cfg.progressBar)
            .removeClass('progress-bar-success progress-bar-danger')
            .addClass('progress-bar-primary progress-bar-striped active')
            .css('width', '0%').attr('aria-valuenow', 0).text('0%');
        $(cfg.progressLabel).text('Uploading ' + files.length + ' file(s)...');
        $(cfg.progressStats).text('0%');
        $(cfg.progressWrap).show();
        refreshSubmit();

        xhr = $.ajax({
            url: cfg.uploadUrl || '<?= base_url('admin/client/upload_dispatch_item_step_media') ?>',
            type: 'POST',
            data: fd,
            contentType: false,
            processData: false,
            dataType: 'json',
            xhr: function() {
                var nativeXhr = $.ajaxSettings.xhr();
                if (nativeXhr.upload) {
                    nativeXhr.upload.addEventListener('progress', function(e) {
                        if (e.lengthComputable) {
                            var pct = Math.round((e.loaded / e.total) * 100);
                            $(cfg.progressBar).css('width', pct + '%').attr('aria-valuenow', pct).text(pct + '%');
                            $(cfg.progressStats).text(formatDqBytes(e.loaded) + ' / ' + formatDqBytes(e.total) + ' (' + pct + '%)');
                            if (pct >= 100) {
                                $(cfg.progressLabel).text('Processing upload...');
                            }
                        }
                    }, false);
                }
                return nativeXhr;
            },
            success: function(res) {
                isUploading = false;
                if (res && res.status === 'success' && res.files && res.files.length > 0) {
                    $(cfg.hiddenJson).val(JSON.stringify(res.files));
                    $(cfg.progressBar)
                        .removeClass('progress-bar-primary progress-bar-danger active')
                        .addClass('progress-bar-success')
                        .css('width', '100%').attr('aria-valuenow', 100).text('100%');
                    $(cfg.progressLabel).text('Upload Complete');
                    $(cfg.uploadMsg).html('<span class="text-success"><i class="fa fa-check-circle"></i> ' + (res.message || 'File(s) uploaded successfully.') + '</span>');

                    var previewHtml = '';
                    res.files.forEach(function(f) {
                        var fileUrl = '<?= base_url() ?>' + encodeURI(f.path || '');
                        var safeName = $('<span>').text(f.fileName || 'File').html();
                        if (f.is_image) {
                            previewHtml += '<img src="' + fileUrl + '" class="preview-design" data-path="' + fileUrl + '" data-type="image" style="width:54px;height:44px;object-fit:cover;border-radius:4px;border:1px solid #cbd5e1;cursor:pointer;">';
                        } else if (f.is_video) {
                            previewHtml += '<a href="javascript:void(0)" class="btn btn-xs btn-primary preview-design" data-path="' + fileUrl + '" data-type="video"><i class="fa fa-video-camera"></i> ' + safeName + '</a>';
                        } else {
                            previewHtml += '<span class="label label-info"><i class="fa fa-file"></i> ' + safeName + '</span>';
                        }
                    });
                    $(cfg.previewBox).html(previewHtml);
                } else {
                    $(cfg.hiddenJson).val('');
                    $(cfg.progressBar).removeClass('progress-bar-primary active').addClass('progress-bar-danger').text('Failed');
                    $(cfg.uploadMsg).html('<span class="text-danger"><i class="fa fa-exclamation-circle"></i> ' + (res && res.message ? res.message : 'Upload failed.') + '</span>');
                }
                refreshSubmit();
            },
            error: function(jqXhr, textStatus) {
                isUploading = false;
                $(cfg.hiddenJson).val('');
                if (textStatus === 'abort') {
                    return;
                }
                var errMsg = 'Upload failed. Please check file format/size and try again.';
                if (jqXhr && jqXhr.responseJSON && jqXhr.responseJSON.message) {
                    errMsg = jqXhr.responseJSON.message;
                }
                $(cfg.progressBar).removeClass('progress-bar-primary active').addClass('progress-bar-danger').text('Error');
                $(cfg.progressLabel).text('Upload Failed');
                $(cfg.uploadMsg).html('<span class="text-danger"><i class="fa fa-exclamation-circle"></i> ' + errMsg + '</span>');
                refreshSubmit();
            }
        });
    });

    $(cfg.modal).on('hidden.bs.modal', resetState);
    return { reset: resetState, refreshSubmit: refreshSubmit };
}

var approveStepUploader = initDispatchStepMediaUploader({
    modal: '#three_d_design_approve_modal',
    step: 'approve',
    fileInput: '#approve_step_media_input',
    hiddenJson: '#approve_step_media_json',
    progressWrap: '#approve_step_progress_wrap',
    progressBar: '#approve_step_progress_bar',
    progressLabel: '#approve_step_progress_label',
    progressStats: '#approve_step_progress_stats',
    uploadMsg: '#approve_step_upload_msg',
    previewBox: '#approve_step_media_preview',
    submitBtn: '#approve_step_submit_btn',
    getIds: function() {
        return {
            clientId: $('#status_three_client_id').val(),
            designId: $('#approve_three_design_id').val()
        };
    },
    canSubmit: function(hasFiles) {
        var st = $('#three_d_request_status').val();
        if (st === 'Approved') {
            return hasFiles;
        }
        return true;
    }
});

var fieldCheckUploader = initDispatchStepMediaUploader({
    modal: '#dispatchFieldCheckModal',
    step: 'field_check',
    fileInput: '#field_check_media_input',
    hiddenJson: '#field_check_media_json',
    progressWrap: '#field_check_progress_wrap',
    progressBar: '#field_check_progress_bar',
    progressLabel: '#field_check_progress_label',
    progressStats: '#field_check_progress_stats',
    uploadMsg: '#field_check_upload_msg',
    previewBox: '#field_check_media_preview',
    submitBtn: '#field_check_submit_btn',
    getIds: function() {
        return {
            clientId: $('#field_check_client_id').val(),
            designId: $('#field_check_design_id').val()
        };
    },
    canSubmit: function(hasFiles) {
        return hasFiles && $.trim($('#field_check_remark_text').val()).length > 0;
    }
});

var statusStepUploader = initDispatchStepMediaUploader({
    modal: '#dispatchReturnModal',
    step: 'status',
    fileInput: '#status_step_media_input',
    hiddenJson: '#status_step_media_json',
    progressWrap: '#status_step_progress_wrap',
    progressBar: '#status_step_progress_bar',
    progressLabel: '#status_step_progress_label',
    progressStats: '#status_step_progress_stats',
    uploadMsg: '#status_step_upload_msg',
    previewBox: '#status_step_media_preview',
    submitBtn: '#status_step_submit_btn',
    getIds: function() {
        return {
            clientId: '<?= (int)$client_details->client_id ?>',
            designId: $('#dispatch_return_id').val()
        };
    },
    canSubmit: function(hasFiles) {
        var rec = $('#is_recived').val();
        if (rec === '1') {
            return hasFiles;
        }
        return rec === '0';
    }
});

var resolveQueryUploader = initDispatchStepMediaUploader({
    modal: '#dispatchQueryResolveModal',
    uploadUrl: '<?= base_url('admin/client/upload_dispatch_query_resolve_media') ?>',
    fileInput: '#resolve_query_media_input',
    hiddenJson: '#resolve_query_media_json',
    progressWrap: '#resolve_query_progress_wrap',
    progressBar: '#resolve_query_progress_bar',
    progressLabel: '#resolve_query_progress_label',
    progressStats: '#resolve_query_progress_stats',
    uploadMsg: '#resolve_query_upload_msg',
    previewBox: '#resolve_query_media_preview',
    submitBtn: '#resolve_query_submit_btn',
    getIds: function() {
        return {
            clientId: $('#resolve_query_client_id').val(),
            queryId: $('#resolve_query_id').val()
        };
    },
    canSubmit: function(hasFiles) {
        return $.trim($('#resolve_query_remarks').val()).length > 0;
    }
});

var commentQueryUploader = initDispatchStepMediaUploader({
    modal: '#dispatchQueryCommentModal',
    uploadUrl: '<?= base_url('admin/client/upload_dispatch_query_resolve_media') ?>',
    fileInput: '#comment_query_media_input',
    hiddenJson: '#comment_query_media_json',
    progressWrap: '#comment_query_progress_wrap',
    progressBar: '#comment_query_progress_bar',
    progressLabel: '#comment_query_progress_label',
    progressStats: '#comment_query_progress_stats',
    uploadMsg: '#comment_query_upload_msg',
    previewBox: '#comment_query_media_preview',
    submitBtn: '#comment_query_submit_btn',
    getIds: function() {
        return {
            clientId: $('#comment_query_client_id').val(),
            queryId: $('#comment_query_id').val()
        };
    },
    canSubmit: function() {
        return $.trim($('#comment_query_text').val()).length > 0;
    }
});

$(document).on('click', '.add-query-comment-btn', function() {
    $('#comment_query_id').val($(this).data('query-id') || '');
    $('#comment_query_client_id').val($(this).data('client-id') || '<?= (int)$client_details->client_id ?>');
    $('#comment_query_code_badge').text($(this).data('query-code') || 'MOD-QRY-');
    $('#comment_query_type_badge').text($(this).data('query-type') || 'General Query');
    $('#comment_query_raised_text').text($(this).data('query-remarks') || '-');
    $('#comment_query_text').val('');
    commentQueryUploader.reset();
});

$(document).on('input', '#comment_query_text', function() {
    commentQueryUploader.refreshSubmit();
});

function syncResolveActionUi() {
    var action = $('input[name="resolution_action"]:checked').val() || 'resolve';
    if (action === 'redispatch') {
        $('#resolve_query_remarks_label').html('Re-Dispatch Comment / Instructions <span class="text-danger">*</span>');
        $('#resolve_query_submit_btn')
            .removeClass('btn-success')
            .addClass('btn-primary')
            .css({ backgroundColor: '#7c3aed', borderColor: '#6d28d9' })
            .html('<i class="fa fa-retweet"></i> Initiate Re-Dispatch');
    } else {
        $('#resolve_query_remarks_label').html('Final Resolution Comment <span class="text-danger">*</span>');
        $('#resolve_query_submit_btn')
            .removeClass('btn-primary')
            .addClass('btn-success')
            .css({ backgroundColor: '', borderColor: '' })
            .html('<i class="fa fa-check-circle"></i> Mark Final Resolved');
    }
}

$(document).on('click', '.resolve-query-btn', function() {
    var qid    = $(this).data('query-id') || '';
    var cid    = $(this).data('client-id') || '<?= (int)$client_details->client_id ?>';
    var qcode  = $(this).data('query-code') || ('MOD-QRY-' + qid);
    var rdProg = String($(this).data('redispatch-in-progress') || '0') === '1';

    $('#resolve_query_id').val(qid);
    $('#resolve_query_client_id').val(cid);
    $('#resolve_query_code_badge').text(qcode);
    $('#resolve_query_item_name').text($(this).data('item-name') || '-');
    $('#resolve_query_type_badge').text($(this).data('query-type') || 'General Query');
    $('#resolve_query_raised_text').text($(this).data('query-remarks') || '-');
    $('#resolve_query_remarks').val('');

    $('#resolution_action_resolve').prop('checked', true);
    if (rdProg) {
        $('#resolution_action_redispatch').prop('disabled', true);
        $('#resolution_action_redispatch_card').css('opacity', '0.6');
        $('#resolution_action_redispatch_help').text('A Re-Dispatch for this query is currently in progress (Steps 1-4).');
    } else {
        $('#resolution_action_redispatch').prop('disabled', false);
        $('#resolution_action_redispatch_card').css('opacity', '1');
        $('#resolution_action_redispatch_help').text('Opens a linked Re-Dispatch in Step 1 against this Query ID -> runs Step 1 -> Step 2 -> Step 3 -> Step 4 Received before Final Resolve.');
    }

    syncResolveActionUi();
    resolveQueryUploader.reset();
});

$(document).on('change', 'input[name="resolution_action"]', function() {
    syncResolveActionUi();
    resolveQueryUploader.refreshSubmit();
});

$(document).on('input', '#resolve_query_remarks', function() {
    resolveQueryUploader.refreshSubmit();
});

$(document).on('click', '.approve_request_btn', function() {
    var three_design_id = $(this).data('three_design_id');
    var three_client_id = $(this).data('three_client_id');
    var item_name       = $(this).data('item_name') || '-';
    $('#approve_three_design_id').val(three_design_id);
    $('#status_three_client_id').val(three_client_id);
    $('#approve_step_item_name').text(item_name);
    $('#three_d_request_status').val('Approved').trigger('change');
    approveStepUploader.reset();
});

$(document).on('change', '#three_d_request_status', function() {
    var status = $(this).val();
    if (status === 'Reject') {
        $('#three_d_remarks_box').show();
        $('#three_d_remarks_text').prop('required', true);
        $('#approve_step_media_req_star').hide();
    } else {
        $('#three_d_remarks_box').hide();
        $('#three_d_remarks_text').prop('required', false).val('');
        $('#approve_step_media_req_star').show();
    }
    approveStepUploader.refreshSubmit();
});

$(document).on('click', '.open_field_check_btn', function() {
    $('#field_check_design_id').val($(this).data('id'));
    $('#field_check_client_id').val($(this).data('client-id') || '<?= (int)$client_details->client_id ?>');
    $('#field_check_item_name').text($(this).data('name') || '-');
    $('#field_check_remark_text').val('');
    fieldCheckUploader.reset();
});

$(document).on('input', '#field_check_remark_text', function() {
    fieldCheckUploader.refreshSubmit();
});

$(document).on('click', '.dispatch_return_btn', function() {
    var id = $(this).data('id');
    $('#dispatch_return_id').val(id);
    $('#status_step_item_name').text($(this).data('name') || '-');
    $('#is_recived').val('').trigger('change');
    $('#status_received_date').val('');
    statusStepUploader.reset();
});

// return remark show
$(document).on('change', '#is_return', function() {
    if ($(this).val() == 1) {
        $('#return_remark_box').show();
    } else {
        $('#return_remark_box').hide();
    }
});

// receive date & media requirement toggle
$(document).on('change', '#is_recived', function() {
    if ($(this).val() == '1') {
        $('#receive_date_box').show();
        $('#status_step_media_req_star').show();
    } else {
        $('#receive_date_box').hide();
        $('#status_step_media_req_star').hide();
    }
    statusStepUploader.refreshSubmit();
});

var dqUploadXhr = null;
var dqIsUploading = false;
var dqSavedQueries = [];
var dqEditingQueryIndex = -1;
var dqQueryEditorOpen = true;
var dqCurrentUploadMeta = null;
var dqForceCloseQueryModal = false;
var dqSubmittingBatch = false;

function escDqHtml(str) {
    return $('<div>').text(str == null ? '' : String(str)).html();
}

function formatDqBytes(bytes) {
    if (!bytes || bytes <= 0) return '0 KB';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
}

function hasDqUnsavedDraft() {
    if (!dqQueryEditorOpen) {
        return false;
    }
    return Boolean(
        dqIsUploading ||
        $.trim($('#dispatch_query_type').val() || '') !== '' ||
        $.trim($('#dq_opt1_box_no').val() || '') !== '' ||
        $.trim($('#dq_opt1_received_size').val() || '') !== '' ||
        $.trim($('#dq_opt1_required_size').val() || '') !== '' ||
        $.trim($('#dq_opt2_box_no_area').val() || '') !== '' ||
        $.trim($('#dq_opt2_reason').val() || '') !== '' ||
        $.trim($('#dq_opt2_required_size').val() || '') !== '' ||
        $.trim($('#dispatch_query_remarks').val() || '') !== '' ||
        $.trim($('#dispatch_query_uploaded_file').val() || '') !== ''
    );
}

function updateDispatchQueryUiState() {
    var hasType = $.trim($('#dispatch_query_type').val() || '') !== '';
    var hasFile = $.trim($('#dispatch_query_uploaded_file').val() || '') !== '';
    var canSaveEntry = (!dqIsUploading && hasType && hasFile);
    $('#dq_save_query_item_btn').prop('disabled', !canSaveEntry);

    var totalSaved = dqSavedQueries.length;
    $('#dq_saved_queries_count').text(totalSaved);
    $('#dispatch_query_submit_btn')
        .prop('disabled', dqSubmittingBatch || totalSaved === 0 || dqIsUploading)
        .html('<i class="fa fa-check-circle"></i> ' + (dqSubmittingBatch ? 'Submitting...' : ('Submit All Queries (' + totalSaved + ')')));
}

function renderDqSavedQueriesList() {
    var $list = $('#dq_saved_queries_list');
    var $empty = $('#dq_saved_queries_empty');
    $list.empty();

    if (!dqSavedQueries.length) {
        $list.hide();
        $empty.show();
        updateDispatchQueryUiState();
        return;
    }

    $empty.hide();
    $list.show();

    $.each(dqSavedQueries, function(idx, item) {
        var detailsHtml = '';
        if (item.query_type === 'Size Issue — Cut list Error') {
            detailsHtml = '<span class="label label-warning" style="margin-right:4px;">Box: ' + escDqHtml(item.box_no) + '</span>' +
                          '<span class="label label-default" style="margin-right:4px;">Rec: ' + escDqHtml(item.received_size) + '</span>' +
                          '<span class="label label-info">Req: ' + escDqHtml(item.required_size) + '</span>';
        } else if (item.query_type === 'Validation Error / Additional Requirement') {
            detailsHtml = '<span class="label label-warning" style="margin-right:4px;">Box/Area: ' + escDqHtml(item.box_no_or_area) + '</span>' +
                          '<span class="label label-default" style="margin-right:4px;">Reason: ' + escDqHtml(item.reason_of_requirement) + '</span>' +
                          '<span class="label label-info">Req: ' + escDqHtml(item.required_size) + '</span>';
        }

        var fileTag = '<span style="font-size:11px; color:#0f766e;"><i class="fa fa-paperclip"></i> ' + escDqHtml(item.orig_name || item.uploaded_file_name) + '</span>';
        if (item.file_url) {
            fileTag = '<a href="' + escDqHtml(item.file_url) + '" target="_blank" style="font-size:11px; font-weight:600;"><i class="fa fa-paperclip"></i> ' + escDqHtml(item.orig_name || item.uploaded_file_name) + '</a>';
        }

        var isEditingThis = (dqEditingQueryIndex === idx);
        var $card = $('<div>').css({
            background: isEditingThis ? '#eff6ff' : '#ffffff',
            border: '1px solid ' + (isEditingThis ? '#3b82f6' : '#e2e8f0'),
            borderRadius: '6px',
            padding: '9px 11px',
            marginBottom: '8px',
            display: 'flex',
            alignItems: 'flex-start',
            justifyContent: 'space-between',
            gap: '10px'
        });

        var $left = $('<div style="flex:1; min-width:0;">');
        $left.append('<div style="font-weight:700; font-size:12px; color:#0f172a; margin-bottom:3px;">#' + (idx + 1) + ' — ' + escDqHtml(item.query_type) + '</div>');
        if (detailsHtml) {
            $left.append('<div style="margin-bottom:4px;">' + detailsHtml + '</div>');
        }
        $left.append('<div style="font-size:12px; color:#475569; margin-bottom:3px; word-break:break-word;"><strong>Remark:</strong> ' + escDqHtml(item.remarks) + '</div>');
        $left.append('<div>' + fileTag + '</div>');

        var $actions = $('<div style="display:flex; gap:5px; flex-shrink:0;">');
        $actions.append(
            $('<button type="button" class="btn btn-xs btn-default btn-dq-edit-saved-query" title="Edit query"><i class="fa fa-pencil"></i> Edit</button>').data('idx', idx)
        );
        $actions.append(
            $('<button type="button" class="btn btn-xs btn-danger btn-dq-remove-saved-query" title="Remove query"><i class="fa fa-trash"></i></button>').data('idx', idx)
        );

        $card.append($left, $actions);
        $list.append($card);
    });

    updateDispatchQueryUiState();
}

function toggleDispatchQueryTypeFields() {
    var qType = $('#dispatch_query_type').val();
    $('#dq_query_form_alert').hide().empty();
    $('#dq_opt1_fields').hide().find('input').prop('disabled', true);
    $('#dq_opt2_fields').hide().find('input').prop('disabled', true);

    if (qType === 'Size Issue — Cut list Error') {
        $('#dq_opt1_fields').show().find('input').prop('disabled', false);
    } else if (qType === 'Validation Error / Additional Requirement') {
        $('#dq_opt2_fields').show().find('input').prop('disabled', false);
    }
    updateDispatchQueryUiState();
}

function resetDispatchQueryEditor() {
    if (dqUploadXhr && dqUploadXhr.readyState !== 4) {
        dqUploadXhr.abort();
    }
    dqUploadXhr = null;
    dqIsUploading = false;
    dqCurrentUploadMeta = null;
    dqEditingQueryIndex = -1;
    $('#dq_query_form_alert').hide().empty();
    $('#dq_submit_warning_bar').hide().empty();
    $('#dispatch_query_type').val('');
    $('#dq_opt1_box_no, #dq_opt1_received_size, #dq_opt1_required_size, #dq_opt2_box_no_area, #dq_opt2_reason, #dq_opt2_required_size, #dispatch_query_remarks').val('');
    $('#dispatch_query_file_input').val('');
    $('#dispatch_query_uploaded_file').val('');
    $('#dq_upload_progress_wrap').hide();
    $('#dq_upload_msg').empty();
    $('#dq_media_preview').empty();
    $('#dq_progress_bar')
        .removeClass('progress-bar-success progress-bar-danger')
        .addClass('progress-bar-primary progress-bar-striped active')
        .css('width', '0%').attr('aria-valuenow', 0).text('0%');
    $('#dq_query_editor_heading').html('<i class="fa fa-plus-circle text-danger"></i> Query Entry #' + (dqSavedQueries.length + 1));
    $('#dq_query_editor_mode_badge').hide();
    $('#dq_save_query_item_btn').html('<i class="fa fa-save"></i> Save Query');
    toggleDispatchQueryTypeFields();
}

function setDispatchQueryEditorVisible(visible) {
    dqQueryEditorOpen = Boolean(visible);
    if (visible) {
        $('#dq_query_editor_card').stop(true, true).show();
    } else {
        $('#dq_query_editor_card').stop(true, true).hide();
    }
    updateDispatchQueryUiState();
}

function resetDispatchQueryModal() {
    dqSavedQueries = [];
    dqSubmittingBatch = false;
    dqForceCloseQueryModal = false;
    $('#dq_close_confirm_bar').hide();
    $('#dq_queries_json_input').val('');
    resetDispatchQueryEditor();
    renderDqSavedQueriesList();
    setDispatchQueryEditorVisible(true);
}

$(document).on('click', '.add-query-btn', function() {
    var id = $(this).data('id');
    var itemLabel = $(this).data('filename') || 'Selected Item';
    resetDispatchQueryModal();
    $('#dispatch_query_id').val(id);
    $('#dq_query_item_label').text(itemLabel);
    $('#dispatchQueryModal').modal('show');
});

$('#dq_add_new_query_btn').on('click', function() {
    $('#dq_close_confirm_bar').hide();
    $('#dq_submit_warning_bar').hide().empty();
    if (dqQueryEditorOpen && hasDqUnsavedDraft()) {
        $('#dq_query_form_alert').text('Please click "Save Query" or "Discard Draft" on the current query entry before adding another query.').show();
        return;
    }
    resetDispatchQueryEditor();
    setDispatchQueryEditorVisible(true);
    $('#dispatch_query_type').trigger('focus');
});

$('#dq_cancel_entry_btn').on('click', function() {
    resetDispatchQueryEditor();
    if (dqSavedQueries.length > 0) {
        setDispatchQueryEditorVisible(false);
    } else {
        setDispatchQueryEditorVisible(true);
    }
    renderDqSavedQueriesList();
});

$(document).on('change', '#dispatch_query_type', function() {
    toggleDispatchQueryTypeFields();
});

$(document).on('change', '#dispatch_query_file_input', function() {
    var file = this.files && this.files[0];
    if (dqUploadXhr && dqUploadXhr.readyState !== 4) {
        dqUploadXhr.abort();
    }
    $('#dispatch_query_uploaded_file').val('');
    dqCurrentUploadMeta = null;
    $('#dq_query_form_alert').hide().empty();
    $('#dq_upload_msg').empty();
    $('#dq_media_preview').empty();

    if (!file) {
        dqIsUploading = false;
        $('#dq_upload_progress_wrap').hide();
        updateDispatchQueryUiState();
        return;
    }

    var allowedRegex = /\.(jpg|jpeg|png|gif|webp|pdf|mp4|mov|webm|avi|mkv|m4v|3gp)$/i;
    if (!allowedRegex.test(file.name)) {
        alert('Invalid file type ("' + file.name + '"). Allowed: Images, Videos (MP4, MOV, WEBM, AVI, MKV), or PDF.');
        $(this).val('');
        dqIsUploading = false;
        $('#dq_upload_progress_wrap').hide();
        updateDispatchQueryUiState();
        return;
    }

    var formData = new FormData();
    formData.append('file', file);

    dqIsUploading = true;
    updateDispatchQueryUiState();
    $('#dq_upload_progress_wrap').show();
    $('#dq_progress_label').html('<i class="fa fa-spinner fa-spin"></i> Uploading & processing file...');
    $('#dq_progress_stats').text('0%');
    $('#dq_progress_bar')
        .removeClass('progress-bar-success progress-bar-danger')
        .addClass('progress-bar-primary progress-bar-striped active')
        .css('width', '0%').attr('aria-valuenow', 0).text('0%');

    dqUploadXhr = $.ajax({
        url: '<?= base_url('admin/client/upload_dispatch_query_media') ?>',
        type: 'POST',
        data: formData,
        dataType: 'json',
        processData: false,
        contentType: false,
        xhr: function() {
            var xhr = $.ajaxSettings.xhr();
            if (xhr.upload) {
                xhr.upload.addEventListener('progress', function(evt) {
                    if (evt.lengthComputable) {
                        var pct = Math.min(99, Math.round((evt.loaded / evt.total) * 100));
                        $('#dq_progress_bar').css('width', pct + '%').attr('aria-valuenow', pct).text(pct + '%');
                        $('#dq_progress_stats').text(pct + '% (' + formatDqBytes(evt.loaded) + ' / ' + formatDqBytes(evt.total) + ')');
                        if (pct >= 99) {
                            $('#dq_progress_label').html('<i class="fa fa-spinner fa-spin"></i> Processing on server...');
                        }
                    }
                }, false);
            }
            return xhr;
        },
        success: function(resp) {
            dqIsUploading = false;
            if (resp && resp.status === 'success' && resp.file_name) {
                $('#dispatch_query_uploaded_file').val(resp.file_name);
                dqCurrentUploadMeta = {
                    file_name: resp.file_name,
                    orig_name: resp.orig_name || resp.file_name,
                    file_url: resp.file_url || '',
                    is_image: Boolean(resp.is_image),
                    is_video: Boolean(resp.is_video)
                };
                $('#dq_progress_bar')
                    .removeClass('progress-bar-primary progress-bar-danger active')
                    .addClass('progress-bar-success')
                    .css('width', '100%').attr('aria-valuenow', 100).text('100%');
                $('#dq_progress_label').html('<i class="fa fa-check-circle text-success"></i> Upload Complete');
                $('#dq_progress_stats').text('100% Confirmed');
                $('#dq_upload_msg').html('<span class="text-success" style="font-weight:600;"><i class="fa fa-check-circle"></i> ' + escDqHtml(resp.orig_name || resp.file_name) + ' uploaded successfully! Click Save Query to add it to your batch.</span>');

                var $prev = $('#dq_media_preview').empty();
                if (resp.is_video) {
                    $prev.append($('<video controls muted>').attr('src', resp.file_url).css({width:'100%', maxHeight:'180px', borderRadius:'4px', background:'#000', border:'1px solid #cbd5e1'}));
                } else if (resp.is_image) {
                    $prev.append($('<img>').attr('src', resp.file_url).css({maxHeight:'110px', borderRadius:'4px', border:'1px solid #cbd5e1'}));
                } else {
                    $prev.append($('<a target="_blank" class="btn btn-xs btn-primary">').attr('href', resp.file_url).html('<i class="fa fa-file-pdf-o"></i> View Uploaded PDF'));
                }
            } else {
                $('#dq_progress_bar').removeClass('progress-bar-primary progress-bar-success active').addClass('progress-bar-danger');
                $('#dq_progress_label').html('<i class="fa fa-times-circle text-danger"></i> Upload Failed');
                $('#dq_upload_msg').html('<span class="text-danger">' + escDqHtml(resp && resp.message ? resp.message : 'Upload failed.') + '</span>');
            }
            updateDispatchQueryUiState();
        },
        error: function(xhr, textStatus) {
            dqIsUploading = false;
            if (textStatus === 'abort') return;
            var msg = 'Upload failed. Please try again.';
            if (xhr && xhr.responseJSON && xhr.responseJSON.message) {
                msg = xhr.responseJSON.message;
            }
            $('#dq_progress_bar').removeClass('progress-bar-primary progress-bar-success active').addClass('progress-bar-danger');
            $('#dq_progress_label').html('<i class="fa fa-times-circle text-danger"></i> Upload Error');
            $('#dq_upload_msg').html('<span class="text-danger">' + escDqHtml(msg) + '</span>');
            updateDispatchQueryUiState();
        }
    });
});

$('#dq_save_query_item_btn').on('click', function() {
    $('#dq_query_form_alert').hide().empty();
    $('#dq_submit_warning_bar').hide().empty();

    var qType = $.trim($('#dispatch_query_type').val() || '');
    var boxNo = $.trim($('#dq_opt1_box_no').val() || '');
    var recSize = $.trim($('#dq_opt1_received_size').val() || '');
    var reqSize1 = $.trim($('#dq_opt1_required_size').val() || '');
    var boxArea = $.trim($('#dq_opt2_box_no_area').val() || '');
    var reasonReq = $.trim($('#dq_opt2_reason').val() || '');
    var reqSize2 = $.trim($('#dq_opt2_required_size').val() || '');
    var remarks = $.trim($('#dispatch_query_remarks').val() || '');
    var uploadedFile = $.trim($('#dispatch_query_uploaded_file').val() || '');

    if (!qType) {
        $('#dq_query_form_alert').text('Please select a Query Type.').show();
        $('#dispatch_query_type').trigger('focus');
        return;
    }
    if (qType === 'Size Issue — Cut list Error' && (!boxNo || !recSize || !reqSize1)) {
        $('#dq_query_form_alert').text('Please enter Box No, Received Size, and Required Size.').show();
        (!boxNo ? $('#dq_opt1_box_no') : (!recSize ? $('#dq_opt1_received_size') : $('#dq_opt1_required_size'))).trigger('focus');
        return;
    }
    if (qType === 'Validation Error / Additional Requirement' && (!boxArea || !reasonReq || !reqSize2)) {
        $('#dq_query_form_alert').text('Please enter Box No or Area, Reason of Requirement, and Required Size.').show();
        (!boxArea ? $('#dq_opt2_box_no_area') : (!reasonReq ? $('#dq_opt2_reason') : $('#dq_opt2_required_size'))).trigger('focus');
        return;
    }
    if (!remarks) {
        $('#dq_query_form_alert').text('Please enter Remarks for this query.').show();
        $('#dispatch_query_remarks').trigger('focus');
        return;
    }
    if (dqIsUploading || !uploadedFile) {
        $('#dq_query_form_alert').text('Please upload a file and wait for upload confirmation before saving this query.').show();
        return;
    }

    var entryObj = {
        query_type: qType,
        box_no: qType === 'Size Issue — Cut list Error' ? boxNo : '',
        received_size: qType === 'Size Issue — Cut list Error' ? recSize : '',
        required_size: qType === 'Size Issue — Cut list Error' ? reqSize1 : (qType === 'Validation Error / Additional Requirement' ? reqSize2 : ''),
        box_no_or_area: qType === 'Validation Error / Additional Requirement' ? boxArea : '',
        reason_of_requirement: qType === 'Validation Error / Additional Requirement' ? reasonReq : '',
        remarks: remarks,
        uploaded_file_name: uploadedFile,
        orig_name: (dqCurrentUploadMeta && dqCurrentUploadMeta.orig_name) ? dqCurrentUploadMeta.orig_name : uploadedFile,
        file_url: (dqCurrentUploadMeta && dqCurrentUploadMeta.file_url) ? dqCurrentUploadMeta.file_url : '',
        is_image: Boolean(dqCurrentUploadMeta && dqCurrentUploadMeta.is_image),
        is_video: Boolean(dqCurrentUploadMeta && dqCurrentUploadMeta.is_video)
    };

    if (dqEditingQueryIndex >= 0 && dqEditingQueryIndex < dqSavedQueries.length) {
        dqSavedQueries[dqEditingQueryIndex] = entryObj;
    } else {
        dqSavedQueries.push(entryObj);
    }

    resetDispatchQueryEditor();
    setDispatchQueryEditorVisible(false);
    renderDqSavedQueriesList();
});

$(document).on('click', '.btn-dq-edit-saved-query', function() {
    var idx = parseInt($(this).data('idx'), 10);
    if (isNaN(idx) || idx < 0 || idx >= dqSavedQueries.length) return;
    var item = dqSavedQueries[idx];
    resetDispatchQueryEditor();
    dqEditingQueryIndex = idx;
    setDispatchQueryEditorVisible(true);

    $('#dq_query_editor_heading').html('<i class="fa fa-pencil text-primary"></i> Edit Saved Query #' + (idx + 1));
    $('#dq_query_editor_mode_badge').show();
    $('#dq_save_query_item_btn').html('<i class="fa fa-save"></i> Update Saved Query');

    $('#dispatch_query_type').val(item.query_type).trigger('change');
    if (item.query_type === 'Size Issue — Cut list Error') {
        $('#dq_opt1_box_no').val(item.box_no || '');
        $('#dq_opt1_received_size').val(item.received_size || '');
        $('#dq_opt1_required_size').val(item.required_size || '');
    } else if (item.query_type === 'Validation Error / Additional Requirement') {
        $('#dq_opt2_box_no_area').val(item.box_no_or_area || '');
        $('#dq_opt2_reason').val(item.reason_of_requirement || '');
        $('#dq_opt2_required_size').val(item.required_size || '');
    }
    $('#dispatch_query_remarks').val(item.remarks || '');
    $('#dispatch_query_uploaded_file').val(item.uploaded_file_name || '');
    dqCurrentUploadMeta = {
        file_name: item.uploaded_file_name,
        orig_name: item.orig_name || item.uploaded_file_name,
        file_url: item.file_url || '',
        is_image: Boolean(item.is_image),
        is_video: Boolean(item.is_video)
    };

    if (item.uploaded_file_name) {
        $('#dq_upload_progress_wrap').show();
        $('#dq_progress_bar')
            .removeClass('progress-bar-primary progress-bar-danger active')
            .addClass('progress-bar-success')
            .css('width', '100%').attr('aria-valuenow', 100).text('100%');
        $('#dq_progress_label').html('<i class="fa fa-check-circle text-success"></i> Existing File Attached');
        $('#dq_progress_stats').text('100% Confirmed');
        $('#dq_upload_msg').html('<span class="text-success" style="font-weight:600;"><i class="fa fa-check-circle"></i> ' + escDqHtml(item.orig_name || item.uploaded_file_name) + ' attached (select a new file above to replace).</span>');
        var $prev = $('#dq_media_preview').empty();
        if (item.file_url) {
            if (item.is_video) {
                $prev.append($('<video controls muted>').attr('src', item.file_url).css({width:'100%', maxHeight:'180px', borderRadius:'4px', background:'#000', border:'1px solid #cbd5e1'}));
            } else if (item.is_image) {
                $prev.append($('<img>').attr('src', item.file_url).css({maxHeight:'110px', borderRadius:'4px', border:'1px solid #cbd5e1'}));
            } else {
                $prev.append($('<a target="_blank" class="btn btn-xs btn-primary">').attr('href', item.file_url).html('<i class="fa fa-file-pdf-o"></i> View Uploaded PDF'));
            }
        }
    }
    renderDqSavedQueriesList();
    $('#dispatch_query_type').trigger('focus');
});

$(document).on('click', '.btn-dq-remove-saved-query', function() {
    var idx = parseInt($(this).data('idx'), 10);
    if (isNaN(idx) || idx < 0 || idx >= dqSavedQueries.length) return;
    dqSavedQueries.splice(idx, 1);
    if (dqEditingQueryIndex === idx) {
        resetDispatchQueryEditor();
        if (dqSavedQueries.length > 0) {
            setDispatchQueryEditorVisible(false);
        }
    } else if (dqEditingQueryIndex > idx) {
        dqEditingQueryIndex -= 1;
    }
    if (dqSavedQueries.length === 0 && !dqQueryEditorOpen) {
        resetDispatchQueryEditor();
        setDispatchQueryEditorVisible(true);
    }
    renderDqSavedQueriesList();
});

$('#dq_confirm_keep_btn').on('click', function() {
    dqForceCloseQueryModal = false;
    $('#dq_close_confirm_bar').hide();
});

$('#dq_confirm_discard_btn').on('click', function() {
    dqForceCloseQueryModal = true;
    $('#dq_close_confirm_bar').hide();
    $('#dispatchQueryModal').modal('hide');
});

$('#dispatchQueryForm').on('submit', function(e) {
    $('#dq_submit_warning_bar').hide().empty();
    if (dqIsUploading) {
        e.preventDefault();
        $('#dq_submit_warning_bar').text('A file upload is still in progress. Please wait for it to finish.').show();
        return false;
    }
    if (dqQueryEditorOpen && hasDqUnsavedDraft()) {
        e.preventDefault();
        $('#dq_submit_warning_bar').text('You have an unsaved query draft open below. Please click "Save Query" to include it, or "Discard Draft" before submitting.').show();
        return false;
    }
    if (!dqSavedQueries.length) {
        e.preventDefault();
        $('#dq_submit_warning_bar').text('Please save at least one query using the "Save Query" button before submitting.').show();
        return false;
    }

    var payload = $.map(dqSavedQueries, function(q) {
        return {
            query_type: q.query_type,
            box_no: q.box_no || '',
            box_no_or_area: q.box_no_or_area || '',
            received_size: q.received_size || '',
            required_size: q.required_size || '',
            reason_of_requirement: q.reason_of_requirement || '',
            remarks: q.remarks,
            uploaded_file_name: q.uploaded_file_name
        };
    });
    $('#dq_queries_json_input').val(JSON.stringify(payload));
    dqForceCloseQueryModal = true;
    dqSubmittingBatch = true;
    updateDispatchQueryUiState();
    return true;
});

$('#dispatchQueryModal').on('hide.bs.modal', function(e) {
    if (dqForceCloseQueryModal || dqSubmittingBatch) {
        return true;
    }
    if (dqSavedQueries.length > 0 || hasDqUnsavedDraft()) {
        e.preventDefault();
        var parts = [];
        if (dqSavedQueries.length > 0) {
            parts.push(dqSavedQueries.length + ' saved quer' + (dqSavedQueries.length === 1 ? 'y' : 'ies') + ' not submitted yet');
        }
        if (hasDqUnsavedDraft()) {
            parts.push('an unsaved query draft in the editor');
        }
        $('#dq_close_confirm_desc').text('You currently have ' + parts.join(' and ') + '. Closing this popup will discard all unsaved and unsubmitted data.');
        $('#dq_close_confirm_bar').show();
        $('#dq_confirm_keep_btn').trigger('focus');
        return false;
    }
    return true;
});

$('#dispatchQueryModal').on('hidden.bs.modal', function() {
    resetDispatchQueryModal();
});

</script>

<?php } ?>


<style>
  .blink-green {
    color: #28a745;
    font-weight: 700;
    animation: blinkGlow 1s infinite;
}

@keyframes blinkGlow {
    0%,100%{
        opacity:1;
        text-shadow:0 0 0px #28a745,0 0 5px #28a745;
    }
    50%{
        opacity:.3;
        text-shadow:none;
    }
}
</style>