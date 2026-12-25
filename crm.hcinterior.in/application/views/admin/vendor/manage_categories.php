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

<div class="nav-tabs-custom">
    <!-- Tabs within a box -->
    <ul class="nav nav-tabs">
        <li>
            <a href="<?= base_url('admin/vendor') ?>">
                <i class="fa fa-truck"></i> Vendor Dashboard & Directory
            </a>
        </li>
        <?php if (!empty($created)) { ?>
            <li>
                <a href="<?= base_url('admin/vendor/create_vendor') ?>">
                    <i class="fa fa-plus"></i> <?= lang('new_vendor') ?>
                </a>
            </li>
        <?php } ?>
        <li class="active">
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

    <div class="tab-content bg-white" style="padding: 20px 25px;">
        <div class="row">
            <!-- Left Side: Category List Table -->
            <div class="col-md-7 col-sm-12">
                <div class="panel panel-default" style="border: 1px solid #e2e8f0; border-radius: 6px;">
                    <div class="panel-heading" style="background:#f8fafc; font-weight:700; color:#1e293b; padding:12px 15px;">
                        <i class="fa fa-list"></i> All Vendor Trade Categories (<?= count($all_categories ?? []) ?>)
                    </div>
                    <div class="panel-body" style="padding: 10px;">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered" id="tbl_vendor_cat">
                                <thead>
                                    <tr style="background:#f1f5f9; font-size:12px;">
                                        <th style="width: 40px;">#</th>
                                        <th>Category / Trade Name</th>
                                        <th>Description</th>
                                        <th style="width: 80px;" class="text-center">Vendors</th>
                                        <th style="width: 70px;" class="text-center">Status</th>
                                        <th style="width: 80px;" class="text-center">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($all_categories)) {
                                        $sn = 1;
                                        foreach ($all_categories as $vcat) {
                                            $v_count = !empty($vendor_counts[$vcat->vendor_category_id]) ? $vendor_counts[$vcat->vendor_category_id] : 0;
                                            ?>
                                            <tr>
                                                <td><?= $sn++ ?></td>
                                                <td>
                                                    <strong><?= htmlspecialchars($vcat->category_name) ?></strong>
                                                </td>
                                                <td>
                                                    <small class="text-muted"><?= !empty($vcat->description) ? htmlspecialchars($vcat->description) : '-' ?></small>
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($v_count > 0) { ?>
                                                        <span class="badge" style="background:#e0f2fe; color:#0369a1; font-weight:700;">
                                                            <?= $v_count ?>
                                                        </span>
                                                    <?php } else { ?>
                                                        <span class="badge" style="background:#f1f5f9; color:#94a3b8;">0</span>
                                                    <?php } ?>
                                                </td>
                                                <td class="text-center">
                                                    <?php if ($vcat->status == 1) { ?>
                                                        <span class="label label-success">Active</span>
                                                    <?php } else { ?>
                                                        <span class="label label-danger">Inactive</span>
                                                    <?php } ?>
                                                </td>
                                                <td class="text-center">
                                                    <a href="<?= base_url('admin/vendor/categories/' . $vcat->vendor_category_id) ?>" class="btn btn-xs btn-primary" title="Edit">
                                                        <i class="fa fa-pencil"></i>
                                                    </a>
                                                    <?php if ($v_count == 0) { ?>
                                                        <a href="<?= base_url('admin/vendor/delete_category/' . $vcat->vendor_category_id) ?>" class="btn btn-xs btn-danger" onclick="return confirm('Are you sure you want to delete this category?');" title="Delete">
                                                            <i class="fa fa-trash-o"></i>
                                                        </a>
                                                    <?php } else { ?>
                                                        <button class="btn btn-xs btn-default" disabled title="Cannot delete: <?= $v_count ?> vendor(s) linked">
                                                            <i class="fa fa-lock text-muted"></i>
                                                        </button>
                                                    <?php } ?>
                                                </td>
                                            </tr>
                                        <?php }
                                    } else { ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted">No categories found.</td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Side: Add / Edit Form -->
            <div class="col-md-5 col-sm-12">
                <div class="panel panel-default" style="border: 1px solid #e2e8f0; border-radius: 6px;">
                    <div class="panel-heading" style="background:#f8fafc; font-weight:700; color:#1e293b; padding:12px 15px;">
                        <i class="fa fa-<?= !empty($category_info) ? 'pencil' : 'plus-circle' ?>"></i> <?= !empty($category_info) ? 'Edit Category' : 'Add New Category' ?>
                    </div>
                    <div class="panel-body" style="padding: 20px;">
                        <form role="form" data-parsley-validate="" novalidate=""
                            action="<?= base_url('admin/vendor/save_category/' . (!empty($category_info) ? $category_info->vendor_category_id : '')) ?>"
                            method="post">

                            <div class="form-group">
                                <label>Category Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="category_name" required=""
                                    value="<?= !empty($category_info->category_name) ? htmlspecialchars($category_info->category_name) : '' ?>"
                                    placeholder="e.g. Modular Furniture, Civil Work, Electrical">
                            </div>

                            <div class="form-group">
                                <label>Description</label>
                                <textarea name="description" class="form-control" rows="3" placeholder="Optional details or scope of this trade"><?= !empty($category_info->description) ? htmlspecialchars($category_info->description) : '' ?></textarea>
                            </div>

                            <div class="form-group">
                                <label>Status</label>
                                <select name="status" class="form-control">
                                    <option value="1" <?= (!isset($category_info) || $category_info->status == 1) ? 'selected' : '' ?>>Active</option>
                                    <option value="0" <?= (isset($category_info) && $category_info->status == 0) ? 'selected' : '' ?>>Inactive</option>
                                </select>
                            </div>

                            <div style="margin-top: 25px;">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fa fa-check"></i> <?= !empty($category_info) ? 'Update Category' : 'Save Category' ?>
                                </button>
                                <?php if (!empty($category_info)) { ?>
                                    <a href="<?= base_url('admin/vendor/categories') ?>" class="btn btn-default">
                                        <i class="fa fa-times"></i> Cancel Edit
                                    </a>
                                <?php } ?>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        if ($.fn.DataTable && $('#tbl_vendor_cat tbody tr').length > 1) {
            $('#tbl_vendor_cat').DataTable({
                pageLength: 25,
                responsive: true
            });
        }
    });
</script>
