<div class="row">
    <div class="col-sm-12">
        <div class="panel panel-custom">
            <div class="panel-heading">
                <div class="panel-title">
                    <strong><i class="fa fa-check-circle"></i> Migration Execution Results</strong>
                    <span class="label label-primary pull-right">Batch #<?= htmlspecialchars($results['batch']) ?></span>
                </div>
            </div>
            <div class="panel-body">
                <div class="row mb-lg text-center">
                    <div class="col-sm-3">
                        <div class="panel panel-default">
                            <div class="panel-body">
                                <h3><?= $results['total'] ?></h3>
                                <p class="text-muted" style="margin:0;">Total Checks</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <div class="panel panel-success">
                            <div class="panel-body">
                                <h3><?= $results['applied_now'] ?></h3>
                                <p class="text-success" style="margin:0;"><strong>Applied / Updated Now</strong></p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <div class="panel panel-info">
                            <div class="panel-body">
                                <h3><?= $results['already_applied'] ?></h3>
                                <p class="text-info" style="margin:0;">Already Up To Date</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-sm-3">
                        <div class="panel panel-<?= $results['failed'] > 0 ? 'danger' : 'default' ?>">
                            <div class="panel-body">
                                <h3><?= $results['failed'] ?></h3>
                                <p class="text-danger" style="margin:0;">Failed</p>
                            </div>
                        </div>
                    </div>
                </div>

                <h4><i class="fa fa-terminal"></i> Execution Log:</h4>
                <div class="table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr class="active">
                                <th style="width: 50px;">#</th>
                                <th>Migration</th>
                                <th style="width: 120px;" class="text-center">Status</th>
                                <th style="width: 100px;" class="text-center">Time</th>
                                <th>Details / Output</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $i = 1;
                            foreach ($results['logs'] as $log): 
                            ?>
                            <tr>
                                <td><?= $i++ ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($log['title']) ?></strong><br>
                                    <code><?= htmlspecialchars($log['key']) ?></code>
                                </td>
                                <td class="text-center">
                                    <?php if ($log['status'] === 'CREATED' || $log['status'] === 'success'): ?>
                                        <span class="label label-success"><i class="fa fa-check"></i> Applied</span>
                                    <?php elseif ($log['status'] === 'EXISTS' || $log['status'] === 'SKIPPED'): ?>
                                        <span class="label label-info"><i class="fa fa-minus"></i> Up to date</span>
                                    <?php else: ?>
                                        <span class="label label-danger"><i class="fa fa-times"></i> Error</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <?= htmlspecialchars($log['time_ms']) ?> ms
                                </td>
                                <td>
                                    <small><?= htmlspecialchars($log['message']) ?></small>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div style="margin-top: 20px;">
                    <a href="<?= base_url('admin/migration') ?>" class="btn btn-default btn-lg">
                        <i class="fa fa-arrow-left mr-sm"></i> Back to Migration Dashboard
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>
