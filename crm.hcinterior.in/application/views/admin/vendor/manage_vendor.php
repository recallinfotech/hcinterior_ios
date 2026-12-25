<?= message_box('success'); ?>
<?= message_box('error'); ?>
<?php
$menu_id = get_any_field('tbl_menu', array('link' => 'admin/vendor'), 'menu_id');
$menu_id = !empty($menu_id) ? $menu_id : '225';
$user_type = $this->session->userdata('user_type');
$created = ($user_type == 1 || check_permission('vendor_create') || can_action($menu_id, 'created'));
$edited = ($user_type == 1 || check_permission('vendor_create') || can_action($menu_id, 'edited'));
$deleted = ($user_type == 1 || check_permission('vendor_delete') || can_action($menu_id, 'deleted'));
?>

<style>
/* KPI Cards Grid */
.vendor-kpi-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 12px;
    margin-bottom: 20px;
}
@media (max-width: 1200px) {
    .vendor-kpi-grid {
        grid-template-columns: repeat(3, 1fr);
    }
}
@media (max-width: 768px) {
    .vendor-kpi-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
.vendor-kpi-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 14px 16px;
    box-shadow: 0 1px 3px rgba(0,0,0,0.03);
    display: flex;
    align-items: center;
    justify-content: space-between;
    transition: transform 0.15s ease, box-shadow 0.15s ease;
}
.vendor-kpi-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0,0,0,0.06);
}
.vendor-kpi-info h4 {
    margin: 0 0 3px 0;
    font-size: 19px;
    font-weight: 700;
    color: #0f172a;
}
.vendor-kpi-info span {
    font-size: 11px;
    color: #64748b;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.vendor-kpi-icon {
    width: 40px;
    height: 40px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
}
.v-kpi-blue { border-left: 4px solid #2563eb; }
.v-kpi-blue .vendor-kpi-icon { background: #eff6ff; color: #2563eb; }
.v-kpi-purple { border-left: 4px solid #7c3aed; }
.v-kpi-purple .vendor-kpi-icon { background: #f5f3ff; color: #7c3aed; }
.v-kpi-yellow { border-left: 4px solid #f59e0b; }
.v-kpi-yellow .vendor-kpi-icon { background: #fffbeb; color: #d97706; }
.v-kpi-green { border-left: 4px solid #10b981; }
.v-kpi-green .vendor-kpi-icon { background: #ecfdf5; color: #059669; }
.v-kpi-teal { border-left: 4px solid #0d9488; }
.v-kpi-teal .vendor-kpi-icon { background: #f0fdfa; color: #0d9488; }

/* Filter Panel Box */
.vendor-filter-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    padding: 12px 16px;
    margin-bottom: 18px;
}

/* Table styling */
.vendor-table thead th {
    background-color: #f1f5f9 !important;
    color: #334155 !important;
    font-size: 11px !important;
    font-weight: 700 !important;
    border-bottom: 2px solid #cbd5e1 !important;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: 10px 10px !important;
}
.vendor-table tbody tr:hover {
    background-color: #f8fafc !important;
}
.vendor-table tbody td {
    vertical-align: middle !important;
    font-size: 13px !important;
    color: #1e293b;
    padding: 10px 10px !important;
    border-top: 1px solid #e2e8f0 !important;
}

.badge-jo-count {
    display: inline-block;
    padding: 4px 10px;
    font-size: 11px;
    font-weight: 700;
    border-radius: 12px;
    background-color: #e0f2fe;
    color: #0369a1;
    border: 1px solid #bae6fd;
    text-decoration: none !important;
    transition: all 0.15s ease;
}
.badge-jo-count:hover {
    background-color: #0284c7;
    color: #ffffff;
    border-color: #0284c7;
}
.badge-category {
    display: inline-block;
    padding: 3px 9px;
    font-size: 11px;
    font-weight: 700;
    border-radius: 4px;
    background-color: #f5f3ff;
    color: #6d28d9;
    border: 1px solid #ddd6fe;
}
</style>

<!-- ================= 1. KPI SUMMARY DASHBOARD ================= -->
<div class="vendor-kpi-grid">
    <div class="vendor-kpi-card v-kpi-blue">
        <div class="vendor-kpi-info">
            <h4><?= $kpi->total_vendors ?? 0 ?></h4>
            <span>Total Vendors</span>
        </div>
        <div class="vendor-kpi-icon"><i class="fa fa-truck"></i></div>
    </div>

    <div class="vendor-kpi-card v-kpi-purple">
        <div class="vendor-kpi-info">
            <h4><?= $kpi->vendors_with_orders ?? 0 ?></h4>
            <span>Active Contractors</span>
        </div>
        <div class="vendor-kpi-icon"><i class="fa fa-users"></i></div>
    </div>

    <div class="vendor-kpi-card v-kpi-yellow">
        <div class="vendor-kpi-info">
            <h4><?= $kpi->total_job_orders ?? 0 ?></h4>
            <span>Job Orders Assigned</span>
        </div>
        <div class="vendor-kpi-icon"><i class="fa fa-cogs"></i></div>
    </div>

    <div class="vendor-kpi-card v-kpi-green">
        <div class="vendor-kpi-info">
            <h4>₹ <?= number_format($kpi->total_value ?? 0, 2) ?></h4>
            <span>Total Work Value</span>
        </div>
        <div class="vendor-kpi-icon"><i class="fa fa-inr"></i></div>
    </div>

    <div class="vendor-kpi-card v-kpi-teal">
        <div class="vendor-kpi-info">
            <h4><?= $kpi->total_categories ?? 0 ?></h4>
            <span>Trade Categories</span>
        </div>
        <div class="vendor-kpi-icon"><i class="fa fa-tags"></i></div>
    </div>
</div>

<!-- ================= 2. MAIN NAVIGATION TABS ================= -->
<div class="nav-tabs-custom">
    <ul class="nav nav-tabs">
        <li class="<?= empty($active) || $active == 1 ? 'active' : '' ?>">
            <a href="<?= base_url('admin/vendor') ?>">
                <i class="fa fa-truck"></i> Vendor Dashboard & Directory
            </a>
        </li>
        <?php if (!empty($created)) { ?>
            <li class="<?= !empty($active) && $active == 2 ? 'active' : '' ?>">
                <a href="<?= base_url('admin/vendor/create_vendor') ?>">
                    <i class="fa fa-plus"></i> <?= lang('new_vendor') ?>
                </a>
            </li>
        <?php } ?>
        <li class="<?= !empty($active) && $active == 'categories' ? 'active' : '' ?>">
            <a href="<?= base_url('admin/vendor/categories') ?>">
                <i class="fa fa-tags"></i> Vendor Categories
            </a>
        </li>
        <li class="pull-right">
            <a href="<?= base_url('admin/client/job_order_list') ?>" class="text-info" style="font-weight: 600;">
                <i class="fa fa-list"></i> All Job Orders Dashboard
            </a>
        </li>
    </ul>

    <div class="tab-content bg-white" style="padding: 15px 20px;">
        <!-- ================= 3. FILTER TOOLBAR ================= -->
        <div class="vendor-filter-box">
            <div class="row">
                <!-- Category Filter -->
                <div class="col-md-4 col-sm-6 mb-sm">
                    <label style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">
                        <i class="fa fa-tag text-muted"></i> Filter by Trade Category
                    </label>
                    <select id="filter_category" class="form-control select_box" style="width: 100%;">
                        <option value="">-- All Trade Categories --</option>
                        <?php 
                        if (!empty($categories)) {
                            foreach ($categories as $cat) {
                                echo '<option value="' . htmlspecialchars($cat->category_name) . '">' . htmlspecialchars($cat->category_name) . '</option>';
                            }
                        }
                        ?>
                    </select>
                </div>

                <!-- Job Order Status Filter -->
                <div class="col-md-3 col-sm-6 mb-sm">
                    <label style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">
                        <i class="fa fa-cogs text-muted"></i> Work Order Engagement
                    </label>
                    <select id="filter_has_orders" class="form-control">
                        <option value="">All Vendors</option>
                        <option value="with_orders">With Job Orders</option>
                        <option value="without_orders">Without Job Orders (0 Orders)</option>
                    </select>
                </div>

                <!-- Search Input -->
                <div class="col-md-3 col-sm-8 mb-sm">
                    <label style="font-size: 11px; font-weight: 700; color: #475569; text-transform: uppercase;">
                        <i class="fa fa-search text-muted"></i> Search
                    </label>
                    <input type="text" id="filter_search" class="form-control" placeholder="Search Vendor Name, City, Phone...">
                </div>

                <!-- Reset Button -->
                <div class="col-md-2 col-sm-4 mb-sm" style="padding-top: 23px;">
                    <button type="button" id="btn_reset_filters" class="btn btn-default btn-block">
                        <i class="fa fa-refresh"></i> Reset Filters
                    </button>
                </div>
            </div>
        </div>

        <!-- ================= 4. VENDOR DIRECTORY TABLE ================= -->
        <div class="table-responsive">
            <table class="table table-striped table-hover vendor-table" id="vendor_dashboard_table" width="100%">
                <thead>
                    <tr>
                        <th style="width: 40px;" class="text-center">#</th>
                        <th><?= lang('vendor_name') ?></th>
                        <th>Trade Category</th>
                        <th>Contact Details</th>
                        <th>City / Region</th>
                        <th class="text-center">Associated Job Orders</th>
                        <th class="text-right">Total Work Value</th>
                        <th><?= lang('created_date') ?></th>
                        <th class="text-center" style="width: 100px;"><?= lang('action') ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($vendors)) {
                        foreach ($vendors as $index => $v) { 
                            $order_count = intval($v->total_job_orders);
                            $order_value = floatval($v->total_job_amount);
                        ?>
                            <tr data-has-orders="<?= ($order_count > 0) ? 'yes' : 'no' ?>" data-category="<?= htmlspecialchars($v->category_name ?? '') ?>">
                                <td class="text-center" style="color: #64748b; font-weight: 600;"><?= $index + 1 ?></td>
                                
                                <!-- Vendor Name -->
                                <td>
                                    <?php if (!empty($v->vendor_code)) { ?>
                                        <span class="badge" style="background:#0f172a; color:#38bdf8; font-size:10px; font-weight:700; padding:2px 6px; margin-bottom:3px; display:inline-block;">
                                            <i class="fa fa-barcode"></i> <?= htmlspecialchars($v->vendor_code) ?>
                                        </span><br>
                                    <?php } ?>
                                    <a href="<?= base_url('admin/vendor/vendor_details/' . $v->Id) ?>" 
                                       class="text-bold text-info" 
                                       data-toggle="modal" 
                                       data-target="#myModal_lg" 
                                       style="font-size: 14px; text-decoration: none;"
                                       title="View Vendor Details">
                                        <i class="fa fa-user-circle-o text-muted"></i> <?= htmlspecialchars($v->vendor_name) ?>
                                    </a>
                                    <?php if (!empty($v->gst)) { ?>
                                        <br><small class="text-muted"><i class="fa fa-id-card-o"></i> GST: <?= htmlspecialchars($v->gst) ?></small>
                                    <?php } ?>
                                </td>

                                <!-- Category / Trade -->
                                <td>
                                    <?php if (!empty($v->category_name)) { ?>
                                        <span class="badge-category">
                                            <i class="fa fa-tag"></i> <?= htmlspecialchars($v->category_name) ?>
                                        </span>
                                    <?php } else { ?>
                                        <span class="text-muted" style="font-size: 11px;">Unassigned</span>
                                    <?php } ?>
                                </td>

                                <!-- Contact Info -->
                                <td>
                                    <?php if (!empty($v->phone)) { ?>
                                        <a href="tel:<?= htmlspecialchars($v->phone) ?>" style="color: #0f172a; text-decoration: none; font-weight: 600;">
                                            <i class="fa fa-phone text-success"></i> <?= htmlspecialchars($v->phone) ?>
                                        </a>
                                    <?php } ?>
                                    <?php if (!empty($v->email)) { ?>
                                        <br><small><a href="mailto:<?= htmlspecialchars($v->email) ?>" class="text-muted"><i class="fa fa-envelope-o"></i> <?= htmlspecialchars($v->email) ?></a></small>
                                    <?php } ?>
                                    <?php if (empty($v->phone) && empty($v->email)) { echo '-'; } ?>
                                </td>

                                <!-- City -->
                                <td>
                                    <?php if (!empty($v->city)) { ?>
                                        <span style="font-weight: 600; color: #334155;">
                                            <i class="fa fa-map-marker text-danger"></i> <?= htmlspecialchars($v->city) ?>
                                        </span>
                                    <?php } else { echo '-'; } ?>
                                </td>

                                <!-- Job Orders Count -->
                                <td class="text-center">
                                    <?php if ($order_count > 0) { ?>
                                        <a href="<?= base_url('admin/client/job_order_list?vendor_id=' . $v->Id) ?>" 
                                           target="_blank" 
                                           class="badge-jo-count" 
                                           title="Click to view all <?= $order_count ?> Job Orders for this vendor">
                                            <i class="fa fa-cogs"></i> <?= $order_count ?> Orders
                                        </a>
                                        <?php if (!empty($v->pending_job_orders) && $v->pending_job_orders > 0) { ?>
                                            <br><small class="text-warning text-bold"><?= $v->pending_job_orders ?> Pending</small>
                                        <?php } ?>
                                    <?php } else { ?>
                                        <span class="badge" style="background: #f1f5f9; color: #64748b; font-size: 11px; padding: 4px 8px;">0 Orders</span>
                                    <?php } ?>
                                </td>

                                <!-- Total Order Value -->
                                <td class="text-right" style="font-weight: 700; color: #0f172a; font-size: 13px;">
                                    <?php if ($order_value > 0) { ?>
                                        ₹ <?= number_format($order_value, 2) ?>
                                    <?php } else { ?>
                                        <span class="text-muted">₹ 0.00</span>
                                    <?php } ?>
                                </td>

                                <!-- Created Date -->
                                <td style="color: #64748b;">
                                    <?= !empty($v->createdate) ? display_date($v->createdate) : '-' ?>
                                </td>

                                <!-- Action Buttons -->
                                <td class="text-center" style="white-space: nowrap;">
                                    <!-- View Modal -->
                                    <a href="<?= base_url('admin/vendor/vendor_details/' . $v->Id) ?>" 
                                       class="btn btn-info btn-xs mr-xs" 
                                       title="<?= lang('view') ?>" 
                                       data-toggle="modal" 
                                       data-target="#myModal_lg">
                                        <i class="fa fa-eye"></i>
                                    </a>

                                    <?php if (!empty($edited)) { ?>
                                        <!-- Edit Button -->
                                        <a href="<?= base_url('admin/vendor/create_vendor/' . $v->Id) ?>" 
                                           class="btn btn-primary btn-xs mr-xs" 
                                           title="<?= lang('edit') ?>">
                                            <i class="fa fa-pencil"></i>
                                        </a>
                                    <?php } ?>

                                    <?php if (!empty($deleted)) { ?>
                                        <!-- Delete Button -->
                                        <a href="<?= base_url('admin/vendor/delete_vendor/' . $v->Id) ?>" 
                                           class="btn btn-danger btn-xs" 
                                           onclick="return confirm('Are you sure you want to delete vendor <?= htmlspecialchars($v->vendor_name) ?>?');" 
                                           title="<?= lang('delete') ?>">
                                            <i class="fa fa-trash-o"></i>
                                        </a>
                                    <?php } ?>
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
    var table = $('#vendor_dashboard_table').DataTable({
        "order": [[ 5, "desc" ], [ 0, "asc" ]], // Sort by Job Orders count first
        "pageLength": 25,
        "language": {
            "search": "_INPUT_",
            "searchPlaceholder": "Search vendors..."
        }
    });

    // Custom Category Filter
    $('#filter_category').on('change', function() {
        var cat = $(this).val();
        table.column(2).search(cat ? cat : '').draw();
    });

    // Custom Job Orders Engagement Filter
    $.fn.dataTable.ext.search.push(function(settings, data, dataIndex) {
        if (settings.nTable.id !== 'vendor_dashboard_table') {
            return true;
        }
        var filterVal = $('#filter_has_orders').val();
        if (!filterVal) {
            return true;
        }

        var row = $(table.row(dataIndex).node());
        var hasOrders = row.data('has-orders');

        if (filterVal === 'with_orders') {
            return hasOrders === 'yes';
        } else if (filterVal === 'without_orders') {
            return hasOrders === 'no';
        }
        return true;
    });

    $('#filter_has_orders').on('change', function() {
        table.draw();
    });

    // Live search input
    $('#filter_search').on('keyup input', function() {
        table.search(this.value).draw();
    });

    // Reset Filters
    $('#btn_reset_filters').on('click', function() {
        $('#filter_category').val('').trigger('change');
        $('#filter_has_orders').val('');
        $('#filter_search').val('');
        table.search('').columns().search('').draw();
    });
});
</script>
