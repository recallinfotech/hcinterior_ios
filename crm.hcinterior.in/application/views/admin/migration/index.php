<div class="row">
    <div class="col-sm-12">
        <div class="panel panel-custom">
            <div class="panel-heading">
                <div class="panel-title">
                    <strong><i class="fa fa-database"></i> Database Migration Center</strong>
                    <span class="label label-info pull-right" style="font-size: 13px;">Database: <?= htmlspecialchars($db_name) ?></span>
                </div>
            </div>
            <div class="panel-body">
                <div class="alert alert-info" style="margin-bottom: 20px;">
                    <i class="fa fa-info-circle fa-lg mr-sm"></i>
                    Yahan se live aur local database schema (tables, missing columns, high-performance indexes, menus aur role permissions) ko safe tareeqe se migrate kiya ja sakta hai.
                </div>

                <div class="row mb-lg">
                    <div class="col-sm-4">
                        <div class="panel panel-info text-center" style="margin-bottom: 0;">
                            <div class="panel-body">
                                <h3><?= count($all_migrations) ?></h3>
                                <p class="text-muted" style="margin: 0;">Total Registered Migrations</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="panel panel-success text-center" style="margin-bottom: 0;">
                            <div class="panel-body">
                                <h3><?= count($all_migrations) - $pending_count ?></h3>
                                <p class="text-muted" style="margin: 0;">Already Applied</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-4">
                        <div class="panel panel-<?= $pending_count > 0 ? 'warning' : 'default' ?> text-center" style="margin-bottom: 0;">
                            <div class="panel-body">
                                <h3><?= $pending_count ?></h3>
                                <p class="text-muted" style="margin: 0;">Pending Migrations</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div style="margin-bottom: 20px; display: flex; gap: 10px; align-items: center;">
                    <a href="<?= base_url('admin/migration/run') ?>" class="btn btn-primary btn-lg" onclick="return confirm('Do you want to run all pending database migrations?');">
                        <i class="fa fa-play mr-sm"></i> Run All Migrations
                    </a>
                    <a href="<?= base_url('admin/migration/run?force=1') ?>" class="btn btn-default btn-lg" onclick="return confirm('Force Run will re-verify and re-apply all migration rules. Continue?');">
                        <i class="fa fa-refresh mr-sm"></i> Force Re-Run All
                    </a>
                </div>

                <h4 style="margin-top: 30px; border-bottom: 1px solid #ddd; padding-bottom: 8px;">
                    <i class="fa fa-list"></i> Registered Schema Migrations
                </h4>

                <div class="table-responsive">
                    <table class="table table-striped table-bordered table-hover">
                        <thead>
                            <tr class="active">
                                <th style="width: 50px;">#</th>
                                <th>Migration Title & Key</th>
                                <th>Description</th>
                                <th style="width: 130px;" class="text-center">Status</th>
                                <th style="width: 180px;">Applied Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $i = 1;
                            foreach ($all_migrations as $key => $m): 
                                $is_applied = isset($applied_migrations[$key]) && $applied_migrations[$key]->status === 'success';
                            ?>
                            <tr>
                                <td><?= $i++ ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($m['title']) ?></strong><br>
                                    <small class="text-muted"><code><?= htmlspecialchars($key) ?></code></small>
                                </td>
                                <td>
                                    <?= htmlspecialchars($m['description']) ?>
                                    <?php if (!empty($m['file_path'])): ?>
                                        <br><small class="text-info"><i class="fa fa-file-code-o"></i> <?= htmlspecialchars($m['file_path']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($is_applied): ?>
                                        <span class="label label-success"><i class="fa fa-check"></i> Applied</span>
                                    <?php else: ?>
                                        <span class="label label-warning"><i class="fa fa-clock-o"></i> Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?= $is_applied ? htmlspecialchars($applied_migrations[$key]->applied_at) : '<span class="text-muted">-</span>' ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="well well-sm" style="margin-top: 20px;">
                    <strong><i class="fa fa-terminal"></i> Direct Migration URLs for Remote / Automated Deployment:</strong>
                    <ul style="margin-top: 8px; margin-bottom: 0;">
                        <li><strong>Run via Browser:</strong> <code><?= base_url('admin/migration/run?key=' . $secret_key) ?></code></li>
                        <li><strong>Run via cURL / Webhook (JSON):</strong> <code>curl -s "<?= base_url('admin/migration/run?key=' . $secret_key . '&format=json') ?>"</code></li>
                        <li><strong>Drop new .sql files in:</strong> <code>crm.hcinterior.in/application/migrations/sql/</code></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
