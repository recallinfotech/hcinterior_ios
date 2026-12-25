<?= message_box('success'); ?>
<?= message_box('error'); ?>
<?php
$menu_id = get_any_field('tbl_menu', array('link' => 'admin/job_order'), 'menu_id');
$menu_id = !empty($menu_id) ? $menu_id : '226';
$created = can_action($menu_id, 'created');
$edited = can_action($menu_id, 'edited');
$deleted = can_action($menu_id, 'deleted');
?>

<div class="nav-tabs-custom">
    <ul class="nav nav-tabs">
        <li class="active">
            <a href="<?= base_url('admin/job_order') ?>">
                <i class="fa fa-list"></i> <?= lang('all_job_orders') ?>
            </a>
        </li>
        <?php if (!empty($created)) { ?>
        <li class="">
            <a href="<?= base_url('admin/job_order/select_boq') ?>">
                <i class="fa fa-plus"></i> <?= lang('new_job_order') ?> (Select BOQ)
            </a>
        </li>
        <?php } ?>
    </ul>
    <div class="tab-content bg-white">
        <div class="tab-pane active" id="manage">
            <div class="table-responsive">
                <table class="table table-striped DataTables " id="DataTables" width="100%">
                    <thead>
                        <tr>
                            <th class="col-sm-1"><?= lang('job_order_no') ?></th>
                            <th class="col-sm-2">Client ID & Name / Proposal</th>
                            <th class="col-sm-2"><?= lang('vendor') ?></th>
                            <th class="col-sm-1 text-center">Items</th>
                            <th class="col-sm-1"><?= lang('total_amount') ?></th>
                            <th class="col-sm-1"><?= lang('order_date') ?></th>
                            <th class="col-sm-1">Delivery</th>
                            <th class="col-sm-1"><?= lang('status') ?></th>
                            <th class="col-sm-1 text-center"><?= lang('action') ?></th>
                        </tr>
                    </thead>
                    <tbody>
                    </tbody>
                    <script type="text/javascript">
                        list = base_url + "admin/job_order/jobOrderList";
                    </script>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal for changing status -->
<div class="modal fade" id="statusModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <form action="<?= base_url('admin/job_order/update_status') ?>" method="post">
                <div class="modal-header">
                    <button type="button" class="close" data-dismiss="modal">&times;</button>
                    <h4 class="modal-title">Update Status</h4>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="job_order_id" id="modal_job_order_id">
                    <div class="form-group">
                        <label>Status</label>
                        <select name="status" id="modal_status" class="form-control">
                            <option value="pending">Pending</option>
                            <option value="completed">Completed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-default" data-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script type="text/javascript">
$(document).on('click', '.open-status-modal', function () {
    var id = $(this).data('id');
    var status = $(this).data('status');
    $('#modal_job_order_id').val(id);
    $('#modal_status').val(status);
    $('#statusModal').modal('show');
});
</script>

