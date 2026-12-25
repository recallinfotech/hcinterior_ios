<?= message_box('success'); ?>
<?= message_box('error'); ?>

<div class="nav-tabs-custom">
    <ul class="nav nav-tabs">
        <li class="">
            <a href="<?= base_url('admin/client/job_order_list') ?>">
                <i class="fa fa-list"></i> <?= lang('all_job_orders') ?>
            </a>
        </li>
        <li class="active">
            <a href="<?= base_url('admin/job_order/select_boq') ?>">
                <i class="fa fa-plus"></i> <?= lang('select_boq') ?>
            </a>
        </li>
    </ul>
    <div class="tab-content bg-white">
        <div class="panel-heading">
            <h4 class="panel-title"><strong>Select a BOQ / Proposal to generate Job Order</strong></h4>
            <p class="text-muted">Choose the client proposal whose items you want to assign to vendors.</p>
        </div>
        <div class="table-responsive p-md">
            <table class="table table-striped table-bordered" id="table_select_boq" width="100%">
                <thead>
                    <tr>
                        <th class="col-sm-2"><?= lang('proposal') ?> #</th>
                        <th class="col-sm-3"><?= lang('client') ?></th>
                        <th class="col-sm-2">Client ID</th>
                        <th class="col-sm-2"><?= lang('proposal_date') ?></th>
                        <th class="col-sm-2">BOQ Amount</th>
                        <th class="col-sm-1 text-center"><?= lang('action') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($proposals)) {
                        foreach ($proposals as $p) { ?>
                            <tr>
                                <td>
                                    <strong class="text-info"><?= htmlspecialchars($p->ref_no) ?></strong>
                                </td>
                                <td>
                                    <?= !empty($p->client_name) ? htmlspecialchars($p->client_name) : '-' ?>
                                </td>
                                <td>
                                    <?= !empty($p->client_sr_id) ? htmlspecialchars($p->client_sr_id) : (!empty($p->client_id) ? '#' . $p->client_id : '-') ?>
                                </td>
                                <td>
                                    <?= !empty($p->proposal_date) ? display_date($p->proposal_date) : '-' ?>
                                </td>
                                <td>
                                    <strong>₹ <?= number_format($p->totalToBePaid > 0 ? $p->totalToBePaid : $p->grand_total, 2) ?></strong>
                                </td>
                                <td class="text-center">
                                    <a href="<?= base_url('admin/job_order/create/' . $p->proposal_id) ?>" class="btn btn-sm btn-success" title="Create Job Order from this BOQ">
                                        <i class="fa fa-wrench"></i> Create Job Order
                                    </a>
                                </td>
                            </tr>
                        <?php }
                    } ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script type="text/javascript">
$(document).ready(function() {
    $('#table_select_boq').DataTable({
        "order": [[ 3, "desc" ]],
        "pageLength": 25
    });
});
</script>

