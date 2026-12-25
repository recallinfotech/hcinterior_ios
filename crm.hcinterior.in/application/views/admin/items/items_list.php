<?= message_box('success'); ?>
<?= message_box('error');
$created = can_action('39', 'created');
$edited = can_action('39', 'edited');
$deleted = can_action('39', 'deleted');
if (!empty($created) || !empty($edited)) {
?>
    <div class="nav-tabs-custom">
        <?php $is_department_head = is_department_head();
        if ($this->session->userdata('user_type') == 1 || !empty($is_department_head)) { ?>
            <div class="btn-group pull-right btn-with-tooltip-group _filter_data filtered" data-toggle="tooltip" data-title="<?php echo lang('filter_by'); ?>">
                <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                    <i class="fa fa-filter" aria-hidden="true"></i>
                </button>
                <ul class="dropdown-menu group animated zoomIn" style="width:300px;">
                    <li class="filter_by all_filter"><a href="#"><?php echo lang('all'); ?></a></li>
                    <li class="divider"></li>

                    <li class="dropdown-submenu pull-left " id="by_product_type">
                        <a href="#" tabindex="-1">By Product Type</a>
                        <ul class="dropdown-menu dropdown-menu-left by_product_type" style="">
                            <li class="filter_by" id="Main_Product" search-type="by_product_type">
                                <a href="#">Main Product (<?= number_format(!empty($main_product_count) ? $main_product_count : 0) ?>)</a>
                            </li>
                            <li class="filter_by" id="Sub_Product" search-type="by_product_type">
                                <a href="#">Sub Product (<?= number_format(!empty($sub_product_count) ? $sub_product_count : 0) ?>)</a>
                            </li>
                            <?php if (!empty($child_product_count)) { ?>
                            <li class="filter_by" id="Child_Product" search-type="by_product_type">
                                <a href="#">Child Product (<?= number_format($child_product_count) ?>)</a>
                            </li>
                            <?php } ?>
                        </ul>
                    </li>
                    <div class="clearfix"></div>

                    <li class="dropdown-submenu pull-left  " id="from_account">
                        <a href="#" tabindex="-1"><?php echo lang('by') . ' ' . lang('group'); ?></a>
                        <ul class="dropdown-menu dropdown-menu-left from_account" style="">
                            <?php if (!empty($all_customer_group)) { ?>
                                <?php foreach ($all_customer_group as $customer_group_id =>  $customer_group) {
                                ?>
                                    <li class="filter_by" id="<?= $customer_group_id ?>" search-type="by_group">
                                        <a href="#"><?php echo $customer_group; ?></a>
                                    </li>
                                <?php }
                                ?>
                                <div class="clearfix"></div>
                            <?php } ?>
                        </ul>
                    </li>
                    <div class="clearfix"></div>
                    <li class="dropdown-submenu pull-left " id="to_account">
                        <a href="#" tabindex="-1"><?php echo lang('by') . ' ' . lang('manufacturer'); ?></a>
                        <ul class="dropdown-menu dropdown-menu-left to_account" style="">
                            <?php
                            if (!empty($all_manufacturer)) { ?>
                                <?php foreach ($all_manufacturer as $manufacturer_id => $manufacturer) {
                                ?>
                                    <li class="filter_by" id="<?= $manufacturer_id ?>" search-type="by_manufacturer">
                                        <a href="#"><?php echo $manufacturer; ?></a>
                                    </li>
                                <?php }
                                ?>
                                <div class="clearfix"></div>
                            <?php } ?>
                        </ul>
                    </li>
                    <div class="clearfix"></div>
                    <li class="dropdown-submenu pull-left " id="by_category">
                        <a href="#" tabindex="-1"><?php echo lang('by') . ' ' . lang('warehouse'); ?></a>
                        <ul class="dropdown-menu dropdown-menu-left by_category" style="">
                            <?php
                            if (!empty($warehouseList)) { ?>
                                <?php foreach ($warehouseList as $warehouseId => $warehouseName) {
                                ?>
                                    <li class="filter_by" id="<?= $warehouseId ?>" search-type="by_warehourse">
                                        <a href="#"><?php echo $warehouseName; ?></a>
                                    </li>
                                <?php }
                                ?>
                                <div class="clearfix"></div>
                            <?php } ?>
                        </ul>
                    </li>
                </ul>
            </div>
        <?php } ?>
        <!-- Tabs within a box -->



        <!-- Tabs within a box -->
        <ul class="nav nav-tabs">

            <li class="active"><a href="<?= base_url('admin/items/items_list') ?>"><?= lang('all_items') ?></a>
            </li>
            <li class=""><a href="<?= base_url('admin/items/new_items') ?>"><?= lang('new_items') ?></a>
            </li>
            <li class=""><a href="<?= base_url('admin/items/newitems_group') ?>"><?= lang('group') . ' ' . lang('list') ?></a>
            </li>


            <li class=""><a href="<?= base_url('admin/items/items_manufacturerlist') ?>"><?= lang('manufacturer') . ' ' . lang('list') ?></a>
            </li>
               <li class=""><a href="<?= base_url('admin/items/items_category_location') ?>"><?= lang('Category Location') . ' ' . lang('list') ?></a>
            </li>
            <li><a class="import" href="<?= base_url() ?>admin/items/import"><?= lang('import') . ' ' . lang('items') ?></a>
            </li>
            <li class=""><a href="<?= base_url('admin/items/pricing_sessions') ?>"><i class="fa fa-calendar"></i> Pricing Sessions</a>
            </li>
            <li class=""><a href="<?= base_url('admin/items/session_item_pricing') ?>"><i class="fa fa-tags"></i> Session Pricing</a>
            </li>
         
        </ul>
        <style type="text/css">
            .custom-bulk-button {
                display: initial;
            }
            .product-type-filter-group .btn {
                transition: all 0.2s ease-in-out;
                border-color: #cfdbe2;
                color: #555;
                background-color: #fff;
            }
            .product-type-filter-group .btn:hover {
                background-color: #f5f7fa;
            }
            .product-type-filter-group .btn.active {
                background-color: #3a3f51 !important;
                border-color: #3a3f51 !important;
                color: #fff !important;
                box-shadow: 0 2px 6px rgba(58, 63, 81, 0.25);
            }
            .product-type-filter-group .btn.active .text-muted,
            .product-type-filter-group .btn.active .text-success,
            .product-type-filter-group .btn.active .text-info,
            .product-type-filter-group .btn.active .text-warning {
                color: #fff !important;
            }
        </style>
        <div class="tab-content bg-white">
            <!-- ************** general *************-->
            <div class="tab-pane <?= $active == 1 ? 'active' : ''; ?>" id="manage">
            <?php } else { ?>
                <div class="panel panel-custom">
                    <header class="panel-heading ">
                        <div class="panel-title"><strong><?= lang('all_items') ?></strong></div>
                    </header>
                <?php } ?>

                <!-- Product Type Filter Buttons with Counts -->
                <div class="row" style="margin: 10px 0 15px 0;">
                    <div class="col-sm-12" style="padding: 0;">
                        <div class="btn-group product-type-filter-group" role="group">
                            <button type="button" class="btn btn-default filter-product-type active" data-type="" style="padding: 7px 16px; font-weight: 600; font-size: 13px;">
                                <i class="fa fa-cubes text-muted"></i> All Products 
                                <span class="badge" style="background-color: #5d9cec; margin-left: 6px; font-size: 11px; padding: 3px 8px;"><?= number_format(!empty($total_items_count) ? $total_items_count : 0) ?></span>
                            </button>
                            <button type="button" class="btn btn-default filter-product-type" data-type="Main_Product" style="padding: 7px 16px; font-weight: 600; font-size: 13px;">
                                <i class="fa fa-cube text-success"></i> Main Product 
                                <span class="badge" style="background-color: #27c24c; margin-left: 6px; font-size: 11px; padding: 3px 8px;"><?= number_format(!empty($main_product_count) ? $main_product_count : 0) ?></span>
                            </button>
                            <button type="button" class="btn btn-default filter-product-type" data-type="Sub_Product" style="padding: 7px 16px; font-weight: 600; font-size: 13px;">
                                <i class="fa fa-tags text-info"></i> Sub Product 
                                <span class="badge" style="background-color: #23b7e5; margin-left: 6px; font-size: 11px; padding: 3px 8px;"><?= number_format(!empty($sub_product_count) ? $sub_product_count : 0) ?></span>
                            </button>
                            <?php if (!empty($child_product_count)) { ?>
                            <button type="button" class="btn btn-default filter-product-type" data-type="Child_Product" style="padding: 7px 16px; font-weight: 600; font-size: 13px;">
                                <i class="fa fa-tag text-warning"></i> Child Product 
                                <span class="badge" style="background-color: #ff902b; margin-left: 6px; font-size: 11px; padding: 3px 8px;"><?= number_format($child_product_count) ?></span>
                            </button>
                            <?php } ?>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table table-striped DataTables bulk_table" id="DataTables" cellspacing="0" width="100%">
                        <thead>
                            <tr>
                                <?php if (!empty($deleted)) { ?>
                                    <th data-orderable="false">
                                        <div class="checkbox c-checkbox">
                                            <label class="needsclick">
                                                <input id="select_all" type="checkbox">
                                                <span class="fa fa-check"></span></label>
                                        </div>
                                    </th>
                                <?php } ?>
                                <th><?= lang('item') ?></th>
                                <?php
                                $invoice_view = config_item('invoice_view');
                                if (!empty($invoice_view) && $invoice_view == '2') {
                                ?>
                                    <th><?= lang('hsn_code') ?></th>
                                <?php } ?>
                                <?php if (admin()) { ?>
                                    <th class="col-sm-1"><?= lang('cost_price') ?></th>
                                <?php } ?>
                                <th class="col-sm-1"><?= lang('unit_price') ?></th>
                                <th class="col-sm-1" data-orderable="false" style="min-width: 145px; text-align: center;">JO PRICE</th>
                                <th class="col-sm-1" data-orderable="false" style="min-width: 120px; text-align: center;">JO DESCRIPTION</th>
                                <th class="col-sm-1"><?= lang('unit') . ' ' . lang('type') ?></th>
                                <th class="col-sm-2"><?= lang('tax') ?></th>
                                <th class="col-sm-2">Product Type</th>
                                <th class="col-sm-1"><?= lang('group') ?></th>

                                <?php $show_custom_fields = custom_form_table(18, null);
                                if (!empty($show_custom_fields)) {
                                    foreach ($show_custom_fields as $c_label => $v_fields) {
                                        if (!empty($c_label)) {
                                ?>
                                            <th><?= $c_label ?> </th>
                                <?php }
                                    }
                                }
                                ?>
                                <?php if (!empty($edited) || !empty($deleted)) { ?>
                                    <th class="col-sm-1"><?= lang('action') ?></th>
                                <?php } ?>
                            </tr>
                        </thead>
                        <tbody>
                            <script type="text/javascript">
                                $(document).ready(function() {
                                    list = base_url + "admin/items/itemsList";
                                    bulk_url = base_url + "admin/items/bulk_delete";
                                    $('.filtered > .dropdown-toggle').on('click', function() {
                                        if ($('.group').css('display') == 'block') {
                                            $('.group').css('display', 'none');
                                        } else {
                                            $('.group').css('display', 'block')
                                        }
                                    });
                                    $('.filter_by').on('click', function() {
                                        $('.filter_by').removeClass('active');
                                        $('.group').css('display', 'block');
                                        $(this).addClass('active');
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

                                        // Sync product type button bar
                                        $('.filter-product-type').removeClass('active');
                                        if ($(this).attr('search-type') === 'by_product_type') {
                                            $('.filter-product-type[data-type="' + filter_by + '"]').addClass('active');
                                        } else if (!filter_by && !search_type) {
                                            $('.filter-product-type[data-type=""]').addClass('active');
                                        }

                                        table_url(base_url + "admin/items/itemsList/" + filter_by +
                                            search_type);
                                    });

                                    // Filter by product type buttons
                                    $('.filter-product-type').on('click', function(e) {
                                        e.preventDefault();
                                        $('.filter-product-type').removeClass('active');
                                        $(this).addClass('active');

                                        var pType = $(this).data('type');
                                        if (pType) {
                                            table_url(base_url + "admin/items/itemsList/" + pType + "/by_product_type");
                                        } else {
                                            table_url(base_url + "admin/items/itemsList");
                                        }
                                    });

                                    // Quick Inline Save for JO Price
                                    $(document).on('click', '.btn-save-jo-price', function(e) {
                                        e.preventDefault();
                                        var btn = $(this);
                                        var id = btn.data('id');
                                        var input = $('#jo_price_' + id);
                                        var joPrice = input.val();

                                        var originalHtml = btn.html();
                                        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

                                        $.ajax({
                                            url: base_url + 'admin/items/update_jo_price',
                                            type: 'POST',
                                            data: {
                                                saved_items_id: id,
                                                jo_price: joPrice
                                            },
                                            dataType: 'json',
                                            success: function(res) {
                                                btn.prop('disabled', false).html('<i class="fa fa-check"></i>');
                                                if (res && res.status === 'success') {
                                                    input.css({'background-color': '#d4edda', 'border-color': '#28a745', 'transition': 'all 0.3s'});
                                                    setTimeout(function() {
                                                        input.css({'background-color': '', 'border-color': ''});
                                                    }, 1200);
                                                    if (typeof toastr !== 'undefined') {
                                                        toastr.success(res.message);
                                                    }
                                                } else {
                                                    if (typeof toastr !== 'undefined') {
                                                        toastr.error((res && res.message) ? res.message : 'Error updating JO Price');
                                                    } else {
                                                        alert((res && res.message) ? res.message : 'Error updating JO Price');
                                                    }
                                                }
                                            },
                                            error: function() {
                                                btn.prop('disabled', false).html(originalHtml);
                                                if (typeof toastr !== 'undefined') {
                                                    toastr.error('Failed to update JO Price');
                                                } else {
                                                    alert('Failed to update JO Price');
                                                }
                                            }
                                        });
                                    });

                                    // Save JO Price on Enter key press
                                    $(document).on('keypress', '.jo-price-input', function(e) {
                                        if (e.which === 13) {
                                            e.preventDefault();
                                            var id = $(this).data('id');
                                            $('#btn_save_jo_' + id).trigger('click');
                                        }
                                    });

                                    // Open JO Description Modal (Add or View/Edit)
                                    $(document).on('click', '.btn-open-jo-desc', function(e) {
                                        e.preventDefault();
                                        var itemId = $(this).data('id');
                                        var itemName = $(this).data('name') || ('Item #' + itemId);

                                        $('#jo_modal_item_id').val(itemId);
                                        $('#jo_modal_item_title').text(itemName);
                                        $('#jo_modal_textarea').val('').prop('disabled', true);
                                        $('#jo_modal_loading').show();
                                        $('#jo_modal_alert').hide().removeClass('alert-success alert-danger');
                                        $('#btn_save_jo_desc_modal').prop('disabled', true);

                                        $('#joDescriptionModal').modal('show');

                                        // Fetch existing description via AJAX
                                        $.ajax({
                                            url: base_url + 'admin/items/get_jo_description_ajax/' + itemId,
                                            type: 'GET',
                                            dataType: 'json',
                                            success: function(res) {
                                                $('#jo_modal_loading').hide();
                                                $('#jo_modal_textarea').prop('disabled', false);
                                                $('#btn_save_jo_desc_modal').prop('disabled', false);
                                                if (res && res.status === 'success') {
                                                    $('#jo_modal_textarea').val(res.jo_description || '');
                                                    if (res.item_name) {
                                                        $('#jo_modal_item_title').text(res.item_name);
                                                    }
                                                }
                                                $('#jo_modal_textarea').focus();
                                            },
                                            error: function() {
                                                $('#jo_modal_loading').hide();
                                                $('#jo_modal_textarea').prop('disabled', false);
                                                $('#btn_save_jo_desc_modal').prop('disabled', false);
                                            }
                                        });
                                    });

                                    // Save JO Description in Modal
                                    $(document).on('click', '#btn_save_jo_desc_modal', function(e) {
                                        e.preventDefault();
                                        var btn = $(this);
                                        var itemId = $('#jo_modal_item_id').val();
                                        var desc = $('#jo_modal_textarea').val();

                                        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i> Saving...');
                                        $('#jo_modal_alert').hide();

                                        $.ajax({
                                            url: base_url + 'admin/items/save_jo_description_ajax',
                                            type: 'POST',
                                            data: {
                                                saved_items_id: itemId,
                                                jo_description: desc
                                            },
                                            dataType: 'json',
                                            success: function(res) {
                                                btn.prop('disabled', false).html('<i class="fa fa-save"></i> Save Description');
                                                if (res && res.status === 'success') {
                                                    $('#jo_modal_alert')
                                                         .removeClass('alert-danger')
                                                         .addClass('alert-success')
                                                         .text('JO Description saved successfully!')
                                                         .fadeIn();

                                                    if (typeof toastr !== 'undefined') {
                                                        toastr.success(res.message);
                                                    }

                                                    // Update the button in the datatable row
                                                    var wrap = $('#jo_desc_btn_wrap_' + itemId);
                                                    var itemName = $('#jo_modal_item_title').text();
                                                    var escName = $('<div>').text(itemName).html();
                                                    
                                                    if (res.has_desc) {
                                                        wrap.html('<button type="button" class="btn btn-xs btn-info btn-open-jo-desc" data-id="' + itemId + '" data-name="' + escName + '" style="background-color: #0284c7; border-color: #0284c7; color: #fff; font-weight: 600; padding: 3px 12px; border-radius: 4px; box-shadow: 0 1px 2px rgba(0,0,0,0.08);" title="View / Edit JO Description"><i class="fa fa-eye"></i> View</button>');
                                                    } else {
                                                        wrap.html('<button type="button" class="btn btn-xs btn-default btn-open-jo-desc" data-id="' + itemId + '" data-name="' + escName + '" style="border: 1px dashed #3b82f6; color: #2563eb; font-weight: 600; padding: 3px 12px; border-radius: 4px; background: #eff6ff;" title="Add JO Description"><i class="fa fa-plus"></i> Add</button>');
                                                    }

                                                    setTimeout(function() {
                                                        $('#joDescriptionModal').modal('hide');
                                                    }, 700);
                                                } else {
                                                    $('#jo_modal_alert')
                                                         .removeClass('alert-success')
                                                         .addClass('alert-danger')
                                                         .text((res && res.message) ? res.message : 'Failed to save JO description.')
                                                         .fadeIn();
                                                }
                                            },
                                            error: function() {
                                                btn.prop('disabled', false).html('<i class="fa fa-save"></i> Save Description');
                                                $('#jo_modal_alert')
                                                     .removeClass('alert-success')
                                                     .addClass('alert-danger')
                                                     .text('Server error occurred while saving.')
                                                     .fadeIn();
                                            }
                                        });
                                    });
                                });
                            </script>
                        </tbody>
                    </table>
                </div>
                </div>

            </div>

<!-- JO Description Popup Modal -->
<div class="modal fade" id="joDescriptionModal" tabindex="-1" role="dialog" aria-labelledby="joDescModalLabel" aria-hidden="true">
    <div class="modal-dialog" style="max-width: 650px;">
        <div class="modal-content" style="border-radius: 8px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.15);">
            <div class="modal-header" style="background-color: #2c3e50; color: #ffffff; padding: 15px 20px;">
                <button type="button" class="close" data-dismiss="modal" aria-hidden="true" style="color: #ffffff; opacity: 0.8; font-size: 24px; line-height: 1;">&times;</button>
                <h4 class="modal-title" id="joDescModalLabel" style="font-weight: 600; font-size: 16px;">
                    <i class="fa fa-file-text-o" style="color: #38bdf8; margin-right: 8px;"></i>
                    JO Description - <span id="jo_modal_item_title" style="color: #e0f2fe; font-weight: 700;">Loading...</span>
                </h4>
            </div>
            <div class="modal-body" style="padding: 20px;">
                <input type="hidden" id="jo_modal_item_id" value="">

                <div id="jo_modal_alert" class="alert" style="display: none; padding: 10px 14px; margin-bottom: 15px; border-radius: 6px;"></div>

                <div id="jo_modal_loading" style="display: none; text-align: center; padding: 30px 0;">
                    <i class="fa fa-spinner fa-spin fa-2x text-primary"></i>
                    <p style="margin-top: 10px; color: #64748b; font-weight: 500;">Loading description...</p>
                </div>

                <div id="jo_modal_form_group" class="form-group" style="margin-bottom: 0;">
                    <label for="jo_modal_textarea" style="font-weight: 600; color: #334155; margin-bottom: 8px; display: block;">
                        Job Order Description <small class="text-muted" style="font-weight: normal;">(This description will appear on Job Orders for this item)</small>
                    </label>
                    <textarea id="jo_modal_textarea" class="form-control" rows="8" placeholder="Enter Job Order specific description (e.g. carcass material, measurements, stone details, finish etc.)..." style="border-radius: 6px; resize: vertical; line-height: 1.5; font-size: 13px;"></textarea>
                </div>
            </div>
            <div class="modal-footer" style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 12px 20px;">
                <button type="button" class="btn btn-default" data-dismiss="modal" style="font-weight: 500;">Close</button>
                <button type="button" class="btn btn-success" id="btn_save_jo_desc_modal" style="font-weight: 600; background-color: #10b981; border-color: #059669; padding: 6px 18px;">
                    <i class="fa fa-save"></i> Save Description
                </button>
            </div>
        </div>
    </div>
</div>