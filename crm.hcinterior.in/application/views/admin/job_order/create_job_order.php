<?= message_box('success'); ?>
<?= message_box('error'); ?>

<style>
    .location-header {
        background-color: #f5f7fa;
        font-weight: bold;
        color: #333;
    }

    .item-row.selected-row {
        background-color: #f0fdf4 !important;
    }

    .summary-bar {
        background: #eef2f7;
        border: 1px solid #d3dbe3;
        padding: 12px 18px;
        border-radius: 4px;
        margin-bottom: 20px;
    }
</style>

<div class="row">
    <!-- Proposal & Client Info Bar -->
    <div class="col-md-12">
        <div class="panel panel-custom">
            <div class="panel-heading">
                <div class="panel-title">
                    <i class="fa fa-file-text-o"></i> <strong>BOQ Details</strong> - <?= htmlspecialchars($proposal->ref_no) ?>
                    <span class="label label-success" style="font-size:11px; margin-left:8px;"><i class="fa fa-check-circle"></i> Latest Quotation</span>
                    <span class="pull-right">
                        <?php if (!empty($client->client_id)) { ?>
                            <a href="<?= base_url('admin/client/details/' . $client->client_id . '/job_order') ?>" class="btn btn-xs btn-primary mr-xs">
                                <i class="fa fa-arrow-left"></i> Client Job Orders
                            </a>
                        <?php } ?>
                        <?php if (!empty($existing_orders)) { ?>
                            <a href="<?= base_url('admin/job_order/proposal_orders/' . $proposal->id) ?>" class="btn btn-xs btn-warning" target="_blank">
                                <i class="fa fa-list"></i> Existing Orders (<?= count($existing_orders) ?>)
                            </a>
                        <?php } ?>
                    </span>
                </div>
            </div>
            <div class="panel-body">
                <div class="row">
                    <div class="col-sm-4">
                        <?php
                        $client_id_show = !empty($client->client_sr_id) ? $client->client_sr_id : (!empty($client->client_id) ? '#' . $client->client_id : (!empty($proposal->client_id) ? '#' . $proposal->client_id : 'N/A'));
                        ?>
                        <strong>Client ID:</strong> <span class="label label-default" style="font-size: 11px;"><?= htmlspecialchars($client_id_show) ?></span><br>
                        <strong>Client Name:</strong> <strong><?= !empty($client->name) ? htmlspecialchars($client->name) : 'N/A' ?></strong>
                    </div>
                    <div class="col-sm-4">
                        <strong>Proposal Ref #:</strong> <a href="<?= base_url('admin/proposals/view/proposal/' . $proposal->id) ?>" target="_blank" class="text-info"><?= htmlspecialchars($proposal->ref_no) ?></a><br>
                        <strong>Date:</strong> <?= !empty($proposal->proposal_date) ? display_date($proposal->proposal_date) : '-' ?>
                    </div>
                    <div class="col-sm-4">
                        <strong>BOQ Amount:</strong> ₹ <?= number_format($proposal->totalToBePaid > 0 ? $proposal->totalToBePaid : $proposal->grand_total, 2) ?><br>
                        <strong>Job Order #:</strong>
                        <span id="preview_job_order_no" class="label label-primary" style="font-size: 12px; font-weight: 700;"><?= htmlspecialchars($next_job_order_no ?? '') ?></span>
                        <span id="preview_additional_badge" class="label" style="background:#7c3aed; color:#fff; font-size:11px; font-weight:700; display:none; margin-left:5px;"><i class="fa fa-plus-circle"></i> Additional Order</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<form role="form" id="job_order_form" action="<?= base_url('admin/job_order/save_job_order') ?>" method="post">
    <input type="hidden" name="proposal_id" value="<?= $proposal->id ?>">
    <input type="hidden" name="client_id" value="<?= !empty($client->client_id) ? $client->client_id : $proposal->client_id ?>">

    <!-- STEP 1: ITEM SELECTION (PEHLE ITEM SELECTION) -->
    <div class="panel panel-custom">
        <div class="panel-heading">
            <div class="panel-title">
                <strong><span class="badge badge-primary">STEP 1</span> Select Items for Job Order</strong>
                <span class="pull-right text-muted" style="font-size: 13px;">
                    Selected: <strong id="selected_count_badge" class="text-success">0</strong> items | Total: <strong id="selected_total_badge" class="text-success">₹ 0.00</strong>
                </span>
            </div>
        </div>
        <div class="panel-body">
            <div class="alert alert-info">
                <i class="fa fa-info-circle"></i> <strong>Item Selection:</strong> Select the checkboxes for the items to include in this Job Order. You can adjust the order quantity and rate as needed.
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-hover" id="items_selection_table">
                    <thead>
                        <tr class="bg-gray-lighter">
                            <th width="40" class="text-center">
                                <input type="checkbox" id="select_all_items" title="Select All">
                            </th>
                            <th width="50" class="text-center">#</th>
                            <th class="col-sm-2">Location / Room</th>
                            <th class="col-sm-4">Item Name</th>
                            <th class="col-sm-1 text-center">BOQ Qty</th>
                            <th class="col-sm-1 text-center">Order Qty</th>
                            <th class="col-sm-1 text-center">Rate (₹)</th>
                            <th class="col-sm-2 text-right">Total (₹)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if (!empty($items)) {
                            $last_loc = '';
                            $sl = 1;
                            foreach ($items as $idx => $it) {
                                $current_loc = !empty($it['location_name']) ? $it['location_name'] : 'General';
                                if ($current_loc !== $last_loc) {
                                    $last_loc = $current_loc;
                        ?>
                                    <tr class="location-header">
                                        <td colspan="8">
                                            <i class="fa fa-map-marker text-danger"></i> <?= htmlspecialchars($current_loc) ?>
                                        </td>
                                    </tr>
                                <?php }

                                $is_already_ordered = !empty($ordered_map[$it['id']]);
                                ?>
                                <tr class="item-row" id="row_<?= $it['id'] ?>">
                                    <td class="text-center">
                                        <input type="checkbox" name="items[<?= $it['id'] ?>][selected]" value="1" class="item-check" data-id="<?= $it['id'] ?>">
                                        <input type="hidden" name="items[<?= $it['id'] ?>][proposal_item_id]" value="<?= $it['id'] ?>">
                                        <input type="hidden" name="items[<?= $it['id'] ?>][location_name]" value="<?= htmlspecialchars($it['location_name'] ?? '') ?>">
                                        <input type="hidden" name="items[<?= $it['id'] ?>][floor_id]" value="<?= $it['floor_id'] ?? '' ?>">
                                        <input type="hidden" name="items[<?= $it['id'] ?>][item_id]" value="<?= $it['item_id'] ?? '' ?>">
                                        <input type="hidden" name="items[<?= $it['id'] ?>][item_name]" value="<?= htmlspecialchars($it['item_name']) ?>">
                                        <input type="hidden" name="items[<?= $it['id'] ?>][description]" value="<?= htmlspecialchars(!empty($it['jo_description']) ? $it['jo_description'] : ($it['description'] ?? '')) ?>">
                                        <input type="hidden" name="items[<?= $it['id'] ?>][jo_description]" value="<?= htmlspecialchars($it['jo_description'] ?? '') ?>">
                                        <input type="hidden" name="items[<?= $it['id'] ?>][unit_type]" value="<?= htmlspecialchars($it['unit_type'] ?? '') ?>">
                                        <input type="hidden" name="items[<?= $it['id'] ?>][boq_qty]" value="<?= $it['qty'] ?>">
                                    </td>
                                    <td class="text-center"><?= $sl++ ?></td>
                                    <td>
                                        <span class="text-muted"><i class="fa fa-tag"></i> <?= htmlspecialchars($it['location_name'] ?? '-') ?></span>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($it['item_name']) ?></strong>
                                        <?php if (!empty($it['jo_description'])) { ?>
                                            <div style="font-size: 11px; color: #475569; margin-top: 4px; line-height: 1.4; white-space: pre-line; background: #f8fafc; padding: 4px 8px; border-left: 3px solid #0ea5e9; border-radius: 3px;">
                                                <strong style="color: #0284c7; display: block; font-size: 10px; text-transform: uppercase; margin-bottom: 2px;">JO Description:</strong>
                                                <?= nl2br(htmlspecialchars($it['jo_description'])) ?>
                                            </div>
                                        <?php } ?>
                                        <?php if (!empty($it['image_url'])) { ?>
                                            <br>
                                            <a href="<?= $it['image_url'] ?>" target="_blank">
                                                <img src="<?= $it['image_url'] ?>" alt="" style="max-height: 50px; max-width: 80px; margin-top: 4px; border: 1px solid #ddd; border-radius: 3px;">
                                            </a>
                                        <?php } ?>
                                        <?php if ($is_already_ordered) {
                                            foreach ($ordered_map[$it['id']] as $ord) { ?>
                                                <br><span class="label label-warning" title="Already ordered">
                                                    <i class="fa fa-info-circle"></i> In <?= htmlspecialchars($ord->job_order_no) ?> (<?= floatval($ord->qty) ?> <?= htmlspecialchars($it['unit_type'] ?? '') ?> - <?= htmlspecialchars($ord->vendor_name) ?>)
                                                </span>
                                        <?php }
                                        } ?>
                                    </td>
                                    <td class="text-center">
                                        <span class=""><?= floatval($it['qty']) ?> <?= htmlspecialchars($it['unit_type'] ?? '') ?></span>
                                    </td>
                                    <td>
                                        <input type="number" step="any" min="0.01" name="items[<?= $it['id'] ?>][qty]" value="<?= floatval($it['qty']) ?>" class="form-control input-sm text-center item-qty" data-id="<?= $it['id'] ?>" disabled>
                                    </td>
                                    <td>
                                        <?php
                                        $default_item_rate = isset($it['jo_price']) ? floatval($it['jo_price']) : 0.00;
                                        ?>
                                        <input type="number" step="any" min="0" name="items[<?= $it['id'] ?>][rate]" value="<?= number_format($default_item_rate, 2, '.', '') ?>" class="form-control input-sm text-center item-rate" data-id="<?= $it['id'] ?>" disabled>
                                    </td>
                                    <td class="text-right">
                                        <strong class="item-line-total" id="line_total_<?= $it['id'] ?>">₹ 0.00</strong>
                                    </td>
                                </tr>
                            <?php }
                        } else { ?>
                            <tr>
                                <td colspan="8" class="text-center text-muted">No items found in this proposal.</td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

            <!-- CUSTOM / ADDITIONAL ITEMS -->
            <div style="margin-top: 25px; padding: 15px; background: #f8fafc; border: 1px dashed #3b82f6; border-radius: 6px;">
                <div class="row mb-sm">
                    <div class="col-sm-8">
                        <h4 style="margin: 0; color: #1e40af; font-weight: 700;">
                            <i class="fa fa-plus-circle text-info"></i> Custom / Additional Items (Optional)
                        </h4>
                        <p class="text-muted" style="margin: 3px 0 0 0; font-size: 12px;">
                            Agar BOQ ke alawa koi extra work, custom fabrication ya material add karna ho, toh yahan add karein.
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
                                <td colspan="7" class="text-center text-muted" style="padding: 16px;">
                                    <i class="fa fa-info-circle"></i> No custom items added yet. Click <strong><i class="fa fa-plus"></i> Add Custom Item</strong> button above to add extra items.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- STEP 2: VENDOR SELECTION & ORDER DETAILS (ITEM SELECTION KE BAAD) -->
    <div class="panel panel-custom">
        <div class="panel-heading">
            <div class="panel-title">
                <strong><span class="badge badge-success">STEP 2</span> Select Vendor & Order Details</strong>
            </div>
        </div>
        <div class="panel-body form-horizontal">
            <div class="row">
                <div class="col-md-6">
                    <div class="form-group">
                        <label class="col-sm-4 control-label">Vendor <span class="text-danger">*</span></label>
                        <div class="col-sm-8">
                            <select name="vendor_id" id="vendor_id" class="form-control select_box" style="width: 100%;" required>
                                <option value="">-- Select Vendor --</option>
                                <?php if (!empty($vendors)) {
                                    foreach ($vendors as $v) { ?>
                                        <option value="<?= $v->Id ?>">
                                            <?= htmlspecialchars($v->vendor_name) ?> <?= !empty($v->phone) ? ' (' . htmlspecialchars($v->phone) . ')' : '' ?> <?= !empty($v->city) ? ' - ' . htmlspecialchars($v->city) : '' ?>
                                        </option>
                                <?php }
                                } ?>
                            </select>
                            <small class="text-muted">
                                Vendor not in list? <a href="<?= base_url('admin/vendor/create_vendor') ?>" target="_blank" class="text-info"><i class="fa fa-plus"></i> Add New Vendor</a>
                            </small>

                            <!-- Additional Job Order Alert (shown dynamically when vendor already has order for this proposal) -->
                            <div id="additional_order_alert" class="alert" style="display:none; margin-top:10px; margin-bottom:0; padding:10px 14px; border-radius:6px; background-color:#f5f3ff; border:1px solid #c4b5fd; border-left:4px solid #7c3aed;">
                                <div style="font-weight:700; color:#5b21b6; font-size:13px;">
                                    <i class="fa fa-plus-circle"></i> Additional Job Order Detected
                                </div>
                                <div style="font-size:12px; color:#4c1d95; margin-top:4px; line-height:1.4;">
                                    An order (<strong id="alert_base_order_no"></strong>) already exists for this vendor on this quotation.
                                    This will be created as <strong>Additional Job Order #<span id="alert_add_seq"></span></strong> with Job Order number: <span id="alert_new_order_no" class="label" style="background:#7c3aed; color:#fff; font-size:11px; font-weight:700;"></span>.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="form-group">
                        <label class="col-sm-4 control-label"><?= lang('order_date') ?> <span class="text-danger">*</span></label>
                        <div class="col-sm-8">
                            <input type="date" name="order_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="col-sm-4 control-label">Delivery Date</label>
                        <div class="col-sm-8">
                            <input type="date" name="delivery_date" class="form-control">
                        </div>
                    </div>
                </div>
            </div>

            <div class="row">
                <div class="col-md-12">
                    <div class="form-group">
                        <label class="col-sm-2 control-label">Special Instructions / Notes</label>
                        <div class="col-sm-10">
                            <textarea name="notes" rows="3" class="form-control" placeholder="Vendor work specifications, site safety guidelines, delivery timing, payment milestone notes..."></textarea>
                        </div>
                    </div>
                </div>
            </div>

            <hr>

            <div class="row">
                <div class="col-sm-6">
                    <h4>Selected Items: <strong id="footer_selected_count" class="text-primary">0</strong></h4>
                    <h4>Estimated Value: <strong id="footer_selected_amount" class="text-success">₹ 0.00</strong></h4>
                </div>
                <div class="col-sm-6 text-right">
                    <a href="<?= base_url('admin/client/details/' . (!empty($client->client_id) ? $client->client_id : $proposal->client_id) . '/boq') ?>" class="btn btn-default mr-sm">
                        <i class="fa fa-arrow-left"></i> Back to BOQ
                    </a>
                    <button type="submit" id="btn_submit_order" class="btn btn-success btn-lg">
                        <i class="fa fa-check"></i> <span id="btn_submit_text">Generate Job Order</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>

<script type="text/javascript">
    $(document).ready(function() {
        var customItemIndex = 0;

        function addCustomItemRow(loc, name, desc, unit, qty, rate) {
            customItemIndex++;
            var idx = customItemIndex;
            var locVal = loc || '';
            var nameVal = name || '';
            var descVal = desc || '';
            var unitVal = unit || 'Nos';
            var qtyVal = qty !== undefined ? qty : '1';
            var rateVal = rate !== undefined ? rate : '0.00';

            var units = ['Nos', 'Sqft', 'Rft', 'Pcs', 'Set', 'Lumpsum', 'Kg', 'Mtr'];
            var unitOptions = '';
            units.forEach(function(u) {
                var sel = (u === unitVal) ? ' selected' : '';
                unitOptions += '<option value="' + u + '"' + sel + '>' + u + '</option>';
            });

            var rowHtml = '<tr class="custom-item-row" id="custom_row_' + idx + '">' +
                '<td>' +
                '<input type="text" name="custom_items[' + idx + '][location_name]" class="form-control input-sm custom-loc" value="' + locVal + '" placeholder="e.g. Master Bedroom">' +
                '</td>' +
                '<td>' +
                '<input type="text" name="custom_items[' + idx + '][item_name]" class="form-control input-sm custom-name" value="' + nameVal + '" placeholder="Item name / Custom work" required>' +
                '<textarea name="custom_items[' + idx + '][description]" class="form-control input-sm" style="margin-top:4px;" rows="1" placeholder="Description / Specs (optional)">' + descVal + '</textarea>' +
                '</td>' +
                '<td>' +
                '<select name="custom_items[' + idx + '][unit_type]" class="form-control input-sm custom-unit">' +
                unitOptions +
                '</select>' +
                '</td>' +
                '<td>' +
                '<input type="number" step="any" min="0.01" name="custom_items[' + idx + '][qty]" value="' + qtyVal + '" class="form-control input-sm text-center custom-qty">' +
                '</td>' +
                '<td>' +
                '<input type="number" step="any" min="0" name="custom_items[' + idx + '][rate]" value="' + rateVal + '" class="form-control input-sm text-center custom-rate">' +
                '</td>' +
                '<td class="text-right" style="vertical-align: middle;">' +
                '<strong class="custom-line-total text-info" id="custom_total_' + idx + '">₹ 0.00</strong>' +
                '</td>' +
                '<td class="text-center" style="vertical-align: middle;">' +
                '<button type="button" class="btn btn-xs btn-danger btn-remove-custom" title="Remove"><i class="fa fa-times"></i></button>' +
                '</td>' +
                '</tr>';

            $('#custom_items_body').append(rowHtml);
            calculateTotals();
        }

        // Button to add more custom item rows
        $('#btn_add_custom_item').on('click', function() {
            $('#no_custom_items_row').remove();
            addCustomItemRow();
        });

        // Remove custom item row
        $(document).on('click', '.btn-remove-custom', function() {
            $(this).closest('tr').remove();
            if ($('.custom-item-row').length === 0) {
                $('#custom_items_body').html('<tr id="no_custom_items_row"><td colspan="7" class="text-center text-muted" style="padding: 16px;"><i class="fa fa-info-circle"></i> No custom items added yet. Click <strong><i class="fa fa-plus"></i> Add Custom Item</strong> button above to add extra items.</td></tr>');
            }
            calculateTotals();
        });

        function calculateTotals() {
            var count = 0;
            var totalAmount = 0;

            // 1. BOQ items
            $('.item-check').each(function() {
                var id = $(this).data('id');
                var isChecked = $(this).is(':checked');
                var qtyInput = $('input[name="items[' + id + '][qty]"]');
                var rateInput = $('input[name="items[' + id + '][rate]"]');
                var lineTotalSpan = $('#line_total_' + id);
                var row = $('#row_' + id);

                if (isChecked) {
                    count++;
                    row.addClass('selected-row');
                    qtyInput.prop('disabled', false);
                    rateInput.prop('disabled', false);

                    var qty = parseFloat(qtyInput.val()) || 0;
                    var rate = parseFloat(rateInput.val()) || 0;
                    var lineTotal = qty * rate;

                    lineTotalSpan.text('₹ ' + lineTotal.toLocaleString('en-IN', {
                        minimumFractionDigits: 2,
                        maximumFractionDigits: 2
                    }));
                    totalAmount += lineTotal;
                } else {
                    row.removeClass('selected-row');
                    qtyInput.prop('disabled', true);
                    rateInput.prop('disabled', true);
                    lineTotalSpan.text('₹ 0.00');
                }
            });

            // 2. Custom items
            $('.custom-item-row').each(function() {
                var row = $(this);
                var name = $.trim(row.find('.custom-name').val());
                var qty = parseFloat(row.find('.custom-qty').val()) || 0;
                var rate = parseFloat(row.find('.custom-rate').val()) || 0;
                var lineTotal = qty * rate;

                row.find('.custom-line-total').text('₹ ' + lineTotal.toLocaleString('en-IN', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2
                }));

                if (name !== '' && qty > 0) {
                    count++;
                    totalAmount += lineTotal;
                }
            });

            $('#selected_count_badge').text(count);
            $('#footer_selected_count').text(count);

            var formattedTotal = '₹ ' + totalAmount.toLocaleString('en-IN', {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            });
            $('#selected_total_badge').text(formattedTotal);
            $('#footer_selected_amount').text(formattedTotal);
        }

        // Item checkbox changed
        $(document).on('change', '.item-check', function() {
            calculateTotals();
        });

        // Select All Checkbox
        $('#select_all_items').on('change', function() {
            var isChecked = $(this).is(':checked');
            $('.item-check').prop('checked', isChecked);
            calculateTotals();
        });

        // Qty or Rate changed on BOQ or Custom items
        $(document).on('input', '.item-qty, .item-rate, .custom-qty, .custom-rate, .custom-name', function() {
            calculateTotals();
        });

        // Form submit validation
        $('#job_order_form').on('submit', function(e) {
            // Count valid BOQ items
            var boqCount = $('.item-check:checked').length;

            // Count valid custom items (must have name and qty > 0)
            var customCount = 0;
            var hasInvalidCustom = false;
            $('.custom-item-row').each(function() {
                var row = $(this);
                var name = $.trim(row.find('.custom-name').val());
                var qty = parseFloat(row.find('.custom-qty').val()) || 0;
                if (name !== '') {
                    if (qty <= 0) {
                        hasInvalidCustom = true;
                    } else {
                        customCount++;
                    }
                }
            });

            if (hasInvalidCustom) {
                e.preventDefault();
                alert('Custom item quantity must be greater than 0.');
                return false;
            }

            if (boqCount === 0 && customCount === 0) {
                e.preventDefault();
                alert('Please select at least one item from the BOQ or add a custom item to create a Job Order.');
                $('html, body').animate({
                    scrollTop: $("#items_selection_table").offset().top - 100
                }, 500);
                return false;
            }

            var vendor = $('#vendor_id').val();
            if (!vendor) {
                e.preventDefault();
                alert('Please select a vendor for this Job Order.');
                $('#vendor_id').focus();
                return false;
            }
        });

        // Dynamic order number preview & Additional Job Order detection
        $('#vendor_id').on('change', function() {
            var vendorId = $(this).val();
            var proposalId = $('input[name="proposal_id"]').val();
            var clientId = $('input[name="client_id"]').val();

            if (!vendorId) {
                $('#preview_additional_badge').hide();
                $('#additional_order_alert').slideUp(200);
                $('#btn_submit_text').text('Generate Job Order');
                return;
            }

            $.ajax({
                url: '<?= base_url("admin/job_order/get_next_order_no_ajax") ?>',
                type: 'POST',
                data: {
                    proposal_id: proposalId,
                    client_id: clientId,
                    vendor_id: vendorId
                },
                dataType: 'json',
                success: function(res) {
                    if (res && res.job_order_no) {
                        $('#preview_job_order_no').text(res.job_order_no);
                        if (res.is_additional) {
                            $('#preview_additional_badge').show();
                            $('#alert_base_order_no').text(res.base_job_order_no);
                            $('#alert_add_seq').text(res.additional_seq);
                            $('#alert_new_order_no').text(res.job_order_no);
                            $('#additional_order_alert').slideDown(200);
                            $('#btn_submit_text').text('Generate Additional Job Order (' + res.job_order_no + ')');
                        } else {
                            $('#preview_additional_badge').hide();
                            $('#additional_order_alert').slideUp(200);
                            $('#btn_submit_text').text('Generate Job Order');
                        }
                    }
                }
            });
        });

        if ($('#vendor_id').val()) {
            $('#vendor_id').trigger('change');
        }
    });
</script>