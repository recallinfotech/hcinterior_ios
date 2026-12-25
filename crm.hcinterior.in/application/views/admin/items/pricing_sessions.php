<?= message_box('success'); ?>
<?= message_box('error'); ?>

<div class="nav-tabs-custom">
    <!-- Tabs within a box -->
    <ul class="nav nav-tabs">
        <li class=""><a href="<?= base_url('admin/items/items_list') ?>"><?= lang('all_items') ?></a></li>
        <li class=""><a href="<?= base_url('admin/items/new_items') ?>"><?= lang('new_items') ?></a></li>
        <li class=""><a href="<?= base_url('admin/items/newitems_group') ?>"><?= lang('group') . ' ' . lang('list') ?></a></li>
        <li class=""><a href="<?= base_url('admin/items/items_manufacturerlist') ?>"><?= lang('manufacturer') . ' ' . lang('list') ?></a></li>
        <li class=""><a href="<?= base_url('admin/items/items_category_location') ?>"><?= lang('Category Location') . ' ' . lang('list') ?></a></li>
        <li class=""><a class="import" href="<?= base_url() ?>admin/items/import"><?= lang('import') . ' ' . lang('items') ?></a></li>
        <li class="active"><a href="<?= base_url('admin/items/pricing_sessions') ?>"><i class="fa fa-calendar"></i> Pricing Sessions</a></li>
        <li class=""><a href="<?= base_url('admin/items/session_item_pricing') ?>"><i class="fa fa-tags"></i> Session Pricing</a></li>
    </ul>

    <div class="tab-content bg-white" style="padding: 20px;">
        <div class="row">
            <!-- Left Column: Session List -->
            <div class="col-md-7">
                <div class="panel panel-custom">
                    <div class="panel-heading">
                        <div class="panel-title">
                            <strong><i class="fa fa-list"></i> All Pricing Sessions</strong>
                        </div>
                    </div>
                    <div class="panel-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped">
                                <thead>
                                    <tr style="background: #f5f5f5;">
                                        <th>Code</th>
                                        <th>Session Name</th>
                                        <th>Financial Year</th>
                                        <th>Priced Items</th>
                                        <th>Status</th>
                                        <th style="text-align: center;">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($sessions)): ?>
                                        <?php foreach ($sessions as $s): ?>
                                            <tr>
                                                <td><strong><?= html_escape($s->session_code) ?></strong></td>
                                                <td><?= html_escape($s->session_name) ?></td>
                                                <td><?= html_escape($s->financial_year ?: '-') ?></td>
                                                <td>
                                                    <span class="badge bg-info">
                                                        <?= isset($pricing_counts[$s->session_code]) ? number_format($pricing_counts[$s->session_code]) : 0 ?> items
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($s->is_current == 1): ?>
                                                        <span class="label label-success"><i class="fa fa-check"></i> Active Current</span>
                                                    <?php else: ?>
                                                        <span class="label label-default">Archived</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td style="text-align: center;">
                                                    <a href="<?= base_url('admin/items/session_item_pricing/' . $s->session_code) ?>" 
                                                       class="btn btn-xs btn-info" 
                                                       title="Manage Item Prices for this Session" style="margin-right: 3px;">
                                                        <i class="fa fa-pencil"></i> Manage Prices
                                                    </a>
                                                    <?php if ($s->is_current != 1): ?>
                                                        <a href="<?= base_url('admin/items/set_current_pricing_session/' . $s->id) ?>" 
                                                           class="btn btn-xs btn-primary" 
                                                           onclick="return confirm('Are you sure you want to set this as the active session for new quotes?');"
                                                           title="Make Active Session">
                                                            <i class="fa fa-check-circle"></i> Make Active
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-success" style="font-size: 11px;"><i class="fa fa-dot-circle-o"></i> In Use</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center text-muted">No pricing sessions defined.</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <!-- Price Revision / Copy Box -->
                <div class="panel panel-default" style="margin-top: 20px;">
                    <div class="panel-heading">
                        <strong><i class="fa fa-copy"></i> Bulk Copy / Revise Prices Between Sessions</strong>
                    </div>
                    <div class="panel-body">
                        <form method="post" action="<?= base_url('admin/items/copy_pricing_session') ?>" class="form-horizontal">
                            <div class="form-group">
                                <label class="col-sm-4 control-label">Copy From (Source) <span class="text-danger">*</span></label>
                                <div class="col-sm-7">
                                    <select name="from_session" class="form-control" required>
                                        <option value="">-- Select Source Session --</option>
                                        <?php foreach ($sessions as $s): ?>
                                            <option value="<?= html_escape($s->session_code) ?>">
                                                <?= html_escape($s->session_name) ?> (<?= html_escape($s->session_code) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-4 control-label">Copy To (Target) <span class="text-danger">*</span></label>
                                <div class="col-sm-7">
                                    <select name="to_session" class="form-control" required>
                                        <option value="">-- Select Target Session --</option>
                                        <?php foreach ($sessions as $s): ?>
                                            <option value="<?= html_escape($s->session_code) ?>">
                                                <?= html_escape($s->session_name) ?> (<?= html_escape($s->session_code) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-4 control-label">Price Adjustment %</label>
                                <div class="col-sm-7">
                                    <input type="number" step="0.01" name="percentage" class="form-control" placeholder="0 (Exact copy) or e.g. 5 for +5%">
                                    <small class="text-muted">Enter 0 for exact price copy, or positive percentage (e.g. 5) for +5% hike.</small>
                                </div>
                            </div>
                            <div class="form-group">
                                <div class="col-sm-offset-4 col-sm-7">
                                    <button type="submit" class="btn btn-warning" onclick="return confirm('Are you sure you want to copy/revise prices for this session? Existing prices in the target session will be overwritten.');">
                                        <i class="fa fa-bolt"></i> Copy / Apply Prices
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Right Column: Add New Session -->
            <div class="col-md-5">
                <div class="panel panel-custom">
                    <div class="panel-heading">
                        <div class="panel-title">
                            <strong><i class="fa fa-plus-circle"></i> Add New Pricing Session</strong>
                        </div>
                    </div>
                    <div class="panel-body">
                        <form method="post" action="<?= base_url('admin/items/save_pricing_session') ?>" class="form-horizontal">
                            <div class="form-group">
                                <label class="col-sm-4 control-label">Session Code <span class="text-danger">*</span></label>
                                <div class="col-sm-8">
                                    <input type="text" name="session_code" class="form-control" placeholder="e.g. 2027 or 2028" required>
                                    <small class="text-muted">Unique identifier for this session (e.g. 2027)</small>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-4 control-label">Session Name <span class="text-danger">*</span></label>
                                <div class="col-sm-8">
                                    <input type="text" name="session_name" class="form-control" placeholder="e.g. Price (2027-28)" required>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-4 control-label">Financial Year</label>
                                <div class="col-sm-8">
                                    <input type="text" name="financial_year" class="form-control" placeholder="e.g. 2027-28">
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-4 control-label">Initialize From</label>
                                <div class="col-sm-8">
                                    <select name="copy_from_session" class="form-control">
                                        <option value="">-- Copy from Master Items --</option>
                                        <?php foreach ($sessions as $s): ?>
                                            <option value="<?= html_escape($s->session_code) ?>" <?= $s->is_current == 1 ? 'selected' : '' ?>>
                                                Copy from <?= html_escape($s->session_name) ?> (<?= html_escape($s->session_code) ?>)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small class="text-muted">New session will be pre-filled with prices from this session.</small>
                                </div>
                            </div>

                            <div class="form-group">
                                <label class="col-sm-4 control-label">Sort Order</label>
                                <div class="col-sm-8">
                                    <input type="number" name="sort_order" class="form-control" value="<?= count($sessions) + 1 ?>">
                                </div>
                            </div>

                            <div class="form-group">
                                <div class="col-sm-offset-4 col-sm-8">
                                    <div class="checkbox">
                                        <label>
                                            <input type="checkbox" name="is_current" value="1"> <strong>Set as Current Active Session</strong>
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <div class="form-group">
                                <div class="col-sm-offset-4 col-sm-8">
                                    <button type="submit" class="btn btn-success">
                                        <i class="fa fa-save"></i> Save Pricing Session
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
