<?php
$user_id   = $this->session->userdata('user_id');
$user_type = $this->session->userdata('user_type');
$client_id = (int) $client_details->client_id;

$can_upload_bom3        = ($user_type == 1 || check_permission('dispatch_bom3'));
$can_accept_verify      = ($user_type == 1 || check_permission('dispatch_bom3_accept_verify'));
$can_field_dispatch     = ($user_type == 1 || check_permission('dispatch_bom3_field_dispatch'));
$can_report_pendency    = ($user_type == 1 || check_permission('bom3_report_pendency'));
$can_display_pendency   = ($user_type == 1 || check_permission('bom3_display_pendency_list'));
$can_bom3_query_add     = ($user_type == 1 || check_permission('bom3_dispatch_query_add'));
$can_bom3_query_resolve = ($user_type == 1 || check_permission('bom3_dispatch_query_resolve'));

$bom3_payment         = get_client_dispatch_payment_summary($client_id, $client_details);
$bom3_total_amount    = $bom3_payment['total_amount'];
$bom3_total_paid      = $bom3_payment['total_paid'];
$bom3_balance         = $bom3_payment['balance'];
$is_bom3_full_paid    = $bom3_payment['is_full_payment_received'];

// Fetch BOM 3 records and pendency items safely (even before first POST)
$bom3_records = [];
$pendency_rows = [];
$pendency_count_by_dispatch = [];

$client_bom3_files = [];
if ($this->db->table_exists('tbl_client_bom')) {
    $client_bom3_files = $this->db
        ->select('id, parent_bom_id, file_name, category, status, created_date')
        ->from('tbl_client_bom')
        ->where('client_id', $client_id)
        ->where('type', 'BOM 3')
        ->where('(status IS NULL OR status NOT IN (\'Reject\', \'Rejected\'))', null, false)
        ->order_by('id', 'DESC')
        ->get()
        ->result();
}

$has_bom_id_col = ($this->db->table_exists('tbl_bom3_dispatch') && $this->db->field_exists('bom_id', 'tbl_bom3_dispatch'));
$bom_col_select = $has_bom_id_col ? 'bm.file_name AS bom_file_name,' : "'' AS bom_file_name,";

if ($this->db->table_exists('tbl_bom3_dispatch')) {
    $this->db
        ->select('b.*,
            ' . $bom_col_select . '
            u1.fullname AS uploaded_by_name,
            u2.fullname AS factory_verified_by_name,
            u3.fullname AS field_dispatched_by_name,
            u4.fullname AS received_by_name', false)
        ->from('tbl_bom3_dispatch b')
        ->join('tbl_account_details u1', 'u1.user_id = b.uploaded_by', 'left')
        ->join('tbl_account_details u2', 'u2.user_id = b.factory_verified_by', 'left')
        ->join('tbl_account_details u3', 'u3.user_id = b.field_dispatched_by', 'left')
        ->join('tbl_account_details u4', 'u4.user_id = b.received_by', 'left');
    if ($has_bom_id_col) {
        $this->db->join('tbl_client_bom bm', 'bm.id = b.bom_id', 'left');
    }
    $bom3_records = $this->db
        ->where('b.client_id', $client_id)
        ->order_by('b.id', 'DESC')
        ->get()
        ->result();
}

if ($this->db->table_exists('tbl_bom3_pendency_items')) {
    $this->db
        ->select('p.*,
            b.file_name AS dispatch_file_name,
            b.pdf_file AS dispatch_pdf_file,
            b.file_url AS dispatch_file_url,
            b.no_of_box AS dispatch_no_of_box,
            ' . $bom_col_select . '
            ur.fullname AS reported_by_name,
            us.fullname AS resolved_by_name', false)
        ->from('tbl_bom3_pendency_items p')
        ->join('tbl_bom3_dispatch b', 'b.id = p.bom3_dispatch_id', 'left')
        ->join('tbl_account_details ur', 'ur.user_id = p.reported_by', 'left')
        ->join('tbl_account_details us', 'us.user_id = p.resolved_by', 'left');
    if ($has_bom_id_col) {
        $this->db->join('tbl_client_bom bm', 'bm.id = b.bom_id', 'left');
    }
    $pendency_rows = $this->db
        ->where('p.client_id', $client_id)
        ->order_by('p.id', 'DESC')
        ->get()
        ->result();

    foreach ($pendency_rows as $pr) {
        if (!isset($pendency_count_by_dispatch[$pr->bom3_dispatch_id])) {
            $pendency_count_by_dispatch[$pr->bom3_dispatch_id] = ['pending' => 0, 'total' => 0];
        }
        $pendency_count_by_dispatch[$pr->bom3_dispatch_id]['total']++;
        if ($pr->status === 'Pending') {
            $pendency_count_by_dispatch[$pr->bom3_dispatch_id]['pending']++;
        }
    }
}

$bom3_queries_map         = [];
$bom3_all_queries         = [];
$bom3_records_by_id       = [];
$bom3_comments_map        = [];
$bom3_redispatches_by_qid = [];
$pending_bom3_redispatches = [];
if (!empty($bom3_records)) {
    foreach ($bom3_records as $b_rec) {
        $bom3_records_by_id[(int)$b_rec->id] = $b_rec;
        if (!empty($b_rec->parent_query_id)) {
            $pq_key = (int)$b_rec->parent_query_id;
            if (!isset($bom3_redispatches_by_qid[$pq_key])) {
                $bom3_redispatches_by_qid[$pq_key] = $b_rec;
            }
        }
    }
}
if ($this->db->table_exists('tbl_bom3_dispatch_item_query')) {
    $bom3_all_queries = $this->db
        ->select('q.*, uq.fullname AS uploaded_by_name, us.fullname AS resolved_by_name')
        ->from('tbl_bom3_dispatch_item_query q')
        ->join('tbl_account_details uq', 'uq.user_id = q.uploaded_by', 'left')
        ->join('tbl_account_details us', 'us.user_id = q.resolved_by', 'left')
        ->where('q.client_id', $client_id)
        ->order_by('q.id', 'DESC')
        ->get()
        ->result();
    foreach ($bom3_all_queries as $bq) {
        if (empty($bq->query_code)) {
            $bq->query_code = 'BOM3-QRY-' . str_pad((string)(int)$bq->id, 5, '0', STR_PAD_LEFT);
        }
        $bom3_queries_map[(int)$bq->bom3_dispatch_id][] = $bq;

        $bq_status = !empty($bq->status) ? $bq->status : 'Pending';
        if (in_array($bq_status, ['Re-Dispatch Required', 'Re-Dispatch Received'], true)) {
            $active_rd = isset($bom3_redispatches_by_qid[(int)$bq->id]) ? $bom3_redispatches_by_qid[(int)$bq->id] : null;
            $has_open_rd = (!empty($active_rd) && !in_array($active_rd->status ?? '', ['Rejected', 'Reject', 'Received'], true));
            if (!$has_open_rd) {
                $orig_rec = isset($bom3_records_by_id[(int)$bq->bom3_dispatch_id]) ? $bom3_records_by_id[(int)$bq->bom3_dispatch_id] : null;
                $pending_bom3_redispatches[] = (object)[
                    'query'            => $bq,
                    'query_code'       => $bq->query_code,
                    'orig_dispatch_id' => (int)$bq->bom3_dispatch_id,
                    'orig_bom_id'      => !empty($orig_rec->bom_id) ? (int)$orig_rec->bom_id : 0,
                    'orig_file_name'   => !empty($orig_rec->file_name) ? $orig_rec->file_name : ('BOM 3 #' . (int)$bq->bom3_dispatch_id),
                ];
            }
        }
    }
}
if ($this->db->table_exists('tbl_bom3_dispatch_query_comments')) {
    $cmt_rows = $this->db
        ->select('cm.*, ac.fullname AS created_by_name')
        ->from('tbl_bom3_dispatch_query_comments cm')
        ->join('tbl_account_details ac', 'ac.user_id = cm.created_by', 'left')
        ->where('cm.client_id', $client_id)
        ->order_by('cm.id', 'ASC')
        ->get()
        ->result();
    foreach ($cmt_rows as $cr) {
        $bom3_comments_map[(int)$cr->query_id][] = $cr;
    }
}

if (!function_exists('bom3_status_badge')) {
    function bom3_status_badge($status)
    {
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
        return '<span class="label ' . $cls . '" style="font-size:11px; padding:4px 8px; display:inline-block;">' . html_escape($status) . '</span>';
    }
}

if (!function_exists('bom3_render_photos')) {
    function bom3_render_photos($json_str)
    {
        $photos = !empty($json_str) ? json_decode($json_str, true) : [];
        if (empty($photos) || !is_array($photos)) {
            return '<span class="text-muted">-</span>';
        }
        $html = '<div style="display:flex; flex-wrap:wrap; gap:5px; align-items:center;">';
        foreach ($photos as $photo) {
            if (empty($photo['path'])) {
                continue;
            }
            $url = base_url($photo['path']);
            $ext = strtolower(pathinfo((string) $photo['path'], PATHINFO_EXTENSION));
            $is_video = !empty($photo['is_video']) || in_array($ext, ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'], true);
            $fname = !empty($photo['fileName']) ? $photo['fileName'] : ($is_video ? 'Video' : 'Photo');
            if ($is_video) {
                $html .= '<a href="javascript:void(0)" class="btn btn-xs btn-warning bom3-preview-trigger" '
                    . 'data-path="' . html_escape($url) . '" data-type="video" '
                    . 'style="background:#7c3aed; border-color:#6d28d9; color:#fff;" '
                    . 'title="' . html_escape($fname) . '">'
                    . '<i class="fa fa-video-camera"></i> View Video</a>';
            } else {
                $html .= '<img src="' . html_escape($url) . '" width="46" height="46" class="bom3-preview-trigger" '
                    . 'data-path="' . html_escape($url) . '" data-type="image" '
                    . 'style="object-fit:cover; border-radius:4px; border:1px solid #cbd5e1; cursor:pointer;" '
                    . 'title="' . html_escape($fname) . '">';
            }
        }
        $html .= '</div>';
        return $html;
    }
}

if (!function_exists('bom3_render_query_media_list')) {
    function bom3_render_query_media_list($json_str)
    {
        $items = !empty($json_str) ? json_decode($json_str, true) : [];
        if (empty($items) || !is_array($items)) {
            return '';
        }
        $html = '<div style="display:flex; flex-wrap:wrap; gap:5px; align-items:center; margin-top:4px;">';
        foreach ($items as $item) {
            if (empty($item['path'])) {
                continue;
            }
            $url = base_url($item['path']);
            $ext = strtolower(pathinfo((string)$item['path'], PATHINFO_EXTENSION));
            $is_video = !empty($item['is_video']) || in_array($ext, ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'], true);
            $is_pdf   = ($ext === 'pdf');
            $fname    = !empty($item['fileName']) ? $item['fileName'] : 'Attachment';
            if ($is_video) {
                $html .= '<a href="javascript:void(0)" class="btn btn-xs btn-warning bom3-preview-trigger" '
                    . 'data-path="' . html_escape($url) . '" data-type="video" '
                    . 'style="background:#7c3aed; border-color:#6d28d9; color:#fff;" title="' . html_escape($fname) . '">'
                    . '<i class="fa fa-video-camera"></i> View Video</a>';
            } elseif ($is_pdf) {
                $html .= '<a href="javascript:void(0)" class="btn btn-xs btn-danger bom3-preview-trigger" '
                    . 'data-path="' . html_escape($url) . '" data-type="pdf" title="' . html_escape($fname) . '">'
                    . '<i class="fa fa-file-pdf-o"></i> View PDF</a>';
            } else {
                $html .= '<img src="' . html_escape($url) . '" width="44" height="44" class="bom3-preview-trigger" '
                    . 'data-path="' . html_escape($url) . '" data-type="image" '
                    . 'style="object-fit:cover; border-radius:4px; border:1px solid #86efac; cursor:pointer;" title="' . html_escape($fname) . '">';
            }
        }
        $html .= '</div>';
        return $html;
    }
}

if (!function_exists('bom3_render_query_comments_html')) {
    function bom3_render_query_comments_html($comments)
    {
        if (empty($comments) || !is_array($comments)) {
            return '';
        }
        $html = '<div style="margin-top:8px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:4px; padding:7px 9px;">';
        $html .= '<div style="font-size:11px; font-weight:700; color:#334155; text-transform:uppercase; margin-bottom:5px;"><i class="fa fa-comments-o text-primary"></i> Comments &amp; Activity (' . count($comments) . ')</div>';
        foreach ($comments as $cm) {
            $act = !empty($cm->action_type) ? $cm->action_type : 'Comment';
            $badge_style = 'background:#475569; color:#fff;';
            if ($act === 'Resolved') {
                $badge_style = 'background:#16a34a; color:#fff;';
            } elseif ($act === 'Re-Dispatch Required') {
                $badge_style = 'background:#7c3aed; color:#fff;';
            } elseif ($act === 'Re-Dispatch Created') {
                $badge_style = 'background:#0284c7; color:#fff;';
            } elseif ($act === 'Factory Dispatched') {
                $badge_style = 'background:#2563eb; color:#fff;';
            } elseif ($act === 'Field Dispatched') {
                $badge_style = 'background:#0d9488; color:#fff;';
            } elseif ($act === 'Re-Dispatch Received') {
                $badge_style = 'background:#059669; color:#fff;';
            } elseif ($act === 'Rejected') {
                $badge_style = 'background:#dc2626; color:#fff;';
            }
            $by_name = !empty($cm->created_by_name) ? $cm->created_by_name : 'System';
            $at_str  = !empty($cm->created_at) ? date('d-m-Y h:i A', strtotime($cm->created_at)) : '';
            $html .= '<div style="border-top:1px dashed #cbd5e1; padding:5px 0; font-size:11.5px; color:#1e293b;">';
            $html .= '<div style="display:flex; align-items:center; justify-content:space-between; flex-wrap:wrap; gap:5px; margin-bottom:2px;">';
            $html .= '<span><strong>' . html_escape($by_name) . '</strong> <span class="label" style="' . $badge_style . ' font-size:9.5px; margin-left:4px;">' . html_escape($act) . '</span></span>';
            $html .= '<small class="text-muted">' . html_escape($at_str) . '</small>';
            $html .= '</div>';
            $html .= '<div>' . nl2br(html_escape($cm->comment_text)) . '</div>';
            if (!empty($cm->media)) {
                $html .= bom3_render_query_media_list($cm->media);
            }
            $html .= '</div>';
        }
        $html .= '</div>';
        return $html;
    }
}

if (!function_exists('bom3_render_queries_html')) {
    function bom3_render_queries_html($queries, $comments_map = [], $can_comment = false)
    {
        if (empty($queries)) {
            return '<span class="text-muted">-</span>';
        }
        $html = '';
        foreach ($queries as $q) {
            $q_status    = !empty($q->status) ? $q->status : 'Pending';
            $is_resolved = ($q_status === 'Resolved');
            $is_rd_req   = ($q_status === 'Re-Dispatch Required');
            $is_rd_rec   = ($q_status === 'Re-Dispatch Received');
            $qcode       = !empty($q->query_code) ? $q->query_code : ('BOM3-QRY-' . str_pad((string)(int)$q->id, 5, '0', STR_PAD_LEFT));
            $box_bg      = $is_resolved ? '#f0fdf4' : ($is_rd_req ? '#faf5ff' : ($is_rd_rec ? '#eff6ff' : '#f8fafc'));
            $border_left = $is_resolved ? '#16a34a' : ($is_rd_req ? '#7c3aed' : ($is_rd_rec ? '#2563eb' : '#dc2626'));
            $html .= '<div style="border-left:3px solid ' . $border_left . '; padding:8px 10px; margin-bottom:8px; background:' . $box_bg . '; border-radius:4px;">';
            $html .= '<div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:6px; margin-bottom:4px;">';
            $html .= '<div style="display:flex; align-items:center; flex-wrap:wrap; gap:5px;">';
            $html .= '<span class="label" style="background:#0f172a; color:#fff; font-size:11px;">' . html_escape($qcode) . '</span>';
            if (!empty($q->query_type)) {
                $html .= '<span class="label label-danger" style="font-size:11px;">' . html_escape($q->query_type) . '</span>';
            }
            $html .= '</div>';
            if ($is_resolved) {
                $html .= '<span class="label label-success" style="font-size:10.5px;"><i class="fa fa-check-circle"></i> Final Resolved</span>';
            } elseif ($is_rd_rec) {
                $html .= '<span class="label label-primary" style="font-size:10.5px;">Re-Dispatch Received</span>';
            } elseif ($is_rd_req) {
                $html .= '<span class="label" style="background:#7c3aed; color:#fff; font-size:10.5px;">Re-Dispatch Required</span>';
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
            $html .= '<strong>Query / Remarks:</strong> ' . nl2br(html_escape($q->remarks)) . '<br>';
            $html .= '<small><strong>By:</strong> ' . html_escape(!empty($q->uploaded_by_name) ? $q->uploaded_by_name : 'N/A') . ' | <strong>Date:</strong> ' . (!empty($q->created_date) ? date('d-m-Y h:i A', strtotime($q->created_date)) : '-') . '</small>';
            if (!empty($q->file_name)) {
                $filePath = base_url('uploads/' . $q->file_name);
                $ext = strtolower(pathinfo($q->file_name, PATHINFO_EXTENSION));
                $is_image = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
                $is_video = in_array($ext, ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'], true);
                $html .= '<div style="margin-top:5px;">';
                if ($is_image) {
                    $html .= '<img src="' . html_escape($filePath) . '" width="56" class="bom3-preview-trigger" data-path="' . html_escape($filePath) . '" data-type="image" style="cursor:pointer; border-radius:4px; border:1px solid #cbd5e1;">';
                } elseif ($is_video) {
                    $html .= '<button type="button" class="btn btn-xs btn-warning bom3-preview-trigger" data-path="' . html_escape($filePath) . '" data-type="video" style="background:#7c3aed; border-color:#6d28d9; color:#fff;"><i class="fa fa-video-camera"></i> View Video</button>';
                } else {
                    $html .= '<a href="javascript:void(0)" class="btn btn-xs btn-danger bom3-preview-trigger" data-path="' . html_escape($filePath) . '" data-type="pdf"><i class="fa fa-file-pdf-o"></i> View File</a>';
                }
                $html .= '</div>';
            }
            $q_comments = isset($comments_map[(int)$q->id]) ? $comments_map[(int)$q->id] : [];
            if (!empty($q_comments)) {
                $html .= bom3_render_query_comments_html($q_comments);
            }
            if ($can_comment && !$is_resolved) {
                $html .= '<div style="margin-top:6px;">'
                    . '<button type="button" class="btn btn-xs btn-default btn-bom3-add-comment" '
                    . 'data-query-id="' . (int)$q->id . '" '
                    . 'data-client-id="' . (int)$q->client_id . '" '
                    . 'data-qcode="' . html_escape($qcode) . '" '
                    . 'data-filename="' . html_escape(!empty($q->query_type) ? $q->query_type : 'BOM 3 Query') . '">'
                    . '<i class="fa fa-comment-o"></i> Add Comment'
                    . '</button></div>';
            }
            if ($is_resolved) {
                $html .= '<div style="margin-top:6px; padding-top:6px; border-top:1px dashed #86efac; font-size:12px; color:#14532d;">';
                if (!empty($q->resolve_remarks)) {
                    $html .= '<div><strong>Final Resolution Comment:</strong> ' . nl2br(html_escape($q->resolve_remarks)) . '</div>';
                }
                $r_by = !empty($q->resolved_by_name) ? $q->resolved_by_name : 'N/A';
                $r_at = !empty($q->resolved_at) ? date('d-m-Y h:i A', strtotime($q->resolved_at)) : '-';
                $html .= '<small><strong>Resolved By:</strong> ' . html_escape($r_by) . ' | <strong>Date:</strong> ' . $r_at . '</small>';
                if (!empty($q->resolve_media)) {
                    $html .= bom3_render_query_media_list($q->resolve_media);
                }
                $html .= '</div>';
            }
            $html .= '</div>';
        }
        return $html;
    }
}

if (!function_exists('bom3_render_reject_media')) {
    function bom3_render_reject_media($json_str)
    {
        $items = !empty($json_str) ? json_decode($json_str, true) : [];
        if (empty($items) || !is_array($items)) {
            return '';
        }
        $html = '<div style="display:flex; flex-wrap:wrap; gap:5px; align-items:center; margin-top:5px;">';
        foreach ($items as $item) {
            if (empty($item['path'])) {
                continue;
            }
            $url = base_url($item['path']);
            $ext = strtolower(pathinfo((string) $item['path'], PATHINFO_EXTENSION));
            $is_video = !empty($item['is_video']) || in_array($ext, ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'], true);
            $fname = !empty($item['fileName']) ? $item['fileName'] : 'Rejection Proof';
            if ($is_video) {
                $html .= '<a href="javascript:void(0)" class="btn btn-xs btn-warning bom3-preview-trigger" '
                    . 'data-path="' . html_escape($url) . '" data-type="video" '
                    . 'style="background:#7c3aed; border-color:#6d28d9; color:#fff;" '
                    . 'title="' . html_escape($fname) . '">'
                    . '<i class="fa fa-video-camera"></i> View Video</a>';
            } else {
                $html .= '<img src="' . html_escape($url) . '" width="40" height="40" class="bom3-preview-trigger" '
                    . 'data-path="' . html_escape($url) . '" data-type="image" '
                    . 'style="object-fit:cover; border-radius:4px; border:1px solid #fca5a5; cursor:pointer;" '
                    . 'title="' . html_escape($fname) . '">';
            }
        }
        $html .= '</div>';
        return $html;
    }
}

if (!function_exists('bom3_render_file_links')) {
    function bom3_render_file_links($row)
    {
        $parts = [];
        if (!empty($row->pdf_file)) {
            $file_url = base_url($row->pdf_file);
            $ext = strtolower(pathinfo((string) $row->pdf_file, PATHINFO_EXTENSION));
            $is_image = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);

            if ($is_image) {
                $parts[] = '<div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap;">'
                    . '<img src="' . html_escape($file_url) . '" width="44" height="44" class="bom3-preview-trigger" '
                    . 'data-path="' . html_escape($file_url) . '" data-type="image" '
                    . 'style="object-fit:cover; border-radius:4px; border:1px solid #cbd5e1; cursor:pointer;" title="Preview Image">'
                    . '<a href="javascript:void(0)" class="btn btn-xs btn-info bom3-preview-trigger" '
                    . 'data-path="' . html_escape($file_url) . '" data-type="image" title="Preview Image">'
                    . '<i class="fa fa-image"></i> View Image</a> '
                    . '<a href="' . html_escape($file_url) . '" target="_blank" class="btn btn-xs btn-default" title="Open / Download Image">'
                    . '<i class="fa fa-external-link"></i></a>'
                    . '</div>';
            } else {
                $parts[] = '<a href="javascript:void(0)" class="btn btn-xs btn-danger bom3-preview-trigger" '
                    . 'data-path="' . html_escape($file_url) . '" data-type="pdf" title="Preview PDF">'
                    . '<i class="fa fa-file-pdf-o"></i> View PDF</a> '
                    . '<a href="' . html_escape($file_url) . '" target="_blank" class="btn btn-xs btn-default" title="Open / Download PDF">'
                    . '<i class="fa fa-external-link"></i></a>';
            }
        }
        if (!empty($row->file_url)) {
            $parts[] = '<a href="' . html_escape($row->file_url) . '" target="_blank" rel="noopener noreferrer" '
                . 'class="btn btn-xs btn-info" title="Open File URL">'
                . '<i class="fa fa-link"></i> File URL</a>';
        }
        return !empty($parts) ? implode(' ', $parts) : '<span class="text-muted">-</span>';
    }
}

$factory_ready_records = array_filter($bom3_records, function ($r) {
    return in_array($r->status, ['Factory Dispatched', 'Field Dispatched', 'Received', 'Short Material Request', 'Pendency Reported'], true);
});
$field_ready_records = array_filter($bom3_records, function ($r) {
    return in_array($r->status, ['Field Dispatched', 'Received', 'Short Material Request', 'Pendency Reported'], true);
});

if (!function_exists('bom3_has_open_pendency')) {
    function bom3_has_open_pendency($row, $pendency_count_by_dispatch)
    {
        $pending_cnt = isset($pendency_count_by_dispatch[$row->id]['pending']) ? (int) $pendency_count_by_dispatch[$row->id]['pending'] : 0;
        return ($pending_cnt > 0 || in_array($row->status, ['Short Material Request', 'Pendency Reported'], true));
    }
}

if (!function_exists('bom3_pendency_warning_badge')) {
    function bom3_pendency_warning_badge($row, $pendency_count_by_dispatch)
    {
        if (!bom3_has_open_pendency($row, $pendency_count_by_dispatch)) {
            return '';
        }
        $pending_cnt = isset($pendency_count_by_dispatch[$row->id]['pending']) ? (int) $pendency_count_by_dispatch[$row->id]['pending'] : 0;
        $label_text = $pending_cnt > 0
            ? 'Short Material Warning (' . $pending_cnt . ' Short Material Item' . ($pending_cnt > 1 ? 's' : '') . ')'
            : 'Short Material Warning';
        return '<div style="margin-top:5px;">'
            . '<span class="label label-warning" style="background-color:#f59e0b; color:#ffffff; font-size:11px; padding:3px 7px; display:inline-block;">'
            . '<i class="fa fa-exclamation-triangle"></i> ' . html_escape($label_text)
            . '</span></div>';
    }
}

if (!function_exists('bom3_render_linked_bom')) {
    function bom3_render_linked_bom($bom_file_name)
    {
        if (empty($bom_file_name)) {
            return '';
        }
        return '<div style="margin-top:4px;">'
            . '<span class="label label-info" style="background-color:#0284c7; color:#ffffff; font-size:10.5px; padding:2px 6px; display:inline-block;">'
            . '<i class="fa fa-sitemap"></i> BOM 3: ' . html_escape($bom_file_name)
            . '</span></div>';
    }
}

$pendency_warning_files = [];
$total_open_pendency_items = 0;
foreach ($bom3_records as $rec) {
    if (bom3_has_open_pendency($rec, $pendency_count_by_dispatch)) {
        $open_cnt = isset($pendency_count_by_dispatch[$rec->id]['pending']) ? (int) $pendency_count_by_dispatch[$rec->id]['pending'] : 0;
        $pendency_warning_files[] = [
            'id'            => (int) $rec->id,
            'file_name'     => $rec->file_name,
            'bom_file_name' => !empty($rec->bom_file_name) ? $rec->bom_file_name : '',
            'pending_count' => $open_cnt,
        ];
        $total_open_pendency_items += $open_cnt;
    }
}
?>

<style>
    .bom3-card {
        border-radius: 6px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.05);
        margin-bottom: 20px;
    }

    .bom3-card>.panel-heading {
        background: #0f172a;
        color: #ffffff;
        border-bottom: 1px solid #1e293b;
        padding: 12px 18px;
    }

    .bom3-card>.panel-heading .panel-title {
        color: #ffffff;
        font-size: 14px;
        font-weight: 700;
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex-wrap: wrap;
        gap: 8px;
    }

    .bom3-step-pill {
        background: rgba(56, 189, 248, 0.18);
        color: #38bdf8;
        border: 1px solid rgba(56, 189, 248, 0.35);
        padding: 2px 9px;
        border-radius: 12px;
        font-size: 11px;
        font-weight: 600;
    }

    .bom3-preview-strip {
        display: flex;
        flex-wrap: wrap;
        gap: 8px;
        margin-top: 8px;
    }

    .bom3-preview-strip img {
        width: 60px;
        height: 60px;
    }

    .bom3-preview-strip video {
        width: 115px;
        height: 68px;
        border-radius: 4px;
        border: 1px solid #cbd5e1;
        background: #000;
    }
        object-fit: cover;
        border-radius: 4px;
        border: 1px solid #cbd5e1;
    }

    .bom3-table th {
        background: #f8fafc;
        color: #334155;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.3px;
    }

    .bom3-table td {
        vertical-align: middle !important;
        font-size: 12.5px;
    }

    tr.bom3-row-warning>td {
        background-color: #fffbeb !important;
        border-color: #fde68a !important;
    }

    tr.bom3-row-warning>td:first-child {
        border-left: 4px solid #f59e0b !important;
    }
</style>

<?php if (!empty($pendency_warning_files)) { ?>
    <div class="alert alert-warning" style="background:#fffbeb; border:1px solid #f59e0b; border-left:5px solid #d97706; color:#92400e; border-radius:6px; padding:14px 18px; margin-bottom:18px;">
        <div style="display:flex; align-items:flex-start; gap:12px;">
            <i class="fa fa-exclamation-triangle" style="font-size:22px; color:#d97706; margin-top:2px;"></i>
            <div style="flex:1;">
                <strong style="font-size:14px; color:#78350f;">
                    Warning: BOM 3 Dispatch Short Material Request (<?= (int) $total_open_pendency_items ?> Short Material Item<?= $total_open_pendency_items == 1 ? '' : 's' ?>)
                </strong>
                <div style="margin-top:4px; font-size:12.5px;">
                    Following BOM 3 Dispatch file(s) have short material items reported:
                    <ul style="margin:6px 0 0 18px; padding:0;">
                        <?php foreach ($pendency_warning_files as $wf) { ?>
                            <li>
                                <strong><?= html_escape($wf['file_name']) ?></strong>
                                <?php if (!empty($wf['bom_file_name'])) { ?>
                                    <span class="label label-info" style="background:#0284c7; color:#fff; font-size:10.5px;">BOM 3: <?= html_escape($wf['bom_file_name']) ?></span>
                                <?php } ?>
                                — <span class="label label-warning" style="background:#f59e0b; color:#fff;"><?= (int) $wf['pending_count'] ?> Short Material Item<?= $wf['pending_count'] == 1 ? '' : 's' ?></span>
                            </li>
                        <?php } ?>
                    </ul>
                </div>
                <?php if ($can_display_pendency) { ?>
                    <div style="margin-top:8px;">
                        <a href="#bom3_pendency_list_section" class="btn btn-xs btn-warning" style="background:#d97706; border-color:#b45309; color:#fff; font-weight:600;">
                            <i class="fa fa-list-alt"></i> View Short Material Item List
                        </a>
                    </div>
                <?php } ?>
            </div>
        </div>
    </div>
<?php } ?>

<!-- =========================================================
     SECTION 1: BOM 3 DISPATCH FILE UPLOAD (Dispatch BOM 3)
     ========================================================= -->
<?php if ($can_upload_bom3) { ?>
    <section class="panel panel-custom bom3-card">
        <div class="panel-heading">
            <div class="panel-title">
                <span><i class="fa fa-upload text-info"></i> &nbsp;BOM 3 Dispatch File</span>
                <span class="bom3-step-pill">Step 1: Upload</span>
            </div>
        </div>
        <div class="panel-body">
            <!-- Payment Verification Banner for BOM 3 Dispatch Upload (No amounts displayed) -->
            <div class="alert <?= $is_bom3_full_paid ? 'alert-success' : 'alert-danger' ?>" style="margin-bottom: 15px; border-left: 4px solid <?= $is_bom3_full_paid ? '#10b981' : '#ef4444' ?>; border-radius: 4px; padding: 12px 16px;">
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
                    <div>
                        <i class="fa <?= $is_bom3_full_paid ? 'fa-check-circle' : 'fa-lock' ?>" style="font-size:16px; margin-right:6px; color:<?= $is_bom3_full_paid ? '#10b981' : '#ef4444' ?>;"></i>
                        <strong>Payment Status (BOM 3 Dispatch):</strong>
                        <?php if (!$is_bom3_full_paid) { ?>
                            Payment is pending. Full payment is required before uploading a BOM 3 Dispatch file.
                        <?php } else { ?>
                            Full payment completed. BOM 3 Dispatch upload is enabled.
                        <?php } ?>
                    </div>
                    <?php if (!$is_bom3_full_paid) { ?>
                        <span class="label label-danger" style="font-size:11px; padding:4px 9px;"><i class="fa fa-lock"></i> Upload Locked (Payment Pending)</span>
                    <?php } else { ?>
                        <span class="label label-success" style="font-size:11px; padding:4px 9px;"><i class="fa fa-check"></i> Payment Verified</span>
                    <?php } ?>
                </div>
            </div>

            <?php if ($is_bom3_full_paid || !empty($pending_bom3_redispatches)) { ?>
                <?php if (!empty($pending_bom3_redispatches)) { ?>
                    <div class="alert" style="background:#f5f3ff; border:1px solid #c4b5fd; border-left:4px solid #7c3aed; color:#4c1d95; border-radius:6px; padding:12px 15px; margin-bottom:15px;">
                        <div style="font-weight:700; font-size:13px; margin-bottom:6px;">
                            <i class="fa fa-repeat"></i> Pending BOM 3 Re-Dispatch Requests (<?= count($pending_bom3_redispatches) ?>)
                        </div>
                        <div style="display:flex; flex-wrap:wrap; gap:8px;">
                            <?php foreach ($pending_bom3_redispatches as $prd) { ?>
                                <button type="button"
                                    class="btn btn-xs btn-bom3-select-redispatch"
                                    style="background:#7c3aed; color:#fff; border-color:#6d28d9; font-weight:600; padding:5px 10px;"
                                    data-query-id="<?= (int)$prd->query->id ?>"
                                    data-qcode="<?= html_escape($prd->query_code) ?>"
                                    data-bom-id="<?= (int)$prd->orig_bom_id ?>"
                                    data-orig-file="<?= html_escape($prd->orig_file_name) ?>">
                                    <i class="fa fa-upload"></i> Upload Re-Dispatch: <?= html_escape($prd->query_code) ?> (<?= html_escape($prd->orig_file_name) ?>)
                                </button>
                            <?php } ?>
                        </div>
                    </div>
                <?php } ?>
                <?php if ($is_bom3_full_paid && empty($client_bom3_files) && empty($pending_bom3_redispatches)) { ?>
                    <div class="alert alert-warning" style="background:#fffbeb; border:1px solid #f59e0b; color:#92400e; border-radius:6px; margin-bottom:15px;">
                        <i class="fa fa-exclamation-triangle"></i>
                        No <strong>BOM 3</strong> file found in Bill Of Material (BOM) for this client. Please upload a BOM 3 type file first in the
                        <a href="<?= base_url('admin/client/details/' . $client_id . '/bom') ?>" style="font-weight:700; text-decoration:underline; color:#78350f;">Bill Of Material (BOM)</a> section.
                    </div>
                <?php } ?>
                <form id="bom3UploadForm" action="<?= base_url('admin/client/save_bom3_dispatch') ?>" method="post" enctype="multipart/form-data" class="form-horizontal">
                    <input type="hidden" name="client_id" value="<?= $client_id ?>">
                    <input type="hidden" name="parent_query_id" id="bom3_parent_query_id" value="">

                    <div id="bom3_redispatch_active_banner" class="alert" style="display:none; background:#ede9fe; border:1px solid #7c3aed; color:#4c1d95; padding:10px 14px; border-radius:5px; margin-bottom:14px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
                            <div>
                                <i class="fa fa-repeat"></i>
                                <strong>Re-Dispatch Mode Active:</strong> Uploading replacement BOM 3 dispatch for <strong id="bom3_rd_banner_qcode"></strong>
                                <span id="bom3_rd_banner_orig" style="margin-left:6px;"></span>
                            </div>
                            <button type="button" id="bom3_cancel_redispatch_mode" class="btn btn-xs btn-default">
                                <i class="fa fa-times"></i> Cancel Re-Dispatch
                            </button>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="col-sm-4 control-label">Select BOM 3 File <span class="text-danger" id="bom3_bom_req_star">*</span></label>
                                <div class="col-sm-8">
                                    <select name="bom_id" id="bom3_bom_id" class="form-control">
                                        <option value="">-- Select BOM 3 File --</option>
                                        <?php foreach ($client_bom3_files as $b3f) {
                                            $b3_label = $b3f->file_name;
                                            if (!empty($b3f->parent_bom_id)) {
                                                $b3_label .= ' (Child BOM)';
                                            }
                                            if (!empty($b3f->status)) {
                                                $b3_label .= ' [' . $b3f->status . ']';
                                            }
                                        ?>
                                            <option value="<?= (int) $b3f->id ?>"><?= html_escape($b3_label) ?></option>
                                        <?php } ?>
                                    </select>
                                    <small class="text-muted">Only BOM 3 files uploaded for this client in Bill Of Material (BOM) appear here.</small>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-4 control-label">1. Upload Dispatch File <span class="text-danger">*</span></label>
                                <div class="col-sm-8">
                                    <input type="file" name="bom3_pdf_file" id="bom3_pdf_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" required>
                                    <small class="text-muted">Allowed formats: PDF, JPG, JPEG, PNG</small>
                                </div>
                            </div>
                        </div>

                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="col-sm-4 control-label">2. No of Packets/Bundle <span class="text-danger">*</span></label>
                                <div class="col-sm-8">
                                    <input type="text" name="no_of_box" id="bom3_no_of_box" class="form-control" placeholder="Enter No of Packets (e.g. 12)" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-4 control-label">3. Upload Material Photos / Videos <small class="text-muted">(Multiple)</small></label>
                                <div class="col-sm-8">
                                    <input type="file" name="box_photos[]" id="bom3_box_photos" class="form-control" multiple accept="image/*,video/*,.jpg,.jpeg,.png,.gif,.webp,.mp4,.mov,.webm,.avi,.mkv,.m4v,.3gp">
                                    <small class="text-muted">Upload Material Photos (JPG, PNG, WEBP) or Videos (MP4, MOV, WEBM, AVI, MKV).</small>
                                    <div id="bom3_box_preview" class="bom3-preview-strip"></div>
                                </div>
                            </div>

                            <div class="form-group">
                                <div class="col-sm-offset-4 col-sm-8">
                                    <button type="submit" id="bom3_upload_submit_btn" class="btn btn-primary" <?= (!$is_bom3_full_paid || empty($client_bom3_files)) ? 'disabled' : '' ?>>
                                        <i class="fa fa-paper-plane"></i> <span id="bom3_upload_submit_label">Submit BOM 3 Dispatch</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </form>
            <?php } else { ?>
                <div class="panel panel-default" style="margin-bottom: 10px; border: 1px solid #fecaca; background: #fef2f2;">
                    <div class="panel-body" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px; color:#991b1b;">
                        <div>
                            <i class="fa fa-lock"></i>
                            <strong>BOM 3 File Upload Locked:</strong>
                            Payment is pending. 100% full payment is required before uploading a BOM 3 Dispatch file.
                        </div>
                        <span class="label label-danger" style="padding:5px 10px; font-size:11px;">
                            <i class="fa fa-ban"></i> Payment Pending
                        </span>
                    </div>
                </div>
            <?php } ?>

            <hr style="margin: 15px 0;">
            <h5 style="font-weight:700; color:#1e293b; margin-bottom:10px;">
                <i class="fa fa-list"></i> Uploaded BOM 3 Dispatch Files
            </h5>
            <div class="table-responsive">
                <table class="table table-bordered table-striped bom3-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>File Name</th>
                            <th>Uploaded File</th>
                            <th>No of Packets</th>
                            <th>Bom 3 Dispatch Photos</th>
                            <th>Uploaded By &amp; Date</th>
                            <th>Status</th>
                            <th style="width:90px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($bom3_records)) {
                            $sr = 1;
                            foreach ($bom3_records as $row) {
                                $has_pendency_warn = bom3_has_open_pendency($row, $pendency_count_by_dispatch); ?>
                                <tr class="<?= $has_pendency_warn ? 'bom3-row-warning' : '' ?>">
                                    <td><?= $sr++ ?></td>
                                    <td>
                                        <strong><?= html_escape($row->file_name) ?></strong>
                                        <?= bom3_render_linked_bom(!empty($row->bom_file_name) ? $row->bom_file_name : '') ?>
                                        <?= bom3_pendency_warning_badge($row, $pendency_count_by_dispatch) ?>
                                    </td>
                                    <td><?= bom3_render_file_links($row) ?></td>
                                    <td><span class="badge" style="background:#334155;"><?= html_escape($row->no_of_box) ?></span></td>
                                    <td><?= bom3_render_photos($row->box_photos) ?></td>
                                    <td>
                                        <?= html_escape($row->uploaded_by_name ?: '-') ?><br>
                                        <small class="text-muted"><?= !empty($row->created_at) ? date('d-m-Y h:i A', strtotime($row->created_at)) : '-' ?></small>
                                    </td>
                                    <td>
                                        <?= bom3_status_badge($row->status) ?>
                                        <?php if ($row->status === 'Rejected' && (!empty($row->factory_remark) || !empty($row->factory_reject_media))) { ?>
                                            <?php if (!empty($row->factory_remark)) { ?>
                                                <div class="text-danger" style="font-size:11px; margin-top:4px;">
                                                    <strong>Reason:</strong> <?= html_escape($row->factory_remark) ?>
                                                </div>
                                            <?php } ?>
                                            <?php if (!empty($row->factory_reject_media)) { ?>
                                                <?= bom3_render_reject_media($row->factory_reject_media) ?>
                                            <?php } ?>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <?php if ($user_type == 1 || in_array($row->status, ['Pending', 'Rejected'], true)) { ?>
                                            <a href="<?= base_url('admin/client/delete_bom3_dispatch/' . $row->id . '/' . $client_id) ?>"
                                                class="btn btn-xs btn-danger"
                                                onclick="return confirm('Delete this BOM 3 Dispatch record?');"
                                                title="Delete">
                                                <i class="fa fa-trash-o"></i> Delete
                                            </a>
                                        <?php } else { ?>
                                            <span class="text-muted" style="font-size:11px;">Locked</span>
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php }
                        } else { ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted">No BOM 3 Dispatch files uploaded yet.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
<?php } ?>

<!-- =========================================================
     SECTION 2: ACCEPT / VERIFY & REJECT (Factory Dispatcher Task)
     ========================================================= -->
<?php if ($can_accept_verify) { ?>
    <section class="panel panel-custom bom3-card">
        <div class="panel-heading">
            <div class="panel-title">
                <span><i class="fa fa-check-square-o text-success"></i> &nbsp;Factory Dispatcher Verification (Dispatch BOM 3 Accept / Verify)</span>
                <span class="bom3-step-pill">Step 2: Factory Dispatched</span>
            </div>
        </div>
        <div class="panel-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped bom3-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>File Name</th>
                            <th>Uploaded File</th>
                            <th>No of Packets</th>
                            <th>Bom 3 Dispatch Photos</th>
                            <th>Uploaded By</th>
                            <th>Status &amp; Remarks</th>
                            <th style="width:190px;">Action (Factory Dispatcher)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($bom3_records)) {
                            $sr = 1;
                            foreach ($bom3_records as $row) {
                                $has_pendency_warn = bom3_has_open_pendency($row, $pendency_count_by_dispatch); ?>
                                <tr class="<?= $has_pendency_warn ? 'bom3-row-warning' : '' ?>">
                                    <td><?= $sr++ ?></td>
                                    <td>
                                        <strong><?= html_escape($row->file_name) ?></strong>
                                        <?= bom3_render_linked_bom(!empty($row->bom_file_name) ? $row->bom_file_name : '') ?>
                                        <?= bom3_pendency_warning_badge($row, $pendency_count_by_dispatch) ?>
                                    </td>
                                    <td><?= bom3_render_file_links($row) ?></td>
                                    <td><span class="badge" style="background:#334155;"><?= html_escape($row->no_of_box) ?></span></td>
                                    <td><?= bom3_render_photos($row->box_photos) ?></td>
                                    <td>
                                        <?= html_escape($row->uploaded_by_name ?: '-') ?><br>
                                        <small class="text-muted"><?= !empty($row->created_at) ? date('d-m-Y h:i A', strtotime($row->created_at)) : '-' ?></small>
                                    </td>
                                    <td>
                                        <?= bom3_status_badge($row->status) ?>
                                        <?php if (!empty($row->factory_verified_by_name)) { ?>
                                            <div style="font-size:11px; margin-top:4px; color:#475569;">
                                                By: <?= html_escape($row->factory_verified_by_name) ?>
                                                (<?= !empty($row->factory_verified_at) ? date('d-m-Y h:i A', strtotime($row->factory_verified_at)) : '' ?>)
                                            </div>
                                        <?php } ?>
                                        <?php if (!empty($row->factory_remark)) { ?>
                                            <div style="font-size:11px; margin-top:2px; color:#b91c1c;">
                                                <strong>Remark:</strong> <?= html_escape($row->factory_remark) ?>
                                            </div>
                                        <?php } ?>
                                        <?php if (!empty($row->factory_reject_media)) { ?>
                                            <?= bom3_render_reject_media($row->factory_reject_media) ?>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <?php if ($row->status === 'Pending') { ?>
                                            <form action="<?= base_url('admin/client/bom3_factory_verify') ?>" method="post" style="display:inline-block; margin-bottom:4px;">
                                                <input type="hidden" name="client_id" value="<?= $client_id ?>">
                                                <input type="hidden" name="dispatch_id" value="<?= (int) $row->id ?>">
                                                <input type="hidden" name="action_type" value="accept">
                                                <button type="submit" class="btn btn-xs btn-success" onclick="return confirm('Accept & Verify this BOM 3 file and mark status as Factory Dispatched?');">
                                                    <i class="fa fa-check"></i> Accept / Verify
                                                </button>
                                            </form>
                                            <button type="button"
                                                class="btn btn-xs btn-danger btn-bom3-reject"
                                                data-id="<?= (int) $row->id ?>"
                                                data-filename="<?= html_escape($row->file_name) ?>">
                                                <i class="fa fa-times"></i> Reject
                                            </button>
                                        <?php } elseif ($row->status === 'Rejected') { ?>
                                            <span class="text-danger" style="font-size:12px; font-weight:600;">
                                                <i class="fa fa-ban"></i> Rejected (Locked)
                                            </span>
                                        <?php } else { ?>
                                            <span class="text-success" style="font-size:12px; font-weight:600;">
                                                <i class="fa fa-check-circle"></i> Verified
                                            </span>
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php }
                        } else { ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted">No BOM 3 Dispatch files found for verification.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
<?php } ?>

<!-- =========================================================
     SECTION 3: FIELD DISPATCH CHECK (Photo + Remarks -> Field Dispatched)
     ========================================================= -->
<?php if ($can_field_dispatch) { ?>
    <section class="panel panel-custom bom3-card">
        <div class="panel-heading">
            <div class="panel-title">
                <span><i class="fa fa-truck text-warning"></i> &nbsp;Field Dispatch Check (BOM 3 Field Dispatch)</span>
                <span class="bom3-step-pill">Step 3: Field Dispatched</span>
            </div>
        </div>
        <div class="panel-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped bom3-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>File Name</th>
                            <th>Uploaded File</th>
                            <th>No of Packets &amp; Bom 3 Dispatch Photos</th>
                            <th>Field Photos &amp; Remarks</th>
                            <th>Status</th>
                            <th style="width:170px;">Action (Field Dispatch)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($factory_ready_records)) {
                            $sr = 1;
                            foreach ($factory_ready_records as $row) {
                                $has_pendency_warn = bom3_has_open_pendency($row, $pendency_count_by_dispatch); ?>
                                <tr class="<?= $has_pendency_warn ? 'bom3-row-warning' : '' ?>">
                                    <td><?= $sr++ ?></td>
                                    <td>
                                        <strong><?= html_escape($row->file_name) ?></strong>
                                        <?= bom3_render_linked_bom(!empty($row->bom_file_name) ? $row->bom_file_name : '') ?>
                                        <?= bom3_pendency_warning_badge($row, $pendency_count_by_dispatch) ?>
                                    </td>
                                    <td><?= bom3_render_file_links($row) ?></td>
                                    <td>
                                        <div style="margin-bottom:5px;"><span class="badge" style="background:#334155;"><?= html_escape($row->no_of_box) ?> Packets</span></div>
                                        <?= bom3_render_photos($row->box_photos) ?>
                                    </td>
                                    <td>
                                        <?= bom3_render_photos($row->field_photos) ?>
                                        <?php if (!empty($row->field_remark)) { ?>
                                            <div style="margin-top:5px; font-size:12px; color:#1e293b;">
                                                <strong>Remark:</strong> <?= nl2br(html_escape($row->field_remark)) ?>
                                            </div>
                                        <?php } ?>
                                        <?php if (!empty($row->field_dispatched_by_name)) { ?>
                                            <small class="text-muted">
                                                Checked by: <?= html_escape($row->field_dispatched_by_name) ?>
                                                (<?= !empty($row->field_dispatched_at) ? date('d-m-Y h:i A', strtotime($row->field_dispatched_at)) : '' ?>)
                                            </small>
                                        <?php } ?>
                                    </td>
                                    <td><?= bom3_status_badge($row->status) ?></td>
                                    <td>
                                        <?php if ($row->status === 'Factory Dispatched') { ?>
                                            <button type="button"
                                                class="btn btn-xs btn-primary btn-bom3-field-check"
                                                data-id="<?= (int) $row->id ?>"
                                                data-filename="<?= html_escape($row->file_name) ?>">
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
                                <td colspan="7" class="text-center text-muted">No Factory Dispatched BOM 3 files waiting for Field Dispatch check.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
<?php } ?>

<!-- =========================================================
     SECTION 4: SITE RECEIVING & SHORT MATERIAL REQUEST
     ========================================================= -->
<?php if ($can_report_pendency) { ?>
    <section class="panel panel-custom bom3-card">
        <div class="panel-heading">
            <div class="panel-title">
                <span><i class="fa fa-exclamation-triangle text-danger"></i> &nbsp;Site Receiving &amp; BOM 3 Short Material Request</span>
                <span class="bom3-step-pill">Step 4: Receive / Short Material Request</span>
            </div>
        </div>
        <div class="panel-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped bom3-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>File Name</th>
                            <th>Uploaded File</th>
                            <th>Packets &amp; Field Check</th>
                            <th>Status &amp; Short Material Summary</th>
                            <th style="width:230px;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($field_ready_records)) {
                            $sr = 1;
                            foreach ($field_ready_records as $row) {
                                $counts = isset($pendency_count_by_dispatch[$row->id]) ? $pendency_count_by_dispatch[$row->id] : ['pending' => 0, 'total' => 0];
                                $has_pendency_warn = bom3_has_open_pendency($row, $pendency_count_by_dispatch);
                        ?>
                                <tr class="<?= $has_pendency_warn ? 'bom3-row-warning' : '' ?>">
                                    <td><?= $sr++ ?></td>
                                    <td>
                                        <strong><?= html_escape($row->file_name) ?></strong>
                                        <?= bom3_render_linked_bom(!empty($row->bom_file_name) ? $row->bom_file_name : '') ?>
                                        <?= bom3_pendency_warning_badge($row, $pendency_count_by_dispatch) ?>
                                    </td>
                                    <td><?= bom3_render_file_links($row) ?></td>
                                    <td>
                                        <div style="margin-bottom:4px;"><span class="badge" style="background:#334155;"><?= html_escape($row->no_of_box) ?> Packets</span></div>
                                        <?= bom3_render_photos($row->field_photos) ?>
                                        <?php if (!empty($row->field_remark)) { ?>
                                            <div style="font-size:11px; color:#475569; margin-top:4px;">
                                                <strong>Field Note:</strong> <?= html_escape($row->field_remark) ?>
                                            </div>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <?= bom3_status_badge($row->status) ?>
                                        <?php if ($counts['total'] > 0) { ?>
                                            <div style="font-size:11px; margin-top:4px; color:#b91c1c;">
                                                <strong>Short Material Items:</strong> <?= (int) $counts['pending'] ?> Pending / <?= (int) $counts['total'] ?> Total
                                            </div>
                                        <?php } ?>
                                        <?php if (!empty($row->received_by_name)) { ?>
                                            <div style="font-size:11px; color:#475569; margin-top:2px;">
                                                By: <?= html_escape($row->received_by_name) ?>
                                                (<?= !empty($row->received_at) ? date('d-m-Y h:i A', strtotime($row->received_at)) : '' ?>)
                                            </div>
                                        <?php } ?>
                                        <?php if (!empty($row->received_remark)) { ?>
                                            <div style="font-size:11px; color:#334155; margin-top:2px;">
                                                <strong>Note:</strong> <?= html_escape($row->received_remark) ?>
                                            </div>
                                        <?php } ?>
                                    </td>
                                    <td>
                                        <?php if ($row->status === 'Field Dispatched') { ?>
                                            <button type="button"
                                                class="btn btn-xs btn-success btn-bom3-receive"
                                                data-id="<?= (int) $row->id ?>"
                                                data-filename="<?= html_escape($row->file_name) ?>"
                                                style="margin-bottom:4px;">
                                                <i class="fa fa-check"></i> Received (All OK)
                                            </button>
                                        <?php } ?>
                                        <button type="button"
                                            class="btn btn-xs btn-danger btn-bom3-pendency"
                                            data-id="<?= (int) $row->id ?>"
                                            data-filename="<?= html_escape($row->file_name) ?>"
                                            style="margin-bottom:4px;">
                                            <i class="fa fa-plus-circle"></i> Short Material Request
                                        </button>
                                    </td>
                                </tr>
                            <?php }
                        } else { ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted">No Field Dispatched BOM 3 records available for site receiving / short material request.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
<?php } ?>

<!-- =========================================================
     SECTION 5: SHORT MATERIAL ITEM LIST
     ========================================================= -->
<?php if ($can_display_pendency) { ?>
    <section id="bom3_pendency_list_section" class="panel panel-custom bom3-card">
        <div class="panel-heading">
            <div class="panel-title">
                <span><i class="fa fa-list-alt text-danger"></i> &nbsp;Short Material Item List (Against BOM 3 Dispatch File)</span>
                <span class="bom3-step-pill">Step 5: Short Material Item List</span>
            </div>
        </div>
        <div class="panel-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped bom3-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>BOM 3 Dispatch File</th>
                            <th>Short Material Item</th>
                            <th>Qty</th>
                            <th>Remarks</th>
                            <th>Photos / Videos</th>
                            <th>Reported By &amp; Date</th>
                            <th>Short Material Status</th>
                            <?php if ($user_type == 1 || $can_report_pendency || $can_upload_bom3) { ?>
                                <th style="width:120px;">Action</th>
                            <?php } ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($pendency_rows)) {
                            $sr = 1;
                            foreach ($pendency_rows as $p) { ?>
                                <tr class="<?= ($p->status === 'Pending') ? 'bom3-row-warning' : '' ?>">
                                    <td><?= $sr++ ?></td>
                                    <td>
                                        <?php if ($p->status === 'Pending') { ?>
                                            <i class="fa fa-exclamation-triangle" style="color:#d97706;" title="Short Material Item Warning"></i>
                                        <?php } ?>
                                        <strong><?= html_escape($p->dispatch_file_name ?: ('BOM 3 #' . $p->bom3_dispatch_id)) ?></strong>
                                        <?php if (!empty($p->dispatch_no_of_box)) { ?>
                                            <span class="badge" style="background:#475569; margin-left:4px;"><?= html_escape($p->dispatch_no_of_box) ?> Packets</span>
                                        <?php } ?>
                                        <?= bom3_render_linked_bom(!empty($p->bom_file_name) ? $p->bom_file_name : '') ?>
                                        <div style="margin-top:4px;">
                                            <?= bom3_render_file_links((object)[
                                                'pdf_file' => !empty($p->dispatch_pdf_file) ? $p->dispatch_pdf_file : '',
                                                'file_url' => !empty($p->dispatch_file_url) ? $p->dispatch_file_url : '',
                                            ]) ?>
                                        </div>
                                    </td>
                                    <td><strong><?= html_escape($p->item_name) ?></strong></td>
                                    <td><span class="label label-default" style="font-size:12px;"><?= html_escape($p->qty) ?></span></td>
                                    <td><?= !empty($p->remark) ? html_escape($p->remark) : '<span class="text-muted">-</span>' ?></td>
                                    <td><?= !empty($p->media_files) ? bom3_render_reject_media($p->media_files) : '<span class="text-muted">-</span>' ?></td>
                                    <td>
                                        <?= html_escape($p->reported_by_name ?: '-') ?><br>
                                        <small class="text-muted"><?= !empty($p->reported_at) ? date('d-m-Y h:i A', strtotime($p->reported_at)) : '-' ?></small>
                                    </td>
                                    <td>
                                        <?php if ($p->status === 'Resolved') { ?>
                                            <span class="label label-success">Resolved</span>
                                            <?php if (!empty($p->resolved_by_name)) { ?>
                                                <div style="font-size:11px; color:#475569; margin-top:3px;">
                                                    By: <?= html_escape($p->resolved_by_name) ?>
                                                </div>
                                            <?php } ?>
                                        <?php } else { ?>
                                            <span class="label label-danger">Pending</span>
                                        <?php } ?>
                                    </td>
                                    <?php if ($user_type == 1 || $can_report_pendency || $can_upload_bom3) { ?>
                                        <td>
                                            <?php if ($p->status === 'Pending') { ?>
                                                <a href="<?= base_url('admin/client/bom3_resolve_pendency/' . $p->id . '/' . $client_id) ?>"
                                                    class="btn btn-xs btn-success"
                                                    onclick="return confirm('Mark this short material item as Resolved?');">
                                                    <i class="fa fa-check"></i> Mark Resolved
                                                </a>
                                            <?php } else { ?>
                                                <span class="text-success" style="font-size:11px;"><i class="fa fa-check-circle"></i> Done</span>
                                            <?php } ?>
                                        </td>
                                    <?php } ?>
                                </tr>
                            <?php }
                        } else { ?>
                            <tr>
                                <td colspan="<?= ($user_type == 1 || $can_report_pendency || $can_upload_bom3) ? 9 : 8 ?>" class="text-center text-muted">
                                    No short material items reported for BOM 3 Dispatch yet.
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
     SECTION 6: BOM 3 ITEM QUERY (Add / Raise Item Query)
     ========================================================= -->
<?php
$bom3_query_ready_records = [];
if ($can_bom3_query_add && !empty($bom3_records)) {
    foreach ($bom3_records as $b_row) {
        $has_queries = !empty($bom3_queries_map[(int)$b_row->id]);
        $is_field_ready = in_array($b_row->status, ['Field Dispatched', 'Received', 'Short Material Request', 'Pendency Reported'], true);
        if ($is_field_ready || $has_queries) {
            $bom3_query_ready_records[] = $b_row;
        }
    }
}
if ($can_bom3_query_add) { ?>
    <section id="bom3_query_add_section" class="panel panel-custom bom3-card">
        <div class="panel-heading">
            <div class="panel-title">
                <span><i class="fa fa-comment text-danger"></i> &nbsp;BOM 3 Item Query (Add / Raise Item Query)</span>
                <span class="bom3-step-pill">Step 6: Item Query</span>
            </div>
        </div>
        <div class="panel-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped bom3-table">
                    <thead>
                        <tr>
                            <th style="width:45px;">#</th>
                            <th>BOM 3 Dispatch File</th>
                            <th>Uploaded File</th>
                            <th>Status</th>
                            <th style="width:42%;">Queries / Remarks History</th>
                            <th style="width:150px;" class="text-center">Action (Item Query)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($bom3_query_ready_records)) {
                            $srq = 1;
                            foreach ($bom3_query_ready_records as $row) {
                                $row_queries = isset($bom3_queries_map[(int)$row->id]) ? $bom3_queries_map[(int)$row->id] : [];
                                $can_raise_q = in_array($row->status, ['Field Dispatched', 'Received', 'Short Material Request', 'Pendency Reported'], true);
                        ?>
                                <tr>
                                    <td><?= $srq++ ?></td>
                                    <td>
                                        <strong><?= html_escape($row->file_name) ?></strong>
                                        <?php if (!empty($row->no_of_box)) { ?>
                                            <div style="margin-top:3px;"><span class="badge" style="background:#334155;"><?= html_escape($row->no_of_box) ?> Packets</span></div>
                                        <?php } ?>
                                        <?= bom3_render_linked_bom(!empty($row->bom_file_name) ? $row->bom_file_name : '') ?>
                                        <div style="margin-top:3px;"><small class="text-muted"><?= !empty($row->created_at) ? date('Y-m-d', strtotime($row->created_at)) : '-' ?></small></div>
                                    </td>
                                    <td><?= bom3_render_file_links($row) ?></td>
                                    <td><?= bom3_status_badge($row->status) ?></td>
                                    <td><?= bom3_render_queries_html($row_queries, $bom3_comments_map, ($can_bom3_query_add || $can_bom3_query_resolve)) ?></td>
                                    <td class="text-center">
                                        <?php if ($can_raise_q) { ?>
                                            <button type="button"
                                                class="btn btn-xs btn-danger btn-bom3-add-query"
                                                data-id="<?= (int)$row->id ?>"
                                                data-filename="<?= html_escape($row->file_name) ?>"
                                                title="Add / Raise BOM 3 Item Query">
                                                <i class="fa fa-comment"></i> Raise Query
                                            </button>
                                        <?php } else { ?>
                                            <span class="label label-default">Pending Field Dispatch</span>
                                        <?php } ?>
                                    </td>
                                </tr>
                        <?php }
                        } else { ?>
                            <tr>
                                <td colspan="6" class="text-center text-muted">No Field Dispatched / Received BOM 3 records available for raising a query yet.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
<?php } ?>

<!-- =========================================================
     SECTION 7: RESOLVE BOM 3 ITEM QUERY
     ========================================================= -->
<?php if ($can_bom3_query_resolve) {
    $bom3_q_pending  = 0;
    $bom3_q_rd_req   = 0;
    $bom3_q_rd_rec   = 0;
    $bom3_q_resolved = 0;
    foreach ($bom3_all_queries as $bqc) {
        $bst = !empty($bqc->status) ? $bqc->status : 'Pending';
        if ($bst === 'Resolved') {
            $bom3_q_resolved++;
        } elseif ($bst === 'Re-Dispatch Required') {
            $bom3_q_rd_req++;
        } elseif ($bst === 'Re-Dispatch Received') {
            $bom3_q_rd_rec++;
        } else {
            $bom3_q_pending++;
        }
    }
?>
    <section id="bom3_query_resolve_section" class="panel panel-custom bom3-card">
        <div class="panel-heading">
            <div class="panel-title">
                <span><i class="fa fa-check-square-o text-success"></i> &nbsp;Resolve BOM 3 Item Query</span>
                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                    <?php if (!empty($bom3_all_queries)) { ?>
                        <span class="label label-warning" style="font-size:11px;"><?= $bom3_q_pending ?> Pending</span>
                        <?php if ($bom3_q_rd_req > 0) { ?>
                            <span class="label" style="background:#7c3aed; color:#fff; font-size:11px;"><?= $bom3_q_rd_req ?> Re-Dispatch Required</span>
                        <?php } ?>
                        <?php if ($bom3_q_rd_rec > 0) { ?>
                            <span class="label label-primary" style="font-size:11px;"><?= $bom3_q_rd_rec ?> Re-Dispatch Received</span>
                        <?php } ?>
                        <span class="label label-success" style="font-size:11px;"><?= $bom3_q_resolved ?> Resolved</span>
                    <?php } ?>
                    <span class="bom3-step-pill">Step 7: Resolve Item Query</span>
                </div>
            </div>
        </div>
        <div class="panel-body">
            <div class="table-responsive">
                <table class="table table-bordered table-striped bom3-table">
                    <thead>
                        <tr>
                            <th style="width:45px;">#</th>
                            <th>Query ID &amp; BOM 3 File</th>
                            <th style="width:36%;">Raised Query Details &amp; Comments</th>
                            <th style="width:28%;">Resolution &amp; Re-Dispatch Status</th>
                            <th style="width:170px;" class="text-center">Action (Resolve / Comment)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($bom3_all_queries)) {
                            $srqr = 1;
                            foreach ($bom3_all_queries as $q) {
                                $qb_item     = isset($bom3_records_by_id[(int)$q->bom3_dispatch_id]) ? $bom3_records_by_id[(int)$q->bom3_dispatch_id] : null;
                                $qb_name     = !empty($qb_item->file_name) ? $qb_item->file_name : ('BOM 3 #' . (int)$q->bom3_dispatch_id);
                                $qcode       = !empty($q->query_code) ? $q->query_code : ('BOM3-QRY-' . str_pad((string)(int)$q->id, 5, '0', STR_PAD_LEFT));
                                $q_status    = !empty($q->status) ? $q->status : 'Pending';
                                $is_resolved = ($q_status === 'Resolved');
                                $is_rd_req   = ($q_status === 'Re-Dispatch Required');
                                $is_rd_rec   = ($q_status === 'Re-Dispatch Received');
                                $q_comments  = isset($bom3_comments_map[(int)$q->id]) ? $bom3_comments_map[(int)$q->id] : [];
                                $rd_item     = isset($bom3_redispatches_by_qid[(int)$q->id]) ? $bom3_redispatches_by_qid[(int)$q->id] : null;
                                $has_active_rd = (!empty($rd_item) && !in_array($rd_item->status ?? '', ['Rejected', 'Reject', 'Received'], true));
                                $q_file_url  = !empty($q->file_name) ? base_url('uploads/' . $q->file_name) : '';
                                $q_ext       = !empty($q->file_name) ? strtolower(pathinfo($q->file_name, PATHINFO_EXTENSION)) : '';
                                $q_is_img    = in_array($q_ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
                                $q_is_vid    = in_array($q_ext, ['mp4', 'mov', 'webm', 'avi', 'mkv', 'm4v', '3gp'], true);
                        ?>
                                <tr>
                                    <td><?= $srqr++ ?></td>
                                    <td>
                                        <div style="margin-bottom:5px;">
                                            <span class="label" style="background:#0f172a; color:#fff; font-size:11.5px;"><?= html_escape($qcode) ?></span>
                                        </div>
                                        <strong><?= html_escape($qb_name) ?></strong>
                                        <?php if (!empty($qb_item)) { ?>
                                            <?= bom3_render_linked_bom(!empty($qb_item->bom_file_name) ? $qb_item->bom_file_name : '') ?>
                                            <div style="margin-top:5px;"><?= bom3_render_file_links($qb_item) ?></div>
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
                                            <strong>Raised By:</strong> <?= html_escape(!empty($q->uploaded_by_name) ? $q->uploaded_by_name : 'N/A') ?> |
                                            <?= !empty($q->created_date) ? date('d-m-Y h:i A', strtotime($q->created_date)) : '-' ?>
                                        </div>
                                        <?php if ($q_file_url !== '') { ?>
                                            <div style="margin-top:6px;">
                                                <?php if ($q_is_img) { ?>
                                                    <img src="<?= html_escape($q_file_url) ?>" width="58" class="bom3-preview-trigger" data-path="<?= html_escape($q_file_url) ?>" data-type="image" style="cursor:pointer; border-radius:4px; border:1px solid #cbd5e1;">
                                                <?php } elseif ($q_is_vid) { ?>
                                                    <button type="button" class="btn btn-xs btn-warning bom3-preview-trigger" data-path="<?= html_escape($q_file_url) ?>" data-type="video" style="background:#7c3aed; border-color:#6d28d9; color:#fff;">
                                                        <i class="fa fa-video-camera"></i> View Video
                                                    </button>
                                                <?php } else { ?>
                                                    <a href="javascript:void(0)" class="btn btn-xs btn-danger bom3-preview-trigger" data-path="<?= html_escape($q_file_url) ?>" data-type="pdf">
                                                        <i class="fa fa-file-pdf-o"></i> View File
                                                    </a>
                                                <?php } ?>
                                            </div>
                                        <?php } ?>
                                        <?php if (!empty($q_comments)) { ?>
                                            <?= bom3_render_query_comments_html($q_comments) ?>
                                        <?php } ?>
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
                                                <strong>By:</strong> <?= html_escape(!empty($q->resolved_by_name) ? $q->resolved_by_name : 'N/A') ?><br>
                                                <strong>On:</strong> <?= !empty($q->resolved_at) ? date('d-m-Y h:i A', strtotime($q->resolved_at)) : '-' ?>
                                            </div>
                                            <?php if (!empty($q->resolve_media)) { ?>
                                                <div style="margin-top:6px;">
                                                    <?= bom3_render_query_media_list($q->resolve_media) ?>
                                                </div>
                                            <?php } ?>
                                        <?php } elseif ($is_rd_req || $is_rd_rec) { ?>
                                            <div>
                                                <?php if ($is_rd_rec) { ?>
                                                    <span class="label label-primary"><i class="fa fa-check-circle"></i> Re-Dispatch Received</span>
                                                <?php } else { ?>
                                                    <span class="label" style="background:#7c3aed; color:#fff;"><i class="fa fa-repeat"></i> Re-Dispatch Required</span>
                                                <?php } ?>
                                            </div>
                                            <?php if (!empty($rd_item)) { ?>
                                                <div style="margin-top:6px; padding:7px 9px; background:#f8fafc; border:1px solid #cbd5e1; border-radius:4px; font-size:11.5px;">
                                                    <div><strong><?= html_escape($rd_item->file_name) ?></strong></div>
                                                    <div style="margin-top:3px;">Current Stage: <?= bom3_status_badge($rd_item->status) ?></div>
                                                </div>
                                            <?php } else { ?>
                                                <div class="text-muted" style="font-size:11px; margin-top:4px;">Waiting for Step 1 Re-Dispatch upload.</div>
                                            <?php } ?>
                                        <?php } else { ?>
                                            <span class="label label-warning">Pending Resolution</span>
                                            <div class="text-muted" style="font-size:11px; margin-top:4px;">Add comments or resolve below.</div>
                                        <?php } ?>
                                    </td>
                                    <td class="text-center">
                                        <?php if (!$is_resolved) { ?>
                                            <div style="display:flex; flex-direction:column; gap:5px; align-items:stretch;">
                                                <button type="button"
                                                    class="btn btn-xs btn-default btn-bom3-add-comment"
                                                    data-query-id="<?= (int)$q->id ?>"
                                                    data-client-id="<?= (int)$q->client_id ?>"
                                                    data-qcode="<?= html_escape($qcode) ?>"
                                                    data-filename="<?= html_escape(!empty($q->query_type) ? $q->query_type : $qb_name) ?>">
                                                    <i class="fa fa-comment-o"></i> Add Comment
                                                </button>
                                                <?php if ($can_upload_bom3 && $is_rd_req && !$has_active_rd) { ?>
                                                    <button type="button"
                                                        class="btn btn-xs btn-bom3-select-redispatch"
                                                        style="background:#7c3aed; color:#fff; border-color:#6d28d9; font-weight:600;"
                                                        data-query-id="<?= (int)$q->id ?>"
                                                        data-qcode="<?= html_escape($qcode) ?>"
                                                        data-bom-id="<?= !empty($qb_item->bom_id) ? (int)$qb_item->bom_id : 0 ?>"
                                                        data-orig-file="<?= html_escape($qb_name) ?>">
                                                        <i class="fa fa-upload"></i> Upload Re-Dispatch
                                                    </button>
                                                <?php } ?>
                                                <button type="button"
                                                    class="btn btn-xs btn-success btn-bom3-resolve-query"
                                                    data-query-id="<?= (int)$q->id ?>"
                                                    data-client-id="<?= (int)$q->client_id ?>"
                                                    data-qcode="<?= html_escape($qcode) ?>"
                                                    data-has-active-rd="<?= $has_active_rd ? '1' : '0' ?>"
                                                    data-rd-status="<?= html_escape(!empty($rd_item->status) ? $rd_item->status : '') ?>"
                                                    data-filename="<?= html_escape($qb_name) ?>"
                                                    data-query-type="<?= html_escape(!empty($q->query_type) ? $q->query_type : 'General Query') ?>"
                                                    data-query-remarks="<?= html_escape($q->remarks) ?>">
                                                    <i class="fa fa-check"></i> Resolve / Re-Dispatch
                                                </button>
                                            </div>
                                        <?php } else { ?>
                                            <span class="text-success" style="font-size:12px; font-weight:600;">
                                                <i class="fa fa-lock"></i> Final Resolved
                                            </span>
                                        <?php } ?>
                                    </td>
                                </tr>
                        <?php }
                        } else { ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted">No raised BOM 3 item queries to resolve yet.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
<?php } ?>

<!-- =========================================================
     MODALS (Reject / Field Dispatch Check / Receive / Report Pendency / Preview)
     ========================================================= -->
<?php if ($can_accept_verify) { ?>
    <div class="modal fade" id="bom3RejectModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-danger">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title"><i class="fa fa-times-circle"></i> Reject BOM 3 Dispatch File</h4>
                </div>
                <form id="bom3RejectForm" action="<?= base_url('admin/client/bom3_factory_verify') ?>" method="post">
                    <div class="modal-body">
                        <input type="hidden" name="client_id" value="<?= $client_id ?>">
                        <input type="hidden" name="dispatch_id" id="bom3_reject_dispatch_id">
                        <input type="hidden" name="action_type" value="reject">
                        <input type="hidden" name="factory_reject_media" id="bom3_reject_media_json" value="">

                        <p style="font-size:13px;">File: <strong id="bom3_reject_filename"></strong></p>

                        <div class="form-group">
                            <label>Rejection Reason <span class="text-danger">*</span></label>
                            <textarea name="factory_remark" id="bom3_reject_remark" class="form-control" rows="3" required placeholder="Enter rejection reason..."></textarea>
                        </div>

                        <div class="form-group">
                            <label>Upload Rejection Proof (Image / Video) <span class="text-danger">*</span></label>
                            <input type="file" id="bom3_reject_media_input" class="form-control" multiple accept="image/*,video/*,.jpg,.jpeg,.png,.gif,.webp,.mp4,.mov,.webm,.avi,.mkv,.m4v,.3gp">
                            <small class="text-muted">Upload an Image (JPG, PNG, WEBP) or Video (MP4, MOV, WEBM, AVI, MKV). The Reject File button will enable only after the upload completes.</small>
                        </div>

                        <div id="bom3_reject_progress_wrap" style="display:none; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 12px; margin-bottom:8px;">
                            <div style="display:flex; justify-content:space-between; font-size:12px; font-weight:600; margin-bottom:5px; color:#334155;">
                                <span id="bom3_reject_progress_label">Uploading...</span>
                                <span id="bom3_reject_progress_stats">0%</span>
                            </div>
                            <div class="progress" style="height:20px; margin-bottom:6px; border-radius:4px; background:#e2e8f0;">
                                <div id="bom3_reject_progress_bar" class="progress-bar progress-bar-primary progress-bar-striped active" role="progressbar"
                                    aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"
                                    style="width:0%; min-width:2.5em; line-height:20px; font-weight:700;">
                                    0%
                                </div>
                            </div>
                            <div id="bom3_reject_upload_msg" style="font-size:12px;"></div>
                            <div id="bom3_reject_media_preview" class="bom3-preview-strip" style="margin-top:8px;"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" id="bom3_reject_submit_btn" class="btn btn-danger" disabled>
                            <i class="fa fa-ban"></i> Reject File
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if ($can_field_dispatch) { ?>
    <div class="modal fade" id="bom3FieldDispatchModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header" style="background:#0f172a; color:#fff;">
                    <button type="button" class="close" data-dismiss="modal" style="color:#fff;"><span>&times;</span></button>
                    <h4 class="modal-title">Field Dispatch Check</h4>
                </div>
                <form id="bom3FieldForm" action="<?= base_url('admin/client/bom3_field_dispatch') ?>" method="post" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="client_id" value="<?= $client_id ?>">
                        <input type="hidden" name="dispatch_id" id="bom3_field_dispatch_id">
                        <p style="font-size:13px;">BOM 3 File: <strong id="bom3_field_filename"></strong></p>
                        <div class="form-group">
                            <label>Upload Field Check Photos / Videos (Multiple) <span class="text-danger">*</span></label>
                            <input type="file" name="field_photos[]" id="bom3_field_photos" class="form-control" multiple accept="image/*,video/*,.jpg,.jpeg,.png,.gif,.webp,.mp4,.mov,.webm,.avi,.mkv,.m4v,.3gp" required>
                            <small class="text-muted">Upload Field Check Photos (JPG, PNG, WEBP) or Videos (MP4, MOV, WEBM, AVI, MKV).</small>
                            <div id="bom3_field_preview" class="bom3-preview-strip"></div>
                        </div>
                        <div class="form-group">
                            <label>Field Dispatch Remarks <span class="text-danger">*</span></label>
                            <textarea name="field_remark" class="form-control" rows="3" required placeholder="Enter Field Dispatch check remarks..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Update Status to Field Dispatched</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if ($can_report_pendency) { ?>
    <div class="modal fade" id="bom3ReceiveModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-sm" role="document">
            <div class="modal-content">
                <div class="modal-header bg-success">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title">Confirm Site Receipt</h4>
                </div>
                <form action="<?= base_url('admin/client/bom3_mark_received') ?>" method="post">
                    <div class="modal-body">
                        <input type="hidden" name="client_id" value="<?= $client_id ?>">
                        <input type="hidden" name="dispatch_id" id="bom3_receive_dispatch_id">
                        <p style="font-size:12px;">BOM 3 File: <strong id="bom3_receive_filename"></strong></p>
                        <div class="form-group">
                            <label>Receiving Note (Optional)</label>
                            <textarea name="received_remark" class="form-control" rows="2" placeholder="All items received OK..."></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Mark Received</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade" id="bom3PendencyModal" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header bg-danger">
                    <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                    <h4 class="modal-title"><i class="fa fa-exclamation-triangle"></i> Short Material Request (Short Material Item List)</h4>
                </div>
                <form id="bom3PendencyForm" action="<?= base_url('admin/client/bom3_report_pendency') ?>" method="post">
                    <div class="modal-body">
                        <input type="hidden" name="client_id" value="<?= $client_id ?>">
                        <input type="hidden" name="dispatch_id" id="bom3_pendency_dispatch_id">
                        <input type="hidden" name="pendency_media" id="bom3_pendency_media_json" value="">
                        <p style="font-size:13px;">BOM 3 Dispatch File: <strong id="bom3_pendency_filename"></strong></p>

                        <div class="form-group">
                            <label>General Note / Remarks (Optional)</label>
                            <input type="text" name="pendency_remark" id="bom3_pendency_remark" class="form-control" placeholder="Any overall receiving note...">
                        </div>

                        <div class="form-group">
                            <label>Upload File (Photos / Videos) <small class="text-muted">(Optional)</small></label>
                            <input type="file" id="bom3_pendency_media_input" class="form-control" multiple accept="image/*,video/*,.jpg,.jpeg,.png,.gif,.webp,.mp4,.mov,.webm,.avi,.mkv,.m4v,.3gp">
                            <small class="text-muted">Upload Photos (JPG, PNG, WEBP, GIF) or Videos (MP4, MOV, WEBM, AVI, MKV). Upload progress will display below.</small>
                        </div>

                        <div id="bom3_pendency_progress_wrap" style="display:none; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 12px; margin-bottom:12px;">
                            <div style="display:flex; justify-content:space-between; font-size:12px; font-weight:600; margin-bottom:5px; color:#334155;">
                                <span id="bom3_pendency_progress_label">Uploading...</span>
                                <span id="bom3_pendency_progress_stats">0%</span>
                            </div>
                            <div class="progress" style="height:20px; margin-bottom:6px; border-radius:4px; background:#e2e8f0;">
                                <div id="bom3_pendency_progress_bar" class="progress-bar progress-bar-primary progress-bar-striped active" role="progressbar"
                                    aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"
                                    style="width:0%; min-width:2.5em; line-height:20px; font-weight:700;">
                                    0%
                                </div>
                            </div>
                            <div id="bom3_pendency_upload_msg" style="font-size:12px;"></div>
                            <div id="bom3_pendency_media_preview" class="bom3-preview-strip" style="margin-top:8px;"></div>
                        </div>

                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                            <strong>Short Material Item List</strong>
                            <button type="button" id="btn_add_pendency_row" class="btn btn-xs btn-success">
                                <i class="fa fa-plus"></i> Add Row
                            </button>
                        </div>

                        <table class="table table-bordered table-condensed">
                            <thead>
                                <tr style="background:#f8fafc;">
                                    <th style="width:55%;">Short Material Item <span class="text-danger">*</span></th>
                                    <th style="width:30%;">Qty <span class="text-danger">*</span></th>
                                    <th style="width:15%;" class="text-center">Remove</th>
                                </tr>
                            </thead>
                            <tbody id="bom3_pendency_rows_body">
                                <tr>
                                    <td><input type="text" name="item_name[]" class="form-control input-sm" placeholder="Enter short material item name" required></td>
                                    <td><input type="text" name="qty[]" class="form-control input-sm" placeholder="e.g. 2 Nos" required></td>
                                    <td class="text-center">
                                        <button type="button" class="btn btn-xs btn-danger btn-remove-pendency-row" title="Remove row">
                                            <i class="fa fa-trash-o"></i>
                                        </button>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" id="bom3_pendency_submit_btn" class="btn btn-danger"><i class="fa fa-save"></i> Submit Short Material Request</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if ($can_bom3_query_add) { ?>
    <div class="modal fade" id="bom3QueryModal" tabindex="-1" role="dialog" aria-labelledby="bom3QueryModalTitle">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header bg-danger">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title" id="bom3QueryModalTitle"><i class="fa fa-comment"></i> Add BOM 3 Item Queries (Batch)</h4>
                </div>

                <form id="bom3QueryForm" action="<?= base_url('admin/client/add_bom3_query') ?>" method="post" enctype="multipart/form-data">
                    <div id="bom3_close_confirm_bar" role="alertdialog" aria-labelledby="bom3_close_confirm_title"
                         style="display:none; background:#fff7ed; border-bottom:2px solid #f97316; padding:12px 15px;">
                        <div style="display:flex; align-items:flex-start; justify-content:space-between; gap:12px; flex-wrap:wrap;">
                            <div style="flex:1; min-width:220px;">
                                <div id="bom3_close_confirm_title" style="font-weight:700; color:#9a3412; font-size:13px; margin-bottom:4px;">
                                    <i class="fa fa-exclamation-triangle"></i> Are you sure you want to discard and close?
                                </div>
                                <div id="bom3_close_confirm_desc" style="font-size:12px; color:#7c2d12;">
                                    You have unsaved or unsubmitted query items. Closing now will lose your changes.
                                </div>
                            </div>
                            <div style="display:flex; gap:8px; align-items:center;">
                                <button type="button" id="bom3_confirm_keep_btn" class="btn btn-sm btn-default" style="font-weight:600;">
                                    Keep Editing
                                </button>
                                <button type="button" id="bom3_confirm_discard_btn" class="btn btn-sm btn-danger" style="font-weight:600;">
                                    Yes, Discard &amp; Close
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="modal-body" style="max-height:70vh; overflow-y:auto;">
                        <input type="hidden" name="bom3_dispatch_id" id="bom3_query_dispatch_id">
                        <input type="hidden" name="client_id" value="<?= (int)$client_id ?>">
                        <input type="hidden" name="uploaded_file_name" id="bom3_query_uploaded_file" value="">
                        <input type="hidden" name="queries_json" id="bom3_queries_json_input" value="">

                        <div style="display:flex; align-items:center; justify-content:space-between; gap:10px; flex-wrap:wrap; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:9px 12px; margin-bottom:12px;">
                            <div style="font-size:13px; color:#334155;">
                                BOM 3 Dispatch File: <strong id="bom3_query_filename"></strong>
                            </div>
                            <button type="button" id="bom3_add_new_query_btn" class="btn btn-xs btn-primary" style="font-weight:600; padding:5px 10px;">
                                <i class="fa fa-plus"></i> Add New Query
                            </button>
                        </div>

                        <div id="bom3_saved_queries_wrap" style="margin-bottom:14px;">
                            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:6px;">
                                <span style="font-size:12px; font-weight:700; color:#1e293b; text-transform:uppercase; letter-spacing:0.3px;">
                                    <i class="fa fa-list-alt"></i> Saved Queries Ready to Submit (<span id="bom3_saved_queries_count">0</span>)
                                </span>
                                <span id="bom3_saved_queries_hint" style="font-size:11px; color:#64748b;">
                                    Save each query below, then submit all together.
                                </span>
                            </div>
                            <div id="bom3_saved_queries_empty" style="font-size:12px; color:#64748b; background:#f8fafc; border:1px dashed #cbd5e1; border-radius:6px; padding:10px 12px; text-align:center;">
                                No queries saved yet. Fill the query form below and click <strong>Save Query</strong>.
                            </div>
                            <div id="bom3_saved_queries_list" style="display:none;"></div>
                        </div>

                        <div id="bom3_submit_warning_bar" role="alert" style="display:none; background:#fef2f2; border:1px solid #fecaca; color:#991b1b; border-radius:6px; padding:9px 12px; margin-bottom:12px; font-size:12px; font-weight:600;"></div>

                        <div id="bom3_query_editor_card" style="background:#ffffff; border:1px solid #cbd5e1; border-radius:6px; padding:14px;">
                            <div style="display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid #e2e8f0; padding-bottom:8px; margin-bottom:12px;">
                                <strong id="bom3_query_editor_heading" style="font-size:13px; color:#0f172a;">
                                    <i class="fa fa-plus-circle text-danger"></i> New Query Entry
                                </strong>
                                <span id="bom3_query_editor_mode_badge" class="label label-info" style="display:none;">Editing Saved Entry</span>
                            </div>

                            <div id="bom3_query_form_alert" role="alert" style="display:none; background:#fef2f2; border:1px solid #fecaca; color:#991b1b; border-radius:5px; padding:8px 10px; margin-bottom:10px; font-size:12px;"></div>

                            <div class="form-group">
                                <label for="bom3_query_type">Query Type <span class="text-danger">*</span></label>
                                <select name="query_type" id="bom3_query_type" class="form-control">
                                    <option value="">-- Select Query Type --</option>
                                    <option value="Size Issue — Cut list Error">1. Size Issue — Cut list Error</option>
                                    <option value="Validation Error / Additional Requirement">2. Validation Error / Additional Requirement</option>
                                    <option value="Material missing / damaged">3. Material missing / damaged</option>
                                    <option value="Scratch Issue">4. Scratch Issue</option>
                                </select>
                            </div>

                            <div id="bom3_q_opt1_fields" style="display:none; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 12px; margin-bottom:12px;">
                                <div class="form-group">
                                    <label for="bom3_q_opt1_box_no">Box No <span class="text-danger">*</span></label>
                                    <input type="text" name="box_no" id="bom3_q_opt1_box_no" class="form-control" placeholder="Enter Box No">
                                </div>
                                <div class="row">
                                    <div class="col-sm-6">
                                        <div class="form-group" style="margin-bottom:0;">
                                            <label for="bom3_q_opt1_received_size">Received Size <span class="text-danger">*</span></label>
                                            <input type="text" name="received_size" id="bom3_q_opt1_received_size" class="form-control" placeholder="Enter Received Size">
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="form-group" style="margin-bottom:0;">
                                            <label for="bom3_q_opt1_required_size">Required Size <span class="text-danger">*</span></label>
                                            <input type="text" name="required_size" id="bom3_q_opt1_required_size" class="form-control" placeholder="Enter Required Size">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div id="bom3_q_opt2_fields" style="display:none; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 12px; margin-bottom:12px;">
                                <div class="form-group">
                                    <label for="bom3_q_opt2_box_no_area">Box No or Area <span class="text-danger">*</span></label>
                                    <input type="text" name="box_no_or_area" id="bom3_q_opt2_box_no_area" class="form-control" placeholder="Enter Box No or Area">
                                </div>
                                <div class="form-group">
                                    <label for="bom3_q_opt2_reason">Reason of Requirement <span class="text-danger">*</span></label>
                                    <input type="text" name="reason_of_requirement" id="bom3_q_opt2_reason" class="form-control" placeholder="Enter Reason of Requirement">
                                </div>
                                <div class="form-group" style="margin-bottom:0;">
                                    <label for="bom3_q_opt2_required_size">Required Size <span class="text-danger">*</span></label>
                                    <input type="text" name="required_size" id="bom3_q_opt2_required_size" class="form-control" placeholder="Enter Required Size">
                                </div>
                            </div>

                            <div class="form-group">
                                <label for="bom3_query_remarks">Remark <span class="text-danger">*</span></label>
                                <textarea name="remarks" id="bom3_query_remarks" class="form-control" rows="2" placeholder="Enter remarks..."></textarea>
                            </div>

                            <div class="form-group" style="margin-bottom:8px;">
                                <label for="bom3_query_file_input">Upload File (Image / Video / PDF) <span class="text-danger">*</span></label>
                                <input type="file" id="bom3_query_file_input" class="form-control" accept="image/*,video/*,.pdf,.jpg,.jpeg,.png,.gif,.webp,.mp4,.mov,.webm,.avi,.mkv,.m4v,.3gp">
                                <small class="text-muted">Upload is mandatory for each query entry. Select an Image, Video (MP4, MOV, WEBM, AVI, MKV), or PDF — Save Query enables once upload completes.</small>
                            </div>

                            <div id="bom3_q_upload_progress_wrap" style="display:none; background:#f8fafc; border:1px solid #cbd5e1; border-radius:6px; padding:10px 12px; margin-bottom:10px;">
                                <div style="display:flex; justify-content:space-between; font-size:12px; font-weight:600; margin-bottom:5px; color:#334155;">
                                    <span id="bom3_q_progress_label"><i class="fa fa-spinner fa-spin"></i> Uploading...</span>
                                    <span id="bom3_q_progress_stats">0%</span>
                                </div>
                                <div class="progress" style="height:20px; margin-bottom:6px; border-radius:4px; background:#e2e8f0;">
                                    <div id="bom3_q_progress_bar" class="progress-bar progress-bar-primary progress-bar-striped active" role="progressbar"
                                        aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"
                                        style="width:0%; min-width:2.5em; line-height:20px; font-weight:700;">
                                        0%
                                    </div>
                                </div>
                                <div id="bom3_q_upload_msg" style="font-size:12px;"></div>
                                <div id="bom3_q_media_preview" style="margin-top:8px;"></div>
                            </div>

                            <div style="display:flex; align-items:center; justify-content:flex-end; gap:8px; padding-top:8px; border-top:1px solid #f1f5f9;">
                                <button type="button" id="bom3_cancel_entry_btn" class="btn btn-default btn-sm">
                                    Discard Draft
                                </button>
                                <button type="button" id="bom3_save_query_item_btn" class="btn btn-primary btn-sm" disabled style="font-weight:600;">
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
                            <button type="submit" id="bom3_query_submit_btn" class="btn btn-success" disabled style="font-weight:600;">
                                <i class="fa fa-check-circle"></i> Submit All Queries (0)
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if ($can_bom3_query_add || $can_bom3_query_resolve) { ?>
    <div class="modal fade" id="bom3QueryCommentModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header" style="background:#0f172a; color:#fff;">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close" style="color:#fff;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title"><i class="fa fa-comment-o"></i> Add Comment to BOM 3 Query <span id="bom3_cmt_qcode_title"></span></h4>
                </div>
                <form id="bom3QueryCommentForm" action="<?= base_url('admin/client/add_bom3_query_comment') ?>" method="post" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="query_id" id="bom3_cmt_query_id">
                        <input type="hidden" name="client_id" id="bom3_cmt_client_id" value="<?= (int)$client_id ?>">
                        <input type="hidden" name="comment_media" id="bom3_cmt_media_json" value="">

                        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:9px 12px; margin-bottom:12px; font-size:12.5px;">
                            <strong>Query ID:</strong> <span class="label" style="background:#0f172a; color:#fff;" id="bom3_cmt_qcode_badge">-</span>
                            <span style="margin-left:8px;"><strong>Context:</strong> <span id="bom3_cmt_item_name">-</span></span>
                        </div>

                        <div class="form-group">
                            <label for="bom3_cmt_text">Comment / Note <span class="text-danger">*</span></label>
                            <textarea name="comment_text" id="bom3_cmt_text" class="form-control" rows="3" required placeholder="Enter update or comment..."></textarea>
                        </div>

                        <div class="form-group" style="margin-bottom:8px;">
                            <label for="bom3_cmt_media_input">Attach Proof (Optional — Photo / Video / PDF)</label>
                            <input type="file" id="bom3_cmt_media_input" name="comment_media_files[]" class="form-control" multiple accept="image/*,video/*,.pdf,.jpg,.jpeg,.png,.gif,.webp,.mp4,.mov,.webm,.avi,.mkv,.m4v,.3gp">
                        </div>

                        <div id="bom3_cmt_progress_wrap" style="display:none; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 12px;">
                            <div style="display:flex; justify-content:space-between; font-size:12px; font-weight:600; margin-bottom:5px; color:#334155;">
                                <span id="bom3_cmt_progress_label">Uploading...</span>
                                <span id="bom3_cmt_progress_stats">0%</span>
                            </div>
                            <div class="progress" style="height:20px; margin-bottom:6px; border-radius:4px; background:#e2e8f0;">
                                <div id="bom3_cmt_progress_bar" class="progress-bar progress-bar-primary progress-bar-striped active" role="progressbar"
                                    aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"
                                    style="width:0%; min-width:2.5em; line-height:20px; font-weight:700;">
                                    0%
                                </div>
                            </div>
                            <div id="bom3_cmt_upload_msg" style="font-size:12px;"></div>
                            <div id="bom3_cmt_media_preview" class="bom3-preview-strip" style="margin-top:8px;"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" id="bom3_cmt_submit_btn" class="btn btn-primary">
                            <i class="fa fa-paper-plane"></i> Save Comment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<?php if ($can_bom3_query_resolve) { ?>
    <div class="modal fade" id="bom3QueryResolveModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <div class="modal-header bg-success">
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                    <h4 class="modal-title"><i class="fa fa-check-square-o"></i> Resolve / Re-Dispatch BOM 3 Query <span id="bom3_resolve_qcode_title"></span></h4>
                </div>

                <form id="bom3QueryResolveForm" action="<?= base_url('admin/client/resolve_bom3_query') ?>" method="post" enctype="multipart/form-data">
                    <div class="modal-body">
                        <input type="hidden" name="query_id" id="bom3_resolve_query_id">
                        <input type="hidden" name="client_id" id="bom3_resolve_query_client_id" value="<?= (int)$client_id ?>">
                        <input type="hidden" name="resolve_media" id="bom3_resolve_query_media_json" value="">

                        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 12px; margin-bottom:12px; font-size:12.5px;">
                            <div>
                                <strong>Query ID:</strong> <span class="label" style="background:#0f172a; color:#fff;" id="bom3_resolve_qcode_badge">-</span>
                                <span style="margin-left:8px;"><strong>BOM 3 File:</strong> <span id="bom3_resolve_query_item_name">-</span></span>
                            </div>
                            <div style="margin-top:4px;"><strong>Query Type:</strong> <span class="label label-danger" id="bom3_resolve_query_type_badge">-</span></div>
                            <div style="margin-top:4px; color:#334155;"><strong>Raised Query:</strong> <span id="bom3_resolve_query_raised_text">-</span></div>
                        </div>

                        <div class="form-group">
                            <label>Resolution Decision <span class="text-danger">*</span></label>
                            <div style="display:flex; flex-direction:column; gap:8px;">
                                <label style="display:flex; align-items:flex-start; gap:8px; background:#f0fdf4; border:1px solid #86efac; border-radius:6px; padding:9px 11px; cursor:pointer; font-weight:normal;">
                                    <input type="radio" name="resolution_action" id="bom3_res_act_resolve" value="resolve" checked style="margin-top:2px;">
                                    <div>
                                        <strong style="color:#166534;">Final Resolve (Close Query)</strong>
                                        <div class="text-muted" style="font-size:11.5px;">Mark this BOM 3 query permanently Resolved with your final comment and optional proof.</div>
                                    </div>
                                </label>
                                <label id="bom3_res_act_rd_label" style="display:flex; align-items:flex-start; gap:8px; background:#faf5ff; border:1px solid #d8b4fe; border-radius:6px; padding:9px 11px; cursor:pointer; font-weight:normal;">
                                    <input type="radio" name="resolution_action" id="bom3_res_act_redispatch" value="redispatch" style="margin-top:2px;">
                                    <div>
                                        <strong style="color:#6b21a8;"><i class="fa fa-repeat"></i> Not Resolved — Initiate Re-Dispatch</strong>
                                        <div class="text-muted" style="font-size:11.5px;">Mark Re-Dispatch Required so a replacement dispatch file runs through Step 1 → Step 2 → Step 3 → Step 4.</div>
                                    </div>
                                </label>
                            </div>
                            <div id="bom3_resolve_active_rd_warn" class="alert alert-info" style="display:none; margin-top:8px; margin-bottom:0; padding:7px 10px; font-size:11.5px;"></div>
                        </div>

                        <div class="form-group">
                            <label for="bom3_resolve_query_remarks">Comment / Remarks <span class="text-danger">*</span></label>
                            <textarea name="resolve_remarks" id="bom3_resolve_query_remarks" class="form-control" rows="3" required placeholder="Enter comment or resolution remarks..."></textarea>
                        </div>

                        <div class="form-group" style="margin-bottom:8px;">
                            <label for="bom3_resolve_query_media_input">Upload Proof Media (Optional — Photo / Video / PDF)</label>
                            <input type="file" id="bom3_resolve_query_media_input" name="resolve_media_files[]" class="form-control" multiple accept="image/*,video/*,.pdf,.jpg,.jpeg,.png,.gif,.webp,.mp4,.mov,.webm,.avi,.mkv,.m4v,.3gp">
                            <small class="text-muted">You can attach Photo, Video, or PDF proof if available. Submit enables once upload completes.</small>
                        </div>

                        <div id="bom3_resolve_query_progress_wrap" style="display:none; background:#f8fafc; border:1px solid #e2e8f0; border-radius:6px; padding:10px 12px;">
                            <div style="display:flex; justify-content:space-between; font-size:12px; font-weight:600; margin-bottom:5px; color:#334155;">
                                <span id="bom3_resolve_query_progress_label">Uploading...</span>
                                <span id="bom3_resolve_query_progress_stats">0%</span>
                            </div>
                            <div class="progress" style="height:20px; margin-bottom:6px; border-radius:4px; background:#e2e8f0;">
                                <div id="bom3_resolve_query_progress_bar" class="progress-bar progress-bar-primary progress-bar-striped active" role="progressbar"
                                    aria-valuenow="0" aria-valuemin="0" aria-valuemax="100"
                                    style="width:0%; min-width:2.5em; line-height:20px; font-weight:700;">
                                    0%
                                </div>
                            </div>
                            <div id="bom3_resolve_query_upload_msg" style="font-size:12px;"></div>
                            <div id="bom3_resolve_query_media_preview" class="bom3-preview-strip" style="margin-top:8px;"></div>
                        </div>
                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                        <button type="submit" id="bom3_resolve_query_submit_btn" class="btn btn-success">
                            <i class="fa fa-check-circle"></i> Mark Final Resolved
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php } ?>

<div class="modal fade" id="bom3PreviewModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
                <h4 class="modal-title">BOM 3 Dispatch Preview</h4>
            </div>
            <div class="modal-body text-center" id="bom3PreviewContent"></div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        function bindMediaPreview(inputSelector, containerSelector) {
            $(inputSelector).on('change', function() {
                var $container = $(containerSelector);
                var existingUrls = $container.data('objectUrls') || [];
                existingUrls.forEach(function(u) {
                    try { URL.revokeObjectURL(u); } catch (e) {}
                });
                $container.data('objectUrls', []);
                $container.empty();

                var files = this.files;
                if (!files || !files.length) return;
                var newUrls = [];
                Array.prototype.forEach.call(files, function(file) {
                    var fname = file.name || '';
                    var isVid = (file.type && file.type.indexOf('video/') === 0) || /\.(mp4|mov|webm|avi|mkv|m4v|3gp)$/i.test(fname);
                    var isImg = (file.type && file.type.indexOf('image/') === 0) || /\.(jpe?g|png|gif|webp)$/i.test(fname);
                    if (isVid) {
                        var objUrl = URL.createObjectURL(file);
                        newUrls.push(objUrl);
                        $container.append(
                            $('<div>').css({
                                display: 'inline-block',
                                textAlign: 'center'
                            })
                            .append($('<video controls muted>').attr('src', objUrl))
                            .append($('<div style="font-size:10px; max-width:115px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">').text(fname))
                        );
                    } else if (isImg) {
                        var reader = new FileReader();
                        reader.onload = function(ev) {
                            $container.append($('<img>').attr('src', ev.target.result).attr('title', fname));
                        };
                        reader.readAsDataURL(file);
                    }
                });
                $container.data('objectUrls', newUrls);
            });
        }

        bindMediaPreview('#bom3_box_photos', '#bom3_box_preview');
        bindMediaPreview('#bom3_field_photos', '#bom3_field_preview');

        $(document).on('click', '.btn-bom3-select-redispatch', function() {
            var qid = $(this).data('query-id');
            var qcode = $(this).data('qcode') || '';
            var bomId = $(this).data('bom-id') || '';
            var origFile = $(this).data('orig-file') || '';

            $('#bom3_parent_query_id').val(qid);
            $('#bom3_rd_banner_qcode').text(qcode);
            $('#bom3_rd_banner_orig').text(origFile ? ('(Original: ' + origFile + ')') : '');
            $('#bom3_redispatch_active_banner').show();
            $('#bom3_bom_req_star').hide();
            if (bomId && $('#bom3_bom_id option[value="' + bomId + '"]').length) {
                $('#bom3_bom_id').val(bomId);
            }
            $('#bom3_upload_submit_btn').prop('disabled', false);
            $('#bom3_upload_submit_label').text('Submit Re-Dispatch (' + qcode + ')');

            $('html, body').animate({ scrollTop: Math.max(0, $('#bom3UploadForm').offset().top - 90) }, 300);
            $('#bom3_no_of_box').focus();
        });

        $('#bom3_cancel_redispatch_mode').on('click', function() {
            $('#bom3_parent_query_id').val('');
            $('#bom3_redispatch_active_banner').hide();
            $('#bom3_bom_req_star').show();
            $('#bom3_upload_submit_label').text('Submit BOM 3 Dispatch');
            <?php if (!$is_bom3_full_paid || empty($client_bom3_files)) { ?>
            $('#bom3_upload_submit_btn').prop('disabled', true);
            <?php } ?>
        });

        $('#bom3UploadForm').on('submit', function(e) {
            var parentQueryVal = $.trim($('#bom3_parent_query_id').val() || '');
            var bomIdVal = $.trim($('#bom3_bom_id').val());
            var fileVal = $.trim($('#bom3_pdf_file').val());
            var boxVal = $.trim($('#bom3_no_of_box').val());
            if (!parentQueryVal && !bomIdVal) {
                e.preventDefault();
                alert('Please select a BOM 3 File.');
                $('#bom3_bom_id').focus();
                return false;
            }
            if (!fileVal) {
                e.preventDefault();
                alert('Please upload a PDF, JPG, JPEG, or PNG file.');
                $('#bom3_pdf_file').focus();
                return false;
            }
            if (!/\.(pdf|jpe?g|png)$/i.test(fileVal)) {
                e.preventDefault();
                alert('Only PDF, JPG, JPEG, or PNG files are allowed.');
                return false;
            }
            if (!boxVal) {
                e.preventDefault();
                alert('Please enter No of Packets.');
                $('#bom3_no_of_box').focus();
                return false;
            }
        });

        var rejectUploadXhr = null;

        function formatBytes(bytes) {
            if (!bytes || bytes <= 0) return '0 B';
            if (bytes < 1024) return bytes + ' B';
            if (bytes < 1048576) return (bytes / 1024).toFixed(1) + ' KB';
            return (bytes / 1048576).toFixed(2) + ' MB';
        }

        function resetRejectModalState() {
            if (rejectUploadXhr && rejectUploadXhr.readyState !== 4) {
                rejectUploadXhr.abort();
            }
            rejectUploadXhr = null;
            $('#bom3_reject_remark').val('');
            $('#bom3_reject_media_input').val('');
            $('#bom3_reject_media_json').val('');
            $('#bom3_reject_media_preview').empty();
            $('#bom3_reject_upload_msg').empty();
            $('#bom3_reject_progress_wrap').hide();
            $('#bom3_reject_progress_bar')
                .removeClass('progress-bar-success progress-bar-danger')
                .addClass('progress-bar-primary progress-bar-striped active')
                .css('width', '0%')
                .attr('aria-valuenow', 0)
                .text('0%');
            $('#bom3_reject_progress_label').text('Uploading...');
            $('#bom3_reject_progress_stats').text('0%');
            $('#bom3_reject_submit_btn').prop('disabled', true);
        }

        $(document).on('click', '.btn-bom3-reject', function() {
            resetRejectModalState();
            $('#bom3_reject_dispatch_id').val($(this).data('id'));
            $('#bom3_reject_filename').text($(this).data('filename'));
            $('#bom3RejectModal').modal('show');
        });

        $('#bom3RejectModal').on('hidden.bs.modal', function() {
            if (rejectUploadXhr && rejectUploadXhr.readyState !== 4) {
                rejectUploadXhr.abort();
            }
            rejectUploadXhr = null;
        });

        $('#bom3_reject_media_input').on('change', function() {
            var files = this.files;
            if (rejectUploadXhr && rejectUploadXhr.readyState !== 4) {
                rejectUploadXhr.abort();
            }
            $('#bom3_reject_media_json').val('');
            $('#bom3_reject_media_preview').empty();
            $('#bom3_reject_upload_msg').empty();
            $('#bom3_reject_submit_btn').prop('disabled', true);

            if (!files || !files.length) {
                $('#bom3_reject_progress_wrap').hide();
                return;
            }

            var allowedRegex = /\.(jpg|jpeg|png|gif|webp|mp4|mov|webm|avi|mkv|m4v|3gp)$/i;
            for (var i = 0; i < files.length; i++) {
                if (!allowedRegex.test(files[i].name)) {
                    alert('Invalid file type ("' + files[i].name + '"). Only Image (JPG, PNG, WEBP, GIF) or Video (MP4, MOV, WEBM, AVI, MKV) files are allowed.');
                    $(this).val('');
                    $('#bom3_reject_progress_wrap').hide();
                    return;
                }
            }

            var formData = new FormData();
            formData.append('client_id', '<?= (int) $client_id ?>');
            formData.append('dispatch_id', $('#bom3_reject_dispatch_id').val());
            for (var j = 0; j < files.length; j++) {
                formData.append('reject_media[]', files[j]);
            }

            $('#bom3_reject_progress_wrap').show();
            $('#bom3_reject_progress_label').html('<i class="fa fa-spinner fa-spin"></i> Uploading file...');
            $('#bom3_reject_progress_stats').text('0%');
            $('#bom3_reject_progress_bar')
                .removeClass('progress-bar-success progress-bar-danger')
                .addClass('progress-bar-primary progress-bar-striped active')
                .css('width', '0%')
                .attr('aria-valuenow', 0)
                .text('0%');

            rejectUploadXhr = $.ajax({
                url: '<?= base_url('admin/client/bom3_upload_reject_media') ?>',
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
                                $('#bom3_reject_progress_bar')
                                    .css('width', pct + '%')
                                    .attr('aria-valuenow', pct)
                                    .text(pct + '%');
                                $('#bom3_reject_progress_stats').text(pct + '% (' + formatBytes(evt.loaded) + ' / ' + formatBytes(evt.total) + ')');
                                if (pct >= 99) {
                                    $('#bom3_reject_progress_label').html('<i class="fa fa-spinner fa-spin"></i> Finalizing upload...');
                                }
                            }
                        }, false);
                    }
                    return xhr;
                },
                success: function(resp) {
                    if (resp && resp.status === 'success' && $.isArray(resp.files) && resp.files.length) {
                        $('#bom3_reject_media_json').val(JSON.stringify(resp.files));
                        $('#bom3_reject_progress_bar')
                            .removeClass('progress-bar-primary progress-bar-danger active')
                            .addClass('progress-bar-success')
                            .css('width', '100%')
                            .attr('aria-valuenow', 100)
                            .text('100%');
                        $('#bom3_reject_progress_label').html('<i class="fa fa-check-circle text-success"></i> Upload Complete');
                        $('#bom3_reject_progress_stats').text('100% Confirmed');
                        $('#bom3_reject_upload_msg').html('<span class="text-success" style="font-weight:600;"><i class="fa fa-check-circle"></i> File uploaded successfully! You can now click Reject File.</span>');

                        var $preview = $('#bom3_reject_media_preview').empty();
                        resp.files.forEach(function(f) {
                            var fileUrl = '<?= rtrim(base_url(), '/') . '/' ?>' + f.path;
                            if (f.is_video) {
                                $preview.append(
                                    $('<div>').css({
                                        display: 'inline-block',
                                        marginRight: '6px',
                                        textAlign: 'center'
                                    })
                                    .append($('<video controls muted>').attr('src', fileUrl).css({
                                        width: '130px',
                                        height: '76px',
                                        borderRadius: '4px',
                                        border: '1px solid #cbd5e1',
                                        background: '#000'
                                    }))
                                    .append($('<div style="font-size:10px; max-width:130px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">').text(f.fileName))
                                );
                            } else {
                                $preview.append(
                                    $('<img>').attr('src', fileUrl).attr('title', f.fileName)
                                );
                            }
                        });

                        $('#bom3_reject_submit_btn').prop('disabled', false);
                    } else {
                        var errMsg = (resp && resp.message) ? resp.message : 'Upload failed on server.';
                        $('#bom3_reject_progress_bar')
                            .removeClass('progress-bar-primary active')
                            .addClass('progress-bar-danger')
                            .text('Failed');
                        $('#bom3_reject_progress_label').html('<i class="fa fa-exclamation-triangle text-danger"></i> Upload Failed');
                        $('#bom3_reject_upload_msg').html('<span class="text-danger">' + $('<div>').text(errMsg).html() + '</span>');
                    }
                },
                error: function(jqXHR, textStatus) {
                    if (textStatus === 'abort') return;
                    var msg = 'Upload failed. Please try again.';
                    if (jqXHR && jqXHR.responseJSON && jqXHR.responseJSON.message) {
                        msg = jqXHR.responseJSON.message;
                    }
                    $('#bom3_reject_progress_bar')
                        .removeClass('progress-bar-primary active')
                        .addClass('progress-bar-danger')
                        .text('Error');
                    $('#bom3_reject_progress_label').html('<i class="fa fa-exclamation-triangle text-danger"></i> Upload Error');
                    $('#bom3_reject_upload_msg').html('<span class="text-danger">' + $('<div>').text(msg).html() + '</span>');
                }
            });
        });

        $('#bom3RejectForm').on('submit', function(e) {
            if (!$.trim($('#bom3_reject_media_json').val())) {
                e.preventDefault();
                alert('Please upload an image or video file and wait until upload completes before clicking Reject File.');
                return false;
            }
            if (!$.trim($('#bom3_reject_remark').val())) {
                e.preventDefault();
                alert('Please enter Rejection Reason.');
                $('#bom3_reject_remark').focus();
                return false;
            }
        });

        $(document).on('click', '.btn-bom3-field-check', function() {
            $('#bom3_field_dispatch_id').val($(this).data('id'));
            $('#bom3_field_filename').text($(this).data('filename'));
            $('#bom3_field_photos').val('');
            $('#bom3_field_preview').empty();
            $('#bom3FieldDispatchModal').modal('show');
        });

        $(document).on('click', '.btn-bom3-receive', function() {
            $('#bom3_receive_dispatch_id').val($(this).data('id'));
            $('#bom3_receive_filename').text($(this).data('filename'));
            $('#bom3ReceiveModal').modal('show');
        });

        var pendencyUploadXhr = null;
        var pendencyIsUploading = false;

        function resetPendencyModalMediaState() {
            if (pendencyUploadXhr && pendencyUploadXhr.readyState !== 4) {
                pendencyUploadXhr.abort();
            }
            pendencyUploadXhr = null;
            pendencyIsUploading = false;
            $('#bom3_pendency_remark').val('');
            $('#bom3_pendency_media_input').val('');
            $('#bom3_pendency_media_json').val('');
            $('#bom3_pendency_media_preview').empty();
            $('#bom3_pendency_upload_msg').empty();
            $('#bom3_pendency_progress_wrap').hide();
            $('#bom3_pendency_progress_bar')
                .removeClass('progress-bar-success progress-bar-danger')
                .addClass('progress-bar-primary progress-bar-striped active')
                .css('width', '0%')
                .attr('aria-valuenow', 0)
                .text('0%');
            $('#bom3_pendency_progress_label').text('Uploading...');
            $('#bom3_pendency_progress_stats').text('0%');
            $('#bom3_pendency_submit_btn').prop('disabled', false);
        }

        function createPendencyRowHtml() {
            return '<tr>' +
                '<td><input type="text" name="item_name[]" class="form-control input-sm" placeholder="Enter short material item name" required></td>' +
                '<td><input type="text" name="qty[]" class="form-control input-sm" placeholder="e.g. 2 Nos" required></td>' +
                '<td class="text-center"><button type="button" class="btn btn-xs btn-danger btn-remove-pendency-row" title="Remove row"><i class="fa fa-trash-o"></i></button></td>' +
                '</tr>';
        }

        $(document).on('click', '.btn-bom3-pendency', function() {
            resetPendencyModalMediaState();
            $('#bom3_pendency_dispatch_id').val($(this).data('id'));
            $('#bom3_pendency_filename').text($(this).data('filename'));
            $('#bom3_pendency_rows_body').html(createPendencyRowHtml());
            $('#bom3PendencyModal').modal('show');
        });

        $('#bom3PendencyModal').on('hidden.bs.modal', function() {
            if (pendencyUploadXhr && pendencyUploadXhr.readyState !== 4) {
                pendencyUploadXhr.abort();
            }
            pendencyUploadXhr = null;
            pendencyIsUploading = false;
            $('#bom3_pendency_submit_btn').prop('disabled', false);
        });

        $('#bom3_pendency_media_input').on('change', function() {
            var files = this.files;
            if (pendencyUploadXhr && pendencyUploadXhr.readyState !== 4) {
                pendencyUploadXhr.abort();
            }
            $('#bom3_pendency_media_json').val('');
            $('#bom3_pendency_media_preview').empty();
            $('#bom3_pendency_upload_msg').empty();

            if (!files || !files.length) {
                pendencyIsUploading = false;
                $('#bom3_pendency_progress_wrap').hide();
                $('#bom3_pendency_submit_btn').prop('disabled', false);
                return;
            }

            var allowedRegex = /\.(jpg|jpeg|png|gif|webp|mp4|mov|webm|avi|mkv|m4v|3gp)$/i;
            for (var i = 0; i < files.length; i++) {
                if (!allowedRegex.test(files[i].name)) {
                    alert('Invalid file type ("' + files[i].name + '"). Only Photo (JPG, PNG, WEBP, GIF) or Video (MP4, MOV, WEBM, AVI, MKV) files are allowed.');
                    $(this).val('');
                    pendencyIsUploading = false;
                    $('#bom3_pendency_progress_wrap').hide();
                    $('#bom3_pendency_submit_btn').prop('disabled', false);
                    return;
                }
            }

            var formData = new FormData();
            formData.append('client_id', '<?= (int) $client_id ?>');
            formData.append('dispatch_id', $('#bom3_pendency_dispatch_id').val());
            for (var j = 0; j < files.length; j++) {
                formData.append('pendency_media[]', files[j]);
            }

            pendencyIsUploading = true;
            $('#bom3_pendency_submit_btn').prop('disabled', true);
            $('#bom3_pendency_progress_wrap').show();
            $('#bom3_pendency_progress_label').html('<i class="fa fa-spinner fa-spin"></i> Uploading file(s)...');
            $('#bom3_pendency_progress_stats').text('0%');
            $('#bom3_pendency_progress_bar')
                .removeClass('progress-bar-success progress-bar-danger')
                .addClass('progress-bar-primary progress-bar-striped active')
                .css('width', '0%')
                .attr('aria-valuenow', 0)
                .text('0%');

            pendencyUploadXhr = $.ajax({
                url: '<?= base_url('admin/client/bom3_upload_pendency_media') ?>',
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
                                $('#bom3_pendency_progress_bar')
                                    .css('width', pct + '%')
                                    .attr('aria-valuenow', pct)
                                    .text(pct + '%');
                                $('#bom3_pendency_progress_stats').text(pct + '% (' + formatBytes(evt.loaded) + ' / ' + formatBytes(evt.total) + ')');
                                if (pct >= 99) {
                                    $('#bom3_pendency_progress_label').html('<i class="fa fa-spinner fa-spin"></i> Finalizing upload...');
                                }
                            }
                        }, false);
                    }
                    return xhr;
                },
                success: function(resp) {
                    pendencyIsUploading = false;
                    $('#bom3_pendency_submit_btn').prop('disabled', false);
                    if (resp && resp.status === 'success' && $.isArray(resp.files) && resp.files.length) {
                        $('#bom3_pendency_media_json').val(JSON.stringify(resp.files));
                        $('#bom3_pendency_progress_bar')
                            .removeClass('progress-bar-primary progress-bar-danger active')
                            .addClass('progress-bar-success')
                            .css('width', '100%')
                            .attr('aria-valuenow', 100)
                            .text('100%');
                        $('#bom3_pendency_progress_label').html('<i class="fa fa-check-circle text-success"></i> Upload Complete');
                        $('#bom3_pendency_progress_stats').text('100% Confirmed');
                        $('#bom3_pendency_upload_msg').html('<span class="text-success" style="font-weight:600;"><i class="fa fa-check-circle"></i> File(s) uploaded successfully!</span>');

                        var $preview = $('#bom3_pendency_media_preview').empty();
                        resp.files.forEach(function(f) {
                            var fileUrl = '<?= rtrim(base_url(), '/') . '/' ?>' + f.path;
                            if (f.is_video) {
                                $preview.append(
                                    $('<div>').css({
                                        display: 'inline-block',
                                        marginRight: '6px',
                                        textAlign: 'center'
                                    })
                                    .append($('<video controls muted>').attr('src', fileUrl).css({
                                        width: '130px',
                                        height: '76px',
                                        borderRadius: '4px',
                                        border: '1px solid #cbd5e1',
                                        background: '#000'
                                    }))
                                    .append($('<div style="font-size:10px; max-width:130px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">').text(f.fileName))
                                );
                            } else {
                                $preview.append(
                                    $('<img>').attr('src', fileUrl).attr('title', f.fileName)
                                );
                            }
                        });
                    } else {
                        var errMsg = (resp && resp.message) ? resp.message : 'Upload failed on server.';
                        $('#bom3_pendency_progress_bar')
                            .removeClass('progress-bar-primary active')
                            .addClass('progress-bar-danger')
                            .text('Failed');
                        $('#bom3_pendency_progress_label').html('<i class="fa fa-exclamation-triangle text-danger"></i> Upload Failed');
                        $('#bom3_pendency_upload_msg').html('<span class="text-danger">' + $('<div>').text(errMsg).html() + '</span>');
                    }
                },
                error: function(jqXHR, textStatus) {
                    pendencyIsUploading = false;
                    $('#bom3_pendency_submit_btn').prop('disabled', false);
                    if (textStatus === 'abort') return;
                    var msg = 'Upload failed. Please try again.';
                    if (jqXHR && jqXHR.responseJSON && jqXHR.responseJSON.message) {
                        msg = jqXHR.responseJSON.message;
                    }
                    $('#bom3_pendency_progress_bar')
                        .removeClass('progress-bar-primary active')
                        .addClass('progress-bar-danger')
                        .text('Error');
                    $('#bom3_pendency_progress_label').html('<i class="fa fa-exclamation-triangle text-danger"></i> Upload Error');
                    $('#bom3_pendency_upload_msg').html('<span class="text-danger">' + $('<div>').text(msg).html() + '</span>');
                }
            });
        });

        $('#bom3PendencyForm').on('submit', function(e) {
            if (pendencyIsUploading) {
                e.preventDefault();
                alert('Please wait until the file upload finishes before submitting.');
                return false;
            }
        });

        $('#btn_add_pendency_row').on('click', function() {
            $('#bom3_pendency_rows_body').append(createPendencyRowHtml());
        });

        $(document).on('click', '.btn-remove-pendency-row', function() {
            if ($('#bom3_pendency_rows_body tr').length > 1) {
                $(this).closest('tr').remove();
            } else {
                $(this).closest('tr').find('input').val('');
            }
        });

        $(document).on('click', '.bom3-preview-trigger', function() {
            var path = $(this).data('path');
            var type = $(this).data('type');
            var html = '';
            if (type === 'image') {
                html = '<img src="' + path + '" style="max-width:100%; max-height:75vh; border-radius:4px;">';
            } else if (type === 'video') {
                html = '<video src="' + path + '" controls autoplay style="max-width:100%; max-height:72vh; border-radius:4px; background:#000;"></video>';
            } else {
                html = '<iframe src="' + path + '" style="width:100%; height:72vh; border:none;"></iframe>';
            }
            $('#bom3PreviewContent').html(html);
            $('#bom3PreviewModal').modal('show');
        });

        $('#bom3PreviewModal').on('hidden.bs.modal', function() {
            $('#bom3PreviewContent').empty();
        });

        // BOM 3 Raise Item Query Modal (Batch multi-query + Unsaved Close Guard)
        var bom3QueryUploadXhr = null;
        var bom3QueryIsUploading = false;
        var bom3SavedQueries = [];
        var bom3EditingQueryIndex = -1;
        var bom3QueryEditorOpen = true;
        var bom3CurrentUploadMeta = null;
        var bom3ForceCloseQueryModal = false;
        var bom3SubmittingBatch = false;

        function escBom3Html(str) {
            return $('<div>').text(str == null ? '' : String(str)).html();
        }

        function hasBom3UnsavedDraft() {
            if (!bom3QueryEditorOpen) {
                return false;
            }
            return Boolean(
                bom3QueryIsUploading ||
                $.trim($('#bom3_query_type').val() || '') !== '' ||
                $.trim($('#bom3_q_opt1_box_no').val() || '') !== '' ||
                $.trim($('#bom3_q_opt1_received_size').val() || '') !== '' ||
                $.trim($('#bom3_q_opt1_required_size').val() || '') !== '' ||
                $.trim($('#bom3_q_opt2_box_no_area').val() || '') !== '' ||
                $.trim($('#bom3_q_opt2_reason').val() || '') !== '' ||
                $.trim($('#bom3_q_opt2_required_size').val() || '') !== '' ||
                $.trim($('#bom3_query_remarks').val() || '') !== '' ||
                $.trim($('#bom3_query_uploaded_file').val() || '') !== ''
            );
        }

        function updateBom3QueryUiState() {
            var qType = $.trim($('#bom3_query_type').val() || '');
            var uploadedFile = $.trim($('#bom3_query_uploaded_file').val() || '');
            var canSaveEntry = (!bom3QueryIsUploading && qType !== '' && uploadedFile !== '');
            $('#bom3_save_query_item_btn').prop('disabled', !canSaveEntry);

            var totalSaved = bom3SavedQueries.length;
            $('#bom3_saved_queries_count').text(totalSaved);
            $('#bom3_query_submit_btn')
                .prop('disabled', bom3SubmittingBatch || totalSaved === 0 || bom3QueryIsUploading)
                .html('<i class="fa fa-check-circle"></i> ' + (bom3SubmittingBatch ? 'Submitting...' : ('Submit All Queries (' + totalSaved + ')')));
        }

        function renderBom3SavedQueriesList() {
            var $list = $('#bom3_saved_queries_list');
            var $empty = $('#bom3_saved_queries_empty');
            $list.empty();

            if (!bom3SavedQueries.length) {
                $list.hide();
                $empty.show();
                updateBom3QueryUiState();
                return;
            }

            $empty.hide();
            $list.show();

            $.each(bom3SavedQueries, function(idx, item) {
                var detailsHtml = '';
                if (item.query_type === 'Size Issue — Cut list Error') {
                    detailsHtml = '<span class="label label-warning" style="margin-right:4px;">Box: ' + escBom3Html(item.box_no) + '</span>' +
                                  '<span class="label label-default" style="margin-right:4px;">Rec: ' + escBom3Html(item.received_size) + '</span>' +
                                  '<span class="label label-info">Req: ' + escBom3Html(item.required_size) + '</span>';
                } else if (item.query_type === 'Validation Error / Additional Requirement') {
                    detailsHtml = '<span class="label label-warning" style="margin-right:4px;">Box/Area: ' + escBom3Html(item.box_no_or_area) + '</span>' +
                                  '<span class="label label-default" style="margin-right:4px;">Reason: ' + escBom3Html(item.reason_of_requirement) + '</span>' +
                                  '<span class="label label-info">Req: ' + escBom3Html(item.required_size) + '</span>';
                }

                var fileTag = '<span style="font-size:11px; color:#0f766e;"><i class="fa fa-paperclip"></i> ' + escBom3Html(item.orig_name || item.uploaded_file_name) + '</span>';
                if (item.file_url) {
                    fileTag = '<a href="' + escBom3Html(item.file_url) + '" target="_blank" style="font-size:11px; font-weight:600;"><i class="fa fa-paperclip"></i> ' + escBom3Html(item.orig_name || item.uploaded_file_name) + '</a>';
                }

                var isEditingThis = (bom3EditingQueryIndex === idx);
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
                $left.append('<div style="font-weight:700; font-size:12px; color:#0f172a; margin-bottom:3px;">#' + (idx + 1) + ' — ' + escBom3Html(item.query_type) + '</div>');
                if (detailsHtml) {
                    $left.append('<div style="margin-bottom:4px;">' + detailsHtml + '</div>');
                }
                $left.append('<div style="font-size:12px; color:#475569; margin-bottom:3px; word-break:break-word;"><strong>Remark:</strong> ' + escBom3Html(item.remarks) + '</div>');
                $left.append('<div>' + fileTag + '</div>');

                var $actions = $('<div style="display:flex; gap:5px; flex-shrink:0;">');
                $actions.append(
                    $('<button type="button" class="btn btn-xs btn-default btn-bom3-edit-saved-query" title="Edit query"><i class="fa fa-pencil"></i> Edit</button>').data('idx', idx)
                );
                $actions.append(
                    $('<button type="button" class="btn btn-xs btn-danger btn-bom3-remove-saved-query" title="Remove query"><i class="fa fa-trash"></i></button>').data('idx', idx)
                );

                $card.append($left, $actions);
                $list.append($card);
            });

            updateBom3QueryUiState();
        }

        function resetBom3QueryEditor() {
            if (bom3QueryUploadXhr && bom3QueryUploadXhr.readyState !== 4) {
                bom3QueryUploadXhr.abort();
            }
            bom3QueryUploadXhr = null;
            bom3QueryIsUploading = false;
            bom3CurrentUploadMeta = null;
            bom3EditingQueryIndex = -1;
            $('#bom3_query_form_alert').hide().empty();
            $('#bom3_submit_warning_bar').hide().empty();
            $('#bom3_query_type').val('');
            $('#bom3_q_opt1_fields, #bom3_q_opt2_fields').hide();
            $('#bom3_q_opt1_box_no, #bom3_q_opt1_received_size, #bom3_q_opt1_required_size, #bom3_q_opt2_box_no_area, #bom3_q_opt2_reason, #bom3_q_opt2_required_size')
                .val('').prop('disabled', true);
            $('#bom3_query_remarks').val('');
            $('#bom3_query_file_input').val('');
            $('#bom3_query_uploaded_file').val('');
            $('#bom3_q_upload_progress_wrap').hide();
            $('#bom3_q_progress_bar')
                .removeClass('progress-bar-success progress-bar-danger')
                .addClass('progress-bar-primary progress-bar-striped active')
                .css('width', '0%').attr('aria-valuenow', 0).text('0%');
            $('#bom3_q_progress_label').html('<i class="fa fa-spinner fa-spin"></i> Uploading...');
            $('#bom3_q_progress_stats').text('0%');
            $('#bom3_q_upload_msg').empty();
            $('#bom3_q_media_preview').empty();
            $('#bom3_query_editor_heading').html('<i class="fa fa-plus-circle text-danger"></i> Query Entry #' + (bom3SavedQueries.length + 1));
            $('#bom3_query_editor_mode_badge').hide();
            $('#bom3_save_query_item_btn').html('<i class="fa fa-save"></i> Save Query');
            updateBom3QueryUiState();
        }

        function setBom3QueryEditorVisible(visible) {
            bom3QueryEditorOpen = Boolean(visible);
            if (visible) {
                $('#bom3_query_editor_card').stop(true, true).show();
            } else {
                $('#bom3_query_editor_card').stop(true, true).hide();
            }
            updateBom3QueryUiState();
        }

        function resetBom3QueryModal() {
            bom3SavedQueries = [];
            bom3SubmittingBatch = false;
            bom3ForceCloseQueryModal = false;
            $('#bom3_close_confirm_bar').hide();
            $('#bom3_queries_json_input').val('');
            resetBom3QueryEditor();
            renderBom3SavedQueriesList();
            setBom3QueryEditorVisible(true);
        }

        $(document).on('click', '.btn-bom3-add-query', function() {
            resetBom3QueryModal();
            $('#bom3_query_dispatch_id').val($(this).data('id'));
            $('#bom3_query_filename').text($(this).data('filename'));
            $('#bom3QueryModal').modal('show');
        });

        $('#bom3_add_new_query_btn').on('click', function() {
            $('#bom3_close_confirm_bar').hide();
            $('#bom3_submit_warning_bar').hide().empty();
            if (bom3QueryEditorOpen && hasBom3UnsavedDraft()) {
                $('#bom3_query_form_alert').text('Please click "Save Query" or "Discard Draft" on the current query entry before adding another query.').show();
                return;
            }
            resetBom3QueryEditor();
            setBom3QueryEditorVisible(true);
            $('#bom3_query_type').trigger('focus');
        });

        $('#bom3_cancel_entry_btn').on('click', function() {
            resetBom3QueryEditor();
            if (bom3SavedQueries.length > 0) {
                setBom3QueryEditorVisible(false);
            } else {
                setBom3QueryEditorVisible(true);
            }
            renderBom3SavedQueriesList();
        });

        $('#bom3_query_type').on('change', function() {
            var val = $(this).val();
            $('#bom3_query_form_alert').hide().empty();
            $('#bom3_q_opt1_fields, #bom3_q_opt2_fields').hide();
            $('#bom3_q_opt1_box_no, #bom3_q_opt1_received_size, #bom3_q_opt1_required_size, #bom3_q_opt2_box_no_area, #bom3_q_opt2_reason, #bom3_q_opt2_required_size')
                .prop('disabled', true);

            if (val === 'Size Issue — Cut list Error') {
                $('#bom3_q_opt1_fields').show();
                $('#bom3_q_opt1_box_no, #bom3_q_opt1_received_size, #bom3_q_opt1_required_size')
                    .prop('disabled', false);
            } else if (val === 'Validation Error / Additional Requirement') {
                $('#bom3_q_opt2_fields').show();
                $('#bom3_q_opt2_box_no_area, #bom3_q_opt2_reason, #bom3_q_opt2_required_size')
                    .prop('disabled', false);
            }
            updateBom3QueryUiState();
        });

        $('#bom3_query_file_input').on('change', function() {
            var file = this.files && this.files[0];
            if (bom3QueryUploadXhr && bom3QueryUploadXhr.readyState !== 4) {
                bom3QueryUploadXhr.abort();
            }
            $('#bom3_query_uploaded_file').val('');
            bom3CurrentUploadMeta = null;
            $('#bom3_query_form_alert').hide().empty();
            $('#bom3_q_media_preview').empty();
            $('#bom3_q_upload_msg').empty();

            if (!file) {
                bom3QueryIsUploading = false;
                $('#bom3_q_upload_progress_wrap').hide();
                updateBom3QueryUiState();
                return;
            }

            var allowedRegex = /\.(jpg|jpeg|png|gif|webp|pdf|mp4|mov|webm|avi|mkv|m4v|3gp)$/i;
            if (!allowedRegex.test(file.name)) {
                alert('Invalid file type. Allowed: Image (JPG, PNG, WEBP, GIF), Video (MP4, MOV, WEBM, AVI, MKV), or PDF.');
                $(this).val('');
                bom3QueryIsUploading = false;
                $('#bom3_q_upload_progress_wrap').hide();
                updateBom3QueryUiState();
                return;
            }

            var formData = new FormData();
            formData.append('file', file);
            formData.append('client_id', '<?= (int)$client_id ?>');
            formData.append('bom3_dispatch_id', $('#bom3_query_dispatch_id').val());

            bom3QueryIsUploading = true;
            updateBom3QueryUiState();

            $('#bom3_q_upload_progress_wrap').show();
            $('#bom3_q_progress_bar')
                .removeClass('progress-bar-success progress-bar-danger')
                .addClass('progress-bar-primary progress-bar-striped active')
                .css('width', '0%').attr('aria-valuenow', 0).text('0%');
            $('#bom3_q_progress_label').html('<i class="fa fa-spinner fa-spin"></i> Uploading ' + escBom3Html(file.name) + '...');
            $('#bom3_q_progress_stats').text('0%');

            bom3QueryUploadXhr = $.ajax({
                url: '<?= base_url('admin/client/upload_bom3_query_media') ?>',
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
                                $('#bom3_q_progress_bar').css('width', pct + '%').attr('aria-valuenow', pct).text(pct + '%');
                                $('#bom3_q_progress_stats').text(pct + '% (' + formatBytes(evt.loaded) + ' / ' + formatBytes(evt.total) + ')');
                                if (pct >= 99) {
                                    $('#bom3_q_progress_label').html('<i class="fa fa-spinner fa-spin"></i> Processing on server...');
                                }
                            }
                        }, false);
                    }
                    return xhr;
                },
                success: function(resp) {
                    bom3QueryIsUploading = false;
                    if (resp && resp.status === 'success' && resp.file_name) {
                        $('#bom3_query_uploaded_file').val(resp.file_name);
                        bom3CurrentUploadMeta = {
                            file_name: resp.file_name,
                            orig_name: resp.orig_name || resp.file_name,
                            file_url: resp.file_url || '',
                            is_image: Boolean(resp.is_image),
                            is_video: Boolean(resp.is_video)
                        };
                        $('#bom3_q_progress_bar')
                            .removeClass('progress-bar-primary progress-bar-danger active')
                            .addClass('progress-bar-success')
                            .css('width', '100%').attr('aria-valuenow', 100).text('100%');
                        $('#bom3_q_progress_label').html('<i class="fa fa-check-circle text-success"></i> Upload Complete');
                        $('#bom3_q_progress_stats').text('100% Confirmed');
                        $('#bom3_q_upload_msg').html('<span class="text-success" style="font-weight:600;"><i class="fa fa-check-circle"></i> ' + escBom3Html(resp.orig_name || resp.file_name) + ' uploaded successfully! Click Save Query to add it to your batch.</span>');

                        var $prev = $('#bom3_q_media_preview').empty();
                        if (resp.is_video) {
                            $prev.append($('<video controls muted>').attr('src', resp.file_url).css({width:'100%', maxHeight:'180px', borderRadius:'4px', background:'#000', border:'1px solid #cbd5e1'}));
                        } else if (resp.is_image) {
                            $prev.append($('<img>').attr('src', resp.file_url).css({maxHeight:'110px', borderRadius:'4px', border:'1px solid #cbd5e1'}));
                        } else {
                            $prev.append($('<a target="_blank" class="btn btn-xs btn-danger">').attr('href', resp.file_url).html('<i class="fa fa-file-pdf-o"></i> View Uploaded PDF'));
                        }
                    } else {
                        $('#bom3_q_progress_bar').removeClass('progress-bar-primary progress-bar-success active').addClass('progress-bar-danger');
                        $('#bom3_q_progress_label').html('<i class="fa fa-times-circle text-danger"></i> Upload Failed');
                        $('#bom3_q_upload_msg').html('<span class="text-danger">' + escBom3Html(resp && resp.message ? resp.message : 'Upload failed.') + '</span>');
                    }
                    updateBom3QueryUiState();
                },
                error: function(jqXHR, textStatus) {
                    bom3QueryIsUploading = false;
                    if (textStatus === 'abort') return;
                    var msg = 'Upload failed. Please try again.';
                    if (jqXHR && jqXHR.responseJSON && jqXHR.responseJSON.message) {
                        msg = jqXHR.responseJSON.message;
                    }
                    $('#bom3_q_progress_bar').removeClass('progress-bar-primary progress-bar-success active').addClass('progress-bar-danger');
                    $('#bom3_q_progress_label').html('<i class="fa fa-times-circle text-danger"></i> Upload Error');
                    $('#bom3_q_upload_msg').html('<span class="text-danger">' + escBom3Html(msg) + '</span>');
                    updateBom3QueryUiState();
                }
            });
        });

        $('#bom3_save_query_item_btn').on('click', function() {
            $('#bom3_query_form_alert').hide().empty();
            $('#bom3_submit_warning_bar').hide().empty();

            var qType = $.trim($('#bom3_query_type').val() || '');
            var boxNo = $.trim($('#bom3_q_opt1_box_no').val() || '');
            var recSize = $.trim($('#bom3_q_opt1_received_size').val() || '');
            var reqSize1 = $.trim($('#bom3_q_opt1_required_size').val() || '');
            var boxArea = $.trim($('#bom3_q_opt2_box_no_area').val() || '');
            var reasonReq = $.trim($('#bom3_q_opt2_reason').val() || '');
            var reqSize2 = $.trim($('#bom3_q_opt2_required_size').val() || '');
            var remarks = $.trim($('#bom3_query_remarks').val() || '');
            var uploadedFile = $.trim($('#bom3_query_uploaded_file').val() || '');

            if (!qType) {
                $('#bom3_query_form_alert').text('Please select a Query Type.').show();
                $('#bom3_query_type').trigger('focus');
                return;
            }
            if (qType === 'Size Issue — Cut list Error' && (!boxNo || !recSize || !reqSize1)) {
                $('#bom3_query_form_alert').text('Please enter Box No, Received Size, and Required Size.').show();
                (!boxNo ? $('#bom3_q_opt1_box_no') : (!recSize ? $('#bom3_q_opt1_received_size') : $('#bom3_q_opt1_required_size'))).trigger('focus');
                return;
            }
            if (qType === 'Validation Error / Additional Requirement' && (!boxArea || !reasonReq || !reqSize2)) {
                $('#bom3_query_form_alert').text('Please enter Box No or Area, Reason of Requirement, and Required Size.').show();
                (!boxArea ? $('#bom3_q_opt2_box_no_area') : (!reasonReq ? $('#bom3_q_opt2_reason') : $('#bom3_q_opt2_required_size'))).trigger('focus');
                return;
            }
            if (!remarks) {
                $('#bom3_query_form_alert').text('Please enter Remarks for this query.').show();
                $('#bom3_query_remarks').trigger('focus');
                return;
            }
            if (bom3QueryIsUploading || !uploadedFile) {
                $('#bom3_query_form_alert').text('Please upload a file and wait for upload confirmation before saving this query.').show();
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
                orig_name: (bom3CurrentUploadMeta && bom3CurrentUploadMeta.orig_name) ? bom3CurrentUploadMeta.orig_name : uploadedFile,
                file_url: (bom3CurrentUploadMeta && bom3CurrentUploadMeta.file_url) ? bom3CurrentUploadMeta.file_url : '',
                is_image: Boolean(bom3CurrentUploadMeta && bom3CurrentUploadMeta.is_image),
                is_video: Boolean(bom3CurrentUploadMeta && bom3CurrentUploadMeta.is_video)
            };

            if (bom3EditingQueryIndex >= 0 && bom3EditingQueryIndex < bom3SavedQueries.length) {
                bom3SavedQueries[bom3EditingQueryIndex] = entryObj;
            } else {
                bom3SavedQueries.push(entryObj);
            }

            resetBom3QueryEditor();
            setBom3QueryEditorVisible(false);
            renderBom3SavedQueriesList();
        });

        $(document).on('click', '.btn-bom3-edit-saved-query', function() {
            var idx = parseInt($(this).data('idx'), 10);
            if (isNaN(idx) || idx < 0 || idx >= bom3SavedQueries.length) return;
            var item = bom3SavedQueries[idx];
            resetBom3QueryEditor();
            bom3EditingQueryIndex = idx;
            setBom3QueryEditorVisible(true);

            $('#bom3_query_editor_heading').html('<i class="fa fa-pencil text-primary"></i> Edit Saved Query #' + (idx + 1));
            $('#bom3_query_editor_mode_badge').show();
            $('#bom3_save_query_item_btn').html('<i class="fa fa-save"></i> Update Saved Query');

            $('#bom3_query_type').val(item.query_type).trigger('change');
            if (item.query_type === 'Size Issue — Cut list Error') {
                $('#bom3_q_opt1_box_no').val(item.box_no || '');
                $('#bom3_q_opt1_received_size').val(item.received_size || '');
                $('#bom3_q_opt1_required_size').val(item.required_size || '');
            } else if (item.query_type === 'Validation Error / Additional Requirement') {
                $('#bom3_q_opt2_box_no_area').val(item.box_no_or_area || '');
                $('#bom3_q_opt2_reason').val(item.reason_of_requirement || '');
                $('#bom3_q_opt2_required_size').val(item.required_size || '');
            }
            $('#bom3_query_remarks').val(item.remarks || '');
            $('#bom3_query_uploaded_file').val(item.uploaded_file_name || '');
            bom3CurrentUploadMeta = {
                file_name: item.uploaded_file_name,
                orig_name: item.orig_name || item.uploaded_file_name,
                file_url: item.file_url || '',
                is_image: Boolean(item.is_image),
                is_video: Boolean(item.is_video)
            };

            if (item.uploaded_file_name) {
                $('#bom3_q_upload_progress_wrap').show();
                $('#bom3_q_progress_bar')
                    .removeClass('progress-bar-primary progress-bar-danger active')
                    .addClass('progress-bar-success')
                    .css('width', '100%').attr('aria-valuenow', 100).text('100%');
                $('#bom3_q_progress_label').html('<i class="fa fa-check-circle text-success"></i> Existing File Attached');
                $('#bom3_q_progress_stats').text('100% Confirmed');
                $('#bom3_q_upload_msg').html('<span class="text-success" style="font-weight:600;"><i class="fa fa-check-circle"></i> ' + escBom3Html(item.orig_name || item.uploaded_file_name) + ' attached (select a new file above to replace).</span>');
                var $prev = $('#bom3_q_media_preview').empty();
                if (item.file_url) {
                    if (item.is_video) {
                        $prev.append($('<video controls muted>').attr('src', item.file_url).css({width:'100%', maxHeight:'180px', borderRadius:'4px', background:'#000', border:'1px solid #cbd5e1'}));
                    } else if (item.is_image) {
                        $prev.append($('<img>').attr('src', item.file_url).css({maxHeight:'110px', borderRadius:'4px', border:'1px solid #cbd5e1'}));
                    } else {
                        $prev.append($('<a target="_blank" class="btn btn-xs btn-danger">').attr('href', item.file_url).html('<i class="fa fa-file-pdf-o"></i> View Uploaded PDF'));
                    }
                }
            }
            renderBom3SavedQueriesList();
            $('#bom3_query_type').trigger('focus');
        });

        $(document).on('click', '.btn-bom3-remove-saved-query', function() {
            var idx = parseInt($(this).data('idx'), 10);
            if (isNaN(idx) || idx < 0 || idx >= bom3SavedQueries.length) return;
            bom3SavedQueries.splice(idx, 1);
            if (bom3EditingQueryIndex === idx) {
                resetBom3QueryEditor();
                if (bom3SavedQueries.length > 0) {
                    setBom3QueryEditorVisible(false);
                }
            } else if (bom3EditingQueryIndex > idx) {
                bom3EditingQueryIndex -= 1;
            }
            if (bom3SavedQueries.length === 0 && !bom3QueryEditorOpen) {
                resetBom3QueryEditor();
                setBom3QueryEditorVisible(true);
            }
            renderBom3SavedQueriesList();
        });

        $('#bom3_confirm_keep_btn').on('click', function() {
            bom3ForceCloseQueryModal = false;
            $('#bom3_close_confirm_bar').hide();
        });

        $('#bom3_confirm_discard_btn').on('click', function() {
            bom3ForceCloseQueryModal = true;
            $('#bom3_close_confirm_bar').hide();
            $('#bom3QueryModal').modal('hide');
        });

        $('#bom3QueryForm').on('submit', function(e) {
            $('#bom3_submit_warning_bar').hide().empty();
            if (bom3QueryIsUploading) {
                e.preventDefault();
                $('#bom3_submit_warning_bar').text('A file upload is still in progress. Please wait for it to finish.').show();
                return false;
            }
            if (bom3QueryEditorOpen && hasBom3UnsavedDraft()) {
                e.preventDefault();
                $('#bom3_submit_warning_bar').text('You have an unsaved query draft open below. Please click "Save Query" to include it, or "Discard Draft" before submitting.').show();
                return false;
            }
            if (!bom3SavedQueries.length) {
                e.preventDefault();
                $('#bom3_submit_warning_bar').text('Please save at least one query using the "Save Query" button before submitting.').show();
                return false;
            }

            var payload = $.map(bom3SavedQueries, function(q) {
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
            $('#bom3_queries_json_input').val(JSON.stringify(payload));
            bom3ForceCloseQueryModal = true;
            bom3SubmittingBatch = true;
            updateBom3QueryUiState();
            return true;
        });

        $('#bom3QueryModal').on('hide.bs.modal', function(e) {
            if (bom3ForceCloseQueryModal || bom3SubmittingBatch) {
                return true;
            }
            if (bom3SavedQueries.length > 0 || hasBom3UnsavedDraft()) {
                e.preventDefault();
                var parts = [];
                if (bom3SavedQueries.length > 0) {
                    parts.push(bom3SavedQueries.length + ' saved quer' + (bom3SavedQueries.length === 1 ? 'y' : 'ies') + ' not submitted yet');
                }
                if (hasBom3UnsavedDraft()) {
                    parts.push('an unsaved query draft in the editor');
                }
                $('#bom3_close_confirm_desc').text('You currently have ' + parts.join(' and ') + '. Closing this popup will discard all unsaved and unsubmitted data.');
                $('#bom3_close_confirm_bar').show();
                $('#bom3_confirm_keep_btn').trigger('focus');
                return false;
            }
            return true;
        });

        $('#bom3QueryModal').on('hidden.bs.modal', function() {
            resetBom3QueryModal();
        });

        // BOM 3 Query Comment Modal & Upload
        var bom3CmtUploadXhr = null;
        var bom3CmtIsUploading = false;

        function resetBom3CmtModal() {
            if (bom3CmtUploadXhr && bom3CmtUploadXhr.readyState !== 4) {
                bom3CmtUploadXhr.abort();
            }
            bom3CmtUploadXhr = null;
            bom3CmtIsUploading = false;
            $('#bom3_cmt_text').val('');
            $('#bom3_cmt_media_input').val('');
            $('#bom3_cmt_media_json').val('');
            $('#bom3_cmt_progress_wrap').hide();
            $('#bom3_cmt_progress_bar')
                .removeClass('progress-bar-success progress-bar-danger')
                .addClass('progress-bar-primary progress-bar-striped active')
                .css('width', '0%').attr('aria-valuenow', 0).text('0%');
            $('#bom3_cmt_progress_label').text('Uploading...');
            $('#bom3_cmt_progress_stats').text('0%');
            $('#bom3_cmt_upload_msg').empty();
            $('#bom3_cmt_media_preview').empty();
            $('#bom3_cmt_submit_btn').prop('disabled', false);
        }

        $(document).on('click', '.btn-bom3-add-comment', function() {
            resetBom3CmtModal();
            var qcode = $(this).data('qcode') || '';
            $('#bom3_cmt_query_id').val($(this).data('query-id'));
            $('#bom3_cmt_client_id').val($(this).data('client-id'));
            $('#bom3_cmt_qcode_title').text(qcode ? ('(' + qcode + ')') : '');
            $('#bom3_cmt_qcode_badge').text(qcode || '-');
            $('#bom3_cmt_item_name').text($(this).data('filename') || '-');
            $('#bom3QueryCommentModal').modal('show');
        });

        $('#bom3_cmt_media_input').on('change', function() {
            var files = this.files;
            if (bom3CmtUploadXhr && bom3CmtUploadXhr.readyState !== 4) {
                bom3CmtUploadXhr.abort();
            }
            $('#bom3_cmt_media_json').val('');
            $('#bom3_cmt_media_preview').empty();
            $('#bom3_cmt_upload_msg').empty();

            if (!files || !files.length) {
                bom3CmtIsUploading = false;
                $('#bom3_cmt_progress_wrap').hide();
                $('#bom3_cmt_submit_btn').prop('disabled', false);
                return;
            }

            var allowedRegex = /\.(jpg|jpeg|png|gif|webp|pdf|mp4|mov|webm|avi|mkv|m4v|3gp)$/i;
            for (var i = 0; i < files.length; i++) {
                if (!allowedRegex.test(files[i].name)) {
                    alert('Invalid file type ("' + files[i].name + '"). Only Photo, Video, or PDF files are allowed.');
                    $(this).val('');
                    bom3CmtIsUploading = false;
                    $('#bom3_cmt_progress_wrap').hide();
                    $('#bom3_cmt_submit_btn').prop('disabled', false);
                    return;
                }
            }

            var formData = new FormData();
            formData.append('client_id', $('#bom3_cmt_client_id').val());
            formData.append('query_id', $('#bom3_cmt_query_id').val());
            for (var j = 0; j < files.length; j++) {
                formData.append('step_media[]', files[j]);
            }

            bom3CmtIsUploading = true;
            $('#bom3_cmt_submit_btn').prop('disabled', true);
            $('#bom3_cmt_progress_wrap').show();
            $('#bom3_cmt_progress_label').html('<i class="fa fa-spinner fa-spin"></i> Uploading attachment...');
            $('#bom3_cmt_progress_stats').text('0%');

            bom3CmtUploadXhr = $.ajax({
                url: '<?= base_url('admin/client/upload_bom3_query_resolve_media') ?>',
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
                                $('#bom3_cmt_progress_bar').css('width', pct + '%').attr('aria-valuenow', pct).text(pct + '%');
                                $('#bom3_cmt_progress_stats').text(pct + '% (' + formatBytes(evt.loaded) + ' / ' + formatBytes(evt.total) + ')');
                            }
                        }, false);
                    }
                    return xhr;
                },
                success: function(resp) {
                    bom3CmtIsUploading = false;
                    $('#bom3_cmt_submit_btn').prop('disabled', false);
                    if (resp && resp.status === 'success' && $.isArray(resp.files)) {
                        $('#bom3_cmt_media_json').val(JSON.stringify(resp.files));
                        $('#bom3_cmt_progress_bar').removeClass('progress-bar-primary active').addClass('progress-bar-success').css('width', '100%').text('100%');
                        $('#bom3_cmt_progress_label').html('<i class="fa fa-check-circle text-success"></i> Upload Complete');
                        $('#bom3_cmt_progress_stats').text('100% Confirmed');
                        $('#bom3_cmt_upload_msg').html('<span class="text-success" style="font-weight:600;"><i class="fa fa-check-circle"></i> Proof attached.</span>');
                    } else {
                        $('#bom3_cmt_progress_bar').removeClass('progress-bar-primary active').addClass('progress-bar-danger').text('Failed');
                        $('#bom3_cmt_upload_msg').html('<span class="text-danger">' + $('<div>').text(resp && resp.message ? resp.message : 'Upload failed.').html() + '</span>');
                    }
                },
                error: function(jqXHR, textStatus) {
                    bom3CmtIsUploading = false;
                    $('#bom3_cmt_submit_btn').prop('disabled', false);
                    if (textStatus === 'abort') return;
                    $('#bom3_cmt_progress_bar').removeClass('progress-bar-primary active').addClass('progress-bar-danger').text('Error');
                    $('#bom3_cmt_upload_msg').html('<span class="text-danger">Upload failed.</span>');
                }
            });
        });

        $('#bom3QueryCommentForm').on('submit', function(e) {
            if (bom3CmtIsUploading) {
                e.preventDefault();
                alert('Please wait until attachment upload finishes.');
                return false;
            }
            if (!$.trim($('#bom3_cmt_text').val() || '')) {
                e.preventDefault();
                alert('Please enter a comment.');
                $('#bom3_cmt_text').focus();
                return false;
            }
            return true;
        });

        $('#bom3QueryCommentModal').on('hidden.bs.modal', function() {
            resetBom3CmtModal();
        });

        // BOM 3 Resolve Item Query Modal & Upload
        var bom3ResolveUploadXhr = null;
        var bom3ResolveIsUploading = false;

        function updateBom3ResolveBtnState() {
            var act = $('input[name="resolution_action"]:checked').val() || 'resolve';
            if (act === 'redispatch') {
                $('#bom3_resolve_query_submit_btn')
                    .removeClass('btn-success')
                    .css({ background: '#7c3aed', borderColor: '#6d28d9', color: '#fff' })
                    .html('<i class="fa fa-repeat"></i> Initiate Re-Dispatch');
            } else {
                $('#bom3_resolve_query_submit_btn')
                    .css({ background: '', borderColor: '', color: '' })
                    .addClass('btn-success')
                    .html('<i class="fa fa-check-circle"></i> Mark Final Resolved');
            }
        }

        function resetBom3ResolveModal() {
            if (bom3ResolveUploadXhr && bom3ResolveUploadXhr.readyState !== 4) {
                bom3ResolveUploadXhr.abort();
            }
            bom3ResolveUploadXhr = null;
            bom3ResolveIsUploading = false;
            $('#bom3_res_act_resolve').prop('checked', true);
            $('#bom3_res_act_redispatch').prop('disabled', false);
            $('#bom3_resolve_active_rd_warn').hide().empty();
            $('#bom3_resolve_query_remarks').val('');
            $('#bom3_resolve_query_media_input').val('');
            $('#bom3_resolve_query_media_json').val('');
            $('#bom3_resolve_query_progress_wrap').hide();
            $('#bom3_resolve_query_progress_bar')
                .removeClass('progress-bar-success progress-bar-danger')
                .addClass('progress-bar-primary progress-bar-striped active')
                .css('width', '0%').attr('aria-valuenow', 0).text('0%');
            $('#bom3_resolve_query_progress_label').text('Uploading...');
            $('#bom3_resolve_query_progress_stats').text('0%');
            $('#bom3_resolve_query_upload_msg').empty();
            $('#bom3_resolve_query_media_preview').empty();
            $('#bom3_resolve_query_submit_btn').prop('disabled', false);
            updateBom3ResolveBtnState();
        }

        $(document).on('change', 'input[name="resolution_action"]', function() {
            updateBom3ResolveBtnState();
        });

        $(document).on('click', '.btn-bom3-resolve-query', function() {
            resetBom3ResolveModal();
            var qcode = $(this).data('qcode') || '';
            var hasActiveRd = String($(this).data('has-active-rd') || '0') === '1';
            var rdStatus = $(this).data('rd-status') || '';

            $('#bom3_resolve_query_id').val($(this).data('query-id'));
            $('#bom3_resolve_query_client_id').val($(this).data('client-id'));
            $('#bom3_resolve_qcode_title').text(qcode ? ('(' + qcode + ')') : '');
            $('#bom3_resolve_qcode_badge').text(qcode || '-');
            $('#bom3_resolve_query_item_name').text($(this).data('filename'));
            $('#bom3_resolve_query_type_badge').text($(this).data('query-type'));
            $('#bom3_resolve_query_raised_text').text($(this).data('query-remarks'));

            if (hasActiveRd) {
                $('#bom3_res_act_redispatch').prop('disabled', true);
                $('#bom3_resolve_active_rd_warn')
                    .text('An active Re-Dispatch (' + (rdStatus || 'Pending') + ') is already in progress. Complete it first before initiating another Re-Dispatch.')
                    .show();
            }
            updateBom3ResolveBtnState();
            $('#bom3QueryResolveModal').modal('show');
        });

        $('#bom3_resolve_query_media_input').on('change', function() {
            var files = this.files;
            if (bom3ResolveUploadXhr && bom3ResolveUploadXhr.readyState !== 4) {
                bom3ResolveUploadXhr.abort();
            }
            $('#bom3_resolve_query_media_json').val('');
            $('#bom3_resolve_query_media_preview').empty();
            $('#bom3_resolve_query_upload_msg').empty();

            if (!files || !files.length) {
                bom3ResolveIsUploading = false;
                $('#bom3_resolve_query_progress_wrap').hide();
                $('#bom3_resolve_query_submit_btn').prop('disabled', false);
                return;
            }

            var allowedRegex = /\.(jpg|jpeg|png|gif|webp|pdf|mp4|mov|webm|avi|mkv|m4v|3gp)$/i;
            for (var i = 0; i < files.length; i++) {
                if (!allowedRegex.test(files[i].name)) {
                    alert('Invalid file type ("' + files[i].name + '"). Only Photo, Video, or PDF files are allowed.');
                    $(this).val('');
                    bom3ResolveIsUploading = false;
                    $('#bom3_resolve_query_progress_wrap').hide();
                    $('#bom3_resolve_query_submit_btn').prop('disabled', false);
                    return;
                }
            }

            var formData = new FormData();
            formData.append('client_id', $('#bom3_resolve_query_client_id').val());
            formData.append('query_id', $('#bom3_resolve_query_id').val());
            for (var j = 0; j < files.length; j++) {
                formData.append('step_media[]', files[j]);
            }

            bom3ResolveIsUploading = true;
            $('#bom3_resolve_query_submit_btn').prop('disabled', true);
            $('#bom3_resolve_query_progress_wrap').show();
            $('#bom3_resolve_query_progress_label').html('<i class="fa fa-spinner fa-spin"></i> Uploading proof...');
            $('#bom3_resolve_query_progress_stats').text('0%');
            $('#bom3_resolve_query_progress_bar')
                .removeClass('progress-bar-success progress-bar-danger')
                .addClass('progress-bar-primary progress-bar-striped active')
                .css('width', '0%').attr('aria-valuenow', 0).text('0%');

            bom3ResolveUploadXhr = $.ajax({
                url: '<?= base_url('admin/client/upload_bom3_query_resolve_media') ?>',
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
                                $('#bom3_resolve_query_progress_bar').css('width', pct + '%').attr('aria-valuenow', pct).text(pct + '%');
                                $('#bom3_resolve_query_progress_stats').text(pct + '% (' + formatBytes(evt.loaded) + ' / ' + formatBytes(evt.total) + ')');
                                if (pct >= 99) {
                                    $('#bom3_resolve_query_progress_label').html('<i class="fa fa-spinner fa-spin"></i> Processing...');
                                }
                            }
                        }, false);
                    }
                    return xhr;
                },
                success: function(resp) {
                    bom3ResolveIsUploading = false;
                    $('#bom3_resolve_query_submit_btn').prop('disabled', false);
                    if (resp && resp.status === 'success' && $.isArray(resp.files)) {
                        $('#bom3_resolve_query_media_json').val(JSON.stringify(resp.files));
                        $('#bom3_resolve_query_progress_bar')
                            .removeClass('progress-bar-primary progress-bar-danger active')
                            .addClass('progress-bar-success')
                            .css('width', '100%').attr('aria-valuenow', 100).text('100%');
                        $('#bom3_resolve_query_progress_label').html('<i class="fa fa-check-circle text-success"></i> Upload Complete');
                        $('#bom3_resolve_query_progress_stats').text('100% Confirmed');
                        $('#bom3_resolve_query_upload_msg').html('<span class="text-success" style="font-weight:600;"><i class="fa fa-check-circle"></i> Proof uploaded successfully.</span>');

                        var $prev = $('#bom3_resolve_query_media_preview').empty();
                        resp.files.forEach(function(f) {
                            var u = '<?= rtrim(base_url(), '/') . '/' ?>' + f.path;
                            if (f.is_video) {
                                $prev.append($('<video controls muted>').attr('src', u).css({width:'120px', height:'72px', borderRadius:'4px', background:'#000', border:'1px solid #cbd5e1'}));
                            } else if ((f.ext || '').toLowerCase() === '.pdf') {
                                $prev.append($('<a target="_blank" class="btn btn-xs btn-danger">').attr('href', u).html('<i class="fa fa-file-pdf-o"></i> ' + $('<div>').text(f.fileName).html()));
                            } else {
                                $prev.append($('<img>').attr('src', u).attr('title', f.fileName));
                            }
                        });
                    } else {
                        $('#bom3_resolve_query_progress_bar').removeClass('progress-bar-primary active').addClass('progress-bar-danger').text('Failed');
                        $('#bom3_resolve_query_progress_label').html('<i class="fa fa-times-circle text-danger"></i> Upload Failed');
                        $('#bom3_resolve_query_upload_msg').html('<span class="text-danger">' + $('<div>').text(resp && resp.message ? resp.message : 'Upload failed.').html() + '</span>');
                    }
                },
                error: function(jqXHR, textStatus) {
                    bom3ResolveIsUploading = false;
                    $('#bom3_resolve_query_submit_btn').prop('disabled', false);
                    if (textStatus === 'abort') return;
                    var msg = 'Upload failed.';
                    if (jqXHR && jqXHR.responseJSON && jqXHR.responseJSON.message) {
                        msg = jqXHR.responseJSON.message;
                    }
                    $('#bom3_resolve_query_progress_bar').removeClass('progress-bar-primary active').addClass('progress-bar-danger').text('Error');
                    $('#bom3_resolve_query_progress_label').html('<i class="fa fa-times-circle text-danger"></i> Upload Error');
                    $('#bom3_resolve_query_upload_msg').html('<span class="text-danger">' + $('<div>').text(msg).html() + '</span>');
                }
            });
        });

        $('#bom3QueryResolveForm').on('submit', function(e) {
            if (bom3ResolveIsUploading) {
                e.preventDefault();
                alert('Please wait until the proof upload completes before submitting.');
                return false;
            }
            if (!$.trim($('#bom3_resolve_query_remarks').val() || '')) {
                e.preventDefault();
                alert('Please enter Resolution Remarks.');
                $('#bom3_resolve_query_remarks').focus();
                return false;
            }
            return true;
        });

        $('#bom3QueryResolveModal').on('hidden.bs.modal', function() {
            resetBom3ResolveModal();
        });
    });
</script>