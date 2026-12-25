<div class="panel panel-custom">
    <header class="panel-heading">
        <button type="button" class="close" data-dismiss="modal"><span aria-hidden="true">&times;</span><span class="sr-only">Close</span></button>
        <h4 class="modal-title"><strong><i class="fa fa-<?= !empty($vendor_info) ? 'edit' : 'plus-circle' ?>"></i> <?= !empty($vendor_info) ? lang('edit_vendor') : lang('new_vendor') ?></strong></h4>
    </header>

    <form role="form" data-parsley-validate="" novalidate="" enctype="multipart/form-data" id="vendor_modal_form"
        action="<?= base_url('admin/vendor/save_vendor/' . (!empty($vendor_info) ? $vendor_info->Id : '')) ?>"
        method="post">
        
        <div class="modal-body" style="max-height: 75vh; overflow-y: auto; padding: 20px;">
            <!-- 1. Basic Information -->
            <h5 class="text-primary text-bold" style="margin-top: 0; padding-bottom: 5px; border-bottom: 1px solid #e2e8f0;">
                <i class="fa fa-user"></i> Basic Details
            </h5>
            <div class="row">
                <div class="col-md-6 form-group">
                    <label>Vendor Code <span class="text-danger">*</span></label>
                    <input type="text" class="form-control input-sm" value="<?= !empty($vendor_info->vendor_code) ? htmlspecialchars($vendor_info->vendor_code) : (!empty($next_vendor_code) ? $next_vendor_code : '') ?>" name="vendor_code" required="" placeholder="e.g. HVC001" style="font-weight: 700; text-transform: uppercase;">
                </div>
                <div class="col-md-6 form-group">
                    <label><?= lang('vendor_name') ?> <span class="text-danger">*</span></label>
                    <input type="text" class="form-control input-sm" value="<?= !empty($vendor_info->vendor_name) ? htmlspecialchars($vendor_info->vendor_name) : '' ?>" name="vendor_name" required="" placeholder="Vendor / Company Name">
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 form-group">
                    <label>Trade Categories <span class="text-danger">*</span></label>
                    <select name="category_ids[]" class="form-control select_multi" multiple="multiple" style="width: 100%;" required data-placeholder="Select Categories...">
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
                </div>
                <div class="col-md-6 form-group">
                    <label><?= lang('phone') ?> <span class="text-danger">*</span></label>
                    <input type="text" class="form-control input-sm" value="<?= !empty($vendor_info->phone) ? htmlspecialchars($vendor_info->phone) : '' ?>" name="phone" required="" placeholder="Contact Phone Number">
                </div>
            </div>

            <div class="row">
                <div class="col-md-12 form-group">
                    <label><?= lang('email') ?> <span class="text-danger">*</span></label>
                    <input type="email" class="form-control input-sm" value="<?= !empty($vendor_info->email) ? htmlspecialchars($vendor_info->email) : '' ?>" name="email" required="" placeholder="vendor@email.com">
                </div>
            </div>

            <!-- 2. Address Details -->
            <h5 class="text-primary text-bold" style="margin-top: 15px; padding-bottom: 5px; border-bottom: 1px solid #e2e8f0;">
                <i class="fa fa-map-marker"></i> Location & Address
            </h5>
            <div class="form-group">
                <label><?= lang('address') ?> <span class="text-danger">*</span></label>
                <textarea name="address" class="form-control input-sm" rows="2" required="" placeholder="Full street address, workshop, or factory address"><?= !empty($vendor_info->address) ? htmlspecialchars($vendor_info->address) : '' ?></textarea>
            </div>
            <div class="row">
                <div class="col-md-4 form-group">
                    <label><?= lang('city') ?> <span class="text-danger">*</span></label>
                    <input type="text" class="form-control input-sm" value="<?= !empty($vendor_info->city) ? htmlspecialchars($vendor_info->city) : '' ?>" name="city" required="" placeholder="City">
                </div>
                <div class="col-md-4 form-group">
                    <label>State <span class="text-danger">*</span></label>
                    <input type="text" class="form-control input-sm" value="<?= !empty($vendor_info->state) ? htmlspecialchars($vendor_info->state) : '' ?>" name="state" required="" placeholder="State">
                </div>
                <div class="col-md-4 form-group">
                    <label>Pincode <span class="text-danger">*</span></label>
                    <input type="text" class="form-control input-sm" value="<?= !empty($vendor_info->pincode) ? htmlspecialchars($vendor_info->pincode) : '' ?>" name="pincode" required="" placeholder="Postal Code">
                </div>
            </div>

            <!-- 3. Statutory Verification Documents -->
            <h5 class="text-primary text-bold" style="margin-top: 15px; padding-bottom: 5px; border-bottom: 1px solid #e2e8f0;">
                <i class="fa fa-file-text-o"></i> Tax & Identity Documents
            </h5>
            <div class="row">
                <div class="col-md-6 form-group">
                    <label>GSTIN Number <small class="text-muted" style="font-weight:normal;">(Optional)</small></label>
                    <input type="text" class="form-control input-sm" value="<?= !empty($vendor_info->gstin) ? htmlspecialchars($vendor_info->gstin) : (!empty($vendor_info->gst) ? htmlspecialchars($vendor_info->gst) : '') ?>" name="gstin" placeholder="GSTIN Number (Optional)">
                </div>
                <div class="col-md-6 form-group">
                    <label>GST Certificate Upload <small class="text-muted" style="font-weight:normal;">(Optional)</small></label>
                    <input type="file" name="gst_file" class="form-control input-sm" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx">
                    <?php if (!empty($vendor_info->gst_file)) { ?>
                        <div class="mt-xs">
                            <a href="<?= base_url($vendor_info->gst_file) ?>" target="_blank" class="btn btn-xs btn-default">
                                <i class="fa fa-file-pdf-o text-danger"></i> View GST File
                            </a>
                        </div>
                    <?php } ?>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 form-group">
                    <label>PAN Card Number <span class="text-danger">*</span></label>
                    <input type="text" class="form-control input-sm" value="<?= !empty($vendor_info->pan_card) ? htmlspecialchars($vendor_info->pan_card) : '' ?>" name="pan_card" required="" placeholder="PAN Number" style="text-transform: uppercase;">
                </div>
                <div class="col-md-6 form-group">
                    <label>PAN Card Upload <span class="text-danger">*</span></label>
                    <input type="file" name="pan_file" class="form-control input-sm" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" <?= empty($vendor_info->pan_file) ? 'required=""' : '' ?>>
                    <?php if (!empty($vendor_info->pan_file)) { ?>
                        <div class="mt-xs">
                            <a href="<?= base_url($vendor_info->pan_file) ?>" target="_blank" class="btn btn-xs btn-default">
                                <i class="fa fa-file-image-o text-info"></i> View PAN File
                            </a>
                        </div>
                    <?php } ?>
                </div>
            </div>

            <div class="row">
                <div class="col-md-6 form-group">
                    <label>Aadhaar Card Number <span class="text-danger">*</span></label>
                    <input type="text" class="form-control input-sm" value="<?= !empty($vendor_info->adhar_card) ? htmlspecialchars($vendor_info->adhar_card) : '' ?>" name="adhar_card" required="" placeholder="12-digit Aadhaar Number">
                </div>
                <div class="col-md-6 form-group">
                    <label>Aadhaar Card Upload <span class="text-danger">*</span></label>
                    <input type="file" name="adhar_file" class="form-control input-sm" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" <?= empty($vendor_info->adhar_file) ? 'required=""' : '' ?>>
                    <?php if (!empty($vendor_info->adhar_file)) { ?>
                        <div class="mt-xs">
                            <a href="<?= base_url($vendor_info->adhar_file) ?>" target="_blank" class="btn btn-xs btn-default">
                                <i class="fa fa-file-image-o text-info"></i> View Aadhaar File
                            </a>
                        </div>
                    <?php } ?>
                </div>
            </div>

            <!-- 4. Banking Information -->
            <h5 class="text-primary text-bold" style="margin-top: 15px; padding-bottom: 5px; border-bottom: 1px solid #e2e8f0;">
                <i class="fa fa-bank"></i> Banking Details
            </h5>
            <div class="row">
                <div class="col-md-6 form-group">
                    <label>Bank Account Details <span class="text-danger">*</span></label>
                    <textarea name="bank_details" class="form-control input-sm" rows="3" required="" placeholder="Bank Name, A/C No, IFSC, Branch"><?= !empty($vendor_info->bank_details) ? htmlspecialchars($vendor_info->bank_details) : '' ?></textarea>
                </div>
                <div class="col-md-6 form-group">
                    <label>Cancelled Cheque Upload <span class="text-danger">*</span></label>
                    <input type="file" name="cheque_file" class="form-control input-sm" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx" <?= empty($vendor_info->cheque_file) ? 'required=""' : '' ?>>
                    <?php if (!empty($vendor_info->cheque_file)) { ?>
                        <div class="mt-xs">
                            <a href="<?= base_url($vendor_info->cheque_file) ?>" target="_blank" class="btn btn-xs btn-default">
                                <i class="fa fa-file-image-o text-success"></i> View Cancelled Cheque
                            </a>
                        </div>
                    <?php } ?>
                </div>
            </div>

        </div>

        <div class="modal-footer">
            <button type="button" class="btn btn-default" data-dismiss="modal"><?= lang('close') ?></button>
            <button type="submit" class="btn btn-primary"><i class="fa fa-check"></i> <?= !empty($vendor_info) ? lang('update') : lang('save') ?></button>
        </div>
    </form>
</div>

<script type="text/javascript">
    $(document).ready(function() {
        if ($.fn.select2) {
            $('.select_multi').select2({
                placeholder: 'Select Categories'
            });
        }
    });
</script>
