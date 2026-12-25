<?= message_box('success'); ?>
<?= message_box('error'); ?>

<style>
.discount-settings-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    box-shadow: 0 2px 10px rgba(0, 0, 0, 0.04);
    overflow: hidden;
    margin-bottom: 20px;
}
.discount-settings-header {
    background: #1e293b;
    color: #ffffff;
    padding: 14px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}
.discount-settings-header.sh-header {
    background: #0f4c5c;
}
.discount-settings-header h4 {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #ffffff;
}
.discount-role-pill {
    display: inline-block;
    padding: 3px 10px;
    border-radius: 999px;
    font-size: 11px;
    font-weight: 600;
    background: rgba(255, 255, 255, 0.14);
    color: #f8fafc;
}
.discount-settings-note {
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    padding: 12px 20px;
    font-size: 12.5px;
    color: #334155;
    line-height: 1.6;
}
.discount-table th {
    background: #f1f5f9 !important;
    color: #1e293b;
    font-weight: 700;
    font-size: 12.5px;
    text-transform: uppercase;
    letter-spacing: 0.3px;
    vertical-align: middle !important;
}
.discount-table td {
    vertical-align: middle !important;
}
.discount-input-group {
    max-width: 170px;
    display: inline-flex;
    align-items: center;
}
.discount-input-group .form-control {
    text-align: right;
    font-weight: 700;
    font-size: 13px;
    border-top-right-radius: 0;
    border-bottom-right-radius: 0;
}
.discount-input-addon {
    background: #f1f5f9;
    border: 1px solid #ccc;
    border-left: 0;
    padding: 6px 10px;
    font-weight: 700;
    color: #475569;
    border-top-right-radius: 4px;
    border-bottom-right-radius: 4px;
}
</style>

<div class="row">
    <div class="col-sm-12">
        <div class="nav-tabs-custom">
            <ul class="nav nav-tabs">
                <li><a href="<?= base_url('admin/proposals') ?>"><?= lang('all_proposals') ?></a></li>
                <li><a href="<?= base_url('admin/proposals/createnewproposal') ?>"><?= lang('create_proposal') ?></a></li>
                <li class="active"><a href="<?= base_url('admin/proposals/discount_settings') ?>"><i class="fa fa-percent"></i> Discount Settings</a></li>
            </ul>

            <div class="tab-content bg-white">
                <div class="tab-pane active">
                    <form method="post" action="<?= base_url('admin/proposals/save_discount_settings') ?>">
                        <!-- CARD 1: Category-Wise Proposal Discount Limits -->
                        <div class="discount-settings-card">
                            <div class="discount-settings-header">
                                <h4><i class="fa fa-percent"></i> Category-Wise Proposal Discount Limits</h4>
                                <div>
                                    <span class="discount-role-pill">2 Roles: Regional Manager &amp; Other User</span>
                                </div>
                            </div>

                            <div class="discount-settings-note">
                                <strong><i class="fa fa-info-circle text-primary"></i> How it works:</strong>
                                Configure the maximum allowed <strong>Discount (%)</strong> on <strong>Wooden Work</strong> and <strong>Electrical + Plumbing + Civil (EPC)</strong> for
                                <span class="label label-info">Regional Manager</span> and
                                <span class="label label-default">Other User</span>.
                                This limit does not apply to Admin users (up to 100% allowed).
                            </div>

                            <div class="table-responsive">
                                <table class="table table-bordered table-hover discount-table mb0">
                                    <thead>
                                        <tr>
                                            <th style="width: 55px;" class="text-center">#</th>
                                            <th>Category Name</th>
                                            <th style="width: 240px;" class="text-center">Regional Manager Max (%)</th>
                                            <th style="width: 240px;" class="text-center">Other User Max (%)</th>
                                            <th style="width: 210px;">Last Updated</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($discount_settings)): ?>
                                            <?php $sr = 1; foreach ($discount_settings as $row): ?>
                                                <tr>
                                                    <td class="text-center"><strong><?= $sr++; ?></strong></td>
                                                    <td>
                                                        <strong style="font-size: 13.5px; color: #0f172a;"><?= htmlspecialchars((string)$row->category_name, ENT_QUOTES, 'UTF-8'); ?></strong>
                                                    </td>
                                                    <td class="text-center">
                                                        <div class="discount-input-group">
                                                            <input
                                                                type="number"
                                                                step="0.01"
                                                                min="0"
                                                                max="100"
                                                                name="regional_manager_max_discount[<?= (int)$row->id; ?>]"
                                                                class="form-control discount-limit-input"
                                                                value="<?= number_format((float)$row->regional_manager_max_discount, 2, '.', ''); ?>"
                                                                required
                                                            >
                                                            <span class="discount-input-addon">%</span>
                                                        </div>
                                                    </td>
                                                    <td class="text-center">
                                                        <div class="discount-input-group">
                                                            <input
                                                                type="number"
                                                                step="0.01"
                                                                min="0"
                                                                max="100"
                                                                name="other_user_max_discount[<?= (int)$row->id; ?>]"
                                                                class="form-control discount-limit-input"
                                                                value="<?= number_format((float)$row->other_user_max_discount, 2, '.', ''); ?>"
                                                                required
                                                            >
                                                            <span class="discount-input-addon">%</span>
                                                        </div>
                                                    </td>
                                                    <td style="font-size: 12px; color: #64748b;">
                                                        <?php if (!empty($row->updated_by_name)): ?>
                                                            <div><strong><?= htmlspecialchars((string)$row->updated_by_name, ENT_QUOTES, 'UTF-8'); ?></strong></div>
                                                        <?php endif; ?>
                                                        <div><?= !empty($row->updated_at) ? date('d M Y, h:i A', strtotime($row->updated_at)) : 'Default'; ?></div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center text-muted">No categories found.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- CARD 2: Site Handling Charges (%) Settings -->
                        <div class="discount-settings-card">
                            <div class="discount-settings-header sh-header">
                                <h4><i class="fa fa-cogs"></i> Site Handling Charges (%) Permissions</h4>
                                <div>
                                    <span class="discount-role-pill">Admin: Unlimited (No Restriction)</span>
                                </div>
                            </div>

                            <div class="discount-settings-note">
                                <strong><i class="fa fa-info-circle text-primary"></i> How it works:</strong>
                                Configure the minimum and maximum allowed <strong>Site Handling Charges (%)</strong> for non-admin roles (<span class="label label-info">Regional Manager</span> and <span class="label label-default">Other User</span>) — they cannot enter less than the configured <strong>Min (%)</strong>.
                                <strong>Admin</strong> has <strong>no limit restriction</strong> when creating or editing proposals (any percentage is allowed).
                            </div>

                            <div class="table-responsive">
                                <table class="table table-bordered table-hover discount-table mb0">
                                    <thead>
                                        <tr>
                                            <th style="width: 55px;" class="text-center">#</th>
                                            <th>User Role</th>
                                            <th style="width: 240px;" class="text-center">Min Charges (%)</th>
                                            <th style="width: 240px;" class="text-center">Max Charges (%)</th>
                                            <th style="width: 210px;">Last Updated</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (!empty($site_handling_settings)): ?>
                                            <?php $sh_sr = 1; foreach ($site_handling_settings as $sh_row): ?>
                                                <tr>
                                                    <td class="text-center"><strong><?= $sh_sr++; ?></strong></td>
                                                    <td>
                                                        <strong style="font-size: 13.5px; color: #0f172a;"><?= htmlspecialchars((string)$sh_row->role_label, ENT_QUOTES, 'UTF-8'); ?></strong>
                                                        <?php if ($sh_row->role_key === 'regional_manager'): ?>
                                                            <span class="label label-info ml-sm" style="font-size: 10px;">RM</span>
                                                        <?php else: ?>
                                                            <span class="label label-default ml-sm" style="font-size: 10px;">Normal / Other</span>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td class="text-center">
                                                        <div class="discount-input-group">
                                                            <input
                                                                type="number"
                                                                step="0.01"
                                                                min="0"
                                                                max="100"
                                                                name="site_handling_min[<?= (int)$sh_row->id; ?>]"
                                                                class="form-control sh-limit-input sh-min-input"
                                                                value="<?= number_format((float)$sh_row->min_charge_percent, 2, '.', ''); ?>"
                                                                required
                                                            >
                                                            <span class="discount-input-addon">%</span>
                                                        </div>
                                                    </td>
                                                    <td class="text-center">
                                                        <div class="discount-input-group">
                                                            <input
                                                                type="number"
                                                                step="0.01"
                                                                min="0"
                                                                max="100"
                                                                name="site_handling_max[<?= (int)$sh_row->id; ?>]"
                                                                class="form-control sh-limit-input sh-max-input"
                                                                value="<?= number_format((float)$sh_row->max_charge_percent, 2, '.', ''); ?>"
                                                                required
                                                            >
                                                            <span class="discount-input-addon">%</span>
                                                        </div>
                                                    </td>
                                                    <td style="font-size: 12px; color: #64748b;">
                                                        <?php if (!empty($sh_row->updated_by_name)): ?>
                                                            <div><strong><?= htmlspecialchars((string)$sh_row->updated_by_name, ENT_QUOTES, 'UTF-8'); ?></strong></div>
                                                        <?php endif; ?>
                                                        <div><?= !empty($sh_row->updated_at) ? date('d M Y, h:i A', strtotime($sh_row->updated_at)) : 'Default'; ?></div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <tr>
                                                <td colspan="5" class="text-center text-muted">No roles configured.</td>
                                            </tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="text-right" style="padding: 4px 2px 10px 2px;">
                            <button type="submit" class="btn btn-primary btn-lg">
                                <i class="fa fa-save"></i> Save Settings
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).on('input blur', '.discount-limit-input, .sh-limit-input', function () {
    var val = parseFloat($(this).val());
    if (isNaN(val) || val < 0) {
        if ($(this).is(':focus')) return;
        $(this).val('0.00');
    } else if (val > 100) {
        $(this).val('100.00');
    }
});

$(document).on('blur', '.sh-min-input, .sh-max-input', function () {
    var $tr = $(this).closest('tr');
    var $min = $tr.find('.sh-min-input');
    var $max = $tr.find('.sh-max-input');
    var minVal = parseFloat($min.val()) || 0;
    var maxVal = parseFloat($max.val()) || 0;
    if (maxVal < minVal) {
        $max.val(minVal.toFixed(2));
    }
});
</script>
