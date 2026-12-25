<div class="panel panel-custom" id="print_vendor">
    <header class="panel-heading">
        <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
        <button type="button" class="pull-right btn btn-danger btn-xs mr-sm" onclick="print_vendor('print_vendor')" title="<?= lang('print') ?>">
            <i class="fa fa-print"></i>
        </button>
        <?php if (!empty($can_edit)) { ?>
            <a class="pull-right btn btn-primary btn-xs mr-sm" href="<?= base_url('admin/vendor/create_vendor/' . $vendor_info->Id) ?>">
                <i class="fa fa-pencil-square-o"></i> <?= lang('edit') ?>
            </a>
        <?php } ?>
        <h4 class="modal-title"><strong><i class="fa fa-user-circle"></i> <?= lang('vendor_details') ?> - <?= htmlspecialchars($vendor_info->vendor_name) ?></strong></h4>
    </header>

    <div class="modal-body" style="padding: 15px 20px;">
        <div class="table-responsive">
            <table class="table table-striped table-bordered mb0">
                <tbody>
                    <!-- Basic Info -->
                    <tr>
                        <td class="col-sm-3 text-right text-muted"><strong># Vendor ID:</strong></td>
                        <td class="col-sm-9"><span class="badge" style="background:#0f172a; color:#fff;"><?= $vendor_info->Id ?></span></td>
                    </tr>
                    <tr>
                        <td class="col-sm-3 text-right text-muted"><strong>Vendor Code:</strong></td>
                        <td class="col-sm-9"><span class="badge" style="background:#2563eb; color:#fff; font-size:13px; font-weight:700; padding:4px 10px;"><i class="fa fa-barcode"></i> <?= !empty($vendor_info->vendor_code) ? htmlspecialchars($vendor_info->vendor_code) : 'HVC' . sprintf('%03d', $vendor_info->Id) ?></span></td>
                    </tr>
                    <tr>
                        <td class="col-sm-3 text-right text-muted"><strong><?= lang('vendor_name') ?>:</strong></td>
                        <td class="col-sm-9"><h4 style="margin:0; font-weight:700; color:#1e293b;"><?= htmlspecialchars($vendor_info->vendor_name) ?></h4></td>
                    </tr>
                    <tr>
                        <td class="col-sm-3 text-right text-muted"><strong>Trade Categories:</strong></td>
                        <td class="col-sm-9">
                            <?php 
                            if (!empty($assigned_categories)) {
                                foreach ($assigned_categories as $acat) {
                                    echo '<span class="badge" style="background:#7c3aed; color:#fff; font-size:11px; font-weight:600; margin:2px 3px 2px 0; display:inline-block;"><i class="fa fa-tag"></i> ' . htmlspecialchars($acat->category_name) . '</span> ';
                                }
                            } elseif (!empty($vendor_info->category_name)) { ?>
                                <span class="badge" style="background:#7c3aed; color:#fff; font-size:11px; font-weight:600;">
                                    <i class="fa fa-tag"></i> <?= htmlspecialchars($vendor_info->category_name) ?>
                                </span>
                            <?php } else { echo '<span class="text-muted">-</span>'; } ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="col-sm-3 text-right text-muted"><strong>Job Orders Engagement:</strong></td>
                        <td class="col-sm-9">
                            <?php if (!empty($vendor_info->total_job_orders) && $vendor_info->total_job_orders > 0) { ?>
                                <a href="<?= base_url('admin/client/job_order_list?vendor_id=' . $vendor_info->Id) ?>" target="_blank" class="badge" style="background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd; font-size:12px; font-weight:700; padding:5px 12px; text-decoration:none;" title="View in Job Order Dashboard">
                                    <i class="fa fa-cogs"></i> <?= $vendor_info->total_job_orders ?> Orders (₹ <?= number_format($vendor_info->total_job_amount, 2) ?>)
                                </a>
                            <?php } else { ?>
                                <span class="badge" style="background:#f1f5f9; color:#64748b; font-size:11px; padding:4px 8px;">0 Orders</span>
                            <?php } ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="col-sm-3 text-right text-muted"><strong><?= lang('phone') ?>:</strong></td>
                        <td class="col-sm-9">
                            <?php if (!empty($vendor_info->phone)) { ?>
                                <a href="tel:<?= htmlspecialchars($vendor_info->phone) ?>"><i class="fa fa-phone text-success"></i> <?= htmlspecialchars($vendor_info->phone) ?></a>
                            <?php } else { echo '-'; } ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="col-sm-3 text-right text-muted"><strong><?= lang('email') ?>:</strong></td>
                        <td class="col-sm-9">
                            <?php if (!empty($vendor_info->email)) { ?>
                                <a href="mailto:<?= htmlspecialchars($vendor_info->email) ?>"><i class="fa fa-envelope-o text-primary"></i> <?= htmlspecialchars($vendor_info->email) ?></a>
                            <?php } else { echo '-'; } ?>
                        </td>
                    </tr>

                    <!-- Location -->
                    <tr>
                        <td class="col-sm-3 text-right text-muted"><strong>Location / Address:</strong></td>
                        <td class="col-sm-9">
                            <?php 
                            $loc = array();
                            if (!empty($vendor_info->address)) $loc[] = nl2br(htmlspecialchars($vendor_info->address));
                            $subloc = array();
                            if (!empty($vendor_info->city)) $subloc[] = htmlspecialchars($vendor_info->city);
                            if (!empty($vendor_info->state)) $subloc[] = htmlspecialchars($vendor_info->state);
                            if (!empty($vendor_info->pincode)) $subloc[] = 'PIN: ' . htmlspecialchars($vendor_info->pincode);
                            if (!empty($subloc)) $loc[] = implode(', ', $subloc);
                            
                            echo !empty($loc) ? implode('<br>', $loc) : '-';
                            ?>
                        </td>
                    </tr>

                    <!-- Tax & Documents -->
                    <tr>
                        <td class="col-sm-3 text-right text-muted"><strong>GSTIN:</strong></td>
                        <td class="col-sm-9">
                            <?php 
                            $gst_val = !empty($vendor_info->gstin) ? $vendor_info->gstin : (!empty($vendor_info->gst) ? $vendor_info->gst : '');
                            if (!empty($gst_val)) { ?>
                                <span class="label label-info" style="font-size:12px;"><?= htmlspecialchars($gst_val) ?></span>
                            <?php } else { echo '-'; } ?>

                            <?php if (!empty($vendor_info->gst_file)) { ?>
                                <a href="<?= base_url($vendor_info->gst_file) ?>" target="_blank" class="btn btn-xs btn-default" style="margin-left: 10px;">
                                    <i class="fa fa-file-pdf-o text-danger"></i> View GST File
                                </a>
                            <?php } ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="col-sm-3 text-right text-muted"><strong>PAN Card:</strong></td>
                        <td class="col-sm-9">
                            <?php if (!empty($vendor_info->pan_card)) { ?>
                                <span class="label label-default" style="font-size:12px; font-weight:700; color:#333; background:#e2e8f0;"><?= htmlspecialchars($vendor_info->pan_card) ?></span>
                            <?php } else { echo '-'; } ?>

                            <?php if (!empty($vendor_info->pan_file)) { ?>
                                <a href="<?= base_url($vendor_info->pan_file) ?>" target="_blank" class="btn btn-xs btn-default" style="margin-left: 10px;">
                                    <i class="fa fa-file-image-o text-info"></i> View PAN File
                                </a>
                            <?php } ?>
                        </td>
                    </tr>
                    <tr>
                        <td class="col-sm-3 text-right text-muted"><strong>Aadhaar Card:</strong></td>
                        <td class="col-sm-9">
                            <?php if (!empty($vendor_info->adhar_card)) { ?>
                                <span class="label label-default" style="font-size:12px; font-weight:700; color:#333; background:#e2e8f0;"><?= htmlspecialchars($vendor_info->adhar_card) ?></span>
                            <?php } else { echo '-'; } ?>

                            <?php if (!empty($vendor_info->adhar_file)) { ?>
                                <a href="<?= base_url($vendor_info->adhar_file) ?>" target="_blank" class="btn btn-xs btn-default" style="margin-left: 10px;">
                                    <i class="fa fa-file-image-o text-info"></i> View Aadhaar File
                                </a>
                            <?php } ?>
                        </td>
                    </tr>

                    <!-- Banking Details -->
                    <tr>
                        <td class="col-sm-3 text-right text-muted"><strong>Bank Details:</strong></td>
                        <td class="col-sm-9">
                            <?php if (!empty($vendor_info->bank_details)) { ?>
                                <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:4px; padding:8px 12px; font-family: monospace; font-size:12px;">
                                    <?= nl2br(htmlspecialchars($vendor_info->bank_details)) ?>
                                </div>
                            <?php } else { echo '-'; } ?>

                            <?php if (!empty($vendor_info->cheque_file)) { ?>
                                <div style="margin-top: 6px;">
                                    <a href="<?= base_url($vendor_info->cheque_file) ?>" target="_blank" class="btn btn-xs btn-default">
                                        <i class="fa fa-file-image-o text-success"></i> View Cancelled Cheque
                                    </a>
                                </div>
                            <?php } ?>
                        </td>
                    </tr>

                    <tr>
                        <td class="col-sm-3 text-right text-muted"><strong><?= lang('created_date') ?>:</strong></td>
                        <td class="col-sm-9"><?= !empty($vendor_info->createdate) ? display_datetime($vendor_info->createdate) : '-' ?></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="modal-footer">
        <button type="button" class="btn btn-default" data-dismiss="modal"><?= lang('close') ?></button>
    </div>
</div>

<script type="text/javascript">
    function print_vendor(print_id) {
        var printContents = document.getElementById(print_id).innerHTML;
        var originalContents = document.body.innerHTML;
        document.body.innerHTML = printContents;
        window.print();
        document.body.innerHTML = originalContents;
    }
</script>
