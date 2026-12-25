<?php
$user_id   = $this->session->userdata('user_id');
$user_type = $this->session->userdata('user_type');
$can_edit  = ($user_type == 1 || check_permission('production_tracker_edit') || check_permission('production_tracker'));

$client_id = $client_details->client_id;
$tracker = $this->db->where('client_id', $client_id)->get('production_tracker')->row();

$sections = [
    'planning' => [
        'title' => 'Planning Scope & Checklist',
        'icon'  => 'fa fa-list-alt',
        'color' => '#2563eb',
        'desc'  => 'Scope verification and planning items status',
        'fields' => [
            'lam_paste_shutter'          => 'Lam Paste Shutter',
            'shutter_alteration'         => 'Shutter Alteration (Existing Wardrobe)',
            'veneer_or_manual_shutter'   => 'Veneer Shutter / Manual Working Shutter',
            'pu_shutter'                 => 'PU Shutter',
            'main_door'                  => 'Main Door',
            'mandir_back_jali'           => 'Mandir Back Jali',
            'mandir_shutter'             => 'Mandir Shutter',
            'partition_manual_work'      => 'Partition / Manual Work',
            'wooden_handles'             => 'Wooden Handles',
            'loose_furniture'            => 'Loose Furniture',
            'in_house_cnc'               => 'In House CNC',
            'on_site_cnc'                => 'On Site CNC',
            'outsource_order_metal_work' => 'Outsource Order Metal Work',
            'chair'                      => 'Chair',
        ]
    ],
    'bom' => [
        'title' => 'BOM Planning & Submission',
        'icon'  => 'fa fa-cubes',
        'color' => '#0891b2',
        'desc'  => 'BOM preparation, auto status, and submission date',
        'fields' => [
            'bom_1'                     => 'BOM 1',
            'bom_2'                     => 'BOM 2',
            'bom_3'                     => 'BOM 3',
            'bom_4'                     => 'BOM 4',
            'status_planning'           => 'Status (Auto Mode)',
            'submission_date_completed' => 'Submission Date (Completed)',
        ]
    ],
    'production' => [
        'title' => 'Production Verification & Issue Tracking',
        'icon'  => 'fa fa-check-square-o',
        'color' => '#d97706',
        'desc'  => 'Production check, pasting vs BOM, and issue details',
        'fields' => [
            'bom_check'                 => 'BOM Check',
            'details_if_bom_issue'      => 'Details If BOM Has Issue',
            'pasting_list_check'        => 'Pasting List Check',
            'details_if_pasting_issue'  => 'Details If Pasting List Has Issue',
            'pasting_vs_bom'            => 'Pasting Vs BOM',
            'reason_for_not_ok'         => 'Reason For Not OK',
            'assigned_to'               => 'Assigned To',
            'start_date'                => 'Start Date',
        ]
    ],
    'milestones' => [
        'title' => 'Production Milestones (Manufacturing Process)',
        'icon'  => 'fa fa-cogs',
        'color' => '#16a34a',
        'desc'  => 'Manufacturing process completion (Auto target vs Actual)',
        'fields' => [
            'laminate_pasting_completed'   => 'Laminate Pasting Completed (AUTO)',
            'actual_comp_laminate_pasting' => 'Actual Completion - Laminate Pasting',
            'cutting_completed'           => 'Cutting Completed (AUTO)',
            'actual_comp_cutting'         => 'Actual Completion - Cutting',
            'edge_bending_complete'       => 'Edge Bending Complete (AUTO)',
            'actual_comp_edge_bending'    => 'Actual Completion - Edge Bending',
            'multiboring_done'            => 'Multiboring Done (AUTO)',
            'actual_comp_multiboring'     => 'Actual Completion - Multiboring',
            'qc_done'                     => 'QC Done (AUTO)',
            'actual_comp_qc_done'         => 'Actual Completion - QC Done',
        ]
    ],
    'dispatch' => [
        'title' => 'Dispatch Readiness',
        'icon'  => 'fa fa-truck',
        'color' => '#7c3aed',
        'desc'  => 'Dispatch readiness status and date',
        'fields' => [
            'status_dispatch'             => 'Status (Auto Mode)',
            'date_ready_for_dispatch'     => 'Date (Ready for Dispatch)',
        ]
    ],
];

$total_fields = 0;
foreach ($sections as $s) {
    $total_fields += count($s['fields']);
}
?>

<div class="production-tracker-wrapper" style="margin-bottom: 40px;">

    <!-- TOP HEADER & KPI SUMMARY BAR -->
    <div class="panel panel-custom" style="border: 1px solid #cbd5e1; border-radius: 8px; box-shadow: 0 2px 6px rgba(0,0,0,0.06); margin-bottom: 20px; overflow: hidden;">
        <div class="panel-heading pt-panel-heading" style="background: #1e293b !important; color: #ffffff !important; padding: 14px 20px !important; border: none !important;">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; width: 100%; gap: 12px;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 38px; height: 38px; border-radius: 8px; background: rgba(56, 189, 248, 0.15); border: 1px solid rgba(56, 189, 248, 0.35); display: flex; align-items: center; justify-content: center; color: #38bdf8; font-size: 18px; flex-shrink: 0;">
                        <i class="fa fa-industry"></i>
                    </div>
                    <div>
                        <h3 class="pt-title" style="margin: 0; font-size: 17px; font-weight: 700; color: #ffffff !important; letter-spacing: 0.3px;">
                            Production Tracker
                        </h3>
                        <div style="margin-top: 3px; font-size: 12px; color: #cbd5e1 !important;">
                            Client: <strong style="color: #ffffff !important;"><?= htmlspecialchars($client_details->name ?? '') ?></strong> 
                            <span class="badge" style="background: rgba(255,255,255,0.18) !important; color: #ffffff !important; font-size: 11px; margin-left: 6px; padding: 3px 8px; border: 1px solid rgba(255,255,255,0.25);">
                                <?= htmlspecialchars($client_details->client_sr_id ?? 'ID: ' . $client_id) ?>
                            </span>
                            <?php if (!empty($tracker->updated_at)) { ?>
                                <span style="margin-left: 10px; color: #94a3b8 !important;">
                                    <i class="fa fa-clock-o"></i> Updated: <?= date('d M Y, h:i A', strtotime($tracker->updated_at)) ?>
                                </span>
                            <?php } ?>
                        </div>
                    </div>
                </div>
                
                <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                    <?php if ($can_edit) { ?>
                        <button type="button" class="btn btn-sm btn-default" id="btnQuickPlanningYes" style="background: #ffffff !important; color: #0f172a !important; font-weight: 600; border-radius: 6px; border: 1px solid #cbd5e1 !important; padding: 6px 14px;">
                            <i class="fa fa-check text-success"></i> Planning to Yes
                        </button>
                        <button type="button" class="btn btn-sm btn-default" id="btnResetAll" style="background: #ffffff !important; color: #0f172a !important; font-weight: 600; border-radius: 6px; border: 1px solid #cbd5e1 !important; padding: 6px 14px;">
                            <i class="fa fa-undo text-muted"></i> Reset
                        </button>
                        <button type="submit" form="productionTrackerForm" class="btn btn-sm btn-success" style="background: #16a34a !important; border-color: #15803d !important; color: #ffffff !important; font-weight: 700; border-radius: 6px; padding: 6px 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.2);">
                            <i class="fa fa-save"></i> Save Tracker
                        </button>
                    <?php } ?>
                </div>
            </div>
        </div>

        <!-- KPI Metrics & Progress -->
        <div class="panel-body" style="padding: 14px 20px; background: #f8fafc; border-radius: 0 0 8px 8px;">
            <div class="row" style="display: flex; align-items: center; flex-wrap: wrap;">
                <div class="col-md-7 col-sm-12" style="margin-bottom: 8px;">
                    <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                        <span style="font-size: 12px; font-weight: 600; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;">Summary:</span>
                        
                        <div class="kpi-pill kpi-yes">
                            <i class="fa fa-check-circle"></i> Yes: <strong id="kpiYes">0</strong>
                        </div>
                        <div class="kpi-pill kpi-no">
                            <i class="fa fa-times-circle"></i> No: <strong id="kpiNo">0</strong>
                        </div>
                        <div class="kpi-pill kpi-na">
                            <i class="fa fa-minus-circle"></i> N/A: <strong id="kpiNA">0</strong>
                        </div>
                        <div class="kpi-pill kpi-pending">
                            <i class="fa fa-clock-o"></i> Unset: <strong id="kpiPending">0</strong>
                        </div>
                    </div>
                </div>

                <div class="col-md-5 col-sm-12" style="margin-bottom: 8px;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <div style="flex: 1;">
                            <div class="progress" style="height: 10px; margin: 0; border-radius: 5px; background: #e2e8f0; box-shadow: inset 0 1px 2px rgba(0,0,0,0.06);">
                                <div id="kpiProgressBar" class="progress-bar progress-bar-success" role="progressbar" style="width: 0%; border-radius: 5px; transition: width 0.3s ease;"></div>
                            </div>
                        </div>
                        <span id="kpiProgressText" style="font-size: 12px; font-weight: 700; color: #475569; min-width: 45px; text-align: right;">0%</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- MAIN FORM -->
    <form action="<?= base_url('admin/client/save_production_tracker') ?>" method="post" id="productionTrackerForm" class="form-horizontal">
        <input type="hidden" name="client_id" value="<?= $client_id ?>">

        <?php 
        $global_idx = 1;
        foreach ($sections as $secKey => $secInfo) { 
            $fields_array = $secInfo['fields'];
            $total_sec_fields = count($fields_array);
            
            // Split fields evenly into 2 columns for a clean balanced layout
            $half = ceil($total_sec_fields / 2);
            $left_fields  = array_slice($fields_array, 0, $half, true);
            $right_fields = array_slice($fields_array, $half, null, true);
        ?>
            <div class="tracker-card" id="card_<?= $secKey ?>" style="border-left-color: <?= $secInfo['color'] ?>;">
                
                <!-- Section Header -->
                <div class="tracker-card-header">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span class="tracker-sec-icon" style="background: <?= $secInfo['color'] ?>15; color: <?= $secInfo['color'] ?>;">
                            <i class="<?= $secInfo['icon'] ?>"></i>
                        </span>
                        <div>
                            <h4 style="margin: 0; font-size: 15px; font-weight: 700; color: #1e293b;">
                                <?= $secInfo['title'] ?>
                            </h4>
                            <span style="font-size: 11px; color: #64748b;"><?= $secInfo['desc'] ?></span>
                        </div>
                    </div>
                    
                    <div style="display: flex; align-items: center; gap: 8px;">
                        <?php if ($can_edit) { ?>
                            <button type="button" class="btn btn-xs btn-default btn-sec-yes" data-target="card_<?= $secKey ?>" title="Set this section to Yes" style="font-size: 11px; border-radius: 4px; font-weight: 600;">
                                <i class="fa fa-check text-success"></i> All Yes
                            </button>
                        <?php } ?>
                        <span class="badge" style="background: <?= $secInfo['color'] ?>; font-size: 11px; font-weight: 600;">
                            <?= $total_sec_fields ?> Items
                        </span>
                    </div>
                </div>

                <!-- Section Body: 2 Balanced Columns -->
                <div class="tracker-card-body">
                    <div class="row" style="margin: 0;">
                        
                        <!-- Left Column -->
                        <div class="col-md-6 col-sm-12" style="padding: 0; border-right: 1px solid #f1f5f9;">
                            <?php foreach ($left_fields as $colName => $colLabel) { 
                                $val = !empty($tracker->$colName) ? $tracker->$colName : '';
                            ?>
                                <div class="tracker-row">
                                    <div class="tracker-label">
                                        <span class="tracker-index"><?= $global_idx++ ?></span>
                                        <span class="tracker-text" title="<?= htmlspecialchars($colLabel) ?>"><?= htmlspecialchars($colLabel) ?></span>
                                    </div>
                                    <div class="tracker-control">
                                        <select name="<?= $colName ?>" class="form-control tracker-select" data-field="<?= $colName ?>" <?= !$can_edit ? 'disabled' : '' ?>>
                                            <option value="">Select</option>
                                            <option value="Yes" <?= ($val === 'Yes') ? 'selected' : '' ?>>Yes</option>
                                            <option value="No" <?= ($val === 'No') ? 'selected' : '' ?>>No</option>
                                            <option value="N/A" <?= ($val === 'N/A') ? 'selected' : '' ?>>N/A</option>
                                        </select>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>

                        <!-- Right Column -->
                        <div class="col-md-6 col-sm-12" style="padding: 0;">
                            <?php foreach ($right_fields as $colName => $colLabel) { 
                                $val = !empty($tracker->$colName) ? $tracker->$colName : '';
                            ?>
                                <div class="tracker-row">
                                    <div class="tracker-label">
                                        <span class="tracker-index"><?= $global_idx++ ?></span>
                                        <span class="tracker-text" title="<?= htmlspecialchars($colLabel) ?>"><?= htmlspecialchars($colLabel) ?></span>
                                    </div>
                                    <div class="tracker-control">
                                        <select name="<?= $colName ?>" class="form-control tracker-select" data-field="<?= $colName ?>" <?= !$can_edit ? 'disabled' : '' ?>>
                                            <option value="">Select</option>
                                            <option value="Yes" <?= ($val === 'Yes') ? 'selected' : '' ?>>Yes</option>
                                            <option value="No" <?= ($val === 'No') ? 'selected' : '' ?>>No</option>
                                            <option value="N/A" <?= ($val === 'N/A') ? 'selected' : '' ?>>N/A</option>
                                        </select>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>

                    </div>
                </div>

            </div>
        <?php } ?>

        <!-- BOTTOM STICKY ACTION BAR -->
        <?php if ($can_edit) { ?>
            <div class="tracker-bottom-bar">
                <div class="row" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap;">
                    <div class="col-sm-6 col-xs-12">
                        <span style="color: #475569; font-size: 13px; font-weight: 600;">
                            <i class="fa fa-info-circle text-primary"></i> Review all sections and click Save to update Production Tracker.
                        </span>
                    </div>
                    <div class="col-sm-6 col-xs-12 text-right">
                        <a href="<?= base_url('admin/client/details/' . $client_id) ?>" class="btn btn-default" style="margin-right: 8px; font-weight: 600; border-radius: 6px;">
                            Cancel
                        </a>
                        <button type="submit" class="btn btn-success" style="font-weight: 700; font-size: 14px; padding: 8px 28px; border-radius: 6px; box-shadow: 0 2px 6px rgba(34, 197, 94, 0.35);">
                            <i class="fa fa-save"></i> Save Production Tracker
                        </button>
                    </div>
                </div>
            </div>
        <?php } ?>

    </form>
</div>

<style>
/* Tracker Header Visibility & Styling */
.pt-panel-heading {
    background: #1e293b !important;
    color: #ffffff !important;
    padding: 14px 20px !important;
    border-radius: 8px 8px 0 0 !important;
}
.pt-panel-heading .pt-title,
.pt-panel-heading h3,
.pt-panel-heading h4 {
    color: #ffffff !important;
    font-weight: 700 !important;
    margin: 0 !important;
}
.pt-panel-heading strong {
    color: #ffffff !important;
}
.pt-panel-heading span,
.pt-panel-heading div {
    color: #cbd5e1;
}

/* Tracker Container & Card */
.production-tracker-wrapper {
    font-family: inherit;
}
.tracker-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-left: 4px solid #2563eb;
    border-radius: 8px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.03);
    margin-bottom: 18px;
    overflow: hidden;
}
.tracker-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 12px 18px;
    background: #f8fafc;
    border-bottom: 1px solid #f1f5f9;
}
.tracker-sec-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 30px;
    height: 30px;
    border-radius: 6px;
    font-size: 14px;
}
.tracker-card-body {
    padding: 0;
    background: #ffffff;
}

/* Row Item */
.tracker-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 9px 16px;
    border-bottom: 1px solid #f1f5f9;
    background: #ffffff;
    transition: background 0.15s ease;
    min-height: 48px;
}
.tracker-row:last-child {
    border-bottom: none;
}
.tracker-row:hover {
    background: #f8fafc;
}
.tracker-label {
    display: flex;
    align-items: center;
    gap: 10px;
    flex: 1;
    padding-right: 12px;
}
.tracker-index {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: #f1f5f9;
    color: #64748b;
    font-size: 11px;
    font-weight: 700;
    flex-shrink: 0;
}
.tracker-text {
    font-size: 13px;
    font-weight: 600;
    color: #334155;
    line-height: 1.35;
}
.tracker-control {
    flex-shrink: 0;
    width: 115px;
}

/* Custom Select Dropdown with subtle badges */
.tracker-select {
    height: 30px !important;
    font-size: 12px !important;
    font-weight: 700 !important;
    border-radius: 5px !important;
    padding: 3px 8px !important;
    cursor: pointer;
    border: 1px solid #cbd5e1;
    color: #64748b;
    background-color: #ffffff;
    transition: all 0.2s ease;
}
.tracker-select:focus {
    box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.2);
    border-color: #2563eb;
    outline: none;
}
.tracker-select.val-yes {
    background-color: #ecfdf5 !important;
    color: #065f46 !important;
    border-color: #10b981 !important;
}
.tracker-select.val-no {
    background-color: #fef2f2 !important;
    color: #991b1b !important;
    border-color: #ef4444 !important;
}
.tracker-select.val-na {
    background-color: #f1f5f9 !important;
    color: #475569 !important;
    border-color: #94a3b8 !important;
}

/* KPI Summary Pills */
.kpi-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
}
.kpi-pill.kpi-yes {
    background: #ecfdf5;
    color: #065f46;
    border: 1px solid #a7f3d0;
}
.kpi-pill.kpi-no {
    background: #fef2f2;
    color: #991b1b;
    border: 1px solid #fecaca;
}
.kpi-pill.kpi-na {
    background: #f1f5f9;
    color: #475569;
    border: 1px solid #cbd5e1;
}
.kpi-pill.kpi-pending {
    background: #fffbeb;
    color: #92400e;
    border: 1px solid #fde68a;
}

/* Bottom Action Bar */
.tracker-bottom-bar {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 14px 20px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    margin-top: 15px;
}

/* Responsive adjustments */
@media (max-width: 991px) {
    .tracker-card-body .col-md-6 {
        border-right: none !important;
    }
    .tracker-card-body .col-md-6:first-child {
        border-bottom: 1px solid #f1f5f9;
    }
}
</style>

<script>
$(document).ready(function() {
    // Function to calculate and update KPI counters
    function refreshKPI() {
        var total = $('.tracker-select').length;
        var yes = 0, no = 0, na = 0, unset = 0;

        $('.tracker-select').each(function() {
            var v = $(this).val();
            $(this).removeClass('val-yes val-no val-na');
            if (v === 'Yes') {
                yes++;
                $(this).addClass('val-yes');
            } else if (v === 'No') {
                no++;
                $(this).addClass('val-no');
            } else if (v === 'N/A') {
                na++;
                $(this).addClass('val-na');
            } else {
                unset++;
            }
        });

        $('#kpiYes').text(yes);
        $('#kpiNo').text(no);
        $('#kpiNA').text(na);
        $('#kpiPending').text(unset);

        var answered = yes + no + na;
        var pct = total > 0 ? Math.round((answered / total) * 100) : 0;
        $('#kpiProgressBar').css('width', pct + '%');
        $('#kpiProgressText').text(pct + '%');
    }

    // Initialize KPI counters and colors
    refreshKPI();

    // On select change event
    $(document).on('change', '.tracker-select', function() {
        refreshKPI();
    });

    // Quick Action: Set All in Planning to Yes
    $('#btnQuickPlanningYes').on('click', function() {
        $('#card_planning .tracker-select').each(function() {
            $(this).val('Yes');
        });
        refreshKPI();
    });

    // Quick Action per section: All Yes
    $(document).on('click', '.btn-sec-yes', function() {
        var cardId = $(this).data('target');
        $('#' + cardId + ' .tracker-select').each(function() {
            $(this).val('Yes');
        });
        refreshKPI();
    });

    // Reset All
    $('#btnResetAll').on('click', function() {
        if (confirm('Are you sure you want to reset all fields to unselected?')) {
            $('.tracker-select').val('');
            refreshKPI();
        }
    });
});
</script>
