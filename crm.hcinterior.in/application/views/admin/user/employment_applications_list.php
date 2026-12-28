<?php echo message_box('success'); ?>
<?php echo message_box('error'); ?>

<div class="row" style="margin-bottom: 20px;">
    <!-- Metric Cards -->
    <div class="col-md-3 col-sm-6">
        <div class="panel widget bg-primary" style="border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
            <div class="row row-table">
                <div class="col-xs-4 text-center pv-lg" style="background: rgba(0,0,0,0.1);">
                    <em class="fa fa-users fa-3x"></em>
                </div>
                <div class="col-xs-8 pv-lg">
                    <div class="h2 m0 text-bold"><?= $count_all ?></div>
                    <div class="text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">Total Employees</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="panel widget bg-warning" style="border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); background-color: #f59e0b !important;">
            <div class="row row-table">
                <div class="col-xs-4 text-center pv-lg" style="background: rgba(0,0,0,0.1);">
                    <em class="fa fa-clock-o fa-3x"></em>
                </div>
                <div class="col-xs-8 pv-lg">
                    <div class="h2 m0 text-bold"><?= $count_pending ?></div>
                    <div class="text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">Pending Approval</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="panel widget bg-success" style="border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); background-color: #10b981 !important;">
            <div class="row row-table">
                <div class="col-xs-4 text-center pv-lg" style="background: rgba(0,0,0,0.1);">
                    <em class="fa fa-check-circle fa-3x"></em>
                </div>
                <div class="col-xs-8 pv-lg">
                    <div class="h2 m0 text-bold"><?= $count_approved ?></div>
                    <div class="text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">Approved / Verified</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3 col-sm-6">
        <div class="panel widget bg-danger" style="border-radius: 8px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); background-color: #ef4444 !important;">
            <div class="row row-table">
                <div class="col-xs-4 text-center pv-lg" style="background: rgba(0,0,0,0.1);">
                    <em class="fa fa-exclamation-triangle fa-3x"></em>
                </div>
                <div class="col-xs-8 pv-lg">
                    <div class="h2 m0 text-bold"><?= $count_rejected ?></div>
                    <div class="text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">Rejected / Changes Req.</div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    .emp-app-filter-bar {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 6px;
    }
    .emp-app-filter-bar a.btn.emp-filter-btn {
        padding: 5px 12px !important;
        font-size: 12px !important;
        font-weight: 600 !important;
        border-radius: 6px !important;
        line-height: 1.4 !important;
        text-decoration: none !important;
        display: inline-flex;
        align-items: center;
        gap: 5px;
    }
    .emp-app-filter-bar a.btn.emp-filter-btn.btn-default {
        background-color: #ffffff !important;
        color: #1e293b !important;
        border: 1px solid #cbd5e1 !important;
    }
    .emp-app-filter-bar a.btn.emp-filter-btn.btn-default:hover,
    .emp-app-filter-bar a.btn.emp-filter-btn.btn-default:focus {
        background-color: #e2e8f0 !important;
        color: #0f172a !important;
        border-color: #94a3b8 !important;
    }
    .emp-app-filter-bar a.btn.emp-filter-btn.btn-warning {
        background-color: #b45309 !important;
        color: #ffffff !important;
        border: 1px solid #92400e !important;
    }
    .emp-app-filter-bar a.btn.emp-filter-btn.is-active {
        box-shadow: 0 0 0 2px rgba(255, 255, 255, 0.35) !important;
    }
    .emp-search-filter-box {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 16px 20px 10px 20px;
    }
    .emp-search-filter-box label {
        display: block;
        font-size: 11.5px;
        font-weight: 700;
        color: #475569;
        text-transform: uppercase;
        letter-spacing: 0.3px;
        margin-bottom: 4px;
    }
    .emp-pagination-bar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 10px;
        padding: 14px 20px;
        background: #f8fafc;
        border-top: 1px solid #e2e8f0;
        border-bottom-left-radius: 8px;
        border-bottom-right-radius: 8px;
    }
    .emp-pagination-bar .pagination {
        margin: 0;
    }
</style>

<?php
$filters = isset($filters) ? $filters : array('status' => $filter ?? 'all', 'search' => '', 'department_id' => 0, 'designation_id' => 0, 'account_status' => 'all');
$pagination = isset($pagination) ? $pagination : array('page' => 1, 'per_page' => 25, 'total_filtered' => count($all_employees ?? array()), 'total_pages' => 1, 'offset' => 0, 'showing_from' => !empty($all_employees) ? 1 : 0, 'showing_to' => count($all_employees ?? array()));

$buildEmpUrl = function ($overrides = array()) use ($filters, $pagination) {
    $params = array(
        'status'         => $filters['status'] ?? 'all',
        'search'         => $filters['search'] ?? '',
        'department_id'  => !empty($filters['department_id']) ? (int)$filters['department_id'] : '',
        'designation_id' => !empty($filters['designation_id']) ? (int)$filters['designation_id'] : '',
        'account_status' => $filters['account_status'] ?? 'all',
        'per_page'       => (int)($pagination['per_page'] ?? 25),
        'page'           => (int)($pagination['page'] ?? 1),
    );
    foreach ($overrides as $k => $v) {
        $params[$k] = $v;
    }
    $clean = array();
    foreach ($params as $k => $v) {
        if ($v === '' || $v === null) {
            continue;
        }
        if ($k === 'account_status' && $v === 'all') {
            continue;
        }
        if ($k === 'page' && (int)$v <= 1 && empty($overrides['force_page'])) {
            continue;
        }
        $clean[$k] = $v;
    }
    unset($clean['force_page']);
    $qs = http_build_query($clean);
    return base_url('admin/employment_applications') . (!empty($qs) ? '?' . $qs : '');
};
$has_active_filters = (
    ($filters['status'] ?? 'all') !== 'all' ||
    !empty($filters['search']) ||
    !empty($filters['department_id']) ||
    !empty($filters['designation_id']) ||
    ($filters['account_status'] ?? 'all') !== 'all'
);
?>

<div class="panel panel-custom" style="border-radius: 8px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
    <div class="panel-heading" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; padding: 15px 20px;">
        <div class="panel-title" style="margin: 0; font-size: 16px; font-weight: 700;">
            <i class="fa fa-id-card-o text-info" style="margin-right: 8px;"></i> Employee Employment Application &amp; KYC Verification
            <span class="text-muted" style="font-size: 12px; font-weight: 500; margin-left: 8px;">
                (<?= (int)$pagination['total_filtered'] ?> matching)
            </span>
        </div>
        <div class="emp-app-filter-bar" role="navigation" aria-label="Employment application status filter">
            <a href="<?= $buildEmpUrl(array('status' => 'all', 'page' => 1)) ?>" <?= ($filter == 'all') ? 'aria-current="page"' : '' ?> class="btn btn-xs emp-filter-btn <?= ($filter == 'all') ? 'btn-primary is-active' : 'btn-default' ?>">All (<?= (int)$count_all ?>)</a>
            <a href="<?= $buildEmpUrl(array('status' => 'pending', 'page' => 1)) ?>" <?= ($filter == 'pending') ? 'aria-current="page"' : '' ?> class="btn btn-xs emp-filter-btn <?= ($filter == 'pending') ? 'btn-warning is-active' : 'btn-default' ?>">Pending (<?= (int)$count_pending ?>)</a>
            <a href="<?= $buildEmpUrl(array('status' => 'approved', 'page' => 1)) ?>" <?= ($filter == 'approved') ? 'aria-current="page"' : '' ?> class="btn btn-xs emp-filter-btn <?= ($filter == 'approved') ? 'btn-success is-active' : 'btn-default' ?>">Approved (<?= (int)$count_approved ?>)</a>
            <a href="<?= $buildEmpUrl(array('status' => 'rejected', 'page' => 1)) ?>" <?= ($filter == 'rejected') ? 'aria-current="page"' : '' ?> class="btn btn-xs emp-filter-btn <?= ($filter == 'rejected') ? 'btn-danger is-active' : 'btn-default' ?>">Rejected (<?= (int)$count_rejected ?>)</a>
            <a href="<?= $buildEmpUrl(array('status' => 'draft', 'page' => 1)) ?>" <?= ($filter == 'draft') ? 'aria-current="page"' : '' ?> class="btn btn-xs emp-filter-btn <?= ($filter == 'draft') ? 'btn-info is-active' : 'btn-default' ?>">Draft (<?= (int)($count_draft ?? 0) ?>)</a>
            <a href="<?= $buildEmpUrl(array('status' => 'not_submitted', 'page' => 1)) ?>" <?= ($filter == 'not_submitted') ? 'aria-current="page"' : '' ?> class="btn btn-xs emp-filter-btn <?= ($filter == 'not_submitted') ? 'btn-primary is-active' : 'btn-default' ?>">Not Submitted (<?= (int)($count_not_submitted ?? 0) ?>)</a>
        </div>
    </div>

    <!-- Search Bar & Filter Controls -->
    <div class="emp-search-filter-box">
        <form method="get" action="<?= base_url('admin/employment_applications') ?>" id="emp_app_filter_form">
            <input type="hidden" name="page" value="1">
            <div class="row">
                <div class="col-md-3 col-sm-6 form-group" style="margin-bottom: 10px;">
                    <label for="emp_search"><i class="fa fa-search text-primary"></i> Search Employee</label>
                    <input type="text" id="emp_search" name="search" class="form-control input-sm" value="<?= html_escape($filters['search']) ?>" placeholder="Name, Emp ID, Mobile, Email, Aadhaar, PAN...">
                </div>

                <div class="col-md-2 col-sm-6 form-group" style="margin-bottom: 10px;">
                    <label for="emp_status_filter"><i class="fa fa-tag text-primary"></i> KYC Status</label>
                    <select id="emp_status_filter" name="status" class="form-control input-sm">
                        <option value="all" <?= ($filters['status'] === 'all') ? 'selected' : '' ?>>All Statuses</option>
                        <option value="pending" <?= ($filters['status'] === 'pending') ? 'selected' : '' ?>>Pending HR Review (<?= (int)$count_pending ?>)</option>
                        <option value="approved" <?= ($filters['status'] === 'approved') ? 'selected' : '' ?>>Approved &amp; Verified (<?= (int)$count_approved ?>)</option>
                        <option value="rejected" <?= ($filters['status'] === 'rejected') ? 'selected' : '' ?>>Rejected / Needs Fix (<?= (int)$count_rejected ?>)</option>
                        <option value="draft" <?= ($filters['status'] === 'draft') ? 'selected' : '' ?>>Incomplete Draft (<?= (int)($count_draft ?? 0) ?>)</option>
                        <option value="not_submitted" <?= ($filters['status'] === 'not_submitted') ? 'selected' : '' ?>>Not Submitted (<?= (int)($count_not_submitted ?? 0) ?>)</option>
                    </select>
                </div>

                <div class="col-md-2 col-sm-6 form-group" style="margin-bottom: 10px;">
                    <label for="emp_dept_filter"><i class="fa fa-building text-primary"></i> Department</label>
                    <select id="emp_dept_filter" name="department_id" class="form-control input-sm select_box" style="width: 100%;">
                        <option value="">All Departments</option>
                        <?php if (!empty($departments)): foreach ($departments as $dept): ?>
                            <option value="<?= (int)$dept->departments_id ?>" <?= ((int)$filters['department_id'] === (int)$dept->departments_id) ? 'selected' : '' ?>>
                                <?= html_escape($dept->deptname) ?>
                            </option>
                        <?php endforeach; endif; ?>
                    </select>
                </div>

                <div class="col-md-2 col-sm-6 form-group" style="margin-bottom: 10px;">
                    <label for="emp_desg_filter"><i class="fa fa-briefcase text-primary"></i> Designation</label>
                    <select id="emp_desg_filter" name="designation_id" class="form-control input-sm select_box" style="width: 100%;">
                        <option value="">All Designations</option>
                        <?php if (!empty($designations)): foreach ($designations as $desg): ?>
                            <option value="<?= (int)$desg->designations_id ?>" <?= ((int)$filters['designation_id'] === (int)$desg->designations_id) ? 'selected' : '' ?>>
                                <?= html_escape($desg->designations) ?><?= !empty($desg->deptname) ? ' (' . html_escape($desg->deptname) . ')' : '' ?>
                            </option>
                        <?php endforeach; endif; ?>
                    </select>
                </div>

                <div class="col-md-3 col-sm-12 form-group" style="margin-bottom: 10px;">
                    <div class="row">
                        <div class="col-xs-6">
                            <label for="emp_acc_status">Staff Status</label>
                            <select id="emp_acc_status" name="account_status" class="form-control input-sm">
                                <option value="all" <?= ($filters['account_status'] === 'all') ? 'selected' : '' ?>>All</option>
                                <option value="active" <?= ($filters['account_status'] === 'active') ? 'selected' : '' ?>>Active</option>
                                <option value="inactive" <?= ($filters['account_status'] === 'inactive') ? 'selected' : '' ?>>Inactive</option>
                            </select>
                        </div>
                        <div class="col-xs-6">
                            <label for="emp_per_page">Per Page</label>
                            <select id="emp_per_page" name="per_page" class="form-control input-sm" onchange="this.form.submit();">
                                <?php foreach (array(10, 25, 50, 100) as $pp): ?>
                                    <option value="<?= $pp ?>" <?= ((int)$pagination['per_page'] === $pp) ? 'selected' : '' ?>><?= $pp ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-xs-12" style="margin-top: 8px; display: flex; gap: 6px; align-items: center;">
                            <button type="submit" class="btn btn-sm btn-primary" style="font-weight: 600;">
                                <i class="fa fa-filter"></i> Apply Filter
                            </button>
                            <a href="<?= base_url('admin/employment_applications') ?>" class="btn btn-sm btn-default" title="Reset all filters">
                                <i class="fa fa-refresh"></i> Reset
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div class="panel-body" style="padding: 0;">
        <div class="table-responsive">
            <table class="table table-striped table-hover" id="employment_applications_table" style="margin-bottom: 0;">
                <thead>
                    <tr style="background: #f8fafc; color: #475569; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px;">
                        <th style="width: 45px;" class="text-center">#</th>
                        <th style="width: 50px;">Photo</th>
                        <th>Employee Details</th>
                        <th>Designation / Dept</th>
                        <th>Aadhaar &amp; PAN</th>
                        <th>Experience</th>
                        <th>Status</th>
                        <th>Submitted / Updated</th>
                        <th style="text-align: right; width: 140px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($all_employees)):
                        $row_sn = (int)$pagination['offset'] + 1;
                        foreach ($all_employees as $emp):
                            $status = $emp->app_status ?? 'not_submitted';
                            $avatar_url = !empty($emp->avatar) ? base_url($emp->avatar) : base_url('assets/img/user/default_avatar.jpg');
                    ?>
                    <tr style="vertical-align: middle;">
                        <td class="text-center text-muted" style="font-size: 12px; font-weight: 600;"><?= $row_sn++ ?></td>
                        <td>
                            <img src="<?= $avatar_url ?>" alt="Avatar" style="width: 38px; height: 38px; border-radius: 50%; object-fit: cover; border: 2px solid #e2e8f0;">
                        </td>
                        <td>
                            <div style="font-weight: 700; color: #0f172a; font-size: 13px;">
                                <a href="<?= base_url('admin/employment_applications/view/' . $emp->user_id) ?>" style="color: #0284c7;">
                                    <?= html_escape($emp->fullname ?: $emp->username) ?>
                                </a>
                            </div>
                            <div style="font-size: 11px; color: #64748b;">
                                <?php if (!empty($emp->employment_id)): ?>
                                    <span class="badge" style="background: #e2e8f0; color: #334155; font-weight: 600;"><?= html_escape($emp->employment_id) ?></span> &bull; 
                                <?php endif; ?>
                                <i class="fa fa-phone"></i> <?= html_escape($emp->mobile ?: 'N/A') ?>
                            </div>
                        </td>
                        <td>
                            <div style="font-weight: 600; color: #334155; font-size: 12px;"><?= html_escape($emp->designations ?: 'Staff') ?></div>
                            <div style="font-size: 11px; color: #64748b;"><?= html_escape($emp->deptname ?: 'HC Interior') ?></div>
                        </td>
                        <td>
                            <div style="font-size: 11px;">
                                <strong>UID:</strong> <?= !empty($emp->aadhaar_no) ? html_escape($emp->aadhaar_no) : '<span class="text-muted">Not filled</span>' ?><br>
                                <strong>PAN:</strong> <?= !empty($emp->pan_no) ? html_escape($emp->pan_no) : '<span class="text-muted">Not filled</span>' ?>
                            </div>
                        </td>
                        <td>
                            <span style="font-size: 12px; font-weight: 600; color: #334155;">
                                <?= !empty($emp->total_experience_years) ? html_escape($emp->total_experience_years) . ' yrs' : 'Fresher' ?>
                            </span>
                        </td>
                        <td>
                            <?php if ($status === 'approved'): ?>
                                <span class="label label-success" style="font-size: 11px; padding: 4px 8px; border-radius: 12px;">
                                    <i class="fa fa-check"></i> Approved & Verified
                                </span>
                            <?php elseif ($status === 'submitted'): ?>
                                <span class="label label-warning" style="font-size: 11px; padding: 4px 8px; border-radius: 12px; background: #f59e0b;">
                                    <i class="fa fa-clock-o"></i> Pending HR Review
                                </span>
                            <?php elseif ($status === 'rejected'): ?>
                                <span class="label label-danger" style="font-size: 11px; padding: 4px 8px; border-radius: 12px;">
                                    <i class="fa fa-times"></i> Rejected / Needs Fix
                                </span>
                            <?php elseif ($status === 'draft'): ?>
                                <span class="label label-default" style="font-size: 11px; padding: 4px 8px; border-radius: 12px;">
                                    <i class="fa fa-pencil"></i> Incomplete Draft
                                </span>
                            <?php else: ?>
                                <span class="label label-default" style="font-size: 11px; padding: 4px 8px; border-radius: 12px; opacity: 0.6;">
                                    Not Submitted
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span style="font-size: 11px; color: #64748b;">
                                <?= !empty($emp->app_updated_at) ? date('d M Y, h:i A', strtotime($emp->app_updated_at)) : '-' ?>
                            </span>
                        </td>
                        <td style="text-align: right; white-space: nowrap;">
                            <a href="<?= base_url('admin/employment_applications/view/' . $emp->user_id) ?>" class="btn btn-xs btn-info" title="View Full Application Form" style="border-radius: 4px;">
                                <i class="fa fa-eye"></i> View
                            </a>
                            <a href="<?= base_url('admin/employment_applications/edit/' . $emp->user_id) ?>" class="btn btn-xs btn-primary" title="Edit Form" style="border-radius: 4px;">
                                <i class="fa fa-pencil"></i> Edit
                            </a>
                            <?php if ($status === 'submitted' || $status === 'draft'): ?>
                                <a href="<?= base_url('admin/employment_applications/approve/' . $emp->user_id) ?>" class="btn btn-xs btn-success" title="Quick Approve & Verify" onclick="return confirm('Kya aap is application ko verify aur approve karna chahte hain?');" style="border-radius: 4px;">
                                    <i class="fa fa-check"></i>
                                </a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; else: ?>
                    <tr>
                        <td colspan="9" class="text-center pv-lg text-muted" style="padding: 32px;">
                            <i class="fa fa-info-circle fa-lg"></i> No employee applications found<?= $has_active_filters ? ' matching your search/filter criteria.' : '.' ?>
                            <?php if ($has_active_filters): ?>
                                <div style="margin-top: 10px;">
                                    <a href="<?= base_url('admin/employment_applications') ?>" class="btn btn-xs btn-primary">Clear Filters</a>
                                </div>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Pagination Bar -->
    <div class="emp-pagination-bar">
        <div style="font-size: 12.5px; color: #475569;">
            Showing <strong><?= (int)$pagination['showing_from'] ?></strong> to <strong><?= (int)$pagination['showing_to'] ?></strong>
            of <strong><?= (int)$pagination['total_filtered'] ?></strong> entries
            <?php if ($has_active_filters): ?>
                <span class="text-muted">(filtered from <?= (int)$count_all ?> total staff)</span>
            <?php endif; ?>
        </div>

        <?php if ((int)$pagination['total_pages'] > 1):
            $curr_p = (int)$pagination['page'];
            $last_p = (int)$pagination['total_pages'];
            $start_p = max(1, $curr_p - 2);
            $end_p = min($last_p, $curr_p + 2);
        ?>
            <nav aria-label="Employee applications pagination">
                <ul class="pagination pagination-sm">
                    <li class="<?= ($curr_p <= 1) ? 'disabled' : '' ?>">
                        <a href="<?= ($curr_p > 1) ? $buildEmpUrl(array('page' => $curr_p - 1)) : '#' ?>" aria-label="Previous">&laquo; Prev</a>
                    </li>
                    <?php if ($start_p > 1): ?>
                        <li><a href="<?= $buildEmpUrl(array('page' => 1)) ?>">1</a></li>
                        <?php if ($start_p > 2): ?>
                            <li class="disabled"><span>...</span></li>
                        <?php endif; ?>
                    <?php endif; ?>

                    <?php for ($p = $start_p; $p <= $end_p; $p++): ?>
                        <li class="<?= ($p === $curr_p) ? 'active' : '' ?>">
                            <a href="<?= $buildEmpUrl(array('page' => $p)) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>

                    <?php if ($end_p < $last_p): ?>
                        <?php if ($end_p < $last_p - 1): ?>
                            <li class="disabled"><span>...</span></li>
                        <?php endif; ?>
                        <li><a href="<?= $buildEmpUrl(array('page' => $last_p)) ?>"><?= $last_p ?></a></li>
                    <?php endif; ?>

                    <li class="<?= ($curr_p >= $last_p) ? 'disabled' : '' ?>">
                        <a href="<?= ($curr_p < $last_p) ? $buildEmpUrl(array('page' => $curr_p + 1)) : '#' ?>" aria-label="Next">Next &raquo;</a>
                    </li>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>
