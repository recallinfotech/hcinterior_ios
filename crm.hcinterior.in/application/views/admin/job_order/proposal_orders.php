<?= message_box('success'); ?>
<?= message_box('error'); ?>

<div class="panel panel-custom">
    <div class="panel-heading">
        <div class="panel-title">
            <i class="fa fa-briefcase"></i> <strong>Job Orders for Proposal # <?= htmlspecialchars($proposal->ref_no) ?></strong>
            <span class="pull-right">
                <a href="<?= base_url('admin/job_order/create/' . $proposal->id) ?>" class="btn btn-sm btn-success">
                    <i class="fa fa-plus"></i> Create New Job Order
                </a>
            </span>
        </div>
    </div>
    <div class="panel-body">
        <?php if (!empty($orders)) { ?>
            <div class="table-responsive">
                <table class="table table-striped table-bordered">
                    <thead>
                        <tr class="bg-gray-lighter">
                            <th>Job Order #</th>
                            <th>Vendor</th>
                            <th>Phone</th>
                            <th class="text-center">Items</th>
                            <th>Total Amount</th>
                            <th>Order Date</th>
                            <th>Delivery Target</th>
                            <th>Status</th>
                            <th class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($orders as $o) { 
                            $st = strtolower($o->status);
                            if ($st == 'completed') $badge = 'label-success';
                            elseif ($st == 'cancelled') $badge = 'label-danger';
                            else $badge = 'label-warning';
                            ?>
                            <tr>
                                <td>
                                    <a href="<?= base_url('admin/job_order/view_order/' . $o->job_order_id) ?>" class="text-bold text-info">
                                        <?= htmlspecialchars($o->job_order_no) ?>
                                    </a>
                                    <?php if (strpos($o->job_order_no, '/A') !== false) { ?>
                                        <br><span class="label" style="background:#7c3aed; color:#fff; font-size:10px; font-weight:700;"><i class="fa fa-plus-circle"></i> Additional</span>
                                    <?php } ?>
                                </td>
                                <td><strong><?= htmlspecialchars($o->vendor_name) ?></strong></td>
                                <td><?= !empty($o->vendor_phone) ? htmlspecialchars($o->vendor_phone) : '-' ?></td>
                                <td class="text-center"><span class="badge badge-info"><?= $o->total_items ?> items</span></td>
                                <td><strong>₹ <?= number_format($o->total_amount, 2) ?></strong></td>
                                <td><?= !empty($o->order_date) ? display_date($o->order_date) : '-' ?></td>
                                <td><?= !empty($o->delivery_date) ? display_date($o->delivery_date) : '-' ?></td>
                                <td><span class="label <?= $badge ?>"><?= ucfirst(str_replace('_', ' ', $o->status)) ?></span></td>
                                <td class="text-center" style="white-space:nowrap;">
                                    <a href="<?= base_url('admin/job_order/view_order/' . $o->job_order_id) ?>" class="btn btn-xs btn-info" title="View / Print">
                                        <i class="fa fa-print"></i>
                                    </a>
                                    <?php 
                                    $this->load->helper('permission_helper');
                                    $user_type = $this->session->userdata('user_type');
                                    if ($user_type == 1 || check_permission('update_qty_and_assign_vendor') || check_permission('job_order_create')) { ?>
                                        <a href="<?= base_url('admin/job_order/edit_order/' . $o->job_order_id) ?>" class="btn btn-xs btn-warning" title="Update Qty and Assign Vendor">
                                            <i class="fa fa-pencil-square-o"></i>
                                        </a>
                                    <?php } ?>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
        <?php } else { ?>
            <div class="alert alert-info text-center" style="margin: 20px 0;">
                <p style="font-size: 15px;">No Job Orders have been created for this BOQ yet.</p>
                <a href="<?= base_url('admin/job_order/create/' . $proposal->id) ?>" class="btn btn-success">
                    <i class="fa fa-plus"></i> Create First Job Order for this BOQ
                </a>
            </div>
        <?php } ?>
    </div>
</div>

