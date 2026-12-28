<?php 
 $this->load->helper('permission_helper');
 $user_id = $this->session->userdata('user_id');
                             $user_type          = $this->session->userdata('user_type'); 
                           $designation_id     = $this->session->userdata('designations_id');
       
                          $lead = $this->db
    ->select('permission')
    ->where('leads_id', $client_details->leads_id)
    ->get('tbl_leads')
    ->row();

if (!empty($lead) && !empty($lead->permission)) {
    $permission_array = json_decode($lead->permission, true);

    if (!empty($permission_array)) {
     //   echo implode(',', array_keys($permission_array));
    } else {
       // echo '-';
    }
} else {
  //  echo '-';
}



                           
        ?>


<?php
$logged_user_id = $this->session->userdata('user_id');

$is_designer = $this->db
    ->where('client_id', $client_details->client_id)
    ->where('user_id', $logged_user_id)
    ->like('member_profile', 'Designer')
    ->get('tbl_client_assign_team')
    ->row();

$can_edit_designer = !empty($is_designer);
$is_modular_final = is_modular_drawing_final($client_details->client_id);
$is_boq_unlocked_by_admin = is_boq_edit_unlocked_by_admin($client_details->client_id);
$is_boq_locked = ($is_modular_final && !$is_boq_unlocked_by_admin && $user_type != 1);

$boq_toggled_by_name = '';
$boq_toggled_at_str  = '';
if (!empty($client_details->boq_edit_toggled_by)) {
    $tb_row = $this->db->select('fullname')->where('user_id', (int)$client_details->boq_edit_toggled_by)->get('tbl_account_details')->row();
    if (!empty($tb_row->fullname)) {
        $boq_toggled_by_name = $tb_row->fullname;
    }
}
if (!empty($client_details->boq_edit_toggled_at)) {
    $boq_toggled_at_str = date('d-m-Y h:i A', strtotime($client_details->boq_edit_toggled_at));
}
?>
        
        
        <div class="panel panel-custom">
    <div class="panel-heading" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:8px;">
        <div class="panel-title" style="margin:0;">
            <?= lang('all_proposals') ?>
        </div>
        <?php if ($user_type == 1 && $is_modular_final) { ?>
            <form action="<?= base_url('admin/client/toggle_boq_edit/' . (int) $client_details->client_id) ?>" method="post" style="margin:0;">
                <input type="hidden" name="client_id" value="<?= (int) $client_details->client_id ?>">
                <?php if ($is_boq_unlocked_by_admin) { ?>
                    <input type="hidden" name="allow_boq_edit" value="0">
                    <button type="submit"
                            class="btn btn-xs btn-danger"
                            onclick="return confirm('Lock BOQ Edit for this client again? After locking, only Admin can edit the BOQ.');">
                        <i class="fa fa-lock"></i> Close / Lock BOQ Edit
                    </button>
                <?php } else { ?>
                    <input type="hidden" name="allow_boq_edit" value="1">
                    <button type="submit"
                            class="btn btn-xs btn-success"
                            onclick="return confirm('Allow users with BOQ Edit (boq_with_price_edit) permission to edit BOQ for this client?');">
                        <i class="fa fa-unlock"></i> Allow BOQ Edit (Unlock Team)
                    </button>
                <?php } ?>
            </form>
        <?php } ?>
    </div>
    <div class="panel-body">
        <?php if ($is_boq_locked) { ?>
            <div class="alert alert-warning" style="margin-bottom: 15px;">
                <i class="fa fa-lock"></i>
                <strong>BOQ Locked:</strong> Modular Drawing is marked as <strong>Final Design</strong>. Only Admin can change the BOQ (unless unlocked by Admin).
            </div>
        <?php } elseif ($is_modular_final && $is_boq_unlocked_by_admin) { ?>
            <div class="alert alert-success" style="margin-bottom: 15px;">
                <i class="fa fa-unlock"></i>
                <strong>BOQ Edit Enabled by Admin:</strong> Modular Drawing is marked as <strong>Final Design</strong>, and Admin has unlocked BOQ editing for this client
                (users with <code>boq_with_price_edit</code> permission can edit).
                <?php if (!empty($boq_toggled_by_name) || !empty($boq_toggled_at_str)) { ?>
                    <small style="display:block; margin-top:3px;">
                        Unlocked <?= !empty($boq_toggled_by_name) ? 'by <strong>' . html_escape($boq_toggled_by_name) . '</strong>' : '' ?>
                        <?= !empty($boq_toggled_at_str) ? 'on ' . html_escape($boq_toggled_at_str) : '' ?>
                    </small>
                <?php } ?>
            </div>
        <?php } elseif ($is_modular_final) { ?>
            <div class="alert alert-info" style="margin-bottom: 15px;">
                <i class="fa fa-info-circle"></i>
                Modular Drawing is marked as <strong>Final Design</strong>. BOQ modifications are currently restricted to Admin only — use <strong>Allow BOQ Edit (Unlock Team)</strong> above when needed.
            </div>
        <?php } ?>
        <?php
        $lead = $this->db
            ->select('permission')
            ->where('leads_id', $client_details->leads_id)
            ->get('tbl_leads')
            ->row();

        $show_action = false;
        if (!empty($lead) && !empty($lead->permission)) {
            $perm = json_decode($lead->permission, true);
            if (isset($perm[$user_id])) {
                $show_action = true;
            }
        }
        $can_view_price = ($user_type == 1 || check_permission('boq_with_price_view') || $show_action);

        $lead_id = !empty($client_details->leads_id) ? (int)$client_details->leads_id : 0;
        $client_id = !empty($client_details->client_id) ? (int)$client_details->client_id : 0;
        $conv_proposal_id = !empty($client_details->proposal_id) ? (int)$client_details->proposal_id : 0;

        $all_proposals_info = [];
        if (!empty($lead_id) || !empty($client_id)) {
            $this->db->from('proposals');
            $this->db->group_start();
            if (!empty($lead_id)) {
                $this->db->where('lead_id', $lead_id);
            }
            if (!empty($client_id)) {
                if (!empty($lead_id)) {
                    $this->db->or_where('client_id', $client_id);
                } else {
                    $this->db->where('client_id', $client_id);
                }
            }
            $this->db->group_end();

            if ($conv_proposal_id > 0) {
                $this->db->group_start()
                    ->where('id >=', $conv_proposal_id)
                    ->or_where('client_id', $client_id)
                ->group_end();
            }

            $this->db->order_by('id', 'DESC');
            $all_proposals_info = $this->db->get()->result();
        }

        $all_prop_ids = array_map(function ($p) { return (int)$p->id; }, $all_proposals_info);
        $boq_meta_map = function_exists('get_proposals_boq_summary_meta') ? get_proposals_boq_summary_meta($all_prop_ids) : [];

        $render_boq_discount = function ($bucket) use ($can_view_price) {
            if (empty($bucket) || empty($bucket['present'])) {
                return '<span class="text-muted">-</span>';
            }
            $pct = (float)($bucket['effective_pct'] ?? 0);
            $badge_cls = ($pct > 0) ? 'label-success' : 'label-default';
            $out = '<span class="label ' . $badge_cls . ' boq-pill">' . html_escape($bucket['pct_display']) . '</span>';
            if (!empty($bucket['floor_pcts']) && count($bucket['floor_pcts']) > 1) {
                $out .= '<div class="boq-subtext">(' . html_escape(implode(' / ', $bucket['floor_pcts'])) . ')</div>';
            }
            if ($can_view_price && !empty($bucket['discount_amount']) && $bucket['discount_amount'] > 0) {
                $out .= '<div class="boq-subtext boq-discount-amt">-&#8377;&nbsp;' . number_format((float)$bucket['discount_amount'], 2) . '</div>';
            }
            return $out;
        };

        $render_session_badge = function ($sess_code) {
            $s_info = function_exists('get_pricing_session_info')
                ? get_pricing_session_info($sess_code)
                : ['label' => (!empty($sess_code) ? 'Session ' . $sess_code : 'Default / Base Price'), 'badge_class' => 'label-default', 'code' => (string)$sess_code];
            $out = '<span class="label ' . html_escape($s_info['badge_class']) . ' boq-pill">' . html_escape($s_info['label']) . '</span>';
            if (empty($s_info['is_legacy']) && !empty($s_info['code'])) {
                $out .= '<div class="boq-subtext">Code: ' . html_escape($s_info['code']) . '</div>';
            }
            return $out;
        };

        $render_proposal_row = function ($v_proposals) use (
            $boq_meta_map,
            $can_view_price,
            $user_type,
            $show_action,
            $is_boq_locked,
            $client_details,
            $render_boq_discount,
            $render_session_badge
        ) {
            $p_meta = $boq_meta_map[(int)$v_proposals->id] ?? ['modular' => [], 'civil' => []];
            if ($v_proposals->status == 'pending') {
                $label = "info";
            } elseif ($v_proposals->status == 'accepted') {
                $label = "success";
            } else {
                $label = "danger";
            }
            $display_date = (!empty($v_proposals->updated_at) && $v_proposals->updated_at != '0000-00-00 00:00:00')
                ? $v_proposals->updated_at
                : $v_proposals->proposal_date;
            $date_str = !empty($display_date) ? date('d-m-Y', strtotime($display_date)) : '-';
            ?>
            <tr>
                <td class="boq-ref-col">
                    <div class="boq-ref-no"><?= html_escape($v_proposals->ref_no) ?></div>
                    <div class="boq-meta-line">
                        <span><i class="fa fa-calendar"></i> <?= html_escape($date_str) ?></span>
                        <?php if (!empty($v_proposals->phone)): ?>
                            <span>&bull; <i class="fa fa-phone"></i> <?= html_escape($v_proposals->phone) ?></span>
                        <?php endif; ?>
                    </div>
                </td>

                <?php if ($can_view_price) { ?>
                    <td class="text-right boq-num-col"><?= number_format((float)$v_proposals->grand_total, 2) ?></td>
                    <?php if ($user_type == 1) { ?>
                        <td class="text-right boq-num-col"><?= number_format((float)$v_proposals->siteHandling, 2) ?></td>
                    <?php } ?>
                    <td class="text-right boq-num-col" style="font-weight:700; color:#0f172a;"><?= number_format((float)$v_proposals->totalToBePaid, 2) ?></td>
                <?php } ?>

                <td class="text-center boq-disc-col"><?= $render_boq_discount($p_meta['modular']) ?></td>
                <td class="text-center boq-disc-col"><?= $render_boq_discount($p_meta['civil']) ?></td>
                <td class="boq-sess-col"><?= $render_session_badge($v_proposals->session ?? null) ?></td>

                <td class="text-center">
                    <span class="label label-<?= $label ?> boq-pill"><?= lang($v_proposals->status) ?></span>
                </td>

                <td class="text-right hidden_print boq-actions-col">
                    <div class="boq-actions-wrap">
                        <?php if (!$is_boq_locked && ($user_type == 1 || check_permission('boq_with_price_edit'))) { ?>
                            <a href="javascript:void(0)"
                               class="btn btn-xs btn-primary open-session-modal"
                               data-id="<?= (int)$v_proposals->id ?>"
                               data-client="<?= (int)$client_details->client_id ?>"
                               data-session="<?= html_escape($v_proposals->session ?? '') ?>"
                               title="Edit BOQ">
                                <i class="fa fa-pencil"></i>
                            </a>
                        <?php } ?>

                        <?php if ($can_view_price) { ?>
                            <a href="<?= base_url('admin/proposals/pdf/generate_pdf/' . (int)$v_proposals->id . '/' . (int)$client_details->client_id) ?>"
                               class="btn btn-xs btn-danger"
                               title="Download PDF (With Price)"
                               target="_blank">
                                <i class="fa fa-file-pdf-o"></i>
                            </a>

                            <a href="<?= base_url('admin/proposals/view/proposal/' . (int)$v_proposals->id) ?>"
                               class="btn btn-xs btn-info"
                               title="View Proposal"
                               target="_blank">
                                <i class="fa fa-eye"></i>
                            </a>

                            <?php if (!$is_boq_locked) { ?>
                                <?= btn_delete('admin/proposals/delete/delete_proposals/' . (int)$v_proposals->id) ?>
                            <?php } ?>

                            <?php if (!$is_boq_locked && !empty($v_proposals->exclusive_product)) { ?>
                                <a href="#"
                                   class="btn btn-xs btn-warning open-exclusive-modal"
                                   data-proposal-id="<?= (int)$v_proposals->id ?>"
                                   data-toggle="modal"
                                   data-target="#exclusive_product"
                                   title="Edit Exclusion Products">
                                    <i class="fa fa-edit"></i>
                                </a>
                            <?php } ?>
                        <?php } ?>

                        <?php if (check_permission('boq_without_price_view_pdf')) { ?>
                            <a href="<?= base_url('admin/proposals/operation_pdf/generate_pdf/' . (int)$v_proposals->id . '/' . (int)$client_details->client_id) ?>"
                               class="btn btn-xs btn-warning"
                               title="Download PDF (Without Price)"
                               target="_blank">
                                <i class="fa fa-file-pdf-o"></i>
                            </a>
                        <?php } ?>
                    </div>
                </td>
            </tr>
            <?php
        };

        $render_table_header = function () use ($can_view_price, $user_type) {
            ?>
            <thead>
            <tr>
                <th><?= lang('proposal') ?> # &amp; Info</th>
                <?php if ($can_view_price) { ?>
                    <th class="text-right"><?= lang('G Total') ?></th>
                    <?php if ($user_type == 1) { ?>
                        <th class="text-right">Site Hdlg</th>
                    <?php } ?>
                    <th class="text-right"><?= lang('To Be Paid') ?></th>
                <?php } ?>
                <th class="text-center">Modular Disc.</th>
                <th class="text-center">Civil Disc.</th>
                <th>Session Price</th>
                <th class="text-center"><?= lang('status') ?></th>
                <th class="text-right hidden_print"><?= lang('action') ?></th>
            </tr>
            </thead>
            <?php
        };

        $latest_proposal = null;
        $other_proposals = [];
        if (!empty($all_proposals_info)) {
            $latest_proposal = $all_proposals_info[0];
            $other_proposals = array_slice($all_proposals_info, 1);
        }
        ?>

        <style>
            .boq-table-scroll {
                width: 100%;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
            }
            .boq-list-table {
                width: 100%;
                margin-bottom: 0;
                font-size: 12.5px;
            }
            .boq-list-table > thead > tr > th {
                background: #f8fafc;
                color: #475569;
                font-size: 11px;
                font-weight: 700;
                text-transform: uppercase;
                letter-spacing: 0.3px;
                white-space: nowrap;
                padding: 10px 8px;
                border-bottom: 2px solid #e2e8f0;
                vertical-align: middle;
            }
            .boq-list-table > tbody > tr > td {
                padding: 10px 8px;
                vertical-align: middle;
            }
            .boq-ref-col {
                min-width: 165px;
            }
            .boq-ref-no {
                font-weight: 700;
                color: #0f172a;
                word-break: break-word;
                line-height: 1.3;
            }
            .boq-meta-line {
                font-size: 11px;
                color: #64748b;
                margin-top: 3px;
                white-space: nowrap;
            }
            .boq-num-col {
                white-space: nowrap;
                font-variant-numeric: tabular-nums;
            }
            .boq-disc-col, .boq-sess-col {
                white-space: nowrap;
            }
            .boq-pill {
                font-size: 11px;
                padding: 3px 7px;
                display: inline-block;
                white-space: nowrap;
            }
            .boq-subtext {
                font-size: 10.5px;
                color: #64748b;
                margin-top: 3px;
                white-space: nowrap;
            }
            .boq-discount-amt {
                color: #059669;
                font-weight: 600;
            }
            .boq-actions-col {
                white-space: nowrap;
            }
            .boq-actions-wrap {
                display: inline-flex;
                align-items: center;
                justify-content: flex-end;
                flex-wrap: nowrap;
                gap: 4px;
            }
            .boq-actions-wrap .btn {
                margin: 0 !important;
            }
        </style>

        <div class="boq-table-scroll">
            <table class="table table-striped table-hover boq-list-table" id="boq_latest_table" cellspacing="0">
                <?php $render_table_header(); ?>
                <tbody>
                <?php if (!empty($latest_proposal)) {
                    $render_proposal_row($latest_proposal);
                } else { ?>
                    <tr>
                        <td colspan="<?= $can_view_price ? ($user_type == 1 ? 9 : 8) : 6 ?>" class="text-center text-muted" style="padding: 20px;">
                            No BOQ / quotations found for this client.
                        </td>
                    </tr>
                <?php } ?>
                </tbody>
            </table>
        </div>

        <?php 
        $can_view_old_boq = ($user_type == 1 || check_permission('old_boq'));
        if ($can_view_old_boq && !empty($other_proposals)) { 
        ?>
        <br>
        <a href="#demo" class="btn btn-sm btn-info" data-toggle="collapse">
            <i class="fa fa-history"></i> See Old BOQ (<?= count($other_proposals) ?>)
        </a>

        <div id="demo" class="collapse" style="margin-top: 12px;">
            <div class="boq-table-scroll">
                <table class="table table-striped table-hover boq-list-table" id="boq_old_table" cellspacing="0">
                    <?php $render_table_header(); ?>
                    <tbody>
                    <?php foreach ($other_proposals as $v_proposals) {
                        $render_proposal_row($v_proposals);
                    } ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php } ?>

    </div>
</div>

<script type="text/javascript">
function slideToggle($id) {
    $('#quick_state').attr('data-original-title', '<?= lang('view_quick_state') ?>');
    $($id).slideToggle("slow");
}

$(document).ready(function() {
    list = base_url + "admin/proposals/proposalsList";
    //init_items_sortable();
    ins_data(base_url + 'admin/proposals/proposals_state_report');
});

<?php if (!$is_boq_locked) { ?>
 $(document).ready(function () {

  // Open modal and load data
  $(document).on('click', '.open-exclusive-modal', function () {
    var proposalId = $(this).data('proposal-id');
    $('#proposal_id').val(proposalId);
    $('#product_table_body').html('');

    // 🔹 Load existing products via AJAX
    $.ajax({
      url: base_url + 'admin/proposals/get_exclusive_products/' + proposalId,
      type: 'GET',
      dataType: 'json',
      success: function (products) {
        if (products.length > 0) {
          products.forEach(function (p) {
            addRow(p);
          });
        } else {
          addRow(); // empty row for new product
        }
      },
      error: function () {
        addRow();
      }
    });
  });

  // Add new product row
  $('#add_row').on('click', function () {
    addRow();
  });

  // Remove row
  $(document).on('click', '.remove-row', function () {
    $(this).closest('tr').remove();
  });

  // Auto calculate total
  $(document).on('input', '.area, .price', function () {
    var row = $(this).closest('tr');
    var area = parseFloat(row.find('.area').val()) || 0;
    var price = parseFloat(row.find('.price').val()) || 0;
    var total = area * price;
    row.find('.total').val(total.toFixed(2));
  });

  // Submit form
  $('#exclusive_product_form').on('submit', function (e) {
    e.preventDefault();

    $.ajax({
      url: $(this).attr('action'),
      type: 'POST',
      data: $(this).serialize(),
      success: function (res) {
        try {
          var data = JSON.parse(res);
          if (data.success) {
            alert('Products saved successfully!');
            $('#exclusive_product').modal('hide');
          } else {
            alert(data.message || 'Error saving data');
          }
        } catch (e) {
          alert('Invalid response');
        }
      },
      error: function () {
        alert('Request failed!');
      }
    });
  });

  // Helper to add row (supports existing data)
  function addRow(data = {}) {
    var row = `
      <tr>
        <td>
          <input type="hidden" name="product_id[]" value="${data.id || ''}">
          <input type="text" name="item_name[]" class="form-control" value="${data.item_name || ''}" required>
        </td>
        <td><input type="text" name="description[]" class="form-control" value="${data.description || ''}"></td>
        <td><input type="number" name="area[]" class="form-control area" step="0.01" value="${data.area || ''}"></td>
        <td><input type="text" name="unit[]" class="form-control" value="${data.unit || ''}"></td>
        <td><input type="number" name="price[]" class="form-control price" step="0.01" value="${data.price || ''}"></td>
        <td><input type="number" name="total[]" class="form-control total" step="0.01" value="${data.total || ''}" readonly></td>
        <td><input type="text" name="brand[]" class="form-control" value="${data.brand || ''}"></td>
        <td><button type="button" class="btn btn-danger btn-sm remove-row"><i class="fa fa-trash"></i></button></td>
      </tr>`;
    $('#product_table_body').append(row);
  }
});


 

$(document).on('click', '.remove-row', function () {
  var id = $(this).closest('tr').find('input[name="product_id[]"]').val();
  if (id) {
    let deleted = $('#deleted_ids').val();
    $('#deleted_ids').val(deleted ? deleted + ',' + id : id);
  }
  $(this).closest('tr').remove();
});


let selectedProposalId = '';
let selectedClientId = '';

$(document).on('click', '.open-session-modal', function () {
    selectedProposalId = $(this).data('id');
    selectedClientId = $(this).data('client');
    var boqSess = String($(this).data('session') || '');
    if (boqSess && $('input[name="session_year"][value="' + boqSess + '"]').length) {
        $('input[name="session_year"][value="' + boqSess + '"]').prop('checked', true);
    }

    $('#sessionModal').modal('show');
});

$(document).on('click', '#continueEdit', function (e) {
    e.preventDefault(); // 🔥 IMPORTANT

    console.log("CLICK WORKING"); // debug

    let session = $('input[name="session_year"]:checked').val();

   // alert("Session: " + session); // debug

    let url = "<?= base_url('admin/proposals/createnewproposal/edit_proposals') ?>/" 
                + selectedProposalId + "/" 
                + selectedClientId + "/" 
                + session;

    window.location.href = url;
});
<?php } ?>

</script>


<?php if (!$is_boq_locked) { ?>
 <div class="modal fade" id="exclusive_product" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <form id="exclusive_product_form" method="post" action="<?= base_url('admin/proposals/save_exclusive_products') ?>" class="form-horizontal">
        <div class="modal-header">
          <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
          <h4 class="modal-title">Add Exclusion Product</h4>
        </div>

        <div class="modal-body">
          <input type="hidden" name="proposal_id" id="proposal_id">
          <input type="hidden" name="deleted_ids" id="deleted_ids">
          <table class="table table-bordered" id="product_table">
            <thead>
              <tr>
                <th>Item Name</th>
                <th>Description</th>
                <th>Area</th>
                <th>Unit</th>
                <th>Price</th>
                <th>Total</th>
                <th>Brand</th>
                <th>Action</th>
              </tr>
            </thead>
            <tbody id="product_table_body">
              <tr>
                <td><input type="text" name="item_name[]" class="form-control" required></td>
                <td><input type="text" name="description[]" class="form-control"></td>
                <td><input type="number" name="area[]" class="form-control area" step="0.01"></td>
                <td><input type="text" name="unit[]" class="form-control"></td>
                <td><input type="number" name="price[]" class="form-control price" step="0.01"></td>
                <td><input type="number" name="total[]" class="form-control total" step="0.01" readonly></td>
                <td><input type="text" name="brand[]" class="form-control"></td>
                <td><button type="button" class="btn btn-danger btn-sm remove-row"><i class="fa fa-trash"></i></button></td>
              </tr>
            </tbody>
          </table>

          <button type="button" id="add_row" class="btn btn-success btn-sm"><i class="fa fa-plus"></i> Add Row</button>
        </div>

        <div class="modal-footer">
          <button type="button" class="btn btn-default" data-dismiss="modal"><?= lang('close') ?></button>
          <button type="submit" class="btn btn-primary">Save Products</button>
        </div>
      </form>
    </div>
  </div>
</div>


<div class="modal fade" id="sessionModal" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4>Select Session</h4>
      </div>

      <div class="modal-body">
        <?php 
        $pricing_sessions = $this->db->where('status', 1)->order_by('sort_order', 'ASC')->get('tbl_pricing_sessions')->result();
        if (!empty($pricing_sessions)) {
            foreach ($pricing_sessions as $idx => $ps) {
        ?>
            <label style="font-weight: normal; margin-bottom: 8px; cursor: pointer;">
              <input type="radio" name="session_year" value="<?= html_escape($ps->session_code) ?>" <?= ($ps->is_current == 1 || $idx == 0) ? 'checked' : '' ?>> 
              <?= html_escape($ps->session_name) ?>
            </label><br>
        <?php 
            }
        } else { 
        ?>
            <label>
              <input type="radio" name="session_year" value="2026" checked> New Price (2026-27)
            </label><br>
            <label>
              <input type="radio" name="session_year" value="2025"> Old Price (2025-26)
            </label>
        <?php } ?>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
        <button class="btn btn-primary" type="button" id="continueEdit">Continue</button>
      </div>

    </div>
  </div>
</div>
<?php } ?>