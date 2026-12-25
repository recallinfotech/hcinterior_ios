<style>
/* Operation Permission Matrix Custom Styles */
.matrix-card {
    border-radius: 10px;
    box-shadow: 0 4px 18px rgba(15, 23, 42, 0.06);
    border: 1px solid #cbd5e1;
    background: #ffffff;
    margin-bottom: 24px;
    overflow: hidden;
}
.matrix-header {
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    color: #ffffff;
    padding: 14px 18px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}
.matrix-title {
    margin: 0;
    font-size: 16px;
    font-weight: 700;
    color: #ffffff;
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}
.matrix-title .matrix-count-pill {
    background-color: #2563eb;
    color: #ffffff;
    font-size: 11.5px;
    padding: 4px 11px;
    font-weight: 600;
    border-radius: 999px;
}
.matrix-header-actions {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}
.matrix-filter-bar {
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    padding: 10px 18px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
}
.matrix-filter-left {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
    flex: 1 1 auto;
    min-width: 0;
}
.matrix-filter-right {
    display: flex;
    align-items: center;
    flex-wrap: wrap;
    gap: 8px;
}
.matrix-filter-bar .matrix-select-wrap {
    flex: 0 1 280px;
    min-width: 210px;
}
.matrix-filter-bar .form-control#matrix_module_filter {
    height: 36px !important;
    width: 100% !important;
    padding: 6px 12px !important;
    border-radius: 7px !important;
    border: 1px solid #cbd5e1 !important;
    background-color: #ffffff !important;
    color: #0f172a !important;
    font-size: 13px !important;
    font-weight: 500 !important;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04) !important;
}
.matrix-filter-bar .form-control#matrix_module_filter option {
    background-color: #ffffff !important;
    color: #0f172a !important;
    font-size: 13px;
}
.matrix-search-wrap {
    position: relative;
    flex: 1 1 240px;
    max-width: 320px;
    min-width: 200px;
}
.matrix-search-wrap .matrix-search-icon {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #64748b;
    font-size: 13px;
    pointer-events: none;
    z-index: 2;
}
.matrix-filter-bar .form-control#matrix_permission_search {
    height: 36px !important;
    width: 100% !important;
    padding: 6px 32px 6px 34px !important;
    border-radius: 7px !important;
    border: 1px solid #cbd5e1 !important;
    background-color: #ffffff !important;
    color: #0f172a !important;
    font-size: 13px !important;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04) !important;
}
.matrix-filter-bar .form-control#matrix_permission_search::placeholder {
    color: #94a3b8 !important;
    opacity: 1;
}
.matrix-search-wrap .matrix-search-clear {
    position: absolute;
    right: 6px;
    top: 50%;
    transform: translateY(-50%);
    width: 22px;
    height: 22px;
    border: none;
    border-radius: 50%;
    background: #e2e8f0;
    color: #334155;
    font-size: 12px;
    line-height: 1;
    display: none;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    z-index: 2;
    padding: 0;
}
.matrix-search-wrap .matrix-search-clear:hover {
    background: #cbd5e1;
    color: #0f172a;
}
.matrix-filter-bar .form-control#matrix_module_filter:focus,
.matrix-filter-bar .form-control#matrix_permission_search:focus {
    border-color: #2563eb !important;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.16) !important;
    outline: none !important;
}
.matrix-toolbar-btn {
    height: 34px !important;
    font-size: 12.5px !important;
    font-weight: 600 !important;
    border-radius: 7px !important;
    padding: 0 12px !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px;
}
.matrix-scroll-btn-group .btn {
    height: 34px !important;
    font-size: 12.5px !important;
    font-weight: 600 !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 5px;
    padding: 0 11px !important;
}
.matrix-scroll-btn-group .btn:first-child {
    border-radius: 7px 0 0 7px !important;
}
.matrix-scroll-btn-group .btn:last-child {
    border-radius: 0 7px 7px 0 !important;
}
.matrix-scroll-btn-group .btn + .btn {
    border-radius: 0 !important;
}
.matrix-scroll-btn-group .btn:last-child {
    border-radius: 0 7px 7px 0 !important;
}

/* Outer Wrapper for Table & Floating Arrows */
.matrix-outer-wrapper {
    position: relative;
    padding: 14px 16px 16px;
    background: #ffffff;
}

/* Floating Navigation Arrows */
.matrix-float-arrow {
    position: absolute;
    top: 52%;
    transform: translateY(-50%);
    z-index: 45;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: rgba(15, 23, 42, 0.86);
    color: #ffffff;
    border: 2px solid #ffffff;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.22);
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    opacity: 0.78;
    transition: all 0.2s ease;
    padding: 0;
}
.matrix-float-arrow:hover {
    opacity: 1;
    background: #2563eb;
    transform: translateY(-50%) scale(1.08);
    color: #ffffff;
}
.matrix-float-arrow.arrow-left {
    left: 288px;
}
.matrix-float-arrow.arrow-right {
    right: 24px;
}
.matrix-float-arrow:disabled,
.matrix-float-arrow.disabled {
    opacity: 0 !important;
    cursor: default;
    pointer-events: none;
}

/* Table Container with Custom Visible Scrollbar & Vertical Height Limit */
.matrix-table-container {
    overflow-x: auto;
    overflow-y: auto;
    max-height: calc(100vh - 255px);
    min-height: 460px;
    border: 1px solid #cbd5e1;
    border-radius: 8px;
    position: relative;
    background: #ffffff;
    scrollbar-width: thin;
    scrollbar-color: #94a3b8 #f1f5f9;
}
.matrix-table-container:focus-visible {
    outline: 2px solid #2563eb;
    outline-offset: 2px;
}
.matrix-table-container.matrix-full-height {
    max-height: none !important;
}
.matrix-table-container::-webkit-scrollbar {
    width: 9px;
    height: 9px;
}
.matrix-table-container::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 6px;
}
.matrix-table-container::-webkit-scrollbar-thumb {
    background: #94a3b8;
    border-radius: 6px;
}
.matrix-table-container::-webkit-scrollbar-thumb:hover {
    background: #64748b;
}

/* Top Synchronized Scrollbar */
.matrix-top-scroll-wrapper {
    overflow-x: auto;
    overflow-y: hidden;
    height: 9px;
    margin-bottom: 8px;
    border-radius: 4px;
    background: #f8fafc;
    scrollbar-width: thin;
    scrollbar-color: #94a3b8 #f1f5f9;
}
.matrix-top-scroll-wrapper::-webkit-scrollbar {
    height: 9px;
}
.matrix-top-scroll-wrapper::-webkit-scrollbar-track {
    background: #f1f5f9;
    border-radius: 4px;
}
.matrix-top-scroll-wrapper::-webkit-scrollbar-thumb {
    background: #94a3b8;
    border-radius: 4px;
}
.matrix-top-scroll-dummy {
    height: 9px;
}

/* Table Styling (higher specificity than global htmlheader.php .table rules) */
.matrix-card .table.matrix-table {
    margin-bottom: 0 !important;
    border-collapse: separate;
    border-spacing: 0;
    width: 100%;
    border: none !important;
}

/* Frozen Header Row (Sticky Top) */
.matrix-card .table.matrix-table > thead > tr > th {
    position: sticky;
    top: 0;
    z-index: 20;
    background-color: #1e293b !important;
    color: #f8fafc !important;
    font-size: 11px !important;
    font-weight: 700 !important;
    letter-spacing: 0.4px !important;
    text-transform: uppercase !important;
    text-align: center !important;
    vertical-align: middle !important;
    padding: 11px 8px !important;
    border-top: none !important;
    border-bottom: 2px solid #0f172a !important;
    border-right: 1px solid #334155 !important;
    white-space: normal;
    min-width: 106px;
    max-width: 132px;
    line-height: 1.3;
    box-shadow: 0 3px 6px -2px rgba(15, 23, 42, 0.25);
}

/* Sticky First Column (Permission Name) */
.matrix-card .table.matrix-table > thead > tr > th:first-child,
.matrix-card .table.matrix-table > tbody > tr > td:first-child {
    position: sticky;
    left: 0;
    width: 276px;
    min-width: 276px;
    max-width: 276px;
    text-align: left !important;
}
.matrix-card .table.matrix-table > tbody > tr > td:first-child {
    z-index: 10;
    box-shadow: 4px 0 8px -3px rgba(15, 23, 42, 0.12);
    border-right: 2px solid #cbd5e1 !important;
}

/* Top-Left Cell: Permission Name Header */
.matrix-card .table.matrix-table > thead > tr > th:first-child {
    position: sticky;
    top: 0;
    left: 0;
    background-color: #0f172a !important;
    color: #38bdf8 !important;
    z-index: 35 !important;
    font-size: 12px !important;
    padding: 11px 14px !important;
    border-right: 2px solid #334155 !important;
    box-shadow: 4px 4px 8px -2px rgba(15, 23, 42, 0.35);
}
.matrix-card .table.matrix-table > tbody > tr.permission-row > td:first-child {
    background-color: #ffffff !important;
    padding: 9px 14px !important;
}
.matrix-card .table.matrix-table > tbody > tr.permission-row:nth-child(even) > td:first-child {
    background-color: #f8fafc !important;
}
.matrix-card .table.matrix-table > tbody > tr.permission-row:hover > td:first-child {
    background-color: #eff6ff !important;
}

/* Table Body Cells */
.matrix-card .table.matrix-table > tbody > tr.permission-row > td {
    vertical-align: middle !important;
    text-align: center !important;
    padding: 9px 6px !important;
    border-bottom: 1px solid #e2e8f0 !important;
    border-right: 1px solid #e2e8f0 !important;
    background-color: #ffffff !important;
    transition: background-color 0.15s ease;
}
.matrix-card .table.matrix-table > tbody > tr.permission-row:nth-child(even) > td {
    background-color: #f8fafc !important;
}
.matrix-card .table.matrix-table > tbody > tr.permission-row:hover > td {
    background-color: #eff6ff !important;
}
.matrix-card .table.matrix-table > tbody > tr.permission-row.permission-row-highlight > td {
    background-color: #fef3c7 !important;
}
.matrix-perm-label {
    display: block;
    color: #0f172a;
    font-size: 13px;
    font-weight: 600;
    line-height: 1.3;
    overflow-wrap: break-word;
}
.matrix-perm-key {
    display: block;
    margin-top: 2px;
    font-size: 11px;
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
    color: #64748b;
    overflow-wrap: anywhere;
}

/* Module Group Header Row */
.matrix-card .table.matrix-table > tbody > tr.matrix-group-row > td {
    background: #eff6ff !important;
    border-top: 1px solid #bfdbfe !important;
    border-bottom: 1px solid #bfdbfe !important;
    border-right: none !important;
    padding: 9px 14px !important;
    text-align: left !important;
    cursor: pointer;
    user-select: none;
}
.matrix-card .table.matrix-table > tbody > tr.matrix-group-row:hover > td {
    background: #dbeafe !important;
}
.matrix-card .table.matrix-table > tbody > tr.matrix-group-row > td:first-child {
    position: sticky;
    left: 0;
    z-index: 15 !important;
    background: #dbeafe !important;
    border-left: 4px solid #2563eb !important;
    border-right: 2px solid #93c5fd !important;
    box-shadow: 4px 0 8px -3px rgba(37, 99, 235, 0.18);
}
.matrix-group-title {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    color: #0f172a;
    font-size: 12.5px;
    font-weight: 700;
}
.matrix-group-name {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    min-width: 0;
    line-height: 1.3;
}
.matrix-group-badge {
    background: #1e3a8a;
    color: #ffffff;
    font-size: 10.5px;
    font-weight: 600;
    padding: 2px 8px;
    border-radius: 999px;
    flex-shrink: 0;
}
.matrix-group-toggle-icon {
    color: #1e40af;
    font-size: 12px;
    transition: transform 0.15s ease;
    flex-shrink: 0;
}
.matrix-group-row.collapsed .matrix-group-toggle-icon {
    transform: rotate(-90deg);
}

/* Checkbox Styling */
.matrix-checkbox {
    width: 18px;
    height: 18px;
    cursor: pointer;
    margin: 0 !important;
    vertical-align: middle;
    accent-color: #2563eb;
    transition: transform 0.1s ease;
}
.matrix-checkbox:hover:not(:disabled) {
    transform: scale(1.14);
}
.matrix-checkbox:focus-visible {
    outline: 2px solid #2563eb;
    outline-offset: 2px;
}

/* Floating Toast Alert Notification */
#matrix_toast_alert {
    position: fixed;
    top: 75px;
    right: 25px;
    z-index: 999999;
    min-width: 290px;
    max-width: 380px;
    padding: 12px 18px;
    border-radius: 8px;
    box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
    display: none;
    align-items: center;
    font-size: 13px;
    font-weight: 600;
    transition: all 0.3s ease;
}
#matrix_toast_alert.toast-success {
    background-color: #10b981;
    color: #ffffff;
    border-left: 5px solid #047857;
}
#matrix_toast_alert.toast-error {
    background-color: #ef4444;
    color: #ffffff;
    border-left: 5px solid #b91c1c;
}
</style>

<div style="width: 100%; margin-top: 8px;">
    <!-- Floating Toast Alert Notification -->
    <div id="matrix_toast_alert" role="status" aria-live="polite">
        <i id="matrix_toast_icon" class="fa fa-check-circle" style="font-size: 18px; margin-right: 8px;"></i>
        <span id="matrix_toast_text">Permission Updated</span>
    </div>

    <div class="matrix-card">

                <!-- Panel Header with Action & Scroll Controls -->
                <div class="matrix-header">
                    <div class="matrix-title">
                        <i class="fa fa-shield" style="color: #38bdf8; font-size: 18px;"></i>
                        <span>Operation Permission Matrix</span>
                        <span class="badge matrix-count-pill">
                            <?= count($roles) ?> Roles &bull; <span id="matrix_perm_count"><?= count($permissions) ?></span> Permissions
                        </span>
                    </div>

                    <div class="matrix-header-actions">
                        <!-- Left / Right Scroll Navigation Buttons -->
                        <div class="btn-group btn-group-sm matrix-scroll-btn-group">
                            <button type="button" class="btn btn-default" id="btn_scroll_start" title="Scroll to First Column" style="background: #ffffff; color: #0f172a; border-color: #cbd5e1;">
                                <i class="fa fa-angle-double-left"></i>
                            </button>
                            <button type="button" class="btn btn-primary" id="btn_scroll_left" title="Scroll Left (Previous Roles)">
                                <i class="fa fa-chevron-left"></i> Scroll Left
                            </button>
                            <button type="button" class="btn btn-primary" id="btn_scroll_right" title="Scroll Right (Next Roles)">
                                Scroll Right <i class="fa fa-chevron-right"></i>
                            </button>
                            <button type="button" class="btn btn-default" id="btn_scroll_end" title="Scroll to Last Column (Site Dispatcher)" style="background: #ffffff; color: #0f172a; border-color: #cbd5e1;">
                                <i class="fa fa-angle-double-right"></i>
                            </button>
                        </div>

                        <!-- Toggle Fit Screen / Full Height View -->
                        <button type="button" class="btn btn-default btn-sm matrix-toolbar-btn" id="btn_toggle_height" title="Toggle Full Height / Fit Screen View" style="background: #ffffff; color: #0f172a; border-color: #cbd5e1;">
                            <i class="fa fa-arrows-v"></i> <span id="toggle_height_text">Full View</span>
                        </button>
                    </div>
                </div>

                <!-- High-Contrast Filter & Search Toolbar -->
                <search class="matrix-filter-bar" aria-label="Filter permissions">
                    <div class="matrix-filter-left">
                        <div class="matrix-select-wrap">
                            <label for="matrix_module_filter" class="sr-only">Filter by module group</label>
                            <select id="matrix_module_filter" class="form-control input-sm">
                                <option value="">All Modules (<?= count($permission_groups) ?>)</option>
                                <?php foreach ($permission_groups as $grp): ?>
                                    <option value="<?php echo html_escape($grp['key']); ?>">
                                        <?php echo html_escape($grp['label']); ?> (<?= count($grp['permissions']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="matrix-search-wrap">
                            <label for="matrix_permission_search" class="sr-only">Search permission or module</label>
                            <i class="fa fa-search matrix-search-icon" aria-hidden="true"></i>
                            <input type="search" id="matrix_permission_search" class="form-control input-sm" placeholder="Search permission or module..." autocomplete="off" spellcheck="false">
                            <button type="button" id="btn_clear_search" class="matrix-search-clear" title="Clear search" aria-label="Clear search">
                                <i class="fa fa-times" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>

                    <div class="matrix-filter-right">
                        <button type="button" class="btn btn-default btn-sm matrix-toolbar-btn" id="btn_toggle_groups" title="Collapse or Expand All Module Groups" style="background: #ffffff; color: #0f172a; border-color: #cbd5e1;">
                            <i class="fa fa-compress"></i> <span id="toggle_groups_text">Collapse All</span>
                        </button>
                    </div>
                </search>

                <!-- Matrix Outer Wrapper with Top Scrollbar and Table -->
                <div class="matrix-outer-wrapper">
                    
                    <!-- Top Synchronized Scrollbar -->
                    <div class="matrix-top-scroll-wrapper" id="matrix_top_scroll">
                        <div class="matrix-top-scroll-dummy" id="matrix_top_scroll_dummy"></div>
                    </div>

                    <!-- Floating Navigation Arrows -->
                    <button type="button" class="matrix-float-arrow arrow-left" id="btn_float_left" title="Scroll Left (Previous Roles)">
                        <i class="fa fa-chevron-left"></i>
                    </button>
                    <button type="button" class="matrix-float-arrow arrow-right" id="btn_float_right" title="Scroll Right (Next Roles)">
                        <i class="fa fa-chevron-right"></i>
                    </button>

                    <!-- Table Scroll Container -->
                    <div class="matrix-table-container" id="matrix_table_container" tabindex="0" role="region" aria-label="Operation Permission Matrix">
                        <table class="table table-bordered matrix-table" id="matrix_table">
                            <thead>
                                <tr>
                                    <th>Permission Name</th>
                                    <?php foreach ($roles as $role): ?>
                                        <th title="<?php echo html_escape($role->role_name); ?>">
                                            <?php echo html_escape($role->role_name); ?>
                                        </th>
                                    <?php endforeach; ?>
                                </tr>
                            </thead>
                            <tbody id="matrix_table_body">
                                <?php
                                    $groups_list = !empty($permission_groups) ? $permission_groups : [[
                                        'key'         => 'all',
                                        'label'       => 'All Permissions',
                                        'icon'        => 'fa-list',
                                        'permissions' => $permissions,
                                    ]];
                                    foreach ($groups_list as $grp):
                                        $grp_key = $grp['key'];
                                ?>
                                    <tr class="matrix-group-row" data-group="<?php echo html_escape($grp_key); ?>" title="Click to collapse/expand <?php echo html_escape($grp['label']); ?>">
                                        <td>
                                            <div class="matrix-group-title">
                                                <span class="matrix-group-name">
                                                    <i class="fa <?php echo html_escape($grp['icon']); ?>" style="color:#2563eb; flex-shrink:0;"></i>
                                                    <span><?php echo html_escape($grp['label']); ?></span>
                                                </span>
                                                <span style="display:flex; align-items:center; gap:6px; flex-shrink:0;">
                                                    <span class="matrix-group-badge"><?php echo count($grp['permissions']); ?></span>
                                                    <i class="fa fa-chevron-down matrix-group-toggle-icon"></i>
                                                </span>
                                            </div>
                                        </td>
                                        <td colspan="<?php echo count($roles); ?>"></td>
                                    </tr>
                                    <?php foreach ($grp['permissions'] as $perm): ?>
                                        <tr class="permission-row"
                                            data-group="<?php echo html_escape($grp_key); ?>"
                                            data-perm-name="<?php echo strtolower(html_escape($perm->permission_name . ' ' . $perm->permission_key . ' ' . $grp['label'])); ?>">
                                            <!-- Sticky Permission Title Column -->
                                            <td>
                                                <span class="matrix-perm-label"><?php echo html_escape($perm->permission_name); ?></span>
                                                <small class="matrix-perm-key"><?php echo html_escape($perm->permission_key); ?></small>
                                            </td>

                                            <!-- Roles Checkbox Columns -->
                                            <?php foreach ($roles as $role): ?>
                                                <?php 
                                                    $isChecked = isset($mapped[$role->id][$perm->id]); 
                                                ?>
                                                <td>
                                                    <input 
                                                        type="checkbox" 
                                                        class="permission-checkbox matrix-checkbox" 
                                                        data-role-id="<?php echo $role->id; ?>" 
                                                        data-perm-id="<?php echo $perm->id; ?>"
                                                        <?php echo $isChecked ? 'checked' : ''; ?>
                                                        title="<?php echo html_escape($role->role_name . ' - ' . $perm->permission_name); ?>"
                                                    >
                                                </td>
                                            <?php endforeach; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                                <tr id="matrix_no_results_row" style="display: none;">
                                    <td colspan="<?php echo count($roles) + 1; ?>" class="text-center text-muted" style="padding: 32px; font-size: 14px; background: #ffffff !important;">
                                        <i class="fa fa-info-circle fa-2x" style="color: #94a3b8; display: block; margin-bottom: 8px;"></i>
                                        No permissions matching your filter.
                                        <div style="margin-top: 10px;">
                                            <button type="button" id="btn_reset_filters" class="btn btn-primary btn-xs">
                                                <i class="fa fa-refresh"></i> Reset Filters
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Bottom Info / Helper Bar -->
                    <div style="margin-top: 10px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; color: #64748b; font-size: 12px;">
                        <div>
                            <i class="fa fa-info-circle text-info"></i> <strong>Tip:</strong> Use <strong>Scroll Left / Right</strong> buttons, drag the top/bottom scrollbar, or use <strong>Shift + Mouse Scroll</strong> to view all role columns.
                        </div>
                        <div id="matrix_scroll_indicator" style="font-weight: 600; color: #475569;">
                            Viewing Roles (Use buttons or scroll to view more)
                        </div>
                    </div>

                </div>
            </div>
        </div>

<!-- jQuery AJAX & Interactive Controls Script -->
<script type="text/javascript">
$(document).ready(function() {
    var $tableContainer = $('#matrix_table_container');
    var $topScrollWrapper = $('#matrix_top_scroll');
    var $topScrollDummy = $('#matrix_top_scroll_dummy');
    var $table = $('#matrix_table');

    // 1. Synchronize Top & Bottom Scrollbars
    function updateScrollbarWidths() {
        var tableWidth = $table.outerWidth();
        $topScrollDummy.width(tableWidth);
        updateArrowStates();
    }
    updateScrollbarWidths();
    $(window).on('resize', updateScrollbarWidths);

    var isSyncingTop = false;
    var isSyncingBottom = false;

    $topScrollWrapper.on('scroll', function() {
        if (!isSyncingTop) {
            isSyncingBottom = true;
            $tableContainer.scrollLeft($(this).scrollLeft());
        }
        isSyncingTop = false;
        updateArrowStates();
    });

    $tableContainer.on('scroll', function() {
        if (!isSyncingBottom) {
            isSyncingTop = true;
            $topScrollWrapper.scrollLeft($(this).scrollLeft());
        }
        isSyncingBottom = false;
        updateArrowStates();
    });

    // 2. Update Arrow & Indicator State
    function updateArrowStates() {
        var scrollLeft = $tableContainer.scrollLeft();
        var maxScroll = $table.outerWidth() - $tableContainer.outerWidth();

        if (scrollLeft <= 5) {
            $('#btn_scroll_left, #btn_scroll_start, #btn_float_left').prop('disabled', true).addClass('disabled');
        } else {
            $('#btn_scroll_left, #btn_scroll_start, #btn_float_left').prop('disabled', false).removeClass('disabled');
        }

        if (scrollLeft >= maxScroll - 5) {
            $('#btn_scroll_right, #btn_scroll_end, #btn_float_right').prop('disabled', true).addClass('disabled');
            $('#matrix_scroll_indicator').html('<span class="text-success"><i class="fa fa-check"></i> Reached End (All Roles Visible)</span>');
        } else {
            $('#btn_scroll_right, #btn_scroll_end, #btn_float_right').prop('disabled', false).removeClass('disabled');
            $('#matrix_scroll_indicator').text('Scroll right to view Site Dispatcher & more roles');
        }
    }
    updateArrowStates();

    // 3. Scroll Button Actions (Smooth Scroll by 350px)
    var scrollStep = 350;

    $('#btn_scroll_left, #btn_float_left').on('click', function(e) {
        e.preventDefault();
        var current = $tableContainer.scrollLeft();
        $tableContainer.animate({ scrollLeft: current - scrollStep }, 300);
    });

    $('#btn_scroll_right, #btn_float_right').on('click', function(e) {
        e.preventDefault();
        var current = $tableContainer.scrollLeft();
        $tableContainer.animate({ scrollLeft: current + scrollStep }, 300);
    });

    $('#btn_scroll_start').on('click', function(e) {
        e.preventDefault();
        $tableContainer.animate({ scrollLeft: 0 }, 400);
    });

    $('#btn_scroll_end').on('click', function(e) {
        e.preventDefault();
        var maxScroll = $table.outerWidth() - $tableContainer.outerWidth();
        $tableContainer.animate({ scrollLeft: maxScroll }, 400);
    });

    // 4. Live Search Filter, Module Filter & Collapse/Expand Groups
    var collapsedGroups = {};

    function applyMatrixFilters() {
        var rawQuery = $('#matrix_permission_search').val() || '';
        var query = rawQuery.toLowerCase().trim();
        var selectedModule = ($('#matrix_module_filter').val() || '').trim();
        var totalVisible = 0;

        $('#btn_clear_search').css('display', rawQuery.length > 0 ? 'inline-flex' : 'none');

        $('.matrix-group-row').each(function() {
            var $grpRow = $(this);
            var gKey = $grpRow.data('group');

            if (selectedModule !== '' && gKey !== selectedModule) {
                $grpRow.hide();
                $('.permission-row[data-group="' + gKey + '"]').hide();
                return;
            }

            var isCollapsed = !!collapsedGroups[gKey] && query === '' && selectedModule === '';
            var grpMatches = 0;

            $('.permission-row[data-group="' + gKey + '"]').each(function() {
                var $pRow = $(this);
                var permData = ($pRow.data('perm-name') || '').toString();
                var textMatch = (query === '' || permData.indexOf(query) !== -1);
                if (textMatch) {
                    grpMatches++;
                    totalVisible++;
                    if (isCollapsed) {
                        $pRow.hide();
                    } else {
                        $pRow.show();
                    }
                } else {
                    $pRow.hide();
                }
            });

            if (grpMatches > 0) {
                $grpRow.show();
                $grpRow.toggleClass('collapsed', isCollapsed);
            } else {
                $grpRow.hide();
            }
        });

        $('#matrix_perm_count').text(totalVisible);
        if (totalVisible === 0) {
            $('#matrix_no_results_row').show();
        } else {
            $('#matrix_no_results_row').hide();
        }
        updateScrollbarWidths();
    }

    $('#matrix_permission_search').on('input keyup change', applyMatrixFilters);
    $('#matrix_module_filter').on('change', applyMatrixFilters);

    $('#btn_clear_search').on('click', function() {
        $('#matrix_permission_search').val('').focus();
        applyMatrixFilters();
    });

    $('#btn_reset_filters').on('click', function() {
        $('#matrix_module_filter').val('');
        $('#matrix_permission_search').val('');
        applyMatrixFilters();
    });

    $(document).on('click', '.matrix-group-row', function() {
        var gKey = $(this).data('group');
        collapsedGroups[gKey] = !collapsedGroups[gKey];
        applyMatrixFilters();
    });

    $('#btn_toggle_groups').on('click', function(e) {
        e.preventDefault();
        var allCollapsed = true;
        $('.matrix-group-row').each(function() {
            if (!collapsedGroups[$(this).data('group')]) {
                allCollapsed = false;
            }
        });
        var nextState = !allCollapsed;
        $('.matrix-group-row').each(function() {
            collapsedGroups[$(this).data('group')] = nextState;
        });
        if (nextState) {
            $('#toggle_groups_text').text('Expand All');
            $(this).find('i').removeClass('fa-compress').addClass('fa-expand');
        } else {
            $('#toggle_groups_text').text('Collapse All');
            $(this).find('i').removeClass('fa-expand').addClass('fa-compress');
        }
        applyMatrixFilters();
    });

    // 5. Toast Notification Helper
    var toastTimeout = null;
    function showMatrixToast(message, isSuccess) {
        var $toast = $('#matrix_toast_alert');
        var $icon = $('#matrix_toast_icon');
        var $text = $('#matrix_toast_text');

        if (toastTimeout) {
            clearTimeout(toastTimeout);
        }

        $text.text(message);
        if (isSuccess) {
            $toast.removeClass('toast-error').addClass('toast-success');
            $icon.attr('class', 'fa fa-check-circle');
        } else {
            $toast.removeClass('toast-success').addClass('toast-error');
            $icon.attr('class', 'fa fa-exclamation-circle');
        }

        $toast.stop(true, true).fadeIn(200);
        toastTimeout = setTimeout(function() {
            $toast.fadeOut(300);
        }, 2200);
    }

    // 6. Checkbox Change AJAX Listener
    $('.permission-checkbox').on('change', function() {
        var checkbox = $(this);
        var roleId = checkbox.data('role-id');
        var permId = checkbox.data('perm-id');
        var isStatus = checkbox.is(':checked') ? 1 : 0;
        var row = checkbox.closest('tr');

        checkbox.prop('disabled', true);
        row.addClass('permission-row-highlight');

        $.ajax({
            url: "<?php echo base_url('admin/operationpermission/update_permission'); ?>",
            type: "POST",
            data: {
                operation_role_id: roleId,
                permission_id: permId,
                status: isStatus
            },
            dataType: "json",
            success: function(response) {
                checkbox.prop('disabled', false);
                row.removeClass('permission-row-highlight');
                if (response.status) {
                    showMatrixToast(response.message || 'Permission Updated Successfully!', true);
                } else {
                    checkbox.prop('checked', !isStatus);
                    showMatrixToast(response.message || 'Error updating permission', false);
                }
            },
            error: function() {
                checkbox.prop('disabled', false);
                row.removeClass('permission-row-highlight');
                checkbox.prop('checked', !isStatus);
                showMatrixToast('Server Connection Error! Please try again.', false);
            }
        });
    });

    // 6. Toggle Full Height / Fit Screen View
    $('#btn_toggle_height').on('click', function(e) {
        e.preventDefault();
        var $tc = $('#matrix_table_container');
        if ($tc.hasClass('matrix-full-height')) {
            $tc.removeClass('matrix-full-height');
            $('#toggle_height_text').text('Full View');
            $(this).find('i').removeClass('fa-compress').addClass('fa-arrows-v');
        } else {
            $tc.addClass('matrix-full-height');
            $('#toggle_height_text').text('Fit Screen');
            $(this).find('i').removeClass('fa-arrows-v').addClass('fa-compress');
        }
    });

});
</script>