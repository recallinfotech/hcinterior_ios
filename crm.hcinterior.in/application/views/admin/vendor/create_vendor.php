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
        <li class="">
            <a href="<?= base_url('admin/vendor') ?>">
                <i class="fa fa-list"></i> <?= lang('vendor_list') ?>
            </a>
        </li>
        <li class="active">
            <a href="<?= base_url('admin/vendor/create_vendor') ?>">
                <i class="fa fa-<?= !empty($vendor_info) ? 'edit' : 'plus' ?>"></i> <?= !empty($vendor_info) ? lang('edit_vendor') : lang('new_vendor') ?>
            </a>
        </li>
        <li class="">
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
        <div class="tab-pane active" id="create">
            <form role="form" data-parsley-validate="" novalidate="" enctype="multipart/form-data" id="vendor_form"
                action="<?= base_url('admin/vendor/save_vendor/' . (!empty($vendor_info) ? $vendor_info->Id : '')) ?>"
                method="post" class="form-horizontal">

                <!-- 1. Basic Information -->
                <div class="row">
                    <div class="col-md-12">
                        <h4 class="text-primary" style="margin-top: 0; padding-bottom: 8px; border-bottom: 2px solid #e2e8f0; font-weight: 700;">
                            <i class="fa fa-id-card-o"></i> Basic Information
                        </h4>
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-lg-3 control-label">Vendor Code <span class="text-danger">*</span></label>
                    <div class="col-lg-7">
                        <input type="text" class="form-control" value="<?= !empty($vendor_info->vendor_code) ? htmlspecialchars($vendor_info->vendor_code) : (!empty($next_vendor_code) ? $next_vendor_code : '') ?>" name="vendor_code" required="" placeholder="e.g. HVC001" style="font-weight: 700; text-transform: uppercase;">
                        <small class="text-muted"><i class="fa fa-info-circle"></i> Auto-generated Vendor Code (Format: HVC00#). You may edit if required.</small>
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-lg-3 control-label"><?= lang('vendor_name') ?> <span class="text-danger">*</span></label>
                    <div class="col-lg-7">
                        <input type="text" class="form-control" value="<?= !empty($vendor_info->vendor_name) ? htmlspecialchars($vendor_info->vendor_name) : '' ?>" name="vendor_name" required="" placeholder="Enter Vendor / Contractor Company Name">
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-lg-3 control-label">Trade Categories <span class="text-danger">*</span></label>
                    <div class="col-lg-7">
                        <select name="category_ids[]" class="form-control select_multi" multiple="multiple" style="width: 100%;" required data-placeholder="Select one or more categories...">
                            <?php 
                            if (!empty($categories)) {
                                foreach ($categories as $cat) {
                                    $cid = $cat->vendor_category_id;
                                    $selected = (!empty($selected_category_ids) && in_array($cid, $selected_category_ids)) ? 'selected' : '';
                                    echo '<option value="' . $cid . '" ' . $selected . '>' . htmlspecialchars($cat->category_name) . '</option>';
                                }
                            }
                            ?>
                        </select>
                        <small class="text-muted"><i class="fa fa-info-circle"></i> A vendor can work across multiple trade categories (e.g., Modular Furniture, Civil, Electrical).</small>
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-lg-3 control-label"><?= lang('phone') ?> <span class="text-danger">*</span></label>
                    <div class="col-lg-7">
                        <input type="text" class="form-control" value="<?= !empty($vendor_info->phone) ? htmlspecialchars($vendor_info->phone) : '' ?>" name="phone" required="" placeholder="e.g. 9876543210">
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-lg-3 control-label"><?= lang('email') ?> <span class="text-danger">*</span></label>
                    <div class="col-lg-7">
                        <input type="email" class="form-control" value="<?= !empty($vendor_info->email) ? htmlspecialchars($vendor_info->email) : '' ?>" name="email" required="" placeholder="vendor@domain.com">
                    </div>
                </div>

                <!-- 2. Address & Location Details -->
                <div class="row" style="margin-top: 25px;">
                    <div class="col-md-12">
                        <h4 class="text-primary" style="padding-bottom: 8px; border-bottom: 2px solid #e2e8f0; font-weight: 700;">
                            <i class="fa fa-map-marker"></i> Location & Address Details
                        </h4>
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-lg-3 control-label"><?= lang('address') ?> <span class="text-danger">*</span></label>
                    <div class="col-lg-7">
                        <textarea name="address" class="form-control" rows="3" required="" placeholder="Full street address, workshop, or office location"><?= !empty($vendor_info->address) ? htmlspecialchars($vendor_info->address) : '' ?></textarea>
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-lg-3 control-label"><?= lang('city') ?> <span class="text-danger">*</span></label>
                    <div class="col-lg-3">
                        <input type="text" class="form-control" value="<?= !empty($vendor_info->city) ? htmlspecialchars($vendor_info->city) : '' ?>" name="city" required="" placeholder="City">
                    </div>
                    <label class="col-lg-1 control-label text-right">State <span class="text-danger">*</span></label>
                    <div class="col-lg-3">
                        <input type="text" class="form-control" value="<?= !empty($vendor_info->state) ? htmlspecialchars($vendor_info->state) : '' ?>" name="state" required="" placeholder="State">
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-lg-3 control-label">Pincode <span class="text-danger">*</span></label>
                    <div class="col-lg-3">
                        <input type="text" class="form-control" value="<?= !empty($vendor_info->pincode) ? htmlspecialchars($vendor_info->pincode) : '' ?>" name="pincode" required="" placeholder="Postal / Pin Code">
                    </div>
                </div>

                <!-- 3. Statutory & Identity Documents -->
                <div class="row" style="margin-top: 25px;">
                    <div class="col-md-12">
                        <h4 class="text-primary" style="padding-bottom: 8px; border-bottom: 2px solid #e2e8f0; font-weight: 700;">
                            <i class="fa fa-file-text-o"></i> Statutory & Tax Documents
                        </h4>
                    </div>
                </div>

                <!-- GSTIN (Optional) -->
                <div class="form-group">
                    <label class="col-lg-3 control-label">GSTIN Number <small class="text-muted" style="font-weight: normal;">(Optional)</small></label>
                    <div class="col-lg-4">
                        <input type="text" class="form-control" value="<?= !empty($vendor_info->gstin) ? htmlspecialchars($vendor_info->gstin) : (!empty($vendor_info->gst) ? htmlspecialchars($vendor_info->gst) : '') ?>" name="gstin" placeholder="15-digit GSTIN Number (Optional)">
                    </div>
                    <div class="col-lg-3">
                        <label style="font-weight: normal; font-size: 12px; margin-bottom: 3px;">GST Certificate / File (Optional):</label>
                        <input type="file" name="gst_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx">
                        <?php if (!empty($vendor_info->gst_file)) { ?>
                            <div style="margin-top: 5px;">
                                <a href="<?= base_url($vendor_info->gst_file) ?>" target="_blank" class="btn btn-xs btn-default">
                                    <i class="fa fa-file-pdf-o text-danger"></i> View GST File
                                </a>
                            </div>
                        <?php } ?>
                    </div>
                </div>

                <!-- PAN Card -->
                <div class="form-group">
                    <label class="col-lg-3 control-label">PAN Card Number <span class="text-danger">*</span></label>
                    <div class="col-lg-4">
                        <input type="text" class="form-control" value="<?= !empty($vendor_info->pan_card) ? htmlspecialchars($vendor_info->pan_card) : '' ?>" name="pan_card" required="" placeholder="10-digit PAN (e.g. ABCDE1234F)" style="text-transform: uppercase;">
                    </div>
                    <div class="col-lg-3">
                        <label style="font-weight: normal; font-size: 12px; margin-bottom: 3px;">PAN Card File Upload: <span class="text-danger">*</span></label>
                        <input type="file" name="pan_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" <?= empty($vendor_info->pan_file) ? 'required=""' : '' ?>>
                        <?php if (!empty($vendor_info->pan_file)) { ?>
                            <div style="margin-top: 5px;">
                                <a href="<?= base_url($vendor_info->pan_file) ?>" target="_blank" class="btn btn-xs btn-default">
                                    <i class="fa fa-file-image-o text-info"></i> View PAN File
                                </a>
                            </div>
                        <?php } ?>
                    </div>
                </div>

                <!-- Aadhaar Card -->
                <div class="form-group">
                    <label class="col-lg-3 control-label">Aadhaar Card Number <span class="text-danger">*</span></label>
                    <div class="col-lg-4">
                        <input type="text" class="form-control" value="<?= !empty($vendor_info->adhar_card) ? htmlspecialchars($vendor_info->adhar_card) : '' ?>" name="adhar_card" required="" placeholder="12-digit Aadhaar Card Number">
                    </div>
                    <div class="col-lg-3">
                        <label style="font-weight: normal; font-size: 12px; margin-bottom: 3px;">Aadhaar File Upload: <span class="text-danger">*</span></label>
                        <input type="file" name="adhar_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" <?= empty($vendor_info->adhar_file) ? 'required=""' : '' ?>>
                        <?php if (!empty($vendor_info->adhar_file)) { ?>
                            <div style="margin-top: 5px;">
                                <a href="<?= base_url($vendor_info->adhar_file) ?>" target="_blank" class="btn btn-xs btn-default">
                                    <i class="fa fa-file-image-o text-info"></i> View Aadhaar File
                                </a>
                            </div>
                        <?php } ?>
                    </div>
                </div>

                <!-- 4. Bank Details & Cheque -->
                <div class="row" style="margin-top: 25px;">
                    <div class="col-md-12">
                        <h4 class="text-primary" style="padding-bottom: 8px; border-bottom: 2px solid #e2e8f0; font-weight: 700;">
                            <i class="fa fa-bank"></i> Banking Details & Verification
                        </h4>
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-lg-3 control-label">Bank Account Details <span class="text-danger">*</span></label>
                    <div class="col-lg-7">
                        <textarea name="bank_details" class="form-control" rows="4" required="" placeholder="Bank Name:&#10;Account Holder Name:&#10;Account Number:&#10;IFSC Code:&#10;Branch:"><?= !empty($vendor_info->bank_details) ? htmlspecialchars($vendor_info->bank_details) : '' ?></textarea>
                    </div>
                </div>

                <div class="form-group">
                    <label class="col-lg-3 control-label">Cancelled Cheque Upload <span class="text-danger">*</span></label>
                    <div class="col-lg-4">
                        <input type="file" name="cheque_file" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" <?= empty($vendor_info->cheque_file) ? 'required=""' : '' ?>>
                        <small class="text-muted"><i class="fa fa-info-circle"></i> Upload image or PDF of cancelled cheque / passbook copy for bank verification.</small>
                        <?php if (!empty($vendor_info->cheque_file)) { ?>
                            <div style="margin-top: 5px;">
                                <a href="<?= base_url($vendor_info->cheque_file) ?>" target="_blank" class="btn btn-xs btn-default">
                                    <i class="fa fa-file-image-o text-success"></i> View Cancelled Cheque
                                </a>
                            </div>
                        <?php } ?>
                    </div>
                </div>

                <!-- Submit / Actions -->
                <div class="form-group" style="margin-top: 35px; padding-top: 20px; border-top: 1px solid #e2e8f0;">
                    <div class="col-lg-offset-3 col-lg-7">
                        <button type="submit" class="btn btn-primary" style="padding: 8px 24px; font-weight: 600;">
                            <i class="fa fa-check"></i> <?= !empty($vendor_info) ? lang('update') : lang('save') ?>
                        </button>
                        <a href="<?= base_url('admin/vendor') ?>" class="btn btn-default" style="padding: 8px 20px;">
                            <i class="fa fa-times"></i> <?= lang('cancel') ?>
                        </a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
