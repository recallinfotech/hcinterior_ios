<script src="<?php echo base_url(); ?>assets/plugins/bootstrap-tagsinput/fm.tagator.jquery.js"></script>

<?= message_box('success'); ?>
<?= message_box('error');
$created = can_action('55', 'created');
$edited = can_action('55', 'edited');
$deleted = can_action('55', 'deleted');
$designation_id = $this->session->userdata('designations_id');
$kanban = $this->session->userdata('leads_kanban');
$uri_segment = $this->uri->segment(4);
if (!empty($kanban)) {
    $k_leads = 'kanban';
} elseif ($uri_segment == 'kanban') {
    $k_leads = 'kanban';
} else {
    $k_leads = 'list';
}

if ($k_leads == 'kanban') {
    $text = 'list';
    $btn = 'purple';
} else {
    $text = 'kanban';
    $btn = 'danger';
}
?>
<div class="row mb-lg">


    <?php if ($text == 'kanban') {
        $type = $this->uri->segment(4);
        $id = $this->uri->segment(5);
    ?>
    <?php } ?>
</div>
<div class="row">
    <div class="col-sm-12">

        <?php if ($k_leads == 'kanban') { ?>
        <link rel="stylesheet" href="<?= base_url() ?>assets/plugins/kanban/kan-app.css" />
        <div class="app-wrapper">
            <p class="total-card-counter" id="totalCards"></p>
            <div class="board" id="board"></div>
        </div>
        <?php include_once 'assets/plugins/kanban/leads_kan-app.php'; ?>
        <?php } else { ?>
        <?php if (!empty($created) || !empty($edited) || $designation_id == 158) {
            ?>

        <?php
$user_id = $this->session->userdata('user_id');
$this->db->where('user_id', $user_id);
$current_user = $this->db->get('tbl_account_details')->row();
//print_r($user_id);
$is_team_leader = !empty($current_user) && $current_user->team_leader == 1;
$is_regional_manager = !empty($current_user) && $current_user->regional_manager == 1;
$is_admin = $this->session->userdata('user_type') == 1;
$designation_id     = $this->session->userdata('designations_id');
?>
        <?php if ($is_admin || $is_team_leader || $is_regional_manager || $designation_id == 158) { ?>

        <div class="btn-group pull-right btn-with-tooltip-group _filter_data filtered" data-toggle="tooltip"
            data-title="<?php echo lang('filter_by'); ?>">
            <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true"
                aria-expanded="false">
                <i class="fa fa-filter" aria-hidden="true"></i> Activities
            </button>
            <div class="dropdown-menu group animated zoomIn" style="width:250px; padding:10px;">
                <div class="form-group" style="margin-bottom:0;">
                    <label for="activity_filter">Activities </label>
                    <select class="form-control" name="activity_filter" id="activity_filter">
                        <option value="" selected="">All Leads</option>
                        <option value="no_activity">No Activities</option>
                        <option value="has_activity">With Activities</option>
                    </select>
                </div>
            </div>
        </div>



        <div class="btn-group pull-right btn-with-tooltip-group _filter_data filtered" data-toggle="tooltip"
            data-title="<?php echo lang('filter_by'); ?>">
            <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true"
                aria-expanded="false">
                <i class="fa fa-filter" aria-hidden="true"></i><?= lang('Region') ?>
            </button>
            <div class="dropdown-menu group animated zoomIn" style="width:300px; padding:10px;">

                <div class="form-group">
                    <label for="region_filter">Region </label>

                    <select class="form-control" name="region" id="region_filter" data-parsley-id="20">
                        <option value="" selected="">Select Region</option>
                        <option value="Noida">Noida</option>
                        <option value="Gurugram">Gurugram</option>
                        <option value="Faridabad">Faridabad</option>
                    </select>

                </div>

            </div>
        </div>

        <div class="btn-group pull-right btn-with-tooltip-group _filter_data filtered" data-toggle="tooltip"
            data-title="<?php echo lang('filter_by'); ?>">
            <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true"
                aria-expanded="false">
                <i class="fa fa-filter" aria-hidden="true"></i><?= lang('Sub Status') ?>
            </button>
            <div class="dropdown-menu group animated zoomIn" style="width:300px; padding:10px;">

                <div class="form-group">
                    <label for="department_filter">Sub Status </label>


                    <select class="form-control" name="sub_status" id="sub_status_filter">

                        <option value="">Select Sub Status </option>
                        <option value="Meeting Done">Meeting Done </option>
                        <option value="Lost">Lost </option>
                        <option value="Nap">Nap </option>
                        <option value="Won">Won </option>
                        <option value="Lost after meeting done">Lost after meeting done </option>
                        <option value="Special">Special </option>
                    </select>

                </div>


            </div>
        </div>


        <div class="btn-group pull-right btn-with-tooltip-group _filter_data filtered" data-toggle="tooltip"
            data-title="<?php echo lang('filter_by'); ?>">
            <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true"
                aria-expanded="false">
                <i class="fa fa-filter" aria-hidden="true"></i><?= lang('Lead Status') ?>
            </button>
            <div class="dropdown-menu group animated zoomIn" style="width:300px; padding:10px;">

                <div class="form-group">
                    <label for="department_filter">Lead Status </label>
                    <?php
                    $cached_lead_statuses = $this->db
                        ->order_by('order_no', 'ASC')
                        ->get('tbl_lead_status')
                        ->result();
                    ?>

                    <select class="form-control" name="lead_status" id="lead_status_filter">
                        <option value="">Select Lead Status</option>
                        <?php foreach ($cached_lead_statuses as $status): ?>
                        <option value="<?= htmlspecialchars($status->lead_status_id) ?>">
                            <?= htmlspecialchars($status->lead_status) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>

                </div>


            </div>
        </div>

       <div class="btn-group pull-right btn-with-tooltip-group _filter_data filtered" data-toggle="tooltip"
            data-title="<?php echo lang('filter_by'); ?>">
            <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true"
                aria-expanded="false">
                <i class="fa fa-filter" aria-hidden="true"></i><?= lang('Team Wise') ?>
            </button>
            <div class="dropdown-menu group animated zoomIn" style="width:300px; padding:10px;">

                <div class="form-group">
                    <label for="department_filter">Team</label>
                    <select class="form-control" id="department_filter" name="department_id">
                        <option value="">-- Select Team --</option>
                     </select>

                     <!-- <?php
$designation_id = $this->session->userdata('designations_id');
print_r($designation_id);
$this->db->where('designations_id', $designation_id);
$designation = $this->db->get('tbl_designations')->row();
?>

<select class="form-control" id="" name="department_id">
    <option value="">-- Select Team --</option>

    <?php if (!empty($designation)) { ?>
        <option value="<?= $designation->designations_id ?>">
            <?= $designation->designations ?>
        </option>
    <?php } ?>
</select> -->
                </div>


            </div>
        </div>



  <?php if ($is_admin || $is_regional_manager || $designation_id == 158){ ?>
        <div class="btn-group pull-right btn-with-tooltip-group _filter_data filtered" data-toggle="tooltip"
            data-title="<?php echo lang('filter_by'); ?>">
            <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true"
                aria-expanded="false">
                <i class="fa fa-filter" aria-hidden="true"></i><?= lang('assigned_to') ?>
            </button>
            <div class="dropdown-menu group animated zoomIn" style="width:300px; padding:10px;">



                <div class="form-group">
                    <label>Department</label>
                    <select class="form-control" id="department_select">
                        <option value="">Select Department</option>
                        <?php
        $departments = $this->db->where('associate_with', 4)->get('tbl_departments')->result();
        foreach ($departments as $dept) {
            echo "<option value='{$dept->departments_id}'>{$dept->deptname}</option>";
        }
        ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>User</label>
                    <select class="form-control" id="user_select">
                        <option value="">Select User</option>
                    </select>
                </div>




            </div>
        </div>

<?php } else { ?>

<div class="btn-group pull-right btn-with-tooltip-group _filter_data filtered" data-toggle="tooltip"
            data-title="<?php echo lang('filter_by'); ?>">
            <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true"
                aria-expanded="false">
                <i class="fa fa-filter" aria-hidden="true"></i><?= lang('assigned_to') ?>
            </button>
            <div class="dropdown-menu group animated zoomIn" style="width:300px; padding:10px;">



                <div class="form-group">
                    <label>Department</label>
                    <select class="form-control" id="department_select">
                        <option value="">Select Department</option>
                       <?php
 
// Check karo ki login user kisi department ka head hai ya nahi
$this->db->select('departments_id, deptname');
$this->db->where('department_head_id', $user_id);
$this->db->where('associate_with', 4);
$department = $this->db->get('tbl_departments')->result();

if (!empty($department)) {
    // Department Head -> sirf apna department
    $departments = $department;
} else {
    // Baaki sab -> saare departments (associate_with = 4)
    $this->db->where('associate_with', 4);
    $departments = $this->db->get('tbl_departments')->result();
}

foreach ($departments as $dept) {
    echo "<option value='{$dept->departments_id}'>{$dept->deptname}</option>";
}
?>
                    </select>
                </div>

                <div class="form-group">
                    <label>User</label>
                    <select class="form-control" id="user_select">
                        <option value="">Select User</option>
                    </select>
                </div>




            </div>
        </div>


<?php } ?>
        <div class="btn-group pull-right btn-with-tooltip-group _filter_data filtered" data-toggle="tooltip"
            data-title="<?php echo lang('filter_by'); ?>">
            <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true"
                aria-expanded="false">
                <i class="fa fa-filter" aria-hidden="true"></i> Budget Filter
            </button>
            <div class="dropdown-menu group animated zoomIn" style="width:300px;">
                <ul class="dropdown-menu-left" style="padding:10px;   list-style: none;" id="budget_filter">
                    <li>
                        <label><?= lang('Budget from') ?> (₹)</label>
                        <input type="number" class="form-control input-sm filter_budget" id="filter_budget_from">
                    </li>
                    <li class="mt-2">
                        <label><?= lang('Budget to') ?> (₹)</label>
                        <input type="number" class="form-control input-sm filter_budget" id="filter_budget_to">
                    </li>
                    <li class="mt-2 text-right">
                        <button class="  btn btn-sm btn-primary" id="apply_budget_filter"><?= lang('apply') ?></button>
                    </li>
                </ul>

            </div>
        </div>

        <div class="btn-group pull-right btn-with-tooltip-group _filter_data filtered" data-toggle="tooltip"
            data-title="<?php echo lang('filter_by'); ?>">
            <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true"
                aria-expanded="false">
                <i class="fa fa-filter" aria-hidden="true"></i>Forworded Leads Date Filter
            </button>
            <div class="dropdown-menu group animated zoomIn" style="width:300px;">
                <ul class="dropdown-menu-left" style="padding:10px;   list-style: none;" id="forworede_lead_filter">


                    <li>
                        <label><?= lang('from_date') ?></label>
                        <input class="form-control datepicker" type="text" placeholder="<?= lang('Start Date') ?>"
                            id="forward_from_date" name="forward_from_date" data-date-format="<?= config_item('date_picker_format'); ?>">

                       

                    </li>
                    <li class="mt-2">
                        <label><?= lang('to_date') ?></label>
                        <input type="text" class="form-control datepicker " name="forward_to_date" id="forward_to_date"
                            placeholder="<?= lang('End Date') ?>"
                            data-date-format="<?= config_item('date_picker_format'); ?>">
                    </li>
                    <li class="mt-2 text-right">
                        <button class="btn btn-sm btn-primary" id="apply_forwored_date_filter"><?= lang('apply') ?></button>
                    </li>


                </ul>

            </div>
        </div>


        <div class="btn-group pull-right btn-with-tooltip-group _filter_data filtered" data-toggle="tooltip"
            data-title="<?php echo lang('filter_by'); ?>">
            <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true"
                aria-expanded="false">
                <i class="fa fa-filter" aria-hidden="true"></i> Date Filter
            </button>
            <div class="dropdown-menu group animated zoomIn" style="width:300px;">
                <ul class="dropdown-menu-left" style="padding:10px;   list-style: none;" id="created_time_filter">


                    <li>
                        <label><?= lang('from_date') ?></label>
                        <input class="form-control datepicker" type="text" placeholder="<?= lang('Start Date') ?>"
                            id="filter_from_date" data-date-format="<?= config_item('date_picker_format'); ?>">
                    </li>
                    <li class="mt-2">
                        <label><?= lang('to_date') ?></label>
                        <input type="text" class="form-control datepicker " id="filter_to_date"
                            placeholder="<?= lang('End Date') ?>"
                            data-date-format="<?= config_item('date_picker_format'); ?>">
                    </li>
                    <li class="mt-2 text-right">
                        <button class="btn btn-sm btn-primary" id="apply_date_filter"><?= lang('apply') ?></button>
                    </li>


                </ul>

            </div>
        </div>

        <div class="btn-group pull-right btn-with-tooltip-group _filter_data filtered" data-toggle="tooltip"
            data-title="<?php echo lang('filter_by'); ?>">
            <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true"
                aria-expanded="false">
                <i class="fa fa-filter" aria-hidden="true"></i> All
            </button>
            <ul class="dropdown-menu group animated zoomIn" style="width:300px;">
                <li class="filter_by all_filter" id="all"><a href="#"><?php echo lang('all'); ?></a></li>
                <li class="divider"></li>
                <li class="filter_by" id="no_activity"><a href="#">No Activities</a></li>
                <div class="clearfix"></div>
                <li class="filter_by" id="converted"><a href="#"><?php echo lang('converted'); ?></a></li>
                <li class="filter_by" id="assigned_to_me"><a href="#"><?php echo lang('assigned_to_me'); ?></a></li>
                <?php if (admin()) { ?>
                <li class="filter_by" id="everyone">
                    <a href="#"><?php echo lang('assigned_to') . ' ' . lang('everyone'); ?></a>
                </li>
                <?php } ?>
                <?php if ($is_admin || $is_regional_manager || $designation_id == 158) { ?>
                <li class="dropdown-submenu pull-left  " id="from_account">
                    <a href="#" tabindex="-1"><?php echo lang('by') . ' ' . lang('source'); ?></a>
                    <ul class="dropdown-menu dropdown-menu-left from_account" style="">
                        <?php
                            $asource_info = $this->db->get('tbl_lead_source')->result();
                                    if (!empty($asource_info)) {
                                        foreach ($asource_info as $v_source) {
                                    ?>
                        <li class="filter_by" id="<?= $v_source->lead_source_id ?>" search-type="by_source">
                            <a href="#"><?php echo $v_source->lead_source; ?></a>
                        </li>
                        <?php }
                                    }
                                    ?>
                    </ul>
                </li>
                <?php } ?>
                <!-- <div class="clearfix"></div>

                <li class="dropdown-submenu pull-left " id="to_account">
                    <a href="#" tabindex="-1"><?php echo lang('by') . ' ' . lang('status'); ?></a>
                    <ul class="dropdown-menu dropdown-menu-left to_account" style="">
                        <?php
                                    $astatus_info = $this->db->get('tbl_lead_status')->result();
                                    if (!empty($astatus_info)) {
                                        foreach ($astatus_info as $v_status) {
                                    ?>
                        <li class="filter_by" id="<?= $v_status->lead_status_id ?>" search-type="by_status">
                            <a href="#"><?php echo $v_status->lead_status; ?></a>
                        </li>
                        <?php } ?>
                        <div class="clearfix"></div>
                        <?php } ?>
                    </ul>
                </li> -->
            </ul>
        </div>
        <?php } else { ?>


        <div class="btn-group pull-right btn-with-tooltip-group _filter_data filtered" data-toggle="tooltip"
            data-title="<?php echo lang('filter_by'); ?>">
            <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true"
                aria-expanded="false">
                <i class="fa fa-filter" aria-hidden="true"></i><?= lang('Lead Status') ?>
            </button>
            <div class="dropdown-menu group animated zoomIn" style="width:300px; padding:10px;">

                <div class="form-group">
                    <label for="department_filter">Lead Status </label>
                    <?php
                    if (!isset($cached_lead_statuses)) {
                        $cached_lead_statuses = $this->db->order_by('order_no', 'ASC')->get('tbl_lead_status')->result();
                    }
                    ?>

                    <select class="form-control" name="lead_status" id="lead_status_filter">
                        <option value="">Select Lead Status</option>
                        <?php foreach ($cached_lead_statuses as $status): ?>
                        <option value="<?= htmlspecialchars($status->lead_status_id) ?>">
                            <?= htmlspecialchars($status->lead_status) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>

                </div>


            </div>
        </div>


        <div class="btn-group pull-right btn-with-tooltip-group _filter_data filtered" data-toggle="tooltip"
            data-title="<?php echo lang('filter_by'); ?>">
            <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true"
                aria-expanded="false">
                <i class="fa fa-filter" aria-hidden="true"></i>Forworded Leads Date Filter
            </button>
            <div class="dropdown-menu group animated zoomIn" style="width:300px;">
                <ul class="dropdown-menu-left" style="padding:10px;   list-style: none;" id="forworede_lead_filter">


                    <li>
                        <label><?= lang('from_date') ?></label>
                        <input class="form-control datepicker" type="text" placeholder="<?= lang('Start Date') ?>"
                            id="forward_from_date" name="forward_from_date" data-date-format="<?= config_item('date_picker_format'); ?>">

                       

                    </li>
                    <li class="mt-2">
                        <label><?= lang('to_date') ?></label>
                        <input type="text" class="form-control datepicker " name="forward_to_date" id="forward_to_date"
                            placeholder="<?= lang('End Date') ?>"
                            data-date-format="<?= config_item('date_picker_format'); ?>">
                    </li>
                    <li class="mt-2 text-right">
                        <button class="btn btn-sm btn-primary" id="apply_forwored_date_filter"><?= lang('apply') ?></button>
                    </li>


                </ul>

            </div>
        </div>

        <div class="btn-group pull-right btn-with-tooltip-group _filter_data filtered" data-toggle="tooltip"
            data-title="<?php echo lang('filter_by'); ?>">
            <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true"
                aria-expanded="false">
                <i class="fa fa-filter" aria-hidden="true"></i> Activities
            </button>
            <div class="dropdown-menu group animated zoomIn" style="width:250px; padding:10px;">
                <div class="form-group" style="margin-bottom:0;">
                    <label for="activity_filter">Activities </label>
                    <select class="form-control" name="activity_filter" id="activity_filter">
                        <option value="" selected="">All Leads</option>
                        <option value="no_activity">No Activities</option>
                        <option value="has_activity">With Activities</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="btn-group pull-right btn-with-tooltip-group _filter_data filtered" data-toggle="tooltip"
            data-title="<?php echo lang('filter_by'); ?>">
            <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true"
                aria-expanded="false">
                <i class="fa fa-filter" aria-hidden="true"></i><?= lang('Region') ?>
            </button>
            <div class="dropdown-menu group animated zoomIn" style="width:300px; padding:10px;">

                <div class="form-group">
                    <label for="region_filter">Region </label>

                    <select class="form-control" name="region" id="region_filter" data-parsley-id="20">
                        <option value="" selected="">Select Region</option>
                        <option value="Noida">Noida</option>
                        <option value="Gurugram">Gurugram</option>
                        <option value="Faridabad">Faridabad</option>
                    </select>

                </div>

            </div>
        </div>

        <div class="btn-group pull-right btn-with-tooltip-group _filter_data filtered" data-toggle="tooltip"
            data-title="<?php echo lang('filter_by'); ?>">
            <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true"
                aria-expanded="false">
                <i class="fa fa-filter" aria-hidden="true"></i><?= lang('Sub Status') ?>
            </button>
            <div class="dropdown-menu group animated zoomIn" style="width:300px; padding:10px;">

                <div class="form-group">
                    <label for="department_filter">Sub Status </label>
                    <select class="form-control" name="sub_status" id="sub_status_filter">
                        <option value="">Select Sub Status </option>
                        <option value="Meeting Done">Meeting Done </option>
                        <option value="Lost">Lost </option>
                        <option value="Nap">Nap </option>
                        <option value="Won">Won </option>
                        <option value="Lost after meeting done">Lost after meeting done </option>
                        <option value="Special">Special </option>
                    </select>
                </div>
            </div>
        </div>

        <div class="btn-group pull-right btn-with-tooltip-group _filter_data filtered" data-toggle="tooltip"
            data-title="<?php echo lang('filter_by'); ?>">
            <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true"
                aria-expanded="false">
                <i class="fa fa-filter" aria-hidden="true"></i> More
            </button>
            <ul class="dropdown-menu group animated zoomIn" style="width:300px;">
                <li class="filter_by all_filter" id="all"><a href="#"><?php echo lang('all'); ?></a></li>
                <li class="divider"></li>
                <li class="filter_by" id="no_activity"><a href="#">No Activities</a></li>






                <!-- <div class="clearfix"></div>

                <li class="dropdown-submenu pull-left " id="to_account">
                    <a href="#" tabindex="-1"><?php echo lang('by') . ' ' . lang('status'); ?></a>
                    <ul class="dropdown-menu dropdown-menu-left to_account" style="">
                        <?php
                                    $astatus_info = $this->db->get('tbl_lead_status')->result();
                                    if (!empty($astatus_info)) {
                                        foreach ($astatus_info as $v_status) {
                                    ?>
                        <li class="filter_by" id="<?= $v_status->lead_status_id ?>" search-type="by_status">
                            <a href="#"><?php echo $v_status->lead_status; ?></a>
                        </li>
                        <?php }
                                        ?>
                        <div class="clearfix"></div>
                        <?php } ?>
                    </ul>
                </li> -->
            </ul>
        </div>
        <div class="btn-group pull-right btn-with-tooltip-group _filter_data filtered" data-toggle="tooltip"
            data-title="<?php echo lang('filter_by'); ?>">
            <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true"
                aria-expanded="false">
                <i class="fa fa-filter" aria-hidden="true"></i> Date Filter
            </button>
            <div class="dropdown-menu group animated zoomIn" style="width:300px;">
                <ul class="dropdown-menu-left" style="padding:10px;   list-style: none;" id="created_time_filter">


                    <li>
                        <label><?= lang('from_date') ?></label>
                        <input class="form-control datepicker" type="text" placeholder="<?= lang('Start Date') ?>"
                            id="filter_from_date" data-date-format="<?= config_item('date_picker_format'); ?>">
                    </li>
                    <li class="mt-2">
                        <label><?= lang('to_date') ?></label>
                        <input type="text" class="form-control datepicker " id="filter_to_date"
                            placeholder="<?= lang('End Date') ?>"
                            data-date-format="<?= config_item('date_picker_format'); ?>">
                    </li>
                    <li class="mt-2 text-right">
                        <button class="btn btn-sm btn-primary" id="apply_date_filter"><?= lang('apply') ?></button>
                    </li>


                </ul>

            </div>


        </div>
        <?php } ?>
        <div class="nav-tabs-custom">
            <!-- Tabs within a box -->
            <ul class="nav nav-tabs">
                <li class="<?= $active == 1 ? 'active' : ''; ?>"><a
                        href="<?= base_url('admin/leads') ?>"><?= lang('all_leads') ?></a>
                </li>


                <?php if ($is_admin || $is_team_leader || $is_regional_manager) { ?>
                <li class="<?= $active == 2 ? 'active' : ''; ?>"><a
                        href="<?= base_url('admin/leads/create') ?>"><?= lang('new_leads') ?></a>
                </li>
                <li><a class="import" href="<?= base_url() ?>admin/leads/import_leads"><?= lang('import_leads') ?></a>
                </li>
                <li><a class="import" href="<?= base_url() ?>admin/leads/call_logs"><?= lang('Call Recording') ?></a>
                </li>
                <?php } ?>

                <li><a class="import"
                        href="<?= base_url() ?>admin/leads/reminder_today"><?= lang('Reminder List') ?></a>
                </li>
                <li><a class="import"
                        href="<?= base_url() ?>admin/leads/lead_status_log"><?= lang('Status Log') ?></a>
                </li>

            </ul>
            <style type="text/css">
            .custom-bulk-button {
                display: initial;
            }
            </style>
            <div class="tab-content bg-white">
                <!-- ************** general *************-->
                <div class="tab-pane <?= $active == 1 ? 'active' : ''; ?>" id="manage">
                    <?php } else { ?>
                    <div class="panel panel-custom">
                        <header class="panel-heading ">
                            <div class="panel-title"><strong><?= lang('all_leads') ?></strong></div>
                        </header>
                        <?php } ?>

                        <div class="table-responsive">
                            <table class="table table-striped DataTables bulk_table" id="DataTables" cellspacing="0"
                                width="100%">
                                <thead>
                                    <tr>
                                         <?php if ($is_admin || $is_regional_manager) { ?>
                                        <th data-orderable="false">
                                            <div class="checkbox c-checkbox">
                                                <label class="needsclick">
                                                    <input id="select_all" type="checkbox">
                                                    <span class="fa fa-check"></span></label>
                                            </div>
                                        </th>
                                        <?php } ?>
                                        <!-- <th><?= lang('lead_name') ?></th> -->
                                        <th><?= lang('contact_name') ?></th>
                                        <!-- <th><?= lang('email') ?></th> -->
                                        <th><?= lang('phone') ?></th>
                                       <!-- <th><?= lang('city') ?></th>-->
									    <?php if ($is_admin  || $is_regional_manager || $designation_id == 158) { ?>
                                        <th><?= lang('Status Logs') ?></th>
										<?php } ?>
                                        <!-- <th><?= lang('tags') ?></th> -->
                                        <?php if ($is_admin || $is_regional_manager || $designation_id == 158) { ?>
                                        <th><?= lang('lead_source') ?></th>
										<th><?= lang('city') ?></th>
                                        <?php } ?>
                                        <th><?= lang('status') ?></th>
                                      <th width="200"><?= lang('Presales Remark') ?></th>  
                                        <!-- <th><?= lang('Sub Status') ?></th> -->
                                    
										<?php  if($is_admin || $is_regional_manager || $designation_id == 3 || $designation_id == 158) { ?>
										 <th><?= lang('Lead Date') ?></th>
										
										<?php } ?>
										<!-- <th><?= lang('Forword Date') ?></th>-->
										
                                        <th><?= lang('Budget') ?></th>
                                        <!-- <th><?= lang('Follow Date ') ?></th> -->
                                        <th><?= lang('assigned_to') ?></th>
                                        <?php $show_custom_fields = custom_form_table(5, null);
                                            if (!empty($show_custom_fields)) {
                                                foreach ($show_custom_fields as $c_label => $v_fields) {
                                                    if (!empty($c_label)) {
                                            ?>
                                        <th><?= $c_label ?> </th>
                                        <?php }
                                                }
                                            }
                                            ?>
                                        <th class="col-options no-sort"><?= lang('action') ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                              
                                <script type="text/javascript">
$(document).ready(function() {
    list = base_url + "admin/leads/leadList";
    bulk_url = base_url + "admin/leads/bulk_delete"; // Not directly used in assign, but good to keep

    // --- Check for Toastr availability and load if not present (optional, but good for robust code) ---
    // If you're confident Toastr is always loaded before this script, you can remove this block.
    if (typeof toastr === 'undefined') {
        // Dynamically load Toastr if not found
        $('head').append('<link rel="stylesheet" type="text/css" href="//cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">');
        $.getScript('//cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js', function() {
            console.log('Toastr loaded dynamically.');
            toastr.options = {
                "closeButton": true,
                "progressBar": true,
                "positionClass": "toast-top-right",
                "timeOut": "5000"
            };
        });
    } else {
        toastr.options = {
            "closeButton": true,
            "progressBar": true,
            "positionClass": "toast-top-right",
            "timeOut": "5000"
        };
    }
    // --- End Toastr check ---

    // Handle "Select All" checkbox
    $('#select_all').on('click', function() {
        $('.lead_checkbox').prop('checked', $(this).prop('checked'));
    });

    // Handle individual lead checkboxes (using event delegation for DataTables)
    $(document).on('change', '.lead_checkbox', function() {
        if (!$(this).prop('checked')) {
            $('#select_all').prop('checked', false);
        }
    });

    // --- Dynamic User Loading based on Department Selection ---
    $('#department_mutli_select').on('change', function() {
        var department_id = $(this).val();
        var userSelect = $('#user_mutli_select');
        userSelect.empty().append('<option value="">Select User</option>'); // Clear and add default

        if (department_id) {
            $.ajax({
                url: base_url + 'admin/leads/get_users_by_department/' + department_id,
                type: 'GET',
                dataType: 'json',
                success: function(users) {
                    if (users.length > 0) {
                        $.each(users, function(index, user) {
                            userSelect.append('<option value="' + user.user_id + '">' + user.fullname + '</option>');
                        });
                    } else {
                        userSelect.append('<option value="">No users found in this department</option>');
                    }
                },
                error: function(xhr, status, error) {
                    console.error("Error fetching users by department: " + status + " " + error);
                   // toastr.error('Error loading users for the selected department.');
                    userSelect.append('<option value="">Error loading users</option>');
                }
            });
        }
    });

    // When the "Assign Selected Leads" button is clicked in the bulk actions dropdown
  $('#bulk_assign_leads_btn').on('click', function(e) {
    e.preventDefault();

    var selectedLeads = [];
    $('.lead_checkbox:checked').each(function() {
        selectedLeads.push($(this).val());
    });

    // --- ADD THESE TWO LINES ---
    console.log("Debug: selectedLeads array:", selectedLeads);
    console.log("Debug: selectedLeads.length:", selectedLeads.length);
    // --- END ADDITIONS ---

    if (selectedLeads.length > 0) {
        if ($('#selected_leads_ids').length === 0) {
            $('#bulk_assign_form').append('<input type="hidden" name="selected_leads_ids" id="selected_leads_ids">');
        }
        $('#selected_leads_ids').val(selectedLeads.join(','));
        $('#bulkAssignModal').modal('show');
    } else {
        toastr.info('<?= lang('Please Select Leads') ?>');
    }
});

    // Handle the submission of the bulk assign form
    $('#bulk_assign_form').on('submit', function(e) {
        e.preventDefault(); // Prevent default form submission

        var form = $(this);
        var url = form.attr('action');
        var formData = form.serialize();

        // Optional: Client-side validation for user selection before AJAX
        var assignedUsers = $('#user_mutli_select').val();
        if (!assignedUsers || assignedUsers.length === 0) {
            toastr.error('Please select at least one user to assign the leads to.');
            return; // Stop form submission
        }

        $.ajax({
            type: "POST",
            url: url,
            data: formData,
            dataType: 'json', // Expect JSON response
            success: function(response) {
                if (response.success) {
                    toastr.success(response.message);
                    $('#bulkAssignModal').modal('hide'); // Hide the modal on success
                    $('#DataTables').DataTable().ajax.reload(null, false); // Reload without resetting pagination
                    // Optionally clear selections after successful assignment
                    $('.lead_checkbox').prop('checked', false);
                    $('#select_all').prop('checked', false);
                    $('#department_mutli_select').val(''); // Clear department dropdown
                    $('#user_mutli_select').empty().append('<option value="">Select User</option>'); // Clear users
                    $('input[name="delete_comments"]').prop('checked', false);
                    $('input[name="delete_activities"]').prop('checked', false);
                    $('input[name="delete_notes"]').prop('checked', false);
                    $('#update_created_date').prop('checked', false);
                    $('#created_date_container').hide();
                } else {
                    toastr.error(response.message);
                }
            },
            error: function(xhr, status, error) {
                console.error("AJAX error: " + status + " " + error);
                toastr.error('<?= lang('error_occurred') ?>');
            }
        });
    });

    // Toggle custom created datepicker and auto-open calendar
    $('#update_created_date').on('change', function() {
        if ($(this).is(':checked')) {
            $('#created_date_container').stop(true, true).fadeIn(150, function() {
                $('#custom_created_date').datepicker('show');
            });
        } else {
            $('#created_date_container').stop(true, true).fadeOut(150);
            $('#custom_created_date').datepicker('hide');
        }
    });

    $('#btn_open_custom_date').on('click', function(e) {
        e.stopPropagation();
        $('#custom_created_date').datepicker('show');
    });

    $('#bulkAssignModal').on('hidden.bs.modal', function() {
        $('#update_created_date').prop('checked', false);
        $('#created_date_container').hide();
        $('#custom_created_date').datepicker('hide');
    });

    // --- Existing filter-related JS (keep as is) ---
    $('.filtered > .dropdown-toggle').on('click', function(e) {
        e.preventDefault();
        e.stopPropagation();
        $('.filtered .group').not($(this).siblings('.group')).hide();
        $(this).siblings('.group').toggle();
    });

    $('.all_filter').on('click', function() {
        $('.to_account').removeAttr("style");
        $('.from_account').removeAttr("style");
        $('#filter_from_date').val('');
        $('#filter_to_date').val('');
        window.location.href = '<?php echo base_url(); ?>admin/leads';
    });

    $('.from_account li').on('click', function() {
        if ($('.to_account').css('display') == 'block') {
            $('.to_account').removeAttr("style");
            $('.from_account').css('display', 'block');
        } else {
            $('.from_account').css('display', 'block')
        }
    });

    $('.to_account li').on('click', function() {
        if ($('.from_account').css('display') == 'block') {
            $('.from_account').removeAttr("style");
            $('.to_account').css('display', 'block');
        } else {
            $('.to_account').css('display', 'block');
        }
    });

    $('.filter_by').on('click', function() {
        $('.filter_by').removeClass('active');
        $('.group').css('display', 'block');
        $(this).addClass('active');
        $('.group').hide();
        var filter_by = $(this).attr('id');
        if (filter_by) {
            filter_by = filter_by;
        } else {
            filter_by = '';
        }
        var search_type = $(this).attr('search-type');
        if (search_type) {
            search_type = '/' + search_type;
        } else {
            search_type = '';
        }
        table_url(base_url + "admin/leads/leadList/" + filter_by + search_type);
    });
    // --- End existing filter-related JS ---

});
</script>


                            </table>
                        </div>


<?php if ($is_admin || $is_team_leader || $is_regional_manager) { ?>
                        <div class="panel-body row">
                            <div class="col-md-3">
                                <div class="dropdown">
                                    <button class="btn btn-primary dropdown-toggle" type="button" id="bulkActions"
                                        data-toggle="dropdown" aria-haspopup="true" aria-expanded="true">
                                        <?= lang('Bulk Lead Assign') ?> <span class="caret"></span>
                                    </button>
                                    <ul class="dropdown-menu" aria-labelledby="bulkActions">
                                        <li><a href="#" id="bulk_assign_leads_btn" 
                                                data-target="#bulkAssignModal"><?= lang('Assign Users') ?></a>
                                        </li>
                                    </ul>
                                </div>
                            </div>
                        </div>
<?php } ?>
                        <div class="modal fade" id="bulkAssignModal" tabindex="-1" role="dialog"
                            aria-labelledby="myModalLabel">
                            <div class="modal-dialog" role="document">
                                <div class="modal-content">
                                    <div class="modal-header">
                                        <button type="button" class="close" data-dismiss="modal"
                                            aria-label="Close"><span aria-hidden="true">&times;</span></button>
                                        <h4 class="modal-title" id="myModalLabel"><?= lang('assign_selected_leads') ?>
                                        </h4>
                                    </div>
                                    <form id="bulk_assign_form"
                                        action="<?= base_url('admin/leads/bulk_update_members') ?>" method="post"
                                        class="form-horizontal form-groups-bordered">

                                        <div class="modal-body m-5">

                                          <div class=" ">
                                                <label>Select Status</label>
                                                <select class="form-control" name="lead_status_id">
                                                    <option value="">Select Status</option>
                                                    <?php
                                $lead_status_modal = isset($cached_lead_statuses) ? $cached_lead_statuses : $this->db->order_by('order_no', 'ASC')->get('tbl_lead_status')->result();
                                foreach ($lead_status_modal as $lead) {
                                    echo "<option value='{$lead->lead_status_id}'>{$lead->lead_status}</option>";
                                }
                            ?>
                                                </select>
                                            </div>


                                              <input type="hidden" name="selected_leads_ids" id="selected_leads_ids">
                                            <div class=" ">
                                                <label>Department</label>
                                                <select class="form-control" id="department_mutli_select">
                                                    <option value="">Select Department</option>
                                                    <?php
                            $departments = $this->db->get('tbl_departments')->result();
                            foreach ($departments as $dept) {
                                echo "<option value='{$dept->departments_id}'>{$dept->deptname}</option>";
                            }
                            ?>
                                                </select>
                                            </div>

                                            <div class=" ">
                                                <label>User</label>
                                                <select class="form-control" id="user_mutli_select" name="assigned_to[]" multiple >
                                                    <option value="">Select User</option>
                                                </select>
                                            </div>


                                            <div class=" ">
    <label>
        <input type="checkbox" name="delete_comments" value="1"> Delete all related comments of selected leads
    </label>
</div>

  <div class=" ">
                                                <label>
                                                    <input type="checkbox" name="delete_activities" value="1"> Delete all
                                                    related Activities of selected leads
                                                </label>
                                            </div>

                                            <div class=" ">
                                                <label>
                                                    <input type="checkbox" name="delete_notes" value="1"> Delete all related notes of selected leads
                                                </label>
                                            </div>

                                            <div class=" " style="margin-top: 10px;">
                                                <div class="row" style="align-items: center;">
                                                    <div class="col-sm-6" style="padding-top: 6px;">
                                                        <label style="font-weight: normal; margin-bottom: 0; cursor: pointer;">
                                                            <input type="checkbox" name="update_created_date" id="update_created_date" value="1"> Update Created Date
                                                        </label>
                                                    </div>
                                                    <div class="col-sm-6" id="created_date_container" style="display: none;">
                                                        <div class="input-group">
                                                            <input type="text" class="form-control datepicker" name="custom_created_date" id="custom_created_date" value="<?= date('Y-m-d') ?>" data-format="yyyy-mm-dd" autocomplete="off" placeholder="YYYY-MM-DD">
                                                            <div class="input-group-addon" style="cursor: pointer;" id="btn_open_custom_date">
                                                                <i class="fa fa-calendar"></i>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>

                                        </div>

                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-default"
                                                data-dismiss="modal"><?= lang('close') ?></button>
                                            <button type="submit" class="btn btn-primary"><?= lang('Assign') ?></button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>



                </div>
            </div>
            <?php } ?>
        </div>
    </div>


<!-- Status Log Modal -->
<div class="modal fade" id="statusLogModal" tabindex="-1" role="dialog" aria-labelledby="statusLogModalLabel">
  <div class="modal-dialog modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h4 class="modal-title" id="statusLogModalLabel">Lead Status Logs</h4>
        <button type="button" class="close" data-dismiss="modal">&times;</button>
      </div>
      <div class="modal-body" id="statusLogContent">
        <!-- AJAX-loaded content will appear here -->
        <div class="text-center"><i class="fa fa-spinner fa-spin fa-2x"></i></div>
      </div>
    </div>
  </div>
</div>

    <script>




    </script>
    <link rel="stylesheet" href="<?= base_url() ?>assets/plugins/datetimepicker/jquery.datetimepicker.min.css">
    <?php include_once 'assets/plugins/datetimepicker/jquery.datetimepicker.full.php'; ?>



    <script type="text/javascript">
$(document).on('click', '.openStatusLogModal', function () {
    const leadId = $(this).data('leads_id');
    $('#statusLogContent').html('<div class="text-center"><i class="fa fa-spinner fa-spin fa-2x"></i></div>');
    $('#statusLogModal').modal('show');
  //  alert(leadId);
    $.ajax({
        url: base_url + "admin/leads/get_status_logs_by_lead/" + leadId,
        type: "GET",
        success: function (data) {
            $('#statusLogContent').html(data);
        },
        error: function () {
            $('#statusLogContent').html('<p class="text-danger">Unable to load data.</p>');
        }
    });
});

 

    init_datepicker();

    // Date picker init with selected timeformat from settings
    function init_datepicker() {
        var datetimepickers = $('.datetimepicker');
        if (datetimepickers.length == 0) {
            return;
        }
        var opt_time;
        // Datepicker with time
        $.each(datetimepickers, function() {
            opt_time = {
                lazyInit: true,
                scrollInput: false,
                format: 'Y-m-d H:i',
                autoclose: true,
                endDate: "today",
                maxDate: "today"
            };

            opt_time.formatTime = 'H:i';
            // Check in case the input have date-end-date or date-min-date
            var max_date = $(this).data('date-end-date');
            var min_date = $(this).data('date-min-date');
            if (max_date) {
                opt_time.maxDate = max_date;
            }
            if (min_date) {
                opt_time.minDate = min_date;
            }
            // Init the picker
            $(this).datetimepicker(opt_time);
        });
    }

    // Function to get URL parameter by name
    function getUrlParameter(name) {
        name = name.replace(/[\[]/, '\\[').replace(/[\]]/, '\\]');
        var regex = new RegExp('[\\?&]' + name + '=([^&#]*)');
        var results = regex.exec(location.search);
        return results === null ? '' : decodeURIComponent(results[1].replace(/\+/g, ' '));
    };

    $(document).ready(function() {
        // Set filter values from URL parameters on page load
        var urlFromDate = getUrlParameter('from_date');
        var urlToDate = getUrlParameter('to_date');
        var url_lead_status_new = getUrlParameter('lead_status_new');
        var urlRegion = getUrlParameter('region');
        var urlActivityFilter = getUrlParameter('activity_filter');
        //alert(leadstatus);
        if (urlFromDate) {
            $('#filter_from_date').val(urlFromDate);
        }

        if (urlToDate) {
            $('#filter_to_date').val(urlToDate);
        }

        if (url_lead_status_new) {
            $('#lead_status_filter').val(url_lead_status_new);
        }

        if (urlRegion) {
            $('#region_filter').val(urlRegion);
        }

        if (urlActivityFilter) {
            $('#activity_filter').val(urlActivityFilter);
        }

        var leadStatusOptions = <?= json_encode(array_map(function($s) {
            return [
                'id' => (int) $s->lead_status_id,
                'label' => lang($s->lead_type) . '-' . $s->lead_status
            ];
        }, isset($cached_lead_statuses) ? $cached_lead_statuses : $this->db->order_by('order_no', 'ASC')->get('tbl_lead_status')->result())); ?>;

        $(document).on('click', '.js-lead-status-toggle', function() {
            var $btn = $(this);
            var $menu = $btn.siblings('.js-lead-status-menu');
            if ($menu.length && !$menu.data('populated')) {
                var leadId = $btn.data('lead-id');
                var html = '';
                for (var i = 0; i < leadStatusOptions.length; i++) {
                    var st = leadStatusOptions[i];
                    html += '<li><a href="' + base_url + 'admin/leads/change_status/' + leadId + '/' + st.id + '">' + $('<div>').text(st.label).html() + '</a></li>';
                }
                $menu.html(html).data('populated', true);
            }
        });

        //alert(url_lead_status_new);
        var leadsTable = $('#DataTables').DataTable({
            processing: true,
            serverSide: true,
            deferRender: true,
            searchDelay: 450,
            pageLength: 100, // 👈 default number of records per page

            ajax: {
                url: base_url + "admin/leads/leadList", // Base URL for the AJAX call
                type: "POST", // Still use POST for other filters to avoid excessively long GET URLs
                data: function(d) {
                    // Get values from current filter inputs
                    d.budget_from = $('#filter_budget_from').val();
                    d.budget_to = $('#filter_budget_to').val();
                    d.from_date = $('#filter_from_date').val();
                    d.to_date = $('#filter_to_date').val();
                    d.user_id = $('#user_select').val();
                    d.department_id = $('#department_filter').val();
                    d.sub_status = $('#sub_status_filter').val();
                    d.lead_status_new = $('#lead_status_filter').val();
                    d.region = $('#region_filter').val();
                    d.activity_filter = $('#activity_filter').val();
                    

                         d.forward_from_date = $('#forward_from_date').val();
    d.forward_to_date   = $('#forward_to_date').val();
                    // IMPORTANT: Ensure URL parameters are not overwritten by empty input values on initial load
                    // if the URL parameters are present. The inputs are already set from URL parameters above.
                    if (!d.from_date && urlFromDate) {
                        d.from_date = urlFromDate;
                    }
                    if (!d.to_date && urlToDate) {
                        d.to_date = urlToDate;
                    }
                    if (!d.lead_status_new && url_lead_status_new) {
                        d.lead_status_new = url_lead_status_new;
                    }
                    if (!d.region && urlRegion) {
                        d.region = urlRegion;
                    }
                    if (!d.activity_filter && urlActivityFilter) {
                        d.activity_filter = urlActivityFilter;
                    }

                    // --- Add this line to print the POST data in an alert ---
                    // alert('Data being sent via POST: ' +  d);
                    // --- End of addition ---

                    // return d; // Don't forget to return the data object!

                },
                dataSrc: function(json) {
                    // The URL parameters are now handled directly when applying the filter,
                    // so no need to clear them here after initial load.
                    return json.data;
                }
            },


            <?php if ($is_admin || $is_team_leader || $is_regional_manager) { ?>
            dom: 'lBfrtip',
            buttons: [{
                    extend: 'print',
                    text: "<i class='fa fa-print'> </i>",
                    className: 'btn btn-danger btn-xs mr',
                },
                {
                    extend: 'excel',
                    text: '<i class="fa fa-file-excel-o"> </i>',
                    className: 'btn btn-purple mr btn-xs',
                },
                {
                    extend: 'csv',
                    text: '<i class="fa fa-file-excel-o"> </i>',
                    className: 'btn btn-primary mr btn-xs',
                },
                {
                    text: '<?= lang('bulk_delete') ?>',
                    className: 'btn btn-xs btn-default custom-bulk-button',
                },
            ],

            <?php } ?>
            select: true,
            createdRow: function(row, data, dataIndex) {
                if (data['DT_RowClass'] === 'duplicate-row') {
                    $('td:eq(3)', row).css('color', 'red'); // Highlight phone column
                }
            }
        });

        // Function to update URL parameters
        function updateUrlParams(params) {
            var url = new URL(window.location.href);
            for (var key in params) {
                if (params[key]) {
                    url.searchParams.set(key, params[key]);
                } else {
                    url.searchParams.delete(key);
                }
            }
            history.replaceState({}, document.title, url.toString());
        }

        // Apply filters (including date filters from inputs)
        $('#apply_budget_filter, #apply_date_filter').on('click', function() {
            var params = {
                from_date: $('#filter_from_date').val(),
                to_date: $('#filter_to_date').val(),
                // Add other filters here if you want them in the URL
                // budget_from: $('#filter_budget_from').val(),
                // budget_to: $('#filter_budget_to').val(),
                // user_id: $('#user_select').val(),
                // department_id: $('#department_filter').val(),
                // sub_status: $('#sub_status_filter').val()
            };
            updateUrlParams(params);
            leadsTable.ajax.reload();
            $('.group').hide();
        });

        $('#lead_status_filter').on('change', function() {
            var params = {
                lead_status_new: $('#lead_status_filter').val(),

            };
            updateUrlParams(params);

            leadsTable.ajax.reload();
            $('.group').hide();
        });

        $('#region_filter').on('change', function() {
            var params = {
                region: $('#region_filter').val(),
            };
            updateUrlParams(params);

            leadsTable.ajax.reload();
            $('.group').hide();
        });

        $('#activity_filter').on('change', function() {
            var params = {
                activity_filter: $('#activity_filter').val(),
            };
            updateUrlParams(params);

            leadsTable.ajax.reload();
            $('.group').hide();
        });


        // Optional Reset Filters
        $('#reset_filters').on('click', function() {
            $('#filter_budget_from, #filter_budget_to, #filter_from_date, #filter_to_date, #region_filter, #activity_filter').val('');
            updateUrlParams({
                from_date: '',
                to_date: '',
                region: '',
                activity_filter: ''
            }); // Clear date parameters from URL
            leadsTable.ajax.reload();
            $('.group').hide();
        });

        $('#user_select').on('change', function() {
            leadsTable.ajax.reload();
            $('.group').hide();
        });

        $('#department_filter').on('change', function() {
            leadsTable.ajax.reload();
            $('.group').hide();
        });

        $('#sub_status_filter').on('change', function() {
            leadsTable.ajax.reload();
            $('.group').hide();
        });


        // --- Forwarded Leads Date Filter ---
$('#apply_forwored_date_filter').on('click', function(e) {
    e.preventDefault();
    
    var forwardFrom = $('#forward_from_date').val();
    var forwardTo   = $('#forward_to_date').val();

    // Update URL params for forward filter
    var params = {
        forward_from_date: forwardFrom,
        forward_to_date: forwardTo
    };
    updateUrlParams(params);

    // Reload DataTable with new filters
    $('#DataTables').DataTable().ajax.reload();
    $('.group').hide();
});



    });
    </script>

    <script>
    $(document).ready(function() {
        $.ajax({
            url: "<?= base_url('admin/leads/get_departments') ?>",
            method: "GET",
            dataType: "json",
            success: function(response) {
                var $dropdown = $('#department_filter');
                $.each(response, function(index, dept) {
                    $dropdown.append(
                        $('<option>', {
                            value: dept.id,
                            text: dept.name
                        })
                    );
                });
            }
        });
    });

    $(document).ready(function() {
        $('#department_select').on('change', function() {
            var departmentId = $(this).val();

            if (departmentId !== '') {
                $.ajax({
                    url: '<?= base_url('admin/leads/get_users_by_department') ?>',
                    type: 'POST',
                    data: {
                        departments_id: departmentId
                    },
                    success: function(res) {
                        $('#user_select').html(res);

                    }
                });
            } else {
                $('#user_select').html('<option value="">Select User</option>');
            }
        });


        $('#department_mutli_select').on('change', function() {
            var departmentId = $(this).val();

            if (departmentId !== '') {
                $.ajax({
                    url: '<?= base_url('admin/leads/get_users_by_department_for_assign') ?>',
                    type: 'POST',
                    data: {
                        departments_id: departmentId
                    },
                    success: function(res) {

                        $('#user_mutli_select').html(res);
                    }
                });
            } else {
                $('#user_select').html('<option value="">Select User</option>');
            }
        });



    });
    </script>

    <script>
    $(document).on('click', '.fa-pencil-square-o', function(e) {

        // Save current URL before the redirect
        const currentUrl = window.location.href;
        //alert(currentUrl);
        // Send AJAX to save the URL in session
        $.post("<?php echo base_url('admin/leads/save_current_url'); ?>", {
            current_url: currentUrl
        });

        // Let the click continue (don't use e.preventDefault() unless you're modifying behavior)
    });
    </script>

    <style>
    tr.duplicate-row td {
        background: #ffbebe;
    }
    tr.highlight td {
        background: #ffe6d5ff;
    }

 


    .mt-2 {
        margin-top: 10px;
    }

    .form-control {
        width: 100% !important;
    }
    .datepicker.dropdown-menu {
        z-index: 1060 !important;
    }
    </style>