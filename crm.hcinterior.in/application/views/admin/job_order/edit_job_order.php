<?= message_box('success'); ?>
<?= message_box('error'); ?>

<style>
    .location-header {
        background-color: #f1f5f9;
        font-weight: bold;
        color: #334155;
    }
    .item-row.removed-row {
        opacity: 0.45;
        background-color: #fee2e2 !important;
        text-decoration: line-through;
    }
    .item-row.removed-row input {
        pointer-events: none;
        background: #f1f5f9;
    }
    .summary-card-edit {
        background: #ffffff;
        border: 1px solid #cbd5e1;
        border-radius: 6px;
        padding: 15px 20px;
        box-shadow: 0 2px 4px rgba(0,0,0,0.03);
    }
</style>

<div class="row">
    <div class="col-md-12">
        <div class="panel panel-custom">
            <div class="panel-heading">
                <div class="panel-title">
                    <i class="fa fa-pencil-square-o"></i> <strong>Edit Job Order</strong> - <?= htmlspecialchars($order->job_order_no) ?>
                    <span class="label label-warning" style="font-size:11px; margin-left:8px;"><i class="fa fa-tag"></i> <?= ucfirst(str_replace('_', ' ', $order->status)) ?></span>
                    <span class="pull-right">
                        <?php if (!empty($return_url)) { ?>
                            <a href="<?= $return_url ?>" class="btn btn-xs btn-primary mr-xs">
                                <i class="fa fa-arrow-left"></i> Back to Job Orders
                            </a>
                        <?php } elseif (!empty($return_client_id)) { ?>
                            <a href="<?= base_url('admin/client/details/' . $return_client_id . '/job_order') ?>" class="btn btn-xs btn-primary mr-xs">
                                <i class="fa fa-arrow-left"></i> Client Job Orders
                            </a>
                        <?php } ?>
                        <a href="<?= base_url('admin/job_order/view_order/' . $order->job_order_id) ?>" class="btn btn-xs btn-info" target="_blank">
                            <i class="fa fa-print"></i> View / Print Slip
                        </a>
                    </span>
                </div>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-sm-3">
                        <?php
                        $client_id_show = !empty($client->client_sr_id) ? $client->client_sr_id : (!empty($client->client_id) ? '#' . $client->client_id : 'N/A');
                        ?>
                        <small class="text-muted" style="text-transform:uppercase; font-size:10px; font-weight:700;">Client</small><br>
                        <strong><?= !empty($client->name) ? htmlspecialchars($client->name) : 'N/A' ?></strong>
                        <span class="label label-default" style="font-size: 10px;"><?= htmlspecialchars($client_id_show) ?></span>
                    </div>
                    <div class="col-sm-3">
                        <small class="text-muted" style="text-transform:uppercase; font-size:10px; font-weight:700;">Quotation / BOQ</small><br>
                        <strong><a href="<?= base_url('admin/proposals/view/proposal/' . $proposal->id) ?>" target="_blank" class="text-info"><?= htmlspecialchars($proposal->ref_no ?? 'N/A') ?></a></strong>
                    </div>
                    <div class="col-sm-3">
                        <small class="text-muted" style="text-transform:uppercase; font-size:10px; font-weight:700;">Order Date</small><br>
                        <strong><?= !empty($order->order_date) ? date('d-M-Y', strtotime($order->order_date)) : '-' ?></strong>
                    </div>
                    <div class="col-sm-3">
                        <small class="text-muted" style="text-transform:uppercase; font-size:10px; font-weight:700;">Job Order #</small><br>
                        <span class="label label-primary" style="font-size: 12px; font-weight: 700;"><?= htmlspecialchars($order->job_order_no) ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<form role="form" id="edit_job_order_form" action="<?= base_url('admin/job_order/update_job_order') ?>" method="post">
    <input type="hidden" name="job_order_id" value="<?= $order->job_order_id ?>">
    <input type="hidden" name="return_client_id" value="<?= !empty($return_client_id) ? $return_client_id : '' ?>">
    <input type="hidden" name="return_url" value="<?= !empty($return_url) ? htmlspecialchars($return_url) : '' ?>">

    <!-- STEP 1: ASSIGN / UPDATE VENDOR & SCHEDULE -->
    <div class="panel panel-custom">
        <div class="panel-heading">
            <div class="panel-title">
                <strong><span class="badge" style="background:#7c3aed; color:#fff;">1</span> Assign Vendor & Schedule</strong>
            </div>
        </div>
        <div class="panel-body form-horizontal">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="col-sm-4 control-label">Assigned Vendor <span class="text-danger">*</span></label>
                        <div class="col-sm-8">
                            <select name="vendor_id" id="vendor_id" class="form-control select_box" style="width: 100%;" required>
                                <option value="">-- Select Vendor --</option>
                                <?php if (!empty($vendors)) {
                                    foreach ($vendors as $v) { 
                                        $sel = ($v->Id == $order->vendor_id) ? 'selected' : '';
                                        ?>
                                        <option value="<?= $v->Id ?>" <?= $sel ?>>
                                            <?= htmlspecialchars($v->vendor_name) ?> <?= !empty($v->phone) ? ' (' . htmlspecialchars($v->phone) . ')' : '' ?> <?= !empty($v->city) ? ' - ' . htmlspecialchars($v->city) : '' ?>
                                        </option>
                                <?php }
                                } ?>
                            </select>
                            <small class="text-muted">
                                You can change / re-assign the contractor/vendor for this work order.
                            </small>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label class="col-sm-4 control-label">Delivery Target Date</label>
                        <div class="col-sm-8">
                            <input type="date" name="delivery_date" class="form-control" value="<?= !empty($order->delivery_date) ? $order->delivery_date : '' ?>">
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <div class="form-group">
                        <label class="col-sm-2 control-label">Notes & Instructions</label>
                        <div class="col-sm-10">
                            <textarea name="notes" rows="2" class="form-control" placeholder="Special contractor instructions, delivery timing, safety guidelines..."><?= !empty($order->notes) ? htmlspecialchars($order->notes) : '' ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- STEP 2: UPDATE QUANTITY & RATES FOR ITEMS -->
    <div class="panel panel-custom">
        <div class="panel-heading">
            <div class="panel-title">
                <strong><span class="badge badge-success">2</span> Update Quantities & Item Details</strong>
                <span class="pull-right text-muted" style="font-size: 13px;">
                    Active Items: <strong id="active_items_count" class="text-info"><?= count($order_items ?? []) ?></strong> | 
                    Total: <strong id="active_total_amount" class="text-success">₹ <?= number_format($order->total_amount, 2) ?></strong>
                </span>
            </div>
        </div>
        <div class="panel-body">
            <div class="alert alert-info">
                <i class="fa fa-info-circle"></i> <strong>Edit Quantities & Rates:</strong> Change the <strong>Order Qty</strong> or <strong>Rate</strong> in the fields below. Totals will update in real-time. Click the trash icon to remove an item from this Job Order.
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="edit_items_table">
                    <thead>
                        <tr class="bg-gray-lighter">
                            <th width="45" class="text-center">#</th>
                            <th class="col-sm-2">Location / Room</th>
                            <th class="col-sm-4">Item Name & Description</th>
                            <th class="col-sm-1 text-center">Unit</th>
                            <th class="col-sm-1 text-center">BOQ Qty</th>
                            <th class="col-sm-1 text-center" style="background:#fef3c7;">Order Qty <span class="text-danger">*</span></th>
                            <th class="col-sm-1 text-center">Rate (₹) <span class="text-danger">*</span></th>
                            <th class="col-sm-2 text-right">Total (₹)</th>
                            <th width="50" class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if (!empty($order_items)) {
                            $sl = 1;
                            $last_loc = '';
                            foreach ($order_items as $it) {
                                $current_loc = !empty($it->location_name) ? $it->location_name : 'General';
                                if ($current_loc !== $last_loc) {
                                    $last_loc = $current_loc;
                                ?>
                                    <tr class="location-header">
                                        <td colspan="9">
                                            <i class="fa fa-map-marker text-danger"></i> <?= htmlspecialchars($current_loc) ?>
                                        </td>
                                    </tr>
                                <?php } ?>

                                <tr class="item-row" id="row_<?= $it->job_order_item_id ?>">
                                    <td class="text-center"><?= $sl++ ?></td>
                                    <td>
                                        <span class="text-muted"><i class="fa fa-tag"></i> <?= htmlspecialchars($it->location_name ?? '-') ?></span>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($it->item_name) ?></strong>
                                        <?php if (!empty($it->jo_description)) { ?>
                                            <div style="font-size: 11px; color: #475569; margin-top: 4px; line-height: 1.4; white-space: pre-line; background: #f8fafc; padding: 4px 8px; border-left: 3px solid #0ea5e9; border-radius: 3px;">
                                                <strong style="color: #0284c7; display: block; font-size: 10px; text-transform: uppercase;">JO Description:</strong>
                                                <?= nl2br(htmlspecialchars($it->jo_description)) ?>
                                            </div>
                                        <?php } elseif (!empty($it->description)) { ?>
                                            <small class="text-muted" style="display:block; margin-top:3px;"><?= nl2br(htmlspecialchars($it->description)) ?></small>
                                        <?php } ?>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge" style="background:#f1f5f9; color:#475569; font-size:11px;"><?= htmlspecialchars($it->unit_type ?? 'Nos') ?></span>
                                    </td>
                                    <td class="text-center">
                                        <span class="text-muted"><?= floatval($it->boq_qty) > 0 ? floatval($it->boq_qty) : '-' ?></span>
                                    </td>
                                    <td style="background:#fffbeb;">
                                        <input type="number" step="any" min="0.01" 
                                            name="items[<?= $it->job_order_item_id ?>][qty]" 
                                            value="<?= floatval($it->qty) ?>" 
                                            class="form-control input-sm text-center item-qty" 
                                            data-id="<?= $it->job_order_item_id ?>" 
                                            style="font-weight:700; color:#0f172a; border-color:#f59e0b;" required>
                                    </td>
                                    <td>
                                        <input type="number" step="any" min="0" 
                                            name="items[<?= $it->job_order_item_id ?>][rate]" 
                                            value="<?= number_format($it->rate, 2, '.', '') ?>" 
                                            class="form-control input-sm text-center item-rate" 
                                            data-id="<?= $it->job_order_item_id ?>" required>
                                    </td>
                                    <td class="text-right">
                                        <strong class="item-line-total" id="line_total_<?= $it->job_order_item_id ?>">
                                            ₹ <?= number_format($it->total_amount, 2) ?>
                                        </strong>
                                    </td>
                                    <td class="text-center">
                                        <input type="hidden" name="items[<?= $it->job_order_item_id ?>][remove]" id="remove_<?= $it->job_order_item_id ?>" value="0">
                                        <button type="button" class="btn btn-xs btn-danger btn-toggle-remove" data-id="<?= $it->job_order_item_id ?>" title="Remove Item">
                                            <i class="fa fa-trash-o"></i>
                                        </button>
                                    </td>
                                </tr>
                            <?php }
                        } else { ?>
                            <tr>
                                <td colspan="9" class="text-center text-muted">No items in this Job Order.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

            <!-- ADD CUSTOM / EXTRA ITEMS -->
            <div style="margin-top: 25px; padding: 15px; background: #f8fafc; border: 1px dashed #3b82f6; border-radius: 6px;">
                <div class="row mb-sm">
                    <div class="col-sm-8">
                        <h4 style="margin: 0; color: #1e40af; font-weight: 700;">
                            <i class="fa fa-plus-circle text-info"></i> Add Extra / Custom Items (Optional)
                        </h4>
                        <p class="text-muted" style="margin: 3px 0 0 0; font-size: 12px;">
                            Agar is Job Order me koi extra work, on-site change ya additional item add karna ho, toh yahan add karein.
                        </p>
                    </div>
                    <div class="col-sm-4 text-right">
                        <button type="button" class="btn btn-sm btn-info" id="btn_add_custom_item">
                            <i class="fa fa-plus"></i> Add Custom Item
                        </button>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-striped" id="custom_items_table" style="background: #ffffff; margin-bottom: 0;">
                        <thead>
                            <tr style="background-color: #f1f5f9; color: #334155;">
                                <th width="170">Location / Room</th>
                                <th>Item Name & Description <span class="text-danger">*</span></th>
                                <th width="110" class="text-center">Unit</th>
                                <th width="100" class="text-center">Order Qty <span class="text-danger">*</span></th>
                                <th width="120" class="text-center">Rate (₹) <span class="text-danger">*</span></th>
                                <th width="130" class="text-right">Total (₹)</th>
                                <th width="50" class="text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="custom_items_body">
                            <tr id="no_custom_items_row">
                                <td colspan="7" class="text-center text-muted" style="padding: 12px;">
                                    <small><i class="fa fa-info-circle"></i> No custom items added yet.</small>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- SUMMARY & SAVE BAR -->
            <div class="summary-card-edit" style="margin-top: 25px;">
                <div class="row" style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap;">
                    <div class="col-md-6">
                        <h4 style="margin: 0; color: #0f172a; font-weight: 700;">
                            Total Work Order Value: <span id="summary_grand_total" class="text-success" style="font-size: 22px;">₹ <?= number_format($order->total_amount, 2) ?></span>
                        </h4>
                        <small class="text-muted">Calculated for <span id="summary_total_items"><?= count($order_items ?? []) ?></span> active items in this Job Order.</small>
                    </div>
                    <div class="col-md-6 text-right">
                        <button type="submit" class="btn btn-primary btn-lg" style="padding: 10px 28px; font-weight: 700;">
                            <i class="fa fa-check"></i> Save & Update Job Order
                        </button>
                        <?php 
                        $cancel_target = !empty($return_url) ? $return_url : (!empty($return_client_id) ? base_url('admin/client/details/' . $return_client_id . '/job_order') : base_url('admin/job_order/view_order/' . $order->job_order_id));
                        ?>
                        <a href="<?= $cancel_target ?>" class="btn btn-default btn-lg" style="margin-left: 10px;">
                            <i class="fa fa-times"></i> Cancel
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

<script type="text/javascript">
$(document).ready(function() {
    function formatCurrency(num) {
        return '₹ ' + parseFloat(num).toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function recalculateEditTotals() {
        var grandTotal = 0;
        var activeCount = 0;

        // Existing items
        $('#edit_items_table tbody tr.item-row').each(function() {
            var row = $(this);
            var id = row.attr('id').replace('row_', '');
            var isRemoved = $('#remove_' + id).val() == '1';

            if (!isRemoved) {
                var qty = parseFloat(row.find('.item-qty').val()) || 0;
                var rate = parseFloat(row.find('.item-rate').val()) || 0;
                var lineTotal = qty * rate;

                row.find('#line_total_' + id).text(formatCurrency(lineTotal));
                grandTotal += lineTotal;
                activeCount++;
            }
        });

        // Custom items
        $('#custom_items_body tr.custom-item-row').each(function() {
            var row = $(this);
            var qty = parseFloat(row.find('.custom-item-qty').val()) || 0;
            var rate = parseFloat(row.find('.custom-item-rate').val()) || 0;
            var lineTotal = qty * rate;

            row.find('.custom-line-total').text(formatCurrency(lineTotal));
            grandTotal += lineTotal;
            activeCount++;
        });

        $('#active_items_count').text(activeCount);
        $('#active_total_amount').text(formatCurrency(grandTotal));
        $('#summary_total_items').text(activeCount);
        $('#summary_grand_total').text(formatCurrency(grandTotal));
    }

    // Input changes trigger recalculate
    $(document).on('input change', '.item-qty, .item-rate, .custom-item-qty, .custom-item-rate', function() {
        recalculateEditTotals();
    });

    // Toggle remove existing item
    $(document).on('click', '.btn-toggle-remove', function() {
        var id = $(this).data('id');
        var row = $('#row_' + id);
        var removeInput = $('#remove_' + id);

        if (removeInput.val() == '0') {
            removeInput.val('1');
            row.addClass('removed-row');
            $(this).removeClass('btn-danger').addClass('btn-default').html('<i class="fa fa-undo"></i> Undo');
        } else {
            removeInput.val('0');
            row.removeClass('removed-row');
            $(this).removeClass('btn-default').addClass('btn-danger').html('<i class="fa fa-trash-o"></i>');
        }

        recalculateEditTotals();
    });

    // Custom items handler
    var customIndex = 0;
    $('#btn_add_custom_item').on('click', function() {
        $('#no_custom_items_row').hide();
        customIndex++;

        var rowHtml = '<tr class="custom-item-row" id="custom_row_' + customIndex + '">' +
            '<td><input type="text" name="custom_items[' + customIndex + '][location_name]" class="form-control input-sm" placeholder="e.g. Living, Kitchen" value="General"></td>' +
            '<td>' +
                '<input type="text" name="custom_items[' + customIndex + '][item_name]" class="form-control input-sm mb-xs" placeholder="Item Name (Required)" required>' +
                '<textarea name="custom_items[' + customIndex + '][description]" class="form-control input-sm" rows="1" placeholder="Specification / Notes (Optional)"></textarea>' +
            '</td>' +
            '<td>' +
                '<select name="custom_items[' + customIndex + '][unit_type]" class="form-control input-sm">' +
                    '<option value="Nos">Nos</option>' +
                    '<option value="Sq">Sq</option>' +
                    '<option value="Rft">Rft</option>' +
                    '<option value="L.S.">L.S.</option>' +
                    '<option value="Set">Set</option>' +
                '</select>' +
            '</td>' +
            '<td><input type="number" step="any" min="0.01" name="custom_items[' + customIndex + '][qty]" value="1" class="form-control input-sm text-center custom-item-qty" required></td>' +
            '<td><input type="number" step="any" min="0" name="custom_items[' + customIndex + '][rate]" value="0" class="form-control input-sm text-center custom-item-rate" required></td>' +
            '<td class="text-right"><strong class="custom-line-total">₹ 0.00</strong></td>' +
            '<td class="text-center">' +
                '<button type="button" class="btn btn-xs btn-danger btn-remove-custom" data-id="' + customIndex + '"><i class="fa fa-trash-o"></i></button>' +
            '</td>' +
        '</tr>';

        $('#custom_items_body').append(rowHtml);
        recalculateEditTotals();
    });

    $(document).on('click', '.btn-remove-custom', function() {
        var id = $(this).data('id');
        $('#custom_row_' + id).remove();
        if ($('#custom_items_body tr.custom-item-row').length === 0) {
            $('#no_custom_items_row').show();
        }
        recalculateEditTotals();
    });

    // Form submit validation
    $('#edit_job_order_form').on('submit', function(e) {
        var activeCount = 0;
        $('#edit_items_table tbody tr.item-row').each(function() {
            var id = $(this).attr('id').replace('row_', '');
            if ($('#remove_' + id).val() == '0') {
                activeCount++;
            }
        });
        activeCount += $('#custom_items_body tr.custom-item-row').length;

        if (activeCount === 0) {
            e.preventDefault();
            alert('Please keep at least one active item in this Job Order.');
            return false;
        }
    });
});
</script>
