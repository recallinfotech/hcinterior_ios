<?php 
 
$user_id        = $this->session->userdata('user_id');
$user_type      = $this->session->userdata('user_type'); 
$designation_id = $this->session->userdata('designations_id');
$client_id      = $client_details->client_id;

// Check properly and seed default tasks if none exist
$this->db->where('client_id', $client_id);
$existing = $this->db->get('tbl_client_timeline')->num_rows();

if ($existing == 0) {

    $tasks = [
        'KT meetings done',
        'documentation',
        'call to cx',
        'cx end documenattion done',
        'floor protection order',
        'electrical material order',
        'plumbing material order',
        'Demolition',
        'debris removal',
        'civil material order',
        'brick work + few repairing',
        'plaster',
        'falceiling gypsum with ceiling electrical',
        'Kitchen ceiling (punning)',
        'wall punning',
        'internal plumbing of kitchen',
        'internal plumbing of washrooms 2nos',
        'water proofing other areas on plater',
        'slab casting',
        'PCC of bathroom',
        'Tiling bathroom',
        'tiling of all rooms and living and kitchen',
        'SS gate order',
        'Repairing of chiseling and dhar core',
        'validation',
        'Wall electrical',
        'Aluminium measurement',
        'ceiling light installation',
        'Putty & primer base coat',
        'cleaning of all civil and debris',
        'dispatch',
        'carpenter align same day hardware check with BOM and hardware list',
        'mail to factory if wooden 1st slot and final slot have gap more hen 3 days',
        'kitchen counter top installation & dedo tile isnatllation',
        'handover',
        'deepcleaning',
        'make snag list',
        'closing with final touchup Final touchup'
    ];

    foreach ($tasks as $task) {
        $this->db->insert('tbl_client_timeline', [
            'client_id' => $client_id,
            'task_name' => $task
        ]);
    }
}

// Fetch all timeline tasks
$this->db->where('client_id', $client_id);
$this->db->order_by('id','ASC');
$timeline = $this->db->get('tbl_client_timeline')->result();

$can_edit = ($user_type == 1 || check_permission('execution_timeline_edit'));
$can_view = ($user_type == 1 || check_permission('execution_timeline_only_view') || $can_edit);

// Filter tasks that have entries (start_date or end_date filled)
$entered_timeline = [];
if (!empty($timeline)) {
    foreach ($timeline as $row) {
        if (!empty($row->start_date) || !empty($row->end_date)) {
            $entered_timeline[] = $row;
        }
    }
}
?>

<section class="panel panel-custom">
    <div class="panel-heading" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:10px;">
        <div class="panel-title">
            <strong>Execution Timeline</strong>
            <?php if (!empty($entered_timeline)): ?>
                <span class="badge" style="background-color: #23b7e5; margin-left: 8px; font-weight: normal; font-size: 11px;">
                    <?= count($entered_timeline) ?> / <?= count($timeline) ?> Tasks Active
                </span>
            <?php endif; ?>
        </div>

        <div>
            <?php if ($can_edit): ?>
                <button type="button" class="btn btn-sm btn-primary" id="btn_toggle_edit_timeline">
                    <i class="fa fa-pencil"></i> <?= empty($entered_timeline) ? 'Enter Timeline Dates' : 'Edit / Update Timeline' ?>
                </button>
                <button type="button" class="btn btn-sm btn-default" id="btn_cancel_edit_timeline" style="display: none;">
                    <i class="fa fa-eye"></i> View Display
                </button>
            <?php endif; ?>
        </div>
    </div>

    <div class="panel-body">

        <?php if (!$can_view): ?>
            <div class="alert alert-danger">
                <i class="fa fa-lock"></i> You do not have permission to view the execution timeline.
            </div>
        <?php else: ?>

            <!-- ========================================== -->
            <!-- 1. VIEW MODE (Displays ONLY Entered Tasks) -->
            <!-- ========================================== -->
            <div id="timeline_view_section">
                <?php if (empty($entered_timeline)): ?>
                    <div class="text-center" style="padding: 40px 20px; background: #fafafa; border: 1px dashed #dcdcdc; border-radius: 6px;">
                        <i class="fa fa-calendar-times-o" style="font-size: 42px; color: #b4bcc2; margin-bottom: 12px; display: block;"></i>
                        <h4 style="font-weight: 600; color: #555; margin-bottom: 8px;">No Timeline Tasks Scheduled</h4>
                        <p class="text-muted" style="max-width: 450px; margin: 0 auto 15px;">
                            Currently, no tasks have start or end dates entered. Only tasks with dates will be displayed here.
                        </p>
                        <?php if ($can_edit): ?>
                            <button type="button" class="btn btn-primary" onclick="$('#btn_toggle_edit_timeline').click();">
                                <i class="fa fa-pencil"></i> Enter Timeline Dates
                            </button>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-striped table-bordered table-hover" style="margin-bottom: 0;">
                            <thead>
                                <tr style="background-color: #f7f9fa;">
                                    <th width="50" class="text-center">#</th>
                                    <th>Task Name</th>
                                    <th width="160" class="text-center">Start Date</th>
                                    <th width="160" class="text-center">End Date</th>
                                    <th width="120" class="text-center">Duration</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $i = 1;
                                foreach ($entered_timeline as $row): 
                                    $rowClass = ($row->task_name == 'validation') ? 'validation-row' : '';
                                ?>
                                    <tr class="<?= $rowClass ?>">
                                        <td class="text-center" style="vertical-align: middle;"><?= $i++; ?></td>
                                        <td style="vertical-align: middle;">
                                            <strong style="font-size: 13px;"><?= html_escape($row->task_name) ?></strong>
                                        </td>
                                        <td class="text-center" style="vertical-align: middle;">
                                            <?php if (!empty($row->start_date)): ?>
                                                <span class="label label-info" style="font-size: 11px; padding: 4px 8px; font-weight: 500;">
                                                    <i class="fa fa-calendar"></i> <?= date('d-m-Y', strtotime($row->start_date)) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center" style="vertical-align: middle;">
                                            <?php if (!empty($row->end_date)): ?>
                                                <span class="label label-success" style="font-size: 11px; padding: 4px 8px; font-weight: 500;">
                                                    <i class="fa fa-calendar-check-o"></i> <?= date('d-m-Y', strtotime($row->end_date)) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-center" style="vertical-align: middle;">
                                            <?php if (isset($row->duration) && $row->duration !== null && $row->duration !== ''): ?>
                                                <span class="badge" style="background-color: #7266ba; font-size: 11px; padding: 4px 8px;">
                                                    <?= $row->duration ?> <?= ($row->duration == 1) ? 'Day' : 'Days' ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">-</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <!-- ========================================== -->
            <!-- 2. EDIT MODE (Full Table to Update Dates)  -->
            <!-- ========================================== -->
            <?php if ($can_edit): ?>
                <div id="timeline_edit_section" style="display: none;">
                    <div class="alert alert-info" style="margin-bottom: 15px; border-left: 4px solid #23b7e5;">
                        <i class="fa fa-info-circle"></i> <strong>Edit Mode:</strong> 
                        Enter or update the <strong>Start Date</strong> and <strong>End Date</strong> for tasks below. 
                        Only tasks with dates entered will appear on the outside display table.
                    </div>

                    <form action="<?= base_url('admin/client/update_timeline') ?>" method="post" id="form_update_timeline">
                        <input type="hidden" name="client_id" value="<?= $client_details->client_id ?>">

                        <div class="table-responsive">
                            <table class="table table-striped table-bordered table-hover">
                                <thead>
                                    <tr style="background-color: #f7f9fa;">
                                        <th width="50" class="text-center">#</th>
                                        <th>Task Name</th>
                                        <th width="190">Start Date</th>
                                        <th width="190">End Date</th>
                                        <th width="100" class="text-center">Days</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($timeline)): 
                                        $j = 1;
                                        foreach ($timeline as $row): 
                                            $rowClass = ($row->task_name == 'validation') ? 'validation-row' : '';
                                    ?>
                                        <tr class="<?= $rowClass ?>">
                                            <td class="text-center" style="vertical-align: middle;"><?= $j++; ?></td>
                                            <td style="vertical-align: middle;">
                                                <?= html_escape($row->task_name) ?>
                                                <input type="hidden" name="tasks[<?= $row->id ?>][id]" value="<?= $row->id ?>">
                                            </td>
                                            <td>
                                                <input type="date"
                                                       class="form-control input-sm time_line_start_date"
                                                       name="tasks[<?= $row->id ?>][start_date]"
                                                       value="<?= !empty($row->start_date) ? date('Y-m-d', strtotime($row->start_date)) : '' ?>">
                                            </td>
                                            <td>
                                                <input type="date"
                                                       class="form-control input-sm time_line_end_date"
                                                       name="tasks[<?= $row->id ?>][end_date]"
                                                       value="<?= !empty($row->end_date) ? date('Y-m-d', strtotime($row->end_date)) : '' ?>">
                                            </td>
                                            <td class="text-center duration" style="vertical-align: middle; font-weight: 600;">
                                                <?= (isset($row->duration) && $row->duration !== null && $row->duration !== '') ? $row->duration : '' ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; 
                                    endif; ?>
                                </tbody>
                            </table>
                        </div>

                        <div style="margin-top: 15px; display: flex; justify-content: space-between; align-items: center;">
                            <button type="button" class="btn btn-default" id="btn_cancel_edit_bottom">
                                <i class="fa fa-times"></i> Cancel
                            </button>
                            <button type="submit" class="btn btn-success">
                                <i class="fa fa-check"></i> Update Timeline
                            </button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>

        <?php endif; ?>

    </div>
</section>

<script>
$(document).ready(function() {

    // Toggle to Edit Mode
    $('#btn_toggle_edit_timeline').on('click', function() {
        $('#timeline_view_section').slideUp(200);
        $('#timeline_edit_section').slideDown(200);
        $('#btn_toggle_edit_timeline').hide();
        $('#btn_cancel_edit_timeline').show();
    });

    // Toggle back to View Mode
    $('#btn_cancel_edit_timeline, #btn_cancel_edit_bottom').on('click', function() {
        $('#timeline_edit_section').slideUp(200);
        $('#timeline_view_section').slideDown(200);
        $('#btn_cancel_edit_timeline').hide();
        $('#btn_toggle_edit_timeline').show();
    });

    // Duration calculation on date change
    $(document).on('change', '.time_line_start_date, .time_line_end_date', function(){
        var row = $(this).closest('tr');
        var start = row.find('.time_line_start_date').val();
        var end   = row.find('.time_line_end_date').val();

        if (start && end) {
            // Safe split method (no timezone shift issue)
            var sArr = start.split("-");
            var eArr = end.split("-");

            var s = new Date(sArr[0], sArr[1] - 1, sArr[2]);
            var e = new Date(eArr[0], eArr[1] - 1, eArr[2]);

            var diff = Math.round((e - s) / (1000 * 60 * 60 * 24));

            row.find('.duration').text(diff >= 0 ? diff : 0);
        } else {
            row.find('.duration').text('');
        }
    });

});
</script>

<style>
.validation-row {
    background-color: #eb9898 !important;
    font-weight: bold;
    font-size: 15px;
}
.validation-row td {
    background-color: #eb9898 !important;
}
</style>
