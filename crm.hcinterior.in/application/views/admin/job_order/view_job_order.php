<?= message_box('success'); ?>
<?= message_box('error'); ?>

<style>
/* Base Document Styles */
.order-slip-wrapper {
    width: 100%;
    margin-bottom: 40px;
}
.order-slip {
    background: #ffffff;
    padding: 35px 42px;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.05);
    max-width: 1000px;
    margin: 0 auto;
    font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
    color: #1e293b;
}

/* Header */
.order-header {
    border-bottom: 2px solid #0f172a;
    padding-bottom: 18px;
    margin-bottom: 24px;
}
.jo-company-logo {
    max-height: 52px;
    max-width: 220px;
    width: auto;
    height: auto;
    object-fit: contain;
    display: block;
}

/* Info Cards */
.order-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    padding: 16px 18px;
    min-height: 180px;
}
.order-box-title {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    margin-bottom: 12px;
    border-bottom: 1px solid #e2e8f0;
    padding-bottom: 6px;
    display: flex;
    align-items: center;
    gap: 6px;
}
.order-table-details {
    width: 100%;
    font-size: 12px;
    color: #334155;
    line-height: 1.7;
}
.order-table-details td {
    padding: 2px 0;
    vertical-align: top;
}
.order-table-details .td-label {
    width: 120px;
    white-space: nowrap;
    padding-right: 8px;
    color: #64748b;
    font-weight: 600;
}
.order-table-details .td-val {
    color: #0f172a;
    font-weight: 600;
}

/* Items Table */
.jo-table-wrapper {
    border: 1px solid #cbd5e1;
    border-radius: 6px;
    overflow: hidden;
    margin-top: 20px;
    margin-bottom: 20px;
}
.jo-items-table {
    margin-bottom: 0;
    width: 100%;
    border-collapse: collapse;
}
.jo-items-table thead th {
    background-color: #1e293b !important;
    color: #ffffff !important;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    padding: 11px 10px;
    border: none !important;
    vertical-align: middle;
}
.jo-items-table tbody td {
    padding: 10px 10px;
    border-top: 1px solid #e2e8f0;
    font-size: 12px;
    vertical-align: top;
}
.jo-items-table tbody tr:nth-child(even) {
    background-color: #f8fafc;
}
.jo-items-table tfoot td {
    padding: 12px 14px;
    border-top: 2px solid #cbd5e1;
    background-color: #f1f5f9;
}

/* Print Rules */
@media print {
    @page {
        size: A4 portrait;
        margin: 10mm 12mm 10mm 12mm;
    }
    html, body {
        background: #ffffff !important;
        color: #0f172a !important;
        margin: 0 !important;
        padding: 0 !important;
        height: auto !important;
        min-height: auto !important;
        overflow: visible !important;
        font-size: 11px !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .wrapper, .wrapper > section, .content-wrapper, .content {
        margin: 0 !important;
        padding: 0 !important;
        border: none !important;
        overflow: visible !important;
        height: auto !important;
        min-height: auto !important;
        width: 100% !important;
        max-width: 100% !important;
        position: static !important;
        float: none !important;
    }
    header, aside, footer, nav, .topnavbar-wrapper, .aside, .no-print, .hidden-print, .btn, .alert, .message_box, #ribbon {
        display: none !important;
    }
    .order-slip-wrapper {
        margin: 0 !important;
        padding: 0 !important;
    }
    .order-slip {
        border: none !important;
        box-shadow: none !important;
        padding: 0 !important;
        margin: 0 !important;
        max-width: 100% !important;
        width: 100% !important;
    }
    .jo-table-wrapper {
        border: 1px solid #94a3b8 !important;
        overflow: visible !important;
    }
    .jo-items-table thead th {
        background-color: #0f172a !important;
        color: #ffffff !important;
    }
    .jo-items-table tbody td {
        border-top: 1px solid #cbd5e1 !important;
    }
    .order-box {
        border: 1px solid #cbd5e1 !important;
        background: #f8fafc !important;
    }
}
</style>

<!-- Top Action Toolbar -->
<div class="row no-print" style="margin-bottom: 22px;">
    <div class="col-md-12" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px;">
        <div>
            <?php $is_additional = (strpos($order->job_order_no, '/A') !== false); ?>
            <div style="display: flex; align-items: center; gap: 10px;">
                <h3 style="margin: 0; font-weight: 700; font-size: 20px; color: #0f172a; display: flex; align-items: center; gap: 8px;">
                    <i class="fa fa-file-text-o" style="color: #0284c7;"></i>
                    <span><?= $is_additional ? 'Additional Job Order' : 'Job Order' ?>:</span>
                    <span style="font-family: monospace; background: #0f172a; color: #ffffff; padding: 3px 10px; border-radius: 5px; font-size: 15px; letter-spacing: 0.5px;">
                        <?= htmlspecialchars($order->job_order_no) ?>
                    </span>
                </h3>
                <?php if ($is_additional) { ?>
                    <span class="label" style="background:#7c3aed; color:#fff; font-size:11px; font-weight:700; padding: 4px 8px; border-radius: 4px;">
                        <i class="fa fa-plus-circle"></i> Additional
                    </span>
                <?php } ?>
            </div>
            <div style="margin-top: 5px; font-size: 12px; color: #64748b;">
                Linked BOQ: <strong style="color: #0f172a;"><?= htmlspecialchars($order->proposal_ref_no ?? 'N/A') ?></strong> 
                &bull; Client: <strong style="color: #0f172a;"><?= htmlspecialchars($order->client_name ?? 'N/A') ?></strong>
            </div>
        </div>

        <div style="display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <!-- Print Button (Triggers reliable isolated iframe print) -->
            <button type="button" class="btn btn-primary" onclick="printJobOrderDocument()" style="background:#2563eb; border-color:#1d4ed8; font-weight:600; padding: 7px 16px; border-radius: 5px; box-shadow: 0 2px 4px rgba(37,99,235,0.2);">
                <i class="fa fa-print" style="margin-right: 5px;"></i> Print Job Order
            </button>
            <?php 
            $this->load->helper('permission_helper');
            $user_type = $this->session->userdata('user_type');
            if ($user_type == 1 || check_permission('update_qty_and_assign_vendor') || check_permission('job_order_create')) { ?>
                <a href="<?= base_url('admin/job_order/edit_order/' . $order->job_order_id . (!empty($order->client_id) ? '?return_client_id=' . $order->client_id : '')) ?>" class="btn btn-warning" style="font-weight:600; padding: 7px 14px; border-radius: 5px;" title="Update Qty and Assign Vendor">
                    <i class="fa fa-pencil-square-o" style="margin-right: 4px;"></i> Update Qty & Assign Vendor
                </a>
            <?php } ?>
            <a href="<?= base_url('admin/job_order/create/' . $order->proposal_id) ?>" class="btn btn-default" style="font-weight:600; padding: 7px 14px; border-radius: 5px; border: 1px solid #cbd5e1; background: #ffffff; color: #0f172a;" title="Create Another Order for this BOQ">
                <i class="fa fa-plus text-success" style="margin-right: 4px;"></i> New Order for this BOQ
            </a>
            <a href="<?= base_url('admin/client/job_order_list') ?>" class="btn btn-default" style="font-weight:600; padding: 7px 14px; border-radius: 5px; border: 1px solid #cbd5e1; background: #ffffff; color: #0f172a;">
                <i class="fa fa-list" style="margin-right: 4px;"></i> All Job Orders
            </a>
            <?php if (!empty($order->client_id)) { ?>
                <a href="<?= base_url('admin/client/details/' . $order->client_id . '/job_order') ?>" class="btn btn-default" style="font-weight:600; padding: 7px 14px; border-radius: 5px; border: 1px solid #cbd5e1; background: #ffffff; color: #0f172a;">
                    <i class="fa fa-cogs" style="margin-right: 4px;"></i> Client Orders
                </a>
            <?php } ?>
        </div>
    </div>
</div>

<!-- Main Printable Document Sheet -->
<div class="order-slip-wrapper">
    <div class="order-slip" id="print_work_order">
        
        <!-- Header: Company Logo (Left) & Document Title/Metadata (Right) -->
        <div class="row order-header">
            <div class="col-xs-6" style="display: flex; align-items: center;">
                <?php 
                $company_logo = config_item('company_logo');
                $logo_url = !empty($company_logo) ? base_url($company_logo) : base_url('uploads/new_hc_logo.png');
                ?>
                <img src="<?= $logo_url ?>" alt="Company Logo" class="jo-company-logo">
            </div>
            <div class="col-xs-6 text-right">
                <h2 style="margin: 0 0 5px 0; font-weight: 800; font-size: 20px; letter-spacing: 0.5px; color: <?= $is_additional ? '#7c3aed' : '#0f172a' ?>;">
                    <?= $is_additional ? 'ADDITIONAL JOB ORDER' : 'JOB ORDER' ?>
                </h2>
                <div style="margin-bottom: 4px;">
                    <span style="font-size: 11px; font-weight: 700; color: #64748b; text-transform: uppercase;">JO #:</span>
                    <span style="font-family: monospace; font-size: 13px; font-weight: 700; color: #0f172a; background: #f1f5f9; padding: 2px 8px; border-radius: 4px; border: 1px solid #cbd5e1;">
                        <?= htmlspecialchars($order->job_order_no) ?>
                    </span>
                </div>
                <div style="font-size: 11px; color: #475569; margin-top: 3px;">
                    <strong>Order Date:</strong> <?= display_date($order->order_date) ?>
                    <?php if (!empty($order->delivery_date)) { ?>
                        &nbsp;|&nbsp; <strong>Target Delivery:</strong> <?= display_date($order->delivery_date) ?>
                    <?php } ?>
                </div>
            </div>
        </div>

        <!-- Vendor and Client Info Cards -->
        <div class="row" style="margin-bottom: 20px;">
            <!-- Vendor Details -->
            <div class="col-xs-6">
                <div class="order-box">
                    <div class="order-box-title" style="color: #0284c7;">
                        <i class="fa fa-truck"></i> <span>Vendor / Contractor Details</span>
                    </div>
                    <div style="font-size: 15px; font-weight: 700; color: #0f172a; margin-bottom: 8px;">
                        <?= htmlspecialchars($order->vendor_name) ?>
                    </div>
                    <table class="order-table-details">
                        <tr>
                            <td class="td-label">Phone:</td>
                            <td class="td-val"><?= !empty($order->vendor_phone) ? htmlspecialchars($order->vendor_phone) : '-' ?></td>
                        </tr>
                        <tr>
                            <td class="td-label">Email:</td>
                            <td><?= !empty($order->vendor_email) ? htmlspecialchars($order->vendor_email) : '-' ?></td>
                        </tr>
                        <tr>
                            <td class="td-label">GSTIN:</td>
                            <td style="font-family: monospace;"><?= !empty($order->vendor_gst) ? htmlspecialchars($order->vendor_gst) : '-' ?></td>
                        </tr>
                        <tr>
                            <td class="td-label">City:</td>
                            <td><?= !empty($order->vendor_city) ? htmlspecialchars($order->vendor_city) : '-' ?></td>
                        </tr>
                        <?php if (!empty($order->vendor_address)) { ?>
                        <tr>
                            <td class="td-label">Address:</td>
                            <td><?= nl2br(htmlspecialchars($order->vendor_address)) ?></td>
                        </tr>
                        <?php } ?>
                    </table>
                </div>
            </div>

            <!-- Client & Order Details (No Client Phone/Address for confidentiality) -->
            <div class="col-xs-6">
                <div class="order-box">
                    <div class="order-box-title" style="color: #2563eb;">
                        <i class="fa fa-folder-open-o"></i> <span>Client & Scope Info</span>
                    </div>
                    <?php
                    $client_identifier = !empty($order->client_sr_id) ? $order->client_sr_id : (!empty($order->client_id) ? '#' . $order->client_id : 'N/A');
                    $st = strtolower($order->status);
                    if ($st == 'completed') {
                        $status_badge_style = 'background: #d1fae5; color: #065f46; border: 1px solid #a7f3d0;';
                    } elseif ($st == 'cancelled') {
                        $status_badge_style = 'background: #fee2e2; color: #991b1b; border: 1px solid #fecaca;';
                    } else {
                        $status_badge_style = 'background: #fef3c7; color: #92400e; border: 1px solid #fde68a;';
                    }
                    ?>
                    <table class="order-table-details">
                        <tr>
                            <td class="td-label">Client ID:</td>
                            <td>
                                <span style="font-family: monospace; font-weight: 700; background: #0f172a; color: #ffffff; padding: 2px 7px; border-radius: 4px; font-size: 11px;">
                                    <?= htmlspecialchars($client_identifier) ?>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td class="td-label">Client Name:</td>
                            <td class="td-val" style="font-size: 13px;"><?= !empty($order->client_name) ? htmlspecialchars($order->client_name) : 'N/A' ?></td>
                        </tr>
                        <tr>
                            <td class="td-label">Project Manager:</td>
                            <td class="td-val" style="font-weight: 600; color: #0f172a;">
                                <?= (!empty($order->project_manager) && $order->project_manager != '-') ? htmlspecialchars($order->project_manager) : '<span class="text-muted">-</span>' ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="td-label">Supervisor:</td>
                            <td class="td-val" style="font-weight: 600; color: #0f172a;">
                                <?= (!empty($order->supervisor) && $order->supervisor != '-') ? htmlspecialchars($order->supervisor) : '<span class="text-muted">-</span>' ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="td-label" style="vertical-align: top;">Site Address:</td>
                            <td class="td-val" style="color: #0f172a; line-height: 1.45; font-size: 12px;">
                                <?php 
                                $site_addr = !empty($order->site_address) ? trim($order->site_address) : (!empty($order->client_address) ? trim($order->client_address) : '');
                                if (!empty($site_addr)) {
                                    echo nl2br(htmlspecialchars($site_addr));
                                    $extra_geo = [];
                                    if (!empty($order->site_city) && stripos($site_addr, trim($order->site_city)) === false) {
                                        $extra_geo[] = trim($order->site_city);
                                    }
                                    if (!empty($order->site_zipcode) && stripos($site_addr, trim($order->site_zipcode)) === false) {
                                        $extra_geo[] = trim($order->site_zipcode);
                                    }
                                    if (!empty($extra_geo)) {
                                        echo '<br><span style="color: #64748b; font-weight: 500;">' . htmlspecialchars(implode(' - ', $extra_geo)) . '</span>';
                                    }
                                } else {
                                    echo '<span class="text-muted">-</span>';
                                }
                                ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="td-label">Order Type:</td>
                            <td>
                                <?php if ($is_additional) { ?>
                                    <span style="background: #f3e8ff; color: #7c3aed; border: 1px solid #e9d5ff; font-weight: 700; font-size: 10px; padding: 2px 7px; border-radius: 4px;">
                                        <i class="fa fa-plus-circle"></i> Additional Job Order
                                    </span>
                                <?php } else { ?>
                                    <span style="background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; font-weight: 700; font-size: 10px; padding: 2px 7px; border-radius: 4px;">
                                        Standard Job Order
                                    </span>
                                <?php } ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="td-label">Status:</td>
                            <td>
                                <span style="font-weight: 700; font-size: 10px; padding: 2px 7px; border-radius: 4px; <?= $status_badge_style ?>">
                                    <?= ucfirst(str_replace('_', ' ', $order->status)) ?>
                                </span>
                            </td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Items Table -->
        <div class="jo-table-wrapper">
            <table class="table jo-items-table">
                <thead>
                    <tr>
                        <th width="40" class="text-center">#</th>
                        <th width="140">Location / Room</th>
                        <th>Item Name & Description</th>
                        <th width="90" class="text-center">BOQ Qty</th>
                        <th width="90" class="text-center">Order Qty</th>
                        <th width="115" class="text-right">Rate (₹)</th>
                        <th width="125" class="text-right">Total (₹)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($order->items)) {
                        $sl = 1;
                        $grand_total = 0;
                        foreach ($order->items as $it) { 
                            $grand_total += floatval($it['total_amount']);
                            ?>
                            <tr>
                                <td class="text-center" style="font-weight: 600; color: #64748b;"><?= $sl++ ?></td>
                                <td>
                                    <span style="background: #e2e8f0; color: #334155; font-size: 11px; font-weight: 700; padding: 2px 7px; border-radius: 4px; display: inline-block;">
                                        <i class="fa fa-map-marker" style="color: #64748b;"></i> <?= htmlspecialchars($it['location_name'] ?? 'General') ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="font-size: 13px; font-weight: 700; color: #0f172a; margin-bottom: 2px;">
                                        <?= htmlspecialchars($it['item_name']) ?>
                                        <?php if (empty($it['proposal_item_id'])) { ?>
                                            <span style="background: #e0f2fe; color: #0369a1; border: 1px solid #bae6fd; font-size: 10px; font-weight: 700; padding: 1px 6px; border-radius: 3px; margin-left: 5px;">Custom Item</span>
                                        <?php } ?>
                                    </div>
                                    <?php 
                                    $display_desc = !empty($it['jo_description']) ? $it['jo_description'] : '';
                                    if (empty($display_desc) && empty($it['proposal_item_id']) && !empty($it['description'])) {
                                        // Custom items entered during job order creation
                                        $display_desc = $it['description'];
                                    }
                                    if (!empty($display_desc)) { ?>
                                        <div style="color: #64748b; font-size: 11px; line-height: 1.45; white-space: pre-line;">
                                            <?= nl2br(htmlspecialchars($display_desc)) ?>
                                        </div>
                                    <?php } ?>
                                </td>
                                <td class="text-center" style="color: #64748b;">
                                    <?= (!empty($it['proposal_item_id']) && floatval($it['boq_qty']) > 0) ? floatval($it['boq_qty']) . ' <small>' . htmlspecialchars($it['unit_type'] ?? '') . '</small>' : '<span class="text-muted">-</span>' ?>
                                </td>
                                <td class="text-center">
                                    <span style="background: #f1f5f9; color: #0f172a; border: 1px solid #cbd5e1; font-weight: 700; font-size: 11px; padding: 3px 8px; border-radius: 4px; display: inline-block;">
                                        <?= floatval($it['qty']) ?> <small style="font-weight: normal; color: #64748b;"><?= htmlspecialchars($it['unit_type'] ?? '') ?></small>
                                    </span>
                                </td>
                                <td class="text-right" style="color: #334155;">
                                    ₹ <?= number_format($it['rate'], 2) ?>
                                </td>
                                <td class="text-right" style="font-weight: 700; color: #0f172a;">
                                    ₹ <?= number_format($it['total_amount'], 2) ?>
                                </td>
                            </tr>
                        <?php } ?>
                        <tfoot>
                            <tr>
                                <td colspan="5" class="text-right" style="font-size: 12px; font-weight: 700; color: #0f172a; text-transform: uppercase;">
                                    Grand Total (<?= count($order->items) ?> Items):
                                </td>
                                <td colspan="2" class="text-right" style="font-size: 16px; font-weight: 800; color: #0284c7;">
                                    ₹ <?= number_format($grand_total, 2) ?>
                                </td>
                            </tr>
                        </tfoot>
                    <?php } else { ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted" style="padding: 25px;">
                                No items found in this Job Order.
                            </td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>
        </div>

        <!-- Instructions & Terms (if provided) -->
        <?php if (!empty($order->notes)) { ?>
            <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #0284c7; border-radius: 6px; padding: 12px 16px; margin-top: 15px;">
                <div style="font-weight: 700; font-size: 11px; color: #0f172a; text-transform: uppercase; margin-bottom: 5px; display: flex; align-items: center; gap: 6px;">
                    <i class="fa fa-info-circle text-info"></i> Instructions & Terms
                </div>
                <div style="color: #475569; font-size: 11px; line-height: 1.5; white-space: pre-line;">
                    <?= nl2br(htmlspecialchars($order->notes)) ?>
                </div>
            </div>
        <?php } ?>

        <!-- Subtle Bottom Notice -->
        <div style="margin-top: 25px; padding-top: 12px; border-top: 1px dashed #cbd5e1; font-size: 10px; color: #94a3b8; text-align: center;">
            This is a computer-generated Job Order issued for work execution. All deliverables are subject to quality inspection.
        </div>

    </div>
</div>

<!-- Standalone, Reliable Print Script -->
<script>
function printJobOrderDocument() {
    var printable = document.getElementById('print_work_order');
    if (!printable) {
        window.print();
        return;
    }

    var frameId = 'job_order_print_frame';
    var existingFrame = document.getElementById(frameId);
    if (existingFrame) {
        existingFrame.parentNode.removeChild(existingFrame);
    }

    var printFrame = document.createElement('iframe');
    printFrame.id = frameId;
    printFrame.name = frameId;
    printFrame.style.position = 'fixed';
    printFrame.style.right = '0';
    printFrame.style.bottom = '0';
    printFrame.style.width = '0';
    printFrame.style.height = '0';
    printFrame.style.border = '0';
    printFrame.style.visibility = 'hidden';
    document.body.appendChild(printFrame);

    var frameDoc = printFrame.contentWindow ? printFrame.contentWindow.document : printFrame.contentDocument;
    frameDoc.open();
    frameDoc.write('<!DOCTYPE html><html><head><title>Job Order <?= htmlspecialchars($order->job_order_no) ?></title>');
    frameDoc.write('<link rel="stylesheet" href="<?= base_url('assets/css/bootstrap.css') ?>">');
    frameDoc.write('<link rel="stylesheet" href="<?= base_url('assets/css/font-awesome.min.css') ?>">');
    frameDoc.write('<style>' +
        '@page { size: A4 portrait; margin: 10mm 12mm 10mm 12mm; }' +
        '* { box-sizing: border-box; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }' +
        'body { background: #ffffff !important; color: #0f172a !important; font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif !important; font-size: 11px !important; margin: 0; padding: 0; }' +
        '.order-slip { padding: 0 !important; border: none !important; box-shadow: none !important; max-width: 100% !important; margin: 0 !important; background: transparent !important; }' +
        '.order-header { border-bottom: 2px solid #0f172a !important; padding-bottom: 15px !important; margin-bottom: 18px !important; }' +
        '.jo-company-logo { max-height: 50px !important; max-width: 200px !important; width: auto !important; height: auto !important; object-fit: contain !important; display: block !important; }' +
        '.order-box { border: 1px solid #cbd5e1 !important; background: #f8fafc !important; border-radius: 6px !important; padding: 12px 14px !important; min-height: 160px !important; }' +
        '.order-box-title { font-size: 11px !important; font-weight: 700 !important; text-transform: uppercase !important; border-bottom: 1px solid #cbd5e1 !important; padding-bottom: 5px !important; margin-bottom: 8px !important; }' +
        '.order-table-details { width: 100% !important; font-size: 11px !important; line-height: 1.6 !important; }' +
        '.order-table-details td { padding: 2px 0 !important; }' +
        '.order-table-details .td-label { width: 120px !important; white-space: nowrap !important; padding-right: 8px !important; color: #64748b !important; font-weight: 600 !important; }' +
        '.order-table-details .td-val { color: #0f172a !important; font-weight: 600 !important; }' +
        '.jo-table-wrapper { border: 1px solid #94a3b8 !important; border-radius: 4px !important; overflow: visible !important; margin-top: 15px !important; margin-bottom: 15px !important; }' +
        '.jo-items-table { width: 100% !important; border-collapse: collapse !important; margin-bottom: 0 !important; }' +
        '.jo-items-table thead th { background-color: #0f172a !important; color: #ffffff !important; font-size: 11px !important; font-weight: 700 !important; padding: 8px 10px !important; border: none !important; }' +
        '.jo-items-table tbody td { border-top: 1px solid #cbd5e1 !important; padding: 8px 10px !important; font-size: 11px !important; }' +
        '.jo-items-table tfoot td { border-top: 2px solid #0f172a !important; background-color: #f1f5f9 !important; padding: 10px 12px !important; }' +
        '.no-print { display: none !important; }' +
        '</style>');
    frameDoc.write('</head><body>');
    frameDoc.write(printable.outerHTML);
    frameDoc.write('</body></html>');
    frameDoc.close();

    // Allow browser time to render image logo and CSS
    setTimeout(function() {
        printFrame.contentWindow.focus();
        printFrame.contentWindow.print();
    }, 350);
}
</script>
