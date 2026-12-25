<?php
if (!empty($global)) {
    echo $global;
}
?>
<style>
    .navbar-custom-nav.stacked-badge-tabs {
        border-bottom: 1px solid #e2e8f0 !important;
        border-radius: 8px;
        overflow: hidden;
    }
    .navbar-custom-nav.stacked-badge-tabs > li {
        margin: 0 !important;
    }
    .navbar-custom-nav.stacked-badge-tabs > li > a.stacked-tab-link {
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        gap: 8px !important;
        width: 100%;
        padding: 10px 12px !important;
        border-radius: 0 !important;
        line-height: 1.35;
        box-sizing: border-box;
    }
    .navbar-custom-nav.stacked-badge-tabs > li > a.stacked-tab-link .stacked-tab-title {
        flex: 1 1 auto;
        min-width: 0;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    .navbar-custom-nav.stacked-badge-tabs > li > a.stacked-tab-link .stacked-tab-title > i {
        flex-shrink: 0;
    }
    .navbar-custom-nav.stacked-badge-tabs > li > a.stacked-tab-link .stacked-tab-label {
        min-width: 0;
        overflow-wrap: break-word;
        word-break: normal;
    }
    .navbar-custom-nav.stacked-badge-tabs > li > a.stacked-tab-link .stacked-tab-meta {
        flex: 0 0 auto;
        margin-inline-start: auto;
        display: inline-flex;
        align-items: center;
        gap: 4px;
    }
    .navbar-custom-nav.stacked-badge-tabs > li > a.stacked-tab-link .stacked-tab-tick {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        min-width: 24px;
        height: 22px;
        padding: 0 6px !important;
        line-height: 1 !important;
    }
    .navbar-custom-nav.stacked-badge-tabs > li > a.stacked-tab-link .stacked-tab-count {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        min-width: 22px;
        height: 22px;
        padding: 0 7px !important;
        line-height: 1 !important;
    }
</style>
<div class="row mt-lg">
    <div class="col-sm-2">
        <ul class="nav nav-pills nav-stacked navbar-custom-nav stacked-badge-tabs">
            <?php
            
            if (!empty($all_tabs)) {
                foreach ($all_tabs as $key => $v_tab) {
                    if (!empty($v_tab['hidden'])) {
                        continue;
                    }
                    ?>
                   
                   <?php 
$current_tab = $this->uri->segment(5) ?: 'details';

// 🔥 priority: active → name → key
$isActive = false;

if (!empty($active)) {
    $isActive = ($active === $v_tab['name']);
} else {
    $isActive = ($current_tab === $v_tab['name']);
}
$tab_label = !empty($v_tab['tab_name']) ? lang($v_tab['tab_name']) : lang($v_tab['name']);
$has_tab_meta = !empty($v_tab['badge']) || !empty($v_tab['count']);
?>

<li class="<?= $isActive ? 'active' : '' ?>">
    <a href="<?= base_url($v_tab['url']) ?>" class="stacked-tab-link">
        <span class="stacked-tab-title">
            <?php if (!empty($v_tab['icon'])) { ?>
                <i class="<?= $v_tab['icon'] ?>"></i>
            <?php } ?>
            <span class="stacked-tab-label"><?= $tab_label ?></span>
        </span>
        <?php if ($has_tab_meta) { ?>
            <span class="stacked-tab-meta">
                <?php if (!empty($v_tab['badge'])) { ?>
                    <span class="label label-success stacked-tab-tick">
                        <i class="fa fa-check"></i>
                    </span>
                <?php } ?>
                <?php if (!empty($v_tab['count'])) { ?>
                    <span class="label label-inverse stacked-tab-count">
                        <?= $v_tab['count'] ?>
                    </span>
                <?php } ?>
            </span>
        <?php } ?>
    </a>
</li>
                    <?php
                }
            }
            ?>
        
        </ul>
    </div>
    
    <div class="col-sm-10">

    <?php
    // Current Client ID
    $client_id = $this->uri->segment(4);

    // Client Operation Status
    $operation_status = null;

    if (!empty($client_id)) {

        $client_status_data = $this->db
            ->select('operation_status')
            ->where('client_id', $client_id)
            ->get('tbl_client')
            ->row();

        if (!empty($client_status_data)) {
            $operation_status = $client_status_data->operation_status;
        }
    }

    $is_read_only = (!empty($operation_status) && $operation_status != 'Unhold');
    ?>


    <!-- ================= OPERATION STATUS MESSAGE ================= -->

    <?php if ($operation_status == 'Hold') { ?>

        <div class="alert alert-danger text-center">
            <i class="fa fa-lock"></i>
            <strong>This Client is On Hold</strong>
        </div>

    <?php } elseif ($operation_status == 'Cancelled') { ?>

        <div class="alert alert-warning text-center">
            <i class="fa fa-times-circle"></i>
            <strong>This Client is Cancelled</strong>
        </div>

    <?php } elseif ($operation_status == 'Completed') { ?>

        <div class="alert alert-success text-center">
            <i class="fa fa-check-circle"></i>
            <strong>This Client is Completed</strong>
        </div>

    <?php } ?>


    <!-- ================= TAB CONTENT ================= -->

    <div class="tab-content <?= $is_read_only ? 'hold-mode' : '' ?>" style="border:0;padding:0;">

        <?php
        $view = tab_load_view($all_tabs, $active);
        if (!empty($view)) {
            $this->load->view($view);
        } else {
            echo '<div class="alert alert-danger" style="margin:20px;"><i class="fa fa-lock"></i> Access Denied: You do not have permission to view this tab or it is not available.</div>';
        }
        ?>

    </div>

    <?php if ($is_read_only) { ?>
        <style>
            .hold-mode {
                pointer-events: none !important;
                opacity: 0.75;
            }

            .hold-mode #operation_status,
            .hold-mode #updateOperationStatus,
            .hold-mode .panel-heading .pull-right {
                pointer-events: auto !important;
            }
        </style>
    <?php } ?>

</div>
</div>

<script>
$(document).ready(function() {
    // Universal Save/Submit button handler for all client tabs
    $(document).on('submit', 'form', function(e) {
        if (e.isDefaultPrevented()) {
            return;
        }

        var $form = $(this);

        // Skip GET forms, target=_blank, or forms explicitly marked with .no-disable
        if ($form.hasClass('no-disable') || 
            ($form.attr('method') && $form.attr('method').toLowerCase() === 'get') || 
            $form.attr('target') === '_blank') {
            return;
        }

        var $btn = $form.find('button[type="submit"], input[type="submit"]').filter(':visible');
        if (!$btn.length) {
            $btn = $form.find('button[type="submit"], input[type="submit"]');
        }

        if ($btn.length) {
            $btn.each(function() {
                var $b = $(this);
                if ($b.is('input')) {
                    $b.val('Please wait...');
                } else {
                    $b.html('<i class="fa fa-spinner fa-spin"></i> Please wait...');
                }
                $b.css({
                    'pointer-events': 'none',
                    'opacity': '0.7'
                });
                setTimeout(function() {
                    $b.prop('disabled', true);
                }, 20);
            });
        }
    });
});
</script>