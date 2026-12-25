<?= message_box('success'); ?>
<?= message_box('error'); ?>

<div class="nav-tabs-custom">
    <!-- Navigation Tabs -->
    <ul class="nav nav-tabs">
        <li class=""><a href="<?= base_url('admin/items/items_list') ?>"><?= lang('all_items') ?></a></li>
        <li class=""><a href="<?= base_url('admin/items/new_items') ?>"><?= lang('new_items') ?></a></li>
        <li class=""><a href="<?= base_url('admin/items/newitems_group') ?>"><?= lang('group') . ' ' . lang('list') ?></a></li>
        <li class=""><a href="<?= base_url('admin/items/items_manufacturerlist') ?>"><?= lang('manufacturer') . ' ' . lang('list') ?></a></li>
        <li class=""><a href="<?= base_url('admin/items/items_category_location') ?>"><?= lang('Category Location') . ' ' . lang('list') ?></a></li>
        <li class=""><a class="import" href="<?= base_url() ?>admin/items/import"><?= lang('import') . ' ' . lang('items') ?></a></li>
        <li class=""><a href="<?= base_url('admin/items/pricing_sessions') ?>"><i class="fa fa-calendar"></i> Pricing Sessions</a></li>
        <li class="active"><a href="<?= base_url('admin/items/session_item_pricing/' . $selected_session) ?>"><i class="fa fa-tags"></i> Session Pricing</a></li>
    </ul>

    <div class="tab-content bg-white" style="padding: 20px;">
        <!-- Filter Bar -->
        <div class="panel panel-default" style="border-radius: 4px; box-shadow: 0 1px 3px rgba(0,0,0,0.06); margin-bottom: 20px;">
            <div class="panel-body" style="padding: 15px 20px;">
                <div class="row" style="display: flex; align-items: center; flex-wrap: wrap;">
                    <!-- Session Selector -->
                    <div class="col-md-4 col-sm-6" style="margin-bottom: 10px;">
                        <label style="font-weight: 600; font-size: 13px; color: #1e293b; margin-bottom: 5px;">
                            <i class="fa fa-calendar text-primary"></i> Select Pricing Session:
                        </label>
                        <select id="select_session" class="form-control" style="font-weight: 600; font-size: 14px; border-color: #3b82f6; height: 38px;">
                            <?php foreach ($sessions as $s): ?>
                                <option value="<?= html_escape($s->session_code) ?>" <?= $selected_session == $s->session_code ? 'selected' : '' ?>>
                                    <?= html_escape($s->session_name) ?> (<?= html_escape($s->session_code) ?>) <?= $s->is_current == 1 ? '— [Active Session]' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <!-- Category Filter -->
                    <div class="col-md-4 col-sm-6" style="margin-bottom: 10px;">
                        <label style="font-weight: 600; font-size: 13px; color: #1e293b; margin-bottom: 5px;">
                            <i class="fa fa-filter text-info"></i> Filter by Main Category:
                        </label>
                        <select id="filter_category" class="form-control" style="height: 38px;">
                            <option value="">-- All Categories --</option>
                            <?php if (!empty($all_categories)): ?>
                                <?php foreach ($all_categories as $cat): ?>
                                    <option value="<?= $cat->category_id ?>"><?= html_escape($cat->category_name) ?></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <!-- Info Alert -->
                    <div class="col-md-4 col-sm-12" style="margin-bottom: 10px;">
                        <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 6px; padding: 8px 12px; font-size: 12px; color: #166534;">
                            <i class="fa fa-info-circle text-success" style="font-size: 14px;"></i> 
                            Editing rates here updates <strong>Session <?= html_escape($selected_session) ?></strong> pricing only. Enter key or <i class="fa fa-save"></i> saves instantly via AJAX.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- DataTable Box -->
        <div class="table-responsive">
            <table class="table table-striped table-bordered table-hover" id="sessionItemPricingTable" style="width: 100%;">
                <thead>
                    <tr style="background: #f8fafc; color: #334155;">
                        <th style="width: 60px;">ID</th>
                        <th>Item Name / Code</th>
                        <th style="width: 160px;">Category</th>
                        <th style="width: 130px;">Master Price</th>
                        <th style="width: 175px;">Session Price (<?= html_escape($selected_session) ?>)</th>
                        <th style="width: 130px; text-align: center;">vs Master</th>
                        <th style="width: 80px; text-align: center;">Action</th>
                    </tr>
                </thead>
                <tbody>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script type="text/javascript">
$(document).ready(function() {
    var selectedSession = "<?= html_escape($selected_session) ?>";
    var tableUrl = "<?= base_url('admin/items/sessionItemPricingList/') ?>" + selectedSession;

    var pricingTable = $('#sessionItemPricingTable').DataTable({
        "processing": true,
        "serverSide": true,
        "pageLength": 25,
        "lengthMenu": [[10, 25, 50, 100], [10, 25, 50, 100]],
        "ajax": {
            "url": tableUrl,
            "type": "POST",
            "data": function(d) {
                d.category_id = $('#filter_category').val();
            }
        },
        "order": [[0, "desc"]],
        "columns": [
            { "orderable": true },
            { "orderable": true },
            { "orderable": true },
            { "orderable": true },
            { "orderable": true },
            { "orderable": false, "className": "text-center" },
            { "orderable": false, "className": "text-center" }
        ],
        "language": {
            "search": "_INPUT_",
            "searchPlaceholder": "Search by item name, code or category...",
            "processing": "<div class='text-center'><i class='fa fa-spinner fa-spin fa-2x fa-fw'></i> Loading items...</div>"
        }
    });

    // Session Switcher
    $('#select_session').on('change', function() {
        var sess = $(this).val();
        window.location.href = "<?= base_url('admin/items/session_item_pricing/') ?>" + sess;
    });

    // Category Filter
    $('#filter_category').on('change', function() {
        pricingTable.ajax.reload();
    });

    // Quick AJAX Save Session Price
    $(document).on('click', '.btn-save-session-price', function(e) {
        e.preventDefault();
        var btn = $(this);
        var itemId = btn.data('id');
        var sessionCode = btn.data('session');
        var input = $('#sess_price_' + itemId);
        if (!input.length) {
            input = $('input#sess_price_' + itemId);
        }
        var newPrice = input.val();

        if (newPrice === '' || isNaN(newPrice) || parseFloat(newPrice) < 0) {
            if (typeof toastr !== 'undefined') {
                toastr.warning('Please enter a valid price.');
            } else {
                alert('Please enter a valid price.');
            }
            input.focus();
            return;
        }

        var origHtml = btn.html();
        btn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin"></i>');

        $.ajax({
            url: "<?= base_url('admin/items/update_session_item_price') ?>",
            type: "POST",
            dataType: "json",
            data: {
                item_id: itemId,
                session_code: sessionCode,
                unit_cost: newPrice
            },
            success: function(res) {
                btn.prop('disabled', false).html('<i class="fa fa-check"></i>');
                if (res && res.status === 'success') {
                    input.css({
                        'background-color': '#dcfce7',
                        'border-color': '#22c55e',
                        'transition': 'all 0.3s'
                    });
                    setTimeout(function() {
                        input.css({'background-color': '', 'border-color': ''});
                        btn.html('<i class="fa fa-save"></i>');
                    }, 1200);

                    if (typeof toastr !== 'undefined') {
                        toastr.success(res.message);
                    }
                } else {
                    btn.html(origHtml);
                    var msg = (res && res.message) ? res.message : 'Error updating price';
                    if (typeof toastr !== 'undefined') {
                        toastr.error(msg);
                    } else {
                        alert(msg);
                    }
                }
            },
            error: function() {
                btn.prop('disabled', false).html(origHtml);
                if (typeof toastr !== 'undefined') {
                    toastr.error('Server error updating price.');
                } else {
                    alert('Server error updating price.');
                }
            }
        });
    });

    // Enter key triggers save
    $(document).on('keypress', '.session-price-input', function(e) {
        if (e.which === 13) {
            e.preventDefault();
            var itemId = $(this).data('id');
            $('#btn_save_sess_' + itemId).trigger('click');
        }
    });
});
</script>
